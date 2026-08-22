<?php
/**
 * Mail Templates (includes/mail-templates.php)
 * =============================================
 * HTML email templates + subject lines for every notification.
 * Pair with send_email() / send_email_to_admin() from includes/mailer.php.
 *
 * All templates escape dynamic values internally, so callers can pass
 * raw (unescaped) data straight from the DB or POST.
 */

require_once __DIR__ . '/mailer.php';

if (!defined('MAIL_TEMPLATES_LOADED')) {
    define('MAIL_TEMPLATES_LOADED', true);

    /** Escape for HTML output inside templates. */
    function mail_e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /** Format an amount as the store currency. */
    function mail_money($amount) {
        return 'Rs. ' . number_format((float)$amount);
    }

    /** Shared branded email shell. */
    function mail_layout($title, $body_html) {
        $esc_title = mail_e($title);
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$esc_title}</title>
</head>
<body style="margin:0;padding:0;background:#f5f1ea;font-family:'Segoe UI',Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f1ea;padding:24px 0;">
  <tr>
    <td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e8e0d4;">
        <!-- Header -->
        <tr>
          <td style="background:#1a1a1a;padding:26px 34px;text-align:center;">
            <div style="font-family:Georgia,'Times New Roman',serif;font-style:italic;font-size:30px;font-weight:600;color:#d4a574;letter-spacing:3px;">Javeria</div>
            <div style="font-size:10px;color:#9a8f7d;letter-spacing:4px;text-transform:uppercase;margin-top:4px;">Cosmetics &amp; Jewellery</div>
          </td>
        </tr>
        <!-- Body -->
        <tr>
          <td style="padding:34px 38px;color:#2c2c2c;font-size:14px;line-height:1.7;">
            {$body_html}
          </td>
        </tr>
        <!-- Footer -->
        <tr>
          <td style="background:#faf7f2;padding:20px 34px;text-align:center;font-size:11px;color:#a89c88;line-height:1.7;">
            Javeria Store &middot; Clifton, Karachi<br>
            <a href="mailto:info@javeria.com" style="color:#d4a574;text-decoration:none;">info@javeria.com</a>
          </td>
        </tr>
      </table>
    </td>
  </tr>
</table>
</body>
</html>
HTML;
    }

    /** Items table used by order emails. $items = rows with product_name/product_price/product_quantity */
    function mail_items_table($items) {
        if (empty($items)) {
            return '<p style="color:#888;">No items recorded.</p>';
        }
        $rows = '';
        foreach ($items as $it) {
            $name  = mail_e($it['product_name'] ?? '');
            $qty   = (int)($it['product_quantity'] ?? 1);
            $price = mail_money($it['product_price'] ?? 0);
            $rows .= '<tr>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #f0ebe2;">' . $name . ' &times; ' . $qty . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #f0ebe2;text-align:right;white-space:nowrap;">' . $price . '</td>'
                . '</tr>';
        }
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:14px 0;font-size:13px;">'
            . '<tr><th align="left" style="padding:8px 12px;background:#f7f2ea;font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#8a7f6b;">Item</th>'
            . '<th align="right" style="padding:8px 12px;background:#f7f2ea;font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#8a7f6b;">Price</th></tr>'
            . $rows
            . '</table>';
    }

    // ── SUBJECTS ────────────────────────────────────────────────

    function mail_subject_order_confirmation($order_id) {
        return 'Order #' . (int)$order_id . ' Confirmed – Javeria Store';
    }

    function mail_subject_new_order_admin($order_id) {
        return 'New Order #' . (int)$order_id . ' – Javeria Store';
    }

    function mail_subject_payment_received($order_id) {
        return 'Payment Received for Order #' . (int)$order_id . ' – Javeria Store';
    }

    function mail_subject_contact_admin() {
        return 'New Contact Message – Javeria Store';
    }

    function mail_subject_order_status($order_id, $status) {
        return 'Order #' . (int)$order_id . ' ' . ucfirst($status) . ' – Javeria Store';
    }

    function mail_subject_newsletter_welcome() {
        return 'Welcome to Javeria Store 🌸';
    }

    // ── TEMPLATES ───────────────────────────────────────────────

    /** Order confirmation sent to the customer after checkout. */
    function mail_template_order_confirmation($order_id, $customer_name, $items, $total, $payment_method, $invoice_url = '') {
        $name    = mail_e($customer_name);
        $order   = (int)$order_id;
        $method  = mail_e(ucfirst($payment_method));
        $invoice_btn = '';
        if ($invoice_url !== '') {
            $invoice_btn = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:18px 0 0;"><tr><td style="background:#1a1a1a;border-radius:10px;">'
                . '<a href="' . mail_e($invoice_url) . '" style="display:inline-block;padding:12px 26px;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:1px;">📄 Download Invoice PDF</a>'
                . '</td></tr></table>'
                . '<p style="margin:10px 0 0;color:#8a7f6b;font-size:12px;">Your invoice is also attached to this email for easy access.</p>';
        }
        $body    = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">Thank you, ' . $name . '! 🎉</h2>'
            . '<p style="margin:0 0 18px;">Your order <strong>#' . $order . '</strong> has been placed successfully. Here is a summary:</p>'
            . mail_items_table($items)
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">'
            . '<tr><td style="padding:8px 12px;color:#8a7f6b;">Payment Method</td><td style="padding:8px 12px;text-align:right;font-weight:600;">' . $method . '</td></tr>'
            . '<tr><td style="padding:10px 12px;border-top:2px solid #1a1a1a;font-weight:700;">Total</td>'
            . '<td style="padding:10px 12px;border-top:2px solid #1a1a1a;text-align:right;font-size:18px;font-weight:700;color:#d4a574;">' . mail_money($total) . '</td></tr>'
            . '</table>'
            . $invoice_btn
            . '<p style="margin:18px 0 6px;">We will notify you as soon as your order ships. If you chose Cash on Delivery, keep your payment ready when the package arrives.</p>'
            . '<p style="margin:0;color:#8a7f6b;font-size:12px;">Questions? Reply to this email or visit our Contact page.</p>';
        return mail_layout('Order #' . $order . ' Confirmed', $body);
    }

    /** New-order alert sent to the store admin. */
    function mail_template_new_order_admin($order_id, $customer_name, $customer_email, $items, $total, $payment_method) {
        $order  = (int)$order_id;
        $name   = mail_e($customer_name);
        $email  = mail_e($customer_email);
        $method = mail_e(ucfirst($payment_method));
        $body   = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">New Order #' . $order . '</h2>'
            . '<p style="margin:0 0 16px;">A new order has just been placed on the store.</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;margin-bottom:14px;">'
            . '<tr><td style="padding:6px 12px;color:#8a7f6b;width:120px;">Customer</td><td style="padding:6px 12px;font-weight:600;">' . $name . '</td></tr>'
            . '<tr><td style="padding:6px 12px;color:#8a7f6b;">Email</td><td style="padding:6px 12px;"><a href="mailto:' . $email . '" style="color:#d4a574;">' . $email . '</a></td></tr>'
            . '<tr><td style="padding:6px 12px;color:#8a7f6b;">Payment</td><td style="padding:6px 12px;font-weight:600;">' . $method . '</td></tr>'
            . '</table>'
            . mail_items_table($items)
            . '<p style="margin:12px 0 0;font-size:16px;font-weight:700;color:#1a1a1a;">Total: ' . mail_money($total) . '</p>'
            . '<p style="margin:16px 0 0;color:#8a7f6b;font-size:12px;">Manage this order from the admin dashboard.</p>';
        return mail_layout('New Order #' . $order, $body);
    }

    /** Payment confirmation sent to the customer. */
    function mail_template_payment_received($order_id, $customer_name, $amount, $transaction_id, $method) {
        $name   = mail_e($customer_name);
        $order  = (int)$order_id;
        $method = mail_e(ucfirst($method));
        $txn    = mail_e($transaction_id);
        $body   = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">Payment Received ✅</h2>'
            . '<p style="margin:0 0 16px;">Hi ' . $name . ', we received your payment for order <strong>#' . $order . '</strong>.</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;background:#f7f2ea;border-radius:10px;padding:4px;">'
            . '<tr><td style="padding:8px 14px;color:#8a7f6b;">Amount</td><td style="padding:8px 14px;text-align:right;font-weight:700;font-size:16px;">' . mail_money($amount) . '</td></tr>'
            . '<tr><td style="padding:8px 14px;color:#8a7f6b;">Method</td><td style="padding:8px 14px;text-align:right;">' . $method . '</td></tr>'
            . '<tr><td style="padding:8px 14px;color:#8a7f6b;">Transaction ID</td><td style="padding:8px 14px;text-align:right;font-family:monospace;">' . $txn . '</td></tr>'
            . '</table>'
            . '<p style="margin:18px 0 0;">Your order is now being prepared. You will receive a shipping update soon.</p>';
        return mail_layout('Payment Received', $body);
    }

    /** Admin alert for a new contact form submission. */
    function mail_template_contact_admin($name, $email, $subject, $message) {
        $name_e    = mail_e($name);
        $email_e   = mail_e($email);
        $subject_e = mail_e($subject);
        $msg       = nl2br(mail_e($message));
        $body      = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">New Contact Message ✉️</h2>'
            . '<p style="margin:0 0 16px;">A visitor submitted the contact form on the website.</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;margin-bottom:14px;">'
            . '<tr><td style="padding:6px 12px;color:#8a7f6b;width:110px;">Name</td><td style="padding:6px 12px;font-weight:600;">' . $name_e . '</td></tr>'
            . '<tr><td style="padding:6px 12px;color:#8a7f6b;">Email</td><td style="padding:6px 12px;"><a href="mailto:' . $email_e . '" style="color:#d4a574;">' . $email_e . '</a></td></tr>'
            . '<tr><td style="padding:6px 12px;color:#8a7f6b;">Subject</td><td style="padding:6px 12px;">' . $subject_e . '</td></tr>'
            . '</table>'
            . '<div style="background:#f7f2ea;border-left:4px solid #d4a574;border-radius:8px;padding:14px 16px;font-size:13px;color:#4a4a4a;">' . $msg . '</div>'
            . '<p style="margin:16px 0 0;color:#8a7f6b;font-size:12px;">Reply to this message from the admin Contact Messages page.</p>';
        return mail_layout('New Contact Message', $body);
    }

    /** Friendly human label per order status. */
    function mail_status_label($status) {
        $labels = [
            'pending'    => 'Pending',
            'processing' => 'Processing',
            'shipped'    => 'Shipped',
            'delivered'  => 'Delivered',
            'cancelled'  => 'Cancelled',
        ];
        return $labels[strtolower($status)] ?? ucfirst($status);
    }

    /** Order status update sent to the customer when the admin changes the status. */
    function mail_template_order_status($order_id, $customer_name, $status) {
        $name     = mail_e($customer_name);
        $order    = (int)$order_id;
        $label    = mail_e(mail_status_label($status));
        $status_l = strtolower($status);

        $blurb = [
            'pending'    => 'Your order has been received and is awaiting confirmation.',
            'processing' => 'Great news — your order is now being prepared in our store.',
            'shipped'    => 'Your order is on the way! It has just been shipped to your address.',
            'delivered'  => 'Your order has been delivered. We hope you love it! 💛',
            'cancelled'  => 'Your order has been cancelled. If you believe this is a mistake, please contact our support team.',
        ];
        $text = $blurb[$status_l] ?? 'The status of your order has been updated.';

        $body = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">Order Status Update</h2>'
            . '<p style="margin:0 0 16px;">Hi ' . $name . ',</p>'
            . '<p style="margin:0 0 16px;">Your order <strong>#' . $order . '</strong> is now:</p>'
            . '<p style="margin:0 0 18px;"><span style="display:inline-block;padding:8px 20px;border-radius:20px;background:#f7f2ea;color:#8a6d4f;font-weight:700;font-size:14px;letter-spacing:1px;text-transform:uppercase;">' . $label . '</span></p>'
            . '<p style="margin:0 0 18px;font-size:14px;color:#4a4a4a;">' . mail_e($text) . '</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;background:#f7f2ea;border-radius:10px;padding:4px;">'
            . '<tr><td style="padding:8px 14px;color:#8a7f6b;">Order</td><td style="padding:8px 14px;text-align:right;font-weight:700;">#' . $order . '</td></tr>'
            . '<tr><td style="padding:8px 14px;color:#8a7f6b;">Status</td><td style="padding:8px 14px;text-align:right;font-weight:700;">' . $label . '</td></tr>'
            . '</table>'
            . '<p style="margin:18px 0 0;color:#8a7f6b;font-size:12px;">You can view your order anytime from the My Orders page in your account.</p>';
        return mail_layout('Order #' . $order . ' ' . $label, $body);
    }

    /** Welcome email for new newsletter subscribers. */
    function mail_template_newsletter_welcome($email) {
        $email_e = mail_e($email);

        // Site link: prefer SITE_URL (defined by includes/seo.php on the storefront);
        // fall back to a computed URL when this template runs outside the storefront.
        if (defined('SITE_URL') && SITE_URL !== '') {
            $shop_url = rtrim(SITE_URL, '/') . '/shop/all.php';
        } else {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $shop_url = $protocol . '://' . $host . '/shop/all.php';
        }

        $body    = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">Welcome to Javeria Store 🌸</h2>'
            . '<p style="margin:0 0 16px;">Thank you for subscribing with <strong>' . $email_e . '</strong>. You are now part of the Javeria family!</p>'
            . '<p style="margin:0 0 16px;">Expect exclusive offers, new arrivals, and beauty tips straight to your inbox.</p>'
            . '<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:#1a1a1a;border-radius:10px;">'
            . '<a href="' . mail_e($shop_url) . '" style="display:inline-block;padding:12px 26px;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:1px;">Shop Our Collection</a>'
            . '</td></tr></table>'
            . '<p style="margin:18px 0 0;color:#8a7f6b;font-size:12px;">If you did not sign up for this newsletter, you can simply ignore this email.</p>';
        return mail_layout('Welcome to Javeria Store', $body);
    }

    /** Subject for the password-reset email. */
    function mail_subject_password_reset() {
        return 'Reset Your Password – Javeria Store';
    }

    /** Password-reset email sent to the customer after they request a reset link. */
    function mail_template_password_reset($reset_url, $email) {
        $email_e = mail_e($email);
        $url     = mail_e($reset_url);
        $body    = '<h2 style="margin:0 0 6px;font-size:20px;color:#1a1a1a;">Reset Your Password 🔐</h2>'
            . '<p style="margin:0 0 16px;">Hi there,</p>'
            . '<p style="margin:0 0 16px;">We received a request to reset the password for <strong>' . $email_e . '</strong>.</p>'
            . '<p style="margin:0 0 18px;">Click the button below to choose a new password. The link is valid for <strong>30 minutes</strong> and can only be used once.</p>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 18px;"><tr><td style="background:#1a1a1a;border-radius:10px;">'
            . '<a href="' . $url . '" style="display:inline-block;padding:12px 26px;color:#ffffff;text-decoration:none;font-weight:700;font-size:13px;letter-spacing:1px;">Reset Password</a>'
            . '</td></tr></table>'
            . '<p style="margin:0 0 16px;color:#8a7f6b;font-size:12px;word-break:break-all;">If the button does not work, copy and paste this link into your browser:<br>' . $url . '</p>'
            . '<p style="margin:0;color:#8a7f6b;font-size:12px;">If you did not request a password reset, you can safely ignore this email — your password will not be changed.</p>';
        return mail_layout('Reset Your Password', $body);
    }
}
