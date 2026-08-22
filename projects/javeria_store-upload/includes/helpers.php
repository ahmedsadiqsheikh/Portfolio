<?php
/**
 * Security Helper Functions
 * Provides consistent escaping, CSRF protection, and session security.
 */

require_once __DIR__ . '/cache.php';

// ─── XSS Protection ───────────────────────────────────────────
function h($value) {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ─── SQL Injection Protection ─────────────────────────────────

/**
 * Escape a value for use inside a SQL LIKE pattern.
 * Escapes % _ and backslash (LIKE wildcards) FIRST, then runs the value
 * through sql_escape() for safe embedding in a quoted string literal.
 *
 *   $like = sql_like('100%'); // => 100\%  (matches literal '%')
 *
 * @param string $value Raw (un-escaped) search term
 * @return string Escaped term safe for: LIKE '%...%'
 */
function sql_like($value) {
    return sql_escape(addcslashes((string)$value, '%_\\'));
}

/**
 * Prepare a LIKE term for a parameterized (prepared) query.
 * Escapes % _ and backslash so user input can't act as SQL wildcards, then
 * wraps in %...% for substring matching. Pass the result as a bound parameter:
 *
 *   $rows = prepared_query("SELECT * FROM p WHERE name LIKE ?", [sql_like_param('100%')]);
 */
function sql_like_param($value) {
    return '%' . addcslashes((string)$value, '%_\\') . '%';
}

function sql_escape($value) {
    global $connect;
    if (!isset($connect) || !$connect) {
        trigger_error('sql_escape() called without active database connection', E_USER_WARNING);
        return '';
    }
    if (is_array($value)) {
        return array_map('sql_escape', $value);
    }
    return mysqli_real_escape_string($connect, (string)$value);
}

/**
 * Safely escape all $_POST fields at once.
 */
function extract_safe_post($fields) {
    $safe = [];
    foreach ($fields as $field) {
        $safe[$field] = isset($_POST[$field]) ? sql_escape($_POST[$field]) : '';
    }
    return $safe;
}

/**
 * Safely escape a $_GET parameter.
 */
function safe_get($key, $default = '') {
    return isset($_GET[$key]) ? sql_escape($_GET[$key]) : $default;
}

/**
 * Safely escape a $_POST parameter.
 */
function safe_post($key, $default = '') {
    return isset($_POST[$key]) ? sql_escape($_POST[$key]) : $default;
}

/**
 * Safely escape a session value for use in SQL.
 */
function safe_session($key, $default = '') {
    return isset($_SESSION[$key]) ? sql_escape($_SESSION[$key]) : $default;
}

// ─── Prepared Statements ────────────────────────────────────

/**
 * Run a parameterized query using mysqli prepared statements.
 *
 * The single source of truth for all database access that involves data
 * (user input or internal values). Values are bound as typed parameters, so
 * nothing is ever concatenated into the SQL string.
 *
 * @param string $sql     SQL with ? placeholders
 * @param array  $params  Bound parameter values, in placeholder order
 * @param string $types   Optional explicit mysqli type string ('i','d','s','b').
 *                        When omitted, types are auto-detected from PHP values.
 * @return mysqli_result|mysqli_stmt|false
 *         - mysqli_result for statements with a result set (SELECT/SHOW),
 *           usable with mysqli_fetch_assoc()/mysqli_num_rows()/fetch_all() etc.
 *         - mysqli_stmt otherwise (truthy on success).
 *         - false on any prepare/bind/execute failure (also logged).
 */
function prepared_query($sql, $params = [], $types = '') {
    global $connect;
    if (!isset($connect) || !$connect) {
        log_error('prepared_query() called without active database connection', ['sql' => $sql]);
        return false;
    }

    $stmt = mysqli_prepare($connect, $sql);
    if (!$stmt) {
        log_error('Prepared statement prepare failed', ['sql' => $sql, 'error' => mysqli_error($connect)]);
        return false;
    }

    $params = array_values($params);

    if (!empty($params) && PHP_VERSION_ID >= 80100) {
        // PHP 8.1+: pass the values straight to execute() — mysqli auto-infers
        // types from the PHP values, with no by-reference concerns.
        $exec_ok = mysqli_stmt_execute($stmt, $params);
    } else {
        if (!empty($params)) {
            // PHP < 8.1: bind via call_user_func_array (passes values by
            // reference for internal functions, unlike argument unpacking).
            if ($types === '') {
                foreach ($params as $p) {
                    if (is_int($p))       $types .= 'i';
                    elseif (is_float($p)) $types .= 'd';
                    elseif ($p === null)  $types .= 's';
                    else                  $types .= 's';
                }
            }
            call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt, $types], $params));
            if (mysqli_stmt_errno($stmt)) {
                log_error('Prepared statement bind failed', ['sql' => $sql, 'error' => mysqli_stmt_error($stmt)]);
                mysqli_stmt_close($stmt);
                return false;
            }
        }
        $exec_ok = mysqli_stmt_execute($stmt);
    }

    if (!$exec_ok) {
        log_error('Prepared statement execution failed', ['sql' => $sql, 'error' => mysqli_stmt_error($stmt)]);
        mysqli_stmt_close($stmt);
        return false;
    }

    // Statements that produce a result set return a fetchable mysqli_result,
    // so existing fetch_assoc()/num_rows()/fetch_all() callers work unchanged.
    $meta = mysqli_stmt_result_metadata($stmt);
    if ($meta) {
        mysqli_free_result($meta);
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
        return $result;
    }
    return $stmt;
}

// ─── Password Migration (for existing plaintext admin passwords) ──

/**
 * Verify admin password with fallback for plaintext -> hashed migration.
 * On success, re-hashes plaintext passwords to bcrypt.
 */
function verify_admin_password($password, $stored_hash, $admin_id) {
    global $connect;

    // Try password_verify first (for already-hashed passwords)
    if (password_verify($password, $stored_hash)) {
        return true;
    }

    // Check if stored password is still plaintext (legacy)
    if ($stored_hash === $password) {
        // Migrate: re-hash the plaintext password
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        prepared_query("UPDATE admins SET admin_password=? WHERE admin_id=?", [$new_hash, (int)$admin_id]);
        return true;
    }

    return false;
}

// ─── CSRF Protection ──────────────────────────────────────────

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        echo json_encode(['error' => 'CSRF validation failed. Please refresh and try again.']);
        exit;
    }
    // NOTE: token is intentionally NOT rotated here, so pages with multiple
    // forms or AJAX calls (e.g. apply-coupon then place order) keep working.
    return true;
}

/**
 * Verify a CSRF token passed via GET query string (for destructive GET actions
 * such as delete/approve links). Always pair with token=csrf_token() in links.
 */
function verify_csrf_get() {
    $token = $_GET['token'] ?? '';
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Invoice Signing Secret ──────────────────────────────────

/**
 * Secret key used to sign per-order invoice download links
 * (invoice.php?token=…). Resolution order:
 *
 *   1. INVOICE_SIGNING_KEY environment variable (recommended on production),
 *   2. config/invoice.key — a per-install random secret, auto-generated on
 *      first use and shielded from web access by config/.htaccess.
 *
 * The key MUST stay secret: anyone holding it can forge a token for any
 * order_id + email and download any customer's invoice (name, phone,
 * address, order totals — PII disclosure). Never hardcode it in source.
 */
function invoice_signing_key() {
    static $key = null;
    if ($key !== null) {
        return $key;
    }

    $key = trim((string)getenv('INVOICE_SIGNING_KEY'));
    if ($key !== '') {
        return $key;
    }

    $key = '';
    $key_file = __DIR__ . '/../config/invoice.key';
    if (is_file($key_file)) {
        $key = trim((string)@file_get_contents($key_file));
    }

    if (strlen($key) < 32) {
        // No usable secret yet — mint a strong one and persist it so email
        // links keep working across requests/processes on this install.
        $key = bin2hex(random_bytes(32));
        $dir = __DIR__ . '/../config';
        if (is_dir($dir) && is_writable($dir)) {
            @file_put_contents($key_file, $key, LOCK_EX);
        } else {
            // No env var and no writable key file: the key cannot be persisted,
            // so tokens minted now die with this process. Log it so the
            // misconfiguration is visible instead of silently breaking emailed
            // invoice links later.
            log_error('INVOICE_SIGNING_KEY not set and config/invoice.key is not writable — invoice tokens will not persist');
        }
    }
    return $key;
}

// ─── Session Security ─────────────────────────────────────────

function secure_session_start() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cookie_params = session_get_cookie_params();
    // Secure flag only on HTTPS (production SSL), so session cookies are never
    // sent over plain HTTP.
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $cookie_params['path'],
        'domain'   => $cookie_params['domain'],
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);

    session_start();

    // Check session expiry (1 hour)
    $timeout = 3600;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        $_SESSION = [];
        session_destroy();
        session_start();
    }
    $_SESSION['last_activity'] = time();
}

function regenerate_session() {
    session_regenerate_id(true);
}

/**
 * Complete session teardown: wipe all server-side data, expire the session
 * cookie so the browser stops sending a stale session id, then destroy.
 * Use from logout endpoints — without the cookie expiry a captured session
 * id could be replayed against a fresh session.
 */
function session_destroy_full() {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}

// ─── Login Rate Limiting (Brute-Force Protection) ────────────
//
// KNOWN LIMITATION — the counters below are stored in the FILE CACHE
// (cache/*.cache, see cache.php), so limiter state is PER-INSTANCE: each web
// server / container has its own counter.
//
// This is exactly right for the target deployment (a single shared-hosting box
// or VPS) and is accepted there. It does NOT hold if the app is ever scaled
// out to multiple app servers behind a load balancer — an attacker rotating
// across instances would hit N independent counters instead of one global
// limit, so the lockout could be evaded.
//
// If you move to a load-balanced setup, move the limiter state to a SHARED
// store before relying on it:
//   - DB table (e.g. rate_limits(key, attempts, window_start)) with an atomic
//     upsert + pruning of expired windows, or
//   - Redis   (INCR + EXPIRE per key — atomic by design).
// Keep the key derivation below (IP + user-agent) unchanged.
//
// The same file-cache-backed pattern is used by the admin access-request
// throttle (admin/login.php: reg_rate_*) and the password-reset throttle
// (user/forgot-password.php: pwd_reset_rate_*) — migrate all three together.

/**
 * Storage key for failed-login tracking.
 *
 * Keyed by client IP + user agent: on a shared/NAT IP (or localhost where
 * everyone is 127.0.0.1) the UA prevents one browser locking out another,
 * while a single attacker hammering from one machine still gets blocked.
 */
function login_rate_key() {
    $ip = get_client_ip();
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 64);
    return 'login_attempts_' . md5($ip . '|' . $ua);
}

/**
 * True when this client has exceeded the allowed number of failed login
 * attempts within the lockout window.
 *
 * @param int $max_attempts   Failures allowed per window (default 5)
 * @param int $window_seconds Lockout window in seconds (default 15 min)
 */
function login_attempts_exceeded($max_attempts = 5, $window_seconds = 900) {
    $data = cache_get(login_rate_key(), null);
    if (!is_array($data)) {
        return false;
    }
    $cutoff = time() - $window_seconds;
    $count = 0;
    foreach ($data as $ts) {
        if ((int)$ts >= $cutoff) {
            $count++;
        }
    }
    return $count >= $max_attempts;
}

/**
 * Record a failed login attempt for this client.
 * Old entries outside the window are pruned so the cache file stays small.
 */
function record_failed_login($window_seconds = 900) {
    $key  = login_rate_key();
    $data = cache_get($key, null);
    if (!is_array($data)) {
        $data = [];
    }
    $data[] = time();
    $cutoff = time() - $window_seconds;
    $fresh = [];
    foreach ($data as $ts) {
        if ((int)$ts >= $cutoff) {
            $fresh[] = (int)$ts;
        }
    }
    cache_set($key, $fresh, $window_seconds);
}

/**
 * Clear failed-attempt tracking (call after a successful login).
 */
function clear_login_attempts() {
    cache_delete(login_rate_key());
}

// ─── File Upload Validation ───────────────────────────────────

function validate_upload($file_field, $upload_dir = 'assets/') {
    if (!isset($_FILES[$file_field]) || $_FILES[$file_field]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $file = $_FILES[$file_field];

    // SVG is deliberately excluded: SVG files can embed <script> blocks, which
    // would execute from our own origin if ever served inline (stored XSS).
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $allowed_exts  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    // Verify MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed_types)) {
        return false;
    }

    // Verify extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts)) {
        return false;
    }

    // File size limit (5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }

    // Resolve the upload directory against the PROJECT ROOT (not the PHP CWD),
    // so uploads always land in the same folder no matter which page triggers
    // the upload (admin/edit-product.php, admin/add-product.php, root pages).
    $rel_dir = trim(str_replace('\\', '/', $upload_dir), '/');
    if ($rel_dir === '') {
        return false;
    }
    $root    = str_replace('\\', '/', dirname(__DIR__)); // helpers.php lives in includes/
    $abs_dir = $root . '/' . $rel_dir;

    // Generate unique filename
    $unique_name = bin2hex(random_bytes(16)) . '.' . $ext;
    $abs_dest    = $abs_dir . '/' . $unique_name;

    // Ensure directory exists (relative to project root)
    if (!is_dir($abs_dir)) {
        mkdir($abs_dir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $abs_dest)) {
        // Return the root-relative path (e.g. "assets/xxx.png") so the DB value
        // works with product-image.php?path=... from any page depth.
        return $rel_dir . '/' . $unique_name;
    }

    return false;
}

// ─── Lazy Loading Shortcut ─────────────────────────────────────

/**
 * Returns ' loading="lazy" ' string for use in <img> tags.
 * Helps reduce HTML bloat and keep code DRY.
 */
function lazy_attr() {
    return ' loading="lazy"';
}

// ─── Pagination System ─────────────────────────────────────────

/**
 * Paginate a SQL query.
 *
 * @param  resource $connect  mysqli connection
 * @param  string   $base_sql Full SELECT query WITHOUT LIMIT/OFFSET
 * @param  int      $per_page Items per page
 * @param  int      $page     Current page (1-indexed)
 * @return array    ['rows' => [...], 'total' => int, 'pages' => int, 'page' => int]
 */
function paginate($connect, $base_sql, $per_page = 12, $page = 1, $params = []) {
    $page = max(1, (int)$page);
    $offset = ($page - 1) * $per_page;

    // Count total rows (wrap in subquery to handle complex originals)
    $count_sql = "SELECT COUNT(*) AS total FROM ($base_sql) AS __paginated_count";
    $count_result = !empty($params) ? prepared_query($count_sql, $params) : mysqli_query($connect, $count_sql);
    $total = 0;
    if ($count_result && mysqli_num_rows($count_result) > 0) {
        $total = (int)mysqli_fetch_assoc($count_result)['total'];
    }

    $pages = max(1, (int)ceil($total / $per_page));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per_page;

    // $per_page and $offset are always integers, so they can stay in the SQL.
    $paginated_sql = "$base_sql LIMIT $per_page OFFSET $offset";
    $result = !empty($params) ? prepared_query($paginated_sql, $params) : mysqli_query($connect, $paginated_sql);

    $rows = [];
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }

    return [
        'rows'  => $rows,
        'total' => $total,
        'pages' => $pages,
        'page'  => $page,
        'per_page' => $per_page,
    ];
}

/**
 * Render Bootstrap-style pagination HTML links.
 * Appends '?page=N' to the current URL (preserving existing GET params).
 *
 * @param  array   $pagination Output from paginate()
 * @param  string  $param_name Query string parameter name (default 'page')
 * @return string  HTML string of pagination links
 */
function pagination_links($pagination, $param_name = 'page') {
    if ($pagination['pages'] <= 1) {
        return '';
    }

    // Build base URL preserving existing query params
    $query_params = $_GET;
    $current_page = $pagination['page'];
    $total_pages  = $pagination['pages'];

    $html = '<nav class="pagination-nav" aria-label="Page navigation">';
    $html .= '<ul class="pagination-list">';

    // Previous (rel="prev" for SEO pagination signals)
    $prev_disabled = $current_page <= 1 ? ' disabled' : '';
    $query_params[$param_name] = $current_page - 1;
    $prev_url = '?' . http_build_query($query_params);
    $html .= '<li class="pagination-item' . $prev_disabled . '">';
    $html .= '<a class="pagination-link" href="' . $prev_url . '" aria-label="Previous page" ' . ($prev_disabled ? 'tabindex="-1" aria-disabled="true"' : 'rel="prev"') . '>‹ Prev</a>';
    $html .= '</li>';

    // Page numbers (show max 7)
    $start = max(1, $current_page - 3);
    $end   = min($total_pages, $current_page + 3);
    if ($start > 1) {
        $query_params[$param_name] = 1;
        $html .= '<li class="pagination-item"><a class="pagination-link" href="?' . http_build_query($query_params) . '" aria-label="Page 1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="pagination-item pagination-ellipsis"><span>…</span></li>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $query_params[$param_name] = $i;
        $active = $i === $current_page ? ' active' : '';
        $aria_current = $i === $current_page ? ' aria-current="page"' : '';
        $html .= '<li class="pagination-item' . $active . '">';
        $html .= '<a class="pagination-link" href="?' . http_build_query($query_params) . '" aria-label="Page ' . $i . '"' . $aria_current . '>' . $i . '</a>';
        $html .= '</li>';
    }
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<li class="pagination-item pagination-ellipsis"><span>…</span></li>';
        }
        $query_params[$param_name] = $total_pages;
        $html .= '<li class="pagination-item"><a class="pagination-link" href="?' . http_build_query($query_params) . '" aria-label="Page ' . $total_pages . '">' . $total_pages . '</a></li>';
    }

    // Next (rel="next" for SEO pagination signals)
    $next_disabled = $current_page >= $total_pages ? ' disabled' : '';
    $query_params[$param_name] = $current_page + 1;
    $next_url = '?' . http_build_query($query_params);
    $html .= '<li class="pagination-item' . $next_disabled . '">';
    $html .= '<a class="pagination-link" href="' . $next_url . '" aria-label="Next page" ' . ($next_disabled ? 'tabindex="-1" aria-disabled="true"' : 'rel="next"') . '>Next ›</a>';
    $html .= '</li>';

    $html .= '</ul></nav>';

    return $html;
}

// ─── Input Validation Helpers ──────────────────────────────────

/**
 * Validate an email address.
 */
function valid_email($email) {
    return is_string($email) && strlen($email) <= 254
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate a phone number (digits, +, -, spaces, parentheses; 7-15 digits).
 */
function valid_phone($phone) {
    if (!is_string($phone) || strlen($phone) > 25) {
        return false;
    }
    $digits = preg_replace('/\D/', '', $phone);
    return preg_match('/^\+?[0-9\-() ]+$/', $phone)
        && strlen($digits) >= 7 && strlen($digits) <= 15;
}

/**
 * Validate a human name (letters, spaces, dots, hyphens, apostrophes).
 */
function valid_name($value, $min = 2, $max = 80) {
    return is_string($value)
        && strlen(trim($value)) >= $min
        && strlen(trim($value)) <= $max
        && preg_match('/^[A-Za-zÀ-ÿ\'\-\. ]+$/', trim($value));
}

/**
 * Validate string length between min and max (inclusive).
 */
function valid_length($value, $min = 1, $max = 255) {
    $len = is_string($value) ? strlen($value) : 0;
    return $len >= $min && $len <= $max;
}

/**
 * Validate an integer is within [min, max]. Accepts numeric strings.
 */
function valid_int_range($value, $min, $max) {
    // Accept actual ints, or strict integer strings (no floats like "5.5")
    if (is_int($value)) {
        return $value >= $min && $value <= $max;
    }
    if (is_string($value) && preg_match('/^-?\d+$/', $value)) {
        $value = (int)$value;
        return $value >= $min && $value <= $max;
    }
    return false;
}

/**
 * Validate a non-negative price / amount (allows decimals).
 */
function valid_amount($value, $min = 0) {
    if (!is_numeric($value)) {
        return false;
    }
    $value = (float)$value;
    return $value >= $min && $value <= 99999999.99;
}

/**
 * Validate a value is one of an allowed whitelist (enum).
 */
function valid_enum($value, array $allowed) {
    return in_array($value, $allowed, true);
}

/**
 * Validate a coupon code (uppercase alphanumeric, dashes/underscores).
 */
function valid_coupon_code($code) {
    return is_string($code)
        && preg_match('/^[A-Z0-9_\-]{3,30}$/', $code)
        && strlen($code) >= 3 && strlen($code) <= 30;
}

/**
 * Validate a username (letters, digits, underscore; 3-30 chars).
 */
function valid_username($value) {
    return is_string($value)
        && strlen($value) >= 3 && strlen($value) <= 30
        && preg_match('/^[A-Za-z0-9_]+$/', $value);
}

/**
 * Validate a URL (for product image links).
 */
function valid_url($url) {
    return is_string($url)
        && strlen($url) <= 2048
        && filter_var($url, FILTER_VALIDATE_URL) !== false
        && preg_match('#^https?://#i', $url);
}

// ─── IP Address Helper ─────────────────────────────────────────

/**
 * Get the client's IP address from various HTTP headers.
 */
function get_client_ip() {
    $ipaddress = '';
    if (getenv('HTTP_CLIENT_IP'))
        $ipaddress = getenv('HTTP_CLIENT_IP');
    else if (getenv('HTTP_X_FORWARDED_FOR'))
        $ipaddress = getenv('HTTP_X_FORWARDED_FOR');
    else if (getenv('HTTP_X_FORWARDED'))
        $ipaddress = getenv('HTTP_X_FORWARDED');
    else if (getenv('HTTP_FORWARDED_FOR'))
        $ipaddress = getenv('HTTP_FORWARDED_FOR');
    else if (getenv('HTTP_FORWARDED'))
        $ipaddress = getenv('HTTP_FORWARDED');
    else if (getenv('REMOTE_ADDR'))
        $ipaddress = getenv('REMOTE_ADDR');
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

// ─── Visitor Identifier ────────────────────────────────────────

/**
 * Stable identifier for a visitor, used to key per-visitor data (wishlist).
 *
 * Raw IPs are unreliable as keys: on XAMPP localhost the site is reachable as
 * both `localhost` (IPv6 ::1) and `127.0.0.1` (IPv4), and IPs change on most
 * networks — either silently splits IP-keyed data ("wishlist empty even though
 * I added items"). This mints a long-lived `javeria_visitor` cookie once and
 * reuses it everywhere; it falls back to the client IP only when a cookie
 * cannot be set (e.g. output has already started).
 */
function visitor_id() {
    static $id = null;
    if ($id !== null) {
        return $id;
    }
    $cookie = $_COOKIE['javeria_visitor'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_-]{16,128}$/', $cookie)) {
        if (!headers_sent()) {
            $cookie = bin2hex(random_bytes(16));
            $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            setcookie('javeria_visitor', $cookie, [
                'expires'  => time() + 60 * 60 * 24 * 365 * 5, // 5 years
                'path'     => '/',
                'secure'   => $is_https,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            $cookie = get_client_ip();
        }
    }
    $id = $cookie;
    return $id;
}

// ─── Product Image Helper ──────────────────────────────────────

/**
 * Root-relative base path for the site (e.g. '' or '/javeria_store').
 * Works from any page depth, so asset URLs never break on subdirectory pages.
 */
function site_base_path() {
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $site     = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/'); // project root
    $base = '';
    if ($doc_root !== '' && strpos($site, $doc_root) === 0) {
        $base = substr($site, strlen($doc_root)); // e.g. /javeria_store or ''
    } else {
        $base = '/javeria_store';
    }
    return $base;
}

/**
 * Run a self-healing DDL statement (ALTER TABLE / CREATE TABLE) when a column
 * or table is missing, under an advisory lock.
 *
 * Used by the ensure_* helpers below so existing databases can lazily gain
 * new columns/tables. On a correctly migrated database this never runs DDL —
 * it just runs one SHOW probe and returns.
 *
 * Why the lock: two cold-cache visitors can hit the same page at the exact
 * same moment on a fresh database; without serialization both would ALTER and
 * the second would fail with "Duplicate column name". GET_LOCK serializes them
 * and the post-lock re-check turns the second request into a no-op.
 *
 * Why the log: if database/schema.sql was NOT imported at deploy time, every
 * affected request pays for a DDL. A "Runtime schema self-heal applied" line
 * in logs/error.log flags that the deploy-time migration was skipped — for
 * production, import database/schema.sql once at deploy time so these helpers
 * never fire.
 *
 * @param resource $connect  mysqli connection
 * @param string $check_sql SHOW COLUMNS / SHOW TABLES probe; must return rows
 *                          when the object already exists
 * @param string $ddl_sql   ALTER TABLE / CREATE TABLE to run when missing
 * @param string $what      Human-readable description for the log line
 */
function schema_heal($connect, $check_sql, $ddl_sql, $what) {
    $exists = function () use ($connect, $check_sql) {
        $res = mysqli_query($connect, $check_sql);
        return $res && mysqli_num_rows($res) > 0;
    };

    if ($exists()) {
        return true;
    }

    // Serialize concurrent first-requests on a cold database (same-page hits).
    // Best-effort: if the named lock can't be acquired (10s timeout / error) we
    // still attempt the DDL — a duplicate-ALTER loser now fails loudly and is
    // logged below instead of failing silently.
    mysqli_query($connect, "SELECT GET_LOCK('javeria_schema_heal', 10)");
    try {
        // Another request may have healed the schema while we waited.
        if ($exists()) {
            return true;
        }
        $ok = mysqli_query($connect, $ddl_sql);
        if ($ok) {
            log_error('Runtime schema self-heal applied: ' . $what
                . ' - database was not migrated at deploy time (import database/schema.sql once)');
        } else {
            log_error('Runtime schema self-heal FAILED: ' . $what, [
                'error' => is_object($connect) ? mysqli_error($connect) : 'no connection',
            ]);
        }
        return $ok;
    } finally {
        mysqli_query($connect, "SELECT RELEASE_LOCK('javeria_schema_heal')");
    }
}

/**
 * Ensure the products table has the BLOB columns used to store image bytes
 * directly in the database. Lazily ALTERs the table when missing, so existing
 * databases self-heal without a manual migration.
 */
function ensure_product_image_columns($connect) {
    return schema_heal(
        $connect,
        "SHOW COLUMNS FROM products LIKE 'product_image_data'",
        "ALTER TABLE products ADD COLUMN product_image_data LONGBLOB NULL AFTER product_image",
        'products.product_image_data'
    ) && schema_heal(
        $connect,
        "SHOW COLUMNS FROM products LIKE 'product_image_mime'",
        "ALTER TABLE products ADD COLUMN product_image_mime VARCHAR(50) NULL AFTER product_image_data",
        'products.product_image_mime'
    );
}

/**
 * Ensure the user_data table has the address columns used by the user profile.
 * Lazily ALTERs the table when missing, so existing databases self-heal without
 * a manual migration (same pattern as ensure_product_image_columns).
 */
function ensure_user_profile_columns($connect) {
    $cols = [
        'user_address' => "ALTER TABLE user_data ADD COLUMN user_address VARCHAR(120) NULL AFTER user_phone",
        'user_city'    => "ALTER TABLE user_data ADD COLUMN user_city VARCHAR(80) NULL AFTER user_address",
        'user_state'   => "ALTER TABLE user_data ADD COLUMN user_state VARCHAR(80) NULL AFTER user_city",
        'user_zip'     => "ALTER TABLE user_data ADD COLUMN user_zip VARCHAR(20) NULL AFTER user_state",
        'user_country' => "ALTER TABLE user_data ADD COLUMN user_country VARCHAR(80) NULL AFTER user_zip",
    ];
    foreach ($cols as $col => $sql) {
        schema_heal(
            $connect,
            "SHOW COLUMNS FROM user_data LIKE '" . $col . "'",
            $sql,
            'user_data.' . $col
        );
    }
    return true;
}

/**
 * Ensure the user_data table has the password-reset columns used by the
 * forgot-password flow. Lazily ALTERs the table when missing (same
 * self-heal pattern as the other ensure_* helpers).
 *
 * reset_token_hash is the SHA-256 hash of the plaintext reset token — the
 * plaintext token is only ever sent to the user's email, never stored.
 * reset_token_expires is a DATETIME after which the token is invalid.
 */
function ensure_user_reset_columns($connect) {
    $cols = [
        'reset_token_hash'    => "ALTER TABLE user_data ADD COLUMN reset_token_hash VARCHAR(64) NULL AFTER user_pass",
        'reset_token_expires' => "ALTER TABLE user_data ADD COLUMN reset_token_expires DATETIME NULL AFTER reset_token_hash",
    ];
    foreach ($cols as $col => $sql) {
        schema_heal(
            $connect,
            "SHOW COLUMNS FROM user_data LIKE '" . $col . "'",
            $sql,
            'user_data.' . $col
        );
    }
    return true;
}

/**
 * Ensure the products table has the stock_quantity column used for inventory
 * tracking. Lazily ALTERs the table when missing, so existing databases
 * self-heal without a manual migration (same pattern as the other ensure_*).
 *
 * NULL stock_quantity = inventory not tracked (always in stock, no badge).
 */
function ensure_product_stock_column($connect) {
    return schema_heal(
        $connect,
        "SHOW COLUMNS FROM products LIKE 'stock_quantity'",
        "ALTER TABLE products ADD COLUMN stock_quantity INT NULL AFTER product_price",
        'products.stock_quantity'
    );
}

/**
 * Render a stock-status badge for a product card.
 *
 * Returns '' (no badge) when stock is NULL/empty (inventory not tracked) or
 * when there is plenty of stock. Shows a red "Out of Stock" badge at 0 and an
 * amber "Only X left" badge at 1-5 units.
 */
function product_stock_badge($stock) {
    if ($stock === null || $stock === '') {
        return '';
    }
    $stock = (int)$stock;
    if ($stock <= 0) {
        return '<span class="stock-badge stock-out" style="display:inline-block;background:#e05555;color:#fff;font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;padding:.3rem .75rem;border-radius:50px;margin:.35rem 0;">Out of Stock</span>';
    }
    if ($stock <= 5) {
        return '<span class="stock-badge stock-low" style="display:inline-block;background:#fde68a;color:#92400e;font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;padding:.3rem .75rem;border-radius:50px;margin:.35rem 0;">Only ' . $stock . ' left</span>';
    }
    return '';
}

/**
 * Ensure the products table has the brand/color/size columns used by the shop
 * filter sidebar. Lazily ALTERs the table when missing (same self-heal pattern
 * as the other ensure_* helpers). NULL/empty = attribute not set.
 */
function ensure_product_attr_columns($connect) {
    $cols = [
        'brand' => "ALTER TABLE products ADD COLUMN brand VARCHAR(80) NULL AFTER sale_price",
        'color' => "ALTER TABLE products ADD COLUMN color VARCHAR(40) NULL AFTER brand",
        'size'  => "ALTER TABLE products ADD COLUMN size VARCHAR(40) NULL AFTER color",
    ];
    foreach ($cols as $col => $sql) {
        schema_heal(
            $connect,
            "SHOW COLUMNS FROM products LIKE '" . $col . "'",
            $sql,
            'products.' . $col
        );
    }
    return true;
}

/**
 * SQL expression for the price a customer actually pays (sale price when on
 * sale, otherwise the regular price). Used by the shop filter WHERE clauses.
 *
 * @param string $alias Optional table alias prefix (e.g. 'p' -> 'p.sale_price').
 */
function product_effective_price_sql($alias = '') {
    $p = $alias !== '' ? $alias . '.' : '';
    return "CASE WHEN {$p}sale_price IS NOT NULL AND {$p}sale_price > 0 AND {$p}sale_price < {$p}product_price THEN {$p}sale_price ELSE {$p}product_price END";
}

/**
 * Ensure the product_images table exists (stores extra gallery images per product).
 * Lazily CREATEs the table when missing, so fresh databases self-heal without a
 * manual migration (same pattern as the other ensure_* helpers).
 *
 * Deleting a product cascades to its gallery rows (FK ON DELETE CASCADE).
 */
function ensure_product_images_table($connect) {
    return schema_heal(
        $connect,
        "SHOW TABLES LIKE 'product_images'",
        "CREATE TABLE IF NOT EXISTS product_images (
            id INT(11) NOT NULL AUTO_INCREMENT,
            product_id INT(11) NOT NULL,
            image_path VARCHAR(255) NOT NULL,
            PRIMARY KEY (id),
            KEY product_id (product_id),
            CONSTRAINT product_images_ibfk_1 FOREIGN KEY (product_id)
                REFERENCES products (product_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'product_images table'
    );
}

/**
 * Process a multi-file gallery upload (`<input type="file" name="gallery_images[]" multiple>`)
 * and store up to $max image paths in the product_images table for $product_id.
 *
 * Reuses validate_upload() per file (MIME/extension/size checks + move), so gallery
 * uploads get exactly the same security treatment as the main product image.
 * Returns the number of images saved.
 */
function save_gallery_uploads($connect, $product_id, $field = 'gallery_images', $max = 4) {
    if (empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) {
        return 0;
    }
    ensure_product_images_table($connect);
    $saved = 0;
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($saved >= $max) {
            break;
        }
        if (($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        // Feed one file at a time into validate_upload() (it expects the
        // single-file $_FILES structure).
        $_FILES['_gallery_single'] = [
            'name'     => $name,
            'type'     => $_FILES[$field]['type'][$i] ?? '',
            'tmp_name' => $_FILES[$field]['tmp_name'][$i] ?? '',
            'error'    => $_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $_FILES[$field]['size'][$i] ?? 0,
        ];
        $path = validate_upload('_gallery_single', 'assets/');
        unset($_FILES['_gallery_single']);
        if ($path) {
            prepared_query("INSERT INTO product_images (product_id, image_path) VALUES (?,?)", [(int)$product_id, $path]);
            $saved++;
        }
    }
    return $saved;
}

/**
 * Ensure the products table has the sale_price column used for "Sale" badges.
 * Lazily ALTERs the table when missing, so existing databases self-heal without
 * a manual migration (same pattern as ensure_product_stock_column).
 *
 * NULL sale_price = not on sale (regular price only).
 */
function ensure_product_sale_column($connect) {
    return schema_heal(
        $connect,
        "SHOW COLUMNS FROM products LIKE 'sale_price'",
        "ALTER TABLE products ADD COLUMN sale_price DECIMAL(10,2) NULL AFTER product_price",
        'products.sale_price'
    );
}

/**
 * True when a product row is on sale (sale_price set, > 0 and below the
 * regular price). Works with any fetched row that has product_price/sale_price.
 */
function product_is_on_sale($row) {
    return product_sale_percent($row) !== null;
}

/**
 * Discount percentage for a product row, or null when not on sale.
 * Computed from the regular price vs the sale price (e.g. 1000 -> 700 = 30).
 */
function product_sale_percent($row) {
    $price = isset($row['product_price']) ? (float)$row['product_price'] : 0.0;
    $sale  = (isset($row['sale_price']) && $row['sale_price'] !== '' && $row['sale_price'] !== null)
        ? (float)$row['sale_price'] : null;
    if ($price > 0 && $sale !== null && $sale > 0 && $sale < $price) {
        return (int)round((1 - $sale / $price) * 100);
    }
    return null;
}

/**
 * Price a customer actually pays for a product row: the sale price when on
 * sale, otherwise the regular price.
 */
function product_effective_price($row) {
    $price = isset($row['product_price']) ? (float)$row['product_price'] : 0.0;
    $sale  = (isset($row['sale_price']) && $row['sale_price'] !== '' && $row['sale_price'] !== null)
        ? (float)$row['sale_price'] : null;
    if ($sale !== null && $sale > 0 && $sale < $price) {
        return $sale;
    }
    return $price;
}

/**
 * True when a product row is out of stock (stock_quantity tracked and <= 0).
 * NULL stock means inventory is not tracked (always available).
 */
function product_is_out($row) {
    $stock = $row['stock_quantity'] ?? null;
    return $stock !== null && (int)$stock <= 0;
}

/**
 * Positioned "-X%" sale ribbon for a product image container.
 * Returns '' when the product is not on sale.
 *
 * @param array  $row    Product row (needs product_price + sale_price)
 * @param string $corner 'left' (default) or 'right' — pick the corner that does
 *                       not collide with other overlays (e.g. Best Seller badge).
 */
function product_sale_badge($row, $corner = 'left') {
    $pct = product_sale_percent($row);
    if ($pct === null || $pct <= 0) {
        return '';
    }
    $pos = $corner === 'right' ? 'right:12px;' : 'left:12px;';
    return '<span class="product-sale-badge" style="position:absolute;top:12px;' . $pos . 'z-index:3;background:linear-gradient(135deg,#e05555,#c53030);color:#fff;font-size:.68rem;font-weight:800;letter-spacing:.5px;padding:.32rem .7rem;border-radius:50px;box-shadow:0 3px 10px rgba(224,85,85,.45);text-transform:uppercase;">-' . $pct . '%</span>';
}

/**
 * Price display for a product card. Shows "Rs. X" normally; when on sale it
 * renders the struck-through regular price + the sale price (helper keeps the
 * cards DRY and consistent across homepage, shop and product-detail related).
 */
function product_price_html($row) {
    $price = product_effective_price($row);
    $orig  = isset($row['product_price']) ? (float)$row['product_price'] : 0.0;
    if ($price < $orig) {
        return '<span class="product-old-price" style="text-decoration:line-through;color:#b3aca2;font-weight:400;font-size:.82em;margin-right:.45rem;">Rs. ' . number_format($orig) . '</span><span class="product-sale-price">Rs. ' . number_format($price) . '</span>';
    }
    return 'Rs. ' . number_format($price);
}

/**
 * Returns a working URL for a product image.
 *
 * Local files are routed through product-image.php (root-relative), which serves
 * the image from the database BLOB when stored, else falls back to the file.
 * External URLs pass through unchanged. Falls back to a generated SVG placeholder.
 */
function product_image_url($path, $name = '', $cat = '') {
    $base = site_base_path();

    // External URL (http/https) — pass through untouched
    if (preg_match('#^https?://#i', (string)$path)) {
        return $path;
    }

    // Local path → DB-backed endpoint (serves the stored BLOB, else the file,
    // else a branded placeholder). Routing is unconditional so DB images keep
    // working even if the physical file is later deleted.
    if ($path) {
        return $base . '/product-image.php?path=' . rawurlencode($path);
    }

    // Empty path → branded SVG product-card (unique per product name/category)
    $display = $name ?: 'Product';
    $url = $base . '/assets/placeholder.php?name=' . urlencode($display);
    if ($cat !== '') {
        $url .= '&cat=' . urlencode($cat);
    }
    return $url;
}

/**
 * Initials for an avatar (first letters of the first two name parts, uppercased).
 * Falls back to '?' for empty/whitespace names.
 */
function avatar_initials($name) {
    $parts = preg_split('/\s+/', trim((string)$name));
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part === '') continue;
        $ini .= function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($part, 0, 1))
            : strtoupper(substr($part, 0, 1));
    }
    return $ini !== '' ? $ini : '?';
}

/**
 * Root-relative URL for a testimonial avatar image, or '' when no usable file
 * exists (caller should render an initials fallback via avatar_initials()).
 *
 * Normalizes both storage conventions ('uploads/xxx.jpg' vs bare 'xxx.jpg') and
 * passes external URLs through untouched. Uses site_base_path() so the URL works
 * from any page depth (storefront and admin).
 */
function testimonial_avatar_url($image) {
    if (empty($image)) {
        return '';
    }
    // External URL (http/https) — pass through untouched
    if (preg_match('#^https?://#i', (string)$image)) {
        return $image;
    }
    // Normalize: tolerate 'uploads/xxx.jpg' or bare 'xxx.jpg'. Strip any
    // directory traversal so only files inside uploads/ can ever be served.
    $rel = (strpos($image, 'uploads/') === 0) ? substr($image, strlen('uploads/')) : $image;
    $rel = basename(str_replace('\\', '/', $rel));
    if ($rel === '' || $rel === '.' || $rel === '..') {
        return '';
    }
    $rel = 'uploads/' . $rel;
    // Only serve files that actually exist — otherwise fall back to initials avatar
    if (!file_exists(__DIR__ . '/../' . $rel)) {
        return '';
    }
    return site_base_path() . '/' . $rel;
}

// ─── Error Handling & Logging ─────────────────────────────────

/**
 * Append a timestamped line to logs/error.log (creates the dir/file).
 *
 * @param string $message Human-readable error description
 * @param array  $context Optional structured detail (SQL, file, line, etc.)
 */
if (!defined('APP_LOGS_DIR')) {
    define('APP_LOGS_DIR', __DIR__ . '/../logs');
}

function log_error($message, $context = []) {
    $log_dir  = APP_LOGS_DIR;
    $log_file = $log_dir . '/error.log';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . ($_SERVER['REQUEST_URI'] ?? 'cli') . ' | ' . $message;
    if (!empty($context)) {
        $line .= ' | ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    @file_put_contents($log_file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/**
 * Run a query and log any failure instead of failing silently.
 * Returns the mysqli result (or false on failure) — same contract as mysqli_query.
 */
function db_query($connect, $sql, $params = [], $types = '') {
    // Parameterized call → route through prepared statements
    if (!empty($params)) {
        return prepared_query($sql, $params, $types);
    }
    $result = mysqli_query($connect, $sql);
    if ($result === false) {
        log_error('DB query failed', [
            'sql'   => $sql,
            'error' => is_object($connect) ? mysqli_error($connect) : 'no connection',
        ]);
    }
    return $result;
}

// ─── Flash Messages ───────────────────────────────────────────

/**
 * Queue a one-shot flash message (survives redirects via session).
 * Types: success | error | warning | info
 */
function set_flash($type, $message) {
    $_SESSION['flash'][] = ['type' => $type, 'message' => (string)$message];
}

/**
 * Retrieve and clear all queued flash messages.
 */
function get_flash() {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Render queued flash messages as a fixed toast stack (auto-dismisses).
 * Safe to call anywhere in <body> — uses fixed positioning, so layout
 * is unaffected on both storefront (nav.php) and admin (sidebar.php).
 */
function render_flash() {
    $messages = get_flash();
    if (!$messages) {
        return '';
    }
    $html = '<style>
        .js-flash-stack{position:fixed;top:18px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;flex-direction:column;gap:10px;width:min(92vw,460px);font-family:"Lato",sans-serif;pointer-events:none}
        .js-flash{padding:13px 18px;border-radius:12px;font-size:.9rem;font-weight:600;color:#fff;box-shadow:0 10px 40px rgba(0,0,0,.2);display:flex;align-items:center;gap:10px;animation:jsFlashIn .35s ease;pointer-events:auto}
        @keyframes jsFlashIn{from{opacity:0;transform:translateY(-12px)}to{opacity:1;transform:translateY(0)}}
        .js-flash-success{background:#10b981}.js-flash-error{background:#ef4444}.js-flash-warning{background:#f59e0b}.js-flash-info{background:#3b82f6}
    </style>';
    $html .= '<div class="js-flash-stack" id="jsFlashStack">';
    $icons = ['success' => '✓', 'error' => '✕', 'warning' => '⚠', 'info' => 'ℹ'];
    foreach ($messages as $m) {
        $type = in_array($m['type'], ['success', 'error', 'warning', 'info'], true) ? $m['type'] : 'info';
        $html .= '<div class="js-flash js-flash-' . $type . '" role="status">' . $icons[$type] . ' ' . h($m['message']) . '</div>';
    }
    $html .= '</div>';
    $html .= '<script>setTimeout(function(){var s=document.getElementById("jsFlashStack");if(s){s.style.transition="opacity .5s";s.style.opacity="0";setTimeout(function(){if(s.parentNode)s.parentNode.removeChild(s);},500);}},4200);</script>';
    return $html;
}

// ─── Friendly Error Page & Global Handlers ────────────────────

/**
 * Render a standalone, styled error page (no DB/nav dependencies).
 * Serves JSON instead when the request looks like an AJAX call.
 */
function render_error_page($title, $message, $code = 500) {
    http_response_code($code);

    $is_ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/') !== false;

    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
        exit;
    }

    if (headers_sent()) {
        echo h($title) . ': ' . h($message);
        exit;
    }

    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $home_link   = (strpos($script_name, '/admin/') !== false) ? 'dashboard.php' : 'index.php';

    // Favicon path that works from any page depth (relative to the site root)
    $script_dir = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $fav_prefix = ($script_dir === '') ? '' : str_repeat('../', substr_count($script_dir, '/'));

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . h($title) . ' - Javeria Store</title>';
    echo '<link rel="icon" type="image/svg+xml" href="' . $fav_prefix . 'favicon.svg"><style>
        *{margin:0;padding:0;box-sizing:border-box}body{font-family:"Lato",sans-serif;background:#f8f6f2;color:#2c2c2c;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:2rem}
        .error-card{background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(0,0,0,.08);padding:3.5rem;max-width:520px;text-align:center}
        .error-code{font-family:"Cormorant Garamond",serif;font-size:4rem;font-weight:700;color:#d4a574;line-height:1}
        .error-title{font-family:"Cormorant Garamond",serif;font-size:1.8rem;font-weight:700;color:#1a1a1a;margin:1rem 0 .5rem}
        .error-msg{color:#888;font-size:1rem;line-height:1.7;margin-bottom:2rem}
        .error-btn{display:inline-block;padding:.85rem 2.5rem;background:#1a1a1a;color:#fff;text-decoration:none;border-radius:10px;font-weight:700;transition:all .3s}
        .error-btn:hover{background:#d4a574}
    </style></head><body>';
    echo '<div class="error-card"><div class="error-code">' . (int)$code . '</div>';
    echo '<h1 class="error-title">' . h($title) . '</h1>';
    echo '<p class="error-msg">' . h($message) . '</p>';
    echo '<a class="error-btn" href="' . h($home_link) . '">Go to Homepage</a>';
    echo '</div></body></html>';
    exit;
}

/**
 * Register global error/exception/shutdown handlers:
 * - All PHP warnings/errors are logged to logs/error.log
 * - Fatal errors render the friendly error page instead of raw output
 * Safe to call multiple times (guarded).
 */
function register_error_handlers() {
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    error_reporting(E_ALL);
    // Hide raw PHP output unless JAVERIA_DEBUG is defined and truthy (local dev)
    if (!defined('JAVERIA_DEBUG') || !JAVERIA_DEBUG) {
        ini_set('display_errors', '0');
    }
    // Route PHP's own error log (e.g. parse errors that bypass handlers) to logs/
    ini_set('log_errors', '1');
    if (!is_dir(APP_LOGS_DIR)) {
        @mkdir(APP_LOGS_DIR, 0755, true);
    }
    ini_set('error_log', APP_LOGS_DIR . '/php-error.log');

    set_error_handler(function ($severity, $message, $file, $line) {
        log_error("PHP [$severity] $message", ['file' => $file, 'line' => $line]);
        if (in_array($severity, [E_USER_ERROR, E_RECOVERABLE_ERROR], true)) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }
        return true; // suppress default display
    });

    set_exception_handler(function ($e) {
        log_error('Uncaught exception: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
        render_error_page('Something went wrong', 'An unexpected error occurred. Please try again.', 500);
    });

    register_shutdown_function(function () {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            log_error('Fatal: ' . $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
            if (!headers_sent()) {
                render_error_page('Something went wrong', 'An unexpected error occurred. Please try again.', 500);
            }
        }
    });
}

/**
 * ─── Order Status History ─────────────────────────────────────
 * The orders table has a `status_history` TEXT column storing a
 * JSON array of {status, at} events (oldest first). These helpers
 * read and append to it. The column is created lazily on first use
 * so existing databases self-heal without a manual migration.
 */

/**
 * Ensure the status_history column exists on the orders table.
 * Runs a one-time ALTER TABLE when missing. Returns true when present.
 */
function ensure_order_status_history_column($connect) {
    return schema_heal(
        $connect,
        "SHOW COLUMNS FROM orders LIKE 'status_history'",
        "ALTER TABLE orders ADD COLUMN status_history TEXT NULL AFTER status",
        'orders.status_history'
    );
}

/**
 * Read the status history for an order row (already fetched).
 * Returns an array of ['status' => ..., 'at' => ...] events, oldest first.
 * Falls back to the current status when the column is empty (legacy rows).
 */
function order_status_history_get($order_row) {
    $raw = $order_row['status_history'] ?? '';
    $history = json_decode($raw, true);
    if (!is_array($history)) {
        $history = [];
    }
    if (empty($history)) {
        $status = strtolower(trim($order_row['status'] ?? ''));
        if ($status !== '') {
            $at = !empty($order_row['order_date']) ? $order_row['order_date'] : date('Y-m-d H:i:s');
            $history[] = ['status' => $status, 'at' => $at];
        }
    }
    return $history;
}

/**
 * Append a status event to the order's history log.
 * Call AFTER the order's status column has been updated.
 * Returns true when recorded (or skipped as a no-op duplicate).
 */
function order_status_history_append($connect, $order_id, $status, $at = null) {
    ensure_order_status_history_column($connect);
    $order_id = (int)$order_id;
    $status   = strtolower(trim($status));
    if ($order_id <= 0 || $status === '') {
        return false;
    }
    $at = $at ?: date('Y-m-d H:i:s');

    $row = mysqli_fetch_assoc(prepared_query("SELECT status_history FROM orders WHERE order_id=?", [$order_id]));
    if (!$row) {
        return false;
    }
    $history = json_decode($row['status_history'] ?? '', true);
    if (!is_array($history)) {
        $history = [];
    }
    // Skip duplicate consecutive events (no-op status saves)
    $last = end($history);
    if ($last && strtolower(trim($last['status'] ?? '')) === $status) {
        return true;
    }
    $history[] = ['status' => $status, 'at' => $at];
    $json = json_encode($history, JSON_UNESCAPED_SLASHES);
    return db_query($connect, "UPDATE orders SET status_history=? WHERE order_id=?", [$json, $order_id]);
}

/**
 * Render a compact vertical timeline of status events.
 * Shared by the admin order view and the customer My Orders page.
 */
function order_status_timeline_html($history) {
    if (empty($history)) {
        return '';
    }
    $labels = [
        'pending'    => 'Order Placed',
        'processing' => 'Processing',
        'shipped'    => 'Shipped',
        'delivered'  => 'Delivered',
        'cancelled'  => 'Cancelled',
    ];
    $html = '<div class="status-timeline">';
    $count = count($history);
    foreach ($history as $i => $event) {
        $status = strtolower(trim($event['status'] ?? ''));
        $label  = $labels[$status] ?? ucfirst($status);
        // Guard against invalid/zero dates so they don't render as 'Jan 1970'
        $ts = !empty($event['at']) ? strtotime($event['at']) : false;
        $at = ($ts !== false && $ts > 0) ? date('d M Y, h:i A', $ts) : '';
        $isLast = ($i === $count - 1);
        $html .= '<div class="st-item' . ($isLast ? ' current' : '') . '">'
            . '<span class="st-dot"></span>'
            . '<div class="st-body">'
            . '<span class="st-label">' . h($label) . '</span>'
            . '<span class="st-at">' . h($at) . '</span>'
            . '</div></div>';
    }
    $html .= '</div>';
    return $html;
}

register_error_handlers();
