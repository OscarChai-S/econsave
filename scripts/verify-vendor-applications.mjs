import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const php = process.env.ECONSAVE_PHP || (process.platform === 'win32' ? 'C:\\xampp\\php\\php.exe' : 'php');
const database = `econsave_vendor_verify_${randomBytes(6).toString('hex')}`;
const temporary = mkdtempSync(path.join(os.tmpdir(), 'econsave-vendor-verify-'));
const environment = {
    ...process.env, ECONSAVE_DB_NAME: database, ECONSAVE_MAIL_MODE: 'disabled',
    ECONSAVE_ADMIN_NOTIFICATION_EMAIL: '', ECONSAVE_APP_CONFIG: path.join(root, 'app/config/config.php'),
    ECONSAVE_PUBLIC_DIR: path.join(root, 'public'), TMP: temporary, TEMP: temporary,
};
const password = 'VendorVerification8!';
let server;
let base;
let serverOutput = '';
let passed = 0;

const bridge = `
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
    if ($parameters) $statement->bind_param(str_repeat('s', count($parameters)), ...$parameters);
    $statement->execute();
    $result = $statement->get_result();
    echo json_encode($result ? $result->fetch_all(MYSQLI_ASSOC) : ['id' => $statement->insert_id]);
}
`;

function query(sql, parameters = [], mode = 'query') {
    const result = spawnSync(php, ['-r', bridge], {
        env: environment, input: JSON.stringify({ sql, parameters, mode }), encoding: 'utf8', windowsHide: true,
    });
    if (result.error) throw result.error;
    assert.equal(result.status, 0, result.stderr);
    return JSON.parse(result.stdout);
}

function check(condition, label) {
    assert.ok(condition, label);
    passed++;
    console.log(`PASS ${label}`);
}

function hasVendorApplicationLink(html, pageRoute) {
    const pageUrl = base + pageRoute;
    const links = html.matchAll(/<a\b[^>]*\shref=(["'])(.*?)\1/gi);
    return [...links].some(([, , href]) => URL.canParse(href, pageUrl)
        && new URL(href, pageUrl).href === `${base}/vendor/apply`);
}

function normalizedSchema(definition) {
    const lines = definition.replace(/ AUTO_INCREMENT=\d+/g, '')
        .replaceAll('vendor_applications_fresh', 'vendor_applications').split('\n');
    const uniqueIndexes = lines.filter(line => line.startsWith('  UNIQUE KEY ')).sort();
    return lines.map(line => line.startsWith('  UNIQUE KEY ') ? uniqueIndexes.shift() : line).join('\n');
}

class Client {
    cookie = '';
    csrf = '';

    async request(route, data) {
        const response = await fetch(base + route, {
            method: data === undefined ? 'GET' : 'POST',
            body: data === undefined ? undefined : new URLSearchParams({ csrf: this.csrf, ...data }),
            headers: this.cookie ? { Cookie: this.cookie } : {},
            redirect: 'manual', signal: AbortSignal.timeout(10000),
        });
        for (const cookie of response.headers.getSetCookie()) {
            if (cookie.startsWith('PHPSESSID=')) this.cookie = cookie.split(';')[0];
        }
        const text = await response.text();
        const csrf = text.match(/name="csrf" value="([a-f0-9]+)"/)?.[1];
        if (csrf) this.csrf = csrf;
        return { status: response.status, headers: response.headers, text };
    }

    async login(username) {
        await this.request('/auth/login');
        return this.request('/auth/login', { identifier: username, password });
    }
}

try {
    const schema = readFileSync(path.join(root, 'database/setup/econsave.sql'), 'utf8');
    const legacySchema = schema.replace('applicant_user_id INT UNSIGNED NULL UNIQUE', 'applicant_user_id INT UNSIGNED NOT NULL UNIQUE')
        .replace(/CREATE TABLE vendor_application_limits \([\s\S]*?;\r?\n/m, '');
    assert.notEqual(legacySchema, schema);
    query(legacySchema.replaceAll('econsave_db', database), [], 'script');
    const hashResult = spawnSync(php, ['-r', 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);'], {
        input: password, encoding: 'utf8', windowsHide: true,
    });
    assert.equal(hashResult.status, 0);
    for (const [username, role] of [['review_admin', 'admin'], ['existing_customer', 'customer']]) {
        query('INSERT INTO users (username,full_name,email,phone,password_hash,role) VALUES (?,?,?,?,?,?)',
            [username, 'Verification Contact', role === 'customer' ? 'vendor-check@example.test' : null,
                '0123456789', hashResult.stdout, role]);
    }
    const customerId = query("SELECT id FROM users WHERE username = 'existing_customer'")[0].id;
    query('INSERT INTO vendor_applications (applicant_user_id,store_name,business_reg_no,contact_name,contact_phone) VALUES (?,?,?,?,?)',
        [customerId, 'Existing Customer Store', '203001000001', 'Existing Owner', '0123456789']);
    const migration = readFileSync(path.join(root, 'database/migrations/012_allow_guest_vendor_applications.sql'), 'utf8')
        .replaceAll('econsave_db', database);
    query(migration, [], 'script');
    query(migration, [], 'script');
    check(query('SHOW COLUMNS FROM vendor_applications').find(column => column.Field === 'applicant_user_id').Null === 'YES',
        'migration permits guest applicants and is safe to repeat');
    check(Number(query('SELECT COUNT(*) AS total FROM vendor_applications WHERE applicant_user_id = ?', [customerId])[0].total) === 1,
        'migration preserves existing customer applications');
    const freshDefinition = schema.match(/CREATE TABLE vendor_applications \([\s\S]*?;/)?.[0];
    assert.ok(freshDefinition);
    query(freshDefinition.replace('CREATE TABLE vendor_applications (', 'CREATE TABLE vendor_applications_fresh ('));
    const migratedTable = normalizedSchema(query('SHOW CREATE TABLE vendor_applications')[0]['Create Table']);
    const freshTable = normalizedSchema(query('SHOW CREATE TABLE vendor_applications_fresh')[0]['Create Table']);
    assert.equal(migratedTable, freshTable, 'guest migration matches the fresh-install application schema');
    check(true, 'guest migration matches the fresh-install application schema');

    const customerMigration = path.join(root, 'database/migrations/011_add_customer_features.sql');
    if (existsSync(customerMigration) && !query('SHOW COLUMNS FROM users').some(column => column.Field === 'email_verified_at')) {
        query(readFileSync(customerMigration, 'utf8').replaceAll('econsave_db', database), [], 'script');
    }

    const reservation = net.createServer();
    await new Promise(resolve => reservation.listen(0, '127.0.0.1', resolve));
    const port = reservation.address().port;
    await new Promise(resolve => reservation.close(resolve));
    const pathProbe = spawnSync(php, ['-r', 'require getenv("ECONSAVE_APP_CONFIG"); echo parse_url(BASE_URL, PHP_URL_PATH);'], {
        env: environment, encoding: 'utf8', windowsHide: true,
    });
    if (pathProbe.error) throw pathProbe.error;
    assert.equal(pathProbe.status, 0, pathProbe.stderr);
    const applicationPath = pathProbe.stdout;
    assert.match(applicationPath, /^\/[a-z0-9/_-]+$/i);
    base = `http://127.0.0.1:${port}${applicationPath}`;
    environment.ECONSAVE_PUBLIC_URL = base;
    const router = path.join(temporary, 'router.php');
    writeFileSync(router, `<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($requestPath !== '${applicationPath}' && !str_starts_with($requestPath, '${applicationPath}/')) { http_response_code(404); exit; }
$_GET['url'] = trim(substr($requestPath, strlen('${applicationPath}')), '/');
require getenv('ECONSAVE_PUBLIC_DIR') . '/index.php';
`);
    server = spawn(php, ['-d', `session.save_path=${temporary}`, '-S', `127.0.0.1:${port}`, router], {
        env: environment, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'],
    });
    server.stdout.on('data', chunk => { serverOutput += chunk; });
    server.stderr.on('data', chunk => { serverOutput += chunk; });
    server.on('error', error => { serverOutput += error.message; });
    const guest = new Client();
    let form;
    for (let attempt = 0; attempt < 40; attempt++) {
        try {
            form = await guest.request('/vendor/apply');
            if (form.status === 200) break;
        } catch {}
        await delay(100);
    }
    const applicationForm = form?.text.match(/<form\b[^>]*\smethod="post"[^>]*\saction="([^"]+)"[^>]*>([\s\S]*?)<\/form>/);
    check(form?.status === 200 && applicationForm?.[1] === `${base}/vendor/apply` && guest.csrf,
        'guest opens the dedicated application page without a login redirect');
    check(['store_name', 'business_reg_no', 'contact_name', 'contact_phone'].every(field => applicationForm[2].includes(`name="${field}"`))
        && !/name="(?:password|username|confirm_password)"/.test(applicationForm[2]),
        'vendor application asks for business contacts without account credentials');
    const login = await guest.request('/auth/login');
    const loginForm = login.text.match(/<form\b[^>]*\sdata-mode="login"[^>]*>([\s\S]*?)<\/form>/)?.[1] ?? '';
    check(login.status === 200 && login.text.includes('data-active="login"')
        && hasVendorApplicationLink(loginForm, '/auth/login'),
        'the login form links guests to the public vendor application');
    const signup = await guest.request('/auth/register');
    const guestMenu = signup.text.match(/<div\b[^>]*\sid="user-menu-panel"[^>]*>[\s\S]*?<div class="menu-links">([\s\S]*?)<\/div>/)?.[1] ?? '';
    check(signup.status === 200 && signup.text.includes('data-active="register"')
        && hasVendorApplicationLink(guestMenu, '/auth/register'),
        'the guest settings menu links to the public vendor application from customer signup');
    const applicationData = {
        store_name: 'Guest Application Store', business_reg_no: '203001000002',
        contact_name: 'Guest Owner', contact_phone: '+60 11-2345 6789',
        contact_email: '', delivery_method: 'handoff',
        applicant_user_id: String(customerId), role: 'admin', status: 'approved', vendor_user_id: '1',
    };
    check((await guest.request('/vendor/apply', { ...applicationData, csrf: 'invalid' })).status === 403,
        'anonymous application submission retains CSRF protection');
    const invalid = await guest.request('/vendor/apply', { ...applicationData, business_reg_no: '123' });
    check(invalid.status === 200 && invalid.text.includes('Enter your 12-digit SSM registration number.')
        && invalid.text.includes('value="Guest Application Store"'),
    'invalid submissions keep entered values and show field errors');
    check((await guest.request('/vendor/apply', { ...applicationData, delivery_method: 'email' })).text
        .includes('Enter a contact email for the requested delivery.'),
    'email delivery requires a contact email');
    const submitted = await guest.request('/vendor/apply', applicationData);
    check(submitted.status === 302 && submitted.headers.get('location').endsWith('/vendor/application'),
        'guest submission redirects directly to application status');
    const application = query('SELECT * FROM vendor_applications WHERE business_reg_no = ?', [applicationData.business_reg_no])[0];
    check(application.applicant_user_id === null && application.vendor_user_id === null && application.status === 'submitted',
        'guest submission ignores injected identities, roles and approval state');
    check(Number(query('SELECT COUNT(*) AS total FROM users')[0].total) === 2,
        'guest submission creates neither a customer nor a vendor account');
    check(application.contact_phone === '+601123456789',
        'formatted guest contact numbers are normalized');
    const status = await guest.request('/vendor/application');
    check(status.status === 200 && status.text.includes('Guest Application Store')
        && status.headers.get('cache-control') === 'no-store',
    'guest can privately view application status in the same session');
    check((await guest.request('/vendor/apply', applicationData)).status === 302
        && Number(query('SELECT COUNT(*) AS total FROM vendor_applications')[0].total) === 2,
    'replayed submission retains a single guest application');

    const stranger = new Client();
    const privateStatus = await stranger.request(`/vendor/application?id=${application.id}`);
    check(privateStatus.status === 302 && !privateStatus.text.includes('Guest Application Store'),
        'another browser cannot retrieve an application using its reference');
    await stranger.request('/vendor/apply');
    await stranger.request('/vendor/application_withdraw', { id: String(application.id) });
    check(query('SELECT status FROM vendor_applications WHERE id = ?', [application.id])[0].status === 'submitted',
        'another browser cannot withdraw someone else’s application');
    check((await stranger.request('/vendor/apply', applicationData)).text.includes('An application for this business already exists.'),
        'a duplicate business cannot bypass uniqueness through a different guest session');
    await stranger.request('/vendor/apply', { ...applicationData, store_name: 'Second Guest Store', business_reg_no: '203001000003' });
    check(Number(query('SELECT COUNT(*) AS total FROM vendor_applications WHERE applicant_user_id IS NULL')[0].total) === 2,
        'different guests can submit applications without customer accounts');
    await guest.request('/vendor/application_withdraw', { id: '99999' });
    check(query('SELECT status FROM vendor_applications WHERE id = ?', [application.id])[0].status === 'withdrawn',
        'guest withdraws only the application belonging to the current session');
    await guest.request('/vendor/apply');
    await guest.request('/vendor/apply', applicationData);
    check(query('SELECT status FROM vendor_applications WHERE id = ?', [application.id])[0].status === 'submitted'
        && Number(query('SELECT COUNT(*) AS total FROM account_security_events WHERE application_id = ?', [application.id])[0].total) === 3,
    'guest can revise and resubmit the same record with its audit history');

    const admin = new Client();
    check((await admin.login('review_admin')).status === 302, 'administrator authentication still works');
    const queue = await admin.request('/admin/vendor_applications');
    check(queue.text.includes('Guest Application Store') && queue.text.includes('Guest Owner (guest)'),
        'administrator queue includes guest applications');
    const detail = await admin.request(`/admin/vendor_application/${application.id}`);
    check(detail.status === 200 && detail.text.includes('(guest application)') && !detail.text.includes('/admin/user/0'),
        'administrator can review a guest without a linked customer profile');
    const review = {
        id: String(application.id), action: 'approve', username: 'approved_guest_vendor',
        delivery_method: 'handoff', admin_password: password,
    };
    check(!(await admin.request('/admin/vendor_application_review', { ...review, admin_password: 'WrongPassword8!' })).text
        .includes('data-temporary-password'),
    'guest approval requires the administrator’s current password');
    await admin.request('/admin/vendor_application_review', {
        ...review, action: 'reject', review_note: 'Please confirm your registration details.',
    });
    check((await guest.request('/vendor/application')).text.includes('Please confirm your registration details.'),
        'guest sees rejection feedback without logging in');
    await guest.request('/vendor/apply');
    await guest.request('/vendor/apply', applicationData);
    check(query('SELECT review_note FROM vendor_applications WHERE id = ?', [application.id])[0].review_note === null,
        'resubmission clears the previous review decision');
    const approved = await admin.request('/admin/vendor_application_review', review);
    const vendor = query("SELECT * FROM users WHERE username = 'approved_guest_vendor'")[0];
    check(approved.text.includes('data-temporary-password') && vendor?.role === 'vendor'
        && Number(vendor.must_change_password) === 1 && approved.headers.get('cache-control') === 'no-store',
    'administrator approves a guest and issues a restricted vendor account');
    check(Number(query("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")[0].total) === 1,
        'guest approval never creates a customer account');
    check(!(await admin.request('/admin/vendor_application_review', review)).text.includes('data-temporary-password')
        && Number(query("SELECT COUNT(*) AS total FROM users WHERE username = 'approved_guest_vendor'")[0].total) === 1,
    'replayed guest approval cannot create a second vendor or reveal credentials again');
    check((await guest.request('/vendor/application')).text.includes('Your vendor account is ready.'),
        'guest sees the approved status without a customer login');
    const customer = new Client();
    await customer.login('existing_customer');
    check((await customer.request('/vendor/application')).text.includes('Existing Customer Store'),
        'existing customer applications remain available to their owners');
    const legacyApplication = query('SELECT id FROM vendor_applications WHERE applicant_user_id = ?', [customerId])[0];
    check((await admin.request('/admin/vendor_application_review', {
        ...review, id: String(legacyApplication.id), username: 'approved_customer_vendor',
    })).text.includes('data-temporary-password'), 'existing customer applications can still be approved');
    check(query('SELECT role FROM users WHERE id = ?', [customerId])[0].role === 'customer',
        'approving an existing customer preserves the customer identity');
    const fifthGuest = new Client();
    await fifthGuest.request('/vendor/apply');
    check((await fifthGuest.request('/vendor/apply', {
        ...applicationData, store_name: 'Fifth Guest Store', business_reg_no: '203001000005',
    })).status === 302, 'guest submission limit permits five successful requests per connection per hour');
    const limitedGuest = new Client();
    await limitedGuest.request('/vendor/apply');
    const blocked = await limitedGuest.request('/vendor/apply', {
        ...applicationData, store_name: 'Blocked Guest Store', business_reg_no: '203001000006',
    });
    check(blocked.status === 200 && blocked.text.includes('Too many applications')
        && query("SELECT id FROM vendor_applications WHERE business_reg_no = '203001000006'").length === 0,
    'persistent guest submission limit survives new sessions and saves no blocked application');
    await stranger.request('/vendor/application_withdraw', {});
    await stranger.request('/vendor/apply');
    check((await stranger.request('/vendor/apply', {
        ...applicationData, store_name: 'Second Guest Store', business_reg_no: '203001000003',
    })).text.includes('Too many applications'),
    'withdraw and resubmit cannot bypass the persistent guest limit');
    query('UPDATE vendor_application_limits SET window_started_at = UTC_TIMESTAMP() - INTERVAL 2 HOUR');
    check((await limitedGuest.request('/vendor/apply', {
        ...applicationData, store_name: 'Later Guest Store', business_reg_no: '203001000006',
    })).status === 302, 'guest applications resume after the submission limit expires');
    check(!/PHP (?:Warning|Fatal error|Parse error|Notice)/i.test(serverOutput),
        'application and approval flows produce no PHP diagnostics');
    console.log(`Verified ${passed} vendor application checks.`);
} finally {
    if (server && server.exitCode === null) {
        const stopped = new Promise(resolve => server.once('exit', resolve));
        server.kill();
        await stopped;
    }
    try {
        query(`DROP DATABASE IF EXISTS ${database}`, [], 'script');
    } finally {
        rmSync(temporary, { recursive: true, force: true });
    }
}
