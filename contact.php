<?php
/**
 * ============================================
 *  AHMED SHEIKH PORTFOLIO — contact.php
 *  Backend endpoint for the contact form.
 *
 *  What it does:
 *   • Accepts only POST (JSON or form-encoded)
 *   • Server-side validation (name / email / subject / message)
 *   • Spam protection:
 *       - Honeypot field (bots fill hidden fields, humans never see them)
 *       - Time-trap (form is stamped with a timestamp on page load;
 *         submissions faster than MIN_FILL_SECONDS are rejected)
 *       - Rate limit (max N messages per IP per window, session-backed)
 *   • Delivers the message by email (mail())
 *   • Always writes a copy to logs/contact.log so no message is ever
 *     lost (XAMPP's mail() is often unconfigured — the log is the fallback)
 *   • Responds with JSON for the frontend fetch()
 * ============================================
 */

declare(strict_types=1);

/* ---------- CONFIG ---------- */
const CONTACT_TO_EMAIL   = 'ahmedsadiq2505b@aptechsite.net'; // where messages arrive
const CONTACT_FROM_EMAIL = 'no-reply@ahmedsheikhdev.com';    // shown as the sender
const CONTACT_SITE_NAME  = 'Ahmed Sheikh Portfolio';
const RATE_LIMIT_MAX     = 5;     // max submissions per IP per window
const RATE_LIMIT_WINDOW  = 3600;  // window in seconds (1 hour)
const MIN_FILL_SECONDS   = 3;     // time-trap: reject instant (bot) submissions
const LOG_DIR            = __DIR__ . '/logs';
const LOG_FILE           = LOG_DIR . '/contact.log';

/* ---------- HELPERS ---------- */
header('Content-Type: application/json; charset=utf-8');

function respond(bool $ok, string $message, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

function get_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/* ---------- METHOD CHECK ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respond(false, 'Method not allowed.', 405);
}

/* ---------- PARSE INPUT ---------- */
$raw   = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST; // fallback for form-encoded submissions
}

/* ---------- SPAM PROTECTION ---------- */
// 1) Honeypot — pretend success so bots move on, discard silently.
if (!empty($input['botcheck'])) {
    respond(true, 'Message sent!');
}

// 2) Time-trap — the page stamps #cfTs (unix seconds) on load via JS.
$ts = isset($input['cf_ts']) ? (int) $input['cf_ts'] : 0;
if ($ts <= 0 || (time() - $ts) < MIN_FILL_SECONDS) {
    respond(false, 'Your message looks automated. Please try again in a moment.', 400);
}

// 3) Rate limit — max N messages per session window.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cf_attempts']) || !is_array($_SESSION['cf_attempts'])) {
    $_SESSION['cf_attempts'] = [];
}
$_SESSION['cf_attempts'] = array_values(array_filter(
    $_SESSION['cf_attempts'],
    static fn (int $t): bool => ($t + RATE_LIMIT_WINDOW) > time()
));
if (count($_SESSION['cf_attempts']) >= RATE_LIMIT_MAX) {
    respond(false, 'Too many messages sent. Please wait an hour and try again.', 429);
}

/* ---------- VALIDATION ---------- */
$name    = trim((string) ($input['name'] ?? ''));
$email   = trim((string) ($input['email'] ?? ''));
$subject = trim((string) ($input['subject'] ?? ''));
$message = trim((string) ($input['message'] ?? ''));

// Block header-injection characters in anything used in email headers.
if (preg_match('/[\r\n]/', $name . $subject . $email)) {
    respond(false, 'Invalid characters detected. Please try again.', 400);
}

$errors = [];
if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Please enter your name (max 100 characters).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if ($subject === '' || mb_strlen($subject) > 150) {
    $errors[] = 'Please add a short subject (max 150 characters).';
}
if ($message === '' || mb_strlen($message) > 5000) {
    $errors[] = 'Please write a message (max 5000 characters).';
}
if ($errors) {
    respond(false, implode(' ', $errors), 400);
}

/* ---------- DELIVER ---------- */
$_SESSION['cf_attempts'][] = time();

$to      = CONTACT_TO_EMAIL;
$subj    = 'Portfolio message from ' . $name . ' — ' . $subject;
$body    = "New message via " . CONTACT_SITE_NAME . "\n\n"
         . "Name:    " . $name . "\n"
         . "Email:   " . $email . "\n"
         . "Subject: " . $subject . "\n"
         . "IP:      " . get_client_ip() . "\n\n"
         . "--- Message ---\n" . $message . "\n";
$headers = 'From: ' . CONTACT_FROM_EMAIL . "\r\n"
         . 'Reply-To: ' . $email . "\r\n"
         . 'X-Mailer: PHP/' . PHP_VERSION;

$mailSent = @mail($to, $subj, $body, $headers);

// Always persist a copy so nothing is lost (mail() may be disabled on some hosts).
if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
}
$entry = json_encode([
    'time'    => date('c'),
    'ip'      => get_client_ip(),
    'name'    => $name,
    'email'   => $email,
    'subject' => $subject,
    'message' => $message,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
$logged = @file_put_contents(LOG_FILE, $entry, FILE_APPEND | LOCK_EX) !== false;

if ($mailSent || $logged) {
    respond(true, 'Message received! I will get back to you within 24 hours.');
}
respond(false, 'Could not send the message right now. Please email me directly.', 500);
