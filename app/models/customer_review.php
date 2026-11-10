<?php

function customer_review_eligible($userId, $productId) {
    $rows = db_query("SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN users u ON u.id = o.user_id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'delivered' AND u.role = 'customer' AND u.status = 'active' LIMIT 1", 'ii', [(int)$userId, (int)$productId]);
    return $rows === false ? false : !empty($rows);
}

function customer_review_own($userId, $productId) {
    $rows = db_query('SELECT * FROM customer_reviews WHERE user_id = ? AND product_id = ?', 'ii', [(int)$userId, (int)$productId]);
    return $rows === false ? false : ($rows[0] ?? null);
}

function customer_reviews_for($productId, $page = 1) {
    return db_query("SELECT r.*, u.full_name AS customer_name FROM customer_reviews r JOIN users u ON u.id = r.user_id
        WHERE r.product_id = ? AND r.status = 'visible' ORDER BY r.id DESC LIMIT 20 OFFSET " . (max(0, $page - 1) * 20), 'i', [(int)$productId]);
}

function customer_review_save($userId, $productId, $rating, $body) {
    if (!ctype_digit((string)$rating) || (int)$rating < 1 || (int)$rating > 5) return 'Choose a rating from 1 to 5.';
    if (mb_strlen($body) < 3 || mb_strlen($body) > 2000) return 'Write a review of 3 to 2,000 characters.';
    if (!db_begin()) return db_error_message();
    $users = db_query('SELECT role, email_verified_at, status FROM users WHERE id = ? FOR UPDATE', 'i', [(int)$userId]);
    $user = $users[0] ?? null;
    $eligible = $user && $user['role'] === 'customer' && $user['status'] === 'active' && $user['email_verified_at']
        && customer_review_eligible($userId, $productId);
    if (!$eligible) { db_rollback(); return 'Only verified customers with a delivered purchase can review this product.'; }
    $ok = db_query("INSERT INTO customer_reviews (user_id, product_id, rating, body) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE rating = VALUES(rating), body = VALUES(body)", 'iiis', [(int)$userId, (int)$productId, (int)$rating, $body]);
    if (!$ok || !db_commit()) { db_rollback(); return db_error_message(); }
    return null;
}
