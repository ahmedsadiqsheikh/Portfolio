    <?php
    include_once __DIR__ . "/../includes/helpers.php";
    secure_session_start();

    include "../config/connect.php";
    include_once __DIR__ . "/../config/payments.php";
    ensure_product_stock_column($connect);
    // Column ensured BEFORE any transaction starts — an ALTER TABLE inside an
    // open transaction would implicitly commit it and break rollback atomicity.
    ensure_order_status_history_column($connect);
    verify_csrf();

    if (!isset($_SESSION['user'])) {
        header("Location: ../user/login.php");
        exit();
    }

    $root_path = "../";
$seo_title  = 'Checkout - Javeria Store';
$seo_desc   = 'Complete your order at Javeria Store. Secure checkout for premium cosmetics and jewellery.';
$seo_type   = 'website';
$seo_schema = 'webpage';
$seo_robots = 'noindex, nofollow';
include "../includes/nav.php"; 

    $visitor = visitor_id();


    // CART FETCH (for summary) — join product stock so the summary can warn
    $cart_items = prepared_query("SELECT c.*, p.stock_quantity FROM add_to_cart c LEFT JOIN products p ON p.product_id = c.product_id WHERE c.ip_address=?", [$visitor]);

    $grand_total = 0;



    $errors = [];

    // The order is always bound to the logged-in account's email (never a
    // client-supplied value — see the POST handler below), so the form field
    // is prefilled with it for a consistent UX.
    $session_email = (string)($_SESSION['email'] ?? '');
    // user_email is server-bound to the account — the readonly field always
    // shows the session email, never a client-supplied value (even on a
    // validation-error re-render).
    $old = array_combine(['user_name','user_email','user_phone','user_address','street_address','city','state','zip_code','select_country'], array_map(function ($f) use ($session_email) { return $f === 'user_email' ? htmlspecialchars($session_email, ENT_QUOTES) : (isset($_POST[$f]) ? htmlspecialchars((string)$_POST[$f], ENT_QUOTES) : ''); }, ['user_name','user_email','user_phone','user_address','street_address','city','state','zip_code','select_country']));

    if (isset($_POST['confirm_order'])) {

        // Raw validated values — bound as prepared-statement parameters below
        $name    = trim((string)($_POST['user_name'] ?? ''));
        // SECURITY: bind the order to the authenticated account's email.
        // A client-supplied user_email is NEVER trusted — otherwise anyone
        // could place orders attached to someone else's address (cross-account
        // order pollution + store-domain phishing via the confirmation mail).
        $email   = (string)($_SESSION['email'] ?? '');

        // Hard guard: an order must never be created with an empty/unowned
        // email — the payment + invoice ownership checks key off it and such
        // an order would be orphaned (unpayable). Fail loudly instead.
        if (!valid_email($email)) {
            $errors['_general'] = 'There is a problem with your session. Please log in again and retry checkout.';
        }
        $phone   = trim((string)($_POST['user_phone'] ?? ''));
        $address = trim((string)($_POST['user_address'] ?? ''));
        $street  = trim((string)($_POST['street_address'] ?? ''));
        $city    = trim((string)($_POST['city'] ?? ''));
        $state   = trim((string)($_POST['state'] ?? ''));
        $zip     = trim((string)($_POST['zip_code'] ?? ''));
        $country = trim((string)($_POST['select_country'] ?? ''));
        $payment_method = trim((string)($_POST['payment_method'] ?? 'cod'));

        // ── Server-side validation ──
        if (!valid_name($name))                            $errors['user_name'] = 'Please enter a valid full name.';
        if (!valid_phone($phone))                          $errors['user_phone'] = 'Please enter a valid phone number.';
        if (!valid_length($address, 1, 120))               $errors['user_address'] = 'Please enter your house / flat number.';
        if (!valid_length($street, 1, 160))                $errors['street_address'] = 'Please enter your street address.';
        if (!valid_length($city, 1, 80))                   $errors['city'] = 'Please enter your city.';
        if (!valid_length($state, 1, 80))                  $errors['state'] = 'Please enter your state.';
        if (!valid_length($zip, 1, 20))                    $errors['zip_code'] = 'Please enter your zip code.';
        if (!valid_length($country, 1, 80))                $errors['select_country'] = 'Please enter your country.';
        if (!valid_enum($payment_method, ['cod','stripe','paypal','jazzcash','easypaisa'])) {
            $payment_method = 'cod';
        }
        // Without a real gateway, online methods are demo-only — accept nothing
        // but COD (see config/payments.php).
        if (!PAYMENTS_DEMO) {
            $payment_method = 'cod';
        }

        if (empty($errors)) {

        // ── Inventory check: block the order if any cart item is out of stock
        //    or the quantity exceeds what's available (NULL = not tracked). ──
        $stock_issues = [];
        $stock_chk = db_query($connect, "SELECT c.product_name, c.product_quantity, p.stock_quantity FROM add_to_cart c LEFT JOIN products p ON p.product_id = c.product_id WHERE c.ip_address=?", [$visitor]);
        if ($stock_chk) {
            while ($sc = mysqli_fetch_assoc($stock_chk)) {
                if ($sc['stock_quantity'] === null) continue;
                $s = (int)$sc['stock_quantity'];
                $q = (int)$sc['product_quantity'];
                if ($s <= 0) {
                    $stock_issues[] = h($sc['product_name']) . ' is out of stock';
                } elseif ($q > $s) {
                    $stock_issues[] = h($sc['product_name']) . ' (only ' . $s . ' left)';
                }
            }
        }
        if (!empty($stock_issues)) {
            $errors['_general'] = 'Some items cannot be ordered: ' . implode('; ', $stock_issues) . '. Please update your cart.';
        } else {

        $full_address = $address . ($street ? ', ' . $street : '');

        // CALCULATE TOTAL
        $cart = db_query($connect, "SELECT * FROM add_to_cart WHERE ip_address=?", [$visitor]);

        $total = 0;

        if ($cart) {
            while ($item = mysqli_fetch_assoc($cart)) {
                $total += $item['product_price'] * $item['product_quantity'];
            }
        }

        // Apply coupon discount if present
        $coupon_code = trim((string)($_POST['coupon_code'] ?? ''));
        $discount_amount = 0;
        $coupon_id = null;
        if ($coupon_code) {
            $coupon_result = db_query($connect, "
                SELECT * FROM coupons WHERE code=? AND is_active=1
                AND (expires_at IS NULL OR expires_at > NOW())
                AND (max_uses = 0 OR used_count < max_uses)
            ", [$coupon_code]);
            $coupon = $coupon_result ? mysqli_fetch_assoc($coupon_result) : null;
            if ($coupon && $total >= $coupon['min_order']) {
                if ($coupon['discount_type'] === 'percentage') {
                    $discount_amount = $total * ($coupon['discount_value'] / 100);
                } else {
                    $discount_amount = min($coupon['discount_value'], $total);
                }
                $coupon_id = (int)$coupon['id'];
            }
        }

        $final_total = $total - $discount_amount;

        // ── DB transaction: order + items + stock + cart + coupon are written
        //    atomically so a failure midway can never leave a partial order.
        mysqli_begin_transaction($connect);

        // INSERT ORDER
        $order_inserted = db_query($connect, "INSERT INTO orders
    (user_name,user_email,user_phone,user_address,city,state,zip_code,select_country,total_amount,payment_method,payment_status)
    VALUES
    (?,?,?,?,?,?,?,?,?,?,'pending')", [$name, $email, $phone, $full_address, $city, $state, $zip, $country, $final_total, $payment_method]);

        if (!$order_inserted) {
            mysqli_rollback($connect);
            $errors['_general'] = 'We could not place your order right now. Please try again.';
        } else {

        $order_id = mysqli_insert_id($connect);

        // Seed the order status history log with its initial status
        order_status_history_append($connect, $order_id, 'pending');

        // INSERT ORDER ITEMS
        $cart2 = db_query($connect, "SELECT * FROM add_to_cart WHERE ip_address=?", [$visitor]);
        $items_ok = true;

        if ($cart2) {
            while ($item = mysqli_fetch_assoc($cart2)) {
                $item_ok = db_query($connect, "INSERT INTO order_items
            (order_id,product_id,product_name,product_image,product_price,product_quantity)
            VALUES
            (?,?,?,?,?,?)", [$order_id, $item['product_id'], $item['product_name'], $item['product_image'], $item['product_price'], $item['product_quantity']]);
                if (!$item_ok) {
                    $items_ok = false;
                }
            }
        }

        // DECREMENT STOCK for ordered items (only when inventory is tracked)
        $cart3 = db_query($connect, "SELECT product_id, product_quantity FROM add_to_cart WHERE ip_address=?", [$visitor]);
        if ($cart3) {
            while ($item3 = mysqli_fetch_assoc($cart3)) {
                // Failure here means the whole order must roll back, not just
                // silently lose the stock decrement.
                if (!db_query($connect, "UPDATE products SET stock_quantity = stock_quantity - ? WHERE product_id=? AND stock_quantity IS NOT NULL", [(int)$item3['product_quantity'], (int)$item3['product_id']])) {
                    $items_ok = false;
                }
            }
        }
        // Product catalog changed (stock levels) — refresh storefront caches
        invalidate_storefront_cache();

        // CLEAR CART
        db_query($connect, "DELETE FROM add_to_cart WHERE ip_address=?", [$visitor]);

        if (!$items_ok) {
            mysqli_rollback($connect);
            $errors['_general'] = 'Your order was saved but some items may be missing. Please contact support.';
        } else {

        // Only consume the coupon after the order (and items) are actually saved
        if ($coupon_id) {
            db_query($connect, "UPDATE coupons SET used_count = used_count + 1 WHERE id=?", [(int)$coupon_id]);
        }

        // All writes succeeded — make the order permanent.
        mysqli_commit($connect);

        // Order data changed — refresh homepage bestsellers/trending + admin stats caches
        invalidate_storefront_cache();
        invalidate_admin_cache();
        cache_delete('nav_cart_' . md5($visitor));

        // ── Email notifications (order confirmation + admin new-order alert) ──
        include_once __DIR__ . "/../includes/mailer.php";
        include_once __DIR__ . "/../includes/mail-templates.php";
        include_once __DIR__ . "/../includes/invoice-pdf.php";

        $email_items = [];
        $oi_q = db_query($connect, "SELECT product_name, product_price, product_quantity FROM order_items WHERE order_id=?", [$order_id]);
        if ($oi_q) {
            while ($oi = mysqli_fetch_assoc($oi_q)) {
                $email_items[] = $oi;
            }
        }

        // Customer confirmation — with the invoice PDF attached + download link.
        // The link uses a signed token so it works even when the customer is not
        // logged in (e.g. opened later in another browser).
        $name_raw  = trim((string)($_POST['user_name'] ?? ''));
        $email_raw = $email; // bound to the session email (see security note above)
        $order_row = mysqli_fetch_assoc(db_query($connect, "SELECT * FROM orders WHERE order_id=?", [$order_id]));
        $invoice_pdf = $order_row ? invoice_pdf_generate($order_row, $email_items) : '';
        $invoice_token = invoice_sign_token($order_id, $email_raw);
        $invoice_url = site_base_path() . '/invoice.php?id=' . $order_id . '&token=' . $invoice_token;
        send_email($email_raw, $name_raw, mail_subject_order_confirmation($order_id),
            mail_template_order_confirmation($order_id, $name_raw, $email_items, $final_total, $payment_method, $invoice_url),
            '', 'invoice-' . invoice_invoice_number($order_id) . '.pdf', $invoice_pdf);

        // Admin new-order alert
        send_email_to_admin(mail_subject_new_order_admin($order_id),
            mail_template_new_order_admin($order_id, $name_raw, $email_raw, $email_items, $final_total, $payment_method));

        set_flash('success', $payment_method === 'cod' ? 'Order placed successfully! Pay on delivery.' : 'Order placed successfully!');
        if ($payment_method === 'cod') {
            // Order is done — drop the compare list stored in this browser too.
            // try/catch so a storage-blocked browser can never block the redirect.
            echo "<script>try{localStorage.removeItem('javeria_compare')}catch(e){}window.location='../index.php';</script>";
        } else {
            echo "<script>window.location='payment-redirect.php?order_id=$order_id&method=" . urlencode($payment_method) . "&amount=$final_total';</script>";
        }
        exit;
        } // end items_ok
        } // end order_inserted
        } // end stock_ok (else branch)
        } // end empty($errors)
    }

    ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Checkout - Javeria Store</title>
        <?php include "../includes/links.php"; ?>
        <style>
            :root {
                --primary: #1a1a1a;
                --accent: #d4a574;
                --accent-light: rgba(212, 165, 116, 0.1);
                --white: #ffffff;
                --bg: #f8f6f2;
                --text: #2c2c2c;
                --text-light: #888;
                --border: #ede8e0;
                --shadow: 0 2px 20px rgba(0, 0, 0, 0.06);
                --font-display: 'Cormorant Garamond', serif;
                --font-body: 'Lato', sans-serif;
                --transition: all 0.3s ease;
            }

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: var(--font-body);
                background: var(--bg);
                color: var(--text);
                min-height: 100vh;
            }

            /* ======= PAGE WRAPPER ======= */
            .checkout-page {
                max-width: 1400px;
                margin: 0 auto;
                padding: 3rem 2rem 5rem;
            }

            .checkout-heading {
                font-family: var(--font-display);
                font-size: 2.6rem;
                font-weight: 700;
                color: var(--primary);
                text-transform: uppercase;
                letter-spacing: 1px;
                margin-bottom: 2rem;
                width: fit-content;
                position: relative;
                padding-bottom: 0.7rem;
            }

            .checkout-heading::before {
                content: '';
                position: absolute;
                bottom: 0;
                left: 0;
                width: 50%;
                height: 3px;
                background: var(--accent);
                border-radius: 2px;
            }

            /* ======= LAYOUT ======= */
            .checkout-layout {
                display: grid;
                grid-template-columns: 1.6fr 420px;
                gap: 2rem;
                align-items: start;
            }

            /* ======= SHARED CARD ======= */
            .checkout-card {
                background: var(--white);
                border-radius: 16px;
                box-shadow: var(--shadow);
                overflow: hidden;
            }

            .checkout-card-header {
                background: var(--primary);
                padding: 1rem 1.8rem;
            }

            .checkout-card-header h2,
            .checkout-card-header h3 {
                font-family: var(--font-display);
                font-size: 1.4rem;
                font-weight: 700;
                color: var(--white);
                letter-spacing: 0.5px;
            }

            .checkout-card-body {
                padding: 1.8rem;
            }

            /* ======= FORM ======= */
            .checkout-form {
                display: flex;
                flex-direction: column;
                gap: 1rem;
            }

            .checkout-field-label {
                font-size: 0.72rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.8px;
                color: var(--primary);
                margin-bottom: 0.35rem;
                display: block;
            }

            .checkout-field {
                display: flex;
                flex-direction: column;
            }

            .checkout-input {
                width: 100%;
                padding: 0.85rem 1.1rem;
                border: 1.5px solid var(--border);
                border-radius: 10px;
                font-size: 0.95rem;
                font-family: var(--font-body);
                color: var(--text);
                background: var(--bg);
                outline: none;
                transition: var(--transition);
            }

            .checkout-input:focus {
                border-color: var(--accent);
                background: var(--white);
                box-shadow: 0 0 0 3px var(--accent-light);
            }

            .checkout-input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
            .checkout-field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.3rem; font-weight: 600; }
            .checkout-alert { background: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #e05555; border-radius: 10px; padding: 0.9rem 1.1rem; font-size: 0.85rem; color: #b91c1c; }
            .checkout-alert ul { margin: 0.4rem 0 0 1.2rem; }

            .checkout-input::placeholder {
                color: #bbb;
                font-weight: 300;
            }

            /* Two column row */
            .checkout-row-2 {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            /* Submit */
            .checkout-submit-btn {
                width: 100%;
                padding: 1rem;
                background: var(--primary);
                color: var(--white);
                border: none;
                border-radius: 10px;
                font-size: 0.88rem;
                font-weight: 700;
                font-family: var(--font-body);
                text-transform: uppercase;
                letter-spacing: 1.2px;
                cursor: pointer;
                transition: var(--transition);
                margin-top: 0.5rem;
            }

            .checkout-submit-btn:hover {
                background: var(--accent);
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(212, 165, 116, 0.3);
            }

            /* ======= ORDER SUMMARY ======= */
            .order-summary-card {
                position: sticky;
                top: 2rem;
            }

            .cart-item {
                display: flex;
                gap: 1rem;
                align-items: center;
                padding: 1rem 0;
                border-bottom: 1px solid var(--border);
            }

            .cart-item:last-of-type {
                border-bottom: none;
            }

            .cart-item img {
                width: 62px;
                height: 62px;
                object-fit: cover;
                border-radius: 10px;
                border: 1.5px solid var(--border);
                flex-shrink: 0;
            }

            .cart-item-info {
                flex: 1;
            }

            .cart-item-name {
                font-size: 0.92rem;
                font-weight: 700;
                color: var(--primary);
                margin-bottom: 0.25rem;
            }

            .cart-item-meta {
                font-size: 0.82rem;
                color: var(--text-light);
                line-height: 1.6;
            }

            .cart-item-total {
                font-size: 0.95rem;
                font-weight: 700;
                color: var(--primary);
                white-space: nowrap;
            }

            /* Grand total */
            .order-grand {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 1.2rem 0 0;
                margin-top: 0.8rem;
                border-top: 2px solid var(--primary);
            }

            .order-grand-label {
                font-family: var(--font-display);
                font-size: 1.1rem;
                font-weight: 700;
                color: var(--primary);
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .order-grand-value {
                font-family: var(--font-display);
                font-size: 1.7rem;
                font-weight: 700;
                color: var(--accent);
            }

            /* ── Payment Methods ── */
            .payment-methods{display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-top:.3rem}
            .payment-option{position:relative}
            .payment-option input{position:absolute;opacity:0;pointer-events:none}
            .payment-label{display:flex;align-items:center;gap:.6rem;padding:.75rem .9rem;border:2px solid var(--border);border-radius:10px;cursor:pointer;transition:var(--transition);background:var(--bg)}
            .payment-option input:checked+.payment-label{border-color:var(--accent);background:var(--accent-light);box-shadow:0 0 0 3px rgba(212,165,116,.1)}
            .payment-label:hover{border-color:var(--accent)}
            .payment-icon{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.9rem;color:#fff;flex-shrink:0}
            .payment-info{flex:1;min-width:0}
            .payment-name{font-size:.82rem;font-weight:700;color:var(--primary);line-height:1.2}
            .payment-desc{font-size:.65rem;color:var(--text-light);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .payment-radio{width:18px;height:18px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:var(--transition)}
            .payment-radio::after{content:'';width:10px;height:10px;border-radius:50%;background:var(--accent);transform:scale(0);transition:var(--transition)}
            .payment-option input:checked+.payment-label .payment-radio{border-color:var(--accent)}
            .payment-option input:checked+.payment-label .payment-radio::after{transform:scale(1)}

            @media (max-width:600px){.payment-methods{grid-template-columns:1fr}}

            /* ======= RESPONSIVE ======= */
            @media (max-width: 900px) {
                .checkout-layout {
                    grid-template-columns: 1fr;
                }

                .order-summary-card {
                    position: static;
                }
            }

            @media (max-width: 600px) {
                .checkout-page {
                    padding: 2rem 1rem 4rem;
                }

                .checkout-heading {
                    font-size: 2rem;
                }

                .checkout-row-2 {
                    grid-template-columns: 1fr;
                }
            }

            @media (max-width: 480px) {
                .checkout-heading {
                    font-size: 1.7rem;
                }

                .checkout-card-body {
                    padding: 1.2rem;
                }

                .checkout-card-header {
                    padding: 0.9rem 1.2rem;
                }

                .cart-item img {
                    width: 52px;
                    height: 52px;
                }
            }
        </style>
    </head>

    <body>

        <div class="checkout-page">

            <h1 class="checkout-heading">Checkout</h1>

            <div class="checkout-layout">

                <!-- LEFT: FORM -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h2>Shipping &amp; Payment</h2>
                    </div>
                    <div class="checkout-card-body">
                        <form method="POST" class="checkout-form" id="checkoutForm" novalidate>
                            <input type="hidden" name="coupon_code" id="couponCodeInput" value="">
                            <?= csrf_field() ?>

                            <?php if (!empty($errors['_general'])): ?>
                                <div class="checkout-alert">
                                    <strong>⚠️ <?= h($errors['_general']) ?></strong>
                                </div>
                            <?php endif; ?>

                            <?php $field_errors = array_diff_key($errors, ['_general' => true]); ?>
                            <?php if (!empty($field_errors)): ?>
                                <div class="checkout-alert">
                                    <strong>Please fix the following:</strong>
                                    <ul><?php foreach ($field_errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
                                </div>
                            <?php endif; ?>

                            <div class="checkout-field">
                                <label class="checkout-field-label">Full Name</label>
                                <input class="checkout-input <?= isset($errors['user_name']) ? 'checkout-input-error' : '' ?>" type="text" name="user_name" placeholder="Full Name" value="<?= $old['user_name'] ?>" required>
                                <?php if (isset($errors['user_name'])): ?><span class="checkout-field-error"><?= h($errors['user_name']) ?></span><?php endif; ?>
                            </div>

                            <div class="checkout-row-2">
                                <div class="checkout-field">
                                    <label class="checkout-field-label">Email</label>
                                    <input class="checkout-input <?= isset($errors['user_email']) ? 'checkout-input-error' : '' ?>" type="email" name="user_email" placeholder="Email" value="<?= $old['user_email'] ?>" readonly title="Orders are bound to your account email">
                                    <small style="font-size:.72rem;color:var(--text-light);margin-top:.25rem;">Orders are placed on your account email (<?= h($session_email) ?>) and can't be changed at checkout.</small>
                                    <?php if (isset($errors['user_email'])): ?><span class="checkout-field-error"><?= h($errors['user_email']) ?></span><?php endif; ?>
                                </div>
                                <div class="checkout-field">
                                    <label class="checkout-field-label">Phone</label>
                                    <input class="checkout-input <?= isset($errors['user_phone']) ? 'checkout-input-error' : '' ?>" type="text" name="user_phone" placeholder="Phone" value="<?= $old['user_phone'] ?>" required>
                                    <?php if (isset($errors['user_phone'])): ?><span class="checkout-field-error"><?= h($errors['user_phone']) ?></span><?php endif; ?>
                                </div>
                            </div>

                            <div class="checkout-field">
                                <label class="checkout-field-label">House / Flat No</label>
                                <input class="checkout-input <?= isset($errors['user_address']) ? 'checkout-input-error' : '' ?>" type="text" name="user_address" placeholder="House / Flat No" value="<?= $old['user_address'] ?>" required>
                                <?php if (isset($errors['user_address'])): ?><span class="checkout-field-error"><?= h($errors['user_address']) ?></span><?php endif; ?>
                            </div>

                            <div class="checkout-field">
                                <label class="checkout-field-label">Street Address</label>
                                <input class="checkout-input <?= isset($errors['street_address']) ? 'checkout-input-error' : '' ?>" type="text" name="street_address" placeholder="Street Address" value="<?= $old['street_address'] ?>" required>
                                <?php if (isset($errors['street_address'])): ?><span class="checkout-field-error"><?= h($errors['street_address']) ?></span><?php endif; ?>
                            </div>

                            <div class="checkout-row-2">
                                <div class="checkout-field">
                                    <label class="checkout-field-label">City</label>
                                    <input class="checkout-input <?= isset($errors['city']) ? 'checkout-input-error' : '' ?>" type="text" name="city" placeholder="City" value="<?= $old['city'] ?>" required>
                                    <?php if (isset($errors['city'])): ?><span class="checkout-field-error"><?= h($errors['city']) ?></span><?php endif; ?>
                                </div>
                                <div class="checkout-field">
                                    <label class="checkout-field-label">State</label>
                                    <input class="checkout-input <?= isset($errors['state']) ? 'checkout-input-error' : '' ?>" type="text" name="state" placeholder="State" value="<?= $old['state'] ?>" required>
                                    <?php if (isset($errors['state'])): ?><span class="checkout-field-error"><?= h($errors['state']) ?></span><?php endif; ?>
                                </div>
                            </div>

                            <div class="checkout-row-2">
                                <div class="checkout-field">
                                    <label class="checkout-field-label">Zip Code</label>
                                    <input class="checkout-input <?= isset($errors['zip_code']) ? 'checkout-input-error' : '' ?>" type="text" name="zip_code" placeholder="Zip Code" value="<?= $old['zip_code'] ?>" required>
                                    <?php if (isset($errors['zip_code'])): ?><span class="checkout-field-error"><?= h($errors['zip_code']) ?></span><?php endif; ?>
                                </div>
                                <div class="checkout-field">
                                    <label class="checkout-field-label">Country</label>
                                    <input class="checkout-input <?= isset($errors['select_country']) ? 'checkout-input-error' : '' ?>" type="text" name="select_country" placeholder="Country" value="<?= $old['select_country'] ?>" required>
                                    <?php if (isset($errors['select_country'])): ?><span class="checkout-field-error"><?= h($errors['select_country']) ?></span><?php endif; ?>
                                </div>
                            </div>

                            <!-- ═══ PAYMENT METHODS ═══ -->
                            <div class="checkout-field">
                                <label class="checkout-field-label">Payment Method</label>
                                <div class="payment-methods">
                                    <div class="payment-option">
                                        <input type="radio" name="payment_method" id="pm_cod" value="cod" checked>
                                        <label for="pm_cod" class="payment-label"><span class="payment-icon" style="background:#10b981"><i class="fas fa-money-bill-wave"></i></span><span class="payment-info"><span class="payment-name">Cash on Delivery</span><span class="payment-desc">Pay when you receive</span></span><span class="payment-radio"></span></label>
                                    </div>
                                    <?php if (PAYMENTS_DEMO): ?>
                                    <div class="payment-option">
                                        <input type="radio" name="payment_method" id="pm_stripe" value="stripe">
                                        <label for="pm_stripe" class="payment-label"><span class="payment-icon" style="background:#635bff"><i class="fab fa-cc-stripe"></i></span><span class="payment-info"><span class="payment-name">Stripe</span><span class="payment-desc">Credit/Debit Card</span></span><span class="payment-radio"></span></label>
                                    </div>
                                    <div class="payment-option">
                                        <input type="radio" name="payment_method" id="pm_paypal" value="paypal">
                                        <label for="pm_paypal" class="payment-label"><span class="payment-icon" style="background:#003087"><i class="fab fa-paypal"></i></span><span class="payment-info"><span class="payment-name">PayPal</span><span class="payment-desc">International payments</span></span><span class="payment-radio"></span></label>
                                    </div>
                                    <div class="payment-option">
                                        <input type="radio" name="payment_method" id="pm_jazzcash" value="jazzcash">
                                        <label for="pm_jazzcash" class="payment-label"><span class="payment-icon" style="background:#ed1c24"><i class="fas fa-mobile-alt"></i></span><span class="payment-info"><span class="payment-name">JazzCash</span><span class="payment-desc">Mobile wallet</span></span><span class="payment-radio"></span></label>
                                    </div>
                                    <div class="payment-option">
                                        <input type="radio" name="payment_method" id="pm_easypaisa" value="easypaisa">
                                        <label for="pm_easypaisa" class="payment-label"><span class="payment-icon" style="background:#00a651"><i class="fas fa-mobile-alt"></i></span><span class="payment-info"><span class="payment-name">EasyPaisa</span><span class="payment-desc">Mobile account</span></span><span class="payment-radio"></span></label>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button type="submit" name="confirm_order" class="checkout-submit-btn" id="checkoutSubmitBtn">Place Order</button>

                        </form>
                    </div>
                </div>

                <!-- RIGHT: ORDER SUMMARY -->
                <div class="checkout-card order-summary-card">
                    <div class="checkout-card-header">
                        <h3>Your Order</h3>
                    </div>
                    <div class="checkout-card-body">

                        <?php while ($item = mysqli_fetch_assoc($cart_items)):
                            $total = $item['product_price'] * $item['product_quantity'];
                            $grand_total += $total;
                        ?>
                            <div class="cart-item">
                                <img src="<?= product_image_url($item['product_image'], $item['product_name']) ?>" alt="<?= h($item['product_name']) ?>">
                                <div class="cart-item-info">
                                    <div class="cart-item-name"><?= h($item['product_name']) ?></div>
                                    <div class="cart-item-meta">
                                        Rs. <?= number_format($item['product_price']) ?> &nbsp;×&nbsp; <?= $item['product_quantity'] ?>
                                        <?php echo product_stock_badge($item['stock_quantity'] ?? null); ?>
                                    </div>
                                </div>
                                <div class="cart-item-total">Rs. <?= number_format($total) ?></div>
                            </div>
                        <?php endwhile; ?>

                        <!-- Coupon -->
                        <div style="padding:1rem 0;border-top:1px solid var(--border);margin-top:.5rem">
                            <label style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--primary);display:block;margin-bottom:.5rem">Have a coupon?</label>
                            <div style="display:flex;gap:.5rem">
                                <input type="text" id="couponInput" placeholder="Enter code" style="flex:1;padding:.7rem 1rem;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;font-family:var(--font-body);outline:none;background:var(--bg)">
                                <button type="button" id="applyCouponBtn" style="padding:.7rem 1.2rem;background:var(--primary);color:var(--white);border:none;border-radius:8px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;cursor:pointer;font-family:var(--font-body);transition:all .3s" onclick="applyCoupon()">Apply</button>
                            </div>
                            <div id="couponMessage" style="font-size:.8rem;margin-top:.5rem"></div>
                            <div id="discountRow" style="display:none">
                                <div style="display:flex;justify-content:space-between;align-items:center;padding:.5rem 0">
                                    <span style="font-size:.85rem;color:#10b981;font-weight:600">Discount</span>
                                    <span style="font-size:.95rem;color:#10b981;font-weight:700" id="discountAmount">-Rs. 0</span>
                                </div>
                                <div id="couponValidUntil" style="display:none;font-size:.72rem;color:var(--text-light);padding-bottom:.3rem"></div>
                            </div>
                        </div>
                        <div class="order-grand">
                            <span class="order-grand-label">Grand Total</span>
                            <span class="order-grand-value">Rs. <?= number_format($grand_total) ?></span>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        <?php include "../includes/footer.php"; ?>

    <script>
        function applyCoupon() {
            const code = document.getElementById('couponInput').value.trim();
            const msg = document.getElementById('couponMessage');
            const discRow = document.getElementById('discountRow');
            const discAmt = document.getElementById('discountAmount');

            if (!code) { msg.innerHTML = '<span style="color:#ef4444">Please enter a coupon code</span>'; return; }

            msg.innerHTML = '<span style="color:#666">Applying...</span>';                            const formData = new FormData();
                            const csrfInput = document.querySelector('input[name="csrf_token"]');
                            formData.append('csrf_token', csrfInput ? csrfInput.value : '');
                            formData.append('code', code);
                        formData.append('total', '<?= $grand_total; ?>');

                        // Store in hidden field for server-side submission
                        document.getElementById('couponCodeInput').value = code;

                        fetch('../actions/apply-coupon.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        msg.innerHTML = '<span style="color:#10b981">✓ ' + data.message + '</span>';
                        discRow.style.display = 'block';
                        discAmt.textContent = '-Rs. ' + data.discount.toLocaleString();
                        // Show coupon validity (e.g. "Valid until 31 Dec 2026")
                        const validUntil = document.getElementById('couponValidUntil');
                        if (validUntil) {
                            if (data.valid_until) {
                                validUntil.textContent = 'Valid until ' + data.valid_until;
                                validUntil.style.display = 'block';
                            } else {
                                validUntil.style.display = 'none';
                            }
                        }
                        // Update grand total
                        document.querySelector('.order-grand-value').textContent = 'Rs. ' + data.new_total.toLocaleString();
                    } else {
                        msg.innerHTML = '<span style="color:#ef4444">✕ ' + data.message + '</span>';
                        discRow.style.display = 'none';
                        const validUntil = document.getElementById('couponValidUntil');
                        if (validUntil) validUntil.style.display = 'none';
                    }
                })
                .catch(() => {
                    msg.innerHTML = '<span style="color:#ef4444">Error applying coupon. Try again.</span>';
                });
        }

        // Enter key support
        document.getElementById('couponInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); }
        });

        // Update button text on payment method change
        document.querySelectorAll('input[name="payment_method"]').forEach(function(el) {
            el.addEventListener('change', function() {
                const btn = document.getElementById('checkoutSubmitBtn');
                const selected = document.querySelector('input[name="payment_method"]:checked');
                btn.textContent = (selected && selected.value !== 'cod') ? 'Proceed to Payment' : 'Place Order';
            });
        });
    </script>

    </body>

    </html>