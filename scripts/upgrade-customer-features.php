<?php

require __DIR__ . '/upgrade-helpers.php';

if (!db()) upgrade_fail('Start MySQL before upgrading. No changes made.');
$columns = db_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'");
$names = array_column($columns ?: [], 'COLUMN_NAME');
if (!in_array('username', $names, true)) upgrade_fail('Apply account migration 010 first.');
$tables = ['email_verification_tokens', 'login_attempts', 'product_images', 'customer_reviews'];
$present = db_query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('email_verification_tokens','login_attempts','product_images','customer_reviews')");
$hasColumn = in_array('email_verified_at', $names, true);
if ($present === false) upgrade_fail('Cannot check the existing customer tables. No changes made.');
if ($hasColumn && count($present) === count($tables)) {
    echo 'Customer migration 011 is already present; no changes made.', PHP_EOL;
    exit;
}
if ($hasColumn || $present) upgrade_fail('Partial migration 011 detected. Inspect missing statements; do not rerun the whole SQL file.');
if (!in_array('--apply', $argv, true)) {
    echo 'Preflight passed. Run with --apply to create a private database backup and apply additive migration 011.', PHP_EOL;
    exit;
}
$backup = upgrade_backup('011');
$usersSql = 'SELECT id, username, role, password_hash FROM users ORDER BY id';
$countsSql = 'SELECT (SELECT COUNT(*) FROM orders) AS orders, (SELECT COUNT(*) FROM order_items) AS items, (SELECT COUNT(*) FROM cart_items) AS carts, (SELECT COUNT(*) FROM favorite_items) AS favorites';
$before = db_query($usersSql);
$counts = db_first($countsSql);
if ($before === false || !$counts) upgrade_fail('Could not read existing data. No migration was applied.');
upgrade_apply('011_add_customer_features.sql', $backup);
$after = db_query($usersSql);
$afterCounts = db_first($countsSql);
if ($before !== $after || $counts !== $afterCounts) upgrade_fail('Account or shopping-data preservation check needs review. Private backup: ' . $backup);
echo 'Migration 011 applied. Existing account identities, passwords and shopping relationships preserved.', PHP_EOL;
echo 'Existing classroom customers are explicitly preverified; new registrations require verification.', PHP_EOL;
echo 'Private database backup: ', $backup, PHP_EOL;
