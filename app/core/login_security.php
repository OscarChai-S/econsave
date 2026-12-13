<?php

function login_password_check($identifier, $password) {
    $user = user_find_for_login($identifier);
    if ($user === false) return [null, db_error_message()];
    $accounts = [];
    if ($user) {
        $accounts[hash('sha256', 'user:' . $user['id'])] = $user;
    } else {
        foreach (registration_login_candidates($identifier) as $registration) {
            $accounts[hash('sha256', 'registration:' . $registration['registration_id'])] = $registration;
        }
        if (!$accounts) $accounts[hash('sha256', 'identifier:' . strtolower(trim($identifier)))] = null;
    }
    $requester = hash('sha256', 'login-ip:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $identityLimits = array_fill_keys(array_keys($accounts), 3);
    ksort($identityLimits);
    $limits = [$requester => 30] + $identityLimits;
    $blockedMessage = 'Login is temporarily unavailable after repeated attempts. Try again in 5 minutes.';
    $attempts = [];
    if (!db_begin()) return [null, db_error_message()];
    foreach (array_keys($limits) as $key) {
        $ok = db_query('INSERT IGNORE INTO login_attempts (identity_hash, window_started_at) VALUES (?, UTC_TIMESTAMP())', 's', [$key]);
        $rows = $ok ? db_query('SELECT *, blocked_until > UTC_TIMESTAMP() AS blocked, window_started_at <= UTC_TIMESTAMP() - INTERVAL 5 MINUTE AS expired FROM login_attempts WHERE identity_hash = ? FOR UPDATE', 's', [$key]) : false;
        if (!$rows) { db_rollback(); return [null, db_error_message()]; }
        $attempts[$key] = $rows[0];
        if ($key === $requester && $attempts[$key]['blocked']) {
            db_rollback();
            return [null, $blockedMessage];
        }
    }
    $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
    $authenticated = null;
    $checked = [];
    foreach ($accounts as $key => $account) {
        if ($attempts[$key]['blocked']) continue;
        $checked[$key] = $limits[$key];
        if (password_verify($password, $account['password_hash'] ?? $dummy) && $account !== null) {
            $authenticated = $account;
            $checked = [$key => $limits[$key]];
            break;
        }
    }
    if (!$checked) { db_rollback(); return [null, $blockedMessage]; }
    $checked[$requester] = $limits[$requester];
    $blocked = false;
    foreach ($checked as $key => $limit) {
        $attempt = $attempts[$key];
        $reset = $attempt['expired'] || $attempt['blocked_until'] !== null || $authenticated !== null;
        $failures = $authenticated !== null ? 0 : ($reset ? 1 : (int)$attempt['failures'] + 1);
        $until = $failures >= $limit ? gmdate('Y-m-d H:i:s', time() + 300) : null;
        $started = $reset ? gmdate('Y-m-d H:i:s') : $attempt['window_started_at'];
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
    return $authenticated !== null ? [$authenticated, null] : [null, $blocked ? $blockedMessage : 'Incorrect username/email or password.'];
}
