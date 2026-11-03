<?php
// Vendor centre. A vendor sees their own store; an admin looking in sees every vendor.

// The order items to count: the vendor's own id, or 'vendors' for an admin.
function vendor_scope() {
    return ($_SESSION['user']['role'] === 'vendor') ? (int)$_SESSION['user']['id'] : 'vendors';
}

function vendor_index() {
    require_role(['vendor', 'admin']);
    $scope = vendor_scope();
    $vendorId = is_int($scope) ? $scope : null;

    $today   = sales_total($scope, date('Y-m-d 00:00:00'));
    $revenue = sales_total($scope);
    $toShip  = orders_count($scope, ['pending', 'packing']);
    $live    = product_count_live($vendorId);
    $review  = product_count_status('pending', $vendorId);
    $bars    = sales_by_day($scope);
    $top     = top_products($scope);
    $orders  = orders_for_vendor($vendorId, 5);
    if (in_array(false, [$today, $revenue, $toShip, $live, $review, $bars, $top, $orders], true)) db_fail();

    render('vendor/dashboard', [
        'title' => 'Vendor centre', 'allVendors' => ($vendorId === null),
        'stats' => ['Today\'s sales' => money($today), 'Orders to ship' => (string)$toShip,
                    'Live products' => (string)$live, 'In review' => (string)$review, 'Total revenue' => money($revenue)],
        'bars' => $bars, 'top' => $top, 'orders' => $orders,
    ]);
}

function vendor_products() {
    require_role(['vendor', 'admin']);
    $scope = vendor_scope();
    $filter = ['statuses' => ['live', 'pending', 'rejected', 'draft'], 'sort' => 'new'];
    if (is_int($scope)) $filter['vendor_id'] = $scope; else $filter['vendor_only'] = true;
    $products = product_list($filter);
    if ($products === false) db_fail();
    render('vendor/products', ['title' => 'My products', 'products' => $products]);
}

function vendor_orders() {
    require_role(['vendor', 'admin']);
    $scope = vendor_scope();
    $orders = orders_for_vendor(is_int($scope) ? $scope : null);
    if ($orders === false) db_fail();
    render('vendor/orders', ['title' => 'Store orders', 'orders' => $orders]);
}

function vendor_order($number = '') {
    require_role(['vendor', 'admin']);
    $types = 's';
    $params = [$number];
    $scope = scope_sql(vendor_scope(), $types, $params);
    $items = db_query('SELECT oi.name, oi.price, oi.qty, o.order_no, o.status, o.created_at FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.order_no = ? AND ' . $scope . ' ORDER BY oi.id', $types, $params);
    if ($items === false) db_fail();
    if (!$items) { home_not_found(); return; }
    render('vendor/order', ['title' => 'Order ' . $number, 'items' => $items, 'order' => $items[0]]);
}
