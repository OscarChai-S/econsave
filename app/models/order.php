<?php
// Model: orders and the numbers shown on dashboards.

function order_statuses() {
    return ['pending', 'packing', 'shipped', 'delivered', 'cancelled'];
}

// Saves an order, takes the stock and writes the items. All of it or none of it.
// $ship = name, phone, address, city, postcode, slot, payment.  Returns [order number or null, error or null].
function order_create($userId, $ship, $items, $subtotal, $delivery, $total) {
    if (!db_begin()) return [null, db_error_message()];
    $lockedItems = [];
    $quantities = [];
    $liveSubtotal = 0.0;
    usort($items, function ($first, $second) { return (int)$first['id'] <=> (int)$second['id']; });
    foreach ($items as $item) {
        $rows = db_query('SELECT * FROM products WHERE id = ? FOR UPDATE', 'i', [(int)$item['id']]);
        if ($rows === false) { db_rollback(); return [null, db_error_message()]; }
        $live = $rows[0] ?? null;
        if (!$live || $live['status'] !== 'live' || (int)$item['qty'] < 1 || (int)$item['qty'] > 99 || (int)$live['stock'] < (int)$item['qty']
            || (int)round((float)$live['price'] * 100) !== (int)round((float)$item['price'] * 100)) {
            db_rollback();
            return [null, 'A product price, availability or stock changed. Review your cart before placing the order again.'];
        }
        $live['qty'] = (int)$item['qty'];
        $quantities[(int)$item['id']] = $live['qty'];
        $lockedItems[] = $live;
        $liveSubtotal += (float)$live['price'] * $live['qty'];
    }
    $liveDelivery = cart_delivery_fee($liveSubtotal);
    if (!$lockedItems || (int)round($subtotal * 100) !== (int)round($liveSubtotal * 100)
        || (int)round($delivery * 100) !== (int)round($liveDelivery * 100)
        || (int)round($total * 100) !== (int)round(($liveSubtotal + $liveDelivery) * 100)) {
        db_rollback();
        return [null, 'Your cart total changed. Review your cart and try again.'];
    }
    $savedQuantities = cart_saved_quantities($userId, true);
    if ($savedQuantities === false) { db_rollback(); return [null, db_error_message()]; }
    if ($savedQuantities !== $quantities) {
        db_rollback();
        return [null, 'Your cart items or quantities changed. Review the updated order summary before placing your order.'];
    }
    $items = $lockedItems;

    $ok = db_query(
        "INSERT INTO orders (user_id, order_no, status, subtotal, delivery_fee, total, ship_name, ship_phone,
                             ship_address, ship_city, ship_postcode, delivery_slot, payment_method)
         VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        'isdddssssss' . 's',
        [(int)$userId, bin2hex(random_bytes(6)), $subtotal, $delivery, $total, $ship['name'], $ship['phone'],
         $ship['address'], $ship['city'], $ship['postcode'], $ship['slot'], $ship['payment']]
    );
    if (!$ok) { db_rollback(); return [null, db_error_message()]; }
    $orderId = db_insert_id();

    foreach ($items as $it) {
        $ok = db_query("UPDATE products SET stock = stock - ? WHERE id = ? AND status = 'live' AND stock >= ?",
                       'iii', [$it['qty'], (int)$it['id'], $it['qty']]);
        if (!$ok || db_affected() !== 1) {
            db_rollback();
            return [null, 'Sorry, "' . $it['name'] . '" does not have enough stock any more. Please update your cart.'];
        }
        $ok = db_query('INSERT INTO order_items (order_id, product_id, vendor_id, name, price, qty) VALUES (?, ?, ?, ?, ?, ?)',
                       'iiisdi',
                       [$orderId, (int)$it['id'], $it['vendor_id'], $it['name'], $it['price'], $it['qty']]);
        if (!$ok) { db_rollback(); return [null, db_error_message()]; }
    }

    $orderNo = 'ES-' . (1000 + $orderId);
    $productIds = array_keys($quantities);
    $marks = implode(',', array_fill(0, count($productIds), '?'));
    if (!db_query('UPDATE orders SET order_no = ? WHERE id = ?', 'si', [$orderNo, $orderId])
        || !db_query("DELETE FROM cart_items WHERE user_id = ? AND product_id IN ($marks)",
                     str_repeat('i', count($productIds) + 1), array_merge([(int)$userId], $productIds))) {
        db_rollback();
        return [null, db_error_message()];
    }
    if (!db_commit()) {
        db_rollback();
        return [null, db_error_message()];
    }
    return [$orderNo, null];
}

function order_find_by_no($no) {
    $rows = db_query('SELECT o.*, u.full_name AS customer FROM orders o JOIN users u ON u.id = o.user_id
                      WHERE o.order_no = ? LIMIT 1', 's', [$no]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function order_find($id) {
    $rows = db_query('SELECT o.*, u.full_name AS customer FROM orders o JOIN users u ON u.id = o.user_id
                      WHERE o.id = ? LIMIT 1', 'i', [(int)$id]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

function order_items($orderId) {
    return db_query('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', 'i', [(int)$orderId]);
}

function order_list_sql() {
    return 'SELECT o.*, u.full_name AS customer,
                   (SELECT COALESCE(SUM(qty), 0) FROM order_items WHERE order_id = o.id) AS item_count
            FROM orders o JOIN users u ON u.id = o.user_id';
}

function orders_for_user($userId, $limit = 0) {
    $sql = order_list_sql() . ' WHERE o.user_id = ? ORDER BY o.id DESC';
    if ($limit) $sql .= ' LIMIT ' . (int)$limit;
    return db_query($sql, 'i', [(int)$userId]);
}

// Newest first. $q searches the order number and the customer's name.
function orders_all($limit = 0, $q = '', $offset = 0) {
    [$where, $types, $params] = orders_all_filter($q);
    $sql = order_list_sql() . $where . ' ORDER BY o.id DESC';
    if ($limit) {
        $sql .= ' LIMIT ? OFFSET ?';
        $types .= 'ii';
        array_push($params, (int)$limit, (int)$offset);
    }
    return db_query($sql, $types, $params);
}

function orders_all_count($q = '') {
    [$where, $types, $params] = orders_all_filter($q);
    $rows = db_query('SELECT COUNT(*) AS n FROM orders o JOIN users u ON u.id = o.user_id' . $where, $types, $params);
    return $rows === false ? false : (int)$rows[0]['n'];
}

function orders_all_filter($q) {
    if ($q === '') return ['', '', []];
    $search = '%' . $q . '%';
    return [' WHERE (o.order_no LIKE ? OR u.full_name LIKE ?)', 'ss', [$search, $search]];
}

// Orders in the given statuses, oldest first (for the fulfilment board).
function orders_by_status($statuses) {
    $marks = implode(',', array_fill(0, count($statuses), '?'));
    return db_query(order_list_sql() . " WHERE o.status IN ($marks) ORDER BY o.id", str_repeat('s', count($statuses)), array_values($statuses));
}

// Orders that contain a vendor's products, with that vendor's share of each order.
// $vendorId = number (one vendor) or null (every vendor, for admins).
function orders_for_vendor($vendorId, $limit = 0) {
    $sql = 'SELECT o.id, o.order_no, o.status, o.created_at, u.full_name AS customer,
                   SUM(oi.qty) AS item_count, SUM(oi.price * oi.qty) AS vendor_total
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            JOIN users u ON u.id = o.user_id';
    $types = ''; $params = [];
    $sql .= ' WHERE ' . scope_sql($vendorId === null ? 'vendors' : (int)$vendorId, $types, $params);
    $sql .= ' GROUP BY o.id, o.order_no, o.status, o.created_at, u.full_name ORDER BY o.id DESC';
    if ($limit) $sql .= ' LIMIT ' . (int)$limit;
    return db_query($sql, $types, $params);
}

// Changes the status of an order. Cancelling puts the stock back. A cancelled order cannot be reopened.
function order_set_status($id, $status) {
    if (!in_array($status, order_statuses(), true)) return false;
    $order = order_find($id);
    if (!$order || $order['status'] === 'cancelled') return false;

    if ($status === 'cancelled') {
        if (!db_begin()) return false;
        $items = order_items($id);
        $ok = ($items !== false) && db_query("UPDATE orders SET status = 'cancelled' WHERE id = ?", 'i', [(int)$id]);
        if ($ok) {
            foreach ($items as $it) {
                if (!db_query('UPDATE products SET stock = stock + ? WHERE id = ?', 'ii', [(int)$it['qty'], (int)$it['product_id']])) {
                    $ok = false;
                    break;
                }
            }
        }
        if (!$ok) { db_rollback(); return false; }
        return db_commit();
    }
    return db_query('UPDATE orders SET status = ? WHERE id = ?', 'si', [$status, (int)$id]);
}

// ---------------------------------------------------------------
// Dashboard numbers
// ---------------------------------------------------------------

// Which order items to count: 'all', 'vendors' (items sold by vendors) or a vendor's id.
function scope_sql($scope, &$types, &$params) {
    if ($scope === 'all') return '1 = 1';
    if ($scope === 'vendors') return 'oi.vendor_id IS NOT NULL';
    $types .= 'i';
    $params[] = (int)$scope;
    return 'oi.vendor_id = ?';
}

// Sales per day for the last 7 days, e.g. ['Mon' => 420, ...]. Returns false if the database failed.
function sales_by_day($scope = 'all') {
    $types = 's';
    $params = [date('Y-m-d 00:00:00', strtotime('-6 days'))];
    $cond = scope_sql($scope, $types, $params);
    $rows = db_query("SELECT DATE(o.created_at) AS d, SUM(oi.price * oi.qty) AS total
                      FROM order_items oi JOIN orders o ON o.id = oi.order_id
                      WHERE o.status <> 'cancelled' AND o.created_at >= ? AND $cond
                      GROUP BY DATE(o.created_at)", $types, $params);
    if ($rows === false) return false;
    $byDay = [];
    foreach ($rows as $r) $byDay[$r['d']] = (float)$r['total'];
    $out = [];
    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $out[date('D', strtotime($day))] = (int)round($byDay[$day] ?? 0);
    }
    return $out;
}

// Money sold since $since (a date-time string, or null for ever), not counting cancelled orders.
function sales_total($scope = 'all', $since = null) {
    $types = ''; $params = [];
    $cond = scope_sql($scope, $types, $params);
    $sql = "SELECT COALESCE(SUM(oi.price * oi.qty), 0) AS s FROM order_items oi
            JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND $cond";
    if ($since !== null) { $sql .= ' AND o.created_at >= ?'; $types .= 's'; $params[] = $since; }
    $rows = db_query($sql, $types, $params);
    return $rows === false ? false : (float)$rows[0]['s'];
}

// Number of orders (with items in scope) that are in one of the given statuses.
function orders_count($scope, $statuses) {
    $types = ''; $params = [];
    $cond = scope_sql($scope, $types, $params);
    $marks = implode(',', array_fill(0, count($statuses), '?'));
    $types .= str_repeat('s', count($statuses));
    $params = array_merge($params, array_values($statuses));
    $rows = db_query("SELECT COUNT(DISTINCT o.id) AS n FROM order_items oi JOIN orders o ON o.id = oi.order_id
                      WHERE $cond AND o.status IN ($marks)", $types, $params);
    return $rows === false ? false : (int)$rows[0]['n'];
}

function orders_count_all_since($since) {
    $rows = db_query('SELECT COUNT(*) AS n FROM orders WHERE created_at >= ?', 's', [$since]);
    return $rows === false ? false : (int)$rows[0]['n'];
}

function orders_count_status($status) {
    $rows = db_query('SELECT COUNT(*) AS n FROM orders WHERE status = ?', 's', [$status]);
    return $rows === false ? false : (int)$rows[0]['n'];
}

// Best sellers: [name, sold].
function top_products($scope = 'all', $limit = 4) {
    $types = ''; $params = [];
    $cond = scope_sql($scope, $types, $params);
    return db_query("SELECT oi.product_id, oi.name, SUM(oi.qty) AS sold
                     FROM order_items oi JOIN orders o ON o.id = oi.order_id
                     WHERE o.status <> 'cancelled' AND $cond
                     GROUP BY oi.product_id, oi.name ORDER BY sold DESC LIMIT " . (int)$limit, $types, $params);
}
