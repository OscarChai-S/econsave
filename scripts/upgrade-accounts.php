<?php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/config/config.php';
require APP_PATH . '/core/database.php';

function upgrade_fail($message) {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

if (!db()) upgrade_fail('Start the configured MySQL service before upgrading. No changes were made.');
$columns = db_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'");
if (!$columns) upgrade_fail('The existing users table is unavailable. Do not import the setup snapshot over existing data.');
$names = array_column($columns, 'COLUMN_NAME');
if (in_array('username', $names, true)) {
    $tables = db_query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('vendor_applications','account_recovery_requests','account_security_events')");
    $indexes = db_query("SELECT COUNT(*) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'users_username' AND NON_UNIQUE = 0");
    $purposes = db_query("SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'password_reset_tokens' AND COLUMN_NAME = 'purpose'");
    if (count($tables ?: []) === 3 && !array_diff(['contact_email', 'must_change_password', 'temporary_password_expires_at'], $names)
        && $indexes && (int)$indexes[0]['total'] === 1 && $purposes && (int)$purposes[0]['total'] === 1) {
        echo 'Account migration 010 is already present; no changes made.', PHP_EOL;
        exit;
    }
    upgrade_fail('A partial account migration exists. Inspect its columns/indexes and complete only missing statements; do not rerun the full migration.');
}
if (!in_array('profile_photo', $names, true)) upgrade_fail('Apply migration 007 before upgrading accounts.');
foreach (['cart_items', 'favorite_items'] as $table) {
    $found = db_query('SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', 's', [$table]);
    if (!$found || (int)$found[0]['total'] !== 1) upgrade_fail('Apply missing migrations through 009 before upgrading accounts.');
}
if (!in_array('--apply', $argv, true)) {
    echo 'Preflight passed. Run with --apply to back up the database and profile photos, then apply migration 010.', PHP_EOL;
    exit;
}
$backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'econsave-before-010-' . bin2hex(random_bytes(8));
if (!mkdir($backup, 0700)) upgrade_fail('Cannot create the private backup directory. No migration was applied.');
$dump = getenv('ECONSAVE_MYSQLDUMP') ?: 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
$environment = getenv();
$environment['MYSQL_PWD'] = DB_PASS;
$process = proc_open([$dump, '--host=' . DB_HOST, '--user=' . DB_USER, '--single-transaction', '--routines', '--triggers',
    '--result-file=' . $backup . DIRECTORY_SEPARATOR . 'database.sql', DB_NAME],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment, ['bypass_shell' => true]);
if (!is_resource($process)) upgrade_fail('Could not start the backup tool. No migration was applied.');
fclose($pipes[0]);
stream_get_contents($pipes[1]);
stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
if (proc_close($process) !== 0 || !filesize($backup . DIRECTORY_SEPARATOR . 'database.sql')) upgrade_fail('Database backup failed. No migration was applied.');
$photos = dirname(__DIR__) . '/storage/profile-photos';
if (is_dir($photos)) {
    if (!mkdir($backup . DIRECTORY_SEPARATOR . 'profile-photos', 0700)) upgrade_fail('Photo backup directory could not be created. No migration was applied.');
    foreach (new DirectoryIterator($photos) as $photo) {
        if ($photo->isFile() && !copy($photo->getPathname(), $backup . DIRECTORY_SEPARATOR . 'profile-photos' . DIRECTORY_SEPARATOR . $photo->getFilename())) {
            upgrade_fail('Photo backup failed. No migration was applied.');
        }
    }
}
$before = db_query('SELECT COUNT(*) AS total FROM users')[0]['total'];
$sql = file_get_contents(dirname(__DIR__) . '/database/migrations/010_revise_account_identity_and_provisioning.sql');
$sql = preg_replace('/^USE econsave_db;/m', '', $sql);
$connection = db();
if (!mysqli_multi_query($connection, $sql)) upgrade_fail('Migration failed. Backup: ' . $backup . '. Inspect the schema before retrying.');
do {
    if ($result = mysqli_store_result($connection)) mysqli_free_result($result);
    if (!mysqli_more_results($connection)) break;
    if (!mysqli_next_result($connection)) upgrade_fail('Migration stopped partway through. Backup: ' . $backup . '. Inspect remaining statements before retrying.');
} while (true);
$after = db_query('SELECT COUNT(*) AS total, COUNT(DISTINCT username) AS unique_names FROM users')[0];
if ((int)$before !== (int)$after['total'] || (int)$after['total'] !== (int)$after['unique_names']) upgrade_fail('Post-migration account counts need review. Backup: ' . $backup);
echo 'Migration 010 applied. Existing account count preserved: ', $after['total'], PHP_EOL;
echo 'Private backup directory: ', $backup, PHP_EOL;
echo 'Existing usernames use user_<ID>. Existing passwords and user IDs are unchanged.', PHP_EOL;
