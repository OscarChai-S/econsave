<?php
// URL: /product   (all products; optional ?q=search words and ?sort=)
function product_index() {
    $q    = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'new';
    $products = product_list(['q' => $q, 'sort' => $sort]);
    if ($products === false) db_fail();
    render('product/list', ['title' => 'All products', 'products' => $products, 'q' => $q, 'sort' => $sort]);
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
    render('product/detail', ['title' => $product['name'], 'product' => $product, 'related' => $related]);
}
