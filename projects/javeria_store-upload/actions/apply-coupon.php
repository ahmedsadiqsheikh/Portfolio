<?php
/**
 * Apply Coupon Code (AJAX)
 */
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";

header('Content-Type: application/json');
verify_csrf();

$code = isset($_POST['code']) ? strtoupper(trim((string)$_POST['code'])) : '';
$total = isset($_POST['total']) ? (float)$_POST['total'] : 0;

if (!$code) {
    echo json_encode(['success' => false, 'message' => 'Please enter a coupon code']);
    exit;
}

$coupon = mysqli_fetch_assoc(prepared_query("
    SELECT * FROM coupons
    WHERE code=? AND is_active=1
    AND (expires_at IS NULL OR expires_at > NOW())
    AND (max_uses = 0 OR used_count < max_uses)
", [$code]));

if (!$coupon) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code']);
    exit;
}

if ($total < $coupon['min_order']) {
    echo json_encode([
        'success' => false,
        'message' => 'Minimum order amount is Rs. ' . number_format($coupon['min_order'])
    ]);
    exit;
}

// Calculate discount
if ($coupon['discount_type'] === 'percentage') {
    $discount = $total * ($coupon['discount_value'] / 100);
} else {
    $discount = min($coupon['discount_value'], $total);
}

$_SESSION['applied_coupon'] = [
    'code' => $coupon['code'],
    'discount' => $discount,
    'type' => $coupon['discount_type'],
    'value' => $coupon['discount_value']
];

echo json_encode([
    'success' => true,
    'discount' => $discount,
    'new_total' => $total - $discount,
    'message' => 'Coupon applied! You saved Rs. ' . number_format($discount),
    'valid_until' => !empty($coupon['expires_at']) ? date('d M Y', strtotime($coupon['expires_at'])) : null
]);
