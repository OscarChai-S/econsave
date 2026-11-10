<?php

function mail_local_request() {
    return PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function mail_problem() {
    if (!in_array(MAIL_MODE, ['local', 'php'], true)) return 'Email delivery is disabled. Configure an explicit local capture or PHP mail transport.';
    if (!filter_var(PASSWORD_RESET_FROM, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', PASSWORD_RESET_FROM)) return 'Configure a valid system sender address.';
    $origin = parse_url(PASSWORD_RESET_ORIGIN);
    $local = in_array($origin['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);
    if (!$origin || empty($origin['host']) || !(($origin['scheme'] ?? '') === 'https' || ($local && ($origin['scheme'] ?? '') === 'http'))
        || isset($origin['user']) || isset($origin['pass']) || isset($origin['query']) || isset($origin['fragment'])
        || preg_match('/[\x00-\x20\\\\]/', PASSWORD_RESET_ORIGIN)) return 'Configure a canonical HTTPS application URL; HTTP is permitted only on loopback.';
    if (MAIL_MODE === 'local') {
        if (APP_ENVIRONMENT !== 'development' || !$local || !mail_local_request()) return 'Local capture requires development mode and a loopback request and application URL.';
        return null;
    }
    if (!function_exists('mail')) return 'PHP mail is unavailable in this runtime.';
    return null;
}

function app_send_mail($email, $subject, $body) {
    if (mail_problem() !== null || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email . $subject)) return false;
    if (MAIL_MODE === 'local') {
        if (!is_dir(MAIL_OUTBOX) && !@mkdir(MAIL_OUTBOX, 0700, true)) return false;
        $message = json_encode(['to' => $email, 'subject' => $subject, 'body' => $body, 'captured_at' => gmdate('c')], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $path = MAIL_OUTBOX . '/' . bin2hex(random_bytes(16)) . '.json';
        $saved = @file_put_contents($path, $message, LOCK_EX) !== false;
        if ($saved) @chmod($path, 0600);
        return $saved;
    }
    try {
        $accepted = @mail($email, $subject, $body, ['From' => PASSWORD_RESET_FROM, 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8']);
    } catch (Throwable $error) {
        $accepted = false;
    }
    if (!$accepted) error_log('Econsave mail: transport did not accept a message. Check the configured transport.');
    return $accepted;
}
