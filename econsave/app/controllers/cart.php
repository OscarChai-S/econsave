<?php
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
        notice('Sorry, that product is not available right now.', 'error');
        back_to('/cart');
    }

    $want = (cart_raw()[$id] ?? 0) + $qty;
    if ($want > (int)$p['stock']) {
        cart_set($id, (int)$p['stock']);
        notice('Only ' . (int)$p['stock'] . ' of "' . $p['name'] . '" in stock, so that is all we added.', 'error');
    } else {
        cart_set($id, $want);
        notice('Added "' . $p['name'] . '" to your cart.');
    }
    back_to('/cart');
}

// Form post: change quantities, or remove one item (the Remove button sends its product id as "remove").
function cart_do_update() {
    post_only();
    $quantities = $_POST['qty'] ?? [];
    if (is_array($quantities)) {
        foreach ($quantities as $id => $q) {
            cart_set((int)$id, is_scalar($q) ? (int)$q : 0);
        }
    }
    if (post_str('remove') !== '') {
        cart_remove((int)post_str('remove'));
    }
    notice('Cart updated.');
    redirect('/cart');
}
