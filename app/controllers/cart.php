<?php
function cart_wants_json() {
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function cart_json_response($message, $type = 'ok', $status = 200, $checkout = false) {
    $cart = cart_details();
    if ($cart === false) db_fail();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok' => $status < 400,
        'message' => $message,
        'type' => $type,
        'count' => cart_count(),
        'revision' => $_SESSION['cart_draft_revision'] ?? '',
        'items' => array_map(function ($item) {
            return [
                'id' => (int)$item['id'],
                'qty' => (int)$item['qty'],
                'max' => max(1, min(99, (int)$item['stock'])),
                'price' => (float)$item['price'],
                'line' => (float)$item['line'],
            ];
        }, $cart['items']),
        'subtotal' => $cart['subtotal'],
        'delivery' => $cart['delivery'],
        'total' => $cart['total'],
        'checkout' => $checkout && $cart['items'] ? BASE_URL . '/order/checkout' : null,
    ]);
    exit;
}

// URL: /cart
function cart_index() {
    require_shopping_access();
    $cart = cart_details();
    if ($cart === false) db_fail();
    render('cart/index', ['title' => 'Your cart', 'cart' => $cart, 'categories' => category_all()]);
}

// Form post: add one product to the cart.
function cart_do_add() {
    require_shopping_access();
    post_only();
    $id  = (int)post_str('id');
    $quantity = post_str('qty');
    if (!preg_match('/^[0-9]{1,2}$/D', $quantity) || (int)$quantity < 1) {
        cart_invalid_quantity();
    }
    $qty = (int)$quantity;

    $p = product_find($id);
    if ($p === false) db_fail();
    if (!$p || $p['status'] !== 'live' || (int)$p['stock'] < 1) {
        if (cart_wants_json()) cart_json_response('Sorry, that product is not available right now.', 'error', 409);
        notice('Sorry, that product is not available right now.', 'error');
        back_to('/cart');
    }

    $want = (cart_raw()[$id] ?? 0) + $qty;
    $limit = min(99, (int)$p['stock']);
    $type = 'ok';
    if ($want > $limit) {
        if (!cart_set($id, $limit)) db_fail();
        $message = (int)$p['stock'] < 99
            ? 'Only ' . $limit . ' of "' . $p['name'] . '" in stock. Your cart now contains ' . $limit . '.'
            : 'You can have up to 99 of "' . $p['name'] . '" in your cart.';
        $type = 'error';
    } else {
        if (!cart_set($id, $want)) db_fail();
        $message = 'Added "' . $p['name'] . '" to your cart.';
    }
    if (cart_wants_json()) cart_json_response($message, $type);
    notice($message, $type);
    back_to('/cart');
}

// Form post: change quantities, or remove one item (the Remove button sends its product id as "remove").
function cart_do_update() {
    require_shopping_access();
    post_only();
    $cart = cart_details();
    if ($cart === false) db_fail();
    $available = [];
    foreach ($cart['items'] as $item) $available[(int)$item['id']] = (int)$item['stock'];
    $adjusted = false;
    $quantities = $_POST['qty'] ?? [];
    $remove = post_str('remove');
    if ($remove !== '') {
        if (!cart_remove((int)$remove)) db_fail();
    } else {
        if (!is_array($quantities)) cart_invalid_quantity();
        foreach ($quantities as $quantity) {
            if (!is_string($quantity) || !preg_match('/^[0-9]{1,2}$/D', $quantity) || (int)$quantity < 1) {
                cart_invalid_quantity();
            }
        }
        foreach ($quantities as $id => $q) {
            $productId = (int)$id;
            if (!isset($available[$productId])) continue;
            $quantity = (int)$q;
            $saved = min($quantity, $available[$productId]);
            $adjusted = $adjusted || $saved !== $quantity;
            if (!cart_set($productId, $saved)) db_fail();
        }
    }
    if (cart_wants_json()) {
        cart_json_response(
            $adjusted ? 'Stock changed. We adjusted your quantities to what is available. Check your cart before continuing.' : 'Cart saved.',
            $adjusted ? 'error' : 'ok',
            200,
            !$adjusted && post_str('intent') === 'checkout'
        );
    }
    if ($adjusted) {
        notice('Stock changed. We adjusted your quantities to what is available. Check your cart before continuing.', 'error');
        redirect('/cart');
    }
    if (post_str('intent') === 'checkout') redirect('/order/checkout');
    notice('Cart quantities and totals saved.');
    redirect('/cart');
}

function cart_invalid_quantity() {
    $message = 'Enter a whole-number quantity from 1 to 99, without decimals. Your saved cart has not changed.';
    if (cart_wants_json()) cart_json_response($message, 'error', 422);
    notice($message, 'error');
    back_to('/cart');
}
