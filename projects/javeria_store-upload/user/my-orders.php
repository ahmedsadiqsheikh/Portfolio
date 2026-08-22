<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email'] ?? '';

$orders = prepared_query("SELECT * FROM orders WHERE user_email=? ORDER BY order_id DESC", [$email]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Javeria Store</title>
    <?php include "../includes/links.php"; ?>
    <style>
        :root {
            --color-primary:    #1a1a1a;
            --color-secondary:  #f8f8f8;
            --color-accent:     #d4a574;
            --color-white:      #ffffff;
            --color-text:       #2c2c2c;
            --color-text-light: #666666;
            --color-border:     #e8e8e8;
            --color-success:    #10b981;
            --color-warning:    #f59e0b;
            --color-danger:     #ef4444;
            --color-info:       #3b82f6;
            --font-display:     'Cormorant Garamond', serif;
            --font-body:        'Lato', sans-serif;
            --transition:       all 0.3s ease;
            --shadow-soft:      0 2px 20px rgba(0,0,0,0.06);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-body);
            background: var(--color-secondary);
            color: var(--color-text);
        }

        .orders-page {
            min-height: 80vh;
            padding: 4rem 1.5rem;
        }

        .orders-container {
            max-width: 860px;
            margin: 0 auto;
        }

        .orders-page-title {
            font-family: var(--font-display);
            font-size: 3rem;
            font-weight: 600;
            color: var(--color-primary);
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .orders-page-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 3px;
            background: var(--color-accent);
            margin: 12px auto 0;
            border-radius: 2px;
        }

        .orders-subtitle {
            text-align: center;
            color: var(--color-text-light);
            font-size: 0.95rem;
            margin: 1rem 0 2.5rem;
        }

        .orders-subtitle a { color: var(--color-accent); text-decoration: none; font-weight: 600; }
        .orders-subtitle a:hover { text-decoration: underline; }

        .order-card {
            background: var(--color-white);
            border-radius: 16px;
            box-shadow: var(--shadow-soft);
            margin-bottom: 1.4rem;
            overflow: hidden;
            transition: var(--transition);
        }

        .order-card:hover {
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .order-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.8rem;
            padding: 1.2rem 1.6rem;
            border-bottom: 1px solid var(--color-border);
        }

        .order-id {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--color-primary);
        }

        .order-date {
            font-size: 0.82rem;
            color: var(--color-text-light);
        }

        .status-badge {
            padding: 0.35rem 0.9rem;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending    { background: rgba(245,158,11,0.1);  color: var(--color-warning); }
        .status-processing { background: rgba(59,130,246,0.1);  color: var(--color-info); }
        .status-shipped    { background: rgba(212,165,116,0.15); color: var(--color-accent); }
        .status-delivered  { background: rgba(16,185,129,0.1);  color: var(--color-success); }
        .status-cancelled  { background: rgba(239,68,68,0.1);   color: var(--color-danger); }

        .order-card-body {
            padding: 1.1rem 1.6rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .order-meta {
            font-size: 0.88rem;
            color: var(--color-text-light);
        }        .order-total { font-family: var(--font-display); font-size: 1.5rem; font-weight: 700; color: var(--color-accent); }

        /* Invoice button */
        .order-invoice-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.6rem 1.2rem;
            background: var(--color-primary);
            color: var(--color-white);
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-decoration: none;
            transition: var(--transition);
        }

        .order-invoice-btn:hover {
            background: var(--color-accent);
            transform: translateY(-2px);
        }

        /* Items (expandable) */
        .order-items {
            border-top: 1px solid var(--color-border);
            background: var(--color-secondary);
        }

        .order-items summary {
            padding: 0.85rem 1.6rem;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--color-text);
            cursor: pointer;
            list-style: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .order-items summary:hover { color: var(--color-accent); }
        .order-items summary::-webkit-details-marker { display: none; }
        .order-items summary::marker { content: none; }
        .order-items summary::after { content: '▾'; margin-left: auto; color: var(--color-accent); }
        .order-items[open] summary::after { content: '▴'; }

        .order-items-inner { padding: 0.6rem 1.6rem 1.4rem; }

        .order-item-row {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.7rem 0;
            border-bottom: 1px dashed var(--color-border);
        }

        .order-item-row:last-child { border-bottom: none; }

        .order-item-img {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--color-border);
            flex-shrink: 0;
        }

        .order-item-name { flex: 1; font-size: 0.92rem; font-weight: 600; color: var(--color-primary); }

        .order-item-qty { font-size: 0.82rem; color: var(--color-text-light); }

        .order-item-price { font-family: var(--font-display); font-size: 1rem; font-weight: 700; color: var(--color-accent); white-space: nowrap; }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--color-white);
            border-radius: 16px;
            box-shadow: var(--shadow-soft);
        }

        .empty-state i { font-size: 3rem; color: var(--color-border); margin-bottom: 1rem; display: block; }

        .empty-state h3 { font-family: var(--font-display); font-size: 1.6rem; color: var(--color-primary); margin-bottom: 0.5rem; }

        .empty-state p { color: var(--color-text-light); margin-bottom: 1.5rem; }

        .empty-state a {
            display: inline-block;
            padding: 0.8rem 2rem;
            background: var(--color-primary);
            color: var(--color-white);
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: var(--transition);
        }

        /* ── Status timeline ── */
        .order-timeline {
            padding: 1.1rem 1.6rem 0.4rem;
            border-top: 1px solid var(--color-border);
        }

        .order-timeline-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--color-text-light);
            margin-bottom: 0.9rem;
        }

        .status-timeline { display: flex; flex-direction: column; }

        .st-item {
            position: relative;
            padding: 0 0 1.1rem 1.8rem;
            border-left: 2px solid var(--color-border);
            margin-left: 6px;
        }

        .st-item:last-child { border-left-color: transparent; padding-bottom: 0; }

        .st-dot {
            position: absolute;
            left: -8px;
            top: 2px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--color-border);
            border: 3px solid var(--color-white);
            box-shadow: 0 0 0 2px var(--color-border);
        }

        .st-item.current .st-dot {
            background: var(--color-accent);
            box-shadow: 0 0 0 2px var(--color-accent);
        }

        .st-label {
            display: block;
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--color-primary);
        }

        .st-item.current .st-label { color: var(--color-accent); }

        .st-at { font-size: 0.78rem; color: var(--color-text-light); }

        .empty-state a:hover { background: var(--color-accent); transform: translateY(-2px); }

        @media (max-width: 768px) {
            .orders-page { padding: 3rem 1rem; }
            .orders-page-title { font-size: 2.2rem; }
        }
    </style>
</head>
<body>

    <?php
    $root_path = "../";
    $seo_title  = 'My Orders - Javeria Store';
    $seo_desc   = 'Track your orders at Javeria Store.';
    $seo_type   = 'website';
    $seo_schema = 'webpage';
    $seo_robots = 'noindex, nofollow';
    include "../includes/nav.php";
    ?>

    <div class="orders-page">
        <div class="orders-container">

            <h1 class="orders-page-title">My Orders</h1>
            <p class="orders-subtitle"><a href="profile.php">← Back to My Profile</a></p>

            <?php if ($orders && mysqli_num_rows($orders) > 0): ?>

                <?php while ($order = mysqli_fetch_assoc($orders)): ?>
                    <div class="order-card">

                        <div class="order-card-header">
                            <div>
                                <div class="order-id">#ORD-<?= h($order['order_id']); ?></div>
                                <div class="order-date"><?= h(date('d M Y, h:i A', strtotime($order['order_date']))); ?></div>
                            </div>
                            <span class="status-badge status-<?= h(strtolower($order['status'])); ?>">
                                <?= h(ucfirst($order['status'])); ?>
                            </span>
                        </div>

                        <div class="order-card-body">
                            <div class="order-meta">
                                <?= h($order['city']); ?>, <?= h($order['select_country']); ?><br>
                                <?= h(ucfirst($order['payment_method'])); ?> · <?= h($order['payment_status']); ?>
                            </div>
                            <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
                                <div class="order-total">Rs. <?= h(number_format($order['total_amount'])); ?></div>
                                <a class="order-invoice-btn" href="../invoice.php?id=<?= (int)$order['order_id']; ?>" title="Download invoice PDF">
                                    <i class="fas fa-file-pdf"></i> Invoice
                                </a>
                            </div>
                        </div>

                        <?php $order_history = order_status_history_get($order); ?>
                        <?php if (!empty($order_history)): ?>
                            <div class="order-timeline">
                                <div class="order-timeline-title">Status Timeline</div>
                                <?= order_status_timeline_html($order_history); ?>
                            </div>
                        <?php endif; ?>

                        <details class="order-items">
                            <summary>View items</summary>
                            <div class="order-items-inner">
                                <?php
                                $items = prepared_query("SELECT * FROM order_items WHERE order_id=?", [(int)$order['order_id']]);
                                if ($items) {
                                    while ($item = mysqli_fetch_assoc($items)) {
                                        $line_total = $item['product_price'] * $item['product_quantity'];
                                ?>
                                    <div class="order-item-row">
                                        <img class="order-item-img" src="<?= product_image_url($item['product_image'], $item['product_name']); ?>" alt="<?= h($item['product_name']); ?>">
                                        <div class="order-item-name"><?= h($item['product_name']); ?></div>
                                        <div class="order-item-qty">× <?= h($item['product_quantity']); ?></div>
                                        <div class="order-item-price">Rs. <?= h(number_format($line_total)); ?></div>
                                    </div>
                                <?php
                                    }
                                }
                                ?>
                            </div>
                        </details>

                    </div>
                <?php endwhile; ?>

            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    <h3>No orders yet</h3>
                    <p>When you place an order, it will show up here so you can track its status.</p>
                    <a href="../shop/all.php">Start Shopping</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <?php include "../includes/footer.php"; ?>

</body>
</html>
