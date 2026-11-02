<?php
// Paths and settings.
define('APP_PATH', dirname(__DIR__));          // .../econsave/app

// Dynamic BASE_URL: Automatically uses 'localhost' or your Radmin VPN IP depending on who connects
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . $host . '/econsave');

define('DB_HOST', 'localhost');
define('DB_NAME', 'econsave_db');
define('DB_USER', 'root');
define('DB_PASS', '');                         // XAMPP default is empty