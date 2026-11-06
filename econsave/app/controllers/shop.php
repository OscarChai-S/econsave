<?php
// URL: /shop   The whole shop in one place.
// Optional: ?q=search&category=slug&min=0&max=50&instock=1&sort=low&page=2
function shop_index() {
    $q    = get_str('q');
    $slug = get_str('category');
    $sort = get_str('sort');
    if (!in_array($sort, ['new', 'low', 'high', 'name'], true)) $sort = 'new';
    $min = get_str('min');
    $max = get_str('max');
    $min = is_numeric($min) && is_finite((float)$min) && $min >= 0 ? number_format((float)$min, 2, '.', '') : '';
    $max = is_numeric($max) && is_finite((float)$max) && $max >= 0 ? number_format((float)$max, 2, '.', '') : '';
    $priceError = $min !== '' && $max !== '' && (float)$max < (float)$min
        ? 'Max price cannot be lower than Min price.' : '';
    if ($priceError !== '') http_response_code(422);
    $inStock = (get_str('instock') === '1');
    $page = max(1, (int)get_str('page'));

    $category = null;
    if ($slug !== '') {
        $category = category_find_by_slug($slug);
        if ($category === false) db_fail();
        if (!$category) $slug = '';
    }

    $filters = ['q' => $q, 'category_id' => $category ? (int)$category['id'] : 0,
                'min_price' => $min, 'max_price' => $max, 'in_stock' => $inStock];
    $total = $priceError !== '' ? 0 : product_count($filters);
    $categories = category_counts();
    if ($total === false || $categories === false) db_fail();

    $perPage = 12;
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min($page, $pages);
    $products = $priceError !== '' ? [] : product_list($filters + ['sort' => $sort, 'limit' => $perPage, 'offset' => ($page - 1) * $perPage]);
    if ($products === false) db_fail();

    // The current filters as a query string, used by the page links
    $query = array_filter(['q' => $q, 'category' => $slug, 'min' => (string)$min, 'max' => (string)$max,
                           'instock' => $inStock ? '1' : '', 'sort' => ($sort === 'new') ? '' : $sort], 'strlen');

    render('shop/index', [
        'title' => $category ? $category['name'] : 'Shop', 'products' => $products, 'total' => $total,
        'categories' => $categories, 'category' => $category, 'slug' => $slug, 'q' => $q, 'min' => (string)$min,
        'max' => (string)$max, 'priceError' => $priceError, 'inStock' => $inStock, 'sort' => $sort, 'page' => $page, 'pages' => $pages, 'query' => $query,
    ]);
}
