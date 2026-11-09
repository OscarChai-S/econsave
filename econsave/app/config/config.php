<?php
// Paths and settings.
define('APP_PATH', dirname(__DIR__));          // .../econsave/app

// Dynamic BASE_URL: Automatically uses 'localhost' or your Radmin VPN IP depending on who connects
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . $host . '/web-based/econsave');

define('DB_HOST', getenv('ECONSAVE_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('ECONSAVE_DB_NAME') ?: 'econsave_db');
define('DB_USER', getenv('ECONSAVE_DB_USER') ?: 'root');
define('DB_PASS', getenv('ECONSAVE_DB_PASS') !== false ? getenv('ECONSAVE_DB_PASS') : '');

define('PASSWORD_RESET_MAIL_ENABLED', getenv('ECONSAVE_RESET_MAIL_ENABLED') === '1');
define('PASSWORD_RESET_ORIGIN', rtrim(getenv('ECONSAVE_PUBLIC_URL') ?: 'http://localhost/econsave', '/'));
define('PASSWORD_RESET_FROM', getenv('ECONSAVE_MAIL_FROM') ?: '');
define('ADMIN_NOTIFICATION_EMAIL', getenv('ECONSAVE_ADMIN_NOTIFICATION_EMAIL') ?: '');
define('OWNER_ADMIN_ID', (int)(getenv('ECONSAVE_OWNER_ADMIN_ID') ?: 0));
define('OWNER_RECOVERY_EMAIL', getenv('ECONSAVE_OWNER_RECOVERY_EMAIL') ?: '');
