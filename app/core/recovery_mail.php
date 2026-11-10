<?php

require_once APP_PATH . '/core/mail.php';

function recovery_mail_problem() {
    return mail_problem();
}

function recovery_mail_available() {
    return recovery_mail_problem() === null;
}

function recovery_send_mail($email, $subject, $body) {
    return app_send_mail($email, $subject, $body);
}
