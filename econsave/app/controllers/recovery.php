<?php

function recovery_mail_available() {
    $origin = parse_url(PASSWORD_RESET_ORIGIN);
    $local = in_array($origin['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true);
    return PASSWORD_RESET_MAIL_ENABLED && filter_var(PASSWORD_RESET_FROM, FILTER_VALIDATE_EMAIL)
        && (($origin['scheme'] ?? '') === 'https' || ($local && ($origin['scheme'] ?? '') === 'http'))
        && !isset($origin['user']) && !isset($origin['pass']) && !isset($origin['query']) && !isset($origin['fragment']);
}

function recovery_forgot() {
    $errors = [];
    $email = '';
    $sent = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $email = strtolower(post_str('email'));
        if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter the email address you use for Econsave.';
        } elseif (recovery_mail_available()) {
            $emailHash = hash('sha256', $email);
            $requesterHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
            $recent = db_query('SELECT COUNT(*) AS n FROM password_reset_tokens WHERE created_at > CURRENT_TIMESTAMP() - INTERVAL 1 HOUR AND (email_hash = ? OR requester_hash = ?)', 'ss', [$emailHash, $requesterHash]);
            if ($recent === false) {
                $errors['form'] = 'Password recovery is unavailable. You can send an account help request below.';
            } elseif ((int)$recent[0]['n'] >= 5) {
                $errors['form'] = 'Too many requests. Wait an hour before trying again, or send an account help request.';
            } else {
                $user = user_find_by_email($email);
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $userId = $user && $user['status'] !== 'suspended' ? (int)$user['id'] : null;
                $saved = $user !== false && db_query('INSERT INTO password_reset_tokens (user_id, email_hash, requester_hash, token_hash, expires_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE)', 'isss', [$userId, $emailHash, $requesterHash, $tokenHash]);
                if (!$saved) {
                    $errors['form'] = 'Password recovery is unavailable. Send an account help request below.';
                } else {
                    $sent = true;
                    if ($userId) {
                        $url = PASSWORD_RESET_ORIGIN . '/auth/reset?token=' . rawurlencode($token);
                        $delivered = @mail($email, 'Reset your Econsave password', "Use this link within 30 minutes to choose a new password:\n\n" . $url . "\n\nIf you did not request this, you can ignore this email.", 'From: ' . PASSWORD_RESET_FROM);
                        if (!$delivered) db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ?', 's', [$tokenHash]);
                    }
                }
            }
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
    $rows = $token === '' ? [] : db_query('SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() AND user_id IS NOT NULL', 's', [hash('sha256', $token)]);
    $valid = is_array($rows) && count($rows) === 1;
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
            $lockedUser = $ok ? db_query('SELECT id FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]) : false;
            $lockedToken = $lockedUser ? db_query('SELECT id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() FOR UPDATE', 's', [hash('sha256', $token)]) : false;
            $ok = $lockedToken && user_set_password($userId, password_hash($password, PASSWORD_DEFAULT));
            if ($ok) $ok = db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ?', 'i', [$userId]);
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
