<?php

function recovery_mail_problem() {
    if (!PASSWORD_RESET_MAIL_ENABLED) return 'Set ECONSAVE_RESET_MAIL_ENABLED=1 after configuring PHP mail.';
    if (!filter_var(PASSWORD_RESET_FROM, FILTER_VALIDATE_EMAIL)) return 'Set ECONSAVE_MAIL_FROM to a valid sender email address.';
    $origin = parse_url(PASSWORD_RESET_ORIGIN);
    $local = in_array($origin['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);
    if (!$origin || empty($origin['host'])
        || !(($origin['scheme'] ?? '') === 'https' || ($local && ($origin['scheme'] ?? '') === 'http'))
        || isset($origin['user']) || isset($origin['pass']) || isset($origin['query']) || isset($origin['fragment'])
        || preg_match('/[\x00-\x20\\\\]/', PASSWORD_RESET_ORIGIN)) {
        return 'Set ECONSAVE_PUBLIC_URL to the canonical HTTPS application URL (HTTP is allowed only on loopback).';
    }
    if (!function_exists('mail')) return 'The PHP mail function is unavailable. Configure and enable it in the web PHP runtime.';
    return null;
}

function recovery_mail_available() {
    return recovery_mail_problem() === null;
}

function recovery_send_mail($email, $subject, $body) {
    if (!recovery_mail_available() || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    try {
        $accepted = @mail($email, $subject, $body, [
            'From' => PASSWORD_RESET_FROM,
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    } catch (Throwable $error) {
        $accepted = false;
    }
    if (!$accepted) error_log('Econsave password recovery: PHP mail did not accept a message. Check the configured mail transport.');
    return $accepted;
}
