<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
include "../config/connect.php";

// Manual refresh — bust the 5-minute cache and reload fresh data
if (isset($_GET['refresh'])) {
    cache_delete('admin_reports_data');
    header("Location: reports.php");
    exit;
}

// ── Report Data — consolidated GROUP BY queries, cached 5 min ──
// (was a 12-query monthly loop per request; now ~6 queries cached)
$report_data = cache_get('admin_reports_data');
if ($report_data === null) {
    // Revenue stats — single query (was 3)
    $rev_stats = mysqli_fetch_assoc(prepared_query("SELECT
        COALESCE(SUM(total_amount),0) AS total_revenue,
        COALESCE(SUM(CASE WHEN MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) THEN total_amount END),0) AS this_month,
        COALESCE(SUM(CASE WHEN MONTH(created_at)=MONTH(NOW())-1 AND YEAR(created_at)=YEAR(NOW()) THEN total_amount END),0) AS last_month
        FROM orders")) ?: [];
    $total_revenue = $rev_stats['total_revenue'] ?? 0;
    $this_month = $rev_stats['this_month'] ?? 0;
    $last_month = $rev_stats['last_month'] ?? 0;

    // Monthly revenue (12 months) — single GROUP BY
    $monthly_labels = []; $monthly_data = [];
    $rev_by_month = [];
    $mr_q = prepared_query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COALESCE(SUM(total_amount),0) AS rev FROM orders GROUP BY ym");
    if ($mr_q) { while ($r = mysqli_fetch_assoc($mr_q)) $rev_by_month[$r['ym']] = (float)$r['rev']; }
    for ($i = 11; $i >= 0; $i--) {
        $m = date('Y-m', strtotime("-$i months"));
        $monthly_labels[] = date('M Y', strtotime("-$i months"));
        $monthly_data[] = $rev_by_month[$m] ?? 0;
    }

    // Order status distribution
    $status_dist = [];
    $sd_q = prepared_query("SELECT LOWER(status) AS st, COUNT(*) AS c FROM orders GROUP BY LOWER(status)");
    if ($sd_q) { while ($r = mysqli_fetch_assoc($sd_q)) $status_dist[$r['st']] = (int)$r['c']; }

    // Top products + category sales — arrays (was result sets)
    $top_products = [];
    $tp_q = prepared_query("SELECT oi.product_name, SUM(oi.product_quantity) AS qty, SUM(oi.product_price * oi.product_quantity) AS total FROM order_items oi GROUP BY oi.product_name ORDER BY total DESC LIMIT 8");
    if ($tp_q) { while ($r = mysqli_fetch_assoc($tp_q)) $top_products[] = $r; }

    $cat_sales = [];
    $cs_q = prepared_query("SELECT p.product_cat, COUNT(oi.item_id) AS items, SUM(oi.product_price * oi.product_quantity) AS total FROM order_items oi JOIN products p ON oi.product_id = p.product_id GROUP BY p.product_cat");
    if ($cs_q) { while ($r = mysqli_fetch_assoc($cs_q)) $cat_sales[] = $r; }

    // Product counts (was inline queries in the HTML)
    $products_count = 0; $cat_count = 0;
    $pc_q = prepared_query("SELECT COUNT(*) AS c FROM products");
    if ($pc_q) $products_count = (int)mysqli_fetch_assoc($pc_q)['c'];
    $cc_q = prepared_query("SELECT COUNT(DISTINCT product_cat) AS c FROM products");
    if ($cc_q) $cat_count = (int)mysqli_fetch_assoc($cc_q)['c'];

    $report_data = compact('total_revenue','this_month','last_month','monthly_labels','monthly_data','status_dist','top_products','cat_sales','products_count','cat_count');
    cache_set('admin_reports_data', $report_data, 300);
}
extract($report_data);

// Status colors for the doughnut chart (also used server-side for the color map)
$statusColors = ['pending' => '#f59e0b', 'processing' => '#3b82f6', 'delivered' => '#10b981', 'shipped' => '#8b5cf6', 'cancelled' => '#ef4444'];
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Reports - Javeria Store Admin</title>
<?php include "../includes/links.php"; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f4f2ef;--t:#2c2c2c;--tl:#888;--br:#e8e4e0;--s:#10b981;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif;--tr:all .3s}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t)}
.dash{display:flex;min-height:100vh}
.dash-main{flex:1;margin-left:260px;padding:2rem;transition:var(--tr)}
.page-hd{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--p);margin-bottom:2rem;position:relative;padding-bottom:.75rem}
.page-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:1.2rem;margin-bottom:2rem}
.stat-card{background:var(--w);border-radius:14px;padding:1.3rem 1.6rem;border:1px solid var(--br);transition:var(--tr)}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(0,0,0,.08)}
.stat-label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--tl);margin-bottom:.3rem}
.stat-value{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--p)}
.stat-sub{font-size:.78rem;color:var(--tl);margin-top:.2rem}
.stat-sub .up{color:var(--s)}.stat-sub .down{color:#ef4444}
.charts-row{display:grid;grid-template-columns:1.6fr 1fr;gap:1.2rem;margin-bottom:2rem}
.chart-card{background:var(--w);border-radius:14px;padding:1.5rem 1.6rem;border:1px solid var(--br)}
.chart-card-hd{font-family:var(--fd);font-size:1.2rem;font-weight:700;color:var(--p);margin-bottom:1rem}
.chart-wrap{position:relative;height:300px}
.table-wrap{overflow-x:auto}
.data-table{width:100%;border-collapse:collapse}
.data-table th{background:var(--p);color:var(--w);padding:.8rem 1rem;text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.5px}
.data-table td{padding:.8rem 1rem;border-bottom:1px solid var(--br);font-size:.88rem}
.data-table tbody tr:hover{background:#fdf8f4}
.rank-badge{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;font-size:.75rem;font-weight:700;background:var(--b)}
.rank-1{background:#ffd700;color:#1a1a1a}.rank-2{background:#c0c0c0;color:#1a1a1a}.rank-3{background:#cd7f32;color:#fff}
.page-actions{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem}
.cache-hint{font-size:.72rem;color:var(--tl);display:inline-flex;align-items:center;gap:.4rem}
.refresh-btn{display:inline-flex;align-items:center;gap:.5rem;padding:.6rem 1.3rem;background:var(--p);color:var(--w);border:none;border-radius:8px;font-family:var(--fb);font-size:.8rem;font-weight:600;cursor:pointer;transition:var(--tr);text-decoration:none}
.refresh-btn:hover{background:var(--a);transform:translateY(-2px)}
.refresh-btn i{transition:transform .6s}
.refresh-btn:hover i{transform:rotate(180deg)}
.page-loading{position:fixed;inset:0;background:rgba(244,242,239,.92);backdrop-filter:blur(3px);z-index:9999;display:none;align-items:center;justify-content:center}
.page-loading.show{display:flex}
.pl-box{text-align:center;background:var(--w);padding:2.2rem 3rem;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,.12);border:1px solid var(--br)}
.pl-spinner{width:42px;height:42px;margin:0 auto 1rem;border:3px solid var(--br);border-top-color:var(--a);border-radius:50%;animation:clSpin .7s linear infinite}
.pl-box span{font-family:var(--fb);font-size:.85rem;color:var(--tl);font-weight:600}
@keyframes clSpin{to{transform:rotate(360deg)}}
.chart-wrap canvas{opacity:0;transition:opacity .5s ease}
.chart-wrap.ready canvas{opacity:1}
.chart-loading{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.7rem;background:var(--w);border-radius:12px;z-index:2;font-size:.8rem;color:var(--tl)}
.chart-loading .cl-spinner{width:34px;height:34px;border:3px solid var(--br);border-top-color:var(--a);border-radius:50%;animation:clSpin .7s linear infinite}
.chart-wrap.ready .chart-loading{display:none}
.chart-empty{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.5rem;text-align:center;color:var(--tl);background:var(--w);border-radius:12px;padding:1.5rem}
.chart-empty i{font-size:2.4rem;opacity:.35;margin-bottom:.4rem}
.chart-empty h4{font-family:var(--fd);font-size:1.05rem;font-weight:700;color:var(--t)}
.chart-empty p{font-size:.78rem;max-width:240px;line-height:1.5}
.empty-table{text-align:center;padding:2.5rem 1rem;color:var(--tl)}
.empty-table i{font-size:2.2rem;opacity:.35;display:block;margin-bottom:.6rem}
.empty-table strong{display:block;color:var(--t);font-size:.95rem;margin-bottom:.2rem}
.empty-table span{font-size:.8rem}
@media(max-width:992px){.dash-main{margin-left:0;padding:5rem 1rem 1rem}.stats-row{grid-template-columns:1fr}.charts-row{grid-template-columns:1fr}}
</style>
</head><body>
<div class="dash">
<?php include "../includes/sidebar.php"; ?>
<main class="dash-main">
<div class="page-actions">
    <h1 class="page-hd" style="margin-bottom:0">Sales Reports</h1>
    <div style="display:flex;align-items:center;gap:.8rem;flex-wrap:wrap">
        <span class="cache-hint"><i class="fas fa-clock"></i> Auto-refreshes every 5 min</span>
        <button class="refresh-btn" type="button" onclick="refreshData()"><i class="fas fa-sync-alt"></i> Refresh Data</button>
    </div>
</div>
<div class="page-loading" id="pageLoading"><div class="pl-box"><div class="pl-spinner"></div><span>Refreshing reports…</span></div></div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-label">Total Revenue</div>
        <div class="stat-value">Rs. <?= number_format($total_revenue); ?></div>
        <div class="stat-sub">All time sales</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">This Month</div>
        <div class="stat-value">Rs. <?= number_format($this_month); ?></div>
        <div class="stat-sub"><?php if ($last_month > 0): $chg = (($this_month - $last_month) / $last_month) * 100; ?><span class="<?= $chg >= 0 ? 'up' : 'down'; ?>"><?= $chg >= 0 ? '↑' : '↓'; ?> <?= number_format(abs($chg), 1); ?>% vs last month</span><?php endif; ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Products</div>
        <div class="stat-value"><?= $products_count; ?></div>
        <div class="stat-sub">In <?= $cat_count; ?> categories</div>
    </div>
</div>

<div class="charts-row">
    <div class="chart-card">
        <h2 class="chart-card-hd">Revenue Trend (12 Months)</h2>
        <div class="chart-wrap">
            <?php if (array_sum($monthly_data) > 0): ?>
            <div class="chart-loading"><div class="cl-spinner"></div>Loading chart…</div>
            <canvas id="revenueChart"></canvas>
            <?php else: ?>
            <div class="chart-empty"><i class="fas fa-chart-line"></i><h4>No revenue yet</h4><p>Your 12-month revenue trend will appear here once orders come in.</p></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="chart-card">
        <h2 class="chart-card-hd">Order Status</h2>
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
        <h2 class="chart-card-hd">Top Selling Products</h2>
        <?php if (count($top_products) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>#</th><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php $r = 1; foreach ($top_products as $tp): ?>
                    <tr>
                        <td><span class="rank-badge rank-<?= $r; ?>"><?= $r; ?></span></td>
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
        <h2 class="chart-card-hd">Category Performance</h2>
        <?php if (count($cat_sales) > 0): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Category</th><th>Items Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php foreach ($cat_sales as $cs): ?>
                    <tr>
                        <td><strong><?= h($cs['product_cat']); ?></strong></td>
                        <td><?= $cs['items']; ?></td>
                        <td>Rs. <?= number_format($cs['total']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-table"><i class="fas fa-folder-open"></i><strong>No category sales yet</strong><span>Category breakdown will appear here once products are sold.</span></div>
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
    setTimeout(() => { window.location.href = 'reports.php?refresh=1'; }, 300);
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

const rCtx = document.getElementById('revenueChart');
if (rCtx && typeof Chart !== 'undefined') {
new Chart(rCtx.getContext('2d'), {
    type: 'line',
    data: {
        labels: <?= json_encode($monthly_labels); ?>,
        datasets: [{
            label: 'Revenue (Rs.)',
            data: <?= json_encode($monthly_data); ?>,
            borderColor: '#d4a574',
            backgroundColor: 'rgba(212,165,116,0.1)',
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#d4a574',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            borderWidth: 3
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => 'Rs. ' + v.toLocaleString() } }
        }
    }
});
chartReady('revenueChart');
}

const sCtx = document.getElementById('statusChart');
if (sCtx && typeof Chart !== 'undefined') {
new Chart(sCtx.getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_keys($status_dist)); ?>,
        datasets: [{
            data: <?= json_encode(array_values($status_dist)); ?>,
            backgroundColor: <?= json_encode(array_map(function($k) use ($statusColors) { return $statusColors[$k] ?? '#999'; }, array_keys($status_dist))); ?>,
            borderWidth: 0
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
    }
});
chartReady('statusChart');
}
</script>
</body></html>
