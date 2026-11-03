<?php
// Model: the shopping cart. It lives in the session as [product id => quantity].

function cart_raw() {
    return $_SESSION['cart'] ?? [];
}

function cart_count() {
    return (int)array_sum(cart_raw());
}

function cart_add($id, $qty) {
    $cart = cart_raw();
    $cart[(int)$id] = min(99, ($cart[(int)$id] ?? 0) + $qty);
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_draft_revision'] = bin2hex(random_bytes(8));
}

function cart_set($id, $qty) {
    $cart = cart_raw();
    if ($qty <= 0) {
        unset($cart[(int)$id]);
    } else {
        $cart[(int)$id] = min(99, $qty);
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_draft_revision'] = bin2hex(random_bytes(8));
}

function cart_remove($id) {
    cart_set($id, 0);
}

function cart_clear() {
    $_SESSION['cart'] = [];
    $_SESSION['cart_draft_revision'] = bin2hex(random_bytes(8));
}

function cart_delivery_fee($subtotal) {
    return ($subtotal <= 0 || $subtotal >= FREE_DELIVERY_FROM) ? 0.0 : (float)DELIVERY_FEE;
}

// The cart with prices from the database. Returns false if the database failed.
// Each item is a product row plus: qty, line (price x qty), short (true when stock is lower than qty).
function cart_details() {
    $raw = cart_raw();
    $products = product_find_many(array_keys($raw));
    if ($products === false) return false;

    $items = [];
    $subtotal = 0.0;
    foreach ($raw as $id => $qty) {
        $p = $products[(int)$id] ?? null;
        if (!$p || $p['status'] !== 'live') {      // product was removed or archived meanwhile
            cart_remove($id);
            continue;
        }
        $p['qty']   = (int)$qty;
        $p['line']  = $p['price'] * $qty;
        $p['short'] = ((int)$qty > (int)$p['stock']);
        $subtotal  += $p['line'];
        $items[] = $p;
    }
    $delivery = cart_delivery_fee($subtotal);
    return ['items' => $items, 'subtotal' => $subtotal, 'delivery' => $delivery, 'total' => $subtotal + $delivery];
}
