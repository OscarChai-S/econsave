<?php
function favorites_raw() {
    return $_SESSION['favorites'] ?? [];
}

function favorites_merge($userId, $items) {
    if (!$items) return true;
    if (!db_begin()) return false;
    foreach (array_keys($items) as $id) {
        if (!db_query(
            "INSERT INTO favorite_items (user_id, product_id)
             SELECT ?, id FROM products WHERE id = ? AND status = 'live'
             ON DUPLICATE KEY UPDATE product_id = VALUES(product_id)",
            'ii', [(int)$userId, (int)$id]
        )) {
            db_rollback();
            return false;
        }
    }
    if (db_commit()) return true;
    db_rollback();
    return false;
}

function favorites_restore() {
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    $ownerId = (int)($_SESSION['favorites_owner_id'] ?? 0);
    if (!$userId || !can_buy($_SESSION['user']['role'])) {
        if ($ownerId || $userId) unset($_SESSION['favorites'], $_SESSION['favorites_owner_id']);
        return true;
    }
    if (!$ownerId && !favorites_merge($userId, favorites_raw())) return false;
    $rows = db_query(
        'SELECT product_id FROM favorite_items WHERE user_id = ? ORDER BY created_at DESC, product_id DESC',
        'i', [$userId]
    );
    if ($rows === false) return false;
    $favorites = [];
    foreach ($rows as $row) $favorites[(int)$row['product_id']] = true;
    $_SESSION['favorites'] = $favorites;
    $_SESSION['favorites_owner_id'] = $userId;
    return true;
}

function favorites_has($id) {
    return isset(favorites_raw()[(int)$id]);
}

function favorites_set($id, $favorite) {
    $id = (int)$id;
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    if ($userId) {
        $saved = $favorite
            ? db_query('INSERT INTO favorite_items (user_id, product_id) VALUES (?, ?)
                        ON DUPLICATE KEY UPDATE product_id = VALUES(product_id)', 'ii', [$userId, $id])
            : db_query('DELETE FROM favorite_items WHERE user_id = ? AND product_id = ?', 'ii', [$userId, $id]);
        if (!$saved) return false;
    }
    $items = favorites_raw();
    if ($favorite) {
        if (!isset($items[$id])) $items = [$id => true] + $items;
    } else {
        unset($items[$id]);
    }
    $_SESSION['favorites'] = $items;
    return true;
}

function favorites_details() {
    $products = product_find_many(array_keys(favorites_raw()));
    if ($products === false) return false;
    $items = [];
    foreach (array_keys(favorites_raw()) as $id) {
        if (isset($products[$id])) $items[] = $products[$id];
        elseif (!favorites_set($id, false)) return false;
    }
    return $items;
}
