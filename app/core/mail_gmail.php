<?php

function gmail_send_mail($email, $subject, $body, $endpoint = 'smtp://smtp.gmail.com:587', $caFile = null) {
    if (mail_problem() !== null || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email . $subject)) return false;
    $message = 'Date: ' . gmdate('D, d M Y H:i:s') . " +0000\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr(GMAIL_USERNAME, '@'), 1) . ">\r\n"
        . 'From: Econsave <' . GMAIL_USERNAME . ">\r\n"
        . 'To: <' . $email . ">\r\n"
        . 'Subject: ' . mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n") . "\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($body), 76, "\r\n");
    $stream = fopen('php://temp', 'w+');
    if (!$stream) return false;
    $connection = curl_init();
    if (!$connection) { fclose($stream); return false; }
    try {
        if (fwrite($stream, $message) !== strlen($message) || !rewind($stream)) return false;
        $options = [
            CURLOPT_URL => $endpoint,
            CURLOPT_PROTOCOLS => CURLPROTO_SMTP | CURLPROTO_SMTPS,
            CURLOPT_USE_SSL => CURLUSESSL_ALL,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
            CURLOPT_USERNAME => GMAIL_USERNAME,
            CURLOPT_PASSWORD => GMAIL_APP_PASSWORD,
            CURLOPT_MAIL_FROM => GMAIL_USERNAME,
            CURLOPT_MAIL_RCPT => [$email],
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $stream,
            CURLOPT_INFILESIZE => strlen($message),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROXY => '',
        ];
        if ($caFile !== null) $options[CURLOPT_CAINFO] = $caFile;
        if (!curl_setopt_array($connection, $options)) return false;
        $accepted = curl_exec($connection) !== false;
        $status = (int)curl_getinfo($connection, CURLINFO_RESPONSE_CODE);
        if (!$accepted || $status < 200 || $status >= 300) {
            error_log('Econsave mail: Gmail transport did not accept a message (curl ' . curl_errno($connection) . ', SMTP ' . $status . ').');
            return false;
        }
        return true;
    } catch (Throwable $error) {
        error_log('Econsave mail: Gmail transport did not accept a message.');
        return false;
    } finally {
        curl_close($connection);
        fclose($stream);
    }
}
