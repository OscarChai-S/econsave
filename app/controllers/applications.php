<?php

require_once APP_PATH . '/models/vendor_application.php';

function application_apply() {
    header('Cache-Control: no-store');
    $existing = application_for_visitor();
    if ($existing === false) db_fail();
    if ($existing && in_array($existing['status'], ['submitted', 'approved'], true)) redirect('/vendor/application');
    $userId = ($_SESSION['user']['role'] ?? '') === 'customer' ? (int)$_SESSION['user']['id'] : null;
    $me = $userId !== null ? user_find($userId) : null;
    if ($me === false) db_fail();
    $old = $existing ?: ['store_name' => '', 'business_reg_no' => '', 'contact_name' => $me['full_name'] ?? '',
        'contact_phone' => $me['phone'] ?? '', 'contact_email' => '', 'delivery_method' => 'handoff'];
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        foreach (['store_name', 'business_reg_no', 'contact_name', 'contact_phone', 'contact_email', 'delivery_method'] as $key) $old[$key] = post_str($key);
        $old['business_reg_no'] = preg_replace('/[\s-]/', '', $old['business_reg_no']);
        $old['contact_phone'] = preg_replace('/[\s-]/', '', $old['contact_phone']);
        $old['contact_email'] = strtolower($old['contact_email']);
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}\s&.\'-]{1,59}$/u', $old['store_name'])) $errors['store_name'] = 'Enter a store name (2 to 60 characters).';
        if (!preg_match('/^\d{12}$/D', $old['business_reg_no'])) $errors['business_reg_no'] = 'Enter your 12-digit SSM registration number.';
        if (!preg_match('/^\p{L}[\p{L}\s.\'-]{1,59}$/u', $old['contact_name'])) $errors['contact_name'] = 'Enter a full name (2 to 60 letters).';
        if (!preg_match('/^(\+?60|0)1\d{8,9}$/D', $old['contact_phone'])) $errors['contact_phone'] = 'Enter a valid Malaysian mobile number.';
        if ($old['contact_email'] !== '' && ($error = email_validation_error($old['contact_email']))) $errors['contact_email'] = $error;
        if (!in_array($old['delivery_method'], ['handoff', 'email'], true)) $errors['delivery_method'] = 'Choose a handoff method.';
        if ($old['delivery_method'] === 'email' && $old['contact_email'] === '') $errors['contact_email'] = 'Enter a contact email for the requested delivery.';
        if (!$errors) {
            if ($error = application_save($userId, $old)) $errors['form'] = $error;
            else {
                notice('Application submitted. An administrator will review your store.');
                redirect('/vendor/application');
            }
        }
    }
    render('vendor/apply', ['title' => 'Become a vendor', 'old' => $old, 'errors' => $errors]);
}

function application_status() {
    header('Cache-Control: no-store');
    $application = application_for_visitor();
    if ($application === false) db_fail();
    if (!$application) redirect('/vendor/apply');
    render('vendor/application', ['title' => 'Vendor application', 'application' => $application]);
}

function application_withdraw() {
    post_only();
    if (!db_begin()) db_fail();
    $application = application_for_visitor(true);
    $ok = $application && $application['status'] === 'submitted'
        && db_query("UPDATE vendor_applications SET status = 'withdrawn' WHERE id = ?", 'i', [$application['id']])
        && account_event('application_withdrawn', $application['applicant_user_id'], null, $application['id']);
    if (!$ok || !db_commit()) {
        db_rollback();
        notice('Only a submitted application can be withdrawn.', 'error');
    } else notice('Application withdrawn. You can revise and resubmit it.');
    redirect('/vendor/application');
}
