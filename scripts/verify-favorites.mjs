import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';
import { runInNewContext } from 'node:vm';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const php = process.env.ECONSAVE_PHP || (process.platform === 'win32' ? 'C:\\xampp\\php\\php.exe' : 'php');
const database = `econsave_favorites_verify_${randomBytes(6).toString('hex')}`;
const upgradeDatabase = `${database}_upgrade`;
const temporary = mkdtempSync(path.join(os.tmpdir(), 'econsave-favorites-verify-'));
const environment = { ...process.env, ECONSAVE_DB_NAME: database, ECONSAVE_APP_CONFIG: path.join(root, 'app/config/config.php') };
let server;
let serverOutput = '';
let base;
let passed = 0;

function phpRun(code, input = '') {
    const result = spawnSync(php, ['-r', code], { env: environment, input, encoding: 'utf8', windowsHide: true });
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
    echo json_encode($result ? $result->fetch_all(MYSQLI_ASSOC) : ['id' => $statement->insert_id]);
}`, JSON.stringify({ sql, parameters, mode })));
}

function check(condition, label) {
    assert.ok(condition, label);
    passed++;
    console.log(`PASS ${label}`);
}

function shoppingLinks(html, current) {
    const nav = html.match(/<nav [^>]*aria-label="Main navigation"[^>]*>[\s\S]*?<\/nav>/)?.[0] || '';
    const links = nav.match(/<a [^>]*>[\s\S]*?<\/a>/g) || [];
    const cart = links.find(link => link.includes('href="' + base + '/cart"'));
    const favorites = links.find(link => link.includes('href="' + base + '/favorites"'));
    return cart?.includes('class="cart-icon"') && cart.includes('<span class="sr">Cart</span>') && cart.includes('data-cart-count')
        && favorites?.includes('class="heart-icon"') && favorites.includes('<span class="sr">Favorites</span>') && favorites.includes('data-favorites-badge')
        && cart.includes('aria-current="page"') === (current === 'cart')
        && favorites.includes('aria-current="page"') === (current === 'favorites')
        && !html.includes('data-shopping-tab');
}

class Client {
    cookie = '';
    csrf = '';

    async request(route, data, json = false) {
        const response = await fetch(base + route, {
            method: data === undefined ? 'GET' : 'POST',
            headers: { Cookie: this.cookie, ...(json ? { Accept: 'application/json' } : {}) },
            body: data === undefined ? undefined : new URLSearchParams({ csrf: this.csrf, ...data }),
            redirect: 'manual', signal: AbortSignal.timeout(10000),
        });
        for (const cookie of response.headers.getSetCookie()) {
            if (cookie.startsWith('PHPSESSID=')) this.cookie = cookie.split(';')[0];
        }
        const text = await response.text();
        const token = text.match(/name="csrf" value="([a-f0-9]+)"/);
        if (token) this.csrf = token[1];
        return { status: response.status, headers: response.headers, text };
    }

    async login(email) {
        await this.request('/auth/login');
        const result = await this.request('/auth/login', { identifier: email, password: 'VerifyFavorites7!' });
        assert.equal(result.status, 302, result.text);
        assert.equal((await this.request('/account')).status, 200);
    }

    async favorite(id, state = '1') {
        const response = await this.request('/favorites/update', { id: String(id), favorite: state }, true);
        assert.equal(response.status, 200, response.text);
        return JSON.parse(response.text);
    }

    async cart() {
        const response = await this.request('/cart/update', {}, true);
        assert.equal(response.status, 200, response.text);
        return JSON.parse(response.text);
    }
}

async function verifyHeartRequests() {
    const source = readFileSync(path.join(root, 'public/assets/js/main.js'), 'utf8').replace(/\r\n/g, '\n');
    const start = source.indexOf('(function () {\n    const pending = new Set();');
    const end = source.indexOf('// ---------- Settings pop-up', start);
    assert.ok(start >= 0 && end > start);
    const forms = ['1', '2'].map(id => ({
        dataset: { favoriteId: id },
        elements: { favorite: { value: '1' } },
        action: '/favorites/update',
        attributes: {},
        closest() { return this; },
        setAttribute(name, value) { this.attributes[name] = value; },
        removeAttribute(name) { delete this.attributes[name]; },
    }));
    const buttons = forms.map(form => ({
        dataset: { favoriteId: form.dataset.favoriteId, favoriteName: 'Product ' + form.dataset.favoriteId },
        attributes: { 'aria-pressed': 'false' },
        disabled: false,
        setAttribute(name, value) { this.attributes[name] = value; },
    }));
    const requests = [];
    const feedback = [];
    const favoriteBadge = {
        textContent: '',
        hidden: true,
        attributes: {},
        setAttribute(name, value) { this.attributes[name] = value; },
    };
    let submit;
    runInNewContext(source.slice(start, end), {
        document: {
            querySelectorAll(selector) {
                if (selector === '[data-favorite-form]') return forms;
                if (selector === '[data-favorite-button]') return buttons;
                if (selector === '[data-favorites-badge]') return [favoriteBadge];
                return [];
            },
            querySelector() { return null; },
            addEventListener(event, handler) { if (event === 'submit') submit = handler; },
        },
        FormData: class {
            constructor(form) {
                this.id = form.dataset.favoriteId;
                this.favorite = form.elements.favorite.value;
            }
        },
        fetch(url, options) {
            return new Promise((resolve, reject) => requests.push({ options, resolve, reject }));
        },
        showCartFeedback(message, type) { feedback.push({ message, type }); },
        AbortController, setTimeout, clearTimeout,
    });
    const event = form => ({ target: form, preventDefault() {} });
    const respond = (request, favorites) => request.resolve({
        ok: true,
        headers: { get() { return 'application/json'; } },
        async json() { return { ok: true, favorites, message: 'Favorites updated.' }; },
    });
    const first = submit(event(forms[0]));
    const second = submit(event(forms[1]));
    await Promise.resolve();
    check(requests.length === 1 && buttons.every(button => button.disabled),
        'rapid clicks on different hearts queue mutations and disable pending controls');
    respond(requests[0], [1]);
    await first;
    await Promise.resolve();
    check(requests.length === 2 && requests[1].options.body.favorite === '1',
        'the next queued request preserves the original add action');
    respond(requests[1], [2, 1]);
    await second;
    check(buttons.every(button => button.attributes['aria-pressed'] === 'true' && !button.disabled)
        && forms.every(form => form.elements.favorite.value === '0')
        && favoriteBadge.textContent === 2 && !favoriteBadge.hidden
        && buttons[0].attributes['aria-label'].startsWith('Remove ')
        && buttons[1].attributes['aria-label'].startsWith('Remove '),
    'queued responses preserve filled hearts and remove actions');
    const removal = submit(event(forms[0]));
    await Promise.resolve();
    check(requests[2].options.body.favorite === '0', 'a newly filled heart submits a remove action');
    respond(requests[2], [2]);
    await removal;
    check(buttons[0].attributes['aria-pressed'] === 'false' && buttons[1].attributes['aria-pressed'] === 'true'
        && buttons[0].attributes['aria-label'].startsWith('Add '),
        'removing one favorite restores its add action and preserves the other heart state');
    const failed = submit(event(forms[0]));
    const queued = submit(event(forms[1]));
    await Promise.resolve();
    requests[3].reject(new Error('Simulated connection failure'));
    await failed;
    await Promise.resolve();
    check(requests.length === 5 && !buttons[0].disabled && feedback.at(-1).type === 'error',
        'a failed request releases the queue and restores the pending control');
    respond(requests[4], []);
    await queued;
    check(buttons.every(button => !button.disabled && button.attributes['aria-pressed'] === 'false')
        && favoriteBadge.textContent === 0 && favoriteBadge.hidden && favoriteBadge.attributes['aria-label'] === '0 favorites',
        'subsequent heart requests recover after a network error and clear the favorites count');
}

try {
    await verifyHeartRequests();
    const schema = readFileSync(path.join(root, 'database/setup/econsave.sql'), 'utf8');
    query(schema.replaceAll('econsave_db', database), [], 'script');
    const previous = schema.replace(/CREATE TABLE favorite_items \([\s\S]*?;\r?\n/, '');
    assert.notEqual(previous, schema);
    query(previous.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    const migration = readFileSync(path.join(root, 'database/migrations/009_add_favorites.sql'), 'utf8')
        .replaceAll('econsave_db', upgradeDatabase);
    query(migration, [], 'script');
    query(migration, [], 'script');
    check(query(`SHOW CREATE TABLE ${database}.favorite_items`)[0]['Create Table']
        === query(`SHOW CREATE TABLE ${upgradeDatabase}.favorite_items`)[0]['Create Table'],
    'migration 009 is repeatable and matches the fresh-install schema');
    check(!query('SHOW COLUMNS FROM favorite_items').some(column => column.Field === 'qty'),
        'favorites store no quantity');

    const passwordHash = phpRun('echo password_hash("VerifyFavorites7!", PASSWORD_DEFAULT);');
    const firstEmail = 'first-favorites@example.test';
    const secondEmail = 'second-favorites@example.test';
    const firstId = Number(query(`INSERT INTO users (username, full_name, email, phone, password_hash)
        VALUES ('first_favorites', 'First Favorites', ?, '0123456789', ?)`, [firstEmail, passwordHash]).id);
    const secondId = Number(query(`INSERT INTO users (username, full_name, email, phone, password_hash)
        VALUES ('second_favorites', 'Second Favorites', ?, '0123456789', ?)`, [secondEmail, passwordHash]).id);
    query("UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE role='customer'");
    query(`INSERT INTO users (username, full_name, email, phone, password_hash, role)
        VALUES ('staff_favorites', 'Favorites Staff', 'staff-favorites@example.test', '0123456789', ?, 'staff')`, [passwordHash]);
    const productId = Number(query(`INSERT INTO products (category_id, name, description, price, unit, stock)
        VALUES (1, 'Favorite fixture', 'Favorites verification', 4.25, 'each', 9)`).id);
    const extraId = Number(query(`INSERT INTO products (category_id, name, description, price, unit, stock)
        VALUES (1, 'Later favorite', 'Favorites verification', 1.00, 'each', 0)`).id);
    const draftId = Number(query(`INSERT INTO products (category_id, name, description, price, unit, stock, status)
        VALUES (1, 'Private draft', 'Favorites verification', 1.00, 'each', 9, 'draft')`).id);
    const reservation = net.createServer();
    await new Promise((resolve, reject) => {
        reservation.once('error', reject);
        reservation.listen(0, '127.0.0.1', resolve);
    });
    const port = reservation.address().port;
    await new Promise(resolve => reservation.close(resolve));
    const applicationPath = phpRun('require getenv("ECONSAVE_APP_CONFIG"); echo parse_url(BASE_URL, PHP_URL_PATH);');
    assert.match(applicationPath, /^\/[a-z0-9/_-]+$/i);
    base = `http://127.0.0.1:${port}${applicationPath}`;
    const router = path.join(temporary, 'router.php');
    writeFileSync(router, `<?php
$_GET['url'] = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen('${applicationPath}')), '/');
require getenv('ECONSAVE_PUBLIC_DIR') . '/index.php';
`);
    server = spawn(php, ['-d', `session.save_path=${temporary}`, '-S', `127.0.0.1:${port}`, router], {
        env: { ...environment, ECONSAVE_PUBLIC_DIR: path.join(root, 'public') },
        windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'],
    });
    server.stdout.on('data', chunk => { serverOutput += chunk; });
    server.stderr.on('data', chunk => { serverOutput += chunk; });
    server.on('error', error => { serverOutput += error.message; });
    const first = new Client();
    let ready = false;
    for (let attempt = 0; attempt < 40; attempt++) {
        try { ready = (await first.request('/favorites')).status === 200; } catch {}
        if (ready) break;
        await delay(100);
    }
    assert.ok(ready, serverOutput);
    const emptyFavoritesPage = (await first.request('/favorites')).text;
    check(emptyFavoritesPage.includes('No favorites yet') && shoppingLinks(emptyFavoritesPage, 'favorites')
        && emptyFavoritesPage.includes('data-favorites-badge aria-label="0 favorites" hidden'),
        'empty Favorites selects its own heart link and hides the zero count');
    const emptyCartPage = (await first.request('/cart')).text;
    check(shoppingLinks(emptyCartPage, 'cart') && emptyCartPage.includes('data-cart-count aria-label="0 items" hidden')
        && emptyCartPage.includes('<h1>Your cart</h1>') && !emptyCartPage.includes('Your shopping'),
        'the empty Cart page selects the cart icon and links directly to Favorites');
    check(shoppingLinks((await first.request('/')).text) && shoppingLinks((await first.request('/shop')).text),
        'Home and Shop offer separate Cart and Favorites links with neither selected');
    const productPage = await first.request('/product/detail/' + productId);
    check(shoppingLinks(productPage.text) && !productPage.text.split('related-title')[0].includes('data-favorite-button'),
        'product details include both links and keep favorite toggles on product cards');
    check((await first.favorite(productId)).favorites.includes(productId),
        'a guest can favorite a product without a quantity');
    check((await first.favorite(productId)).favorites.filter(id => id === productId).length === 1,
        'repeated add requests do not duplicate favorites');
    check((await first.cart()).count === 0
        && Number(query('SELECT stock FROM products WHERE id = ?', [productId])[0].stock) === 9,
    'favoriting a product leaves the cart and stock unchanged');
    const guestPage = (await first.request('/favorites')).text;
    check(guestPage.includes('aria-label="Remove Favorite fixture from favorites"')
        && guestPage.includes('aria-pressed="true"') && guestPage.includes('data-cart-add')
        && guestPage.split('<main')[1].includes('class="heart-icon"') && !guestPage.includes('data-favorite-label'),
    'favorites render accessible product-card hearts separately from the header link');
    check(shoppingLinks(guestPage, 'favorites')
        && guestPage.includes('data-favorites-badge aria-label="1 favorite"')
        && guestPage.includes('data-favorites-heading>Your favorites</h1>'),
        'Favorites displays its own page title, selected heart link and saved item count');
    check((await new Client().request('/favorites')).text.includes('No favorites yet'),
        'guest sessions have separate favorites');
    const denied = await first.request('/favorites/update', { csrf: 'invalid', id: String(productId), favorite: '0' }, true);
    check(denied.status === 403 && (await first.favorite(productId)).favorites.includes(productId),
        'CSRF rejection leaves favorites intact');
    check((await first.request('/favorites/update', { id: 'invalid', favorite: '1' }, true)).status === 422
        && (await first.request('/favorites/update', { id: String(productId), favorite: 'yes' }, true)).status === 422,
    'malformed product IDs and states are rejected');
    check((await first.request('/favorites/update', { id: String(draftId), favorite: '1' }, true)).status === 409
        && (await first.request('/favorites/update', { id: '4294967295', favorite: '1' }, true)).status === 409,
    'private and missing products cannot be favorited');
    const privateRemoval = await first.request('/favorites/update', { id: String(draftId), favorite: '0' }, true);
    check(privateRemoval.status === 200 && !privateRemoval.text.includes('Private draft'),
        'removing arbitrary private IDs does not reveal unpublished product names');
    check((await first.request('/favorites/update')).status === 302,
        'GET requests cannot mutate favorites');
    const fallback = await first.request('/favorites/update', { id: String(extraId), favorite: '1', back: '//outside.example' });
    check(fallback.status === 302 && fallback.headers.get('location') === base + '/favorites'
        && (await first.request('/favorites')).text.includes('Out of stock'),
    'non-JavaScript posts use a safe redirect and out-of-stock products can be favorites');
    check(JSON.parse((await first.request('/cart/add', { id: String(extraId), qty: '1' }, true)).text).count === 0,
        'out-of-stock favorites cannot be added to the cart');

    await first.login(firstEmail);
    check(query('SELECT * FROM favorite_items WHERE user_id = ?', [firstId]).length === 2,
        'guest favorites merge into the customer account on login');
    await first.favorite(productId);
    check(query('SELECT * FROM favorite_items WHERE user_id = ? AND product_id = ?', [firstId, productId]).length === 1,
        'account favorites cannot contain duplicates');
    const returning = new Client();
    await returning.login(firstEmail);
    check((await returning.request('/favorites')).text.includes('Favorite fixture'),
        'a fresh browser session restores account favorites');
    await first.request('/auth/logout');
    check((await first.request('/favorites')).text.includes('No favorites yet')
        && query('SELECT * FROM favorite_items WHERE user_id = ?', [firstId]).length === 2,
    'logout hides favorites while preserving the account list');
    await first.login(secondEmail);
    check((await first.request('/favorites')).text.includes('No favorites yet'),
        'another account on the same browser has an independent list');
    await first.request('/auth/logout');
    await first.request('/product/detail/' + productId);
    await first.favorite(productId);
    await first.login(firstEmail);
    check(query('SELECT * FROM favorite_items WHERE user_id = ?', [firstId]).length === 2,
        'merging a previously favorited guest product is idempotent');
    await first.request('/cart/add', { id: String(productId), qty: '2' });
    const favoriteCart = await first.cart();
    check(favoritesInDatabase().length === 2 && favoriteCart.count === 1 && favoriteCart.items[0].qty === 2,
        'adding a favorite to the cart keeps it in Favorites');
    const cartPage = (await first.request('/cart')).text;
    check(!cartPage.includes('data-favorite-button') && !cartPage.includes('data-favorite-form')
        && cartPage.includes('data-cart-form') && shoppingLinks(cartPage, 'cart')
        && cartPage.includes('data-favorites-badge aria-label="2 favorites"')
        && cartPage.includes('data-cart-count aria-label="1 item"'),
    'the customer cart keeps quantity controls and accurate separate header counts');
    await first.favorite(productId, '0');
    const unfavoriteCart = await first.cart();
    check(unfavoriteCart.count === 1 && unfavoriteCart.items[0].qty === 2 && favoritesInDatabase().length === 1,
        'removing a favorite leaves cart quantities unchanged');
    check(!(await returning.request('/favorites')).text.includes('data-favorite-card="' + productId + '"'),
        'another active session sees the latest account list');
    await first.favorite(productId);
    await first.request('/cart/update', { remove: String(productId) });
    check((await first.cart()).count === 0 && favoritesInDatabase().length === 2,
        'removing a cart item preserves its favorite');
    query('UPDATE products SET price = 6.75, stock = 0 WHERE id = ?', [productId]);
    const changedPage = (await first.request('/favorites')).text;
    check(changedPage.includes('RM 6.75') && changedPage.includes('Out of stock'),
        'favorites display current prices and availability');
    query("UPDATE products SET status = 'archived' WHERE id = ?", [extraId]);
    check((await first.request('/favorites')).text.includes('No longer available'),
        'archived favorites remain visible with purchasing disabled');
    await first.favorite(extraId, '0');
    check(!favoritesInDatabase().some(row => Number(row.product_id) === extraId),
        'archived products can still be removed from favorites');
    query('UPDATE products SET stock = 9 WHERE id = ?', [productId]);
    await first.request('/cart/add', { id: String(productId), qty: '1' });
    await first.request('/account/address_save', {
        id: '0', label: 'Home', recipient: 'First Favorites', phone: '0123456789',
        line: '123 Verification Street', city: 'Kuala Lumpur', postcode: '50000',
    });
    const checkout = await first.request('/order/checkout');
    check(shoppingLinks(checkout.text, 'cart'), 'checkout selects Cart and keeps Favorites accessible');
    const addressId = checkout.text.match(/name="address_id" value="(\d+)"/)?.[1];
    const delivery = checkout.text.match(/id="co_date" name="date" value="([^"]+)"/);
    const reviewToken = checkout.text.match(/name="review_token" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(addressId && delivery && reviewToken, checkout.text);
    const placed = await first.request('/order/checkout', { address_id: addressId, date: delivery[1], payment: 'cod', review_token: reviewToken });
    check(placed.status === 302 && placed.headers.get('location').includes('/order/view/')
        && favoritesInDatabase().some(row => Number(row.product_id) === productId),
    'checkout preserves favorites after purchasing');
    query("UPDATE users SET password_hash = 'invalidated-for-verification' WHERE id = ?", [firstId]);
    check((await first.request('/favorites')).text.includes('No favorites yet') && favoritesInDatabase().length === 1,
        'session invalidation hides the list without deleting account favorites');
    await first.login(secondEmail);
    check(query('SELECT * FROM favorite_items WHERE user_id = ?', [secondId]).length === 0,
        'an invalidated account list cannot merge into another account');
    await first.request('/auth/logout');
    await first.login('staff_favorites');
    const staffShop = (await first.request('/shop')).text;
    check((await first.request('/favorites')).status === 403
        && (await first.request('/favorites/update', { id: String(productId), favorite: '1' }, true)).status === 403
        && !staffShop.includes('data-favorite-button') && !staffShop.includes('class="favorites-link"')
        && !staffShop.includes('class="cart-link"'),
    'non-shopping roles cannot view or change customer favorites');
    check(!/Fatal error|Warning:|Parse error|Deprecated:/.test(serverOutput),
        'favorites flows produce no unexpected PHP errors');
    console.log(`Verified ${passed} favorites checks using isolated databases and HTTP sessions.`);

    function favoritesInDatabase() {
        return query('SELECT * FROM favorite_items WHERE user_id = ?', [firstId]);
    }
} finally {
    if (server && server.exitCode === null) {
        await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    }
    for (const name of [database, upgradeDatabase]) {
        assert.match(name, /^econsave_favorites_verify_[a-f0-9]{12}(_upgrade)?$/);
        query(`DROP DATABASE IF EXISTS \`${name}\``, [], 'script');
    }
    const resolvedTemporary = path.resolve(temporary);
    assert.ok(resolvedTemporary.startsWith(path.resolve(os.tmpdir()) + path.sep)
        && path.basename(resolvedTemporary).startsWith('econsave-favorites-verify-'));
    rmSync(resolvedTemporary, { recursive: true, force: true });
}
