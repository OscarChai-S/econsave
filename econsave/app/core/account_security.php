<?php

require_once APP_PATH . '/core/recovery_mail.php';

function account_username_error($username) {
    return preg_match('/^[a-z][a-z0-9._-]{2,31}$/D', $username) ? null
        : 'Use 3 to 32 characters: start with a letter, then use letters, numbers, dots, underscores or hyphens.';
}

function account_password_error($password) {
    return strlen($password) >= 8 && strlen($password) <= 72 && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password) && preg_match('/\d/', $password) ? null
        : 'Use 8 to 72 characters with an upper-case letter, a lower-case letter and a number.';
}

function account_temporary_expired($user) {
    return !empty($user['must_change_password'])
        && (empty($user['temporary_password_expires_at']) || strtotime($user['temporary_password_expires_at'] . ' UTC') <= time());
}

function account_event($type, $targetId = null, $reason = null, $applicationId = null, $requestId = null, $actorId = null) {
    return db_query('INSERT INTO account_security_events (actor_user_id, target_user_id, application_id, recovery_request_id, event_type, reason) VALUES (?, ?, ?, ?, ?, ?)',
        'iiiiss', [$actorId ?? ($_SESSION['user']['id'] ?? null), $targetId, $applicationId, $requestId, $type, $reason]);
}

function account_admin_lock($password = null) {
    $admins = db_query("SELECT * FROM users WHERE role = 'admin' ORDER BY id FOR UPDATE");
    if ($admins === false) return null;
    foreach ($admins as $admin) {
        if ((int)$admin['id'] !== (int)($_SESSION['user']['id'] ?? 0)) continue;
        if ($admin['status'] !== 'active' || $admin['must_change_password']
            || !hash_equals(hash('sha256', $admin['password_hash']), $_SESSION['user']['password_fingerprint'] ?? '')) return null;
        return $password === null || password_verify($password, $admin['password_hash']) ? $admin : null;
    }
    return null;
}

function account_internal_errors($data) {
    $errors = [];
    if ($error = account_username_error($data['username'])) $errors['username'] = $error;
    if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $data['full_name'])) $errors['full_name'] = 'Enter the full name (2 to 60 letters).';
    if (!preg_match('/^(\+?60|0)1\d{8,9}$/', $data['phone'])) $errors['phone'] = 'Enter a valid Malaysian mobile number.';
    if ($data['contact_email'] !== '' && ($error = email_validation_error($data['contact_email']))) $errors['contact_email'] = $error;
    if (!in_array($data['delivery_method'], ['handoff', 'email'], true)) $errors['delivery_method'] = 'Choose a credential handoff method.';
    if ($data['delivery_method'] === 'email' && ($data['contact_email'] === '' || empty($data['contact_verified']))) {
        $errors['delivery_method'] = 'Confirm the recipient through an established contact before emailing credentials.';
    }
    if ($data['delivery_method'] === 'email' && !recovery_mail_available()) $errors['delivery_method'] = 'Email transport is unavailable. Choose administrator handoff.';
    return $errors;
}

function account_provision($data, $role, $adminPassword, $applicationId = null) {
    if (!in_array($role, ['vendor', 'staff', 'admin'], true) || !db_begin()) return ['ok' => false, 'error' => 'Account creation is unavailable.'];
    $admin = account_admin_lock($adminPassword);
    if (!$admin) {
        db_rollback();
        return ['ok' => false, 'error' => 'Confirm your current administrator password.'];
    }
    if ($applicationId !== null) {
        $rows = db_query('SELECT * FROM vendor_applications WHERE id = ? FOR UPDATE', 'i', [$applicationId]);
        $application = $rows[0] ?? null;
        if (!$application || $application['status'] !== 'submitted' || $application['vendor_user_id']) {
            db_rollback();
            return ['ok' => false, 'error' => 'This application is no longer awaiting review.'];
        }
        if ($application['applicant_user_id'] !== null) {
            $applicants = db_query('SELECT status, role FROM users WHERE id = ? FOR UPDATE', 'i', [$application['applicant_user_id']]);
            if (!$applicants || $applicants[0]['role'] !== 'customer' || $applicants[0]['status'] !== 'active') {
                db_rollback();
                return ['ok' => false, 'error' => 'The linked customer account must be active.'];
            }
        }
        $data = array_replace($data, [
            'full_name' => $application['contact_name'], 'phone' => $application['contact_phone'],
            'contact_email' => $application['contact_email'] ?? '', 'store_name' => $application['store_name'],
            'business_reg_no' => $application['business_reg_no'],
        ]);
        $role = 'vendor';
    } elseif ($role === 'vendor') {
        db_rollback();
        return ['ok' => false, 'error' => 'Vendor accounts require an approved application.'];
    }
    $errors = account_internal_errors($data);
    if ($errors) {
        db_rollback();
        return ['ok' => false, 'error' => implode(' ', $errors)];
    }
    $temporary = bin2hex(random_bytes(16)) . 'Aa1!';
    $ok = db_query("INSERT INTO users (username, full_name, email, contact_email, phone, password_hash, role, store_name, business_reg_no, must_change_password, temporary_password_expires_at)
        VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, 1, UTC_TIMESTAMP() + INTERVAL 24 HOUR)", 'ssssssss',
        [$data['username'], $data['full_name'], $data['contact_email'] ?: null, $data['phone'],
         password_hash($temporary, PASSWORD_DEFAULT), $role, $data['store_name'] ?? null, $data['business_reg_no'] ?? null]);
    $duplicate = !$ok && db_last_errno() === 1062;
    $userId = $ok ? db_insert_id() : null;
    if ($ok && $applicationId !== null) {
        $ok = db_query("UPDATE vendor_applications SET status = 'approved', vendor_user_id = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), review_note = ? WHERE id = ? AND status = 'submitted'",
            'iisi', [$userId, $admin['id'], $data['review_note'] ?? 'Approved after review.', $applicationId]) && db_affected() === 1;
    }
    if ($ok) $ok = account_event('account_provisioned', $userId, $role, $applicationId);
    if (!$ok || !db_commit()) {
        db_rollback();
        return ['ok' => false, 'error' => $duplicate ? 'That username is already in use.' : 'The account could not be created. Please retry.'];
    }
    return account_credential_result($userId, $data['username'], $temporary, $data['contact_email'], $data['delivery_method'], $applicationId);
}

function account_credential_result($userId, $username, $temporary, $email = '', $method = 'handoff', $applicationId = null, $requestId = null) {
    $delivered = false;
    if ($method === 'email') {
        $delivered = recovery_send_mail($email, 'Your Econsave temporary account credentials',
            "Username: " . $username . "\nTemporary password: " . $temporary
            . "\n\nLog in at " . PASSWORD_RESET_ORIGIN . "/auth/login"
            . "\nThese credentials expire in 24 hours. You must choose a different password before using the account.");
    }
    account_event($method === 'email' ? ($delivered ? 'credential_mail_accepted' : 'credential_mail_failed') : 'credential_handoff',
        $userId, null, $applicationId, $requestId);
    return ['ok' => true, 'id' => $userId, 'username' => $username, 'password' => $delivered ? null : $temporary,
        'delivery_method' => $method, 'delivered' => $delivered];
}

function account_issue_temporary($target, $actorId, $reason, $requestId = null) {
    $temporary = bin2hex(random_bytes(16)) . 'Aa1!';
    $ok = db_query('UPDATE users SET password_hash = ?, must_change_password = 1, temporary_password_expires_at = UTC_TIMESTAMP() + INTERVAL 24 HOUR WHERE id = ?',
        'si', [password_hash($temporary, PASSWORD_DEFAULT), $target['id']]);
    if ($ok) $ok = db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [$target['id']]);
    if ($ok) $ok = account_event('credentials_reset', $target['id'], $reason, null, $requestId, $actorId);
    return $ok ? $temporary : false;
}

function account_reset_guard($target) {
    return hash_hmac('sha256', $target['id'] . ':' . $target['password_hash'], csrf_token());
}

function account_restore_guest_shopping() {
    if (!isset($_SESSION['guest_shopping'])) return;
    $draft = $_SESSION['guest_shopping'];
    unset($_SESSION['guest_shopping'], $_SESSION['cart_owner_id'], $_SESSION['cart_draft_revision'], $_SESSION['favorites_owner_id']);
    $_SESSION['cart'] = $draft['cart'];
    $_SESSION['favorites'] = $draft['favorites'];
}

function account_admin_reset($userId, $adminPassword, $reason, $requestId = null, $resetGuard = '') {
    if (strlen($reason) < 20 || strlen($reason) > 500) return ['ok' => false, 'error' => 'Record the identity verification outcome in 20 to 500 characters.'];
    if (!db_begin()) return ['ok' => false, 'error' => 'Reset is unavailable.'];
    $admin = account_admin_lock($adminPassword);
    $requests = $admin && $requestId !== null ? db_query('SELECT * FROM account_recovery_requests WHERE id = ? FOR UPDATE', 'i', [$requestId]) : [];
    $request = $requests[0] ?? null;
    if (!$admin || ($requestId !== null && (!$request || $request['status'] !== 'submitted' || (int)$request['target_user_id'] !== $userId))) {
        db_rollback();
        return ['ok' => false, 'error' => 'Confirm your administrator password and select an open request.'];
    }
    $rows = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]);
    $target = $rows[0] ?? null;
    if ($requestId === null && $target && !hash_equals(account_reset_guard($target), $resetGuard)) {
        db_rollback();
        return ['ok' => false, 'error' => 'These account credentials have already changed. Open account details again before issuing a new reset.'];
    }
    if (!$target || $target['status'] === 'suspended' || $userId === (int)$admin['id']) {
        db_rollback();
        return ['ok' => false, 'error' => 'This account cannot be reset here. Suspensions require a separate review; use another administrator or owner recovery for your own account.'];
    }
    $temporary = account_issue_temporary($target, $admin['id'], $reason, $requestId);
    $ok = $temporary !== false;
    if ($ok && $requestId !== null) $ok = db_query("UPDATE account_recovery_requests SET status = 'completed', reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), review_note = ? WHERE id = ?",
        'isi', [$admin['id'], $reason, $requestId]);
    if (!$ok || !db_commit()) {
        db_rollback();
        return ['ok' => false, 'error' => 'The reset could not be completed.'];
    }
    return account_credential_result($userId, $target['username'], $temporary, '', 'handoff', null, $requestId);
}

function account_change_password($userId, $current, $password) {
    if ($error = account_password_error($password)) return $error;
    if (!db_begin()) return 'Password changes are temporarily unavailable.';
    $rows = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]);
    $user = $rows[0] ?? null;
    if (!$user || $user['status'] === 'suspended' || account_temporary_expired($user)
        || !password_verify($current, $user['password_hash']) || password_verify($password, $user['password_hash'])) {
        db_rollback();
        return 'Check your current password and choose a different new password. Expired temporary credentials must be reset by an administrator.';
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ok = user_set_password($userId, $hash)
        && db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [$userId])
        && account_event('password_changed', $userId);
    if (!$ok || !db_commit()) {
        db_rollback();
        return 'The password could not be changed. Please try again.';
    }
    $_SESSION['user']['password_fingerprint'] = hash('sha256', $hash);
    return null;
}

function account_first_login_guard() {
    if (empty($_SESSION['user']['must_change_password'])) return;
    $route = trim(get_str('url'), '/');
    if (in_array($route, ['auth/change_password', 'auth/logout'], true)) return;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(403);
        header('Cache-Control: no-store');
        exit('Choose a new password at /econsave/auth/change_password before using this account.');
    }
    redirect('/auth/change_password');
}

function account_notify_admin($subject, $path) {
    if (ADMIN_NOTIFICATION_EMAIL !== '' && recovery_mail_available()) {
        recovery_send_mail(ADMIN_NOTIFICATION_EMAIL, $subject, 'Log in as an administrator to review: ' . PASSWORD_RESET_ORIGIN . $path);
    }
}

function account_admin_mutate($userId, $kind, $value, $reason = null, $password = null, $expectedStatus = null, $vendorOnly = false) {
    if (!db_begin()) return 'Account changes are unavailable.';
    $admin = account_admin_lock($password);
    $rows = $admin ? db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]) : false;
    $target = $rows[0] ?? null;
    if (!$admin || !$target || $userId === (int)$admin['id'] || ($vendorOnly && $target['role'] !== 'vendor')
        || ($expectedStatus !== null && $target['status'] !== $expectedStatus)) {
        db_rollback();
        return 'That account change is not allowed. Refresh and confirm your administrator credentials.';
    }
    if ($kind === 'role' && (!in_array($value, ['staff', 'admin'], true) || !in_array($target['role'], ['staff', 'admin'], true))) {
        db_rollback();
        return 'Customer and vendor accounts retain their roles. Create a separate internal account.';
    }
    if ($target['role'] === 'admin' && $target['status'] === 'active'
        && (($kind === 'role' && $value !== 'admin') || ($kind === 'status' && $value !== 'active'))) {
        $active = db_query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin' AND status = 'active'");
        if (!$active || (int)$active[0]['total'] <= 1) {
            db_rollback();
            return 'The last active administrator cannot be removed.';
        }
    }
    $ok = $kind === 'role' ? user_set_role($userId, $value) : user_set_status($userId, $value, $reason);
    if ($ok) $ok = db_query('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL', 'i', [$userId]);
    if ($ok) $ok = account_event($kind === 'role' ? 'role_changed' : 'status_changed', $userId, $reason ?: $value);
    if (!$ok || !db_commit()) {
        db_rollback();
        return 'The account change could not be saved.';
    }
    return null;
}
