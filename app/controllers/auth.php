<?php

function auth_page($tab, $data = []) {
    render('auth/index', $data + [
        'title' => $tab === 'register' ? 'Create customer account' : 'Log in',
        'tab' => $tab, 'flash' => null, 'loginErrors' => [], 'loginOld' => ['identifier' => ''],
        'regErrors' => [], 'regOld' => ['username' => '', 'full_name' => '', 'email' => '', 'phone' => ''],
    ]);
}

function auth_login() {
    if (get_str('next') !== '') $_SESSION['auth_next'] = safe_return_path(get_str('next'), '');
    if (!empty($_SESSION['user'])) redirect(auth_destination(true) ?: role_home($_SESSION['user']['role']));
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $errors = [];
    $old = ['identifier' => ''];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $old['identifier'] = strtolower(post_str('identifier'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $identifierError = strpos($old['identifier'], '@') !== false
            ? email_validation_error($old['identifier']) : account_username_error($old['identifier']);
        if ($identifierError) $errors['identifier'] = $identifierError;
        if ($password === '') $errors['password'] = 'Enter your password.';
        if (!$errors) {
            [$user, $loginProblem] = login_password_check($old['identifier'], $password);
            if ($loginProblem) {
                $errors['form'] = $loginProblem;
            } elseif ($user) {
                if (!empty($user['registration_id'])) {
                    session_regenerate_id(true);
                    unset($_SESSION['registration_user_id']);
                    $_SESSION['registration_id'] = $user['registration_id'];
                    notice('Verify your email to finish creating your account. Your account has not been saved yet.');
                    redirect('/account/verification');
                } elseif ($user['status'] === 'suspended') {
                    $errors['form'] = 'This account has been suspended.'
                        . (!empty($user['suspend_reason']) ? ' Reason: ' . $user['suspend_reason'] : '')
                        . ' Please contact Econsave support.';
                } elseif ($user['role'] === 'customer' && $user['status'] === 'pending') {
                    session_regenerate_id(true);
                    unset($_SESSION['registration_id']);
                    $_SESSION['registration_user_id'] = (int)$user['id'];
                    notice('Verify your email to finish creating your account.');
                    redirect('/account/verification');
                } elseif (account_temporary_expired($user)) {
                    $errors['form'] = 'These temporary credentials have expired. Request an administrator reset.';
                } elseif (can_buy($user['role']) && !$user['must_change_password'] && !cart_merge($user['id'], cart_raw())) {
                    $errors['form'] = db_error_message();
                } else {
                    session_regenerate_id(true);
                    unset($_SESSION['registration_user_id'], $_SESSION['registration_id']);
                    $_SESSION['user'] = [
                        'id' => $user['id'], 'name' => $user['full_name'], 'username' => $user['username'],
                        'email' => $user['email'], 'contact_email' => $user['contact_email'], 'role' => $user['role'],
                        'must_change_password' => (bool)$user['must_change_password'],
                        'password_fingerprint' => hash('sha256', $user['password_hash']),
                    ];
                    if (can_buy($user['role']) && !$user['must_change_password']) {
                        $_SESSION['cart_owner_id'] = (int)$user['id'];
                        unset($_SESSION['cart'], $_SESSION['cart_draft_revision']);
                    } else {
                        $_SESSION['guest_shopping'] = ['cart' => cart_raw(), 'favorites' => favorites_raw()];
                        unset($_SESSION['cart'], $_SESSION['cart_owner_id'], $_SESSION['cart_draft_revision'], $_SESSION['favorites'], $_SESSION['favorites_owner_id']);
                    }
                    if ($user['must_change_password']) redirect('/auth/change_password');
                    redirect(auth_destination(true) ?: role_home($user['role']));
                }
            } else {
                $errors['form'] = 'Incorrect username/email or password.';
            }
        }
    }
    auth_page('login', ['flash' => $flash, 'loginErrors' => $errors, 'loginOld' => $old]);
}

function auth_register() {
    if (get_str('next') !== '') $_SESSION['auth_next'] = safe_return_path(get_str('next'), '');
    if (!empty($_SESSION['user'])) redirect(role_home($_SESSION['user']['role']));
    $errors = [];
    $old = ['username' => '', 'full_name' => '', 'email' => '', 'phone' => ''];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        foreach ($old as $key => $value) $old[$key] = post_str($key);
        $old['username'] = strtolower($old['username']);
        $old['email'] = strtolower($old['email']);
        $phone = preg_replace('/[\s-]/', '', $old['phone']);
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        if ($error = account_username_error($old['username'])) $errors['username'] = $error;
        if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $old['full_name'])) $errors['full_name'] = 'Enter your full name (2 to 60 letters).';
        if ($error = email_validation_error($old['email'])) $errors['email'] = $error;
        if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $phone)) $errors['phone'] = 'Enter a valid Malaysian mobile number, e.g. 012-345 6789.';
        if ($error = account_password_error($password)) $errors['password'] = $error;
        if ($confirm === '' || $confirm !== $password) $errors['confirm_password'] = 'Passwords do not match.';
        if (!$errors) {
            $byUsername = user_find_by_username($old['username']);
            $byEmail = user_find_by_email($old['email']);
            if ($byUsername === false || $byEmail === false) {
                $errors['form'] = db_error_message();
            } else {
                if ($byUsername) $errors['username'] = 'This username is already in use.';
                if ($byEmail) $errors['email'] = 'This email is already registered. Try logging in.';
                if (!$errors) {
                    [$registrationId, $registrationError] = registration_start([
                        'full_name' => $old['full_name'], 'username' => $old['username'], 'email' => $old['email'],
                        'phone' => $phone, 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    if (!$registrationError) {
                        session_regenerate_id(true);
                        unset($_SESSION['registration_user_id']);
                        $_SESSION['registration_id'] = $registrationId;
                        notice('Check your email to finish creating your account. Your account will be saved only after verification.');
                        redirect('/account/verification');
                    }
                    $errors['form'] = $registrationError;
                }
            }
        }
    }
    auth_page('register', ['regErrors' => $errors, 'regOld' => $old]);
}

function auth_change_password() {
    require_login();
    header('Cache-Control: no-store');
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        if ($password !== $confirm) $errors['form'] = 'Passwords do not match.';
        elseif ($error = account_change_password((int)$_SESSION['user']['id'], $current, $password)) $errors['form'] = $error;
        else {
            unset($_SESSION['user']);
            account_restore_guest_shopping();
            session_regenerate_id(true);
            $_SESSION['flash'] = 'Password changed. Log in with your username and new password.';
            redirect('/auth/login');
        }
    }
    render('auth/change_password', ['title' => 'Choose your password', 'errors' => $errors]);
}

function auth_logout() {
    $guestDraft = $_SESSION['guest_shopping'] ?? null;
    $_SESSION = [];
    session_destroy();
    session_start();
    if ($guestDraft !== null) {
        $_SESSION['guest_shopping'] = $guestDraft;
        account_restore_guest_shopping();
    }
    $_SESSION['flash'] = 'You have been logged out.';
    redirect('/auth/login');
}
