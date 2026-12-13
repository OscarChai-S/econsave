<?php
function favorites_index() {
    require_shopping_access();
    $products = favorites_details();
    if ($products === false) db_fail();
    render('favorites/index', ['title' => 'Favorites', 'products' => $products, 'categories' => category_all()]);
}

function favorites_update() {
    require_shopping_access();
    post_only();
    $id = post_str('id');
    $state = post_str('favorite');
    $message = '';
    $status = 200;
    if (!preg_match('/^[1-9][0-9]{0,9}$/D', $id) || !in_array($state, ['0', '1'], true)) {
        $status = 422;
        $message = 'Choose a product and try again. Your favorites have not changed.';
    } else {
        $product = product_find((int)$id);
        if ($product === false) db_fail();
        if ($state === '1' && (!$product || $product['status'] !== 'live')) {
            $status = 409;
            $message = 'That product is no longer available to add to favorites.';
        } else {
            if (!favorites_set((int)$id, $state === '1')) db_fail();
            $name = $product && $product['status'] === 'live' ? '"' . $product['name'] . '"' : 'The product';
            $message = $state === '1' ? $name . ' added to favorites.' : $name . ' removed from favorites.';
        }
    }
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'ok' => $status < 400,
            'message' => $message,
            'favorites' => array_keys(favorites_raw()),
        ]);
        exit;
    }
    notice($message, $status < 400 ? 'ok' : 'error');
    back_to('/favorites');
}
