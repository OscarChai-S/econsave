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
    $cart = cart_details();
    if ($cart === false) db_fail();
    render('cart/index', ['title' => 'Your cart', 'cart' => $cart]);
}

// Form post: add one product to the cart.
function cart_do_add() {
    post_only();
    $id  = (int)post_str('id');
    $qty = max(1, min(99, (int)post_str('qty')));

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
        cart_set($id, $limit);
        $message = (int)$p['stock'] < 99
            ? 'Only ' . $limit . ' of "' . $p['name'] . '" in stock. Your cart now contains ' . $limit . '.'
            : 'You can have up to 99 of "' . $p['name'] . '" in your cart.';
        $type = 'error';
    } else {
        cart_set($id, $want);
        $message = 'Added "' . $p['name'] . '" to your cart.';
    }
    if (cart_wants_json()) cart_json_response($message, $type);
    notice($message, $type);
    back_to('/cart');
}

// Form post: change quantities, or remove one item (the Remove button sends its product id as "remove").
function cart_do_update() {
    post_only();
    $cart = cart_details();
    if ($cart === false) db_fail();
    $available = [];
    foreach ($cart['items'] as $item) $available[(int)$item['id']] = (int)$item['stock'];
    $adjusted = false;
    $quantities = $_POST['qty'] ?? [];
    if (is_array($quantities)) {
        foreach ($quantities as $id => $q) {
            $productId = (int)$id;
            if (!isset($available[$productId]) || !is_scalar($q)) continue;
            $quantity = max(1, min(99, (int)$q));
            $saved = min($quantity, $available[$productId]);
            $adjusted = $adjusted || $saved !== $quantity;
            cart_set($productId, $saved);
        }
    }
    if (post_str('remove') !== '') {
        cart_remove((int)post_str('remove'));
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
