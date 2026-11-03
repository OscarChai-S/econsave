<?php
// Log in / create account / log out.

// Both /auth/login and /auth/register show the same page; $tab picks which one is open.
function auth_page($tab, $data = []) {
    $defaults = [
        'title'       => ($tab === 'register') ? 'Create account' : 'Log in',
        'tab'         => $tab,
        'flash'       => null,
        'loginErrors' => [],
        'loginOld'    => ['email' => ''],
        'regErrors'   => [],
        'regOld'      => ['account_type' => 'customer', 'store_name' => '', 'business_reg_no' => '',
                          'full_name' => '', 'email' => '', 'phone' => ''],
    ];
    render('auth/index', $data + $defaults);
}

function auth_login() {
    if (get_str('next') !== '') $_SESSION['auth_next'] = safe_return_path(get_str('next'), '');
    if (!empty($_SESSION['user'])) redirect(auth_destination(true) ?: role_home($_SESSION['user']['role']));

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $errors = [];
    $old = ['email' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $old['email'] = strtolower(post_str('email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        if ($old['email'] === '') {
            $errors['email'] = 'Enter your email address.';
        } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        }

        if (!$errors) {
            $user = user_find_by_email($old['email']);
            if ($user === false) {
                $errors['form'] = db_error_message();
            } elseif ($user && password_verify($password, $user['password_hash'])) {
                if ($user['status'] === 'suspended') {
                    $errors['form'] = 'This account has been suspended.'
                        . (!empty($user['suspend_reason']) ? ' Reason: ' . $user['suspend_reason'] : '')
                        . ' Please contact Econsave support.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id'    => $user['id'],
                        'name'  => $user['full_name'],
                        'email' => $user['email'],
                        'role'  => $user['role'],
                        'password_fingerprint' => hash('sha256', $user['password_hash']),
                    ];
                    redirect(auth_destination(true) ?: role_home($user['role']));
                }
            } else {
                $errors['form'] = 'Incorrect email or password.';
            }
        }
    }

    auth_page('login', ['flash' => $flash, 'loginErrors' => $errors, 'loginOld' => $old]);
}

function auth_register() {
    if (get_str('next') !== '') $_SESSION['auth_next'] = safe_return_path(get_str('next'), '');
    if (!empty($_SESSION['user'])) redirect(role_home($_SESSION['user']['role']));

    $errors = [];
    $old = ['account_type' => 'customer', 'store_name' => '', 'business_reg_no' => '',
            'full_name' => '', 'email' => '', 'phone' => ''];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        // Only customer and vendor can be chosen here. Staff and admin accounts are created by an admin.
        $type = (post_str('account_type') === 'vendor') ? 'vendor' : 'customer';
        $old['account_type']    = $type;
        $old['store_name']      = post_str('store_name');
        $old['business_reg_no'] = post_str('business_reg_no');
        $old['full_name']       = post_str('full_name');
        $old['email']           = strtolower(post_str('email'));
        $old['phone']           = post_str('phone');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm  = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        $phone    = preg_replace('/[\s-]/', '', $old['phone']);
        $regNo    = preg_replace('/[\s-]/', '', $old['business_reg_no']);

        if ($type === 'vendor') {
            if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}\s&.\'-]{1,59}$/u', $old['store_name'])) {
                $errors['store_name'] = 'Enter your store name (2 to 60 characters).';
            }
            if (!preg_match('/^\d{12}$/', $regNo)) {
                $errors['business_reg_no'] = 'Enter your 12-digit SSM registration number.';
            }
        }
        if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $old['full_name'])) {
            $errors['full_name'] = 'Enter your full name (2 to 60 letters).';
        }
        if ($old['email'] === '' || strlen($old['email']) > 120 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $phone)) {
            $errors['phone'] = 'Enter a valid Malaysian mobile number, e.g. 012-345 6789.';
        }
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Use at least 8 characters with an upper-case letter, a lower-case letter and a number.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Password is too long (maximum 72 characters).';
        }
        if ($confirm === '' || $confirm !== $password) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if (!$errors) {
            $existing = user_find_by_email($old['email']);
            if ($existing === false) {
                $errors['form'] = db_error_message();
            } elseif ($existing) {
                $errors['email'] = 'This email is already registered. Try logging in.';
            } else {
                $saved = user_create(
                    $old['full_name'], $old['email'], $phone,
                    password_hash($password, PASSWORD_DEFAULT),
                    $type,
                    ($type === 'vendor') ? $old['store_name'] : null,
                    ($type === 'vendor') ? $regNo : null,
                    ($type === 'vendor') ? 'pending' : 'active'      // vendors wait for an admin to approve them
                );
                if ($saved) {
                    $_SESSION['flash'] = ($type === 'vendor')
                        ? 'Vendor application received. You can log in now. Selling opens once an admin approves your store.'
                        : 'Account created. You can log in now.';
                    redirect('/auth/login');
                } elseif (db_last_errno() === 1062) {
                    $errors['email'] = 'This email is already registered. Try logging in.';
                } else {
                    $errors['form'] = db_error_message();
                }
            }
        }
    }

    auth_page('register', ['regErrors' => $errors, 'regOld' => $old]);
}

function auth_logout() {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'] = 'You have been logged out.';
    redirect('/auth/login');
}
