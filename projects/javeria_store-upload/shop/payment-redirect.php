<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['user'])) {
    header("Location: ../user/login.php");
    exit();
}

include "../config/connect.php";
include_once __DIR__ . "/../config/payments.php";

// Payment method whitelist — defined early so the method can be validated
// before any output is sent (redirects after the nav include would fail).
$methods = [
    'stripe'    => ['name' => 'Stripe', 'icon' => 'fab fa-cc-stripe', 'color' => '#635bff', 'desc' => 'Pay with Credit/Debit Card via Stripe'],
    'paypal'    => ['name' => 'PayPal', 'icon' => 'fab fa-paypal', 'color' => '#003087', 'desc' => 'Pay with your PayPal account'],
    'jazzcash'  => ['name' => 'JazzCash', 'icon' => 'fas fa-mobile-alt', 'color' => '#ed1c24', 'desc' => 'Pay via JazzCash mobile wallet'],
    'easypaisa' => ['name' => 'EasyPaisa', 'icon' => 'fas fa-mobile-alt', 'color' => '#00a651', 'desc' => 'Pay via EasyPaisa mobile account'],
    'cod'       => ['name' => 'Cash on Delivery', 'icon' => 'fas fa-money-bill-wave', 'color' => '#10b981', 'desc' => 'Pay when you receive your order']
];

$order_id = (int)($_GET['order_id'] ?? 0);
$method   = (string)($_GET['method'] ?? '');

if ($order_id <= 0 || !$method || !isset($methods[$method])) {
    header("Location: checkout.php");
    exit();
}

// Without a real gateway the online methods are demo-only (see config/payments.php):
// when PAYMENTS_DEMO=false the payment pages for online methods are unreachable.
if (!PAYMENTS_DEMO && $method !== 'cod') {
    header("Location: checkout.php");
    exit();
}

// IDOR guard: only the customer who placed the order may access its payment
// page. Non-owners get the same silent redirect as a missing order so order
// IDs can't be probed.
$order = mysqli_fetch_assoc(prepared_query(
    "SELECT user_email, total_amount, payment_status FROM orders WHERE order_id=?",
    [$order_id]
));
$is_owner = $order && strcasecmp((string)($_SESSION['email'] ?? ''), (string)$order['user_email']) === 0;
if (!$is_owner) {
    header("Location: checkout.php");
    exit();
}

// Already paid/finalised orders should not be re-opened for payment.
if (strtolower((string)$order['payment_status']) === 'paid') {
    header("Location: ../index.php");
    exit();
}

// The amount is always taken from the order row in the database — never from
// the URL — so a tampered ?amount= value can't change what is displayed/charged.
$amount = $order['total_amount'];

$seo_title  = 'Payment - Javeria Store';
$seo_desc   = 'Complete your payment securely at Javeria Store.';
$seo_type   = 'website';
$seo_schema = 'webpage';
$seo_robots = 'noindex, nofollow';
include "../includes/nav.php";

// Generate a fake transaction ID for demo
$transaction_id = 'TXN' . strtoupper(substr(md5(time() . $order_id), 0, 12));

// Method was already whitelisted above, so this lookup is always safe.
$method_info = $methods[$method];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Javeria Store</title>
    <?php include "../includes/links.php"; ?>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f8f6f2;--t:#2c2c2c;--tl:#888;--br:#ede8e0;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif;--tr:all .3s}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t);min-height:100vh}
.pay-wrap{max-width:560px;margin:0 auto;padding:3rem 1.5rem 5rem}
.pay-card{background:var(--w);border-radius:20px;box-shadow:0 4px 30px rgba(0,0,0,.08);overflow:hidden}
.pay-header{background:linear-gradient(135deg,<?= $method_info['color'] ?>,<?= $method_info['color'] ?>dd);padding:2rem;text-align:center;color:#fff}
.pay-icon{font-size:3rem;margin-bottom:1rem;display:block}
.pay-header h1{font-family:var(--fd);font-size:1.8rem;font-weight:700;margin-bottom:.3rem}
.pay-header p{font-size:.9rem;opacity:.9}
.pay-body{padding:2rem}
.pay-amount{text-align:center;margin-bottom:2rem}
.pay-amount-label{font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--tl);margin-bottom:.3rem}
.pay-amount-value{font-family:var(--fd);font-size:2.5rem;font-weight:700;color:var(--p)}
.pay-order-id{font-size:.8rem;color:var(--tl);margin-bottom:2rem;text-align:center}
.pay-form{display:flex;flex-direction:column;gap:1rem}
.pay-field{display:flex;flex-direction:column;gap:.3rem}
.pay-field label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--p)}
.pay-field input,.pay-field select{padding:.85rem 1rem;border:1.5px solid var(--br);border-radius:10px;font-size:.95rem;font-family:var(--fb);outline:none;transition:var(--tr);background:var(--b)}
.pay-field input:focus,.pay-field select:focus{border-color:var(--a);box-shadow:0 0 0 3px rgba(212,165,116,.1);background:var(--w)}
.pay-btn{width:100%;padding:1rem;border:none;border-radius:10px;background:<?= $method_info['color'] ?>;color:#fff;font-size:.88rem;font-weight:700;font-family:var(--fb);text-transform:uppercase;letter-spacing:1px;cursor:pointer;transition:var(--tr);display:flex;align-items:center;justify-content:center;gap:.5rem;margin-top:.5rem}
.pay-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.15);filter:brightness(1.1)}
.pay-btn:disabled{opacity:.6;cursor:not-allowed;transform:none}
.pay-btn .spinner{display:none;width:18px;height:18px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .6s linear infinite}
.pay-btn.loading .spinner{display:inline-block}
.pay-btn.loading .btn-text{display:none}
@keyframes spin{to{transform:rotate(360deg)}}
.pay-secure{display:flex;align-items:center;justify-content:center;gap:.5rem;margin-top:1.5rem;font-size:.78rem;color:var(--tl)}
.pay-secure i{font-size:.9rem}
.pay-back{display:block;text-align:center;margin-top:1.5rem;color:var(--tl);font-size:.85rem;text-decoration:none;transition:var(--tr)}
.pay-back:hover{color:var(--a)}
.success-msg{text-align:center;padding:2rem 0}
.success-msg .check{font-size:4rem;color:#10b981;margin-bottom:1rem;display:block}
.success-msg h2{font-family:var(--fd);font-size:1.6rem;color:var(--p);margin-bottom:.5rem}
.success-msg p{color:var(--tl);margin-bottom:1.5rem;line-height:1.6}
.success-msg .txn{font-family:monospace;background:var(--b);padding:.5rem 1rem;border-radius:6px;font-size:.82rem;display:inline-block;margin-bottom:1.5rem}
</style>
</head>
<body>
<div class="pay-wrap">
    <div class="pay-card">
        <div class="pay-header">
            <span class="pay-icon"><i class="<?= $method_info['icon'] ?>"></i></span>
            <h1>Pay with <?= $method_info['name'] ?></h1>
            <p><?= $method_info['desc'] ?></p>
        </div>
        <div class="pay-body">
            <div class="pay-amount">
                <div class="pay-amount-label">Total Amount</div>
                <div class="pay-amount-value">Rs. <?= number_format($amount) ?></div>
            </div>
            <div class="pay-order-id">Order #ORD-<?= h($order_id) ?></div>

            <?php if ($method === 'cod'): ?>
                <!-- COD - just confirm -->
                <div class="success-msg">
                    <span class="check"><i class="fas fa-truck"></i></span>
                    <h2>Cash on Delivery</h2>
                    <p>Your order has been placed!<br>Pay when you receive your package.</p>
                    <div class="txn">Order #ORD-<?= h($order_id) ?></div>
                    <a href="../index.php" style="display:inline-block;padding:.85rem 2.5rem;background:var(--p);color:var(--w);text-decoration:none;border-radius:10px;font-weight:700;font-family:var(--fb);transition:var(--tr)">Continue Shopping</a>
                </div>

            <?php elseif ($method === 'stripe'): ?>
                <!-- Stripe - Simulated card form -->
                <form method="POST" class="pay-form" id="paymentForm" action="../actions/process-payment.php">
                    <input type="hidden" name="order_id" value="<?= h($order_id) ?>">
                    <input type="hidden" name="payment_method" value="stripe">
                    <input type="hidden" name="amount" value="<?= h($amount) ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

                    <div class="pay-field">
                        <label>Card Number</label>
                        <input type="text" placeholder="4242 4242 4242 4242" value="4242 4242 4242 4242" readonly>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                        <div class="pay-field">
                            <label>Expiry</label>
                            <input type="text" placeholder="12/26" value="12/26" readonly>
                        </div>
                        <div class="pay-field">
                            <label>CVV</label>
                            <input type="text" placeholder="123" value="123" readonly>
                        </div>
                    </div>
                    <button type="submit" class="pay-btn" id="payBtn">
                        <span class="spinner"></span>
                        <span class="btn-text">Pay Rs. <?= number_format($amount) ?></span>
                    </button>
                </form>

            <?php elseif ($method === 'paypal'): ?>
                <!-- PayPal - Simulated -->
                <form method="POST" class="pay-form" id="paymentForm" action="../actions/process-payment.php">
                    <input type="hidden" name="order_id" value="<?= h($order_id) ?>">
                    <input type="hidden" name="payment_method" value="paypal">
                    <input type="hidden" name="amount" value="<?= h($amount) ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <div class="pay-field">
                        <label>PayPal Email</label>
                        <input type="email" placeholder="your@email.com" value="customer@example.com" readonly>
                    </div>
                    <button type="submit" class="pay-btn" id="payBtn">
                        <span class="spinner"></span>
                        <span class="btn-text">Pay with PayPal</span>
                    </button>
                </form>

            <?php elseif ($method === 'jazzcash'): ?>
                <!-- JazzCash -->
                <form method="POST" class="pay-form" id="paymentForm" action="../actions/process-payment.php">
                    <input type="hidden" name="order_id" value="<?= h($order_id) ?>">
                    <input type="hidden" name="payment_method" value="jazzcash">
                    <input type="hidden" name="amount" value="<?= h($amount) ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <div class="pay-field">
                        <label>JazzCash Number</label>
                        <input type="text" placeholder="03XX-XXXXXXX" value="03XX-XXXXXXX" readonly>
                    </div>
                    <div class="pay-field">
                        <label>OTP</label>
                        <input type="text" placeholder="Enter OTP" value="123456" readonly>
                    </div>
                    <button type="submit" class="pay-btn" id="payBtn" style="background:#ed1c24">
                        <span class="spinner"></span>
                        <span class="btn-text">Pay Rs. <?= number_format($amount) ?></span>
                    </button>
                </form>

            <?php elseif ($method === 'easypaisa'): ?>
                <!-- EasyPaisa -->
                <form method="POST" class="pay-form" id="paymentForm" action="../actions/process-payment.php">
                    <input type="hidden" name="order_id" value="<?= h($order_id) ?>">
                    <input type="hidden" name="payment_method" value="easypaisa">
                    <input type="hidden" name="amount" value="<?= h($amount) ?>">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <div class="pay-field">
                        <label>EasyPaisa Number</label>
                        <input type="text" placeholder="03XX-XXXXXXX" value="03XX-XXXXXXX" readonly>
                    </div>
                    <div class="pay-field">
                        <label>PIN</label>
                        <input type="password" placeholder="Enter PIN" value="1234" readonly>
                    </div>
                    <button type="submit" class="pay-btn" id="payBtn" style="background:#00a651">
                        <span class="spinner"></span>
                        <span class="btn-text">Pay Rs. <?= number_format($amount) ?></span>
                    </button>
                </form>

            <?php endif; ?>

            <div class="pay-secure">
                <i class="fas fa-lock"></i>
                <span>Secured by <?= $method_info['name'] ?> • SSL Encrypted</span>
            </div>

            <a href="checkout.php" class="pay-back">← Change Payment Method</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('paymentForm');
    const btn = document.getElementById('payBtn');
    if (form && btn) {
        form.addEventListener('submit', function() {
            btn.classList.add('loading');
            btn.disabled = true;
        });
    }
});
</script>
<?php include "../includes/footer.php"; ?>
</body>
</html>
