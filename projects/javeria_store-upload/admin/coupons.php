<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
include "../config/connect.php";
verify_csrf();

$coupon_errors = [];

// Add Coupon
if (isset($_POST['add_coupon'])) {
    $s = [
        'code'           => strtoupper(trim((string)($_POST['code'] ?? ''))),
        'discount_type'  => trim((string)($_POST['discount_type'] ?? '')),
        'discount_value' => (string)($_POST['discount_value'] ?? ''),
        'min_order'      => (string)($_POST['min_order'] ?? ''),
        'max_uses'       => (string)($_POST['max_uses'] ?? ''),
        'expires_at'     => trim((string)($_POST['expires_at'] ?? '')),
    ];
    $code = $s['code'];
    $type = $s['discount_type'];
    $val = (float)$s['discount_value'];
    $min = (float)$s['min_order'];
    $uses = (int)$s['max_uses'];
    $exp = $s['expires_at'] ?: 'NULL';

    // Server-side validation
    if (!valid_coupon_code($code))                          $coupon_errors['code'] = 'Coupon code must be 3-30 chars (A-Z, 0-9, _ or -).';
    if (!valid_enum($type, ['percentage', 'fixed']))        $coupon_errors['discount_type'] = 'Please choose a valid discount type.';
    if (!valid_amount($val, 1))                             $coupon_errors['discount_value'] = 'Discount value must be greater than 0.';
    if ($type === 'percentage' && $val > 100)               $coupon_errors['discount_value'] = 'Percentage discount cannot exceed 100%.';
    if (!valid_amount($min, 0))                             $coupon_errors['min_order'] = 'Minimum order must be 0 or more.';
    if (!valid_int_range($uses, 0, 1000000))                $coupon_errors['max_uses'] = 'Max uses must be 0 or a positive number.';
    // Expiry must be a valid date in the future (no past-dated coupons).
    // A date-only value (midnight) means "valid until the END of that day",
    // so "Valid until 31 Dec" keeps working all day on 31 Dec.
    $exp_ts = $exp !== 'NULL' ? strtotime($exp) : false;
    if ($exp_ts !== false && date('H:i:s', $exp_ts) === '00:00:00') {
        $exp = date('Y-m-d H:i:s', $exp_ts + 24 * 3600 - 1);
        $exp_ts += 24 * 3600 - 1;
    }
    if ($exp !== 'NULL' && ($exp_ts === false || $exp_ts <= time()))
                                                            $coupon_errors['expires_at'] = 'Expiry must be a future date.';

    if (empty($coupon_errors)) {
        // Friendly duplicate check BEFORE inserting (the code column is UNIQUE —
        // on PHP 8.1+ mysqli_query() throws mysqli_sql_exception on the failed
        // INSERT, which would bubble up as a raw 500 'Something went wrong' page
        // instead of a helpful message).
        $dup = prepared_query("SELECT id FROM coupons WHERE code=? LIMIT 1", [$code]);
        if ($dup && mysqli_num_rows($dup) > 0) {
            $coupon_errors['code'] = 'This coupon code already exists. Choose a different one.';
        } else {
            try {
                $inserted = prepared_query("INSERT INTO coupons (code,discount_type,discount_value,min_order,max_uses,expires_at) VALUES (?,?,?,?,?," . ($exp !== 'NULL' ? "?" : "NULL") . ")", $exp !== 'NULL' ? [$code, $type, $val, $min, $uses, $exp] : [$code, $type, $val, $min, $uses]);
            } catch (mysqli_sql_exception $e) {
                log_error('Coupon insert failed', ['code' => $code, 'error' => $e->getMessage()]);
                $inserted = false;
            }
            if ($inserted) {
                echo "<script>window.location='coupons.php?added=1';</script>";
            } else {
                // Unexpected failure (e.g. race on the UNIQUE code) — show it, don't 500
                $coupon_errors['code'] = 'Could not create this coupon. The code may already exist — please try a different one.';
            }
        }
    }
}

// Delete Coupon
if (isset($_POST['delete_coupon'])) {
    $id = (int)$_POST['coupon_id'];
    try {
        prepared_query("DELETE FROM coupons WHERE id=?", [$id]);
    } catch (mysqli_sql_exception $e) {
        // ignore — nothing useful to do on delete failure
    }
    echo "<script>window.location='coupons.php';</script>";
}

// Toggle Active (CSRF-protected)
if (isset($_GET['toggle'])) {
    if (!verify_csrf_get()) { echo "<script>window.location='coupons.php';</script>"; exit; }
    $id = (int)$_GET['toggle'];
    try {
        prepared_query("UPDATE coupons SET is_active = NOT is_active WHERE id=?", [$id]);
    } catch (mysqli_sql_exception $e) {
        // ignore — keep the page functional even if the row vanished
    }
    echo "<script>window.location='coupons.php';</script>";
}

$coupons = prepared_query("SELECT * FROM coupons ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupons - Javeria Store Admin</title>
    <?php include "../includes/links.php"; ?>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f4f2ef;--t:#2c2c2c;--tl:#888;--br:#e8e4e0;--s:#10b981;--d:#ef4444;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif;--tr:all .3s}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t)}
.dash{display:flex;min-height:100vh}
.dash-main{flex:1;margin-left:260px;padding:2rem;transition:var(--tr)}
.page-hd{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--p);margin-bottom:2rem;position:relative;padding-bottom:.75rem}
.page-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.grid-2{display:grid;grid-template-columns:1fr 1.8fr;gap:2rem;align-items:start}
.card{background:var(--w);border-radius:14px;padding:1.5rem 1.8rem;box-shadow:0 4px 24px rgba(0,0,0,.05);border:1px solid var(--br)}
.card-hd{font-family:var(--fd);font-size:1.3rem;font-weight:700;color:var(--p);margin-bottom:1.2rem;padding-bottom:.6rem;border-bottom:1px solid var(--br)}
.form-group{margin-bottom:1rem}
.form-group label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--tl);display:block;margin-bottom:.35rem}
.form-input,.form-select{width:100%;padding:.75rem 1rem;border:1.5px solid var(--br);border-radius:8px;font-size:.9rem;font-family:var(--fb);outline:none;transition:var(--tr);background:var(--b)}
.form-input:focus,.form-select:focus{border-color:var(--a);background:var(--w);box-shadow:0 0 0 3px rgba(212,165,116,.1)}
.form-row-2{display:grid;grid-template-columns:1fr 1fr;gap:.8rem}
.btn{padding:.7rem 1.5rem;border:none;border-radius:8px;font-size:.82rem;font-weight:700;font-family:var(--fb);cursor:pointer;transition:var(--tr);text-transform:uppercase;letter-spacing:.5px}
.btn-primary{background:var(--p);color:var(--w)}.btn-primary:hover{background:var(--a);transform:translateY(-2px)}
.btn-sm{padding:.4rem .9rem;font-size:.72rem}
.cp-table{width:100%;border-collapse:collapse}
.cp-table th{background:var(--p);color:var(--w);padding:.8rem 1rem;text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.5px}
.cp-table td{padding:.8rem 1rem;border-bottom:1px solid var(--br);font-size:.88rem}
.cp-table tbody tr{transition:var(--tr)}
.cp-table tbody tr:hover{background:#fdf8f4}
.cp-code{font-family:monospace;font-weight:700;color:var(--a);font-size:1rem;letter-spacing:1px}
.badge{display:inline-block;padding:.2rem .6rem;border-radius:50px;font-size:.65rem;font-weight:700;text-transform:uppercase}
.badge-active{background:rgba(16,185,129,.1);color:var(--s)}
.badge-inactive{background:rgba(239,68,68,.1);color:var(--d)}
.badge-expired{background:#f3e8e8;color:#b91c1c;border:1px solid rgba(185,28,28,.25)}
.badge-pct{background:rgba(59,130,246,.1);color:#3b82f6}
.badge-fixed{background:rgba(212,165,116,.12);color:var(--a)}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:8px}
.table-scroll .cp-table{min-width:640px}
.input-error{border-color:#e05555 !important;background:#fff5f5 !important}
.field-error{display:block;font-size:.75rem;color:#e05555;margin-top:.3rem;font-weight:600}
.cp-alert{padding:.9rem 1.1rem;border-radius:8px;font-size:.88rem;font-weight:600;margin-bottom:1.2rem}
.cp-alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
.cp-alert-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-left:4px solid #e05555}
@media(max-width:992px){.dash-main{margin-left:0;padding:5rem 1rem 1rem}.grid-2{grid-template-columns:1fr}}
@media(max-width:576px){.card{padding:1.2rem 1rem}.form-row-2{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="dash">
    <?php include "../includes/sidebar.php"; ?>
    <main class="dash-main">
        <h1 class="page-hd">Coupon Codes</h1>
        <div class="grid-2">
            <div class="card">
                <h2 class="card-hd">Add Coupon</h2>
                <form method="POST" novalidate>
                    <?= csrf_field(); ?>
                    <?php if (isset($_GET['added'])): ?>
                        <div class="cp-alert cp-alert-success">✅ Coupon created successfully!</div>
                    <?php elseif (!empty($coupon_errors)): ?>
                        <div class="cp-alert cp-alert-error">⚠️ Please fix the highlighted fields below.</div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Coupon Code</label>
                        <input type="text" name="code" class="form-input <?= isset($coupon_errors['code']) ? 'input-error' : '' ?>" placeholder="e.g. SUMMER20" required style="text-transform:uppercase" value="<?= isset($_POST['code']) ? h(strtoupper($_POST['code'])) : '' ?>">
                        <?php if (isset($coupon_errors['code'])): ?><span class="field-error"><?= h($coupon_errors['code']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Discount Type</label>
                            <select name="discount_type" class="form-select <?= isset($coupon_errors['discount_type']) ? 'input-error' : '' ?>">
                                <option value="percentage" <?= (isset($_POST['discount_type']) ? $_POST['discount_type'] : '') === 'percentage' ? 'selected' : '' ?>>Percentage (%)</option>
                                <option value="fixed" <?= (isset($_POST['discount_type']) ? $_POST['discount_type'] : '') === 'fixed' ? 'selected' : '' ?>>Fixed (Rs.)</option>
                            </select>
                            <?php if (isset($coupon_errors['discount_type'])): ?><span class="field-error"><?= h($coupon_errors['discount_type']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label>Value</label>
                            <input type="number" name="discount_value" class="form-input <?= isset($coupon_errors['discount_value']) ? 'input-error' : '' ?>" placeholder="20" step="0.01" required value="<?= isset($_POST['discount_value']) ? h($_POST['discount_value']) : '' ?>">
                            <?php if (isset($coupon_errors['discount_value'])): ?><span class="field-error"><?= h($coupon_errors['discount_value']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Min Order (Rs.)</label>
                            <input type="number" name="min_order" class="form-input <?= isset($coupon_errors['min_order']) ? 'input-error' : '' ?>" placeholder="0" step="0.01" value="<?= isset($_POST['min_order']) ? h($_POST['min_order']) : '' ?>">
                            <?php if (isset($coupon_errors['min_order'])): ?><span class="field-error"><?= h($coupon_errors['min_order']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label>Max Uses (0=unlimited)</label>
                            <input type="number" name="max_uses" class="form-input <?= isset($coupon_errors['max_uses']) ? 'input-error' : '' ?>" placeholder="0" value="<?= isset($_POST['max_uses']) ? h($_POST['max_uses']) : '' ?>">
                            <?php if (isset($coupon_errors['max_uses'])): ?><span class="field-error"><?= h($coupon_errors['max_uses']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Expires At</label>
                        <input type="datetime-local" name="expires_at" class="form-input <?= isset($coupon_errors['expires_at']) ? 'input-error' : '' ?>" value="<?= isset($_POST['expires_at']) ? h($_POST['expires_at']) : '' ?>">
                        <?php if (isset($coupon_errors['expires_at'])): ?><span class="field-error"><?= h($coupon_errors['expires_at']) ?></span><?php endif; ?>
                    </div>
                    <button type="submit" name="add_coupon" class="btn btn-primary">Create Coupon</button>
                </form>
            </div>

            <div class="card">
                <h2 class="card-hd">All Coupons (<?= mysqli_num_rows($coupons); ?>)</h2>
                <?php if (mysqli_num_rows($coupons) > 0): ?>
                <div class="table-scroll">
                <table class="cp-table">
                    <thead><tr><th>Code</th><th>Discount</th><th>Uses</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($c = mysqli_fetch_assoc($coupons)): ?>
                        <tr>
                            <td><span class="cp-code"><?= h($c['code']); ?></span></td>
                            <td>
                                <span class="badge <?= $c['discount_type'] === 'percentage' ? 'badge-pct' : 'badge-fixed'; ?>">
                                    <?= $c['discount_type'] === 'percentage' ? $c['discount_value'] . '%' : 'Rs. ' . number_format($c['discount_value']); ?>
                                </span>
                            </td>
                            <td><?= $c['used_count']; ?>/<?= $c['max_uses'] ?: '∞'; ?></td>
                            <?php
                            $cp_expired = !empty($c['expires_at']) && strtotime($c['expires_at']) <= time();
                            ?>
                            <td style="font-size:.8rem"><?= $c['expires_at'] ? 'Valid until ' . date('d M Y', strtotime($c['expires_at'])) : 'No expiry'; ?></td>
                            <td>
                                <?php if ($cp_expired): ?>
                                    <span class="badge badge-expired">Expired</span>
                                <?php else: ?>
                                    <span class="badge <?= $c['is_active'] ? 'badge-active' : 'badge-inactive'; ?>"><?= $c['is_active'] ? 'Active' : 'Inactive'; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?toggle=<?= $c['id']; ?>&token=<?= csrf_token(); ?>" class="btn btn-sm" style="background:var(--b);color:var(--t);border:1px solid var(--br);text-decoration:none;display:inline-block">
                                    <?= $c['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                </a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this coupon?')">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="coupon_id" value="<?= $c['id']; ?>">
                                    <button type="submit" name="delete_coupon" class="btn btn-sm" style="background:var(--d);color:var(--w)">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
                <?php else: ?>
                <div style="text-align:center;padding:3rem;color:var(--tl)"><i class="fas fa-ticket-alt" style="font-size:3rem;margin-bottom:1rem;opacity:.4"></i><p>No coupons yet</p></div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
