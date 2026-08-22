<?php
/**
 * Javeria Store - Newsletter Subscription
 * =====================================
 * Saves the subscriber (creates the table defensively if missing) and
 * sends a welcome email. Returns JSON for the AJAX newsletter forms.
 */

include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
verify_csrf();

header('Content-Type: application/json');

$email = trim((string)($_POST['email'] ?? ''));
if (!valid_email($email)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Defensive: ensure the table exists (schema scripts live outside the web
// root in C:\xampp\db_backup\javeria_store\ — see database/README.txt)
mysqli_query($connect, "CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    subscribed_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Already subscribed?
$existing = mysqli_fetch_assoc(prepared_query("SELECT id FROM newsletter_subscribers WHERE email=?", [$email]));
if ($existing) {
    echo json_encode(['success' => true, 'message' => 'You are already subscribed. Thank you!']);
    exit;
}

$ok = prepared_query("INSERT INTO newsletter_subscribers (email) VALUES (?)", [$email]);
if (!$ok) {
    echo json_encode(['success' => false, 'message' => 'Could not subscribe right now. Please try again later.']);
    exit;
}

// Welcome email (never blocks the response)
// Load seo.php so SITE_URL is defined (gives the email a correct shop link)
include_once __DIR__ . "/../includes/seo.php";
include_once __DIR__ . "/../includes/mailer.php";
include_once __DIR__ . "/../includes/mail-templates.php";
send_email($email, '', mail_subject_newsletter_welcome(), mail_template_newsletter_welcome($email));

echo json_encode(['success' => true, 'message' => 'Welcome aboard! Please check your inbox for a confirmation.']);
