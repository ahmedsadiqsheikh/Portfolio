<?php
require_once __DIR__ . '/../includes/helpers.php';

// Idempotent: nav.php (included on every page) + the page itself both load this
// file. Guard so we only open ONE mysqli connection per request.
if (isset($connect) && $connect) {
    return;
}

// ── Database credentials ────────────────────────────────────────
// Defaults match a fresh XAMPP install. On a hosting server set the
// DB_HOST / DB_USER / DB_PASS / DB_NAME environment variables (or edit the
// defaults below) to match your cPanel / Plesk database.
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: '');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'javeria_store');

// On PHP 8.1+ mysqli_connect() THROWS mysqli_sql_exception when the server is
// unreachable (instead of returning false), and the @-suppressor does not stop
// exceptions. Catch it so the friendly 503 page below actually runs instead of
// the request bubbling up to the generic 500 error handler.
try {
    $connect = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
} catch (mysqli_sql_exception $e) {
    $connect = false;
}

if (!$connect) {
    log_error('Database connection failed', ['error' => mysqli_connect_error() ?: 'connection refused']);
    render_error_page(
        'We\'ll be right back',
        'We are unable to connect to our store database right now. Please try again in a few minutes.',
        503
    );
}
?>