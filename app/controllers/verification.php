<?php

function verification_index() {
    $registration = empty($_SESSION['user']);
    $staged = $registration && !empty($_SESSION['registration_id']);
    if ($registration && !$staged && empty($_SESSION['registration_user_id'])) require_login();
    if (!$registration) require_role(['customer']);
    $userId = (int)($registration ? ($_SESSION['registration_user_id'] ?? 0) : $_SESSION['user']['id']);
    $me = $staged ? registration_find($_SESSION['registration_id']) : user_find($userId);
    if ($me === false) db_fail();
    if (!$me || ($registration && !$staged && ($me['role'] !== 'customer' || $me['status'] !== 'pending'))) {
        unset($_SESSION['registration_user_id'], $_SESSION['registration_id']);
        $_SESSION['flash'] = 'This signup has expired or is already completed. Start signup again or log in.';
        redirect('/auth/login');
    }
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        if ($staged) {
            $error = registration_request($_SESSION['registration_id'],
                post_str('action') === 'email' ? strtolower(post_str('email')) : null,
                is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '');
        } elseif (post_str('action') === 'email') {
            $error = verification_change_email($userId, strtolower(post_str('email')), is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '');
            if (!$error && $registration && !verification_issue($userId)) $error = 'Could not send the verification email. Wait 60 seconds between requests and check email delivery settings.';
        } elseif ($registration) {
            if (!verification_issue($userId)) $error = 'Could not send the verification email. Wait 60 seconds between requests and check email delivery settings.';
        }
        if (!$error) {
            notice($registration
                ? 'Verification request processed. Check your email to finish creating your account. Allow 60 seconds between requests; at most five per hour.'
                : (post_str('action') === 'email' ? 'Email updated. No further email verification is required.' : 'Your account is already created. No further email verification is required.'));
            redirect('/account/verification');
        }
    }
    header('Cache-Control: no-store');
    if ($staged) $me = registration_find($_SESSION['registration_id']) ?: $me;
    render('account/verification', ['title' => $registration ? 'Finish creating your account' : 'Customer email', 'me' => $me, 'registration' => $registration, 'staged' => $staged, 'error' => $error, 'mailProblem' => $registration ? mail_problem() : null]);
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
        if ($result) unset($_SESSION['registration_user_id'], $_SESSION['registration_id']);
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
