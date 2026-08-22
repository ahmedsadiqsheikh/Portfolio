<?php
/**
 * Invoice PDF Download Endpoint (invoice.php)
 * ===========================================
 * Streams a generated PDF invoice for an order.
 *
 * Access is allowed when ANY of these hold:
 *   1. An admin is logged in (session 'admin').
 *   2. The logged-in customer's email matches the order (session 'email'/'user').
 *   3. A valid signed token is provided (?token=...) — used by links inside
 *      order confirmation emails so customers can fetch the invoice without
 *      logging in. The token is HMAC-signed per order+email (see
 *      invoice_sign_token()).
 *
 * Usage:
 *   invoice.php?id=42
 *   invoice.php?id=42&token=abc… (from email)
 */
include_once __DIR__ . "/includes/helpers.php";
secure_session_start();
include "config/connect.php";
require __DIR__ . "/includes/invoice-pdf.php";

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    render_error_page('Not Found', 'No invoice specified.', 404);
}

$order_res = prepared_query("SELECT * FROM orders WHERE order_id=?", [$id]);
$order = $order_res ? mysqli_fetch_assoc($order_res) : null;
if (!$order) {
    render_error_page('Not Found', 'This order does not exist.', 404);
}

// ── Authorization ──
$token  = (string)($_GET['token'] ?? '');
$is_admin = isset($_SESSION['admin']);
// The logged-in customer owns the order when their session email matches.
// (user/login.php stores the email in $_SESSION['email'].)
$is_owner = false;
if (isset($_SESSION['email'])) {
    $sess_email = (string)$_SESSION['email'];
    $is_owner = $sess_email !== '' && strcasecmp($sess_email, (string)$order['user_email']) === 0;
}
$token_ok = invoice_verify_token($id, (string)$order['user_email'], $token);

if (!$is_admin && !$is_owner && !$token_ok) {
    // Unauthenticated (or bad token) → send to login so they can authenticate
    header("Location: user/login.php");
    exit;
}

// ── Build the PDF ──
$items_res = prepared_query(
    "SELECT product_name, product_price, product_quantity FROM order_items WHERE order_id=?",
    [$id]
);
$items = [];
if ($items_res) {
    while ($it = mysqli_fetch_assoc($items_res)) {
        $items[] = $it;
    }
}

$pdf = invoice_pdf_generate($order, $items);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . invoice_invoice_number($id) . '-invoice.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
echo $pdf;
exit;
