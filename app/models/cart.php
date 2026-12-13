<?php
// Model: the shopping cart.

function cart_merge($userId, $items) {
    if (!$items) return true;
    if (!db_begin()) return false;
    foreach ($items as $id => $qty) {
        $ok = db_query(
            "INSERT INTO cart_items (user_id, product_id, qty)
             SELECT ?, id, LEAST(99, stock, ?) FROM products WHERE id = ? AND status = 'live' AND stock > 0
             ON DUPLICATE KEY UPDATE qty = LEAST(99, cart_items.qty + VALUES(qty))",
            'iii', [(int)$userId, max(1, min(99, (int)$qty)), (int)$id]
        );
        if (!$ok) { db_rollback(); return false; }
    }
    if (db_commit()) return true;
    db_rollback();
    return false;
}

function cart_saved_quantities($userId, $lock = false) {
    $sql = 'SELECT product_id, qty FROM cart_items WHERE user_id = ? ORDER BY product_id';
    $rows = db_query($sql . ($lock ? ' FOR UPDATE' : ''), 'i', [(int)$userId]);
    if ($rows === false) return false;
    $cart = [];
    foreach ($rows as $row) $cart[(int)$row['product_id']] = (int)$row['qty'];
    return $cart;
}

function cart_restore() {
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    $ownerId = (int)($_SESSION['cart_owner_id'] ?? 0);
    if (!$userId) {
        if ($ownerId) unset($_SESSION['cart'], $_SESSION['cart_owner_id'], $_SESSION['cart_draft_revision']);
        return true;
    }
    if (!can_buy($_SESSION['user']['role'])) {
        unset($_SESSION['cart'], $_SESSION['cart_owner_id'], $_SESSION['cart_draft_revision']);
        return true;
    }
    if (!$ownerId && !cart_merge($userId, cart_raw())) return false;
    $cart = cart_saved_quantities($userId);
    if ($cart === false) return false;
    if ($ownerId !== $userId || $cart !== cart_raw() || !isset($_SESSION['cart_draft_revision'])) {
        $_SESSION['cart_draft_revision'] = bin2hex(random_bytes(8));
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_owner_id'] = $userId;
    return true;
}

function cart_raw() {
    return $_SESSION['cart'] ?? [];
}

function cart_count() {
    return count(cart_raw());
}

function cart_add($id, $qty) {
    return cart_set($id, (cart_raw()[(int)$id] ?? 0) + $qty);
}

function cart_set($id, $qty) {
    $id = (int)$id;
    $qty = max(0, min(99, (int)$qty));
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    if ($userId) {
        $ok = $qty > 0
            ? db_query('INSERT INTO cart_items (user_id, product_id, qty) VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE qty = VALUES(qty)', 'iii', [$userId, $id, $qty])
            : db_query('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?', 'ii', [$userId, $id]);
        if (!$ok) return false;
    }
    $cart = cart_raw();
    if ($qty <= 0) {
        unset($cart[(int)$id]);
    } else {
        $cart[(int)$id] = min(99, $qty);
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_draft_revision'] = bin2hex(random_bytes(8));
    return true;
}

function cart_remove($id) {
    return cart_set($id, 0);
}

function cart_clear() {
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    if ($userId && !db_query('DELETE FROM cart_items WHERE user_id = ?', 'i', [$userId])) return false;
    $_SESSION['cart'] = [];
    $_SESSION['cart_draft_revision'] = bin2hex(random_bytes(8));
    return true;
}

function cart_delivery_fee($subtotal) {
    return ($subtotal <= 0 || $subtotal >= FREE_DELIVERY_FROM) ? 0.0 : (float)DELIVERY_FEE;
}

// The cart with prices from the database. Returns false if the database failed.
// Each item is a product row plus: qty, line (price x qty), short (true when stock is lower than qty).
function cart_details() {
    $raw = cart_raw();
    $products = product_find_many(array_keys($raw));
    if ($products === false) return false;

    $items = [];
    $subtotal = 0.0;
    foreach ($raw as $id => $qty) {
        $p = $products[(int)$id] ?? null;
        if (!$p || $p['status'] !== 'live') {      // product was removed or archived meanwhile
            if (!cart_remove($id)) return false;
            continue;
        }
        $p['qty']   = (int)$qty;
        $p['line']  = $p['price'] * $qty;
        $p['short'] = ((int)$qty > (int)$p['stock']);
        $subtotal  += $p['line'];
        $items[] = $p;
    }
    $delivery = cart_delivery_fee($subtotal);
    return ['items' => $items, 'subtotal' => $subtotal, 'delivery' => $delivery, 'total' => $subtotal + $delivery];
}
