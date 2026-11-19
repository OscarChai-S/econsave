<?php

function login_password_check($identifier, $password) {
    $user = user_find_for_login($identifier);
    $registration = $user === null ? registration_find_for_login($identifier) : null;
    if ($user === false || !db_begin()) return [null, db_error_message()];
    $identity = hash('sha256', $user ? 'user:' . $user['id'] : ($registration ? 'registration:' . $registration['registration_id'] : 'identifier:' . strtolower(trim($identifier))));
    $requester = hash('sha256', 'login-ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $limits = [$identity => 3, $requester => 30];
    ksort($limits);
    $attempts = [];
    foreach ($limits as $key => $limit) {
        $ok = db_query('INSERT IGNORE INTO login_attempts (identity_hash, window_started_at) VALUES (?, UTC_TIMESTAMP())', 's', [$key]);
        $rows = $ok ? db_query('SELECT *, blocked_until > UTC_TIMESTAMP() AS blocked, window_started_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE AS expired FROM login_attempts WHERE identity_hash = ? FOR UPDATE', 's', [$key]) : false;
        if (!$rows) { db_rollback(); return [null, db_error_message()]; }
        $attempts[$key] = $rows[0];
    }
    foreach ($attempts as $attempt) {
        if ($attempt['blocked']) {
            db_rollback();
            return [null, 'Login is temporarily unavailable after repeated attempts. Try again in 5 minutes.'];
        }
    }
    $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
    $valid = password_verify($password, $user['password_hash'] ?? $registration['password_hash'] ?? $dummy) && ($user || $registration);
    $blocked = false;
    foreach ($limits as $key => $limit) {
        $attempt = $attempts[$key];
        $failures = $valid ? 0 : (($attempt['expired'] || $attempt['blocked_until'] !== null) ? 1 : (int)$attempt['failures'] + 1);
        $until = $failures >= $limit ? gmdate('Y-m-d H:i:s', time() + 300) : null;
        $started = ($attempt['expired'] || $attempt['blocked_until'] !== null || $valid) ? gmdate('Y-m-d H:i:s') : $attempt['window_started_at'];
        if (!db_query('UPDATE login_attempts SET failures = ?, window_started_at = ?, blocked_until = ? WHERE identity_hash = ?', 'isss', [$failures, $started, $until, $key])) {
            db_rollback();
            return [null, db_error_message()];
        }
        $blocked = $blocked || $until !== null;
    }
    if ($blocked && !account_event('login_temporarily_blocked', $user['id'] ?? null)) {
        db_rollback();
        return [null, db_error_message()];
    }
    if (!db_commit()) { db_rollback(); return [null, db_error_message()]; }
    return $valid ? [$user ?? $registration, null] : [null, $blocked
        ? 'Login is temporarily unavailable after repeated attempts. Try again in 5 minutes.'
        : 'Incorrect username/email or password.'];
}
