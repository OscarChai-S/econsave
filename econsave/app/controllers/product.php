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
    render('product/detail', ['title' => $product['name'], 'product' => $product, 'related' => $related]);
}
