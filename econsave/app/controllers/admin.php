<?php
// Admin console (admin only)

function admin_index() {
    require_role(['admin']);
    $sales     = sales_total('all');
    $today     = orders_count_all_since(date('Y-m-d 00:00:00'));
    $active    = user_vendors('active');
    $pending   = user_vendors('pending');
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

function admin_orders() {
    require_role(['admin']);
    $q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
    $orders = orders_all(100, $q);
    if ($orders === false) db_fail();
    render('admin/orders', ['title' => 'Manage orders', 'orders' => $orders, 'q' => $q]);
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
    $old = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'staff'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $old['full_name'] = post_str('full_name');
        $old['email']     = strtolower(post_str('email'));
        $old['phone']     = post_str('phone');
        $old['role']      = (post_str('role') === 'admin') ? 'admin' : 'staff';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $phone = preg_replace('/[\s-]/', '', $old['phone']);

        if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $old['full_name'])) $errors['full_name'] = 'Enter the full name (2 to 60 letters).';
        if ($old['email'] === '' || strlen($old['email']) > 120 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
        if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $phone)) $errors['phone'] = 'Enter a valid Malaysian mobile number.';
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Use 8 to 72 characters with an upper-case letter, a lower-case letter and a number.';
        }
        if (!$errors) {
            $existing = user_find_by_email($old['email']);
            if ($existing === false) db_fail();
            if ($existing) {
                $errors['email'] = 'This email is already registered.';
            } elseif (user_create($old['full_name'], $old['email'], $phone, password_hash($password, PASSWORD_DEFAULT), $old['role'])) {
                notice(role_label($old['role']) . ' account created for ' . $old['full_name'] . '.');
                redirect('/admin/users');
            } else {
                db_fail();
            }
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
    if ($user && user_set_status($id, $status, $status === 'suspended' ? $reason : null)) {
        notice($user['full_name'] . ' is now ' . strtolower(account_status_label($status)) . '.');
    }
    redirect('/admin/users');
}

// Form post: promote or demote someone between customer, staff and admin. Nobody can change their own role.
function admin_user_role() {
    require_role(['admin']);
    post_only();
    $id   = (int)post_str('id');
    $role = post_str('role');
    if (!in_array($role, ['customer', 'staff', 'admin'], true) || $id === (int)$_SESSION['user']['id']) {
        notice('That change is not allowed. You cannot change your own role.', 'error');
        redirect('/admin/users');
    }
    $user = user_find($id);
    if ($user === false) db_fail();
    if (!$user || $user['role'] === 'vendor') {
        notice('Vendor accounts are managed on the Vendors page.', 'error');
        redirect('/admin/users');
    }
    if ($user['role'] === $role) {
        notice($user['full_name'] . ' is already ' . role_label($role) . '.');
        redirect('/admin/users');
    }
    $rank = ['customer' => 0, 'staff' => 1, 'admin' => 2];
    if (!user_set_role($id, $role)) db_fail();
    notice($user['full_name'] . ' was ' . ($rank[$role] > $rank[$user['role']] ? 'promoted' : 'demoted') . ' to ' . role_label($role) . '.');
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
    if (user_set_status($vendor['id'], $actions[$action], $needsReason ? $reason : null)) {
        notice($vendor['store_name'] . ' is now ' . strtolower(account_status_label($actions[$action])) . '.');
    }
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
