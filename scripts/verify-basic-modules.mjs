import assert from 'node:assert/strict';
import { execFile, spawn, spawnSync } from 'node:child_process';
import { randomBytes, createHash } from 'node:crypto';
import { existsSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';
import { promisify } from 'node:util';
import { verifyAccountMigration, verifyAccountFlows } from './account-checks.mjs';
import { verifySupportInbox } from './admin-support-checks.mjs';
import { verificationQuery } from './verification-database.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const php = process.env.ECONSAVE_PHP || (process.platform === 'win32' ? 'C:\\xampp\\php\\php.exe' : 'php');
const suffix = randomBytes(6).toString('hex');
const database = `econsave_verify_${suffix}`;
const upgradeDatabase = `${database}_upgrade`;
const accountUpgradeDatabase = `${database}_accounts`;
const environment = { ...process.env, ECONSAVE_DB_NAME: database, ECONSAVE_APP_CONFIG: path.join(root, 'app/config/config.php') };
const messages = [];
const photoDirectory = path.join(root, 'storage/profile-photos');
const productDirectory = path.join(root, 'public/uploads/products');
const photoFiles = new Set();
const productFiles = new Set();
const initialPhotos = new Set(existsSync(photoDirectory) ? readdirSync(photoDirectory) : []);
const initialProducts = new Set(readdirSync(productDirectory));
let server;
let smtp;
let serverOutput = '';
let passed = 0;
let base;
let smtpConnections = 0;
let smtpCommands = 0;

const runtimeProbe = spawnSync(php, ['-r', 'echo json_encode(["family" => PHP_OS_FAMILY, "sendmail" => get_cfg_var("sendmail_path")]);'], {
    env: environment, encoding: 'utf8',
});
if (runtimeProbe.error) throw runtimeProbe.error;
assert.equal(runtimeProbe.status, 0, 'PHP runtime is available');
const runtime = JSON.parse(runtimeProbe.stdout);
assert.equal(runtime.family, 'Windows', 'This harness requires Windows PHP native SMTP transport');
assert.equal(runtime.sendmail, false, 'Leave sendmail_path unset/commented out to keep verification on the loopback SMTP capture');
const temporary = mkdtempSync(path.join(os.tmpdir(), 'econsave-verify-'));

const query = verificationQuery(php, environment);

function check(condition, label) {
    assert.ok(condition, label);
    passed++;
    console.log(`PASS ${label}`);
}

async function listen(service) {
    await new Promise((resolve, reject) => {
        service.once('error', reject);
        service.listen(0, '127.0.0.1', resolve);
    });
    return service.address().port;
}

async function close(service) {
    if (service?.listening) await new Promise(resolve => service.close(resolve));
}

class Client {
    cookie = '';
    csrf = '';

    async request(route, data, options = {}) {
        const headers = { ...options.headers };
        if (this.cookie) headers.Cookie = this.cookie;
        let body;
        if (data instanceof FormData) {
            body = data;
        } else if (data !== undefined) {
            body = new URLSearchParams({ csrf: this.csrf, ...data });
        }
        const response = await fetch(base + route, {
            method: data === undefined ? 'GET' : 'POST', body, headers, redirect: 'manual',
            signal: AbortSignal.timeout(15000),
        });
        for (const cookie of response.headers.getSetCookie()) {
            if (cookie.startsWith('PHPSESSID=')) this.cookie = cookie.split(';')[0];
        }
        const bytes = Buffer.from(await response.arrayBuffer());
        const text = bytes.toString('utf8');
        const token = text.match(/name="csrf" value="([a-f0-9]+)"/);
        if (token) this.csrf = token[1];
        return { status: response.status, headers: response.headers, bytes, text };
    }

    async login(identifier, password = 'VerifyBasic7!') {
        await this.request('/auth/login');
        return this.request('/auth/login', { identifier, password });
    }

    async photo(bytes, name = 'photo.png', extra = {}) {
        const form = new FormData();
        form.set('csrf', this.csrf);
        form.set('form', 'photo');
        form.set('photo_action', 'upload');
        form.set('profile_photo', new Blob([bytes], { type: 'image/png' }), name);
        for (const [key, value] of Object.entries(extra)) form.set(key, value);
        return this.request('/account', form);
    }
}

async function resetLink(client, token) {
    const entry = await client.request(`/auth/reset?token=${token}`);
    assert.equal(entry.status, 302);
    assert.ok(entry.headers.get('location').endsWith('/auth/reset'));
    return client.request('/auth/reset');
}

async function reserveRecoveryLink(email, requester) {
    const { stdout } = await promisify(execFile)(php, ['-r', `
require getenv('ECONSAVE_APP_CONFIG');
require APP_PATH . '/core/database.php';
require APP_PATH . '/models/user.php';
require APP_PATH . '/controllers/recovery.php';
$_SERVER['REMOTE_ADDR'] = $argv[2];
$result = recovery_reserve_link($argv[1], 'customer');
echo $result === false ? 'unavailable' : ($result['retry_after'] ?? 'reserved');`, email, requester],
    { env: environment, windowsHide: true });
    return stdout;
}

async function verifyAdminOrderPagination(admin, roles, memberId, orderNo) {
    const fixtures = Array.from({ length: 203 }, (_, index) => [
        index % 2 === 0 ? memberId : roles.customer.id,
        `PAGE-${String(index + 1).padStart(3, '0')}`,
    ]);
    query(`INSERT INTO orders (user_id, order_no, subtotal, delivery_fee, total, ship_name,
            ship_phone, ship_address, ship_city, ship_postcode, delivery_slot, payment_method)
        VALUES ${fixtures.map(() => "(?, ?, 0, 0, 0, 'Pagination fixture', '0123456789', '123 Test Street', 'Kuala Lumpur', '50000', 'Test slot', 'cod')").join(', ')}`,
    fixtures.flat());

    const listPath = '/admin/orders';
    const orderLinks = response => [...response.text.matchAll(/href="([^"]*\/order\/view\/([^"]+))"><strong>/g)];
    const orderNumbers = response => orderLinks(response).map(([, , number]) => number);
    const pageLink = (response, label) => response.text.match(/aria-label="Order pages">([\s\S]*?)<\/nav>/)?.[1]
        .match(new RegExp(`href="([^"]+)">${label}</a>`))?.[1]?.replaceAll('&amp;', '&').slice(base.length);

    const newest = await admin.request(listPath);
    check(newest.status === 200 && orderNumbers(newest).length === 100 && newest.text.includes('Page 1 of 3')
        && !pageLink(newest, 'Previous') && pageLink(newest, 'Next') === `${listPath}?page=2`,
    'admin orders show the first 100 and link to the next page');
    const middle = await admin.request(pageLink(newest, 'Next'));
    const oldest = await admin.request(pageLink(middle, 'Next'));
    const expected = [...fixtures].reverse().map(([, number]) => number).concat(orderNo);
    check(middle.status === 200 && oldest.status === 200 && orderNumbers(middle).length === 100
        && orderNumbers(oldest).length === 4 && pageLink(middle, 'Previous') === listPath
        && pageLink(oldest, 'Previous') === `${listPath}?page=2` && !pageLink(oldest, 'Next')
        && [newest, middle, oldest].flatMap(orderNumbers).join() === expected.join(),
    'all 204 orders remain browsable in newest-first order without gaps or duplicates');
    for (const [index, response] of [newest, middle, oldest].entries()) {
        const [, href, number] = orderLinks(response)[0];
        const detail = await admin.request(href.slice(base.length));
        check(detail.status === 200 && detail.text.includes(`Order ${number}`), `order detail opens from admin page ${index + 1}`);
    }

    const filtered = await admin.request(`${listPath}?q=Updated%20Member`);
    const filteredNext = pageLink(filtered, 'Next');
    check(filtered.status === 200 && orderNumbers(filtered).length === 100
        && new URL(base + filteredNext).searchParams.get('q') === 'Updated Member', 'next page retains the customer search');
    const filteredTail = await admin.request(filteredNext);
    const expectedFiltered = [...fixtures].reverse().filter(([id]) => id === memberId).map(([, number]) => number).concat(orderNo);
    check(filteredTail.status === 200 && [...orderNumbers(filtered), ...orderNumbers(filteredTail)].join() === expectedFiltered.join()
        && new URL(base + pageLink(filteredTail, 'Previous')).searchParams.get('q') === 'Updated Member'
        && !pageLink(filteredTail, 'Next'), 'customer search preserves the order and matches at both page boundaries');
    const exactPage = await admin.request(`${listPath}?q=PAGE-1&page=2`);
    const oneResult = await admin.request(`${listPath}?q=PAGE-001`);
    const noResults = await admin.request(`${listPath}?q=unknown-order&page=2`);
    check(exactPage.status === 200 && orderNumbers(exactPage).length === 100 && !pageLink(exactPage, 'Next')
        && oneResult.status === 200 && orderNumbers(oneResult).join() === 'PAGE-001'
        && noResults.status === 200 && noResults.text.includes('No orders match that search.')
        && !noResults.text.includes('aria-label="Order pages"'), 'order number search handles exact-page, single-match and empty results');
    for (const invalidPage of ['0', '-1', 'abc', '2abc', '2.5']) {
        const result = await admin.request(`${listPath}?page=${invalidPage}`);
        check(result.status === 200 && orderNumbers(result).join() === orderNumbers(newest).join(),
            `invalid admin order page ${invalidPage} uses the first page`);
    }
    const outOfRange = await admin.request(`${listPath}?q=Updated+Member&page=99999999999999999999999`);
    check(outOfRange.status === 200 && orderNumbers(outOfRange).join() === orderNumbers(filteredTail).join(),
        'a page beyond the filtered results uses the last matching page');

    const back = filteredTail.text.match(/name="back" value="([^"]+)"/)?.[1]?.replaceAll('&amp;', '&');
    const orderId = query("SELECT id FROM orders WHERE order_no = 'PAGE-001'")[0].id;
    const updated = await admin.request('/admin/order_status', { id: String(orderId), status: 'packing', back });
    check(back === filteredNext && updated.status === 302 && updated.headers.get('location') === base + filteredNext
        && query('SELECT status FROM orders WHERE id = ?', [orderId])[0].status === 'packing',
    'saving an order status returns to the same filtered page');
    for (const role of ['customer', 'staff', 'vendor']) {
        check((await roles[role].client.request(filteredNext)).status === 403, `${role} cannot access paged admin orders`);
    }
    check((await new Client().request(filteredNext)).status === 302, 'paged admin orders require login');
    query("DELETE FROM orders WHERE order_no LIKE 'PAGE-%'");
}

try {
    const schema = readFileSync(path.join(root, 'database/setup/econsave.sql'), 'utf8');
    query(schema.replaceAll('econsave_db', database), [], 'script');
    const driver = spawnSync(php, ['-r', `
        require getenv('ECONSAVE_APP_CONFIG');
        require APP_PATH . '/core/database.php';
        if (!(db() instanceof PDO) || db()->getAttribute(PDO::ATTR_EMULATE_PREPARES)) exit(1);
        if (!db_query('CREATE TEMPORARY TABLE driver_check (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) UNIQUE, price DECIMAL(8,2), qty INT) ENGINE=InnoDB')) exit(2);
        if (!db_begin() || !db_query('INSERT INTO driver_check (code, price, qty) VALUES (?, ?, ?)', 'sdi', ['abc', 2.25, null])) exit(3);
        if (db_insert_id() !== 1 || db_affected() !== 1) exit(4);
        if (db_first('SELECT price, qty FROM driver_check WHERE id = ?', 'i', [1]) !== ['price' => '2.25', 'qty' => null]) exit(5);
        if (db_query('INSERT INTO driver_check (code) VALUES (?)', 's', ['abc']) !== false || db_last_errno() !== 1062) exit(6);
        db_rollback();
        if (db_count('SELECT COUNT(*) FROM driver_check') !== 0 || db_first('SELECT * FROM driver_check') !== null) exit(7);
    `], { env: environment, encoding: 'utf8', windowsHide: true });
    check(driver.status === 0, driver.status === 0
        ? 'native PDO prepares preserve decimals, nulls, insert IDs, row counts, duplicate errors and rollback'
        : driver.stderr || 'PDO helper check failed at step ' + driver.status);
    const previous = schema.replace(/^\s*profile_photo\s+VARCHAR\(80\)\s+NULL,\r?\n/m, '');
    assert.notEqual(previous, schema);
    query(previous.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    query(readFileSync(path.join(root, 'database/migrations/007_add_profile_photo.sql'), 'utf8')
        .replaceAll('econsave_db', upgradeDatabase), [], 'script');
    const freshTable = query(`SHOW CREATE TABLE ${database}.users`)[0]['Create Table'];
    const upgradedTable = query(`SHOW CREATE TABLE ${upgradeDatabase}.users`)[0]['Create Table'];
    check(freshTable === upgradedTable, 'migration 007 matches the fresh-install users schema');
    verifyAccountMigration({ schema, root, query, check, upgradeDatabase: accountUpgradeDatabase, database });

    smtp = net.createServer(socket => {
        smtpConnections++;
        socket.write('220 Econsave local verification SMTP\r\n');
        let buffer = '';
        let collecting = false;
        let message = [];
        socket.on('data', chunk => {
            buffer += chunk.toString('utf8');
            while (buffer.includes('\r\n')) {
                const boundary = buffer.indexOf('\r\n');
                const line = buffer.slice(0, boundary);
                buffer = buffer.slice(boundary + 2);
                if (collecting) {
                    if (line === '.') {
                        messages.push(message.join('\n'));
                        collecting = false;
                        message = [];
                        socket.write('250 Captured locally\r\n');
                    } else {
                        message.push(line.startsWith('..') ? line.slice(1) : line);
                    }
                } else if (/^DATA$/i.test(line)) {
                    smtpCommands++;
                    collecting = true;
                    socket.write('354 End with a dot\r\n');
                } else if (/^QUIT$/i.test(line)) {
                    smtpCommands++;
                    socket.end('221 Closing\r\n');
                } else {
                    smtpCommands++;
                    socket.write('250 OK\r\n');
                }
            }
        });
        socket.on('error', () => {});
    });
    const smtpPort = await listen(smtp);
    const portReservation = net.createServer();
    const webPort = await listen(portReservation);
    await close(portReservation);
    const pathProbe = spawnSync(php, ['-r', 'require getenv("ECONSAVE_APP_CONFIG"); echo parse_url(BASE_URL, PHP_URL_PATH);'], { env: environment, encoding: 'utf8', windowsHide: true });
    assert.equal(pathProbe.status, 0, pathProbe.stderr);
    const applicationPath = pathProbe.stdout;
    assert.match(applicationPath, /^\/[a-z0-9/_-]+$/i);
    base = `http://127.0.0.1:${webPort}${applicationPath}`;
    Object.assign(environment, {
        ECONSAVE_RESET_MAIL_ENABLED: '1', ECONSAVE_MAIL_MODE: 'php', ECONSAVE_MAIL_FROM: 'verify-sender@example.test', ECONSAVE_PUBLIC_URL: base,
        ECONSAVE_PUBLIC_DIR: path.join(root, 'public'), TMP: temporary, TEMP: temporary,
        ECONSAVE_REGISTRATION_STORAGE: path.join(temporary, 'registrations'),
        ECONSAVE_OWNER_ADMIN_ID: '2', ECONSAVE_OWNER_RECOVERY_EMAIL: 'verify-owner@example.test',
    });
    const router = path.join(temporary, 'router.php');
    writeFileSync(router, `<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($requestPath !== '${applicationPath}' && !str_starts_with($requestPath, '${applicationPath}/')) { http_response_code(404); exit; }
$publicDirectory = realpath(getenv('ECONSAVE_PUBLIC_DIR'));
$asset = realpath($publicDirectory . substr($requestPath, strlen('${applicationPath}')));
$assetTypes = ['css' => 'text/css', 'js' => 'text/javascript', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon'];
if ((str_starts_with($requestPath, '${applicationPath}/assets/') || str_starts_with($requestPath, '${applicationPath}/uploads/products/'))
    && $asset && is_file($asset) && str_starts_with($asset, $publicDirectory . DIRECTORY_SEPARATOR)
    && isset($assetTypes[strtolower(pathinfo($asset, PATHINFO_EXTENSION))])) {
    header('Content-Type: ' . $assetTypes[strtolower(pathinfo($asset, PATHINFO_EXTENSION))]);
    readfile($asset);
    return;
}
$_GET['url'] = trim(substr($requestPath, strlen('${applicationPath}')), '/');
require getenv('ECONSAVE_PUBLIC_DIR') . '/index.php';
`);
    const mailOptions = ['-d', 'SMTP=127.0.0.1', '-d', `smtp_port=${smtpPort}`];
    server = spawn(php, [...mailOptions, '-d', `session.save_path=${temporary}`, '-d', `upload_tmp_dir=${temporary}`,
        '-S', `127.0.0.1:${webPort}`, router], { env: environment, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'] });
    server.stdout.on('data', chunk => { serverOutput += chunk; });
    server.stderr.on('data', chunk => { serverOutput += chunk; });
    server.on('error', error => { serverOutput += error.message; });
    const anonymous = new Client();
    let ready = false;
    for (let attempt = 0; attempt < 40; attempt++) {
        try {
            ready = (await anonymous.request('/auth/login')).status === 200;
            if (ready) break;
        } catch {}
        await delay(100);
    }
    assert.ok(ready, 'Temporary PHP server starts');
    const mailProbe = await new Promise((resolve, reject) => {
        const child = spawn(php, [...mailOptions, path.join(root, 'scripts/check-reset-mail.php'), 'verify-probe@example.test'], {
            env: environment, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'],
        });
        let stdout = '';
        let stderr = '';
        child.stdout.on('data', chunk => { stdout += chunk; });
        child.stderr.on('data', chunk => { stderr += chunk; });
        child.once('error', reject);
        child.once('exit', status => resolve({ status, stdout, stderr }));
    });
    check(mailProbe.status === 0 && mailProbe.stdout.includes('PHP mail accepted')
        && messages.length === 1 && messages[0].includes('configuration probe')
        && Number(query('SELECT COUNT(*) AS count FROM password_reset_tokens')[0].count) === 0,
    'CLI mail probe reaches local capture without creating a reset token');
    messages.length = 0;
    check((await anonymous.request('/admin/users')).status === 302, 'anonymous administrator access requires login');

    const email = `member-${suffix}@example.test`;
    const member = new Client();
    await member.request('/auth/register');
    const registration = await member.request('/auth/register', {
        username: `member-${suffix}`, account_type: 'customer', full_name: 'Verification Member', email, phone: '0123456789',
        password: 'VerifyBasic7!', confirm_password: 'VerifyBasic7!',
    });
    check(registration.status === 302, 'member registration succeeds');
    check(query('SELECT * FROM users WHERE email = ?', [email]).length === 0, 'member is not saved before email confirmation');
    const signupToken = messages.at(-1)?.match(/account\/verify\?token=([a-f0-9]{64})/)?.[1];
    assert.ok(signupToken, 'registration sends a signup verification link');
    check(messages.at(-1).includes(base + '/account/verify?token=' + signupToken)
        && messages.at(-1).match(/account\/verify\?token=/g).length === 1,
        'a custom application URL keeps its own single verification link');
    await member.request(`/account/verify?token=${signupToken}`);
    await member.request('/account/verify');
    check((await member.request('/account/verify', {})).text.includes('Email verified.'), 'member completes signup verification before login');
    const registered = query('SELECT * FROM users WHERE email = ?', [email])[0];
    const memberId = Number(registered.id);
    check(registered.role === 'customer' && registered.password_hash !== 'VerifyBasic7!'
        && /^\$2[aby]\$/.test(registered.password_hash), 'member passwords are hashed and role is Customer');
    check((await member.login(email)).status === 302, 'member can log in');
    await member.request('/account');

    const roles = {};
    for (const role of ['admin', 'staff', 'vendor', 'customer']) {
        const fixtureEmail = `${role}-${suffix}@example.test`;
        const fixture = query(`INSERT INTO users (username,full_name,email,phone,password_hash,role,status,store_name,business_reg_no)
            SELECT ?,?,?,'0123456789',password_hash,?,'active',?,? FROM users WHERE id = ?`,
        [`${role}-${suffix}`, `Verification ${role}`, fixtureEmail, role, role === 'vendor' ? 'Verification Store' : null,
            role === 'vendor' ? '123456789012' : null, memberId]);
        const client = new Client();
        assert.equal((await client.login(`${role}-${suffix}`)).status, 302);
        await client.request('/account');
        roles[role] = { id: Number(fixture.id), client, email: fixtureEmail, username: `${role}-${suffix}` };
    }
    const admin = roles.admin.client;
    query("UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE role='customer'");
    for (const [role, client] of [['member', member], ['staff', roles.staff.client], ['vendor', roles.vendor.client]]) {
        check((await client.request(`/admin/user/${memberId}`)).status === 403, `${role} cannot view administrator member details`);
    }
    check((await admin.request('/admin/user/999999999')).status === 404
        && (await admin.request('/admin/user/invalid')).status === 404, 'missing and invalid member IDs return 404');
    const search = await admin.request(`/admin/users?q=${encodeURIComponent(email)}&role=customer`);
    check(search.text.includes(`/admin/user/${memberId}`) && search.text.includes(email), 'administrator can search members and navigate to details');
    const hostileSearch = await admin.request("/admin/users?q=%27%20OR%201%3D1%20--");
    check(hostileSearch.status === 200 && hostileSearch.text.includes('No one matches'), 'member search treats SQL syntax as text');

    const invalidProfile = await member.request('/account', { form: 'profile', full_name: '1', phone: 'bad' });
    check(invalidProfile.status === 200 && invalidProfile.text.includes('Enter your full name'), 'profile validation rejects invalid fields');
    check((await member.request('/account', { form: 'profile', full_name: 'Updated Member', phone: '0123456789' })).status === 302
        && query('SELECT full_name FROM users WHERE id = ?', [memberId])[0].full_name === 'Updated Member', 'member profile updates persist');
    check((await member.request('/account', { form: 'photo', photo_action: 'upload' })).text.includes('Choose a photo'), 'photo upload requires a file');
    const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', 'base64');
    check((await member.photo(Buffer.from('<?php echo "invalid"; ?>'), 'fake.png')).text.includes('Use a JPG'), 'disguised executable upload is rejected');
    check((await member.photo(Buffer.alloc(2 * 1024 * 1024 + 1), 'large.png')).text.includes('2 MB'), 'oversized profile photo is rejected');
    const wide = Buffer.from(png);
    wide.writeUInt32BE(5000, 16);
    check((await member.photo(wide)).text.includes('4,096 pixels'), 'oversized image dimensions are rejected');
    check((await member.photo(png, 'untrusted.php')).status === 302, 'valid photo with untrusted original filename is stored safely');
    let photo = query('SELECT profile_photo FROM users WHERE id = ?', [memberId])[0].profile_photo;
    photoFiles.add(photo);
    check(/^[a-f0-9]{32}\.png$/.test(photo) && existsSync(path.join(photoDirectory, photo)), 'profile photo uses a generated private filename');
    const ownPhoto = await member.request(`/account/photo/${memberId}`);
    check(ownPhoto.status === 200 && ownPhoto.bytes.equals(png)
        && ownPhoto.headers.get('content-type') === 'image/png'
        && ownPhoto.headers.get('x-content-type-options') === 'nosniff'
        && ownPhoto.headers.get('cache-control') === 'private, no-store', 'owner receives photo with safe image headers');
    check((await roles.customer.client.request(`/account/photo/${memberId}`)).status === 404
        && (await roles.staff.client.request(`/account/photo/${memberId}`)).status === 404
        && (await anonymous.request(`/account/photo/${memberId}`)).status === 302, 'other members, staff and guests cannot read private photos');
    check((await admin.request(`/account/photo/${memberId}`)).bytes.equals(png), 'administrator can view member photo');
    check((await member.request('/account')).text.includes(`/account/photo/${memberId}`)
        && (await admin.request('/admin/users')).text.includes(`/account/photo/${memberId}`), 'account and administrator avatars display uploaded photo');
    const beforeRejected = new Set(readdirSync(photoDirectory));
    query(`CREATE TRIGGER verify_photo_failure BEFORE UPDATE ON users FOR EACH ROW
        BEGIN IF NOT (NEW.profile_photo <=> OLD.profile_photo) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Verification rejection'; END IF; END`);
    try {
        const failedSave = await member.photo(png);
        check(failedSave.text.includes('previous photo has been kept')
            && query('SELECT profile_photo FROM users WHERE id = ?', [memberId])[0].profile_photo === photo
            && existsSync(path.join(photoDirectory, photo))
            && readdirSync(photoDirectory).every(name => beforeRejected.has(name)), 'failed database save preserves old photo and deletes new upload');
    } finally {
        query('DROP TRIGGER verify_photo_failure');
    }
    const previousPhoto = photo;
    assert.equal((await member.photo(png, 'replacement.png', { id: String(roles.admin.id) })).status, 302);
    photo = query('SELECT profile_photo FROM users WHERE id = ?', [memberId])[0].profile_photo;
    photoFiles.add(photo);
    check(photo !== previousPhoto && !existsSync(path.join(photoDirectory, previousPhoto))
        && query('SELECT profile_photo FROM users WHERE id = ?', [roles.admin.id])[0].profile_photo === null,
    'photo replacement deletes old file and ignores another user ID');
    check((await member.photo(png, 'csrf.png', { csrf: 'invalid' })).status === 403
        && query('SELECT profile_photo FROM users WHERE id = ?', [memberId])[0].profile_photo === photo, 'photo changes require CSRF protection');
    check((await member.request('/account', { form: 'photo', photo_action: 'remove' })).status === 302
        && query('SELECT profile_photo FROM users WHERE id = ?', [memberId])[0].profile_photo === null
        && !existsSync(path.join(photoDirectory, photo)), 'photo removal clears reference and deletes the file');
    assert.equal((await member.photo(png)).status, 302);
    photoFiles.add(query('SELECT profile_photo FROM users WHERE id = ?', [memberId])[0].profile_photo);

    const productName = `Verification produce ${suffix}`;
    const productForm = new FormData();
    for (const [key, value] of Object.entries({
        csrf: roles.vendor.client.csrf, name: productName, category_id: '1', price: '3.50', unit: 'each',
        stock: '10', description: 'Verification product', action: 'publish',
    })) productForm.set(key, value);
    productForm.set('photo', new Blob([png], { type: 'image/png' }), 'product.png');
    check((await roles.vendor.client.request('/sell', productForm)).status === 302, 'vendor can submit a product with a photo');
    const product = query('SELECT * FROM products WHERE name = ?', [productName])[0];
    assert.ok(product);
    const productId = Number(product.id);
    productFiles.add(product.image);
    check(existsSync(path.join(productDirectory, product.image)), 'product photo is saved');
    const updatedName = `Updated produce ${suffix}`;
    check((await roles.vendor.client.request(`/sell/edit/${productId}`, {
        name: updatedName, category_id: '1', price: '4.25', unit: 'each', stock: '9',
        description: 'Updated verification product', action: 'publish',
    })).status === 302, 'vendor can update its product details');
    check(query('SELECT status FROM products WHERE id = ?', [productId])[0].status === 'pending',
        'vendor product changes wait for approval');
    assert.equal((await roles.staff.client.request('/staff/review', { id: String(productId), decision: 'approve' })).status, 302);
    check((await admin.request(`/admin/products?q=${suffix}`)).text.includes(updatedName)
        && (await member.request(`/shop?q=${suffix}`)).text.includes(updatedName)
        && (await member.request(`/product/detail/${productId}`)).text.includes(updatedName), 'product listing, details and basic searching work');
    check((await member.request(`/sell/edit/${productId}`)).status === 403
        && (await admin.request(`/sell/edit/${productId}`)).status === 403, 'only the owning vendor can edit the product');
    check((await roles.staff.client.request('/staff')).status === 200
        && (await roles.vendor.client.request('/vendor')).status === 200, 'existing staff and vendor dashboards remain accessible');

    for (const role of ['vendor', 'staff', 'admin']) {
        const client = roles[role].client;
        for (const [route, data] of [
            ['/cart', undefined],
            ['/cart/add', { id: String(productId), qty: '1' }],
            ['/cart/update', { [`qty[${productId}]`]: '2' }],
            ['/order/checkout', undefined],
            ['/order/checkout', { payment: 'cod' }],
            ['/order/history', undefined],
        ]) {
            check((await client.request(route, data)).status === 403, `${role} cannot access customer purchasing: ${route} ${data ? 'POST' : 'GET'}`);
        }
        const storefront = await client.request('/shop');
        check(!storefront.text.includes('data-cart-add') && !storefront.text.includes('class="cart-link"'),
            `${role} has no purchasing controls`);
        check(!(await client.request('/account')).text.includes('/order/history'), `${role} profile has no customer order links`);
        const returningClient = new Client();
        await returningClient.request('/auth/login?next=/order/checkout');
        const roleLogin = await returningClient.login(roles[role].username);
        check(roleLogin.status === 302 && roleLogin.headers.get('location').endsWith('/' + role),
            `${role} login leaves a customer checkout continuation and opens the role dashboard`);
    }
    check((await roles.staff.client.request('/sell')).status === 403
        && (await roles.staff.client.request('/sell', { name: 'Disallowed listing' })).status === 403,
    'staff cannot sell through GET or POST');
    check((await admin.request('/sell')).status === 403
        && (await admin.request('/sell', { name: 'Disallowed house listing' })).status === 403
        && (await admin.request('/sell/archive', { id: String(productId) })).status === 403,
    'administrator cannot access selling endpoints through GET or POST');

    const vendorProductName = `Vendor verification ${suffix}`;
    check((await roles.vendor.client.request('/sell', {
        name: vendorProductName, category_id: '1', price: '2.50', unit: 'each', stock: '20',
        description: 'Vendor ownership and stock verification', action: 'publish', vendor_id: String(roles.admin.id),
    })).status === 302, 'vendor can submit its own listing');
    const vendorProduct = query('SELECT * FROM products WHERE name = ?', [vendorProductName])[0];
    check(Number(vendorProduct.vendor_id) === roles.vendor.id && vendorProduct.status === 'pending',
        'vendor attribution is fixed to the signed-in vendor and requires review');
    const impersonationName = `Disallowed attribution ${suffix}`;
    const impersonation = await admin.request('/sell', {
        name: impersonationName, category_id: '1', price: '2.50', unit: 'each', stock: '20',
        description: 'Must not be published', action: 'publish', vendor_id: String(roles.vendor.id),
    });
    check(impersonation.status === 403
        && query('SELECT id FROM products WHERE name = ?', [impersonationName]).length === 0,
    'administrator cannot create a listing attributed to a vendor');
    const houseProduct = query('SELECT id FROM products WHERE vendor_id IS NULL LIMIT 1')[0];
    assert.ok(houseProduct);
    const reassignment = await admin.request(`/sell/edit/${houseProduct.id}`, {
        name: updatedName, category_id: '1', price: '4.25', unit: 'each', stock: '9',
        description: 'Updated verification product', action: 'publish', vendor_id: String(roles.vendor.id),
    });
    check(reassignment.status === 403
        && query('SELECT vendor_id FROM products WHERE id = ?', [houseProduct.id])[0].vendor_id === null
        && (await roles.vendor.client.request(`/sell/edit/${houseProduct.id}`)).status === 404,
    'house listings cannot be edited or reassigned through Sell');
    check((await admin.request(`/sell/edit/${vendorProduct.id}`)).status === 403
        && (await admin.request(`/sell/edit/${vendorProduct.id}`, {
            name: 'Disallowed vendor edit', category_id: '1', price: '2.50', unit: 'each', stock: '20', action: 'publish',
        })).status === 403
        && query('SELECT status FROM products WHERE id = ?', [vendorProduct.id])[0].status === 'pending',
    'administrator cannot edit or publish a vendor-owned listing through Sell');
    for (const route of ['/admin', '/admin/products', '/admin/users', '/vendor', '/vendor/products', '/staff/inventory', '/support/inbox']) {
        const adminPage = await admin.request(route);
        check(adminPage.status === 200 && !/href="[^"]*\/sell(?:[/"?])/.test(adminPage.text)
            && !adminPage.text.includes('id="nav"') && !adminPage.text.includes('class="nav-toggle"')
            && !adminPage.text.includes('page-navigation'),
        `administrator ${route} has no selling links, header navigation or back strip`);
    }
    check(!(await admin.request('/vendor/products')).text.includes(`/sell/edit/${vendorProduct.id}`),
        'administrator vendor overview does not offer vendor editing');
    await roles.staff.client.request('/staff/restock', { id: String(vendorProduct.id), direction: 'add', quantity: '3' });
    check(Number(query('SELECT stock FROM products WHERE id = ?', [vendorProduct.id])[0].stock) === 20,
        'inventory adjustments cannot bypass pending listing review');
    await roles.staff.client.request('/staff/review', { id: String(vendorProduct.id), decision: 'approve' });

    const quantityClient = new Client();
    await quantityClient.request('/auth/login');
    await quantityClient.request('/cart/add', { id: String(vendorProduct.id), qty: '1' });
    for (const quantity of ['2.5', '0', '-1', '1e2', '2items', '', '100']) {
        const result = await quantityClient.request('/cart/update', { [`qty[${vendorProduct.id}]`]: quantity },
            { headers: { Accept: 'application/json' } });
        check(result.status === 422 && JSON.parse(result.text).items[0].qty === 1,
            `cart rejects invalid quantity without changing saved cart: ${JSON.stringify(quantity)}`);
    }
    const invalidAdd = await quantityClient.request('/cart/add', { id: String(vendorProduct.id), qty: '1.5' },
        { headers: { Accept: 'application/json' } });
    check(invalidAdd.status === 422 && JSON.parse(invalidAdd.text).count === 1, 'add-to-cart rejects fractional quantities');
    const malformedQuantities = await quantityClient.request('/cart/update', { qty: 'invalid' },
        { headers: { Accept: 'application/json' } });
    check(malformedQuantities.status === 422, 'cart rejects a malformed quantity collection');
    await quantityClient.request('/cart/add', { id: String(productId), qty: '1' });
    const mixedQuantities = await quantityClient.request('/cart/update', {
        [`qty[${productId}]`]: '3', [`qty[${vendorProduct.id}]`]: '2.5',
    }, { headers: { Accept: 'application/json' } });
    check(mixedQuantities.status === 422 && JSON.parse(mixedQuantities.text).items.every(item => item.qty === 1),
        'invalid quantity prevents partial changes to other cart items');
    const removal = await quantityClient.request('/cart/update', {
        remove: String(vendorProduct.id), [`qty[${vendorProduct.id}]`]: '2.5',
    }, { headers: { Accept: 'application/json' } });
    check(removal.status === 200 && JSON.parse(removal.text).items.every(item => item.id !== Number(vendorProduct.id)),
        'removing an item works even when its draft quantity is invalid');

    const staff = roles.staff.client;
    const stockOfVendorProduct = () => Number(query('SELECT stock FROM products WHERE id = ?', [vendorProduct.id])[0].stock);
    for (const adjustment of [
        { direction: 'add', quantity: '3', expected: 23 },
        { direction: 'add', quantity: '2', expected: 25 },
        { direction: 'remove', quantity: '5', expected: 20 },
        { direction: 'remove', quantity: '21', expected: 20 },
        { direction: 'add', quantity: '99999', expected: 20 },
        { direction: 'add', quantity: '2.5', expected: 20 },
        { direction: 'add', quantity: '-2', expected: 20 },
        { direction: 'add', quantity: '0', expected: 20 },
        { direction: 'replace', quantity: '3', expected: 20 },
        { stock: '3', expected: 20 },
        { direction: 'remove', quantity: '20', expected: 0 },
        { direction: 'remove', quantity: '1', expected: 0 },
        { direction: 'add', quantity: '99999', expected: 99999 },
        { direction: 'add', quantity: '1', expected: 99999 },
        { direction: 'remove', quantity: '99979', expected: 20 },
    ]) {
        await staff.request('/staff/restock', { id: String(vendorProduct.id), ...adjustment });
        check(stockOfVendorProduct() === adjustment.expected,
            `inventory adjustment preserves correct stock: ${JSON.stringify(adjustment)}`);
    }
    check((await roles.vendor.client.request('/staff/restock', {
        id: String(vendorProduct.id), direction: 'add', quantity: '3',
    })).status === 403, 'vendors cannot use staff inventory adjustments');
    check((await staff.request('/staff/restock', {
        csrf: 'invalid', id: String(vendorProduct.id), direction: 'add', quantity: '3',
    })).status === 403 && stockOfVendorProduct() === 20, 'inventory adjustments require a valid CSRF token');
    for (const [invalidEmail, guidance] of [
        ['a', '3 to 32'],
        ['name@', 'domain'],
        ['name@example', 'domain'],
        ['name @example.com', 'spaces'],
    ]) {
        const response = await quantityClient.request('/auth/login', { identifier: invalidEmail, password: 'VerifyBasic7!' });
        check(response.text.includes(guidance), `email validation explains how to correct ${invalidEmail}`);
    }
    const navigationPage = await member.request(`/product/detail/${productId}`);
    const jquery = navigationPage.text.match(/<script src="([^"]+\/assets\/js\/jquery-[\d.]+\.min\.js)"/);
    check(jquery && jquery[1].startsWith(base + '/') && jquery.index < navigationPage.text.indexOf('/assets/js/main.js')
        && (await fetch(jquery[1])).ok, 'the local jQuery library loads before application handlers');
    const brandMarkup = existsSync(path.join(root, 'public/assets/images/logo.png'))
        ? `<img src="${base}/assets/images/logo.png" alt="Econsave">`
        : '<span class="brand-name">Econsave</span>';
    check(!navigationPage.text.includes('page-navigation') && navigationPage.text.includes(brandMarkup),
        'customer keeps the visible brand without the redundant back strip');
    const vendorPage = await roles.vendor.client.request('/vendor/products');
    check(vendorPage.text.includes('data-confirm-message=') && !/\sonsubmit\s*=/i.test(vendorPage.text),
        'product removal uses the shared confirmation handler');
    check(!vendorPage.text.includes('page-navigation') && vendorPage.text.includes('id="nav"')
        && vendorPage.text.includes(`href="${base}/sell"`),
        'vendor navigation and selling remain available without the back strip');

    await verifySupportInbox({ Client, query, check, admin, roles, suffix, base });

    assert.equal((await member.request('/cart/add', { id: String(productId), qty: '1', back: '/cart' })).status, 302);
    const updatedCart = await member.request('/cart/update', { [`qty[${productId}]`]: '2' }, { headers: { Accept: 'application/json' } });
    const cart = JSON.parse(updatedCart.text);
    check(cart.count === 1 && cart.items[0].qty === 2 && cart.subtotal === 8.5,
        'cart counts unique products while quantity updates calculate totals');
    assert.equal((await member.request('/account/address_save', {
        id: '0', label: 'Verification home', recipient: 'Updated Member', phone: '0123456789',
        line: '123 Verification Street', city: 'Kuala Lumpur', postcode: '50000',
    })).status, 302);
    const checkout = await member.request('/order/checkout');
    check(checkout.text.includes('class="summary summary-static checkout-summary"'), 'checkout summary scrolls normally rather than sticking');
    const addressId = checkout.text.match(/name="address_id" value="(\d+)"/)?.[1];
    const deliveryDate = checkout.text.match(/id="co_date" name="date" value="([^"]+)"/)?.[1];
    const reviewToken = checkout.text.match(/name="review_token" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(addressId && deliveryDate && reviewToken);
    check(!checkout.text.includes('name="slot"') && !checkout.text.includes('Delivery time'),
        'checkout offers a delivery date without a delivery time selection');
    for (const invalidDate of ['', '2000-01-01', '2099-01-01', 'not-a-date']) {
        const rejected = await member.request('/order/checkout', { address_id: addressId, date: invalidDate, payment: 'cod', review_token: reviewToken });
        check(rejected.status === 200 && rejected.text.includes('Choose an available delivery date.')
            && query('SELECT * FROM orders WHERE user_id = ?', [memberId]).length === 0,
        `checkout rejects an unavailable delivery date (${invalidDate || 'empty'}) without creating an order`);
    }
    const addressChange = await member.request('/order/checkout', {
        address_id: addressId, date: deliveryDate, payment: 'bank', review_token: reviewToken, intent: 'address',
    });
    const resumedCheckout = await member.request('/order/checkout');
    check(addressChange.status === 302 && addressChange.headers.get('location').includes('/account?next=checkout#addresses')
        && resumedCheckout.text.includes(`id="co_date" name="date" value="${deliveryDate}"`)
        && resumedCheckout.text.includes('value="bank" checked'),
    'changing the delivery address preserves the requested date and payment without a time selection');
    const resumedReviewToken = resumedCheckout.text.match(/name="review_token" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(resumedReviewToken);
    const placed = await member.request('/order/checkout', { address_id: addressId, date: deliveryDate, payment: 'cod', review_token: resumedReviewToken });
    check(placed.status === 302 && placed.headers.get('location').includes('/order/view/'), 'checkout creates an order without a delivery time or real payment');
    const order = query('SELECT * FROM orders WHERE user_id = ?', [memberId])[0];
    const savedDeliveryDate = new Date(`${deliveryDate}T12:00:00Z`);
    const expectedDelivery = `${['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][savedDeliveryDate.getUTCDay()]}, ${savedDeliveryDate.getUTCDate()} ${savedDeliveryDate.toLocaleString('en-GB', { month: 'short', timeZone: 'UTC' })} ${savedDeliveryDate.getUTCFullYear()}`;
    check(order.delivery_slot === expectedDelivery,
        'the order saves the requested delivery date without assigning a time');
    check(Number(order.total) === 13.5
        && Number(query('SELECT stock FROM products WHERE id = ?', [productId])[0].stock) === 7
        && (await member.request('/cart')).text.includes('Your cart is empty'), 'order saves correct totals, reduces stock and empties cart');
    check((await member.request('/order/history')).text.includes(order.order_no)
        && (await member.request(`/order/view/${order.order_no}`)).text.includes(updatedName), 'member can view order history and details');
    check((await roles.customer.client.request(`/order/view/${order.order_no}`)).status === 404, 'members cannot view another member order');
    check((await admin.request('/admin/orders')).text.includes(order.order_no)
        && (await admin.request(`/order/view/${order.order_no}`)).text.includes(updatedName), 'administrator can list and inspect orders');
    await verifyAdminOrderPagination(admin, roles, memberId, order.order_no);
    const detail = await admin.request(`/admin/user/${memberId}`);
    check(detail.text.includes(email) && detail.text.includes('Verification home') && detail.text.includes(order.order_no)
        && detail.text.includes(`/account/photo/${memberId}`) && !detail.text.includes(registered.password_hash), 'member detail shows contact, photo, address and orders without password hash');
    if (process.argv.includes('--browser')) {
        console.log('Browser verification ready. Test accounts use the fixture password defined in Client.login.');
        console.log(JSON.stringify({ base, customer: email, vendor: roles.vendor.username, staff: roles.staff.username, admin: roles.admin.username, productId, vendorProductId: vendorProduct.id }));
        console.log('Press Enter to finish verification and clean up. This session also expires after five minutes.');
        await new Promise(resolve => {
            const expiry = setTimeout(() => { process.stdin.pause(); resolve(); }, 300000);
            process.stdin.resume();
            process.stdin.once('data', () => { clearTimeout(expiry); process.stdin.pause(); resolve(); });
        });
    }
    for (const role of ['staff', 'vendor', 'customer']) {
        check((await roles[role].client.request('/admin/product_archive', { id: String(productId) })).status === 403,
            `${role} cannot use administrator product moderation`);
    }
    check((await admin.request('/admin/product_archive', { id: String(productId), csrf: 'invalid' })).status === 403
        && query('SELECT status FROM products WHERE id = ?', [productId])[0].status === 'live',
        'administrator product moderation requires CSRF protection');
    assert.equal((await admin.request('/admin/product_archive', { id: String(productId), back: '/admin/products' })).status, 302);
    check(query('SELECT status FROM products WHERE id = ?', [productId])[0].status === 'archived'
        && (await member.request(`/product/detail/${productId}`)).status === 404
        && (await member.request(`/order/view/${order.order_no}`)).text.includes(updatedName), 'product removal archives it and preserves order details');

    await verifyAccountFlows({ Client, query, check, messages, roles, member, memberId, suffix, temporary, resetLink, php, root, environment, serverOutput: () => serverOutput });

    const wrongPassword = await member.request('/account', {
        form: 'password', current_password: 'WrongBasic7!', new_password: 'ChangedBasic8!', confirm_password: 'ChangedBasic8!',
    });
    check(wrongPassword.text.includes('not your current password'), 'password update verifies the current password');
    assert.equal((await member.request('/account', {
        form: 'password', current_password: 'VerifyBasic7!', new_password: 'ChangedBasic8!', confirm_password: 'ChangedBasic8!',
    })).status, 302);
    const oldPasswordClient = new Client();
    check((await oldPasswordClient.login(email)).status === 200
        && (await oldPasswordClient.login(email, 'ChangedBasic8!')).status === 302, 'updated password replaces the old login password');
    const recovery = new Client();
    messages.length = 0;
    await recovery.request('/auth/forgot');
    const requestedReset = await recovery.request('/auth/forgot', { email });
    assert.equal(requestedReset.status, 200);
    const configurationProbe = spawnSync(php, [path.join(root, 'scripts/check-reset-mail.php')], { env: environment, encoding: 'utf8' });
    check(configurationProbe.status === 0, 'reset configuration probe succeeds');
    check(requestedReset.text.includes('If an eligible account matches'),
        `reset request is accepted (unavailable: ${requestedReset.text.includes('currently unavailable')}; email error: ${requestedReset.text.includes('Enter the email')}; database error: ${requestedReset.text.includes('recovery is unavailable')}; throttle: ${requestedReset.text.includes('Too many requests')})`);
    const requestedToken = query('SELECT user_id, used_at FROM password_reset_tokens ORDER BY id DESC LIMIT 1')[0];
    check(Number(requestedToken?.user_id) === memberId,
        `reset token belongs to the fixture member (assigned: ${requestedToken?.user_id !== null}; consumed: ${requestedToken?.used_at !== null})`);
    check(messages.length === 1 && messages[0].includes('Reset your Econsave password'),
        `native PHP mail delivers reset message into local SMTP capture (messages: ${messages.length}; connections: ${smtpConnections}; commands: ${smtpCommands})`);
    const repeatRecovery = new Client();
    await repeatRecovery.request('/auth/forgot');
    const rapidReset = await repeatRecovery.request('/auth/forgot', { email: email.toUpperCase() });
    check(rapidReset.status === 429 && rapidReset.headers.get('retry-after') === '60'
        && rapidReset.text.includes('Wait 60 seconds') && messages.length === 1
        && query('SELECT id FROM password_reset_tokens WHERE user_id = ?', [memberId]).length === 1,
        'reset cooldown prevents duplicate mail and token creation across sessions and email casing');
    const capturedToken = messages[0].match(/token=([a-f0-9]{64})/)?.[1];
    assert.ok(capturedToken);
    const storedToken = query('SELECT token_hash, TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), expires_at) AS minutes FROM password_reset_tokens WHERE user_id = ?', [memberId])[0];
    check(storedToken.token_hash === createHash('sha256').update(capturedToken).digest('hex')
        && storedToken.token_hash !== capturedToken && Number(storedToken.minutes) >= 29, 'reset token is hashed and expires after 30 minutes');
    query('UPDATE password_reset_tokens SET expires_at = UTC_TIMESTAMP() - INTERVAL 1 SECOND, created_at = CURRENT_TIMESTAMP() - INTERVAL 61 SECOND WHERE user_id = ?', [memberId]);
    const resetClient = new Client();
    check((await resetLink(resetClient, capturedToken)).text.includes('expired or has already been used'), 'expired reset link is rejected');
    await recovery.request('/auth/forgot', { email });
    const liveToken = messages.at(-1).match(/token=([a-f0-9]{64})/)[1];
    check(liveToken !== capturedToken && messages.length === 2, 'reset becomes available again after the cooldown');
    query('UPDATE password_reset_tokens SET created_at = CURRENT_TIMESTAMP() - INTERVAL 61 SECOND WHERE user_id = ?', [memberId]);
    await recovery.request('/auth/forgot', { email });
    const otherToken = messages.at(-1).match(/token=([a-f0-9]{64})/)[1];
    const resetPage = await resetLink(resetClient, liveToken);
    check(resetPage.headers.get('referrer-policy') === 'no-referrer'
        && resetPage.text.includes('Save new password'), 'valid reset link moves token into session and suppresses referrers');
    const weakPassword = await resetClient.request('/auth/reset', { password: 'weak', confirm_password: 'weak' });
    check(weakPassword.status === 200 && weakPassword.text.includes('upper-case'), 'reset validates password strength');
    check((await resetClient.request('/auth/reset', { csrf: 'bad', password: 'RecoveredBasic9!', confirm_password: 'RecoveredBasic9!' })).status === 403, 'password reset requires CSRF protection');
    const completed = await resetClient.request('/auth/reset', { password: 'RecoveredBasic9!', confirm_password: 'RecoveredBasic9!' });
    check(completed.status === 302 && completed.headers.get('location').endsWith('/auth/login'), 'captured reset link changes the password');
    check((await member.request('/account')).status === 302
        && (await oldPasswordClient.request('/account')).status === 302, 'reset invalidates previously authenticated sessions');
    check((await resetLink(new Client(), liveToken)).text.includes('expired or has already been used')
        && (await resetLink(new Client(), otherToken)).text.includes('expired or has already been used'), 'reset is single-use and invalidates other account links');
    const newLogin = new Client();
    check((await newLogin.login(email, 'ChangedBasic8!')).status === 200
        && (await newLogin.login(email, 'RecoveredBasic9!')).status === 302, 'only the recovered password can log in');
    check((await newLogin.request('/auth/logout')).status === 302
        && (await newLogin.request('/account')).status === 302, 'logout clears authenticated access');

    query('DELETE FROM password_reset_tokens');
    const sentBeforeUnknown = messages.length;
    const unknown = await recovery.request('/auth/forgot', { email: `unknown-${suffix}@example.test` });
    query("UPDATE users SET status = 'suspended' WHERE id = ?", [roles.customer.id]);
    const suspended = await recovery.request('/auth/forgot', { email: roles.customer.email });
    check(unknown.text.includes('If an eligible account matches') && suspended.text.includes('If an eligible account matches')
        && messages.length === sentBeforeUnknown, 'unknown and suspended accounts get generic response without mail');
    const repeatedUnknown = await recovery.request('/auth/forgot', { email: `unknown-${suffix}@example.test` });
    check(repeatedUnknown.status === rapidReset.status
        && repeatedUnknown.headers.get('retry-after') === rapidReset.headers.get('retry-after')
        && messages.length === sentBeforeUnknown, 'unknown email gets the same cooldown response as a known email');
    for (let count = 0; count < 2; count++) await recovery.request('/auth/forgot', { email: `absent-${count}-${suffix}@example.test` });
    query('CREATE TRIGGER qa_delay_reset_insert BEFORE INSERT ON password_reset_tokens FOR EACH ROW DO SLEEP(0.4)');
    try {
        const sharedRequester = await Promise.all([
            reserveRecoveryLink(`parallel-one-${suffix}@example.test`, '127.0.0.1'),
            reserveRecoveryLink(`parallel-two-${suffix}@example.test`, '127.0.0.1'),
        ]);
        check(sharedRequester.sort().join(',') === '3600,reserved'
            && query('SELECT id FROM password_reset_tokens').length === 5,
            'simultaneous reset requests for different emails share the last hourly requester slot');
        const hourlyBlock = await recovery.request('/auth/forgot', { email });
        check(hourlyBlock.status === 429 && hourlyBlock.headers.get('retry-after') === '3600'
            && hourlyBlock.text.includes('Too many requests') && messages.length === sentBeforeUnknown,
            'recovery throttles the sixth hourly request without sending mail');
        query('DELETE FROM password_reset_tokens');
        const sharedEmail = await Promise.all([
            reserveRecoveryLink(email, '127.0.0.2'),
            reserveRecoveryLink(email, '127.0.0.3'),
        ]);
        check(sharedEmail.sort().join(',') === '60,reserved'
            && query('SELECT id FROM password_reset_tokens').length === 1,
            'simultaneous reset requests from different addresses share the email cooldown');
    } finally {
        query('DROP TRIGGER qa_delay_reset_insert');
    }
    query('DELETE FROM password_reset_tokens');
    await close(smtp);
    const failedDelivery = await recovery.request('/auth/forgot', { email });
    check(failedDelivery.text.includes('If an eligible account matches')
        && query('SELECT used_at FROM password_reset_tokens WHERE user_id = ?', [memberId])[0].used_at !== null
        && serverOutput.includes('transport did not accept a message'), 'failed mail transport invalidates link and records a generic diagnostic');
    const disabled = spawnSync(php, [path.join(root, 'scripts/check-reset-mail.php')], {
        env: { ...environment, ECONSAVE_MAIL_MODE: 'disabled', ECONSAVE_RESET_MAIL_ENABLED: '0' }, encoding: 'utf8',
    });
    check(disabled.status === 1 && disabled.stderr.includes('disabled'), 'CLI probe explains disabled reset configuration');
    const insecure = spawnSync(php, [path.join(root, 'scripts/check-reset-mail.php')], {
        env: { ...environment, ECONSAVE_PUBLIC_URL: 'http://example.test/econsave' }, encoding: 'utf8',
    });
    check(insecure.status === 1 && insecure.stderr.includes('HTTPS'), 'reset configuration rejects insecure public origins');
    const unexpectedErrors = serverOutput.split(/\r?\n/).filter(line => /Fatal error|Warning:|Parse error|Deprecated:/.test(line));
    check(unexpectedErrors.length === 0, 'application routes produce no unexpected PHP errors');
    console.log(`Verified ${passed} basic-module checks using isolated MySQL data and loopback SMTP; no external email was sent.`);
} finally {
    if (server && server.exitCode === null) {
        await new Promise(resolve => {
            server.once('exit', resolve);
            server.kill();
        });
    }
    await close(smtp);
    for (const name of photoFiles) {
        if (/^[a-f0-9]{32}\.(jpg|png|webp)$/.test(name) && !initialPhotos.has(name)) rmSync(path.join(photoDirectory, name), { force: true });
    }
    for (const name of productFiles) {
        if (/^[a-f0-9]{16,32}\.(jpg|png|webp)$/.test(name) && !initialProducts.has(name)) rmSync(path.join(productDirectory, name), { force: true });
    }
    for (const name of [database, upgradeDatabase, accountUpgradeDatabase]) {
        assert.match(name, /^econsave_verify_[a-f0-9]{12}(_upgrade|_accounts)?$/);
        query(`DROP DATABASE IF EXISTS \`${name}\``, [], 'script');
    }
    const resolvedTemporary = path.resolve(temporary);
    assert.ok(resolvedTemporary.startsWith(path.resolve(os.tmpdir()) + path.sep)
        && path.basename(resolvedTemporary).startsWith('econsave-verify-'));
    rmSync(resolvedTemporary, { recursive: true, force: true });
}
