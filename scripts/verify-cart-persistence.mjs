import assert from 'node:assert/strict';
import { spawn, spawnSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { setTimeout as delay } from 'node:timers/promises';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const php = process.env.ECONSAVE_PHP || (process.platform === 'win32' ? 'C:\\xampp\\php\\php.exe' : 'php');
const database = `econsave_cart_verify_${randomBytes(6).toString('hex')}`;
const upgradeDatabase = `${database}_upgrade`;
const temporary = mkdtempSync(path.join(os.tmpdir(), 'econsave-cart-verify-'));
const environment = { ...process.env, ECONSAVE_DB_NAME: database, ECONSAVE_APP_CONFIG: path.join(root, 'app/config/config.php') };
let server;
let serverOutput = '';
let base;
let passed = 0;

function phpRun(code, input = '', extraEnvironment = {}) {
    const result = spawnSync(php, ['-r', code], {
        env: { ...environment, ...extraEnvironment }, input, encoding: 'utf8', windowsHide: true,
    });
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

function checkoutReviewToken(page) {
    const token = page.text.match(/name="review_token" value="([a-f0-9]{64})"/)?.[1];
    assert.ok(token, page.text);
    return token;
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
        const result = await this.request('/auth/login', { identifier: email, password: 'VerifyCart7!' });
        assert.equal(result.status, 302, result.text);
    }

    async cart(data = {}) {
        const result = await this.request('/cart/update', data, true);
        assert.equal(result.status, 200, result.text);
        return JSON.parse(result.text);
    }
}

try {
    const schema = readFileSync(path.join(root, 'database/setup/econsave.sql'), 'utf8');
    query(schema.replaceAll('econsave_db', database), [], 'script');
    const previous = schema.replace(/CREATE TABLE cart_items \([\s\S]*?;\r?\n/, '');
    assert.notEqual(previous, schema);
    query(previous.replaceAll('econsave_db', upgradeDatabase), [], 'script');
    const migration = readFileSync(path.join(root, 'database/migrations/008_add_persistent_carts.sql'), 'utf8')
        .replaceAll('econsave_db', upgradeDatabase);
    query(migration, [], 'script');
    query(migration, [], 'script');
    check(query(`SHOW CREATE TABLE ${database}.cart_items`)[0]['Create Table']
        === query(`SHOW CREATE TABLE ${upgradeDatabase}.cart_items`)[0]['Create Table'],
    'migration 008 is repeatable and matches the fresh cart schema');

    const passwordHash = phpRun('echo password_hash("VerifyCart7!", PASSWORD_DEFAULT);');
    const firstEmail = 'first-cart@example.test';
    const secondEmail = 'second-cart@example.test';
    const firstId = Number(query(`INSERT INTO users (username, full_name, email, phone, password_hash)
        VALUES ('first_cart', 'First Cart', ?, '0123456789', ?)`, [firstEmail, passwordHash]).id);
    const secondId = Number(query(`INSERT INTO users (username, full_name, email, phone, password_hash)
        VALUES ('second_cart', 'Second Cart', ?, '0123456789', ?)`, [secondEmail, passwordHash]).id);
    query("UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE role='customer'");
    const productId = Number(query(`INSERT INTO products (category_id, name, description, price, unit, stock)
        VALUES (1, 'Persistent cart fixture', 'Cart verification', 4.25, 'each', 9)`).id);
    const extraId = Number(query(`INSERT INTO products (category_id, name, description, price, unit, stock)
        VALUES (1, 'Merge cart fixture', 'Cart merge verification', 1.00, 'each', 150)`).id);
    const reservation = net.createServer();
    await new Promise((resolve, reject) => {
        reservation.once('error', reject);
        reservation.listen(0, '127.0.0.1', resolve);
    });
    const port = reservation.address().port;
    await new Promise(resolve => reservation.close(resolve));
    const applicationPath = phpRun('require getenv("ECONSAVE_APP_CONFIG"); echo parse_url(BASE_URL, PHP_URL_PATH);');
    base = `http://127.0.0.1:${port}${applicationPath}`;
    const router = path.join(temporary, 'router.php');
    writeFileSync(router, `<?php
$_GET['url'] = trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), ${applicationPath.length}), '/');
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
        try { ready = (await first.request('/auth/login')).status === 200; } catch {}
        if (ready) break;
        await delay(100);
    }
    assert.ok(ready, serverOutput);
    await first.login(firstEmail);
    const addedCart = JSON.parse((await first.request('/cart/add', { id: String(productId), qty: '2' }, true)).text);
    check(addedCart.count === 1 && addedCart.items.length === 1
        && addedCart.items[0].id === productId && addedCart.items[0].qty === 2 && addedCart.subtotal === 8.5,
    'multiple units of one product count as one cart item while totals include every unit');
    const repeatedCart = JSON.parse((await first.request('/cart/add', { id: String(productId), qty: '1' }, true)).text);
    check(repeatedCart.count === 1 && repeatedCart.items.length === 1 && repeatedCart.items[0].qty === 3,
        'adding the same product again updates its quantity without increasing the item count');
    const distinctCart = JSON.parse((await first.request('/cart/add', { id: String(extraId), qty: '2' }, true)).text);
    check(distinctCart.count === 2 && distinctCart.items.length === 2 && distinctCart.subtotal === 14.75,
        'different products in the same category count separately regardless of their quantities');
    const distinctCartPage = (await first.request('/cart')).text;
    check(/data-cart-count aria-label="2 items"[^>]*>2<\/span>/.test(distinctCartPage)
        && distinctCartPage.includes('data-cart-description>2 items in your cart.')
        && distinctCartPage.match(/<tr data-cart-item\b/g)?.length === 2,
    'the rendered cart badge, description and rows agree on the unique product count');
    const removedCart = await first.cart({ remove: String(extraId) });
    check(removedCart.count === 1 && removedCart.items.length === 1 && removedCart.items[0].qty === 3,
        'removing a product reduces the unique item count while preserving other quantities');
    await first.cart({ [`qty[${productId}]`]: '2' });
    check(Number(query('SELECT qty FROM cart_items WHERE user_id = ? AND product_id = ?', [firstId, productId])[0].qty) === 2,
        'adding a product saves its quantity to the account immediately');
    check(Number(query('SELECT stock FROM products WHERE id = ?', [productId])[0].stock) === 9,
        'saved cart items leave stock available until an order is placed');
    await first.request('/auth/logout');
    check((await first.request('/cart')).text.includes('Your cart is empty'),
        'logout hides the saved account cart from anonymous visitors');
    check(Number(query('SELECT qty FROM cart_items WHERE user_id = ?', [firstId])[0].qty) === 2,
        'logout preserves saved items in the database');
    const returning = new Client();
    await returning.login(firstEmail);
    const restoredCart = await returning.cart();
    check(restoredCart.count === 1 && restoredCart.items[0].qty === 2,
        'a fresh session restores the unique item count and quantity after login');
    await first.login(secondEmail);
    check((await first.cart()).count === 0, 'another account on the same browser has its own empty cart');
    await first.request('/auth/logout');
    await first.request('/auth/login');
    await first.request('/cart/add', { id: String(productId), qty: '1' });
    check(query('SELECT * FROM cart_items WHERE user_id = ?', [secondId]).length === 0,
        'guest shopping does not modify the previously signed-in account');
    await first.login(firstEmail);
    const mergedCart = await first.cart();
    check(mergedCart.count === 1 && mergedCart.items[0].qty === 3, 'guest items merge with the saved cart at login');
    const reloadedCart = await returning.cart();
    check(reloadedCart.count === 1 && reloadedCart.items[0].qty === 3, 'another active session reloads the latest saved cart');
    await first.cart({ [`qty[${productId}]`]: '4' });
    await first.request('/auth/logout');
    await first.login(firstEmail);
    const editedCart = await first.cart();
    check(editedCart.count === 1 && editedCart.items[0].qty === 4, 'quantity edits survive logout and login');
    await first.cart({ remove: String(productId) });
    await first.request('/auth/logout');
    await first.login(firstEmail);
    check((await first.cart()).count === 0, 'removed items stay removed after login');

    phpRun('session_save_path(getenv("CART_SESSION_PATH")); session_id(getenv("CART_SESSION_ID")); session_start();'
        + '$_SESSION["cart"] = [(int)getenv("CART_PRODUCT_ID") => 2]; unset($_SESSION["cart_owner_id"]); session_write_close();',
    '', { CART_SESSION_PATH: temporary, CART_SESSION_ID: first.cookie.split('=')[1], CART_PRODUCT_ID: String(productId) });
    const upgradedCart = await first.cart();
    const upgradedCartAgain = await first.cart();
    check(upgradedCart.count === 1 && upgradedCart.items[0].qty === 2
        && upgradedCartAgain.count === 1 && upgradedCartAgain.items[0].qty === 2,
        'an existing session cart is upgraded once without duplicating items');
    query('UPDATE products SET stock = 1 WHERE id = ?', [productId]);
    check((await first.request('/cart')).text.includes('Only 1 in stock'),
        'restored carts display current stock shortages');
    query('UPDATE products SET stock = 9 WHERE id = ?', [productId]);
    await first.request('/account/address_save', {
        id: '0', label: 'Home', recipient: 'First Cart', phone: '0123456789',
        line: '123 Verification Street', city: 'Kuala Lumpur', postcode: '50000',
    });
    const checkout = await first.request('/order/checkout');
    const addressId = checkout.text.match(/name="address_id" value="(\d+)"/)?.[1];
    const delivery = checkout.text.match(/name="date"[^>]*\bmax="([^"]+)"/)?.[1];
    assert.ok(addressId && delivery, checkout.text);
    const selections = { address_id: addressId, date: delivery, payment: 'bank' };
    const orderData = { ...selections, review_token: checkoutReviewToken(checkout) };
    const orders = () => query('SELECT * FROM orders WHERE user_id = ?', [firstId]);
    const stock = () => Number(query('SELECT stock FROM products WHERE id = ?', [productId])[0].stock);
    const savedCart = () => query('SELECT product_id, qty FROM cart_items WHERE user_id = ? ORDER BY product_id', [firstId])
        .map(row => [Number(row.product_id), Number(row.qty)]);
    const needsReview = page => page.status === 200
        && page.text.includes('Review the updated order summary before placing your order.');

    const missingReview = await first.request('/order/checkout', selections);
    check(needsReview(missingReview) && orders().length === 0 && stock() === 9,
        'checkout requires confirmation from a displayed summary');

    query('UPDATE products SET price = 5.25 WHERE id = ?', [productId]);
    const repriced = await first.request('/order/checkout', orderData);
    const revisedToken = checkoutReviewToken(repriced);
    check(checkout.text.includes('RM 8.50') && needsReview(repriced) && repriced.text.includes('RM 10.50')
        && repriced.text.includes('RM 15.50') && revisedToken !== orderData.review_token
        && orders().length === 0 && stock() === 9,
    'a price changed between checkout display and submission requires review without placing an order or taking stock');
    check(repriced.text.includes(`name="address_id" value="${addressId}"`)
        && repriced.text.includes(`id="co_date" name="date" value="${delivery}"`)
        && repriced.text.includes('value="bank" checked')
        && JSON.stringify(savedCart()) === JSON.stringify([[productId, 2]]),
    'price review preserves the saved cart, address, requested date and payment');
    check(needsReview(await first.request('/order/checkout', orderData)) && orders().length === 0 && stock() === 9,
        'displaying a revised summary does not authorize submitting the earlier form again');

    await returning.cart({ [`qty[${productId}]`]: '3' });
    const quantityChanged = await first.request('/order/checkout', { ...selections, review_token: revisedToken });
    check(needsReview(quantityChanged) && quantityChanged.text.includes('RM 15.75')
        && orders().length === 0 && stock() === 9 && savedCart()[0]?.[1] === 3,
    'a quantity changed in another session requires review and preserves the saved quantity');

    const lockedCartCheck = JSON.parse(phpRun(`
require getenv('ECONSAVE_APP_CONFIG');
require APP_PATH . '/core/database.php';
require APP_PATH . '/models/cart.php';
require APP_PATH . '/models/order.php';
require APP_PATH . '/core/helpers.php';
$ship = ['name' => 'First Cart', 'phone' => '0123456789', 'address' => '123 Verification Street',
         'city' => 'Kuala Lumpur', 'postcode' => '50000', 'slot' => 'Verification', 'payment' => 'bank'];
$items = [['id' => ${productId}, 'qty' => 2, 'price' => 5.25]];
echo json_encode(order_create(${firstId}, $ship, $items, 10.50, 5.00, 15.50));
`));
    check(lockedCartCheck[0] === null && lockedCartCheck[1].includes('items or quantities changed')
        && orders().length === 0 && stock() === 9 && savedCart()[0]?.[1] === 3,
    'the order transaction rejects a quantity change after the request reads the cart');

    query('UPDATE products SET stock = 1 WHERE id = ?', [productId]);
    const outOfStock = await first.request('/order/checkout', { ...selections, review_token: checkoutReviewToken(quantityChanged) });
    check(needsReview(outOfStock) && outOfStock.text.includes('Only 1 of')
        && orders().length === 0 && stock() === 1 && savedCart()[0]?.[1] === 3,
    'a stock shortage requires review and preserves the requested quantity');
    query('UPDATE products SET stock = 9 WHERE id = ?', [productId]);

    await returning.request('/cart/add', { id: String(extraId), qty: '1' });
    const withExtra = await first.request('/order/checkout');
    query("UPDATE products SET status = 'archived' WHERE id = ?", [extraId]);
    const withoutExtra = await first.request('/order/checkout', { ...selections, review_token: checkoutReviewToken(withExtra) });
    check(needsReview(withoutExtra) && !withoutExtra.text.includes('Merge cart fixture')
        && orders().length === 0 && stock() === 9 && Number(query('SELECT stock FROM products WHERE id = ?', [extraId])[0].stock) === 150
        && JSON.stringify(savedCart()) === JSON.stringify([[productId, 3]]),
    'an archived product requires review and leaves the remaining saved cart intact');
    query("UPDATE products SET status = 'live' WHERE id = ?", [extraId]);

    query(`CREATE TRIGGER reject_cart_clear BEFORE DELETE ON cart_items FOR EACH ROW
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cart verification failure'`);
    const failedOrder = await first.request('/order/checkout', { ...selections, review_token: checkoutReviewToken(withoutExtra) });
    check(failedOrder.status === 200 && failedOrder.text.includes('Could not reach the database.')
        && orders().length === 0 && stock() === 9 && savedCart()[0]?.[1] === 3,
    'a failed cart cleanup rolls back the order and stock while retaining saved items');
    query('DROP TRIGGER reject_cart_clear');
    const confirmed = await first.request('/order/checkout', { ...selections, review_token: checkoutReviewToken(failedOrder) });
    const savedOrders = orders();
    const [order] = savedOrders;
    const purchased = order && query('SELECT price, qty FROM order_items WHERE order_id = ?', [Number(order.id)])[0];
    check(confirmed.status === 302 && confirmed.headers.get('location').includes('/order/view/') && savedOrders.length === 1
        && Number(order.subtotal) === 15.75 && Number(order.total) === 20.75 && order.payment_method === 'bank'
        && Number(purchased?.price) === 5.25 && Number(purchased?.qty) === 3 && stock() === 6 && savedCart().length === 0,
    'fresh confirmation places the revised order, deducts stock and clears the saved cart atomically');
    await first.request('/auth/logout');
    await first.login(firstEmail);
    check((await first.cart()).count === 0 && (await returning.cart()).count === 0,
        'purchased items stay cleared after login and in another active session');

    await first.request('/cart/add', { id: String(extraId), qty: '98' });
    await first.request('/auth/logout');
    await first.request('/auth/login');
    await first.request('/cart/add', { id: String(extraId), qty: '5' });
    await first.login(firstEmail);
    const limitedCart = await first.cart();
    check(limitedCart.count === 1 && limitedCart.items[0].qty === 99,
        'merging guest quantities respects the 99-unit limit per product');
    query("UPDATE users SET password_hash = 'invalidated-for-verification' WHERE id = ?", [firstId]);
    check((await first.request('/cart')).text.includes('Your cart is empty')
        && Number(query('SELECT qty FROM cart_items WHERE user_id = ?', [firstId])[0].qty) === 99,
    'invalidating a session hides its cart and preserves the account data');
    await first.login(secondEmail);
    check((await first.cart()).count === 0, 'an invalidated account cart cannot merge into another account');
    query('UPDATE users SET password_hash = ? WHERE id = ?', [passwordHash, firstId]);
    query("UPDATE products SET status = 'archived' WHERE id = ?", [extraId]);
    await first.request('/auth/logout');
    await first.login(firstEmail);
    check((await first.cart()).count === 0
        && query('SELECT * FROM cart_items WHERE user_id = ?', [firstId]).length === 0,
    'archived products are removed from the restored cart and account storage');
    check(!/Fatal error|Warning:|Parse error|Deprecated:/.test(serverOutput),
        'cart flows produce no unexpected PHP errors');
    console.log(`Verified ${passed} cart-persistence checks using isolated databases and HTTP sessions.`);
} finally {
    if (server && server.exitCode === null) {
        await new Promise(resolve => { server.once('exit', resolve); server.kill(); });
    }
    for (const name of [database, upgradeDatabase]) {
        assert.match(name, /^econsave_cart_verify_[a-f0-9]{12}(_upgrade)?$/);
        query(`DROP DATABASE IF EXISTS \`${name}\``, [], 'script');
    }
    const resolvedTemporary = path.resolve(temporary);
    assert.ok(resolvedTemporary.startsWith(path.resolve(os.tmpdir()) + path.sep)
        && path.basename(resolvedTemporary).startsWith('econsave-cart-verify-'));
    rmSync(resolvedTemporary, { recursive: true, force: true });
}
