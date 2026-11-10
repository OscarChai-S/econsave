<?php
// Staff desk (staff, and admins who want to look in)

function staff_index() {
    require_role(['staff', 'admin']);
    $toPack  = orders_count_status('pending');
    $packing = orders_count_status('packing');
    $out     = orders_count_status('shipped');
    $products = product_list(['sort' => 'stock']);
    $queue   = orders_by_status(['pending', 'packing']);
    $review  = product_count_status('pending');
    if (in_array(false, [$toPack, $packing, $out, $products, $queue, $review], true)) db_fail();

    $low = [];
    foreach ($products as $p) {
        if ((int)$p['stock'] < LOW_STOCK) $low[] = $p;
    }
    render('staff/dashboard', [
        'title' => 'Staff desk',
        'stats' => ['To pack' => (string)$toPack, 'Packing' => (string)$packing,
                    'Out for delivery' => (string)$out, 'Low-stock items' => (string)count($low),
                    'Products to review' => (string)$review],
        'queue' => array_slice($queue, 0, 6), 'low' => array_slice($low, 0, 6),
    ]);
}

function staff_orders() {
    require_role(['staff', 'admin']);
    $columns = ['To pack' => 'pending', 'Packing' => 'packing', 'Out for delivery' => 'shipped'];
    $board = [];
    foreach ($columns as $name => $status) {
        $rows = orders_by_status([$status]);
        if ($rows === false) db_fail();
        $board[$name] = ['status' => $status, 'orders' => $rows];
    }
    render('staff/orders', ['title' => 'Fulfilment board', 'board' => $board]);
}

// Form post: move an order to the next step (packing, then on the way, then delivered).
function staff_advance() {
    require_role(['staff', 'admin']);
    post_only();
    $order = order_find((int)post_str('id'));
    if ($order === false) db_fail();
    $next = $order ? (['pending' => 'packing', 'packing' => 'shipped', 'shipped' => 'delivered'][$order['status']] ?? null) : null;
    if ($next && order_set_status($order['id'], $next)) {
        notice('Order ' . $order['order_no'] . ' is now: ' . status_label($next) . '.');
    } else {
        notice('That order could not be moved.', 'error');
    }
    redirect('/staff/orders');
}

function staff_inventory() {
    require_role(['staff', 'admin']);
    $items = product_list(['statuses' => ['live', 'draft'], 'sort' => 'stock']);
    if ($items === false) db_fail();
    render('staff/inventory', ['title' => 'Inventory', 'items' => $items]);
}

function staff_restock() {
    require_role(['staff', 'admin']);
    post_only();
    $quantity = post_str('quantity');
    $direction = post_str('direction');
    if (!preg_match('/^[0-9]{1,5}$/D', $quantity) || (int)$quantity < 1
        || !in_array($direction, ['add', 'remove'], true)) {
        notice('Choose Add stock or Remove stock and enter a whole-number quantity from 1 to 99,999.', 'error');
        back_to('/staff/inventory');
    }
    $product = product_find((int)post_str('id'));
    if ($product === false) db_fail();
    if (!$product || !in_array($product['status'], ['live', 'draft'], true)) {
        notice('This product is not available for inventory adjustments.', 'error');
        back_to('/staff/inventory');
    }
    $change = $direction === 'add' ? (int)$quantity : -(int)$quantity;
    if (!product_adjust_stock($product['id'], $change)) db_fail();
    if (db_affected() !== 1) {
        notice('Stock could not be adjusted. You cannot remove more than is on hand or exceed 99,999 units. Refresh and try again.', 'error');
    } else {
        notice(($direction === 'add' ? 'Added ' : 'Removed ') . (int)$quantity . ' units ' . ($direction === 'add' ? 'to ' : 'from ') . '"' . $product['name'] . '".');
    }
    back_to('/staff/inventory');
}

// URL: /staff/reviews   (products that vendors sent in, oldest first)
function staff_reviews() {
    require_role(['staff', 'admin']);
    $products = product_list(['statuses' => ['pending'], 'sort' => 'old']);
    if ($products === false) db_fail();
    render('staff/reviews', ['title' => 'Product reviews', 'products' => $products]);
}

// Form post: approve a listing (it goes on sale), or reject it with a reason the vendor will see.
function staff_review() {
    require_role(['staff', 'admin']);
    post_only();
    $product = product_find((int)post_str('id'));
    if ($product === false) db_fail();
    if (!$product || $product['status'] !== 'pending') {
        notice('That product is not waiting for review any more.', 'error');
        redirect('/staff/reviews');
    }
    if (post_str('decision') === 'approve') {
        if (product_set_review($product['id'], 'live', null)) notice('"' . $product['name'] . '" is approved and on sale.');
    } else {
        $note = post_str('reason');
        if (!preg_match('/^.{5,200}$/su', $note)) {
            notice('Please give the vendor a reason (5 to 200 characters).', 'error');
            redirect('/staff/reviews');
        }
        if (product_set_review($product['id'], 'rejected', $note)) notice('"' . $product['name'] . '" was sent back to the vendor.');
    }
    redirect('/staff/reviews');
}
