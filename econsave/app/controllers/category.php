<?php
function category_index() {
    redirect('/#categories');
}

// URL: /category/view/<slug>   (optional ?sort=low|high|name|new)
function category_view($slug = '') {
    $category = category_find_by_slug($slug);
    if ($category === false) db_fail();
    if (!$category) { home_not_found(); return; }

    $sort = $_GET['sort'] ?? 'new';
    if (!is_string($sort)) $sort = 'new';
    $products = product_list(['category_id' => (int)$category['id'], 'sort' => $sort]);
    if ($products === false) db_fail();

    render('category/view', ['title' => $category['name'], 'category' => $category, 'products' => $products, 'sort' => $sort]);
}
