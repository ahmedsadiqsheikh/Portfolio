<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include "../config/connect.php";

// Ensure the stock_quantity column exists before the low-stock query runs
ensure_product_stock_column($connect);

// Manual refresh — bust the 5-minute cache and reload fresh data
if (isset($_GET['refresh'])) {
    cache_delete('admin_dash_data');
    cache_delete('admin_dash_data_v2');
    header("Location: dashboard.php");
    exit;
}

// ═══════════════════════════════════════════════
// DATABASE QUERIES — consolidated + cached (5 min)
// ═══════════════════════════════════════════════
$dash_data = cache_get('admin_dash_data_v2') ?? cache_get('admin_dash_data');
if ($dash_data === null) {
    // 1. Core scalars — single query (was 6 separate queries)
    $stats = mysqli_fetch_assoc(prepared_query("
        SELECT
            (SELECT COALESCE(SUM(total_amount),0) FROM orders)                    AS total_revenue,
            (SELECT COUNT(*) FROM orders)                                         AS total_orders,
            (SELECT COUNT(*) FROM products)                                       AS total_products,
            (SELECT COUNT(*) FROM user_data)                                      AS total_users,
            (SELECT COUNT(*) FROM orders WHERE LOWER(status)='pending')           AS pending_orders,
            (SELECT COUNT(*) FROM contact_messages)                               AS total_messages
    ")) ?: [];

    // 2. Order status distribution — single GROUP BY
    $status_dist = [];
    $sd_q = prepared_query("SELECT LOWER(status) AS st, COUNT(*) AS c FROM orders GROUP BY LOWER(status)");
    if ($sd_q) {
        while ($r = mysqli_fetch_assoc($sd_q)) $status_dist[$r['st']] = (int)$r['c'];
    }

    // 3. Monthly revenue (last 6 months) — single GROUP BY (was a 6-query loop)
    $monthly_labels = []; $monthly_data = []; $monthly_orders = []; $monthly_customers = [];
    $rev_by_month = []; $orders_by_month = []; $customers_by_month = [];
    $mr_q = prepared_query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COALESCE(SUM(total_amount),0) AS rev FROM orders GROUP BY ym");
    if ($mr_q) {
        while ($r = mysqli_fetch_assoc($mr_q)) $rev_by_month[$r['ym']] = (float)$r['rev'];
    }
    // Customers per month = unique buyers from orders.user_email (a proxy —
    // user_data has no created_at column, so signup dates aren't available).
    $mc_q = prepared_query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COUNT(*) AS c, COUNT(DISTINCT user_email) AS cu FROM orders GROUP BY ym");
    if ($mc_q) {
        while ($r = mysqli_fetch_assoc($mc_q)) {
            $orders_by_month[$r['ym']] = (int)$r['c'];
            $customers_by_month[$r['ym']] = (int)$r['cu'];
        }
    }
    for ($i = 5; $i >= 0; $i--) {
        $m = date('Y-m', strtotime("-$i months"));
        $monthly_labels[] = date('M Y', strtotime("-$i months"));
        $monthly_data[] = $rev_by_month[$m] ?? 0;
        $monthly_orders[] = $orders_by_month[$m] ?? 0;
        $monthly_customers[] = $customers_by_month[$m] ?? 0;
    }

    // 3b. Month-over-month change % (current vs previous month; 0 when no baseline).
    // The 6-month loop always emits 6 entries, so last two indexes are safe;
    // use count()-1/count()-2 so future loop-size changes don't break this.
    $pct = function ($now, $prev) {
        if ((float)$prev > 0) return round((($now - $prev) / $prev) * 100);
        return $now > 0 ? 100 : 0;
    };
    $rev_change    = $pct($monthly_data[count($monthly_data) - 1], $monthly_data[count($monthly_data) - 2] ?? 0);
    $orders_change = $pct($monthly_orders[count($monthly_orders) - 1], $monthly_orders[count($monthly_orders) - 2] ?? 0);
    $cust_change   = $pct($monthly_customers[count($monthly_customers) - 1], $monthly_customers[count($monthly_customers) - 2] ?? 0);

    // 4. Recent orders — single query
    $recent_orders = [];
    $ro_q = prepared_query("SELECT o.order_id, o.user_name, o.total_amount, o.status, o.created_at FROM orders o ORDER BY o.order_id DESC LIMIT 8");
    if ($ro_q) {
        while ($r = mysqli_fetch_assoc($ro_q)) $recent_orders[] = $r;
    }

    // 4b. Top selling products by revenue (top 6) — feeds the Top Products chart
    $top_products = [];
    $tp_q = prepared_query("SELECT oi.product_name, SUM(oi.product_quantity) AS qty, SUM(oi.product_price * oi.product_quantity) AS total FROM order_items oi GROUP BY oi.product_name ORDER BY total DESC LIMIT 6");
    if ($tp_q) {
        while ($r = mysqli_fetch_assoc($tp_q)) $top_products[] = $r;
    }


    // 5. Inventory alerts — low stock / out of stock (NULL = not tracked, skip)
    $low_stock = [];
    $ls_q = prepared_query("SELECT product_id, product_name, stock_quantity FROM products WHERE stock_quantity IS NOT NULL AND stock_quantity <= 5 ORDER BY stock_quantity ASC, product_id DESC LIMIT 8");
    if ($ls_q) {
        while ($r = mysqli_fetch_assoc($ls_q)) $low_stock[] = $r;
    }

    $dash_data = [
        'stats'          => $stats,
        'status_dist'    => $status_dist,
        'monthly_labels' => $monthly_labels,
        'monthly_data'   => $monthly_data,
        'monthly_orders' => $monthly_orders,
        'monthly_customers' => $monthly_customers,
        'rev_change'     => $rev_change,
        'orders_change'  => $orders_change,
        'cust_change'    => $cust_change,
        'recent_orders'  => $recent_orders,
        'top_products'   => $top_products,
        'low_stock'      => $low_stock,
    ];
    cache_set('admin_dash_data_v2', $dash_data, 300);
}

$stats           = $dash_data['stats'];
$total_revenue   = $stats['total_revenue'] ?? 0;
$total_orders    = $stats['total_orders'] ?? 0;
$total_products  = $stats['total_products'] ?? 0;
$total_users     = $stats['total_users'] ?? 0;
$pending_orders  = $stats['pending_orders'] ?? 0;
$total_messages  = $stats['total_messages'] ?? 0;
$status_dist     = $dash_data['status_dist'];
$monthly_labels  = $dash_data['monthly_labels'];
$monthly_data    = $dash_data['monthly_data'];
$monthly_orders  = $dash_data['monthly_orders'] ?? [];
$monthly_customers = $dash_data['monthly_customers'] ?? [];
$rev_change      = $dash_data['rev_change'] ?? 0;
$orders_change   = $dash_data['orders_change'] ?? 0;
$cust_change     = $dash_data['cust_change'] ?? 0;
$recent_orders   = $dash_data['recent_orders'];
$top_products    = $dash_data['top_products'] ?? [];
$low_stock       = $dash_data['low_stock'] ?? [];
$monthly_labels_json = json_encode($monthly_labels);
$monthly_data_json   = json_encode($monthly_data);
$monthly_orders_json = json_encode($monthly_orders);
$monthly_customers_json = json_encode($monthly_customers);

// Top products — reverse so the biggest seller renders on top of the bar chart
$tp_names = []; $tp_rev = []; $tp_qty = [];
foreach ($top_products as $tp) {
    $tp_names[] = $tp['product_name'];
    $tp_rev[]   = (float)$tp['total'];
    $tp_qty[]   = (int)$tp['qty'];
}
$tp_names_json = json_encode(array_reverse($tp_names));
$tp_rev_json   = json_encode(array_reverse($tp_rev));
$tp_qty_json   = json_encode(array_reverse($tp_qty));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Javeria Store Admin</title>
    <?php include "../includes/links.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --primary: #1a1a1a; --accent: #d4a574; --accent-light: rgba(212,165,116,0.12);
            --white: #ffffff; --bg: #f4f2ef; --text: #2c2c2c; --text-light: #888;
            --border: #e8e4e0; --success: #10b981; --warning: #f59e0b; --danger: #ef4444; --info: #3b82f6;
            --fd: 'Cormorant Garamond', serif; --fb: 'Lato', sans-serif;
            --tr: all 0.3s ease; --sh: 0 4px 24px rgba(0,0,0,0.06);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--fb); background: var(--bg); color: var(--text); min-height: 100vh; }
        .dash { display: flex; min-height: 100vh; }
        .dash-main { flex: 1; margin-left: 260px; padding: 1.5rem; transition: var(--tr); width: 100%; }

        /* ── HEADER ── */
        .dash-header {
            background: linear-gradient(135deg, var(--primary), #2c2c2c); border-radius: 16px;
            padding: 1.8rem 2rem; margin-bottom: 1.8rem;
            display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15); position: relative; overflow: hidden;
        }
        .dash-header::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, transparent, var(--accent), transparent); }
        .dash-header-left h1 { font-family: var(--fd); font-size: 1.9rem; font-weight: 700; color: var(--white); }
        .dash-header-left p { color: rgba(255,255,255,0.55); font-size: 0.85rem; margin-top: 0.2rem; }
        .dash-header-right { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .dash-header-btn {
            display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.55rem 1.1rem; border-radius: 8px;
            background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.85); border: 1px solid rgba(255,255,255,0.12);
            font-size: 0.82rem; font-weight: 600; text-decoration: none; transition: var(--tr); cursor: pointer;
        }
        .dash-header-btn:hover { background: var(--accent); color: var(--white); border-color: var(--accent); transform: translateY(-2px); }
        .dash-header-badge { background: var(--danger); color: var(--white); font-size: 0.65rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 50px; margin-left: 0.3rem; }
        .dash-clock { color: rgba(255,255,255,0.6); font-size: 0.82rem; font-weight: 600; }

        /* ── STATS ── */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.2rem; margin-bottom: 1.8rem; }
        .stat-card {
            background: var(--white); border-radius: 14px; padding: 1.5rem 1.6rem; box-shadow: var(--sh);
            transition: var(--tr); position: relative; overflow: hidden; border: 1px solid var(--border);
        }
        .stat-card::after { content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%; }
        .stat-card:nth-child(1)::after { background: linear-gradient(180deg, #10b981, #059669); }
        .stat-card:nth-child(2)::after { background: linear-gradient(180deg, #3b82f6, #2563eb); }
        .stat-card:nth-child(3)::after { background: linear-gradient(180deg, var(--accent), #c9965d); }
        .stat-card:nth-child(4)::after { background: linear-gradient(180deg, #f59e0b, #d97706); }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 8px 40px rgba(212,165,116,0.22); }
        .stat-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.8rem; }
        .stat-label { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-light); }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
        .stat-card:nth-child(1) .stat-icon { background: rgba(16,185,129,0.1); }
        .stat-card:nth-child(2) .stat-icon { background: rgba(59,130,246,0.1); }
        .stat-card:nth-child(3) .stat-icon { background: rgba(212,165,116,0.12); }
        .stat-card:nth-child(4) .stat-icon { background: rgba(245,158,11,0.1); }
        .stat-value { font-family: var(--fd); font-size: 2rem; font-weight: 700; color: var(--primary); line-height: 1.1; margin-bottom: 0.25rem; }
        .stat-change { font-size: 0.78rem; color: var(--text-light); font-weight: 600; }
        .stat-change.up { color: var(--success); }
        .stat-change.down { color: var(--danger); }

        /* ── CHARTS ── */
        .charts-row { display: grid; grid-template-columns: 1.6fr 1fr; gap: 1.2rem; margin-bottom: 1.8rem; }
        .chart-card { background: var(--white); border-radius: 14px; padding: 1.5rem 1.6rem; box-shadow: var(--sh); border: 1px solid var(--border); }
        .chart-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .chart-card-title { font-family: var(--fd); font-size: 1.2rem; font-weight: 700; color: var(--primary); }
        .chart-card-badge { padding: 0.25rem 0.7rem; border-radius: 50px; font-size: 0.7rem; font-weight: 600; background: var(--accent-light); color: var(--accent); }
        .chart-wrap { position: relative; height: 300px; }

        /* ── RECENT ORDERS ── */
        .section-card { background: var(--white); border-radius: 14px; padding: 1.5rem 1.6rem; box-shadow: var(--sh); border: 1px solid var(--border); }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 0.5rem; }
        .data-table th { text-align: left; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-light); padding: 0.6rem 0.8rem; border-bottom: 2px solid var(--border); }
        .data-table td { padding: 0.75rem 0.8rem; border-bottom: 1px solid var(--border); font-size: 0.85rem; }
        .data-table tbody tr { transition: var(--tr); }
        .data-table tbody tr:hover { background: #fdf8f4; }
        .status-badge { padding: 0.25rem 0.7rem; border-radius: 50px; font-size: 0.72rem; font-weight: 700; text-transform: capitalize; }
        .status-pending { background: rgba(245,158,11,0.12); color: #d97706; }
        .status-processing { background: rgba(59,130,246,0.12); color: #2563eb; }
        .status-shipped { background: rgba(139,92,246,0.12); color: #7c3aed; }
        .status-delivered { background: rgba(16,185,129,0.12); color: #059669; }
        .status-cancelled { background: rgba(239,68,68,0.12); color: #dc2626; }
        .td-id { font-weight: 700; color: var(--primary); }
        .empty-note { text-align: center; color: var(--text-light); font-size: 0.85rem; padding: 1.5rem 0; }

        /* ── LOADING / EMPTY STATES ── */
        .chart-wrap canvas { opacity: 0; transition: opacity 0.5s ease; }
        .chart-wrap.ready canvas { opacity: 1; }
        .chart-loading {
            position: absolute; inset: 0; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 0.7rem;
            background: var(--white); border-radius: 12px; z-index: 2;
            font-size: 0.8rem; color: var(--text-light);
        }
        .chart-loading .cl-spinner {
            width: 34px; height: 34px; border: 3px solid var(--border);
            border-top-color: var(--accent); border-radius: 50%; animation: clSpin 0.7s linear infinite;
        }
        @keyframes clSpin { to { transform: rotate(360deg); } }
        .chart-wrap.ready .chart-loading { display: none; }
        .chart-empty {
            position: absolute; inset: 0; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 0.5rem;
            text-align: center; color: var(--text-light); background: var(--white); border-radius: 12px; padding: 1.5rem;
        }
        .chart-empty i { font-size: 2.4rem; opacity: 0.35; margin-bottom: 0.4rem; }
        .chart-empty h4 { font-family: var(--fd); font-size: 1.05rem; font-weight: 700; color: var(--text); }
        .chart-empty p { font-size: 0.78rem; max-width: 240px; line-height: 1.5; }
        .page-loading { position: fixed; inset: 0; background: rgba(244,242,239,0.92); backdrop-filter: blur(3px); z-index: 9999; display: none; align-items: center; justify-content: center; }
        .page-loading.show { display: flex; }
        .pl-box { text-align: center; background: var(--white); padding: 2.2rem 3rem; border-radius: 16px; box-shadow: var(--sh); border: 1px solid var(--border); }
        .pl-spinner { width: 42px; height: 42px; margin: 0 auto 1rem; border: 3px solid var(--border); border-top-color: var(--accent); border-radius: 50%; animation: clSpin 0.7s linear infinite; }
        .pl-box span { font-size: 0.85rem; color: var(--text-light); font-weight: 600; }
        .dash-header-btn .fa-sync-alt { transition: transform 0.6s; }
        .dash-header-btn:hover .fa-sync-alt { transform: rotate(180deg); }

        /* ── RESPONSIVE ── */
        @media (max-width: 1200px) { .charts-row { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 992px) { .dash-main { margin-left: 0; padding: 5rem 1rem 1rem; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .charts-row { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: 1fr 1fr; } .chart-wrap { height: 240px; } }
        @media (max-width: 480px) { .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="dash">
    <?php include "../includes/sidebar.php"; ?>
    <main class="dash-main">
        <div class="dash-header">
            <div class="dash-header-left">
                <h1>Dashboard</h1>
                <p>Welcome back — here's your store at a glance</p>
            </div>
            <div class="dash-header-right">
                <span class="dash-clock" id="dashClock"></span>
                <a href="dashboard.php?refresh=1" class="dash-header-btn" onclick="refreshDash(event)"><i class="fas fa-sync-alt"></i> Refresh</a>
                <div class="page-loading" id="pageLoading"><div class="pl-box"><div class="pl-spinner"></div><span>Refreshing dashboard…</span></div></div>
                <a href="orders.php" class="dash-header-btn">Orders <span class="dash-header-badge"><?= (int)$pending_orders; ?></span></a>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Revenue</span>
                    <div class="stat-icon">💰</div>
                </div>
                <div class="stat-value">Rs. <?= number_format((float)$total_revenue); ?></div>
                <div class="stat-change <?= $rev_change > 0 ? 'up' : ($rev_change < 0 ? 'down' : ''); ?>"><?= $rev_change > 0 ? '▲' : ($rev_change < 0 ? '▼' : '–'); ?> <?= $rev_change != 0 ? abs($rev_change) . '%' : 'unchanged'; ?> vs last month</div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Total Orders</span>
                    <div class="stat-icon">📦</div>
                </div>
                <div class="stat-value"><?= number_format((int)$total_orders); ?></div>
                <div class="stat-change <?= $orders_change > 0 ? 'up' : ($orders_change < 0 ? 'down' : ''); ?>"><?= $orders_change > 0 ? '▲' : ($orders_change < 0 ? '▼' : '–'); ?> <?= $orders_change != 0 ? abs($orders_change) . '%' : 'unchanged'; ?> · <?= (int)$pending_orders; ?> pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Products</span>
                    <div class="stat-icon">🏷️</div>
                </div>
                <div class="stat-value"><?= number_format((int)$total_products); ?></div>
                <div class="stat-change"><?= count($low_stock); ?> low-stock alert<?= count($low_stock) === 1 ? '' : 's'; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Customers</span>
                    <div class="stat-icon">👥</div>
                </div>
                <div class="stat-value"><?= number_format((int)$total_users); ?></div>
                <div class="stat-change <?= $cust_change > 0 ? 'up' : ($cust_change < 0 ? 'down' : ''); ?>"><?= $cust_change > 0 ? '▲' : ($cust_change < 0 ? '▼' : '–'); ?> <?= $cust_change != 0 ? abs($cust_change) . '%' : 'unchanged'; ?> · <?= (int)(count($monthly_customers) > 0 ? $monthly_customers[count($monthly_customers) - 1] : 0); ?> ordered this month</div>
            </div>
        </div>

        <div class="charts-row">
            <div class="chart-card">
                <div class="chart-card-header">
                    <span class="chart-card-title">Sales &amp; Revenue</span>
                    <span class="chart-card-badge">Last 6 months</span>
                </div>
                <div class="chart-wrap">
                    <?php if (array_sum($monthly_data) > 0 || array_sum($monthly_orders) > 0): ?>
                    <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
                    <canvas id="revenueChart"></canvas>
                    <?php else: ?>
                    <div class="chart-empty"><i class="fas fa-chart-line"></i><h4>No sales yet</h4><p>Your 6-month sales trend will appear here once orders come in.</p></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="chart-card">
                <div class="chart-card-header">
                    <span class="chart-card-title">Order Status</span>
                    <span class="chart-card-badge">Distribution</span>
                </div>
                <div class="chart-wrap">
                    <?php if (count($status_dist) > 0): ?>
                    <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
                    <canvas id="statusChart"></canvas>
                    <?php else: ?>
                    <div class="chart-empty"><i class="fas fa-chart-pie"></i><h4>No order statuses yet</h4><p>Order distribution will appear here once orders exist.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="charts-row">
            <div class="chart-card">
                <div class="chart-card-header">
                    <span class="chart-card-title">Top Selling Products</span>
                    <span class="chart-card-badge">By revenue</span>
                </div>
                <div class="chart-wrap">
                    <?php if (count($top_products) > 0): ?>
                    <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
                    <canvas id="topProductsChart"></canvas>
                    <?php else: ?>
                    <div class="chart-empty"><i class="fas fa-trophy"></i><h4>No sales yet</h4><p>Your top sellers will appear here once products start selling.</p></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="chart-card">
                <div class="chart-card-header">
                    <span class="chart-card-title">Customer Growth</span>
                    <span class="chart-card-badge">Buyers per month</span>
                </div>
                <div class="chart-wrap">
                    <?php if (array_sum($monthly_customers) > 0): ?>
                    <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
                    <canvas id="customersChart"></canvas>
                    <?php else: ?>
                    <div class="chart-empty"><i class="fas fa-user-plus"></i><h4>No customers yet</h4><p>Unique buyers per month will appear here once orders come in.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="section-card" style="border-left:4px solid var(--warning)">
            <div class="chart-card-header">
                <span class="chart-card-title">⚠️ Low Stock Alerts</span>
                <a href="products.php" class="dash-header-btn" style="background:var(--primary);color:#fff;border:none;">Manage Products</a>
            </div>
            <?php if (count($low_stock) > 0): ?>
            <div style="display:flex;flex-direction:column;gap:.6rem;margin-top:.5rem">
                <?php foreach ($low_stock as $ls): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.8rem 1rem;border:1px solid var(--border);border-radius:10px;transition:var(--tr)">
                    <div style="display:flex;align-items:center;gap:.8rem;min-width:0">
                        <span style="font-size:1.15rem"><?= (int)$ls['stock_quantity'] <= 0 ? '🚫' : '📦'; ?></span>
                        <div style="min-width:0">
                            <div style="font-weight:700;color:var(--text);font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($ls['product_name']); ?></div>
                            <div style="font-size:.75rem;color:var(--text-light)">#<?= (int)$ls['product_id']; ?></div>
                        </div>
                    </div>
                    <span class="status-badge <?= (int)$ls['stock_quantity'] <= 0 ? 'status-cancelled' : 'status-pending'; ?>" style="flex-shrink:0">
                        <?= (int)$ls['stock_quantity'] <= 0 ? 'Out of Stock' : 'Only ' . (int)$ls['stock_quantity'] . ' left'; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-note" style="display:flex;flex-direction:column;align-items:center;gap:.6rem;padding:2rem 1rem">
                <i class="fas fa-check-circle" style="font-size:2.2rem;opacity:.4;color:var(--success)"></i>
                <strong style="color:var(--text);font-family:var(--fd);font-size:1.05rem">All stocked up!</strong>
                <span style="font-size:.82rem">No low-stock or out-of-stock items right now.</span>
            </div>
            <?php endif; ?>
        </div>

        <div class="section-card" style="margin-top:1.2rem">
            <div class="chart-card-header">
                <span class="chart-card-title">Recent Orders</span>
                <a href="orders.php" class="dash-header-btn" style="background:var(--primary);color:#fff;border:none;">View All</a>
            </div>
            <?php if (count($recent_orders) > 0): ?>
            <table class="data-table">
                <thead>
                    <tr><th>Order ID</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $ro): ?>
                    <tr>
                        <td><span class="td-id">#<?= h($ro['order_id']); ?></span></td>
                        <td><?= h($ro['user_name']); ?></td>
                        <td>Rs. <?= number_format((float)$ro['total_amount']); ?></td>
                        <td><span class="status-badge status-<?= h(strtolower($ro['status'])); ?>"><?= h($ro['status']); ?></span></td>
                        <td><?= h(date('d M Y', strtotime($ro['created_at']))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-note" style="display:flex;flex-direction:column;align-items:center;gap:.6rem;padding:2.5rem 1rem">
                <i class="fas fa-box-open" style="font-size:2.4rem;opacity:.35"></i>
                <strong style="color:var(--text);font-family:var(--fd);font-size:1.15rem">No orders yet</strong>
                <span style="font-size:.82rem">Your store is waiting for its first sale! 🎉</span>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Live clock
function tickClock() {
    const el = document.getElementById('dashClock');
    if (el) el.textContent = new Date().toLocaleString('en-GB', { weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
}
tickClock();
setInterval(tickClock, 30000);

// Mark a chart as rendered: fades in the canvas and hides its loading overlay.
function chartReady(id) {
    const wrap = document.getElementById(id).closest('.chart-wrap');
    if (!wrap) return;
    wrap.classList.add('ready');
    const ld = wrap.querySelector('.chart-loading');
    if (ld) ld.style.display = 'none';
}

// Refresh link → show loading overlay, then navigate to the cache-buster.
function refreshDash(e) {
    e.preventDefault();
    const ov = document.getElementById('pageLoading');
    if (ov) ov.classList.add('show');
    setTimeout(() => { window.location.href = 'dashboard.php?refresh=1'; }, 300);
}

// Fallback: if Chart.js fails to load (CDN blocked/slow), reveal canvases
// and hide loading overlays so the page never shows a permanent spinner.
setTimeout(function () {
    document.querySelectorAll('.chart-wrap').forEach(function (wrap) {
        if (!wrap.classList.contains('ready')) {
            wrap.classList.add('ready');
            const ld = wrap.querySelector('.chart-loading');
            if (ld) ld.style.display = 'none';
        }
    });
}, 3000);

// Sales & Revenue — revenue area line (left axis) + order count bars (right axis)
const revEl = document.getElementById('revenueChart');
if (revEl && typeof Chart !== 'undefined') {
new Chart(revEl.getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= $monthly_labels_json; ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            type: 'line',
            data: <?= $monthly_data_json; ?>,
            yAxisID: 'y',
            borderColor: '#d4a574',
            backgroundColor: ctx => {
                const h = ctx.chart.chartArea ? ctx.chart.chartArea.bottom - ctx.chart.chartArea.top : ctx.chart.height;
                const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, h || 260);
                g.addColorStop(0, 'rgba(212,165,116,0.35)');
                g.addColorStop(1, 'rgba(212,165,116,0.02)');
                return g;
            },
            fill: true, tension: 0.45,
            pointBackgroundColor: '#d4a574', pointBorderColor: '#fff',
            pointBorderWidth: 2, pointRadius: 4.5, pointHoverRadius: 7,
            borderWidth: 3
        }, {
            label: 'Orders',
            type: 'bar',
            data: <?= $monthly_orders_json; ?>,
            yAxisID: 'y1',
            backgroundColor: 'rgba(26,26,26,0.55)',
            hoverBackgroundColor: '#1a1a1a',
            borderRadius: 4, barPercentage: 0.55
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: {
            legend: { position: 'bottom', labels: { padding: 14, usePointStyle: true, pointStyle: 'line', font: { size: 11 } } },
            tooltip: { callbacks: { label: ctx => ctx.dataset.label === 'Orders' ? ctx.dataset.label + ': ' + ctx.parsed.y : 'Rs. ' + ctx.parsed.y.toLocaleString() } }
        },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.04)' }, ticks: { callback: v => 'Rs. ' + v.toLocaleString() }, title: { display: true, text: 'Revenue', font: { size: 10, weight: 'bold' }, color: '#aaa' } },
            y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 }, title: { display: true, text: 'Orders', font: { size: 10, weight: 'bold' }, color: '#aaa' } },
            x: { grid: { display: false } }
        }
    }
});
chartReady('revenueChart');
}

// Top Selling Products — horizontal bar by revenue
const tpEl = document.getElementById('topProductsChart');
if (tpEl && typeof Chart !== 'undefined') {
const tpQty = <?= $tp_qty_json; ?>;
new Chart(tpEl.getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= $tp_names_json; ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            data: <?= $tp_rev_json; ?>,
            backgroundColor: 'rgba(212,165,116,0.75)',
            hoverBackgroundColor: '#d4a574',
            borderRadius: 5,
            barPercentage: 0.7
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => 'Rs. ' + ctx.parsed.x.toLocaleString() + ' (' + (tpQty[ctx.dataIndex] ?? 0) + ' sold)' } }
        },
        scales: {
            x: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.04)' }, ticks: { callback: v => v >= 1000 ? (v / 1000).toFixed(1) + 'k' : v } },
            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
chartReady('topProductsChart');
}

// Customer Growth — unique buyers per month
const cuEl = document.getElementById('customersChart');
if (cuEl && typeof Chart !== 'undefined') {
new Chart(cuEl.getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= $monthly_labels_json; ?>,
        datasets: [{
            label: 'Unique customers',
            data: <?= $monthly_customers_json; ?>,
            backgroundColor: 'rgba(59,130,246,0.65)',
            hoverBackgroundColor: '#3b82f6',
            borderRadius: 5, barPercentage: 0.55
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ctx.parsed.y + ' customer' + (ctx.parsed.y === 1 ? '' : 's') } } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.04)' }, ticks: { precision: 0 } },
            x: { grid: { display: false } }
        }
    }
});
chartReady('customersChart');
}

// Order Status doughnut
const stEl = document.getElementById('statusChart');
if (stEl && typeof Chart !== 'undefined') {
const statusDist = <?= json_encode($status_dist); ?>;
const statusColors = { 'pending': '#f59e0b', 'processing': '#3b82f6', 'shipped': '#8b5cf6', 'delivered': '#10b981', 'cancelled': '#ef4444' };
new Chart(stEl.getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: Object.keys(statusDist),
        datasets: [{
            data: Object.values(statusDist),
            backgroundColor: Object.keys(statusDist).map(k => statusColors[k] || '#999'),
            borderWidth: 0
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false, cutout: '65%',
        plugins: {
            legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 11 } } }
        }
    }
});
chartReady('statusChart');
}
</script>
</body>
</html>
