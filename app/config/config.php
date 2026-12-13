<?php
// Paths and settings.
define('APP_PATH', dirname(__DIR__));          // .../econsave/app

// Dynamic BASE_URL: Automatically uses 'localhost' or your Radmin VPN IP depending on who connects
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . $host . '/econsave');

define('DB_HOST', getenv('ECONSAVE_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('ECONSAVE_DB_NAME') ?: 'econsave_db');
define('DB_USER', getenv('ECONSAVE_DB_USER') ?: 'root');
define('DB_PASS', getenv('ECONSAVE_DB_PASS') !== false ? getenv('ECONSAVE_DB_PASS') : '');

$localConfigFile = dirname(APP_PATH) . '/storage/local-config.php';
$localConfig = is_file($localConfigFile) ? require $localConfigFile : [];
if (!is_array($localConfig)) $localConfig = [];
$gmailConfigFile = getenv('ECONSAVE_GMAIL_CONFIG') ?: dirname(APP_PATH) . '/storage/gmail-config.json';
$gmailConfig = is_file($gmailConfigFile) ? json_decode((string)@file_get_contents($gmailConfigFile), true) : [];
if (!is_array($gmailConfig)) $gmailConfig = [];
define('GMAIL_USERNAME', trim(getenv('ECONSAVE_GMAIL_USERNAME') ?: ($gmailConfig['username'] ?? '')));
define('GMAIL_APP_PASSWORD', preg_replace('/\s+/', '', getenv('ECONSAVE_GMAIL_APP_PASSWORD') ?: ($gmailConfig['app_password'] ?? '')));
define('APP_ENVIRONMENT', getenv('ECONSAVE_ENV') ?: ($localConfig['environment'] ?? 'production'));
define('MAIL_MODE', getenv('ECONSAVE_MAIL_MODE') ?: ($gmailConfig['mail_mode'] ?? ($localConfig['mail_mode'] ?? (getenv('ECONSAVE_RESET_MAIL_ENABLED') === '1' ? 'php' : 'disabled'))));
define('MAIL_OUTBOX', getenv('ECONSAVE_MAIL_OUTBOX') ?: dirname(APP_PATH) . '/storage/mail-outbox');
define('REGISTRATION_STORAGE', getenv('ECONSAVE_REGISTRATION_STORAGE') ?: dirname(APP_PATH) . '/storage/pending-registrations');
define('ORDER_PDF_LIBRARY', getenv('ECONSAVE_TCPDF_PATH') ?: ($localConfig['tcpdf_path'] ?? dirname(dirname(php_ini_loaded_file() ?: PHP_BINARY)) . '/phpMyAdmin/vendor/tecnickcom/tcpdf/tcpdf.php'));

define('PASSWORD_RESET_MAIL_ENABLED', getenv('ECONSAVE_RESET_MAIL_ENABLED') === '1');
define('LOCAL_APP_URL', 'http://localhost/econsave');
define('HOSTED_APP_URL', 'https://2013assignment.tailded2c7.ts.net/econsave');
define('PASSWORD_RESET_ORIGIN', rtrim(getenv('ECONSAVE_PUBLIC_URL') ?: LOCAL_APP_URL, '/'));
define('PASSWORD_RESET_FROM', getenv('ECONSAVE_MAIL_FROM') ?: (MAIL_MODE === 'gmail' ? GMAIL_USERNAME : ($localConfig['mail_from'] ?? '')));
define('ADMIN_NOTIFICATION_EMAIL', getenv('ECONSAVE_ADMIN_NOTIFICATION_EMAIL') ?: '');
define('OWNER_ADMIN_ID', (int)(getenv('ECONSAVE_OWNER_ADMIN_ID') ?: 0));
define('OWNER_RECOVERY_EMAIL', getenv('ECONSAVE_OWNER_RECOVERY_EMAIL') ?: '');
