<?php

function application_for_customer($userId, $lock = false) {
    $rows = db_query('SELECT * FROM vendor_applications WHERE applicant_user_id = ?' . ($lock ? ' FOR UPDATE' : ''), 'i', [$userId]);
    return $rows === false ? false : ($rows[0] ?? null);
}

function application_for_visitor($lock = false) {
    if (($_SESSION['user']['role'] ?? '') === 'customer') {
        return application_for_customer((int)$_SESSION['user']['id'], $lock);
    }
    $applicationId = $_SESSION['vendor_application_id'] ?? null;
    if (!is_int($applicationId) || $applicationId < 1) return null;
    $rows = db_query('SELECT * FROM vendor_applications WHERE id = ? AND applicant_user_id IS NULL' . ($lock ? ' FOR UPDATE' : ''), 'i', [$applicationId]);
    return $rows === false ? false : ($rows[0] ?? null);
}

function application_submission_error() {
    $requester = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local-operator');
    $ok = db_query('INSERT INTO vendor_application_limits (requester_hash, submissions, window_started_at) VALUES (?, 1, UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE submissions = IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 1 HOUR, 1, submissions + 1),
        window_started_at = IF(window_started_at <= UTC_TIMESTAMP() - INTERVAL 1 HOUR, UTC_TIMESTAMP(), window_started_at)', 's', [$requester]);
    if (!$ok) return 'Applications are temporarily unavailable.';
    $limits = db_query('SELECT submissions FROM vendor_application_limits WHERE requester_hash = ?', 's', [$requester]);
    if (!$limits) return 'Applications are temporarily unavailable.';
    return (int)$limits[0]['submissions'] > 5 ? 'Too many applications have been submitted from this connection. Please try again in an hour or contact support.' : null;
}

function application_save($userId, $data) {
    if (!db_begin()) return 'Applications are temporarily unavailable.';
    if ($userId !== null) {
        $customers = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]);
        $customer = $customers[0] ?? null;
        if (!$customer || $customer['role'] !== 'customer' || $customer['status'] !== 'active') {
            db_rollback();
            return 'Your application could not be submitted. Please contact support.';
        }
    }
    $existing = application_for_visitor(true);
    if ($existing === false || ($existing && !in_array($existing['status'], ['rejected', 'withdrawn'], true))) {
        db_rollback();
        return 'Your application is already submitted or approved. Open its status to continue.';
    }
    $vendors = db_query("SELECT id FROM users WHERE role = 'vendor' AND business_reg_no = ?", 's', [$data['business_reg_no']]);
    if ($vendors === false || $vendors) {
        db_rollback();
        return $vendors === false ? 'Applications are temporarily unavailable.' : 'This business is already associated with a vendor account. Contact support.';
    }
    if ($userId === null && ($error = application_submission_error())) {
        db_rollback();
        return $error;
    }
    $parameters = [$data['store_name'], $data['business_reg_no'], $data['contact_name'], $data['contact_phone'],
        $data['contact_email'] ?: null, $data['delivery_method']];
    if ($existing) {
        $ok = db_query("UPDATE vendor_applications SET store_name = ?, business_reg_no = ?, contact_name = ?, contact_phone = ?, contact_email = ?, delivery_method = ?,
            status = 'submitted', reviewed_by = NULL, reviewed_at = NULL, review_note = NULL WHERE id = ?",
            'ssssssi', array_merge($parameters, [$existing['id']]));
        $applicationId = $existing['id'];
    } else {
        $ok = db_query('INSERT INTO vendor_applications (store_name, business_reg_no, contact_name, contact_phone, contact_email, delivery_method, applicant_user_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ssssssi', array_merge($parameters, [$userId]));
        $applicationId = $ok ? db_insert_id() : null;
    }
    $duplicate = !$ok && db_last_errno() === 1062;
    if ($ok) $ok = account_event($existing ? 'application_resubmitted' : 'application_submitted', $userId, null, $applicationId);
    if (!$ok || !db_commit()) {
        db_rollback();
        return $duplicate ? 'An application for this business already exists. Contact support.' : 'The application could not be saved. Please retry.';
    }
    if ($userId === null) $_SESSION['vendor_application_id'] = (int)$applicationId;
    account_notify_admin('Econsave vendor application awaiting review', '/admin/vendor_application/' . $applicationId);
    return null;
}
