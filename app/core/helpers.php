<?php
// Small helper functions used by every controller and view.

// Shop settings (change here if needed)
if (!defined('DELIVERY_FEE'))       define('DELIVERY_FEE', 5.00);         // flat delivery fee in RM
if (!defined('FREE_DELIVERY_FROM')) define('FREE_DELIVERY_FROM', 100.00); // free delivery from this subtotal
if (!defined('LOW_STOCK'))          define('LOW_STOCK', 10);              // "low stock" below this many

// Safely print text inside HTML.
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function money($amount) {
    return 'RM ' . number_format((float)$amount, 2);
}

// Loads header + the view file + footer. Keys of $data become variables in the view.
function render($view, $data = []) {
    $csrf = csrf_token();
    extract($data);
    require APP_PATH . '/views/layouts/header.php';
    require APP_PATH . '/views/' . $view . '.php';
    require APP_PATH . '/views/layouts/footer.php';
}

function product_sort_options($newestLabel = 'Newest') {
    return ['new' => $newestLabel, 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name A to Z'];
}

function render_product_grid($products, $favorites = false) {
    $csrf = csrf_token();
    require APP_PATH . '/views/partials/product_grid.php';
}

function redirect($path) {
    header('Location: ' . BASE_URL . $path);
    exit;
}

function wants_json() {
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function json_response($message, $status = 200, $data = []) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $status < 400, 'message' => $message] + $data);
    exit;
}

// A one-time message shown as a small toast on the next page. $type = 'ok' or 'error'.
function notice($message, $type = 'ok') {
    $_SESSION['notice'] = [$type, $message];
}

// The current page as a path inside the site, e.g. /category/view/bakery?sort=low
function current_path() {
    $base = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
    $uri  = $_SERVER['REQUEST_URI'] ?? '/';
    if ($base !== '' && strpos($uri, $base) === 0) {
        $uri = substr($uri, strlen($base));
    }
    return ($uri === '' || $uri[0] !== '/') ? '/' . $uri : $uri;
}

// After a form: go back to the page it came from (only paths inside this site are allowed).
function back_to($fallback = '/') {
    $back = $_POST['back'] ?? '';
    redirect(safe_return_path($back, $fallback));
}

function safe_return_path($path, $fallback = '/') {
    if (!is_string($path) || $path === '' || $path[0] !== '/'
        || preg_match('/[\x00-\x20\\\\]/', rawurldecode($path))
        || strpos(rawurldecode($path), '//') === 0
        || preg_match('~^/auth/(login|register|logout|forgot|reset|change_password|owner_recovery|account_help)(?:[/?#]|$)~', $path)) return $fallback;
    return $path;
}

function remember_auth_destination() {
    $next = get_str('next');
    if ($next !== '') $_SESSION['auth_next'] = safe_return_path($next, '');
}

function auth_destination($consume = false) {
    $destination = safe_return_path($_SESSION['auth_next'] ?? '', '');
    if ($consume) unset($_SESSION['auth_next']);
    if (!empty($_SESSION['user']) && !can_buy($_SESSION['user']['role'])
        && preg_match('~^/(?:cart(?:[/?#]|$)|order/(?:checkout|history)(?:[/?#]|$))~', $destination)) return '';
    return $destination;
}
// Pages that only accept a submitted form.
function post_only() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/');
    }
    csrf_verify();
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_verify() {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        exit('Invalid request. Go back, refresh the page and try again.');
    }
}

function initial_of($name) {
    $name = trim((string)$name);
    $first = function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1);
    return strtoupper($first);
}

function slugify($text) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$text), '-'));
    return $slug === '' ? 'category' : $slug;
}

// ---------------------------------------------------------------
// Products, orders, labels
// ---------------------------------------------------------------

// The demo seed assigns some starter items to a vendor. Match the original ID
// and name so renames and new listings don't inherit another item's photo.
function product_visual($p) {
    if (!empty($p['image']) && is_file(dirname(APP_PATH) . '/public/uploads/products/' . basename($p['image']))) {
        return '<img src="' . BASE_URL . '/uploads/products/' . e(basename($p['image'])) . '" alt="' . e($p['name'] ?? '') . '" width="640" height="480" loading="lazy" decoding="async">';
    }
    static $starterPhotos = [
        1 => 'local-bananas', 'cameron-tomatoes', 'green-spinach',
        'kampung-chicken', 'fresh-prawns', 'mackerel',
        'fresh-milk-1-l', 'grade-a-eggs', 'plain-yoghurt',
        'wholemeal-bread', 'butter-croissant', 'kaya-buns',
        'orange-juice-1-l', 'mineral-water-1-5-l', 'soy-milk',
        'dish-soap', 'reusable-shopping-bag', 'eco-laundry-liquid',
    ];
    $photo = $starterPhotos[$p['id'] ?? 0] ?? null;
    if ($photo && $photo === slugify($p['name'] ?? '')) {
        return '<img src="' . BASE_URL . '/assets/images/catalog/' . $photo . '.webp" alt="' . e($p['name']) . '" width="414" height="414" loading="lazy" decoding="async">';
    }
    return e(!empty($p['icon']) ? $p['icon'] : '🛒');
}

function menu_icon($path) {
    static $icons = [
        '/settings' => 'M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5',
        '/vendor' => 'M3 10l2-6h14l2 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0ZM5 13v7h14v-7',
        '/account' => 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21v-2a8 5 0 0 1 16 0v2',
        '/order/history' => 'M4 7l8-4 8 4v10l-8 4-8-4ZM4 7l8 4 8-4m-8 4v10',
        '/sell' => 'M4 4h9l8 8-9 9-8-8ZM8 8h.1',
        '/staff' => 'M4 7h16v13H4ZM9 7V4h6v3M4 12h16m-8 0v2',
        '/auth/forgot' => 'M5 10h14v11H5ZM8 10V7a4 4 0 0 1 8 0v3m-4 5v2',
        '/auth/login' => 'M14 3h6v18h-6M3 12h12m-5-5 5 5-5 5',
        '/auth/logout' => 'M10 3H4v18h6M9 12h12m-5-5 5 5-5 5',
        '/admin' => 'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
    ];
    $d = $icons[$path === '/vendor/apply' ? '/vendor' : $path] ?? '';
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
}

function cart_icon() {
    return '<svg class="cart-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 3h3l2.6 12h11.9L22 7H6"/><circle cx="9" cy="19.5" r="1.25"/><circle cx="18" cy="19.5" r="1.25"/></svg>';
}

function heart_icon() {
    return '<svg class="heart-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/></svg>';
}

// Saves an uploaded product photo. Returns [file name or null, error message or null].
function save_product_image($file) {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if (!is_scalar($file['error'] ?? null) || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) return [null, 'The photo could not be uploaded.'];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'The photo could not be uploaded. Try a smaller file.'];
    if ($file['size'] > 2 * 1024 * 1024) return [null, 'The photo must be 2 MB or smaller.'];

    $info  = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]]) || $info[0] > 6000 || $info[1] > 6000 || $info[0] * $info[1] > 24000000) return [null, 'Use a JPG, PNG or WebP photo up to 6,000 pixels per side and 24 megapixels.'];
    $mimeTypes = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];
    if ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== $mimeTypes[$info[2]]) return [null, 'Use a valid JPG, PNG or WebP photo.'];

    $dir = dirname(APP_PATH) . '/public/uploads/products';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return [null, 'The photo could not be saved.'];
    return [$name, null];
}

function status_label($status) {
    $names = ['pending' => 'Placed', 'packing' => 'Packing', 'shipped' => 'On the way',
              'delivered' => 'Delivered', 'cancelled' => 'Cancelled',
              'live' => 'Live', 'draft' => 'Draft', 'archived' => 'Archived'];
    return $names[$status] ?? ucfirst((string)$status);
}

// Product status: live, draft, pending (in review), rejected, archived
function product_status_label($status) {
    $names = ['live' => 'Live', 'draft' => 'Draft', 'pending' => 'In review', 'rejected' => 'Not approved', 'archived' => 'Archived'];
    return $names[$status] ?? ucfirst((string)$status);
}

// Account status (users table): active, pending (vendor waiting for approval), suspended
function account_status_label($status) {
    $names = ['active' => 'Active', 'pending' => 'Pending approval', 'suspended' => 'Suspended'];
    return $names[$status] ?? ucfirst((string)$status);
}
function account_status_class($status) {
    $classes = ['active' => 'approved', 'pending' => 'pending', 'suspended' => 'suspended'];
    return $classes[$status] ?? 'draft';
}

function delivery_windows($now = null) {
    $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur'));
    $slots = [];
    foreach ([0, 1, 2] as $offset) {
        $day = $now->modify('+' . $offset . ' days');
        foreach ([[9, 11], [14, 16], [16, 18], [18, 20]] as $window) {
            $start = $day->setTime($window[0], 0);
            if ($start <= $now->modify('+60 minutes')) continue;
            $time = $start->format('H:i') . '-' . sprintf('%02d:00', $window[1]);
            $slots[] = ['date' => $start->format('Y-m-d'), 'time' => $time,
                        'slot' => $start->format('D, j M Y, ') . $time];
        }
    }
    return $slots;
}

function delivery_slots($now = null) {
    return array_column(delivery_windows($now), 'slot');
}

function payment_methods() {
    return ['cod' => 'Cash on delivery', 'bank' => 'Online banking (simulated)', 'card' => 'Credit or debit card (simulated)'];
}

// ---------------------------------------------------------------
// Roles: customer, vendor, staff, admin
// ---------------------------------------------------------------
function role_label($role) {
    $names = ['customer' => 'Customer', 'vendor' => 'Vendor', 'staff' => 'Staff', 'admin' => 'Admin'];
    return $names[$role] ?? 'Customer';
}

// Where each role lands after logging in.
function role_home($role) {
    $home = ['vendor' => '/vendor', 'staff' => '/staff', 'admin' => '/admin'];
    return $home[$role] ?? '/';
}

function can_sell($role) {
    return $role === 'vendor';
}

function can_buy($role) {
    return $role === 'customer';
}

function require_shopping_access() {
    if (empty($_SESSION['user']) || can_buy($_SESSION['user']['role'])) return;
    if (wants_json()) json_response('Only customer accounts can shop. Use your role dashboard to continue.', 403);
    home_forbidden(['customer']);
    exit;
}

function valid_person_name($name) {
    return preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $name) === 1;
}

function normalize_phone($phone) {
    return preg_replace('/[\s-]/', '', $phone);
}

function phone_validation_error($phone, $message = 'Enter a valid Malaysian mobile number.') {
    return preg_match('/^(\+?60|0)1\d{8,9}$/D', $phone) ? null : $message;
}

function email_validation_error($email) {
    if ($email === '') return 'Enter your email address, for example name@example.com.';
    if (strlen($email) > 120) return 'Use an email address with no more than 120 characters.';
    if (preg_match('/\s/u', $email)) return 'Remove spaces from your email address, for example name@example.com.';
    if (substr_count($email, '@') !== 1) return 'Include one @ between your name and domain, for example name@example.com.';
    list($name, $domain) = explode('@', $email, 2);
    if ($name === '') return 'Enter the name before @, for example name@example.com.';
    if ($domain === '' || strpos($domain, '.') === false) return 'Include a complete domain after @, for example example.com.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Check the email spelling and punctuation. Use a format like name@example.com.';
    return null;
}

function panel_name($panel) {
    $names = ['vendor' => 'Vendor centre', 'staff' => 'Staff desk', 'admin' => 'Admin console'];
    return $names[$panel] ?? '';
}

// Side-menu links inside each control panel: [label, path, key]
function panel_links($panel) {
    $links = [
        'vendor' => [
            ['Dashboard',        '/vendor',           'dashboard'],
            ['My products',      '/vendor/products',  'products'],
            ['Store orders',     '/vendor/orders',    'orders'],
        ],
        'staff' => [
            ['Dashboard',        '/staff',            'dashboard'],
            ['Fulfilment board', '/staff/orders',     'orders'],
            ['Inventory',        '/staff/inventory',  'inventory'],
            ['Listing approval', '/staff/reviews',    'reviews'],
        ],
        'admin' => [
            ['Dashboard',        '/admin',            'dashboard'],
            ['Products',         '/admin/products',   'products'],
            ['Customer reviews', '/admin/customer_reviews', 'customer_reviews'],
            ['Orders',           '/admin/orders',     'orders'],
            ['Users',            '/admin/users',      'users'],
            ['Vendors',          '/admin/vendors',    'vendors'],
            ['Vendor applications', '/admin/vendor_applications', 'applications'],
            ['Account access requests', '/admin/recovery_requests', 'recovery'],
            ['Categories',       '/admin/categories', 'categories'],
            ['Support inbox',    '/support/inbox',    'support'],
        ],
    ];
    return $links[$panel] ?? [];
}

// Settings dropdown links: [label, path]. Guests have no account role.
function menu_links($role) {
    if ($role === null) {
        return [['Theme', '/settings'], ['Become a vendor', '/vendor/apply']];
    }
    $out = [];
    if ($role === 'admin') {
        $out[] = ['Admin console', '/admin'];
        $out[] = ['Staff desk', '/staff'];
        $out[] = ['Vendor centre', '/vendor'];
    } elseif ($role === 'staff') {
        $out[] = ['Staff desk', '/staff'];
    } elseif ($role === 'vendor') {
        $out[] = ['Vendor centre', '/vendor'];
    }
    if (can_sell($role)) {
        $out[] = ['Sell a product', '/sell'];
    }
    $out[] = ['My account', '/account'];
    if ($role === 'customer') $out[] = ['Apply to sell', '/vendor/apply'];
    if (can_buy($role)) $out[] = ['My orders', '/order/history'];
    $out[] = ['Theme', '/settings'];
    $out[] = ['Password recovery', '/auth/forgot'];
    return $out;
}

// ---------------------------------------------------------------
// Access control
// ---------------------------------------------------------------
function require_login() {
    if (empty($_SESSION['user'])) {
        $_SESSION['auth_next'] = safe_return_path(current_path());
        redirect('/auth/login');
    }
}

// $roles = list of roles allowed on the page, e.g. ['vendor', 'admin']
function require_role($roles) {
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        home_forbidden($roles);
        exit;
    }
}

// Passwords need the exact submitted text, including surrounding spaces.
function post_raw($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function post_str($key) {
    return trim(post_raw($key));
}

function post_fields($keys) {
    $fields = [];
    foreach ($keys as $key) $fields[$key] = post_str($key);
    return $fields;
}

// A database date-time as "24 Oct 2026".
function fmt_date($dateTime) {
    $time = strtotime((string)$dateTime);
    return $time ? date('d M Y', $time) : '';
}

// Form helpers: the error text for a field, and the aria-invalid attribute when it has an error.
function err_text($errors, $key) {
    return e($errors[$key] ?? '');
}
function err_attr($errors, $key) {
    return isset($errors[$key]) ? 'aria-invalid="true"' : '';
}

// Keeps the logged-in user's role and name in step with the database, so a promotion,
// a demotion or a suspension takes effect on the very next page.
function session_refresh() {
    if (empty($_SESSION['user'])) return;
    $row = user_find($_SESSION['user']['id']);
    if ($row === false) db_fail();
    if (!$row || $row['status'] === 'suspended') {
        unset($_SESSION['user']);
        account_restore_guest_shopping();
        $_SESSION['flash'] = 'Your account has been suspended.' . (!empty($row['suspend_reason']) ? ' Reason: ' . $row['suspend_reason'] : '');
        return;
    }
    $fingerprint = hash('sha256', $row['password_hash']);
    if (!is_string($_SESSION['user']['password_fingerprint'] ?? null)
        || !hash_equals($_SESSION['user']['password_fingerprint'], $fingerprint)) {
        unset($_SESSION['user']);
        account_restore_guest_shopping();
        $_SESSION['flash'] = 'Please log in again to continue securely.';
        return;
    }
    $_SESSION['user']['password_fingerprint'] = $fingerprint;
    $_SESSION['user']['role']  = $row['role'];
    $_SESSION['user']['name']  = $row['full_name'];
    $_SESSION['user']['email'] = $row['email'];
    $_SESSION['user']['username'] = $row['username'];
    $_SESSION['user']['contact_email'] = $row['contact_email'];
    $_SESSION['user']['must_change_password'] = (bool)$row['must_change_password'];
    $_SESSION['user']['profile_photo'] = $row['profile_photo'] ?? null;
}

// A text value from the address bar (?q=...) as a trimmed string (empty if missing or not text).
function get_str($key) {
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
