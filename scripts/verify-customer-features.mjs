import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes, createHash } from 'node:crypto';
import { existsSync, mkdtempSync, readFileSync, readdirSync, rmSync, mkdirSync, writeFileSync, statSync } from 'node:fs';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const php = process.env.ECONSAVE_PHP || 'C:\\xampp\\php\\php.exe';
const suffix = randomBytes(6).toString('hex');
const database = `econsave_features_${suffix}`;
const upgradeDatabase = `${database}_upgrade`;
const temporary = mkdtempSync(path.join(os.tmpdir(), 'econsave-features-'));
const uploads = path.join(root, 'public/uploads/products');
const createdFiles = new Set();
const initialUploads = new Set(readdirSync(uploads));
const environment = {
    ...process.env, ECONSAVE_DB_NAME: database, ECONSAVE_APP_CONFIG: path.join(root, 'app/config/config.php'),
    ECONSAVE_ENV: 'development', ECONSAVE_MAIL_MODE: 'local', ECONSAVE_MAIL_FROM: 'sender@econsave.test',
    ECONSAVE_MAIL_OUTBOX: path.join(temporary, 'outbox'), ECONSAVE_PUBLIC_DIR: path.join(root, 'public'),
    ECONSAVE_REGISTRATION_STORAGE: path.join(temporary, 'registrations'),
};
let server;
let output = '';
let base;
let passed = 0;
const password = 'FeatureTest7!';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', 'base64');

function phpRun(code, input = '', overrides = {}) {
    const result = spawnSync(php, ['-r', code], { env: { ...environment, ...overrides }, input, encoding: 'utf8', windowsHide: true });
    if (result.error) throw result.error;
    assert.equal(result.status, 0, result.stderr);
    return result.stdout;
}

function query(sql, parameters = [], mode = 'query') {
    return JSON.parse(phpRun(`
require getenv('ECONSAVE_APP_CONFIG');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli(DB_HOST, DB_USER, DB_PASS);
$connection->set_charset('utf8mb4');
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
if ($input['mode'] === 'script') {
    $connection->multi_query($input['sql']);
    do { if ($result = $connection->store_result()) $result->free(); }
    while ($connection->more_results() && $connection->next_result());
    echo json_encode(true);
} else {
    $connection->select_db(DB_NAME);
    $statement = $connection->prepare($input['sql']);
    $parameters = $input['parameters'];
    if ($parameters) {
        $types = '';
        foreach ($parameters as $parameter) $types .= is_int($parameter) ? 'i' : 's';
        $statement->bind_param($types, ...$parameters);
    }
    $statement->execute();
    $result = $statement->get_result();
    echo json_encode($result ? $result->fetch_all(MYSQLI_ASSOC) : ['id' => $statement->insert_id, 'affected' => $statement->affected_rows]);
}`, JSON.stringify({ sql, parameters, mode })));
}

function check(condition, label) {
    assert.ok(condition, label);
    passed++;
    console.log(`PASS ${label}`);
}

class Client {
    cookie = '';
    csrf = '';
    async request(route, data) {
        const response = await fetch(base + route, {
            method: data === undefined ? 'GET' : 'POST', redirect: 'manual',
            headers: { Cookie: this.cookie },
            body: data === undefined ? undefined : data instanceof FormData ? data : new URLSearchParams({ csrf: this.csrf, ...data }),
            signal: AbortSignal.timeout(20000),
        });
        for (const cookie of response.headers.getSetCookie()) if (cookie.startsWith('PHPSESSID=')) this.cookie = cookie.split(';')[0];
        const bytes = Buffer.from(await response.arrayBuffer());
        const text = bytes.toString('utf8');
        const token = text.match(/name="csrf" value="([a-f0-9]+)"/);
        if (token) this.csrf = token[1];
        return { status: response.status, text, bytes, headers: response.headers };
    }
    async login(identifier, secret = password) {
        await this.request('/auth/login');
        return this.request('/auth/login', { identifier, password: secret });
    }
    async photos(route, data, files = [png, png]) {
        const form = new FormData();
        form.set('csrf', this.csrf);
        for (const [key, value] of Object.entries(data)) form.set(key, String(value));
        for (const bytes of files) form.append('photos[]', new Blob([bytes], { type: 'image/png' }), 'untrusted-name.php.png');
        return this.request(route, form);
    }
}

function captures() {
    const directory = environment.ECONSAVE_MAIL_OUTBOX;
    return existsSync(directory) ? readdirSync(directory).map(name => path.join(directory, name)).sort((first, second) => statSync(first).mtimeMs - statSync(second).mtimeMs).map(filename => JSON.parse(readFileSync(filename, 'utf8'))) : [];
}

function latestToken(subject, recipient) {
    const rows = captures().filter(message => message.subject.includes(subject) && (!recipient || message.to === recipient));
    return rows.at(-1)?.body.match(/token=([a-f0-9]{64})/)?.[1];
}

function registrationState(update) {
    const filename = path.join(environment.ECONSAVE_REGISTRATION_STORAGE, 'pending.json');
    const state = JSON.parse(readFileSync(filename, 'utf8'));
    if (update) {
        update(state);
        writeFileSync(filename, JSON.stringify(state));
    }
    return state;
}

function ageRegistrationRequests() {
    registrationState(state => {
        for (const request of state.requests) request.created_at -= 120;
    });
}

async function verifyLink(client, token) {
    const entry = await client.request(`/account/verify?token=${token}`);
    assert.equal(entry.status, 302);
    await client.request('/account/verify');
    return client.request('/account/verify', {});
}

function createOrder(userId, productId, status = 'delivered') {
    const number = `FT-${randomBytes(5).toString('hex')}`;
    const order = query(`INSERT INTO orders (user_id,order_no,status,subtotal,delivery_fee,total,ship_name,ship_phone,ship_address,ship_city,ship_postcode,delivery_slot,payment_method)
        VALUES (?,?,?,7.00,5.00,12.00,'Feature Customer','0123456789','Test delivery address','Test City','50000','Test delivery slot','cod')`, [userId, number, status]);
    query('INSERT INTO order_items (order_id,product_id,name,price,qty) VALUES (?,?,?,3.50,2)', [Number(order.id), productId, 'Saved snapshot bananas']);
    return number;
}

try {
    const schema = readFileSync(path.join(root, 'database/setup/econsave.sql'), 'utf8');
    query(schema.replaceAll('econsave_db', database), [], 'script');
    const previous = schema.replace(/^\s*email_verified_at DATETIME NULL,\r?\n/m, '')
        .replace(/CREATE TABLE (?:email_verification_tokens|login_attempts|product_images|customer_reviews) \([\s\S]*?;\r?\n/g, '');
    assert.notEqual(previous, schema);
    query(previous.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    query(`INSERT INTO ${upgradeDatabase}.users (username,full_name,email,phone,password_hash) VALUES ('legacy_feature','Legacy Feature','legacy@econsave.test','0123456789','preserved-hash')`);
    query(`UPDATE ${upgradeDatabase}.products SET image = 'legacy-photo.png' WHERE id = 1`);
    query(readFileSync(path.join(root, 'database/migrations/011_add_customer_features.sql'), 'utf8').replaceAll('econsave_db', upgradeDatabase), [], 'script');
    for (const table of ['users', 'email_verification_tokens', 'login_attempts', 'product_images', 'customer_reviews']) {
        const fresh = query(`SHOW CREATE TABLE ${database}.${table}`)[0]['Create Table'].replace(/ AUTO_INCREMENT=\d+/g, '');
        const upgraded = query(`SHOW CREATE TABLE ${upgradeDatabase}.${table}`)[0]['Create Table'].replace(/ AUTO_INCREMENT=\d+/g, '');
        check(fresh === upgraded, `migration 011 matches fresh ${table}`);
    }
    const legacy = query(`SELECT * FROM ${upgradeDatabase}.users WHERE id=1`)[0];
    check(legacy.email_verified_at && legacy.password_hash === 'preserved-hash' && legacy.username === 'legacy_feature', 'upgrade preverification preserves existing classroom identity/password');
    check(query(`SELECT filename FROM ${upgradeDatabase}.product_images WHERE product_id=1`)[0].filename === 'legacy-photo.png', 'upgrade preserves legacy product image');

    const hash = phpRun('echo password_hash("FeatureTest7!", PASSWORD_DEFAULT);');
    const roles = {};
    for (const [key, role, verified] of [['customer', 'customer', true], ['other', 'customer', true], ['admin', 'admin', false], ['staff', 'staff', false], ['vendor', 'vendor', false], ['otherVendor', 'vendor', false]]) {
        const id = Number(query(`INSERT INTO users (username,full_name,email,phone,password_hash,role,email_verified_at)
            VALUES (?, ?, ?, '0123456789', ?, ?, ?)`, [key.toLowerCase() + suffix, 'Feature ' + key, role === 'customer' ? `${key}${suffix}@econsave.test` : null, hash, role, verified ? '2026-11-10 00:00:00' : null]).id);
        roles[key] = { id, username: key.toLowerCase() + suffix, email: `${key}${suffix}@econsave.test`, client: new Client() };
    }
    const reservation = net.createServer();
    await new Promise(resolve => reservation.listen(0, '127.0.0.1', resolve));
    const port = reservation.address().port;
    await new Promise(resolve => reservation.close(resolve));
    const applicationPath = phpRun('require getenv("ECONSAVE_APP_CONFIG"); echo parse_url(BASE_URL, PHP_URL_PATH);');
    assert.match(applicationPath, /^\/[a-z0-9/_-]+$/i);
    base = `http://127.0.0.1:${port}${applicationPath}`;
    environment.ECONSAVE_PUBLIC_URL = 'http://localhost/econsave/';
    const router = path.join(temporary, 'router.php');
    writeFileSync(router, `<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($requestPath !== '${applicationPath}' && !str_starts_with($requestPath, '${applicationPath}/')) { http_response_code(404); exit; }
$public = realpath(getenv('ECONSAVE_PUBLIC_DIR'));
$asset = realpath($public . substr($requestPath, strlen('${applicationPath}')));
$types = ['css'=>'text/css','js'=>'text/javascript','png'=>'image/png','jpg'=>'image/jpeg','webp'=>'image/webp','svg'=>'image/svg+xml'];
if ($asset && is_file($asset) && str_starts_with($asset, $public . DIRECTORY_SEPARATOR) && isset($types[pathinfo($asset, PATHINFO_EXTENSION)])) {
    header('Content-Type: ' . $types[pathinfo($asset, PATHINFO_EXTENSION)]); readfile($asset); exit;
}
$_GET['url'] = trim(substr($requestPath, strlen('${applicationPath}')), '/');
require $public . '/index.php';`);
    server = spawn(php, ['-d', `session.save_path=${temporary}`, '-d', 'post_max_size=16M', '-d', 'upload_max_filesize=3M', '-S', `127.0.0.1:${port}`, router], {
        env: environment, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'],
    });
    server.stdout.on('data', chunk => { output += chunk; });
    server.stderr.on('data', chunk => { output += chunk; });
    const guest = new Client();
    let ready = false;
    for (let attempt = 0; attempt < 35; attempt++) {
        try { ready = (await guest.request('/auth/login')).status === 200; if (ready) break; } catch {}
        await delay(100);
    }
    assert.ok(ready, output);
    for (const role of Object.values(roles)) {
        assert.equal((await role.client.login(role.username)).status, 302);
        await role.client.request('/account');
    }
    const { client: customer, id: customerId } = roles.customer;
    const { client: admin } = roles.admin;
    const { client: vendor } = roles.vendor;

    const registered = new Client();
    await registered.request('/auth/register');
    const username = `new${suffix}`;
    const email = `${username}@econsave.test`;
    const registration = await registered.request('/auth/register', { username, email, full_name: 'Feature Newcustomer', phone: '0123456789', password, confirm_password: password, role: 'admin' });
    check(registration.status === 302 && registration.headers.get('location').endsWith('/account/verification'), 'registration opens signup verification immediately');
    check(query('SELECT * FROM users WHERE username=? OR email=?', [username, email]).length === 0,
        'unconfirmed signup creates no user account in the database');
    const [registrationId, staged] = Object.entries(registrationState().drafts).find(([, draft]) => draft.username === username);
    check(staged.password_hash !== password && /^\$2[aby]\$/.test(staged.password_hash),
        'temporary signup stores a password hash outside the database');
    const resumed = new Client();
    check((await resumed.login(email)).headers.get('location').endsWith('/account/verification')
        && (await resumed.request('/account/verification')).text.includes('Finish creating your account'), 'correct password resumes unfinished signup in another session');
    check((await registered.request('/account')).headers.get('location').includes('/auth/login')
        && (await registered.request('/order/checkout')).headers.get('location').includes('/auth/login'), 'pending registration does not grant an authenticated customer session');
    check((await registered.request('/account/verification')).text.includes('during signup'), 'signup explains the one-time email requirement');
    const token = latestToken('Verify your', email);
    function checkVerificationLinks(recipient, expectedToken) {
        const body = captures().filter(message => message.to === recipient).at(-1).body;
        const path = '/account/verify?token=' + expectedToken;
        assert.deepEqual(body.match(/https?:\/\/\S+/g), [
            'https://2013assignment.tailded2c7.ts.net/econsave' + path,
            'http://localhost/econsave' + path,
        ]);
    }
    checkVerificationLinks(email, token);
    check(token?.length === 64 && staged.token_hash === createHash('sha256').update(token).digest('hex')
        && query('SELECT * FROM email_verification_tokens').length === 0,
        'signup token is hashed in private staging without creating database token records');
    check((await registered.request('/cart/add', { id: 1, qty: 2 })).status === 302 && (await registered.request('/favorites/update', { id: 1, favorite: 1 })).status === 302, 'guest shopping drafts remain available during signup');
    const beforeResend = captures().length;
    await registered.request('/account/verification', {});
    check(captures().length === beforeResend, 'verification resend cooldown prevents duplicate mail');
    const repeatSignup = new Client();
    await repeatSignup.request('/auth/register');
    const repeat = await repeatSignup.request('/auth/register', {
        username: `repeat${suffix}`, email: email.toUpperCase(), full_name: 'Repeat Signup',
        phone: '0123456789', password, confirm_password: password,
    });
    check(repeat.text.includes('Wait 60 seconds') && captures().length === beforeResend
        && Object.keys(registrationState().drafts).length === 1,
        'fresh signup attempts share the destination email cooldown across sessions and email casing');
    check((await guest.request('/admin/outbox')).status === 302 && (await registered.request('/admin/outbox')).status === 302 && (await roles.staff.client.request('/admin/outbox')).status === 403, 'development outbox is administrator-only');
    check((await admin.request('/admin/outbox')).text.includes('Open captured token flow'), 'local administrator can inspect captured verification links');
    check((await guest.request('/storage/mail-outbox')).status === 404, 'private capture is not a public storage route');
    check((await guest.request('/storage/pending-registrations/pending.json')).status === 404, 'temporary signup details are not publicly accessible');
    const pending = await guest.request(`/account/verify?token=${token}`);
    check(pending.status === 302 && query('SELECT * FROM users WHERE username=?', [username]).length === 0, 'opening a verification link does not create the account before confirmation');
    const invalidCsrf = new Client();
    await invalidCsrf.request(`/account/verify?token=${token}`);
    await invalidCsrf.request('/account/verify');
    check((await invalidCsrf.request('/account/verify', { csrf: 'invalid' })).status === 403
        && query('SELECT * FROM users WHERE username=?', [username]).length === 0, 'invalid verification CSRF creates no account');
    check((await verifyLink(new Client(), 'a'.repeat(64))).text.includes('invalid, expired or already used')
        && query('SELECT * FROM users WHERE username=?', [username]).length === 0, 'unknown verification token creates no account');
    registrationState(state => { state.drafts[registrationId].token_expires_at = Math.floor(Date.now() / 1000) - 1; });
    check((await verifyLink(new Client(), token)).text.includes('invalid, expired or already used')
        && query('SELECT * FROM users WHERE username=?', [username]).length === 0, 'expired signup link creates no account');
    ageRegistrationRequests();
    await registered.request('/account/verification', {});
    const oldEmailLink = latestToken('Verify your', email);
    const signupEmail = `signup${suffix}@econsave.test`;
    ageRegistrationRequests();
    await registered.request('/account/verification', { action: 'email', email: signupEmail, current_password: password });
    check((await verifyLink(new Client(), oldEmailLink)).text.includes('invalid, expired or already used')
        && latestToken('Verify your', signupEmail), 'correcting signup email revokes the previous link and sends a new signup link');
    for (let count = 3; count < 5; count++) {
        ageRegistrationRequests();
        assert.equal((await registered.request('/account/verification', {})).status, 302);
    }
    ageRegistrationRequests();
    const cappedMessages = captures().length;
    await registered.request('/account/verification', {});
    check(captures().length === cappedMessages, 'sixth hourly signup verification request sends no additional message');
    const replacement = latestToken('Verify your', signupEmail);
    checkVerificationLinks(signupEmail, replacement);
    query("CREATE TRIGGER qa_registration_audit_failure BEFORE INSERT ON account_security_events FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Signup audit fixture rejection'");
    try {
        check((await verifyLink(guest, replacement)).text.includes('invalid, expired or already used')
            && query('SELECT * FROM users WHERE username=?', [username]).length === 0,
            'failed verification transaction rolls back the user account');
    } finally {
        query('DROP TRIGGER qa_registration_audit_failure');
    }
    check((await verifyLink(guest, replacement)).text.includes('Email verified.'), 'valid confirmation creates the customer account');
    const newUser = query('SELECT * FROM users WHERE username=?', [username])[0];
    check(newUser.role === 'customer' && newUser.status === 'active' && newUser.email_verified_at && newUser.email === signupEmail,
        'confirmed account is saved once as an active verified customer');
    check(!registrationState().drafts[registrationId], 'successful verification removes temporary signup details');
    check((await verifyLink(new Client(), replacement)).text.includes('invalid, expired or already used'), 'replayed signup verification link is rejected');
    check((await resumed.request('/account/verification')).headers.get('location').endsWith('/auth/login'), 'another pending signup session recognizes completed registration');
    const failedSignupDetails = {
        username: `failed${suffix}`, email: `failed${suffix}@econsave.test`, full_name: 'Failed Signup',
        phone: '0123456789', password, confirm_password: password,
    };
    const signupRequest = `
session_save_path(getenv("ECONSAVE_TEST_SESSIONS"));
session_start();
$_SESSION = ["csrf" => "signup-fixture"];
session_write_close();
$_SERVER["REQUEST_METHOD"] = "POST";
$_SERVER["REMOTE_ADDR"] = "127.0.0.2";
$_GET["url"] = "auth/register";
$_POST = json_decode(stream_get_contents(STDIN), true) + ["csrf" => "signup-fixture"];
require getenv("ECONSAVE_PUBLIC_DIR") . "/index.php";`;
    const failureMessages = captures().length;
    for (const [label, overrides, expected] of [
        ['disabled email', { ECONSAVE_MAIL_MODE: 'disabled' }, 'Email delivery is disabled'],
        ['unconfigured Gmail', {
            ECONSAVE_MAIL_MODE: 'gmail', ECONSAVE_GMAIL_USERNAME: '', ECONSAVE_GMAIL_APP_PASSWORD: '',
            ECONSAVE_GMAIL_CONFIG: path.join(temporary, 'missing-gmail.json'),
        }, 'Gmail delivery is not configured'],
        ['failed email submission', { ECONSAVE_MAIL_OUTBOX: router }, 'Could not send the verification email'],
        ['unavailable private storage', { ECONSAVE_REGISTRATION_STORAGE: router }, 'Could not prepare signup verification'],
    ]) {
        const response = phpRun(signupRequest, JSON.stringify(failedSignupDetails), { ...overrides, ECONSAVE_TEST_SESSIONS: temporary });
        check(response.includes(expected) && response.includes('Your account has not been created')
            && query('SELECT * FROM users WHERE username=? OR email=?', [failedSignupDetails.username, failedSignupDetails.email]).length === 0
            && captures().length === failureMessages, `${label} leaves no database account and shows a signup error`);
    }
    const blockedRetry = phpRun(signupRequest, JSON.stringify(failedSignupDetails), { ECONSAVE_TEST_SESSIONS: temporary });
    check(blockedRetry.includes('Wait 60 seconds') && captures().length === failureMessages,
        'failed signup mail attempts count toward the destination email cooldown');
    ageRegistrationRequests();
    phpRun(signupRequest, JSON.stringify(failedSignupDetails), { ECONSAVE_TEST_SESSIONS: temporary });
    check(query('SELECT * FROM users WHERE username=?', [failedSignupDetails.username]).length === 0
        && latestToken('Verify your', failedSignupDetails.email), 'failed delivery does not reserve the account or prevent signup retry');
    const retriedToken = latestToken('Verify your', failedSignupDetails.email);
    const blockedSignup = new Client();
    await blockedSignup.login(failedSignupDetails.username, 'wrong');
    await blockedSignup.login(failedSignupDetails.email, 'wrong');
    check((await blockedSignup.login(failedSignupDetails.username.toUpperCase(), 'wrong')).text.includes('Try again in 5 minutes')
        && (await new Client().login(failedSignupDetails.email)).text.includes('Try again in 5 minutes')
        && query('SELECT * FROM users WHERE username=?', [failedSignupDetails.username]).length === 0,
        'unconfirmed signup shares login blocking across identifiers without creating an account');
    check((await verifyLink(new Client(), retriedToken)).text.includes('Email verified.')
        && query('SELECT * FROM users WHERE username=?', [failedSignupDetails.username]).length === 1,
        'retried signup is saved only after successful confirmation');
    const expiredDetails = { ...failedSignupDetails, username: `expired${suffix}`, email: `expired${suffix}@econsave.test` };
    phpRun(signupRequest, JSON.stringify(expiredDetails), { ECONSAVE_TEST_SESSIONS: temporary });
    const expiredId = Object.keys(registrationState().drafts).find(id => registrationState().drafts[id].username === expiredDetails.username);
    registrationState(state => { state.drafts[expiredId].expires_at = Math.floor(Date.now() / 1000) - 1; });
    check((await new Client().login(expiredDetails.username)).text.includes('Incorrect username/email or password.')
        && (await verifyLink(new Client(), latestToken('Verify your', expiredDetails.email))).text.includes('invalid, expired or already used')
        && !registrationState().drafts[expiredId]
        && query('SELECT * FROM users WHERE username=?', [expiredDetails.username]).length === 0,
        'expired temporary signup cannot resume or verify and creates no database account');
    const claimedDetails = { ...failedSignupDetails, username: `claimed${suffix}`, email: `claimed${suffix}@econsave.test` };
    phpRun(signupRequest, JSON.stringify(claimedDetails), { ECONSAVE_TEST_SESSIONS: temporary });
    const claimant = query("INSERT INTO users (username,full_name,email,phone,password_hash,role,status) SELECT ?, 'Existing claimant', NULL, phone, password_hash, 'customer', 'active' FROM users WHERE id=?",
        [claimedDetails.username, customerId]);
    check((await verifyLink(new Client(), latestToken('Verify your', claimedDetails.email))).text.includes('invalid, expired or already used')
        && query('SELECT id,email FROM users WHERE username=?', [claimedDetails.username])[0].id === Number(claimant.id)
        && query('SELECT * FROM users WHERE email=?', [claimedDetails.email]).length === 0,
        'a username claimed before confirmation creates no duplicate or replacement account');
    const verifiedAt = query('SELECT email_verified_at FROM users WHERE id=?', [Number(newUser.id)])[0].email_verified_at;
    const messagesAfterSignup = captures().length;
    await registered.request('/order/checkout');
    check((await registered.login(signupEmail)).headers.get('location') === base + '/order/checkout'
        && (await registered.request('/account')).status === 200, 'completed signup logs in and preserves the requested destination');
    check(query('SELECT qty FROM cart_items WHERE user_id=? AND product_id=1', [Number(newUser.id)])[0].qty === 2, 'guest cart merges only after completed signup login');
    await registered.request('/account/verification');
    const wrongChange = await registered.request('/account/verification', { action: 'email', email: `changed${suffix}@econsave.test`, current_password: 'wrong' });
    check(wrongChange.text.includes('Check your current password'), 'changing email requires current password');
    const changedEmail = `changed${suffix}@econsave.test`;
    check((await registered.request('/account/verification', { action: 'email', email: changedEmail, current_password: password })).status === 302
        && query('SELECT email_verified_at FROM users WHERE id=?', [Number(newUser.id)])[0].email_verified_at === verifiedAt
        && captures().length === messagesAfterSignup, 'email change preserves signup completion without sending verification');
    const emailSettings = await registered.request('/account/verification');
    await registered.request('/account/verification', {});
    check(!emailSettings.text.includes('Request verification email') && captures().length === messagesAfterSignup, 'completed accounts cannot request another verification');
    await registered.request('/auth/logout');
    check((await registered.login(changedEmail)).headers.get('location') === base + '/'
        && captures().length === messagesAfterSignup, 'later login after email change requires no verification');
    await registered.request('/account');
    check(!(await registered.request('/order/checkout')).headers.get('location').includes('/account/verification'), 'checkout does not prompt for verification after an email change');
    check((await roles.vendor.client.request('/account/verification')).status === 403, 'username-only privileged accounts do not enter customer verification');
    const localProblem = phpRun('require getenv("ECONSAVE_APP_CONFIG"); require APP_PATH."/core/mail.php"; echo mail_problem();', '', { ECONSAVE_ENV: 'production' });
    check(localProblem.includes('development'), 'local capture refuses production mode');
    const disabled = phpRun('require getenv("ECONSAVE_APP_CONFIG"); require APP_PATH."/core/mail.php"; echo app_send_mail("absent@econsave.test","Test","Body") ? "sent" : mail_problem();', '', { ECONSAVE_MAIL_MODE: 'disabled' });
    check(disabled.includes('disabled'), 'disabled transport makes no delivery claim');
    const recovery = new Client();
    await recovery.request('/auth/forgot');
    const forgot = await recovery.request('/auth/forgot', { email: changedEmail });
    const resetToken = latestToken('Reset your', changedEmail);
    assert.deepEqual(captures().at(-1).body.match(/https?:\/\/\S+/g), [
        'http://localhost/econsave/auth/reset?token=' + resetToken,
    ]);
    check(forgot.text.includes('If an eligible account matches') && resetToken, 'password recovery reuses the same local delivery component');
    const finalEmail = `final${suffix}@econsave.test`;
    await registered.request('/account/verification', { action: 'email', email: finalEmail, current_password: password });
    check(query('SELECT used_at FROM password_reset_tokens WHERE token_hash=?', [createHash('sha256').update(resetToken).digest('hex')])[0].used_at
        && captures().length === messagesAfterSignup + 1, 'later email changes revoke recovery links without sending signup verification');
    query("UPDATE users SET email_verified_at=NULL, status='pending' WHERE id=?", [roles.other.id]);
    const failedVerification = phpRun(`require getenv("ECONSAVE_APP_CONFIG"); require APP_PATH."/core/database.php"; require APP_PATH."/core/helpers.php"; require APP_PATH."/models/user.php"; require APP_PATH."/core/account_security.php"; require APP_PATH."/core/email_verification.php"; echo verification_issue(${roles.other.id}) ? "accepted" : "failed";`, '', { ECONSAVE_MAIL_OUTBOX: router });
    check(failedVerification === 'failed' && query('SELECT used_at FROM email_verification_tokens WHERE user_id=?', [roles.other.id])[0].used_at, 'failed local submission invalidates verification token instead of claiming success');
    query("UPDATE users SET email_verified_at=UTC_TIMESTAMP(), status='active' WHERE id=?", [roles.other.id]);
    query('UPDATE users SET email_verified_at=NULL WHERE id=?', [Number(newUser.id)]);
    await registered.request('/auth/logout');
    check(!(await registered.login(finalEmail)).headers.get('location').includes('/account/verification'), 'existing active customers without a verification timestamp keep login access');
    await registered.request('/account');
    check(!(await registered.request('/order/checkout')).headers.get('location').includes('/account/verification'), 'existing active customers without a verification timestamp keep checkout access');

    registrationState(state => {
        for (const request of state.requests) request.created_at -= 3600;
    });
    async function hasPendingSignup(client, draft) {
        const verification = await client.request('/account/verification');
        if (!verification.text.includes(`<strong>${draft.email}</strong>`)) return false;
        const retry = await client.request('/account/verification', {
            action: 'email', email: draft.email, current_password: draft.password,
        });
        return retry.text.includes('Enter a different email address.');
    }
    for (const sharedField of ['username', 'email']) {
        const earlierName = `first${sharedField}${suffix}`;
        const laterName = `later${sharedField}${suffix}`;
        const earlier = { ...failedSignupDetails, username: earlierName, email: `${earlierName}@econsave.test` };
        const laterPassword = 'LaterSignup8!';
        const later = {
            ...earlier, username: laterName, email: `${laterName}@econsave.test`,
            password: laterPassword, confirm_password: laterPassword, [sharedField]: earlier[sharedField],
        };
        const shared = earlier[sharedField];
        const unique = sharedField === 'username' ? earlier.email : earlier.username;
        const tokens = [];
        for (const draft of [earlier, later]) {
            // Allow the second draft only after the shared email's cooldown.
            if (sharedField === 'email' && draft === later) ageRegistrationRequests();
            const applicant = new Client();
            await applicant.request('/auth/register');
            assert.equal((await applicant.request('/auth/register', draft)).headers.get('location'), base + '/account/verification');
            const draftToken = latestToken('Verify your', draft.email);
            assert.ok(draftToken);
            tokens.push(draftToken);
        }
        const [earlierToken, laterToken] = tokens;
        assert.notEqual(earlierToken, laterToken);
        const accounts = () => query('SELECT username,email FROM users WHERE username IN (?, ?) OR email IN (?, ?)',
            [earlier.username, later.username, earlier.email, later.email]);
        const earlierOwner = new Client();
        const earlierLogin = await earlierOwner.login(shared.toUpperCase());
        check(earlierLogin.headers.get('location') === base + '/account/verification' && await hasPendingSignup(earlierOwner, earlier),
            `earlier signup resumes through a shared ${sharedField} using its own password`);
        check((await earlierOwner.request('/account')).headers.get('location').includes('/auth/login') && accounts().length === 0,
            `overlapping ${sharedField} drafts create no authenticated session or user before verification`);
        const failedLogin = new Client();
        check((await failedLogin.login(shared, 'wrong')).text.includes('Incorrect username/email or password.'),
            `wrong password on a shared ${sharedField} gives generic feedback`);
        await failedLogin.login(unique, 'wrong');
        check((await failedLogin.login(unique, 'wrong')).text.includes('Try again in 5 minutes')
            && (await new Client().login(shared)).status === 200,
            `a failure through the shared ${sharedField} counts toward the earlier signup's block on both identifiers`);
        const laterOwner = new Client();
        check((await laterOwner.login(shared, laterPassword)).headers.get('location') === base + '/account/verification'
            && await hasPendingSignup(laterOwner, later)
            && (await new Client().login(unique)).text.includes('Try again in 5 minutes'),
            `the other signup can resume through the shared ${sharedField} without clearing the earlier block`);
        check((await verifyLink(earlierOwner, earlierToken)).text.includes('Email verified.')
            && (await verifyLink(laterOwner, laterToken)).text.includes('invalid, expired or already used'),
            `only the confirmed signup with the shared ${sharedField} becomes an account`);
        assert.deepEqual(accounts(), [{ username: earlier.username, email: earlier.email }]);
    }

    await customer.request('/cart/add', { id: 1, qty: 2 });
    await customer.request('/favorites/update', { id: 1, favorite: 1 });
    const separate = roles.other.client;
    check((await separate.request('/cart')).text.includes('Your cart is empty') && query('SELECT * FROM favorite_items WHERE user_id=?', [roles.other.id]).length === 0, 'saved cart and Favorites remain isolated between customers');
    await customer.request('/auth/logout');
    check((await customer.request('/cart')).text.includes('Your cart is empty'), 'logout removes customer cart from the guest session');
    await customer.login(roles.customer.username);
    check(query('SELECT qty FROM cart_items WHERE user_id=? AND product_id=1', [customerId])[0].qty === 2, 'saved cart survives another login');

    const productData = { name: `Feature product ${suffix}`, category_id: 1, price: '8.50', unit: 'each', stock: '20', description: 'Feature photo listing', action: 'publish' };
    await vendor.request('/sell');
    const upload = await vendor.photos('/sell', productData);
    check(upload.status === 302, 'vendor uploads multiple product photos in one save');
    let product = query('SELECT * FROM products WHERE name=?', [productData.name])[0];
    let images = query('SELECT * FROM product_images WHERE product_id=? ORDER BY position,id', [Number(product.id)]);
    for (const image of images) createdFiles.add(image.filename);
    check(images.length === 2 && images.every(image => /^[a-f0-9]{32}\.png$/.test(image.filename)) && product.image === images[0].filename && product.status === 'pending', 'safe filenames, cover and listing approval are integrated');
    check((await roles.otherVendor.client.request(`/sell/edit/${product.id}`)).status === 404 && (await admin.request(`/sell/edit/${product.id}`)).status === 403, 'image editing preserves vendor and house-listing ownership');
    query("UPDATE products SET status='live' WHERE id=?", [Number(product.id)]);
    const gallery = await guest.request(`/product/detail/${product.id}`);
    check(gallery.text.includes('data-gallery-photo') && gallery.text.includes(images[1].filename), 'product detail displays thumbnail gallery');
    await vendor.request(`/sell/edit/${product.id}`);
    const reordered = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, cover_image: images[1].filename, [`image_order[${images[0].filename}]`]: 2, [`image_order[${images[1].filename}]`]: 1 }, []);
    check(reordered.status === 302 && query('SELECT image,status FROM products WHERE id=?', [Number(product.id)])[0].image === images[1].filename && query('SELECT status FROM products WHERE id=?', [Number(product.id)])[0].status === 'pending', 'cover/order changes send live vendor listing back for approval');
    const foreign = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, 'remove_images[]': 'foreign.png' }, []);
    check(foreign.text.includes('this product only'), 'foreign image references are rejected');
    const beforeInvalid = new Set(readdirSync(uploads));
    const invalid = await vendor.photos(`/sell/edit/${product.id}`, productData, [png, Buffer.from('not an image')]);
    check(invalid.text.includes('Use a JPG') && readdirSync(uploads).length === beforeInvalid.size, 'invalid batch rolls back newly uploaded photos');
    const excessive = await vendor.photos(`/sell/edit/${product.id}`, productData, Array(7).fill(png));
    check(excessive.text.includes('at most six'), 'upload count limit is enforced');
    const tooLarge = await vendor.photos(`/sell/edit/${product.id}`, productData, [Buffer.alloc(2 * 1024 * 1024 + 1)]);
    check(tooLarge.text.includes('2 MB or smaller'), 'per-photo size limit is enforced');
    images = query('SELECT * FROM product_images WHERE product_id=? ORDER BY position,id', [Number(product.id)]);
    query('UPDATE products SET image=? WHERE id=2', [images[0].filename]);
    const removed = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, 'remove_images[]': images[0].filename }, []);
    check(removed.status === 302 && existsSync(path.join(uploads, images[0].filename)), 'removal retains image files still referenced by another product');
    const stale = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, images_revision: '0'.repeat(64) }, []);
    check(stale.text.includes('changed in another window'), 'stale gallery edits are rejected');
    query("UPDATE products SET status='live' WHERE id=?", [Number(product.id)]);
    const stockOnly = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, stock: 19 }, []);
    check(stockOnly.status === 302 && query('SELECT status FROM products WHERE id=?', [Number(product.id)])[0].status === 'live', 'stock-only edit keeps vendor listing live');
    const forged = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, csrf: 'bad' }, []);
    check(forged.status === 403, 'image mutations require CSRF');
    const remainingImage = query('SELECT filename FROM product_images WHERE product_id=?', [Number(product.id)])[0].filename;
    const currentRevision = (await vendor.request(`/sell/edit/${product.id}`)).text.match(/name="images_revision" value="([a-f0-9]+)"/)[1];
    const beforeRejectedSave = new Set(readdirSync(uploads));
    query(`CREATE TRIGGER feature_gallery_failure BEFORE INSERT ON product_images FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Feature fixture rejection'`);
    const rejectedSave = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, images_revision: currentRevision }, [png]);
    query('DROP TRIGGER feature_gallery_failure');
    check(rejectedSave.text.includes('could not be saved') && readdirSync(uploads).length === beforeRejectedSave.size
        && query('SELECT filename FROM product_images WHERE product_id=?', [Number(product.id)])[0].filename === remainingImage,
    'failed gallery transaction preserves original metadata and cleans only new uploads');
    await vendor.request(`/sell/edit/${product.id}`);
    const removeLast = await vendor.photos(`/sell/edit/${product.id}`, { ...productData, 'remove_images[]': remainingImage, cover_image: remainingImage }, []);
    check(removeLast.status === 302 && !existsSync(path.join(uploads, remainingImage))
        && query('SELECT image FROM products WHERE id=?', [Number(product.id)])[0].image === null, 'removing the last unreferenced image clears cover and deletes only its file');
    await vendor.request(`/sell/edit/${product.id}`);
    await vendor.photos(`/sell/edit/${product.id}`, productData, [png, png]);
    images = query('SELECT filename FROM product_images WHERE product_id=?', [Number(product.id)]);
    for (const image of images) createdFiles.add(image.filename);
    query("UPDATE products SET status='live' WHERE id=?", [Number(product.id)]);

    const orderNo = createOrder(customerId, 1);
    const pendingNo = createOrder(roles.other.id, 1, 'pending');
    const reviewData = { product_id: 1, rating: 5, body: 'Fresh purchase <script>alert(1)</script>' };
    await customer.request('/account');
    check((await customer.request('/reviews/save', reviewData)).status === 302 && query('SELECT * FROM customer_reviews WHERE user_id=?', [customerId]).length === 1, 'delivered purchase permits a customer review');
    createOrder(Number(newUser.id), 1);
    check((await registered.request('/reviews/save', { ...reviewData, rating: 4, body: 'A delivered purchase review' })).headers.get('location').includes('/product/detail/1')
        && query('SELECT * FROM customer_reviews WHERE user_id=?', [Number(newUser.id)]).length === 1, 'active customers can review delivered purchases without another email verification');
    check((await customer.request('/reviews/save', { ...reviewData, csrf: 'bad' })).status === 403, 'customer review changes require CSRF');
    await customer.request('/reviews/save', { ...reviewData, rating: 4, user_id: roles.other.id });
    check(query('SELECT rating FROM customer_reviews WHERE user_id=?', [customerId])[0].rating === 4 && query('SELECT * FROM customer_reviews WHERE user_id=?', [roles.other.id]).length === 0, 'duplicate review updates only its authenticated owner');
    const reviewPage = await guest.request('/product/detail/1');
    check(reviewPage.text.includes('&lt;script&gt;alert(1)&lt;/script&gt;') && reviewPage.text.includes('4.0 / 5'), 'public review text is escaped and ratings aggregated');
    await separate.request('/account');
    await separate.request('/reviews/save', reviewData);
    check(query('SELECT * FROM customer_reviews WHERE user_id=?', [roles.other.id]).length === 0, 'pending purchase is ineligible for review');
    await customer.request('/reviews/save', { ...reviewData, rating: 6 });
    check(query('SELECT rating FROM customer_reviews WHERE user_id=?', [customerId])[0].rating === 4, 'rating bounds are enforced');
    check((await vendor.request('/reviews/save', reviewData)).status === 403 && (await customer.request('/admin/customer_reviews')).status === 403 && (await roles.staff.client.request('/admin/customer_reviews')).status === 403, 'review writing and moderation enforce separate role rules');
    const reviewId = Number(query('SELECT id FROM customer_reviews WHERE user_id=?', [customerId])[0].id);
    await admin.request('/admin/customer_reviews');
    await admin.request('/admin/customer_review_moderate', { id: reviewId, status: 'hidden', note: 'Review held for moderation.' });
    check(!(await guest.request('/product/detail/1')).text.includes('alert(1)'), 'hidden review is removed from public content and aggregates');
    await customer.request('/reviews/save', { ...reviewData, body: 'Edited after moderation' });
    check(query('SELECT status FROM customer_reviews WHERE id=?', [reviewId])[0].status === 'hidden', 'owner edits cannot bypass moderation');
    await admin.request('/admin/customer_review_moderate', { id: reviewId, status: 'visible', note: 'Edited review is approved.' });
    check((await guest.request('/product/detail/1')).text.includes('Edited after moderation'), 'administrator restores review visibility with a reason');
    await separate.request('/reviews/withdraw', { product_id: 1 });
    check(query('SELECT status FROM customer_reviews WHERE id=?', [reviewId])[0].status === 'visible', 'another customer cannot withdraw an owner review');

    const document = await customer.request(`/order/document/${orderNo}`);
    check(document.status === 200 && document.headers.get('content-type').includes('application/pdf') && document.bytes.subarray(0, 5).toString() === '%PDF-', 'owner downloads a genuine PDF confirmation');
    check(document.headers.get('cache-control').includes('no-store') && document.headers.get('content-disposition').includes('attachment'), 'PDF response is private and downloadable');
    check((await separate.request(`/order/document/${orderNo}`)).status === 404 && (await vendor.request(`/order/document/${orderNo}`)).status === 404 && (await guest.request(`/order/document/${orderNo}`)).status === 302, 'PDF rejects other customers, vendors and guests');
    check((await admin.request(`/order/document/${orderNo}`)).status === 200 && (await roles.staff.client.request(`/order/document/${orderNo}`)).status === 200, 'staff and administrators retain authorized PDF access');
    const evidence = path.join(root, 'storage/verification');
    mkdirSync(evidence, { recursive: true });
    writeFileSync(path.join(evidence, 'customer-features-confirmation.pdf'), document.bytes);
    const longOrder = createOrder(customerId, 1);
    const longId = Number(query('SELECT id FROM orders WHERE order_no=?', [longOrder])[0].id);
    for (let index = 1; index <= 65; index++) {
        query('INSERT INTO order_items (order_id,product_id,name,price,qty) VALUES (?,?,?,3.50,2)', [longId, 1, `Saved long-order item ${String(index).padStart(2, '0')} with a descriptive product name`]);
    }
    query('UPDATE orders SET subtotal=462,delivery_fee=0,total=462 WHERE id=?', [longId]);
    const longDocument = await customer.request(`/order/document/${longOrder}`);
    check(longDocument.status === 200 && longDocument.bytes.subarray(0, 5).toString() === '%PDF-', 'long saved order generates a genuine multipage-capable PDF');
    writeFileSync(path.join(evidence, 'customer-features-multipage.pdf'), longDocument.bytes);
    check((await customer.request(`/order/view/${orderNo}`)).text.includes('Download order confirmation (PDF)'), 'order detail exposes confirmation download');
    check((await separate.request(`/order/view/${pendingNo}`)).text.includes('not a paid receipt'), 'online order clearly distinguishes confirmation from payment receipt');
    const pdfProbe = phpRun('require getenv("ECONSAVE_APP_CONFIG"); require APP_PATH."/core/helpers.php"; require APP_PATH."/core/order_pdf.php"; echo order_pdf_bytes([],[]) === false ? "unavailable" : "unexpected";', '', { ECONSAVE_TCPDF_PATH: path.join(temporary, 'missing.php') });
    check(pdfProbe === 'unavailable', 'missing PDF dependency has an explicit unavailable result');
    const stockBeforeStale = query('SELECT stock FROM products WHERE id=1')[0].stock;
    const stalePrice = phpRun(`require getenv("ECONSAVE_APP_CONFIG"); require APP_PATH."/core/database.php"; require APP_PATH."/core/helpers.php"; require APP_PATH."/models/cart.php"; require APP_PATH."/models/order.php"; $items=[["id"=>1,"qty"=>2,"price"=>1.00]]; [$number,$problem]=order_create(${customerId},[], $items,2,5,7); echo json_encode([$number,$problem]);`);
    check(JSON.parse(stalePrice)[0] === null && JSON.parse(stalePrice)[1].includes('price, availability or stock changed')
        && query('SELECT stock FROM products WHERE id=1')[0].stock === stockBeforeStale, 'checkout transaction rejects stale prices without taking stock');

    const identifier = roles.customer.username;
    const identifierEmail = roles.customer.email;
    await customer.request('/auth/logout');
    const attack = new Client();
    check((await attack.login(identifier, 'wrong')).text.includes('Incorrect username/email'), 'first failed password returns generic error');
    await attack.login(identifierEmail, 'wrong');
    const blocked = await attack.login(identifier.toUpperCase(), 'wrong');
    check(blocked.text.includes('Try again in 5 minutes'), 'third failure blocks across username/email and casing');
    check((await new Client().login(identifierEmail)).text.includes('Try again in 5 minutes'), 'new sessions and correct password cannot bypass active block');
    query('UPDATE login_attempts SET blocked_until=UTC_TIMESTAMP()-INTERVAL 1 SECOND,window_started_at=UTC_TIMESTAMP()-INTERVAL 6 MINUTE');
    check((await customer.login(identifierEmail)).status === 302, 'lockout expires and successful login resets attempts');
    const identityHash = createHash('sha256').update(`user:${customerId}`).digest('hex');
    check(query('SELECT failures,blocked_until FROM login_attempts WHERE identity_hash=?', [identityHash])[0].failures === 0, 'successful authentication clears persistent account failure counter');
    const absent = new Client();
    for (let count = 0; count < 2; count++) await absent.login(`missing${suffix}`, 'wrong');
    check((await absent.login(`missing${suffix}`, 'wrong')).text.includes('Try again in 5 minutes'), 'unknown identifiers receive the same bounded retry response');
    const privileged = new Client();
    check((await privileged.login(`admin${suffix}@econsave.test`)).status === 200 && (await privileged.login(roles.admin.username)).status === 302, 'privileged login stays username-only');

    if (process.argv.includes('--browser')) {
        console.log(JSON.stringify({ base, customer: roles.customer.username, admin: roles.admin.username, vendor: roles.vendor.username, productId: Number(product.id), orderNo }));
        console.log('Browser checkpoint: use the synthetic fixture password from this script. Press Enter to finish; automatic timeout is five minutes.');
        process.stdin.resume();
        await Promise.race([new Promise(resolve => process.stdin.once('data', resolve)), delay(300000)]);
        process.stdin.pause();
    }
    check(!/Fatal error|Warning:|Parse error|Deprecated:/.test(output), 'feature routes produce no unexpected PHP diagnostics');
    console.log(`Verified ${passed} customer-feature checks using disposable databases and private local capture. No external email sent.`);
} finally {
    if (server && server.exitCode === null) await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    for (const row of query('SELECT DISTINCT filename FROM product_images').concat(query('SELECT image AS filename FROM products WHERE image IS NOT NULL'))) {
        if (row.filename && !initialUploads.has(row.filename)) createdFiles.add(row.filename);
    }
    for (const filename of createdFiles) {
        if (/^[a-f0-9]{32}\.(png|jpg|webp)$/.test(filename) && !initialUploads.has(filename)) rmSync(path.join(uploads, filename), { force: true });
    }
    for (const name of [database, upgradeDatabase]) {
        assert.match(name, /^econsave_features_[a-f0-9]{12}(_upgrade)?$/);
        query(`DROP DATABASE IF EXISTS \`${name}\``, [], 'script');
    }
    const resolved = path.resolve(temporary);
    assert.ok(resolved.startsWith(path.resolve(os.tmpdir()) + path.sep) && path.basename(resolved).startsWith('econsave-features-'));
    rmSync(resolved, { recursive: true, force: true });
}
