<?php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/config/config.php';
require APP_PATH . '/core/database.php';

function upgrade_fail($message) {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function upgrade_backup($number) {
    $backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'econsave-before-' . $number . '-' . bin2hex(random_bytes(8));
    if (!mkdir($backup, 0700)) upgrade_fail('Cannot create the private backup directory. No migration was applied.');
    $file = $backup . DIRECTORY_SEPARATOR . 'database.sql';
    $dump = getenv('ECONSAVE_MYSQLDUMP') ?: 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
    [$host, $port] = db_endpoint();
    $command = [$dump, '--host=' . $host, '--user=' . DB_USER, '--single-transaction', '--routines', '--triggers',
        '--result-file=' . $file];
    if ($port !== null) $command[] = '--port=' . $port;
    $command[] = DB_NAME;
    $environment = getenv();
    $environment['MYSQL_PWD'] = DB_PASS;
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes, null, $environment, ['bypass_shell' => true]);
    if (!is_resource($process)) upgrade_fail('Could not start the backup tool. No migration was applied.');
    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0 || !is_file($file) || !filesize($file)) {
        upgrade_fail('Database backup failed. No migration was applied.');
    }
    return $backup;
}

function upgrade_apply($filename, $backup) {
    $sql = file_get_contents(dirname(__DIR__) . '/database/migrations/' . $filename);
    if (!$sql) upgrade_fail('Cannot read the migration. No changes made. Backup: ' . $backup);
    // Keep the configured database selected, including for disposable upgrade tests.
    $sql = preg_replace('/^USE econsave_db;/m', '', $sql);
    try {
        // Only these trusted migration files need a multi-statement connection.
        db_connect(DB_NAME, true)->exec($sql);
    } catch (PDOException $error) {
        upgrade_fail('Migration may be partially applied. Inspect the schema before retrying. Backup: ' . $backup);
    }
}
