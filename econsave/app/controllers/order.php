<?php
function order_index() {
    redirect('/order/history');
}

// URL: /order/checkout   (shows the form, and places the order when it is submitted)
function order_checkout() {
    require_login();
    $cart = cart_details();
    if ($cart === false) db_fail();
    if (!$cart['items']) {
        notice('Your cart is empty.', 'error');
        redirect('/cart');
    }
    $me = user_find($_SESSION['user']['id']);
    if ($me === false) db_fail();

    $slots = delivery_slots();
    $old = ['name' => $me['full_name'], 'phone' => $me['phone'], 'address' => '', 'city' => '',
            'postcode' => '', 'slot' => $slots[0], 'payment' => 'cod'];
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        foreach (['name', 'phone', 'address', 'city', 'postcode', 'slot', 'payment'] as $key) {
            $old[$key] = post_str($key);
        }
        $phone = preg_replace('/[\s-]/', '', $old['phone']);

        if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $old['name']))   $errors['name'] = 'Enter the name of the person receiving the order.';
        if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $phone))                 $errors['phone'] = 'Enter a valid Malaysian mobile number.';
        if (!preg_match('/^.{5,160}$/su', $old['address']))               $errors['address'] = 'Enter your full address (5 to 160 characters).';
        if (!preg_match('/^[\p{L}\s.\'-]{2,40}$/u', $old['city']))        $errors['city'] = 'Enter your city.';
        if (!preg_match('/^\d{5}$/', $old['postcode']))                   $errors['postcode'] = 'Enter a 5-digit postcode.';
        if (!in_array($old['slot'], $slots, true))                        $errors['slot'] = 'Choose a delivery time.';
        if (!isset(payment_methods()[$old['payment']]))                   $errors['payment'] = 'Choose a payment method.';

        foreach ($cart['items'] as $it) {
            if ($it['short']) {
                $errors['form'] = 'Only ' . (int)$it['stock'] . ' of "' . $it['name'] . '" left. Please lower its quantity in your cart.';
                break;
            }
        }

        if (!$errors) {
            $ship = ['name' => $old['name'], 'phone' => $phone, 'address' => $old['address'], 'city' => $old['city'],
                     'postcode' => $old['postcode'], 'slot' => $old['slot'], 'payment' => $old['payment']];
            list($orderNo, $problem) = order_create($_SESSION['user']['id'], $ship, $cart['items'],
                                                    $cart['subtotal'], $cart['delivery'], $cart['total']);
            if ($orderNo) {
                cart_clear();
                notice('Order ' . $orderNo . ' placed. Thank you!');
                redirect('/order/view/' . $orderNo);
            }
            $errors['form'] = $problem;
        }
    }

    render('order/checkout', ['title' => 'Checkout', 'cart' => $cart, 'old' => $old, 'errors' => $errors,
                              'slots' => $slots, 'methods' => payment_methods()]);
}

function order_history() {
    require_login();
    $orders = orders_for_user($_SESSION['user']['id']);
    if ($orders === false) db_fail();
    render('order/history', ['title' => 'My orders', 'orders' => $orders]);
}

// URL: /order/view/<order no>   (the customer who placed it, staff and admins)
function order_view($no = '') {
    require_login();
    $order = order_find_by_no($no);
    if ($order === false) db_fail();
    $mine = $order && (int)$order['user_id'] === (int)$_SESSION['user']['id'];
    if (!$order || (!$mine && !in_array($_SESSION['user']['role'], ['staff', 'admin'], true))) {
        home_not_found();
        return;
    }
    $items = order_items($order['id']);
    if ($items === false) db_fail();
    render('order/view', ['title' => 'Order ' . $order['order_no'], 'order' => $order, 'items' => $items,
                          'methods' => payment_methods()]);
}

// Form post: a customer cancels their own order while it is still waiting to be packed.
function order_cancel() {
    require_login();
    post_only();
    $order = order_find_by_no(post_str('order_no'));
    if ($order === false) db_fail();
    if (!$order || (int)$order['user_id'] !== (int)$_SESSION['user']['id']) {
        home_not_found();
        return;
    }
    if ($order['status'] !== 'pending') {
        notice('This order is already being packed, so it can no longer be cancelled here.', 'error');
    } elseif (order_set_status($order['id'], 'cancelled')) {
        notice('Order ' . $order['order_no'] . ' was cancelled and the items went back in stock.');
    } else {
        notice('That order could not be cancelled.', 'error');
    }
    redirect('/order/view/' . $order['order_no']);
}
