<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/config/config.php';
require_once APP_PATH . '/core/recovery_mail.php';

$problem = recovery_mail_problem();
if ($problem !== null) {
    fwrite(STDERR, $problem . PHP_EOL);
    exit(1);
}

echo 'Reset-mail configuration is valid. Canonical URL: ' . PASSWORD_RESET_ORIGIN . PHP_EOL;
if ($argc === 1) {
    echo 'Transport has not been tested. Supply a controlled recipient address to send a configuration probe.' . PHP_EOL;
    exit;
}

if ($argc !== 2 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, 'Usage: php scripts/check-reset-mail.php [controlled-recipient@example.test]' . PHP_EOL);
    exit(1);
}

$accepted = recovery_send_mail($argv[1], 'Econsave reset-mail configuration probe',
    "This is a mail configuration test, not a password reset.\nApplication URL: " . PASSWORD_RESET_ORIGIN
    . "\n\nCheck the receiving mailbox or local SMTP capture. No reset token was created.");
if (!$accepted) {
    fwrite(STDERR, 'The configured mail transport rejected the probe. Check the sender configuration and transport logs.' . PHP_EOL);
    exit(1);
}
echo (MAIL_MODE === 'local'
    ? 'Local capture saved the probe. Inspect the protected development outbox; no external email was sent.'
    : (MAIL_MODE === 'gmail' ? 'Gmail SMTP accepted the probe. Confirm receipt in the controlled mailbox; acceptance alone does not prove delivery.'
        : 'PHP mail accepted the probe. Confirm receipt in the controlled mailbox or local capture; acceptance alone does not prove delivery.')) . PHP_EOL;
