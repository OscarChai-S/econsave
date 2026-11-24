<?php
// Admin console (admin only)

function admin_index() {
    require_role(['admin']);
    $sales     = sales_total('all');
    $today     = orders_count_all_since(date('Y-m-d 00:00:00'));
    $active    = user_vendors('active');
    $pending   = db_query("SELECT * FROM vendor_applications WHERE status = 'submitted' ORDER BY id DESC LIMIT 10");
    $customers = user_count_by_role('customer');
    $bars      = sales_by_day('all');
    $orders    = orders_all(5);
    if (in_array(false, [$sales, $today, $active, $pending, $customers, $bars, $orders], true)) db_fail();

    render('admin/dashboard', [
        'title' => 'Admin console',
        'stats' => ['Total sales' => money($sales), 'Orders today' => (string)$today,
                    'Active vendors' => (string)count($active), 'Customers' => (string)$customers],
        'bars' => $bars, 'pending' => $pending, 'orders' => $orders,
    ]);
}

function admin_products() {
    require_role(['admin']);
    $q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
    $products = product_list(['statuses' => ['live', 'pending', 'rejected', 'draft', 'archived'], 'q' => $q]);
    if ($products === false) db_fail();
    render('admin/products', ['title' => 'Manage products', 'products' => $products, 'q' => $q]);
}

function admin_product($id = '') {
    require_role(['admin']);
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        return;
    }
    if (!ctype_digit($id) || (int)$id < 1) {
        home_not_found();
        return;
    }
    $product = product_find($id);
    if ($product === false) db_fail();
    if (!$product) {
        home_not_found();
        return;
    }
    $images = product_images_for($product);
    if ($images === false) db_fail();

    render('admin/product', ['title' => $product['name'], 'product' => $product, 'images' => $images]);
}

function admin_product_archive() {
    require_role(['admin']);
    post_only();
    $product = product_find((int)post_str('id'));
    if ($product === false) db_fail();
    if (!$product) {
        notice('Product not found.', 'error');
    } else {
        if (!product_archive($product['id'])) db_fail();
        notice('"' . $product['name'] . '" was removed from the shop.');
    }
    back_to('/admin/products');
}

function admin_orders() {
    require_role(['admin']);
    $q = get_str('q');
    $requestedPage = get_str('page');
    $page = ctype_digit($requestedPage) ? max(1, (int)$requestedPage) : 1;
    $perPage = 100;
    $total = orders_all_count($q);
    if ($total === false) db_fail();

    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $orders = orders_all($perPage, $q, ($page - 1) * $perPage);
    if ($orders === false) db_fail();
    render('admin/orders', ['title' => 'Manage orders', 'orders' => $orders, 'q' => $q, 'page' => $page, 'pages' => $pages]);
}

// Form post: change the status of an order.
function admin_order_status() {
    require_role(['admin']);
    post_only();
    $order = order_find((int)post_str('id'));
    if ($order === false) db_fail();
    $status = post_str('status');
    if ($order && order_set_status($order['id'], $status)) {
        notice('Order ' . $order['order_no'] . ' is now: ' . status_label($status) . '.');
    } else {
        notice('That order could not be changed.', 'error');
    }
    back_to('/admin/orders');
}

// URL: /admin/users   (list, and the form that adds a staff or admin account)
function admin_users() {
    require_role(['admin']);
    $errors = [];
    $old = ['full_name' => '', 'username' => '', 'contact_email' => '', 'phone' => '', 'role' => 'staff', 'delivery_method' => 'handoff', 'contact_verified' => false];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $old['full_name'] = post_str('full_name');
        $old['username'] = strtolower(post_str('username'));
        $old['contact_email'] = strtolower(post_str('contact_email'));
        $old['phone'] = preg_replace('/[\s-]/', '', post_str('phone'));
        $old['delivery_method'] = post_str('delivery_method');
        $old['contact_verified'] = post_str('contact_verified') === '1';
        $old['role']      = (post_str('role') === 'admin') ? 'admin' : 'staff';
        $password = is_string($_POST['admin_password'] ?? null) ? $_POST['admin_password'] : '';
        $errors = account_internal_errors($old);
        if (!$errors) {
            $result = account_provision($old, $old['role'], $password);
            if ($result['ok']) {
                require_once APP_PATH . '/controllers/provisioning.php';
                provisioning_credentials($result);
                return;
            }
            $errors['form'] = $result['error'];
        }
    }

    $q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
    $roleFilter = (isset($_GET['role']) && is_string($_GET['role'])) ? $_GET['role'] : '';
    if (!in_array($roleFilter, ['customer', 'vendor', 'staff', 'admin'], true)) $roleFilter = '';
    $users  = user_search($q, $roleFilter);
    $counts = user_role_counts();
    if ($users === false || $counts === false) db_fail();
    render('admin/users', ['title' => 'Manage users', 'users' => $users, 'errors' => $errors, 'old' => $old,
                           'q' => $q, 'roleFilter' => $roleFilter, 'counts' => $counts]);
}

function admin_user($id = '') {
    require_role(['admin']);
    if (!ctype_digit((string)$id) || (int)$id < 1) {
        home_not_found();
        return;
    }
    $member = user_find((int)$id);
    if ($member === false) db_fail();
    if (!$member) {
        home_not_found();
        return;
    }
    $addresses = address_list((int)$id);
    $orders = orders_for_user((int)$id, 5);
    if ($addresses === false || $orders === false) db_fail();
    render('admin/user', ['title' => 'User details', 'member' => $member, 'addresses' => $addresses, 'orders' => $orders]);
}

// Form post: suspend or reactivate an account.
function admin_user_status() {
    require_role(['admin']);
    post_only();
    $id = (int)post_str('id');
    $status = post_str('status');
    if (!in_array($status, ['active', 'suspended'], true) || $id === (int)$_SESSION['user']['id']) {
        notice('That change is not allowed.', 'error');
        redirect('/admin/users');
    }
    $reason = post_str('reason');
    if ($status === 'suspended' && !preg_match('/^.{5,200}$/su', $reason)) {
        notice('Please give a reason (5 to 200 characters).', 'error');
        redirect('/admin/users');
    }
    $user = user_find($id);
    if ($user === false) db_fail();
    if ($user && $user['status'] === 'pending') notice('Review legacy pending vendors on the Vendors page.', 'error');
    elseif ($user) {
        $error = account_admin_mutate($id, 'status', $status, $status === 'suspended' ? $reason : null);
        notice($error ?: $user['full_name'] . ' is now ' . strtolower(account_status_label($status)) . '.', $error ? 'error' : 'ok');
    }
    redirect('/admin/users');
}

// Form post: promote or demote someone between customer, staff and admin. Nobody can change their own role.
function admin_user_role() {
    require_role(['admin']);
    post_only();
    $id   = (int)post_str('id');
    $role = post_str('role');
    if (!in_array($role, ['staff', 'admin'], true) || $id === (int)$_SESSION['user']['id']) {
        notice('That change is not allowed. You cannot change your own role.', 'error');
        redirect('/admin/users');
    }
    $user = user_find($id);
    if ($user === false) db_fail();
    if (!$user || !in_array($user['role'], ['staff', 'admin'], true)) {
        notice('Create a separate internal account. Customer and vendor identities retain their roles.', 'error');
        redirect('/admin/users');
    }
    if ($user['role'] === $role) {
        notice($user['full_name'] . ' is already ' . role_label($role) . '.');
        redirect('/admin/users');
    }
    $password = is_string($_POST['admin_password'] ?? null) ? $_POST['admin_password'] : '';
    $error = account_admin_mutate($id, 'role', $role, null, $password);
    notice($error ?: $user['full_name'] . ' is now ' . role_label($role) . '.', $error ? 'error' : 'ok');
    redirect('/admin/users');
}

function admin_vendors() {
    require_role(['admin']);
    $vendors = user_vendors();
    if ($vendors === false) db_fail();
    render('admin/vendors', ['title' => 'Vendors', 'vendors' => $vendors]);
}

// Form post: approve, reject, suspend or reactivate a vendor.
function admin_vendor_status() {
    require_role(['admin']);
    post_only();
    $actions = ['approve' => 'active', 'reactivate' => 'active', 'reject' => 'suspended', 'suspend' => 'suspended'];
    $action = post_str('action');
    $vendor = user_find((int)post_str('id'));
    if ($vendor === false) db_fail();
    if (!isset($actions[$action]) || !$vendor || $vendor['role'] !== 'vendor') {
        notice('That change is not allowed.', 'error');
        redirect('/admin/vendors');
    }
    $needsReason = in_array($action, ['reject', 'suspend'], true);
    $reason = post_str('reason');
    if ($needsReason && !preg_match('/^.{5,200}$/su', $reason)) {
        notice('Please give a reason (5 to 200 characters).', 'error');
        redirect('/admin/vendors');
    }
    $expected = ['approve' => 'pending', 'reject' => 'pending', 'suspend' => 'active', 'reactivate' => 'suspended'];
    $error = account_admin_mutate((int)$vendor['id'], 'status', $actions[$action], $needsReason ? $reason : null, null, $expected[$action], true);
    notice($error ?: $vendor['store_name'] . ' is now ' . strtolower(account_status_label($actions[$action])) . '.', $error ? 'error' : 'ok');
    redirect('/admin/vendors');
}

// URL: /admin/categories   (edit the bubbles on the home page)
function admin_categories() {
    require_role(['admin']);
    $categories = category_all();
    if ($categories === false) db_fail();
    render('admin/categories', ['title' => 'Categories', 'categories' => $categories]);
}

// Form post: save one category (id 0 = a new one).
function admin_category_save() {
    require_role(['admin']);
    post_only();
    $id    = (int)post_str('id');
    $name  = post_str('name');
    $icon  = post_str('icon');
    $blurb = post_str('blurb');
    $top   = post_str('bubble_top');
    $left  = post_str('bubble_left');

    $valid = preg_match('/^.{2,60}$/su', $name) && preg_match('/^.{0,160}$/su', $blurb)
          && preg_match('/^.{0,16}$/su', $icon) && ctype_digit($top) && ctype_digit($left)
          && (int)$top <= 100 && (int)$left <= 100;
    if (!$valid) {
        notice('Check the category: name 2 to 60 characters, positions between 0 and 100.', 'error');
        redirect('/admin/categories');
    }
    if ($icon === '') $icon = '🛒';

    if ($id > 0) {
        $ok = category_update($id, $name, $icon, $blurb, (int)$top, (int)$left);
    } else {
        $base = slugify($name);
        $slug = $base;
        $n = 2;
        while (true) {
            $found = category_find_by_slug($slug);
            if ($found === false) db_fail();
            if (!$found) break;
            $slug = $base . '-' . $n++;
        }
        $ok = category_create($name, $slug, $icon, $blurb, (int)$top, (int)$left);
    }
    notice($ok ? 'Category saved.' : 'The category could not be saved.', $ok ? 'ok' : 'error');
    redirect('/admin/categories');
}
