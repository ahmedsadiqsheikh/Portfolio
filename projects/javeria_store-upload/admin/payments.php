<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
include "../config/connect.php";

// Payment stats from orders (since we track total_amount this represents payment data)
$total_collected = mysqli_fetch_assoc(prepared_query("SELECT COALESCE(SUM(total_amount),0) AS rev FROM orders"))['rev'];
$this_month = mysqli_fetch_assoc(prepared_query("SELECT COALESCE(SUM(total_amount),0) AS rev FROM orders WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())"))['rev'];
$pending_total = mysqli_fetch_assoc(prepared_query("SELECT COALESCE(SUM(total_amount),0) AS rev FROM orders WHERE LOWER(status)='pending'"))['rev'];
$delivered_total = mysqli_fetch_assoc(prepared_query("SELECT COALESCE(SUM(total_amount),0) AS rev FROM orders WHERE LOWER(status)='delivered'"))['rev'];

// Recent payments (orders with amounts)
$payments = prepared_query("SELECT order_id, user_name, user_email, total_amount, status, created_at FROM orders ORDER BY order_id DESC LIMIT 20");


?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payments - Javeria Store Admin</title>
<?php include "../includes/links.php"; ?>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f4f2ef;--t:#2c2c2c;--tl:#888;--br:#e8e4e0;--s:#10b981;--d:#ef4444;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif;--tr:all .3s}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t)}
.dash{display:flex;min-height:100vh}
.dash-main{flex:1;margin-left:260px;padding:2rem;transition:var(--tr)}
.page-hd{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--p);margin-bottom:2rem;position:relative;padding-bottom:.75rem}
.page-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:1.2rem;margin-bottom:2rem}
.stat-card{background:var(--w);border-radius:14px;padding:1.3rem 1.6rem;border:1px solid var(--br);border-left:4px solid;transition:var(--tr)}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(0,0,0,.08)}
.stat-card:nth-child(1){border-left-color:#10b981}
.stat-card:nth-child(2){border-left-color:#3b82f6}
.stat-card:nth-child(3){border-left-color:var(--a)}
.stat-card:nth-child(4){border-left-color:#f59e0b}
.stat-label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--tl);margin-bottom:.3rem}
.stat-value{font-family:var(--fd);font-size:1.8rem;font-weight:700;color:var(--p)}
.stat-sub{font-size:.75rem;color:var(--tl)}
.card{background:var(--w);border-radius:14px;padding:1.5rem 1.8rem;border:1px solid var(--br)}
.card-hd{font-family:var(--fd);font-size:1.2rem;font-weight:700;color:var(--p);margin-bottom:1.2rem;padding-bottom:.6rem;border-bottom:1px solid var(--br)}
.table-wrap{overflow-x:auto}
.pay-table{width:100%;border-collapse:collapse}
.pay-table th{background:var(--p);color:var(--w);padding:.8rem 1rem;text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.5px}
.pay-table td{padding:.8rem 1rem;border-bottom:1px solid var(--br);font-size:.88rem}
.pay-table tbody tr{transition:var(--tr)}
.pay-table tbody tr:hover{background:#fdf8f4}
.status-badge{padding:.3rem .7rem;border-radius:50px;font-size:.7rem;font-weight:700;text-transform:uppercase}
.s-delivered{background:rgba(16,185,129,.1);color:var(--s)}
.s-pending{background:rgba(245,158,11,.1);color:#f59e0b}
.s-cancelled{background:rgba(239,68,68,.1);color:var(--d)}
@media(max-width:992px){.dash-main{margin-left:0;padding:5rem 1rem 1rem}.stats-row{grid-template-columns:repeat(2,1fr)}}
</style>
</head><body>
<div class="dash">
<?php include "../includes/sidebar.php"; ?>
<main class="dash-main">
<h1 class="page-hd">Payments</h1>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-label">Total Collected</div>
        <div class="stat-value">Rs. <?= number_format($total_collected); ?></div>
        <div class="stat-sub">All time revenue</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">This Month</div>
        <div class="stat-value">Rs. <?= number_format($this_month); ?></div>
        <div class="stat-sub">Current month collections</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pending Payments</div>
        <div class="stat-value">Rs. <?= number_format($pending_total); ?></div>
        <div class="stat-sub">Awaiting confirmation</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Completed</div>
        <div class="stat-value">Rs. <?= number_format($delivered_total); ?></div>
        <div class="stat-sub">Delivered orders</div>
    </div>
</div>

<div class="card">
    <h2 class="card-hd">Recent Transactions</h2>
    <div class="table-wrap">
        <table class="pay-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                <tr>
                    <td><strong>#ORD-<?= $p['order_id']; ?></strong></td>
                    <td><?= h($p['user_name']); ?><br><span style="font-size:.78rem;color:var(--tl)"><?= h($p['user_email']); ?></span></td>
                    <td><strong>Rs. <?= number_format($p['total_amount']); ?></strong></td>
                    <td><span class="status-badge s-<?= strtolower($p['status']); ?>"><?= h($p['status']); ?></span></td>
                    <td style="font-size:.82rem"><?= date('d M Y', strtotime($p['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</main>
</div>
</body></html>
