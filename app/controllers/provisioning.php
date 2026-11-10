<?php

function provisioning_credentials($result) {
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    render('admin/credentials', ['title' => 'Account credentials', 'credentials' => $result]);
}

function provisioning_applications() {
    require_role(['admin']);
    $status = get_str('status');
    if (!in_array($status, ['submitted', 'approved', 'rejected', 'withdrawn'], true)) $status = 'submitted';
    $applications = db_query('SELECT a.*, u.username AS applicant_username FROM vendor_applications a LEFT JOIN users u ON u.id = a.applicant_user_id WHERE a.status = ? ORDER BY a.id DESC LIMIT 200', 's', [$status]);
    if ($applications === false) db_fail();
    render('admin/vendor_applications', ['title' => 'Vendor applications', 'applications' => $applications, 'status' => $status]);
}

function provisioning_application($id = '', $errors = []) {
    require_role(['admin']);
    $rows = ctype_digit((string)$id) ? db_query('SELECT a.*, u.username AS applicant_username FROM vendor_applications a LEFT JOIN users u ON u.id = a.applicant_user_id WHERE a.id = ?', 'i', [(int)$id]) : [];
    if ($rows === false) db_fail();
    if (!$rows) { home_not_found(); return; }
    $events = db_query('SELECT event_type, reason, created_at FROM account_security_events WHERE application_id = ? ORDER BY id DESC', 'i', [(int)$id]);
    if ($events === false) db_fail();
    render('admin/vendor_application', ['title' => 'Review vendor application', 'application' => $rows[0], 'events' => $events, 'errors' => $errors]);
}

function provisioning_review() {
    require_role(['admin']);
    post_only();
    $id = (int)post_str('id');
    $action = post_str('action');
    $password = is_string($_POST['admin_password'] ?? null) ? $_POST['admin_password'] : '';
    if ($action === 'approve') {
        $data = ['username' => strtolower(post_str('username')), 'delivery_method' => post_str('delivery_method'),
            'contact_verified' => post_str('contact_verified') === '1', 'review_note' => post_str('review_note')];
        if (strlen($data['review_note']) > 500) $result = ['ok' => false, 'error' => 'Keep the review note within 500 characters.'];
        else $result = account_provision($data, 'vendor', $password, $id);
        if ($result['ok']) { provisioning_credentials($result); return; }
    } elseif ($action === 'reject') {
        $reason = post_str('review_note');
        $ok = strlen($reason) >= 5 && strlen($reason) <= 500 && db_begin();
        $admin = $ok ? account_admin_lock($password) : null;
        $rows = $admin ? db_query('SELECT status FROM vendor_applications WHERE id = ? FOR UPDATE', 'i', [$id]) : false;
        $ok = $rows && $rows[0]['status'] === 'submitted'
            && db_query("UPDATE vendor_applications SET status = 'rejected', reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), review_note = ? WHERE id = ?", 'isi', [$admin['id'], $reason, $id])
            && account_event('application_rejected', null, $reason, $id);
        if ($ok && db_commit()) { notice('Application rejected.'); redirect('/admin/vendor_application/' . $id); }
        db_rollback();
        $result = ['error' => 'Confirm your administrator password, give a reason (5–500 characters), and review a submitted application.'];
    } else $result = ['error' => 'Choose approve or reject.'];
    provisioning_application((string)$id, ['form' => $result['error']]);
}

function provisioning_requests() {
    require_role(['admin']);
    $status = get_str('status');
    if (!in_array($status, ['submitted', 'completed', 'rejected'], true)) $status = 'submitted';
    $requests = db_query('SELECT * FROM account_recovery_requests WHERE status = ? ORDER BY id DESC LIMIT 200', 's', [$status]);
    if ($requests === false) db_fail();
    render('admin/recovery_requests', ['title' => 'Account access requests', 'requests' => $requests, 'status' => $status]);
}

function provisioning_request($id = '', $errors = []) {
    require_role(['admin']);
    $rows = ctype_digit((string)$id) ? db_query('SELECT * FROM account_recovery_requests WHERE id = ?', 'i', [(int)$id]) : [];
    if ($rows === false) db_fail();
    if (!$rows) { home_not_found(); return; }
    render('admin/recovery_request', ['title' => 'Review account access request', 'request' => $rows[0], 'errors' => $errors]);
}

function provisioning_request_review() {
    require_role(['admin']);
    post_only();
    $id = (int)post_str('id');
    $reason = post_str('review_note');
    $password = is_string($_POST['admin_password'] ?? null) ? $_POST['admin_password'] : '';
    if (post_str('action') === 'reset' && post_str('identity_verified') === '1') {
        $requests = db_query('SELECT target_user_id FROM account_recovery_requests WHERE id = ?', 'i', [$id]);
        $result = account_admin_reset((int)($requests[0]['target_user_id'] ?? 0), $password, $reason, $id);
        if ($result['ok']) { provisioning_credentials($result); return; }
    } elseif (post_str('action') === 'reject' && strlen($reason) >= 5 && strlen($reason) <= 500 && db_begin()) {
        $admin = account_admin_lock($password);
        $ok = $admin && db_query("UPDATE account_recovery_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), review_note = ? WHERE id = ? AND status = 'submitted'",
            'isi', [$admin['id'], $reason, $id]) && db_affected() === 1
            && account_event('access_request_rejected', null, $reason, null, $id);
        if ($ok && db_commit()) { notice('Account access request rejected.'); redirect('/admin/recovery_request/' . $id); }
        db_rollback();
        $result = ['error' => 'The request could not be rejected. Confirm your administrator password.'];
    } else $result = ['error' => 'Verify identity through an established contact before resetting, or give a rejection reason.'];
    provisioning_request((string)$id, ['form' => $result['error']]);
}

function provisioning_reset() {
    require_role(['admin']);
    post_only();
    $password = is_string($_POST['admin_password'] ?? null) ? $_POST['admin_password'] : '';
    $result = post_str('identity_verified') === '1'
        ? account_admin_reset((int)post_str('id'), $password, post_str('review_note'), null, post_str('reset_guard'))
        : ['ok' => false, 'error' => 'Verify identity through an established contact before resetting.'];
    if ($result['ok']) { provisioning_credentials($result); return; }
    notice($result['error'], 'error');
    redirect('/admin/user/' . (int)post_str('id'));
}
