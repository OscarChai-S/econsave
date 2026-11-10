<?php

function verification_index() {
    require_role(['customer']);
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        if (post_str('action') === 'email') {
            $error = verification_change_email((int)$_SESSION['user']['id'], strtolower(post_str('email')), is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '');
            if (!$error) verification_issue((int)$_SESSION['user']['id']);
        } else {
            verification_issue((int)$_SESSION['user']['id']);
        }
        if (!$error) {
            notice('Verification request processed. Eligible requests use the configured email service. Allow 60 seconds between requests; at most five per hour.');
            redirect('/account/verification');
        }
    }
    $me = user_find((int)$_SESSION['user']['id']);
    if ($me === false) db_fail();
    header('Cache-Control: no-store');
    render('account/verification', ['title' => 'Verify customer email', 'me' => $me, 'error' => $error, 'mailProblem' => mail_problem()]);
}

function verification_verify() {
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');
    if (get_str('token') !== '') {
        $_SESSION['email_verification_token'] = get_str('token');
        redirect('/account/verify');
    }
    $result = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $result = verification_consume($_SESSION['email_verification_token'] ?? '');
        unset($_SESSION['email_verification_token']);
    }
    render('account/verify', ['title' => 'Confirm email verification', 'result' => $result]);
}

function verification_outbox() {
    require_role(['admin']);
    if (MAIL_MODE !== 'local' || APP_ENVIRONMENT !== 'development' || !mail_local_request()) { home_not_found(); return; }
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    $messages = [];
    $files = glob(MAIL_OUTBOX . '/*.json') ?: [];
    usort($files, function ($first, $second) { return filemtime($second) <=> filemtime($first); });
    foreach (array_slice($files, 0, 50) as $file) {
        $message = json_decode(file_get_contents($file), true);
        if (is_array($message)) $messages[] = $message;
    }
    render('admin/outbox', ['title' => 'Local test email capture', 'messages' => $messages]);
}
