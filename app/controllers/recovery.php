<?php

require_once APP_PATH . '/core/recovery_mail.php';

function recovery_reserve_link($email, $purpose) {
    $emailHash = hash('sha256', strtolower($email));
    $requesterHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    $locks = [];
    try {
        foreach (['requester' => $requesterHash, 'email' => $emailHash] as $scope => $hash) {
            $name = hash('sha256', DB_NAME . ':password-reset:' . $scope . ':' . $hash);
            $lock = db_query('SELECT GET_LOCK(?, 3) AS acquired', 's', [$name]);
            if ((int)($lock[0]['acquired'] ?? 0) !== 1) return false;
            $locks[] = $name;
        }
        $recent = db_query('SELECT COUNT(*) AS total,
                COALESCE(SUM(email_hash = ? AND created_at > CURRENT_TIMESTAMP() - INTERVAL 60 SECOND), 0) AS cooldown
            FROM password_reset_tokens
            WHERE created_at > CURRENT_TIMESTAMP() - INTERVAL 1 HOUR AND (email_hash = ? OR requester_hash = ?)',
            'sss', [$emailHash, $emailHash, $requesterHash]);
        if ($recent === false) return false;
        if ((int)$recent[0]['total'] >= 5) return ['retry_after' => 3600];
        if ((int)$recent[0]['cooldown'] > 0) return ['retry_after' => 60];

        if ($purpose === 'owner_admin') {
            $user = user_find(OWNER_ADMIN_ID);
            $eligible = $user && $user['role'] === 'admin' && $user['status'] === 'active';
        } else {
            $user = user_find_by_email(strtolower($email));
            $eligible = $user && $user['status'] !== 'suspended';
        }
        if ($user === false) return false;
        $userId = $eligible ? (int)$user['id'] : null;
        $token = bin2hex(random_bytes(32));
        $saved = db_query('INSERT INTO password_reset_tokens (user_id, purpose, email_hash, requester_hash, token_hash, expires_at)
            VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE)',
            'issss', [$userId, $purpose, $emailHash, $requesterHash, hash('sha256', $token)]);
        return $saved ? ['token' => $userId ? $token : null] : false;
    } finally {
        foreach ($locks as $name) db_query('SELECT RELEASE_LOCK(?)', 's', [$name]);
    }
}

function recovery_request_link($email, $purpose) {
    $reservation = recovery_reserve_link($email, $purpose);
    if ($reservation === false) return 'Password recovery is temporarily unavailable.';
    if (isset($reservation['retry_after'])) {
        $retryAfter = $reservation['retry_after'];
        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        return $retryAfter === 60
            ? 'Too many requests. Wait 60 seconds before requesting another reset link.'
            : 'Too many requests. Wait an hour before trying again.';
    }
    if ($token = $reservation['token']) {
        $subject = $purpose === 'owner_admin' ? 'Reset your Econsave owner password' : 'Reset your Econsave password';
        $url = PASSWORD_RESET_ORIGIN . '/auth/reset?token=' . rawurlencode($token);
        $body = "Use this link within 30 minutes to choose a new password:\n\n" . $url
            . "\n\nIf you did not request this, you can ignore this email.";
        if (!recovery_send_mail($email, $subject, $body)) {
            db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ?', 's', [hash('sha256', $token)]);
        }
    }
    return null;
}

function recovery_forgot() {
    $errors = [];
    $email = '';
    $sent = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $email = strtolower(post_str('email'));
        $emailError = email_validation_error($email);
        if ($emailError) {
            $errors['email'] = $emailError;
        } elseif (recovery_mail_available()) {
            $error = recovery_request_link($email, 'customer');
            if ($error) $errors['form'] = $error;
            else $sent = true;
        }
    }
    header('Referrer-Policy: no-referrer');
    render('auth/forgot', ['title' => 'Reset your password', 'errors' => $errors, 'email' => $email, 'sent' => $sent, 'mailAvailable' => recovery_mail_available()]);
}

function recovery_reset() {
    header('Referrer-Policy: no-referrer');
    if (get_str('token') !== '') {
        $token = get_str('token');
        $_SESSION['password_reset_token'] = preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : '';
        redirect('/auth/reset');
    }
    $token = $_SESSION['password_reset_token'] ?? '';
    $rows = $token === '' ? [] : db_query('SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() AND user_id IS NOT NULL', 's', [hash('sha256', $token)]);
    $candidate = $rows[0] ?? null;
    $valid = $candidate && recovery_token_eligible($candidate, user_find((int)$candidate['user_id']));
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
        if (!$valid) $errors['form'] = 'This reset link expired or has already been used. Request a new link.';
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) $errors['password'] = 'Use 8 to 72 characters with an upper-case letter, a lower-case letter and a number.';
        if ($password !== $confirm) $errors['confirm_password'] = 'Passwords do not match.';
        if (!$errors) {
            $userId = (int)$rows[0]['user_id'];
            $ok = db_begin();
            $lockedUser = $ok ? db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]) : false;
            $lockedToken = $lockedUser ? db_query('SELECT * FROM password_reset_tokens WHERE token_hash = ? AND user_id = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() FOR UPDATE', 'si', [hash('sha256', $token), $userId]) : false;
            $ok = $lockedToken && recovery_token_eligible($lockedToken[0], $lockedUser[0])
                && user_set_password($userId, password_hash($password, PASSWORD_DEFAULT));
            if ($ok) $ok = db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ?', 'i', [$userId]);
            if ($ok) $ok = account_event('recovery_completed', $userId, $lockedToken[0]['purpose']);
            if ($ok && db_commit()) {
                unset($_SESSION['password_reset_token']);
                if ((int)($_SESSION['user']['id'] ?? 0) === $userId) unset($_SESSION['user']);
                session_regenerate_id(true);
                $_SESSION['flash'] = 'Password changed. Log in with your new password.';
                redirect('/auth/login');
            }
            db_rollback();
            $errors['form'] = 'We could not change your password. Try again or request a new link.';
        }
    }
    render('auth/reset', ['title' => 'Choose a new password', 'valid' => $valid, 'errors' => $errors]);
}

function recovery_token_eligible($token, $user) {
    if (!$user || $user['status'] === 'suspended') return false;
    if ($token['purpose'] === 'customer') {
        return $user['role'] === 'customer' && !empty($user['email'])
            && hash_equals($token['email_hash'], hash('sha256', strtolower($user['email'])));
    }
    return $token['purpose'] === 'owner_admin' && $user['role'] === 'admin' && $user['status'] === 'active'
        && (int)$user['id'] === OWNER_ADMIN_ID && filter_var(OWNER_RECOVERY_EMAIL, FILTER_VALIDATE_EMAIL)
        && hash_equals($token['email_hash'], hash('sha256', strtolower(OWNER_RECOVERY_EMAIL)));
}

function recovery_owner() {
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');
    $available = OWNER_ADMIN_ID > 0 && filter_var(OWNER_RECOVERY_EMAIL, FILTER_VALIDATE_EMAIL) && recovery_mail_available();
    $sent = false;
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        if ($available) {
            $error = recovery_request_link(OWNER_RECOVERY_EMAIL, 'owner_admin');
            if ($error) $errors['form'] = $error;
            else $sent = true;
        }
    }
    render('auth/owner_recovery', ['title' => 'Owner account recovery', 'available' => $available, 'sent' => $sent, 'errors' => $errors]);
}

function recovery_account_help() {
    $old = ['username' => '', 'contact_email' => '', 'contact_phone' => '', 'message' => ''];
    $errors = [];
    $sent = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        foreach ($old as $key => $value) $old[$key] = post_str($key);
        $old['username'] = strtolower($old['username']);
        $old['contact_email'] = strtolower($old['contact_email']);
        $old['contact_phone'] = preg_replace('/[\s-]/', '', $old['contact_phone']);
        if ($error = account_username_error($old['username'])) $errors['username'] = $error;
        if ($old['contact_email'] !== '' && ($error = email_validation_error($old['contact_email']))) $errors['contact_email'] = $error;
        if ($old['contact_phone'] !== '' && !preg_match('/^(\+?60|0)1\d{8,9}$/D', $old['contact_phone'])) $errors['contact_phone'] = 'Enter a valid Malaysian mobile number.';
        if (strlen($old['message']) < 20 || strlen($old['message']) > 2000) $errors['message'] = 'Describe your request in 20 to 2,000 characters. Never include a password.';
        if (!$errors) {
            $requesterHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
            $recent = db_query('SELECT COUNT(*) AS total FROM account_recovery_requests WHERE created_at > CURRENT_TIMESTAMP() - INTERVAL 1 HOUR AND (claimed_username = ? OR requester_hash = ?)', 'ss', [$old['username'], $requesterHash]);
            if ($recent === false) $errors['form'] = 'Account help is temporarily unavailable.';
            elseif ((int)$recent[0]['total'] >= 5) $errors['form'] = 'Too many requests. Wait an hour before trying again.';
            else {
                $target = user_find_by_username($old['username']);
                $ok = $target !== false && db_query('INSERT INTO account_recovery_requests (claimed_username, target_user_id, requester_user_id, contact_email, contact_phone, message, requester_hash) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    'siissss', [$old['username'], $target['id'] ?? null, $_SESSION['user']['id'] ?? null, $old['contact_email'] ?: null, $old['contact_phone'] ?: null, $old['message'], $requesterHash]);
                if (!$ok) $errors['form'] = 'Your request could not be saved. Please retry.';
                else {
                    $requestId = db_insert_id();
                    $sent = true;
                    account_notify_admin('Econsave account access request', '/admin/recovery_request/' . $requestId);
                    $old = ['username' => '', 'contact_email' => '', 'contact_phone' => '', 'message' => ''];
                }
            }
        }
    }
    render('auth/account_help', ['title' => 'Request account access help', 'old' => $old, 'errors' => $errors, 'sent' => $sent]);
}
