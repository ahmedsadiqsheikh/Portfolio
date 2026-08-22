<?php
/**
 * Javeria Store - Payment Processing
 * ================================
 * Handles: Stripe, PayPal, JazzCash, EasyPaisa, COD
 * In demo mode: all online payments are auto-approved
 */

include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['user'])) {
    header("Content-Type: application/json");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

include "../config/connect.php";
include_once __DIR__ . "/../config/payments.php";
verify_csrf();

// Column ensured BEFORE any transaction starts — an ALTER TABLE inside an open
// transaction (order_status_history_append -> ensure_order_status_history_column)
// would implicitly commit it and break rollback atomicity.
ensure_order_status_history_column($connect);

$order_id     = (int)($_POST['order_id'] ?? 0);
$method       = trim((string)($_POST['payment_method'] ?? 'cod'));
$amount       = (float)($_POST['amount'] ?? 0);

if (!$order_id || !$method) {
    header("Content-Type: application/json");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid payment request']);
    exit();
}

// Without a real gateway the online methods are demo-only (see config/payments.php).
// This guard is defense-in-depth: even a hand-crafted POST can never mark an
// order PAID for free once PAYMENTS_DEMO=false.
if (!PAYMENTS_DEMO && $method !== 'cod') {
    header("Content-Type: application/json");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Online payments are not available. Please use Cash on Delivery.']);
    exit();
}

// IDOR guard: the order must exist AND belong to this user's session.
// Foreign and non-existent orders return the same 404 so order IDs can't
// be probed or paid for by other customers.
$order = mysqli_fetch_assoc(prepared_query("SELECT * FROM orders WHERE order_id=?", [$order_id]));
$is_owner = $order && strcasecmp((string)($_SESSION['email'] ?? ''), (string)$order['user_email']) === 0;
if (!$order || !$is_owner) {
    header("Content-Type: application/json");
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

// The chargeable amount always comes from the database — never from the
// client. If a tampered ?amount= value is posted, reject it outright
// (defense in depth: the payment itself never reads $_POST['amount']).
$expected_amount = (float)$order['total_amount'];
if ($amount > 0 && abs($amount - $expected_amount) > 0.01) {
    header("Content-Type: application/json");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid payment request']);
    exit();
}

// Never double-process an already-paid order.
if (strtolower((string)$order['payment_status']) === 'paid') {
    header("Content-Type: application/json");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'This order has already been paid.']);
    exit();
}

// Generate transaction ID
$transaction_id = 'TXN' . strtoupper(substr(md5(time() . $order_id . rand(100, 999)), 0, 14));

// ── DB transaction: the status update + history log commit atomically, so a
//    failure between them can never leave a paid order without its history.
mysqli_begin_transaction($connect);

// Process based on method
$update_ok = false;
switch ($method) {
    case 'cod':
        // Cash on Delivery - mark as pending payment
        $update_ok = db_query($connect, "UPDATE orders SET 
            payment_method='cod',
            payment_status='pending',
            transaction_id=?,
            status='pending'
            WHERE order_id=?", [$transaction_id, $order_id]);
        
        $redirect = '../index.php';
        $message  = 'Order placed successfully! Pay on delivery.';
        break;

    case 'stripe':
        // Simulated Stripe payment - auto approve.
        // AND payment_status='pending' makes the update atomic: if a concurrent
        // request already marked it paid, this matches 0 rows and is rejected
        // by the race guard below instead of double-processing.
        $update_ok = db_query($connect, "UPDATE orders SET 
            payment_method='stripe',
            payment_status='paid',
            transaction_id=?,
            status='processing'
            WHERE order_id=? AND payment_status='pending'", [$transaction_id, $order_id]);
        
        $redirect = '../index.php';
        $message  = 'Payment successful via Stripe!';
        break;

    case 'paypal':
        // Simulated PayPal payment
        $update_ok = db_query($connect, "UPDATE orders SET 
            payment_method='paypal',
            payment_status='paid',
            transaction_id=?,
            status='processing'
            WHERE order_id=? AND payment_status='pending'", [$transaction_id, $order_id]);
        
        $redirect = '../index.php';
        $message  = 'Payment successful via PayPal!';
        break;

    case 'jazzcash':
        // Simulated JazzCash payment
        $update_ok = db_query($connect, "UPDATE orders SET 
            payment_method='jazzcash',
            payment_status='paid',
            transaction_id=?,
            status='processing'
            WHERE order_id=? AND payment_status='pending'", [$transaction_id, $order_id]);
        
        $redirect = '../index.php';
        $message  = 'Payment successful via JazzCash!';
        break;

    case 'easypaisa':
        // Simulated EasyPaisa payment
        $update_ok = db_query($connect, "UPDATE orders SET 
            payment_method='easypaisa',
            payment_status='paid',
            transaction_id=?,
            status='processing'
            WHERE order_id=? AND payment_status='pending'", [$transaction_id, $order_id]);
        
        $redirect = '../index.php';
        $message  = 'Payment successful via EasyPaisa!';
        break;

    default:
        mysqli_rollback($connect);
        header("Content-Type: application/json");
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
        exit();
}

if (!$update_ok) {
    mysqli_rollback($connect);
    header("Content-Type: application/json");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Payment could not be processed. Please try again.']);
    exit();
}

// Race guard (online methods only): a concurrent request may have paid the
// order between our pre-check and the UPDATE — the conditional UPDATE then
// matched 0 rows, so reject instead of double-processing.
if ($method !== 'cod' && (int)mysqli_affected_rows($connect) < 1) {
    mysqli_rollback($connect);
    header("Content-Type: application/json");
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'This order has already been paid.']);
    exit();
}

// Order status/payment changed — refresh admin dashboard/analytics/reports caches
invalidate_admin_cache();

// Log the resulting status in the order's status history
order_status_history_append($connect, $order_id, $method === 'cod' ? 'pending' : 'processing');

// All writes succeeded — make the payment permanent.
mysqli_commit($connect);

// ── Email notification: payment received (only for paid methods) ──
if ($method !== 'cod') {
    include_once __DIR__ . "/../includes/mailer.php";
    include_once __DIR__ . "/../includes/mail-templates.php";

    send_email($order['user_email'], $order['user_name'], mail_subject_payment_received($order_id),
        mail_template_payment_received($order_id, $order['user_name'], $order['total_amount'], $transaction_id, $method));
}

// Show success and redirect
echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Payment Success - Javeria Store</title>";
echo "<link rel='icon' type='image/svg+xml' href='../favicon.svg'>";
echo "<script>try{localStorage.removeItem('javeria_compare')}catch(e){}</script>";
echo "<style>body{display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;font-family:'Lato',sans-serif;background:#f8f6f2;color:#2c2c2c}.success{text-align:center;padding:3rem;max-width:480px}.check{font-size:4rem;color:#10b981;margin-bottom:1rem;display:block}h1{font-family:'Cormorant Garamond',serif;font-size:2rem;color:#1a1a1a;margin-bottom:.5rem}p{color:#888;margin-bottom:2rem;line-height:1.6}.txn{font-family:monospace;background:#fff;padding:.5rem 1rem;border-radius:6px;font-size:.82rem;display:inline-block;margin-bottom:2rem;border:1px solid #ede8e0}.btn{display:inline-block;padding:.85rem 2.5rem;background:#1a1a1a;color:#fff;text-decoration:none;border-radius:10px;font-weight:700;font-family:'Lato',sans-serif;transition:all .3s}.btn:hover{background:#d4a574}</style></head><body>";
echo "<div class='success'>";
echo "<span class='check'><i class='fas fa-check-circle'></i></span>";
echo "<h1>Payment Successful! 🎉</h1>";
echo "<p>" . h($message) . "</p>";
echo "<div class='txn'>Transaction: " . h($transaction_id) . "</div>";
echo "<a href='" . h($redirect) . "' class='btn'>Continue Shopping</a>";
echo "</div></body></html>";
exit();
