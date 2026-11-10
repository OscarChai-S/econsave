<?php
// URL: /product   (the old list page: the shop replaces it)
function product_index() {
    redirect('/shop');
}

// URL: /product/detail/<id>
function product_detail($id = 0) {
    $product = product_find($id);
    if ($product === false) db_fail();
    if (!$product || $product['status'] !== 'live') { home_not_found(); return; }

    $same = product_list(['category_id' => (int)$product['category_id'], 'limit' => 5]);
    if ($same === false) db_fail();
    $related = [];
    foreach ($same as $p) {
        if ($p['id'] !== $product['id'] && count($related) < 4) $related[] = $p;
    }
    $images = product_images_for($product);
    $reviewPage = min(100000, max(1, (int)get_str('review_page')));
    $customerReviews = customer_reviews_for((int)$product['id'], $reviewPage);
    $customerId = ($_SESSION['user']['role'] ?? '') === 'customer' ? (int)$_SESSION['user']['id'] : 0;
    $ownReview = $customerId ? customer_review_own($customerId, (int)$product['id']) : null;
    $reviewEligible = $customerId ? customer_review_eligible($customerId, (int)$product['id']) : false;
    if ($images === false || $customerReviews === false || $ownReview === false) db_fail();
    $reviewDraft = ($_SESSION['review_draft']['product_id'] ?? 0) === (int)$product['id'] ? $_SESSION['review_draft'] : null;
    unset($_SESSION['review_draft']);
    render('product/detail', ['title' => $product['name'], 'product' => $product, 'related' => $related,
        'images' => $images, 'customerReviews' => $customerReviews, 'ownReview' => $ownReview,
        'reviewEligible' => $reviewEligible, 'reviewDraft' => $reviewDraft, 'reviewPage' => $reviewPage]);
}
