<?php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/config/config.php';
require APP_PATH . '/core/database.php';

function customer_upgrade_fail($message) {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

if (!db()) customer_upgrade_fail('Start MySQL before upgrading. No changes made.');
$columns = db_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'");
$names = array_column($columns ?: [], 'COLUMN_NAME');
if (!in_array('username', $names, true)) customer_upgrade_fail('Apply account migration 010 first.');
$tables = ['email_verification_tokens', 'login_attempts', 'product_images', 'customer_reviews'];
$present = db_query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('email_verification_tokens','login_attempts','product_images','customer_reviews')");
$hasColumn = in_array('email_verified_at', $names, true);
if ($hasColumn && count($present ?: []) === count($tables)) {
    echo 'Customer migration 011 is already present; no changes made.', PHP_EOL;
    exit;
}
if ($hasColumn || $present) customer_upgrade_fail('Partial migration 011 detected. Inspect missing statements; do not rerun the whole SQL file.');
if (!in_array('--apply', $argv, true)) {
    echo 'Preflight passed. Run with --apply to create a private database backup and apply additive migration 011.', PHP_EOL;
    exit;
}
$backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'econsave-before-011-' . bin2hex(random_bytes(8));
if (!mkdir($backup, 0700)) customer_upgrade_fail('Backup directory unavailable. No changes made.');
$dump = getenv('ECONSAVE_MYSQLDUMP') ?: 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
$environment = getenv();
$environment['MYSQL_PWD'] = DB_PASS;
$process = proc_open([$dump, '--host=' . DB_HOST, '--user=' . DB_USER, '--single-transaction', '--routines', '--triggers',
    '--result-file=' . $backup . DIRECTORY_SEPARATOR . 'database.sql', DB_NAME],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment, ['bypass_shell' => true]);
if (!is_resource($process)) customer_upgrade_fail('Cannot run the backup tool. No changes made.');
fclose($pipes[0]);
stream_get_contents($pipes[1]);
stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
if (proc_close($process) !== 0 || !filesize($backup . DIRECTORY_SEPARATOR . 'database.sql')) customer_upgrade_fail('Backup failed. No changes made.');
$before = db_query('SELECT id, username, role, password_hash FROM users ORDER BY id');
$counts = db_query('SELECT (SELECT COUNT(*) FROM orders) AS orders, (SELECT COUNT(*) FROM order_items) AS items, (SELECT COUNT(*) FROM cart_items) AS carts, (SELECT COUNT(*) FROM favorite_items) AS favorites');
$sql = preg_replace('/^USE econsave_db;/m', '', file_get_contents(dirname(__DIR__) . '/database/migrations/011_add_customer_features.sql'));
$connection = db();
if (!mysqli_multi_query($connection, $sql)) customer_upgrade_fail('Migration failed; inspect before retrying. Private backup: ' . $backup);
do {
    if ($result = mysqli_store_result($connection)) mysqli_free_result($result);
    if (!mysqli_more_results($connection)) break;
    if (!mysqli_next_result($connection)) customer_upgrade_fail('Migration partially applied; inspect before retrying. Private backup: ' . $backup);
} while (true);
$after = db_query('SELECT id, username, role, password_hash FROM users ORDER BY id');
$afterCounts = db_query('SELECT (SELECT COUNT(*) FROM orders) AS orders, (SELECT COUNT(*) FROM order_items) AS items, (SELECT COUNT(*) FROM cart_items) AS carts, (SELECT COUNT(*) FROM favorite_items) AS favorites');
if ($before !== $after || $counts !== $afterCounts) customer_upgrade_fail('Account or shopping-data preservation check needs review. Private backup: ' . $backup);
echo 'Migration 011 applied. Existing account identities, passwords and shopping relationships preserved.', PHP_EOL;
echo 'Existing classroom customers are explicitly preverified; new registrations require verification.', PHP_EOL;
echo 'Private database backup: ', $backup, PHP_EOL;
