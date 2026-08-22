
<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}
?>

<?php

if(isset($_POST['backup'])){

    verify_csrf(); // CSRF-protect the mysqldump trigger (destructive + slow)

    // Shared, env-overridable credentials (same as config/connect.php)
    if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
    if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: '');
    if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'javeria_store');

    $filename = "backup_" . date("Y-m-d_H-i-s") . ".sql";

    // Locate the mysqldump binary — pure PHP, no shell tricks. Works on Windows
    // cmd and Linux sh alike, and even when shell_exec/passthru are disabled on
    // shared hosting (in which case the flash fallback below explains why).
    $mysqldump = '';
    $bin_name = (PHP_OS_FAMILY === 'Windows') ? 'mysqldump.exe' : 'mysqldump';
    $candidates = [];
    foreach (explode(PATH_SEPARATOR, (string)getenv('PATH')) as $dir) {
        if ($dir !== '') {
            $candidates[] = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $bin_name;
        }
    }
    $candidates[] = 'C:\\xampp\\mysql\\bin\\mysqldump';
    $candidates[] = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
    $candidates[] = '/usr/bin/mysqldump';
    $candidates[] = '/usr/local/bin/mysqldump';
    foreach ($candidates as $c) {
        if (is_file($c)) { $mysqldump = $c; break; }
    }

    if ($mysqldump === '' || !function_exists('passthru') || !is_callable('passthru')) {
        set_flash('error', 'Database backup requires the mysqldump binary, which is not available on this server. Use phpMyAdmin (Export) or your hosting control panel instead.');
        header('Location: backup.php');
        exit;
    }

    $pass_arg = DB_PASS !== '' ? '--password=' . escapeshellarg(DB_PASS) : '';
    $command = escapeshellarg($mysqldump) . ' --host=' . escapeshellarg(DB_HOST)
        . ' --user=' . escapeshellarg(DB_USER) . ' ' . $pass_arg
        . ' --default-character-set=utf8mb4 ' . escapeshellarg(DB_NAME);

    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="'.$filename.'"');

    passthru($command);
    exit;
}
?>