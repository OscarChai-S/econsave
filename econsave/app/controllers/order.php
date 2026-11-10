<?php
function order_index() {
    redirect('/order/history');
}

// URL: /order/checkout   (shows the page, and places the order when it is submitted)
// The order is delivered to the person's saved delivery address.
function order_checkout() {
    require_role(['customer']);
    customer_verification_required();
    $cart = cart_details();
    if ($cart === false) db_fail();
    if (!$cart['items']) {
        notice('Your cart is empty.', 'error');
        redirect('/cart');
    }
    $userId = (int)$_SESSION['user']['id'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $_SESSION['checkout_draft'] = ['date' => post_str('date'), 'slot' => post_str('slot'), 'payment' => post_str('payment')];
        if (post_str('intent') === 'address') redirect('/account?next=checkout#addresses');
    }
    $address = address_default($userId);
    if ($address === false) db_fail();
    if (!$address) {
        notice('Add a delivery address to continue.', 'error');
        redirect('/account?next=checkout#addresses');
    }

    $windows = delivery_windows();
    $slots = array_column($windows, 'slot');
    $dates = array_values(array_unique(array_column($windows, 'date')));
    $slotDates = array_column($windows, 'date', 'slot');
    $old = ($_SESSION['checkout_draft'] ?? []) + ['date' => '', 'slot' => '', 'payment' => 'cod'];
    if (!in_array($old['slot'], $slots, true)) $old['slot'] = '';
    if (!in_array($old['date'], $dates, true)) $old['date'] = $slotDates[$old['slot']] ?? ($dates[0] ?? '');
    if (($slotDates[$old['slot']] ?? '') !== $old['date']) $old['slot'] = '';
    if (!isset(payment_methods()[$old['payment']])) $old['payment'] = 'cod';
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $old['date']    = post_str('date');
        $old['slot']    = post_str('slot');
        $old['payment'] = post_str('payment');

        if ((int)post_str('address_id') !== (int)$address['id']) $errors['form'] = 'Your delivery address changed. Please check it and place the order again.';
        if (!in_array($old['date'], $dates, true))                $errors['date'] = 'Choose an available delivery date.';
        if (!in_array($old['slot'], $slots, true) || ($slotDates[$old['slot']] ?? '') !== $old['date']) {
            $errors['slot'] = 'Choose an available time for your delivery date. The previous window may have closed.';
        }
        if (!isset(payment_methods()[$old['payment']]))           $errors['payment'] = 'Choose a payment method.';
        foreach ($cart['items'] as $it) {
            if ($it['short']) {
                $errors['form'] = 'Only ' . (int)$it['stock'] . ' of "' . $it['name'] . '" left. Please lower its quantity in your cart.';
                break;
            }
        }

        if (!$errors) {
            $ship = ['name' => $address['recipient'], 'phone' => $address['phone'], 'address' => $address['line'],
                     'city' => $address['city'], 'postcode' => $address['postcode'],
                     'slot' => $old['slot'], 'payment' => $old['payment']];
            list($orderNo, $problem) = order_create($userId, $ship, $cart['items'], $cart['subtotal'], $cart['delivery'], $cart['total']);
            if ($orderNo) {
                unset($_SESSION['cart'], $_SESSION['cart_draft_revision']);
                unset($_SESSION['checkout_draft']);
                notice('Order ' . $orderNo . ' placed. Thank you!');
                redirect('/order/view/' . $orderNo);
            }
            $errors['form'] = $problem;
        }
    }

    render('order/checkout', ['title' => 'Checkout', 'cart' => $cart, 'address' => $address, 'old' => $old,
                              'errors' => $errors, 'windows' => $windows, 'dates' => $dates, 'methods' => payment_methods()]);
}

function order_history() {
    require_role(['customer']);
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

function order_document($no = '') {
    require_login();
    header('Cache-Control: private, no-store');
    $order = order_find_by_no($no);
    if ($order === false) db_fail();
    $mine = $order && (int)$order['user_id'] === (int)$_SESSION['user']['id'];
    if (!$order || (!$mine && !in_array($_SESSION['user']['role'], ['staff', 'admin'], true))) { home_not_found(); return; }
    $items = order_items($order['id']);
    if ($items === false) db_fail();
    require_once APP_PATH . '/core/order_pdf.php';
    try {
        $bytes = order_pdf_bytes($order, $items);
    } catch (Throwable $error) {
        error_log('Econsave PDF: generation failed. Check the configured TCPDF library and fonts.');
        $bytes = false;
    }
    if ($bytes === false) {
        http_response_code(503);
        render('order/document_unavailable', ['title' => 'Order document unavailable', 'order' => $order]);
        return;
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="Econsave-' . preg_replace('/[^A-Za-z0-9-]/', '', $order['order_no']) . '-confirmation.pdf"');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . strlen($bytes));
    echo $bytes;
}
