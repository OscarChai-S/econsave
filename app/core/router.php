<?php
// Router: reads the URL (/controller/action/param1/param2) and calls one controller function.
// To add a page: add a line to $routes, then write that function in the controller file.
function route() {
    //  'controller/action' => ['controller file (without .php)', 'function name']
    $routes = [
        'account/verification'  => ['verification', 'verification_index'],
        'account/verify'        => ['verification', 'verification_verify'],
        'admin/outbox'          => ['verification', 'verification_outbox'],
        'reviews/save'          => ['customer_reviews', 'customer_reviews_save'],
        'reviews/withdraw'      => ['customer_reviews', 'customer_reviews_withdraw'],
        'order/document'        => ['order', 'order_document'],
        'admin/customer_reviews' => ['customer_reviews', 'customer_reviews_admin'],
        'admin/customer_review_moderate' => ['customer_reviews', 'customer_reviews_moderate'],
        'home/index'            => ['home',     'home_index'],

        'auth/login'            => ['auth',     'auth_login'],
        'auth/register'         => ['auth',     'auth_register'],
        'auth/logout'           => ['auth',     'auth_logout'],
        'auth/forgot'           => ['recovery', 'recovery_forgot'],
        'auth/reset'            => ['recovery', 'recovery_reset'],
        'auth/change_password'  => ['auth', 'auth_change_password'],
        'auth/account_help'     => ['recovery', 'recovery_account_help'],
        'auth/owner_recovery'   => ['recovery', 'recovery_owner'],
        'support/index'         => ['support',  'support_index'],
        'support/inbox'         => ['support',  'support_inbox'],
        'support/resolve'       => ['support',  'support_resolve'],

        'shop/index'            => ['shop',     'shop_index'],          // everything, with filters
        'category/index'        => ['category', 'category_index'],
        'category/view'         => ['category', 'category_view'],       // /category/view/<slug>
        'product/index'         => ['product',  'product_index'],
        'product/detail'        => ['product',  'product_detail'],      // /product/detail/<id>

        'cart/index'            => ['cart',     'cart_index'],
        'cart/add'              => ['cart',     'cart_do_add'],         // form posts
        'cart/update'           => ['cart',     'cart_do_update'],
        'favorites/index'       => ['favorites', 'favorites_index'],
        'favorites/update'      => ['favorites', 'favorites_update'],
        'order/index'           => ['order',    'order_index'],
        'order/checkout'        => ['order',    'order_checkout'],
        'order/history'         => ['order',    'order_history'],
        'order/view'            => ['order',    'order_view'],          // /order/view/<order no>
        'order/cancel'          => ['order',    'order_cancel'],

        'account/index'         => ['account',  'account_index'],
        'account/photo'         => ['account',  'account_photo'],
        'account/address_save'  => ['account',  'account_address_save'],
        'account/address_delete'  => ['account',  'account_address_delete'],
        'account/address_default' => ['account',  'account_address_default'],
        'settings/index'        => ['settings', 'settings_index'],

        'sell/index'            => ['sell',     'sell_index'],
        'sell/edit'             => ['sell',     'sell_edit'],           // /sell/edit/<product id>
        'sell/archive'          => ['sell',     'sell_archive'],

        'vendor/index'          => ['vendor',   'vendor_index'],
        'vendor/products'       => ['vendor',   'vendor_products'],
        'vendor/orders'         => ['vendor',   'vendor_orders'],
        'vendor/order'          => ['vendor',   'vendor_order'],
        'vendor/apply'          => ['applications', 'application_apply'],
        'vendor/application'    => ['applications', 'application_status'],
        'vendor/application_withdraw' => ['applications', 'application_withdraw'],

        'staff/index'           => ['staff',    'staff_index'],
        'staff/orders'          => ['staff',    'staff_orders'],
        'staff/advance'         => ['staff',    'staff_advance'],
        'staff/inventory'       => ['staff',    'staff_inventory'],
        'staff/restock'         => ['staff',    'staff_restock'],
        'staff/reviews'         => ['staff',    'staff_reviews'],
        'staff/review'          => ['staff',    'staff_review'],

        'admin/index'           => ['admin',    'admin_index'],
        'admin/products'        => ['admin',    'admin_products'],
        'admin/product'         => ['admin',    'admin_product'],
        'admin/product_archive' => ['admin',    'admin_product_archive'],
        'admin/orders'          => ['admin',    'admin_orders'],
        'admin/order_status'    => ['admin',    'admin_order_status'],
        'admin/users'           => ['admin',    'admin_users'],
        'admin/user'            => ['admin',    'admin_user'],
        'admin/user_status'     => ['admin',    'admin_user_status'],
        'admin/user_role'       => ['admin',    'admin_user_role'],
        'admin/vendors'         => ['admin',    'admin_vendors'],
        'admin/vendor_status'   => ['admin',    'admin_vendor_status'],
        'admin/vendor_applications' => ['provisioning', 'provisioning_applications'],
        'admin/vendor_application' => ['provisioning', 'provisioning_application'],
        'admin/vendor_application_review' => ['provisioning', 'provisioning_review'],
        'admin/recovery_requests' => ['provisioning', 'provisioning_requests'],
        'admin/recovery_request' => ['provisioning', 'provisioning_request'],
        'admin/recovery_request_review' => ['provisioning', 'provisioning_request_review'],
        'admin/user_reset' => ['provisioning', 'provisioning_reset'],
        'admin/categories'      => ['admin',    'admin_categories'],
        'admin/category_save'   => ['admin',    'admin_category_save'],
    ];

    $url   = isset($_GET['url']) ? trim($_GET['url'], '/') : '';
    $parts = ($url === '') ? [] : explode('/', $url);

    $controller = $parts[0] ?? 'home';
    $action     = $parts[1] ?? 'index';
    $params     = array_slice($parts, 2);
    $key        = $controller . '/' . $action;

    if (!isset($routes[$key])) {
        home_not_found();
        return;
    }

    require_once APP_PATH . '/controllers/' . $routes[$key][0] . '.php';
    call_user_func_array($routes[$key][1], $params);
}
