<?php

require_once APP_PATH . '/core/mail.php';

function customer_verification_required() {
    $user = user_find((int)($_SESSION['user']['id'] ?? 0));
    if ($user === false) db_fail();
    if ($user && $user['role'] === 'customer' && empty($user['email_verified_at'])) {
        notice('Verify your email before checking out or writing a customer review.', 'error');
        redirect('/account/verification');
    }
}

function verification_issue($userId) {
    if (mail_problem() !== null || !db_begin()) return false;
    $rows = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [(int)$userId]);
    $user = $rows[0] ?? null;
    if (!$user || $user['role'] !== 'customer' || $user['status'] !== 'active' || $user['email_verified_at']) {
        db_rollback();
        return false;
    }
    $requester = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local-operator');
    $recent = db_query('SELECT COUNT(*) AS total, COALESCE(SUM(user_id = ? AND created_at > CURRENT_TIMESTAMP() - INTERVAL 60 SECOND), 0) AS cooldown FROM email_verification_tokens WHERE created_at > CURRENT_TIMESTAMP() - INTERVAL 1 HOUR AND (user_id = ? OR requester_hash = ?)', 'iis', [(int)$userId, (int)$userId, $requester]);
    if (!$recent || (int)$recent[0]['total'] >= 5 || (int)$recent[0]['cooldown'] > 0) {
        db_rollback();
        return false;
    }
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $ok = db_query('UPDATE email_verification_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [(int)$userId])
        && db_query('INSERT INTO email_verification_tokens (user_id, email_hash, requester_hash, token_hash, expires_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP() + INTERVAL 30 MINUTE)', 'isss', [(int)$userId, hash('sha256', strtolower($user['email'])), $requester, $hash]);
    if (!$ok || !db_commit()) { db_rollback(); return false; }
    $accepted = app_send_mail($user['email'], 'Verify your Econsave email', "Verify your customer email within 30 minutes:\n\n" . PASSWORD_RESET_ORIGIN . '/account/verify?token=' . $token . "\n\nThis link can be used once. If you did not request this, ignore it.");
    if (!$accepted) db_query('UPDATE email_verification_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ?', 's', [$hash]);
    return $accepted;
}

function verification_consume($token) {
    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) return false;
    $hash = hash('sha256', $token);
    $rows = db_query('SELECT user_id FROM email_verification_tokens WHERE token_hash = ?', 's', [$hash]);
    if (!$rows || !db_begin()) return false;
    $userId = (int)$rows[0]['user_id'];
    $users = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]);
    $tokens = db_query('SELECT * FROM email_verification_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() FOR UPDATE', 's', [$hash]);
    $user = $users[0] ?? null;
    $tokenRow = $tokens[0] ?? null;
    $ok = $user && $tokenRow && $user['role'] === 'customer' && $user['status'] === 'active'
        && hash_equals($tokenRow['email_hash'], hash('sha256', strtolower($user['email'])))
        && db_query('UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE id = ?', 'i', [$userId])
        && db_query('UPDATE email_verification_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [$userId])
        && account_event('customer_email_verified', $userId);
    if (!$ok || !db_commit()) { db_rollback(); return false; }
    return true;
}

function verification_change_email($userId, $email, $password) {
    $error = email_validation_error($email);
    if ($error) return $error;
    if (!db_begin()) return db_error_message();
    $rows = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [(int)$userId]);
    $user = $rows[0] ?? null;
    if (!$user || $user['role'] !== 'customer' || !password_verify($password, $user['password_hash'])) {
        db_rollback();
        return 'Check your current password and email.';
    }
    if (strtolower($user['email']) === $email) { db_rollback(); return 'Enter a different email address.'; }
    $ok = db_query('UPDATE users SET email = ?, email_verified_at = NULL WHERE id = ?', 'si', [$email, (int)$userId]);
    if (!$ok) {
        $duplicate = db_last_errno() === 1062;
        db_rollback();
        return $duplicate ? 'This email address cannot be used.' : db_error_message();
    }
    $ok = db_query('UPDATE email_verification_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [(int)$userId])
        && db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [(int)$userId])
        && account_event('customer_email_changed', $userId);
    if (!$ok || !db_commit()) { db_rollback(); return db_error_message(); }
    $_SESSION['user']['email'] = $email;
    return null;
}
