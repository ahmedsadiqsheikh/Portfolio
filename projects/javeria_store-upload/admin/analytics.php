<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
include "../config/connect.php";

// Manual refresh — bust the 5-minute cache and reload fresh data
if (isset($_GET['refresh'])) {
    cache_delete('admin_analytics_data');
    header("Location: analytics.php");
    exit;
}

// ═══════════════════════════════════════════════════
// ANALYTICS DATA — consolidated GROUP BY queries, cached 5 min
// (was ~34 per-request queries; now ~8 cached)
// ═══════════════════════════════════════════════════
$analytics_data = cache_get('admin_analytics_data');
if ($analytics_data === null) {
    // 1. MONTHLY SALES (12 months) — single GROUP BY
    $ms_labels = []; $ms_data = []; $ms_orders = [];
    $rev_by_month = [];
    $ms_q = prepared_query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COALESCE(SUM(total_amount),0) AS rev, COUNT(*) AS ord FROM orders GROUP BY ym");
    if ($ms_q) {
        while ($r = mysqli_fetch_assoc($ms_q)) $rev_by_month[$r['ym']] = $r;
    }
    for ($i = 11; $i >= 0; $i--) {
        $m = date('Y-m', strtotime("-$i months"));
        $ms_labels[] = date('M Y', strtotime("-$i months"));
        $d = $rev_by_month[$m] ?? ['rev' => 0, 'ord' => 0];
        $ms_data[] = (float)$d['rev'];
        $ms_orders[] = (int)$d['ord'];
    }

    // 2. REVENUE OVERVIEW
    $total_revenue = array_sum($ms_data);
    $this_month_rev = count($ms_data) > 0 ? $ms_data[count($ms_data)-1] : 0;
    $prev_month_rev = count($ms_data) > 1 ? $ms_data[count($ms_data)-2] : 0;
    $rev_change = $prev_month_rev > 0 ? round((($this_month_rev - $prev_month_rev) / $prev_month_rev) * 100, 1) : 0;

    // 3. ORDERS - Weekly breakdown (last 4 weeks) — single GROUP BY by day
    $weekly_labels = []; $weekly_data = [];
    $week_start = date('Y-m-d', strtotime('-3 weeks monday'));
    $day_counts = [];
    $wk_q = prepared_query("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM orders WHERE created_at >= ? GROUP BY DATE(created_at)", [$week_start]);
    if ($wk_q) {
        while ($r = mysqli_fetch_assoc($wk_q)) $day_counts[$r['d']] = (int)$r['c'];
    }
    for ($w = 3; $w >= 0; $w--) {
        $start = date('Y-m-d', strtotime("-$w weeks monday"));
        $end = date('Y-m-d', strtotime("-$w weeks sunday"));
        $weekly_labels[] = "Week " . (4 - $w);
        $cnt = 0;
        foreach ($day_counts as $d => $c) {
            if ($d >= $start && $d <= $end) $cnt += $c;
        }
        $weekly_data[] = $cnt;
    }

    // 4. VISITOR ENGAGEMENT — 3 GROUP BY queries (was 18)
    $total_subscribers = 0; $total_messages = 0; $total_reviews_all = 0;
    $sub_by_month = []; $msg_by_month = []; $rv_by_month = [];
    $q1 = prepared_query("SELECT DATE_FORMAT(subscribed_at,'%Y-%m') AS ym, COUNT(*) AS c FROM newsletter_subscribers GROUP BY ym");
    if ($q1) { while ($r = mysqli_fetch_assoc($q1)) { $sub_by_month[$r['ym']] = (int)$r['c']; $total_subscribers += (int)$r['c']; } }
    $q2 = prepared_query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COUNT(*) AS c FROM contact_messages GROUP BY ym");
    if ($q2) { while ($r = mysqli_fetch_assoc($q2)) { $msg_by_month[$r['ym']] = (int)$r['c']; $total_messages += (int)$r['c']; } }
    $q3 = prepared_query("SELECT DATE_FORMAT(review_date,'%Y-%m') AS ym, COUNT(*) AS c FROM reviews GROUP BY ym");
    if ($q3) { while ($r = mysqli_fetch_assoc($q3)) { $rv_by_month[$r['ym']] = (int)$r['c']; $total_reviews_all += (int)$r['c']; } }

    $eng_labels = []; $eng_data = [];
    for ($i = 5; $i >= 0; $i--) {
        $m = date('Y-m', strtotime("-$i months"));
        $eng_labels[] = date('M', strtotime("-$i months"));
        $eng_data[] = (int)($sub_by_month[$m] ?? 0) + (int)($msg_by_month[$m] ?? 0) + (int)($rv_by_month[$m] ?? 0);
    }

    // 5. TOP PRODUCTS (single query reused for chart + table)
    $tp_data = [];
    $tp_q = prepared_query("SELECT oi.product_name, SUM(oi.product_quantity) AS qty, SUM(oi.product_price * oi.product_quantity) AS total FROM order_items oi GROUP BY oi.product_name ORDER BY qty DESC LIMIT 8");
    if ($tp_q) { while ($r = mysqli_fetch_assoc($tp_q)) $tp_data[] = $r; }
    $tp_names = []; $tp_qty = [];
    foreach ($tp_data as $tp) {
        $tp_names[] = strlen($tp['product_name']) > 20 ? substr($tp['product_name'], 0, 20) . '...' : $tp['product_name'];
        $tp_qty[] = (int)$tp['qty'];
    }

    // 6. BEST CUSTOMERS (single query reused for chart + table)
    $bc_data = [];
    $bc_q = prepared_query("SELECT user_name, user_email, COUNT(*) AS ord_count, SUM(total_amount) AS total_spent FROM orders GROUP BY user_email ORDER BY total_spent DESC LIMIT 6");
    if ($bc_q) { while ($r = mysqli_fetch_assoc($bc_q)) $bc_data[] = $r; }
    $bc_names = []; $bc_spent = [];
    foreach ($bc_data as $bc) {
        $bc_names[] = $bc['user_name'];
        $bc_spent[] = (float)$bc['total_spent'];
    }

    // ── Totals ──
    $total_orders_all = 0; $total_customers = 0; $total_products_all = 0; $avg_rating = 0;
    $t1 = mysqli_fetch_assoc(prepared_query("SELECT COUNT(*) AS c FROM orders"));
    $total_orders_all = (int)($t1['c'] ?? 0);
    $t2 = mysqli_fetch_assoc(prepared_query("SELECT COUNT(*) AS c FROM user_data"));
    $total_customers = (int)($t2['c'] ?? 0);
    $t3 = mysqli_fetch_assoc(prepared_query("SELECT COUNT(*) AS c FROM products"));
    $total_products_all = (int)($t3['c'] ?? 0);
    $t4 = mysqli_fetch_assoc(prepared_query("SELECT COALESCE(ROUND(AVG(rating),1),0) AS avg FROM reviews"));
    $avg_rating = $t4['avg'] ?? 0;

    $analytics_data = compact('ms_labels','ms_data','ms_orders','total_revenue','rev_change','weekly_labels','weekly_data','total_subscribers','total_messages','total_reviews_all','eng_labels','eng_data','tp_data','tp_names','tp_qty','bc_data','bc_names','bc_spent','total_orders_all','total_customers','total_products_all','avg_rating');
    cache_set('admin_analytics_data', $analytics_data, 300);
}
extract($analytics_data);

// Empty-data flags (drive empty states + chart guards)
$has_monthly   = array_sum($ms_data) > 0;
$has_revenue   = array_sum(array_slice($ms_data, -6)) > 0;
$has_orders    = array_sum($weekly_data) > 0;
$has_visitors  = array_sum($eng_data) > 0;
$has_products  = count($tp_data) > 0;
$has_customers = count($bc_data) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Analytics - Javeria Store Admin</title>
<?php include "../includes/links.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f4f2ef;--t:#2c2c2c;--tl:#888;--br:#e8e4e0;--s:#10b981;--i:#3b82f6;--d:#ef4444;--pu:#8b5cf6;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif;--tr:all .3s}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t)}
.dash{display:flex;min-height:100vh}
.dash-main{flex:1;margin-left:260px;padding:2rem;transition:var(--tr)}
.page-hd{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--p);margin-bottom:2rem;position:relative;padding-bottom:.75rem}
.page-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.page-sub{color:var(--tl);margin-top:.3rem;margin-bottom:0;font-size:.85rem}
.page-actions{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:2rem}
.cache-hint{font-size:.72rem;color:var(--tl);display:inline-flex;align-items:center;gap:.4rem}
.refresh-btn{display:inline-flex;align-items:center;gap:.5rem;padding:.6rem 1.3rem;background:var(--p);color:var(--w);border:none;border-radius:8px;font-family:var(--fb);font-size:.8rem;font-weight:600;cursor:pointer;transition:var(--tr);text-decoration:none}
.refresh-btn:hover{background:var(--a);transform:translateY(-2px);box-shadow:0 6px 20px rgba(212,165,116,.35)}
.refresh-btn i{transition:transform .6s}
.refresh-btn:hover i{transform:rotate(180deg)}
.page-loading{position:fixed;inset:0;background:rgba(244,242,239,.92);backdrop-filter:blur(3px);z-index:9999;display:none;align-items:center;justify-content:center}
.page-loading.show{display:flex}
.pl-box{text-align:center;background:var(--w);padding:2.2rem 3rem;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.12);border:1px solid var(--br)}
.pl-spinner{width:42px;height:42px;margin:0 auto 1rem;border:3px solid var(--br);border-top-color:var(--a);border-radius:50%;animation:clSpin .7s linear infinite}
.pl-box span{font-family:var(--fb);font-size:.85rem;color:var(--tl);font-weight:600}
@keyframes clSpin{to{transform:rotate(360deg)}}
.chart-wrap canvas,.chart-wrap-sm canvas{opacity:0;transition:opacity .6s ease}
.chart-wrap.ready canvas,.chart-wrap-sm.ready canvas{opacity:1}
.chart-loading{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.7rem;background:var(--w);border-radius:12px;z-index:2;font-family:var(--fb);font-size:.8rem;color:var(--tl)}
.chart-loading .cl-spinner{width:34px;height:34px;border:3px solid var(--br);border-top-color:var(--a);border-radius:50%;animation:clSpin .7s linear infinite}
.chart-wrap.ready .chart-loading,.chart-wrap-sm.ready .chart-loading{display:none}
.chart-empty{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.5rem;text-align:center;color:var(--tl);background:var(--w);border-radius:12px;padding:1.5rem}
.chart-empty i{font-size:2.6rem;opacity:.35;margin-bottom:.4rem}
.chart-empty h4{font-family:var(--fd);font-size:1.1rem;font-weight:700;color:var(--t)}
.chart-empty p{font-size:.8rem;max-width:260px;line-height:1.5}
.empty-table{text-align:center;padding:2.5rem 1rem;color:var(--tl);font-family:var(--fb)}
.empty-table i{font-size:2.2rem;opacity:.35;display:block;margin-bottom:.6rem}
.empty-table strong{display:block;color:var(--t);font-size:.95rem;margin-bottom:.2rem}
.empty-table span{font-size:.8rem}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:1.2rem;margin-bottom:2rem}
.stat-card{background:var(--w);border-radius:14px;padding:1.3rem 1.6rem;border:1px solid var(--br);border-left:4px solid;transition:var(--tr);position:relative;overflow:hidden}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(0,0,0,.08)}
.stat-card:nth-child(1){border-left-color:var(--s)}
.stat-card:nth-child(2){border-left-color:var(--i)}
.stat-card:nth-child(3){border-left-color:var(--a)}
.stat-card:nth-child(4){border-left-color:var(--pu)}
.stat-label{font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--tl);margin-bottom:.25rem}
.stat-value{font-family:var(--fd);font-size:1.8rem;font-weight:700;color:var(--p);line-height:1.1}
.stat-sub{font-size:.75rem;color:var(--tl);margin-top:.2rem}
.stat-sub .up{color:var(--s);font-weight:600}
.stat-sub .down{color:var(--d);font-weight:600}
.stat-icon-bg{position:absolute;right:-5px;bottom:-5px;font-size:4rem;opacity:.06;color:var(--p)}
.charts-row{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;margin-bottom:1.2rem}
.chart-card{background:var(--w);border-radius:14px;padding:1.5rem 1.6rem;border:1px solid var(--br);box-shadow:0 2px 12px rgba(0,0,0,.03)}
.chart-card-hd{font-family:var(--fd);font-size:1.15rem;font-weight:700;color:var(--p);margin-bottom:.3rem}
.chart-card-sub{font-size:.72rem;color:var(--tl);margin-bottom:1rem}
.chart-wrap{position:relative;height:280px}
.chart-wrap-sm{position:relative;height:240px}
.table-wrap{overflow-x:auto;margin-top:.5rem}
.rank-table{width:100%;border-collapse:collapse}
.rank-table th{background:var(--p);color:var(--w);padding:.65rem 1rem;text-align:left;font-size:.7rem;text-transform:uppercase;letter-spacing:.5px}
.rank-table td{padding:.65rem 1rem;border-bottom:1px solid var(--br);font-size:.84rem}
.rank-table tbody tr{transition:var(--tr)}
.rank-table tbody tr:hover{background:#fdf8f4}
.rank-badge{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;font-size:.7rem;font-weight:700}.r1{background:#ffd700;color:#1a1a1a}.r2{background:#c0c0c0;color:#1a1a1a}.r3{background:#cd7f32;color:#fff}.r{background:var(--b);color:var(--tl)}
.avatar-s{width:30px;height:30px;border-radius:50%;background:var(--a);color:var(--w);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.7rem;flex-shrink:0}
@media(max-width:992px){.dash-main{margin-left:0;padding:5rem 1rem 1rem}.stats-row{grid-template-columns:repeat(2,1fr)}.charts-row{grid-template-columns:1fr}}
@media(max-width:576px){.stats-row{grid-template-columns:1fr}}
</style>
</head><body>
<div class="dash">
<?php include "../includes/sidebar.php"; ?>
<main class="dash-main">
<div class="page-actions">
    <div>
        <h1 class="page-hd" style="margin-bottom:0">Analytics Dashboard</h1>
        <p class="page-sub">Complete overview of your store's performance with 6 interactive charts</p>
    </div>
    <div style="display:flex;align-items:center;gap:.8rem;flex-wrap:wrap">
        <span class="cache-hint"><i class="fas fa-clock"></i> Auto-refreshes every 5 min</span>
        <button class="refresh-btn" type="button" onclick="refreshData()"><i class="fas fa-sync-alt"></i> Refresh Data</button>
    </div>
</div>
<div class="page-loading" id="pageLoading"><div class="pl-box"><div class="pl-spinner"></div><span>Refreshing analytics…</span></div></div>

<!-- Stats -->
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon-bg">💰</div>
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">Rs. <?= number_format($total_revenue); ?></div>
        <div class="stat-sub"><?php if ($rev_change > 0): ?><span class="up">↑ <?= $rev_change; ?>%</span> vs last month<?php elseif ($rev_change < 0): ?><span class="down">↓ <?= abs($rev_change); ?>%</span> vs last month<?php else: ?>No change<?php endif; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon-bg">📦</div>
        <div class="stat-label">Total Orders</div>
        <div class="stat-value"><?= $total_orders_all; ?></div>
        <div class="stat-sub"><?= $total_products_all; ?> products available</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon-bg">👥</div>
        <div class="stat-label">Total Customers</div>
        <div class="stat-value"><?= $total_customers; ?></div>
        <div class="stat-sub">Registered users</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon-bg">⭐</div>
        <div class="stat-label">Avg Rating</div>
        <div class="stat-value"><?= number_format($avg_rating, 1); ?></div>
        <div class="stat-sub"><?= $total_reviews_all; ?> reviews submitted</div>
    </div>
</div>

<!-- Chart Row 1: Monthly Sales + Revenue -->
<div class="charts-row">
    <div class="chart-card">
        <h2 class="chart-card-hd">📈 Monthly Sales</h2>
        <p class="chart-card-sub">Revenue trend over the last 12 months</p>
        <div class="chart-wrap">
            <?php if ($has_monthly): ?>
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="monthlySalesChart"></canvas>
            <?php else: ?>
            <div class="chart-empty"><i class="fas fa-chart-line"></i><h4>No sales yet</h4><p>Monthly revenue will appear here once customers place their first orders.</p></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="chart-card">
        <h2 class="chart-card-hd">💰 Revenue Overview</h2>
        <p class="chart-card-sub">Last 6 months revenue breakdown</p>
        <div class="chart-wrap">
            <?php if ($has_revenue): ?>
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="revenueChart"></canvas>
            <?php else: ?>
            <div class="chart-empty"><i class="fas fa-chart-pie"></i><h4>No revenue data</h4><p>The last 6 months revenue breakdown will appear here.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Chart Row 2: Orders Trend + Visitors -->
<div class="charts-row">
    <div class="chart-card">
        <h2 class="chart-card-hd">📦 Orders Trend</h2>
        <p class="chart-card-sub">Weekly order volume for the last 4 weeks</p>
        <div class="chart-wrap">
            <?php if ($has_orders): ?>
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="ordersChart"></canvas>
            <?php else: ?>
            <div class="chart-empty"><i class="fas fa-box-open"></i><h4>No orders yet</h4><p>Weekly order volume will appear here once orders start coming in.</p></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="chart-card">
        <h2 class="chart-card-hd">👁️ Visitor Engagement</h2>
        <p class="chart-card-sub">Monthly engagement (subscribers + messages + reviews)</p>
        <div class="chart-wrap">
            <?php if ($has_visitors): ?>
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="visitorsChart"></canvas>
            <?php else: ?>
            <div class="chart-empty"><i class="fas fa-users"></i><h4>No engagement yet</h4><p>Subscribers, messages and reviews will be tracked here.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Chart Row 3: Top Products + Best Customers -->
<div class="charts-row">
    <div class="chart-card">
        <h2 class="chart-card-hd">🏆 Top Products</h2>
        <p class="chart-card-sub">Best selling products by quantity sold</p>
        <?php if ($has_products): ?>
        <div class="chart-wrap chart-wrap-sm" style="height:<?= max(240, count($tp_names) * 35); ?>px">
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="topProductsChart"></canvas>
        </div>
        <div style="margin-top:.8rem">
            <table class="rank-table">
                <thead><tr><th>#</th><th>Product</th><th>Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php $r = 1; foreach ($tp_data as $tp): ?>
                    <tr>
                        <td><span class="rank-badge <?= $r <= 3 ? 'r'.$r : 'r'; ?>"><?= $r; ?></span></td>
                        <td><strong><?= h($tp['product_name']); ?></strong></td>
                        <td><?= $tp['qty']; ?></td>
                        <td>Rs. <?= number_format($tp['total']); ?></td>
                    </tr>
                    <?php $r++; endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-table"><i class="fas fa-trophy"></i><strong>No product sales yet</strong><span>Best sellers will appear here once customers start buying.</span></div>
        <?php endif; ?>
    </div>
    <div class="chart-card">
        <h2 class="chart-card-hd">👑 Best Customers</h2>
        <p class="chart-card-sub">Top spending customers by total order value</p>
        <?php if ($has_customers): ?>
        <div class="chart-wrap chart-wrap-sm" style="height:<?= max(240, count($bc_names) * 40); ?>px">
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="customersChart"></canvas>
        </div>
        <div style="margin-top:.8rem">
            <table class="rank-table">
                <thead><tr><th>Customer</th><th>Orders</th><th>Total Spent</th></tr></thead>
                <tbody>
                    <?php foreach ($bc_data as $bc): ?>
                    <tr>
                        <td><div style="display:flex;align-items:center;gap:.5rem"><div class="avatar-s"><?= strtoupper(substr($bc['user_name'], 0, 1)); ?></div><strong><?= h($bc['user_name']); ?></strong></div></td>
                        <td><?= $bc['ord_count']; ?></td>
                        <td><strong>Rs. <?= number_format($bc['total_spent']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-table"><i class="fas fa-crown"></i><strong>No customers yet</strong><span>Your best customers will appear here after their first orders.</span></div>
        <?php endif; ?>
    </div>
</div>

</main>
</div>

<script>
// Mark a chart as rendered: fades in the canvas and hides its loading overlay.
function chartReady(id) {
    const wrap = document.getElementById(id).closest('.chart-wrap');
    if (!wrap) return;
    wrap.classList.add('ready');
    const ld = wrap.querySelector('.chart-loading');
    if (ld) ld.style.display = 'none';
}

// Refresh button → show loading overlay, then bust the cache and reload.
function refreshData() {
    const ov = document.getElementById('pageLoading');
    if (ov) ov.classList.add('show');
    setTimeout(() => { window.location.href = 'analytics.php?refresh=1'; }, 300);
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

// Monthly Sales Chart
const msEl = document.getElementById('monthlySalesChart');
if (msEl && typeof Chart !== 'undefined') {
new Chart(msEl.getContext('2d'), {
    type: 'line',
    data: {
        labels: <?= json_encode($ms_labels); ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            data: <?= json_encode($ms_data); ?>,
            borderColor: '#d4a574',
            backgroundColor: 'rgba(212,165,116,0.12)',
            fill: true, tension: .4,
            pointBackgroundColor: '#d4a574',
            pointBorderColor: '#fff',
            pointBorderWidth: 2, pointRadius: 5, pointHoverRadius: 7,
            borderWidth: 3
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => 'Rs. ' + ctx.parsed.y.toLocaleString() } } },
        scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.04)' }, ticks: { callback: v => 'Rs. ' + v.toLocaleString() } },
            x: { grid: { display: false } }
        }
    }
});
chartReady('monthlySalesChart');
}

// Revenue Doughnut
const revEl = document.getElementById('revenueChart');
if (revEl && typeof Chart !== 'undefined') {
new Chart(revEl.getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_slice($ms_labels, -6)); ?>,
        datasets: [{ data: <?= json_encode(array_slice($ms_data, -6)); ?>, backgroundColor: ['#10b981','#3b82f6','#d4a574','#f59e0b','#8b5cf6','#ef4444'], borderWidth: 0 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false, cutout: '65%',
        plugins: {
            legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 11 } } },
            tooltip: { callbacks: { label: ctx => ctx.label + ': Rs. ' + ctx.parsed.toLocaleString() } }
        }
    }
});
chartReady('revenueChart');
}

// Orders Bar
const ordEl = document.getElementById('ordersChart');
if (ordEl && typeof Chart !== 'undefined') {
new Chart(ordEl.getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($weekly_labels); ?>,
        datasets: [{ label: 'Orders', data: <?= json_encode($weekly_data); ?>, backgroundColor: ['rgba(59,130,246,.6)','rgba(59,130,246,.7)','rgba(59,130,246,.8)','rgba(59,130,246,.9)'], borderColor: '#3b82f6', borderWidth: 2, borderRadius: 6, barThickness: 50 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
    }
});
chartReady('ordersChart');
}

// Visitors Area
const visEl = document.getElementById('visitorsChart');
if (visEl && typeof Chart !== 'undefined') {
new Chart(visEl.getContext('2d'), {
    type: 'line',
    data: {
        labels: <?= json_encode($eng_labels); ?>,
        datasets: [{ label: 'Engagements', data: <?= json_encode($eng_data); ?>, borderColor: '#8b5cf6', backgroundColor: 'rgba(139,92,246,0.1)', fill: true, tension: .4, pointBackgroundColor: '#8b5cf6', pointBorderColor: '#fff', pointBorderWidth: 2, pointRadius: 4, borderWidth: 2 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } }, x: { grid: { display: false } } }
    }
});
chartReady('visitorsChart');
}

// Top Products (Horizontal Bar)
const tpEl = document.getElementById('topProductsChart');
if (tpEl && typeof Chart !== 'undefined') {
new Chart(tpEl.getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_reverse($tp_names)); ?>,
        datasets: [{ label: 'Qty Sold', data: <?= json_encode(array_reverse($tp_qty)); ?>, backgroundColor: 'rgba(212,165,116,.7)', borderColor: '#d4a574', borderWidth: 1, borderRadius: 4 }]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { grid: { display: false } }, x: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
chartReady('topProductsChart');
}

// Best Customers (Horizontal Bar)
const bcEl = document.getElementById('customersChart');
if (bcEl && typeof Chart !== 'undefined') {
new Chart(bcEl.getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($bc_names); ?>,
        datasets: [{ label: 'Total Spent', data: <?= json_encode($bc_spent); ?>, backgroundColor: ['rgba(16,185,129,.7)','rgba(59,130,246,.7)','rgba(212,165,116,.7)','rgba(245,158,11,.7)','rgba(139,92,246,.7)','rgba(239,68,68,.7)'], borderColor: ['#10b981','#3b82f6','#d4a574','#f59e0b','#8b5cf6','#ef4444'], borderWidth: 1, borderRadius: 4 }]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { grid: { display: false } }, x: { beginAtZero: true, ticks: { callback: v => 'Rs. ' + v.toLocaleString() } } }
    }
});
chartReady('customersChart');
}
</script>
</body></html>
