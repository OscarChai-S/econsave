<?php

function application_for_customer($userId) {
    $rows = db_query('SELECT * FROM vendor_applications WHERE applicant_user_id = ?', 'i', [$userId]);
    return $rows === false ? false : ($rows[0] ?? null);
}

function application_save($userId, $data) {
    if (!db_begin()) return 'Applications are temporarily unavailable.';
    $customers = db_query('SELECT * FROM users WHERE id = ? FOR UPDATE', 'i', [$userId]);
    $customer = $customers[0] ?? null;
    $existing = application_for_customer($userId);
    if (!$customer || $customer['role'] !== 'customer' || $customer['status'] !== 'active' || $existing === false
        || ($existing && !in_array($existing['status'], ['rejected', 'withdrawn'], true))) {
        db_rollback();
        return 'Your application is already submitted or approved. Open its status to continue.';
    }
    $vendors = db_query("SELECT id FROM users WHERE role = 'vendor' AND business_reg_no = ?", 's', [$data['business_reg_no']]);
    if ($vendors === false || $vendors) {
        db_rollback();
        return $vendors === false ? 'Applications are temporarily unavailable.' : 'This business is already associated with a vendor account. Contact support.';
    }
    $parameters = [$data['store_name'], $data['business_reg_no'], $data['contact_name'], $data['contact_phone'],
        $data['contact_email'] ?: null, $data['delivery_method'], $userId];
    if ($existing) {
        $ok = db_query("UPDATE vendor_applications SET store_name = ?, business_reg_no = ?, contact_name = ?, contact_phone = ?, contact_email = ?, delivery_method = ?,
            status = 'submitted', reviewed_by = NULL, reviewed_at = NULL, review_note = NULL WHERE applicant_user_id = ?",
            'ssssssi', $parameters);
        $applicationId = $existing['id'];
    } else {
        $ok = db_query('INSERT INTO vendor_applications (store_name, business_reg_no, contact_name, contact_phone, contact_email, delivery_method, applicant_user_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ssssssi', $parameters);
        $applicationId = $ok ? db_insert_id() : null;
    }
    $duplicate = !$ok && db_last_errno() === 1062;
    if ($ok) $ok = account_event($existing ? 'application_resubmitted' : 'application_submitted', $userId, null, $applicationId);
    if (!$ok || !db_commit()) {
        db_rollback();
        return $duplicate ? 'An application for this business already exists. Contact support.' : 'The application could not be saved. Please retry.';
    }
    account_notify_admin('Econsave vendor application awaiting review', '/admin/vendor_application/' . $applicationId);
    return null;
}
