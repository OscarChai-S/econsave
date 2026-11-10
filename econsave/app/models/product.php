<?php
// Model: products.

function product_select() {
    return "SELECT p.*, c.slug AS category_slug, c.name AS category_name, u.store_name AS vendor_store,
            (SELECT COUNT(*) FROM customer_reviews r WHERE r.product_id = p.id AND r.status = 'visible') AS rating_count,
            (SELECT AVG(r.rating) FROM customer_reviews r WHERE r.product_id = p.id AND r.status = 'visible') AS rating_average
            FROM products p
            JOIN categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = p.vendor_id";
}

function product_find($id) {
    $rows = db_query(product_select() . ' WHERE p.id = ? LIMIT 1', 'i', [(int)$id]);
    if ($rows === false) return false;
    return $rows[0] ?? null;
}

// Several products at once. Returns [id => row] or false.
function product_find_many($ids) {
    if (!$ids) return [];
    $ids = array_values(array_map('intval', $ids));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_query(product_select() . " WHERE p.id IN ($marks)", str_repeat('i', count($ids)), $ids);
    if ($rows === false) return false;
    $byId = [];
    foreach ($rows as $row) $byId[(int)$row['id']] = $row;
    return $byId;
}

// Builds the WHERE part shared by product_list() and product_count().
// Filters: statuses (default ['live']), category_id, vendor_id, vendor_only, q (search words),
//          min_price, max_price, in_stock. $types and $params are filled in for db_query().
function product_filter_sql($f, &$types, &$params) {
    $statuses = $f['statuses'] ?? ['live'];
    $where = ['p.status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')'];
    $types .= str_repeat('s', count($statuses));
    foreach ($statuses as $s) $params[] = $s;

    if (!empty($f['category_id'])) { $where[] = 'p.category_id = ?'; $types .= 'i'; $params[] = (int)$f['category_id']; }
    if (!empty($f['vendor_id']))   { $where[] = 'p.vendor_id = ?';   $types .= 'i'; $params[] = (int)$f['vendor_id']; }
    if (!empty($f['vendor_only'])) { $where[] = 'p.vendor_id IS NOT NULL'; }
    if (isset($f['q']) && $f['q'] !== '') { $where[] = 'p.name LIKE ?'; $types .= 's'; $params[] = '%' . $f['q'] . '%'; }
    if (isset($f['min_price']) && $f['min_price'] !== '') { $where[] = 'p.price >= ?'; $types .= 'd'; $params[] = (float)$f['min_price']; }
    if (isset($f['max_price']) && $f['max_price'] !== '') { $where[] = 'p.price <= ?'; $types .= 'd'; $params[] = (float)$f['max_price']; }
    if (!empty($f['in_stock'])) { $where[] = 'p.stock > 0'; }
    return implode(' AND ', $where);
}

// Also: sort (new, old, low, high, name, stock), limit, offset
function product_list($f = []) {
    $types = '';
    $params = [];
    $where = product_filter_sql($f, $types, $params);

    $orders = ['new' => 'p.id DESC', 'low' => 'p.price ASC', 'high' => 'p.price DESC',
               'name' => 'p.name ASC', 'old' => 'p.id ASC', 'stock' => 'p.stock ASC, p.name ASC'];
    $order = $orders[$f['sort'] ?? 'new'] ?? $orders['new'];

    $sql = product_select() . ' WHERE ' . $where . ' ORDER BY ' . $order;
    if (!empty($f['limit'])) {
        $sql .= ' LIMIT ' . (int)$f['limit'];
        if (!empty($f['offset'])) $sql .= ' OFFSET ' . (int)$f['offset'];
    }
    return db_query($sql, $types, $params);
}

// How many products match the same filters.
function product_count($f = []) {
    $types = '';
    $params = [];
    $where = product_filter_sql($f, $types, $params);
    $rows = db_query('SELECT COUNT(*) AS n FROM products p WHERE ' . $where, $types, $params);
    return $rows === false ? false : (int)$rows[0]['n'];
}

// $d keys: vendor_id (or null), category_id, name, description, price, unit, stock, icon, image, status, review_note
function product_create($d) {
    return db_query(
        'INSERT INTO products (vendor_id, category_id, name, description, price, unit, stock, icon, image, status, review_note, brand, ingredients, storage, origin)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'iissdsissssssss',
        [$d['vendor_id'], $d['category_id'], $d['name'], $d['description'], $d['price'],
         $d['unit'], $d['stock'], $d['icon'], $d['image'], $d['status'], $d['review_note'], $d['brand'] ?? '', $d['ingredients'] ?? '', $d['storage'] ?? '', $d['origin'] ?? '']
    );
}

function product_update($id, $d) {
    return db_query(
        'UPDATE products SET vendor_id = ?, category_id = ?, name = ?, description = ?, price = ?,
                unit = ?, stock = ?, icon = ?, image = ?, status = ?, review_note = ?, brand = ?, ingredients = ?, storage = ?, origin = ? WHERE id = ?',
        'iissdsissssssssi',
        [$d['vendor_id'], $d['category_id'], $d['name'], $d['description'], $d['price'],
         $d['unit'], $d['stock'], $d['icon'], $d['image'], $d['status'], $d['review_note'], $d['brand'] ?? '', $d['ingredients'] ?? '', $d['storage'] ?? '', $d['origin'] ?? '', (int)$id]
    );
}

// Products are never deleted (old orders still refer to them). Archived products are hidden.
function product_archive($id) {
    return db_query("UPDATE products SET status = 'archived' WHERE id = ?", 'i', [(int)$id]);
}

function product_adjust_stock($id, $change) {
    return db_query(
        "UPDATE products SET stock = stock + ? WHERE id = ? AND stock + ? BETWEEN 0 AND 99999 AND status IN ('live', 'draft')",
        'iii', [(int)$change, (int)$id, (int)$change]
    );
}

// $vendorId: null = every product, number = that vendor's products
function product_count_live($vendorId = null) {
    if ($vendorId === null) {
        $rows = db_query("SELECT COUNT(*) AS n FROM products WHERE status = 'live'");
    } else {
        $rows = db_query("SELECT COUNT(*) AS n FROM products WHERE status = 'live' AND vendor_id = ?", 'i', [(int)$vendorId]);
    }
    return $rows === false ? false : (int)$rows[0]['n'];
}

// Staff decision on a listing waiting for review: 'live' (approved) or 'rejected' (with a reason).
function product_set_review($id, $status, $note) {
    return db_query('UPDATE products SET status = ?, review_note = ? WHERE id = ? AND status = ?',
                    'ssis', [$status, $note, (int)$id, 'pending']);
}

// How many products have this status. $vendorId: null = every product, number = that vendor's.
function product_count_status($status, $vendorId = null) {
    if ($vendorId === null) {
        $rows = db_query('SELECT COUNT(*) AS n FROM products WHERE status = ?', 's', [$status]);
    } else {
        $rows = db_query('SELECT COUNT(*) AS n FROM products WHERE status = ? AND vendor_id = ?', 'si', [$status, (int)$vendorId]);
    }
    return $rows === false ? false : (int)$rows[0]['n'];
}
