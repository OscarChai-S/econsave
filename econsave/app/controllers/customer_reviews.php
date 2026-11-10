<?php

function customer_reviews_save() {
    require_role(['customer']);
    post_only();
    customer_verification_required();
    $productId = (int)post_str('product_id');
    $product = product_find($productId);
    if ($product === false) db_fail();
    if (!$product || $product['status'] !== 'live') { home_not_found(); return; }
    $body = post_str('body');
    $rating = post_str('rating');
    $error = customer_review_save((int)$_SESSION['user']['id'], $productId, $rating, $body);
    if ($error) $_SESSION['review_draft'] = ['product_id' => $productId, 'rating' => $rating, 'body' => mb_substr($body, 0, 2000)];
    notice($error ?: 'Customer review saved. Hidden or withdrawn reviews remain hidden until administrator approval.', $error ? 'error' : 'ok');
    redirect('/product/detail/' . $productId . '#customer-reviews');
}

function customer_reviews_withdraw() {
    require_role(['customer']);
    post_only();
    $productId = (int)post_str('product_id');
    if (!db_query("UPDATE customer_reviews SET status = 'hidden', moderation_note = 'Withdrawn by customer; edited reviews require administrator approval.', moderated_by = NULL, moderated_at = UTC_TIMESTAMP() WHERE user_id = ? AND product_id = ?", 'ii', [(int)$_SESSION['user']['id'], $productId])) db_fail();
    notice('Your review has been withdrawn. You can edit it; an administrator must restore its visibility.');
    redirect('/product/detail/' . $productId . '#customer-reviews');
}

function customer_reviews_admin() {
    require_role(['admin']);
    $page = min(100000, max(1, (int)get_str('page')));
    $rows = db_query('SELECT r.*, u.full_name AS customer_name, p.name AS product_name FROM customer_reviews r
        JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id ORDER BY r.id DESC LIMIT 50 OFFSET ' . (($page - 1) * 50));
    if ($rows === false) db_fail();
    render('admin/customer_reviews', ['title' => 'Customer reviews', 'reviews' => $rows, 'page' => $page]);
}

function customer_reviews_moderate() {
    require_role(['admin']);
    post_only();
    $status = post_str('status');
    $note = post_str('note');
    if (!in_array($status, ['visible', 'hidden'], true) || mb_strlen($note) < 3 || mb_strlen($note) > 200) {
        notice('Choose visibility and give a moderation reason of 3 to 200 characters.', 'error');
        redirect('/admin/customer_reviews');
    }
    if (!db_begin()) db_fail();
    $rows = db_query('SELECT id, user_id FROM customer_reviews WHERE id = ? FOR UPDATE', 'i', [(int)post_str('id')]);
    $ok = $rows && db_query('UPDATE customer_reviews SET status = ?, moderation_note = ?, moderated_by = ?, moderated_at = UTC_TIMESTAMP() WHERE id = ?', 'ssii', [$status, $note, (int)$_SESSION['user']['id'], (int)$rows[0]['id']])
        && account_event('customer_review_moderated', (int)$rows[0]['user_id'], $status);
    if (!$ok || !db_commit()) {
        db_rollback();
        notice('This review could not be updated.', 'error');
    } else notice('Review visibility updated.');
    redirect('/admin/customer_reviews');
}
