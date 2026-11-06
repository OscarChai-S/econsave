<?php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/config/config.php';
require APP_PATH . '/core/database.php';
require APP_PATH . '/models/user.php';
require APP_PATH . '/core/account_security.php';

if (OWNER_ADMIN_ID < 1) {
    fwrite(STDERR, 'Configure ECONSAVE_OWNER_ADMIN_ID explicitly for the owner account first.' . PHP_EOL);
    exit(1);
}
$owner = user_find(OWNER_ADMIN_ID);
if (!$owner || $owner['role'] !== 'admin' || $owner['status'] !== 'active') {
    fwrite(STDERR, 'The configured owner must be an existing active administrator. This command does not reactivate suspended accounts.' . PHP_EOL);
    exit(1);
}
echo 'Local owner recovery for username ', $owner['username'], '. Type that username to confirm: ';
$confirmation = trim(fgets(STDIN) ?: '');
if (!hash_equals($owner['username'], $confirmation)) {
    fwrite(STDERR, 'Confirmation did not match. No changes made.' . PHP_EOL);
    exit(1);
}
if (!db_begin()) exit(1);
$rows = db_query("SELECT * FROM users WHERE id = ? AND role = 'admin' AND status = 'active' FOR UPDATE", 'i', [OWNER_ADMIN_ID]);
$temporary = $rows ? account_issue_temporary($rows[0], null, 'Owner-controlled local CLI recovery') : false;
if ($temporary === false || !db_commit()) {
    db_rollback();
    fwrite(STDERR, 'Recovery failed. No credential change was committed.' . PHP_EOL);
    exit(1);
}
echo 'Username: ', $owner['username'], PHP_EOL, 'Temporary password: ', $temporary, PHP_EOL;
echo 'Shown once. Expires in 24 hours; change it on first login. Do not capture or publish this output.', PHP_EOL;
