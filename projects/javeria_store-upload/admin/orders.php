<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

include "../config/connect.php";
verify_csrf();

/* =========================
   ORDER STATS
========================= */

$total_orders = mysqli_fetch_assoc(mysqli_query(
    $connect,
    "SELECT COUNT(*) as total FROM orders"
))['total'];

$delivered_orders = mysqli_fetch_assoc(mysqli_query(
    $connect,
    "SELECT COUNT(*) as total FROM orders WHERE status='Delivered'"
))['total'];

$pending_orders = mysqli_fetch_assoc(mysqli_query(
    $connect,
    "SELECT COUNT(*) as total FROM orders WHERE status='pending'"
))['total'];

$cancelled_orders = mysqli_fetch_assoc(mysqli_query(
    $connect,
    "SELECT COUNT(*) as total FROM orders WHERE status='cancelled'"
))['total'];

/* =========================
   DELETE ORDER
========================= */

if (isset($_POST['delete_order'])) {
    $order_id = (int)$_POST['order_id'];
    db_query($connect, "DELETE FROM order_items WHERE order_id=?", [$order_id]);
    $deleted = db_query($connect, "DELETE FROM orders WHERE order_id=?", [$order_id]);

    // Order data changed — refresh storefront + admin stats caches
    invalidate_storefront_cache();
    invalidate_admin_cache();
    set_flash($deleted ? 'success' : 'error', $deleted ? 'Order deleted successfully.' : 'Could not delete the order. Please try again.');
    header("Location: orders.php");
    exit;
}

// Legacy support: orders.php?updated=1 (from older order-status redirects)
if (isset($_GET['updated'])) {
    set_flash('success', 'Order status updated successfully.');
}

/* =========================
   FILTERS
========================= */

$where = "WHERE 1";
$filter_params = [];

// ✅ Email filter - users.php se View Orders button ka kaam
if (!empty($_GET['email'])) {
    $where .= " AND TRIM(LOWER(user_email)) = TRIM(LOWER(?))";
    $filter_params[] = trim((string)$_GET['email']);
}

if (!empty($_GET['search'])) {
    $where .= " AND (order_id LIKE ? OR user_name LIKE ? OR user_email LIKE ?)";
    $search_like = sql_like_param((string)$_GET['search']);
    $filter_params[] = $search_like;
    $filter_params[] = $search_like;
    $filter_params[] = $search_like;
}

if (!empty($_GET['status'])) {
    $where .= " AND status=?";
    $filter_params[] = trim((string)$_GET['status']);
}

if (!empty($_GET['date_from'])) {
    $where .= " AND order_date >= ?";
    $filter_params[] = trim((string)$_GET['date_from']);
}

if (!empty($_GET['date_to'])) {
    $where .= " AND order_date <= ?";
    $filter_params[] = trim((string)$_GET['date_to']);
}

$base_sql  = "SELECT * FROM orders $where ORDER BY order_id DESC";
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$pagination = paginate($connect, $base_sql, $per_page, $page, $filter_params);
$rows = $pagination['rows'];

// Filtering karte waqt title ke liye email store karo
$filter_email = $_GET['email'] ?? '';

// Is any filter currently active? (drives the empty-state 'Clear Filters' button)
$has_active_filters = !empty($filter_email)
    || !empty($_GET['search'] ?? '')
    || !empty($_GET['status'] ?? '')
    || !empty($_GET['date_from'] ?? '')
    || !empty($_GET['date_to'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Javeria Store Admin</title>

    <?php include "../includes/links.php"; ?>

    <style>
        :root {
            --color-primary: #1a1a1a;
            --color-secondary: #f8f8f8;
            --color-accent: #d4a574;
            --color-white: #ffffff;
            --color-text: #2c2c2c;
            --color-text-light: #666666;
            --color-border: #e8e8e8;
            --color-success: #10b981;
            --color-warning: #f59e0b;
            --color-danger: #ef4444;
            --color-info: #3b82f6;
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Lato', sans-serif;
            --transition: all 0.3s ease;
            --shadow-soft: 0 2px 20px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 8px 40px rgba(0, 0, 0, 0.12);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body { font-family: var(--font-body); background: var(--color-secondary); color: var(--color-text); }

        .dashboard { display: flex; min-height: 100vh; }

        .dashboard-main-content { flex: 1; margin-left: 260px; padding: 2rem; transition: var(--transition); }

        .dashboard-header {
            background: var(--color-white);
            padding: 1.5rem 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .dashboard-header-title { font-family: var(--font-display); font-size: 2rem; font-weight: 700; color: var(--color-primary); }

        .dashboard-header-actions { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }

        .btn-export {
            padding: 0.7rem 1.5rem;
            background: var(--color-info);
            color: var(--color-white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.95rem;
            font-family: var(--font-body);
        }

        .btn-export:hover { background: #2563eb; transform: translateY(-2px); }

        .btn-back {
            padding: 0.7rem 1.5rem;
            background: var(--color-accent);
            color: var(--color-white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.95rem;
            text-decoration: none;
            font-family: var(--font-body);
        }

        .btn-back:hover { background: var(--color-primary); }

        .stats-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem; }

        .stat-card { background: var(--color-white); padding: 1.5rem; border-radius: 12px; box-shadow: var(--shadow-soft); border-left: 4px solid; transition: var(--transition); }

        .stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-hover); }

        .stat-card.total    { border-left-color: var(--color-info); }
        .stat-card.completed { border-left-color: var(--color-success); }
        .stat-card.pending  { border-left-color: var(--color-warning); }
        .stat-card.cancelled { border-left-color: var(--color-danger); }

        .stat-label { font-size: 0.85rem; color: var(--color-text-light); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 0.5rem; }

        .stat-value { font-family: var(--font-display); font-size: 2rem; font-weight: 700; color: var(--color-primary); }

        .filter-section { background: var(--color-white); padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; box-shadow: var(--shadow-soft); }

        .filter-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 1rem; align-items: end; }

        .form-group { display: flex; flex-direction: column; }

        .form-label { font-size: 0.9rem; font-weight: 600; color: var(--color-text); margin-bottom: 0.5rem; }

        .form-input,
        .form-select { padding: 0.7rem 1rem; border: 1px solid var(--color-border); border-radius: 8px; font-size: 0.95rem; transition: var(--transition); font-family: var(--font-body); }

        .form-input:focus, .form-select:focus { outline: none; border-color: var(--color-accent); }

        .btn-filter { padding: 0.7rem 1.5rem; background: var(--color-accent); color: var(--color-white); border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: var(--transition); font-family: var(--font-body); white-space: nowrap; }

        .btn-filter:hover { background: var(--color-primary); }

        .orders-table-section { background: var(--color-white); border-radius: 12px; box-shadow: var(--shadow-soft); overflow-x: auto; }

        .orders-table { width: 100%; border-collapse: collapse; min-width: 1100px; }

        .orders-table thead tr { background: var(--color-primary); color: var(--color-white); }

        .orders-table th { padding: 1rem 1.2rem; text-align: left; font-weight: 700; text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px; white-space: nowrap; }

        .orders-table thead th:first-child { border-radius: 12px 0 0 0; }
        .orders-table thead th:last-child  { border-radius: 0 12px 0 0; }

        .orders-table td { padding: 1rem 1.2rem; border-bottom: 1px solid var(--color-border); vertical-align: middle; font-size: 0.93rem; }

        .orders-table tbody tr:last-child td { border-bottom: none; }

        .orders-table tbody tr { transition: var(--transition); }

        .orders-table tbody tr:hover { background: #fdf8f4; }

        .order-id { font-weight: 700; color: var(--color-info); white-space: nowrap; }

        .customer-info { display: flex; align-items: center; gap: 0.8rem; }

        .customer-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--color-accent); display: flex; align-items: center; justify-content: center; color: var(--color-white); font-weight: 700; font-size: 0.9rem; flex-shrink: 0; }

        .customer-details { display: flex; flex-direction: column; }

        .customer-name  { font-weight: 600; color: var(--color-primary); }
        .customer-email { font-size: 0.82rem; color: var(--color-text-light); }

        .status-badge { padding: 0.4rem 0.9rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; display: inline-block; white-space: nowrap; }

        .status-badge.completed  { background: rgba(16, 185, 129, 0.1); color: var(--color-success); }
        .status-badge.pending    { background: rgba(245, 158, 11, 0.1);  color: var(--color-warning); }
        .status-badge.processing { background: rgba(59, 130, 246, 0.1);  color: var(--color-info); }
        .status-badge.cancelled  { background: rgba(239, 68, 68, 0.1);   color: var(--color-danger); }

        .action-buttons { display: flex; gap: 0.5rem; }

        .btn-action { padding: 0.5rem 1rem; border: none; border-radius: 6px; cursor: pointer; font-size: 0.82rem; font-weight: 600; transition: var(--transition); white-space: nowrap; font-family: var(--font-body); }

        .btn-delete { background: var(--color-danger); color: var(--color-white); }
        .btn-delete:hover { background: #dc2626; }

        .no-orders td { text-align: center; padding: 3rem 1.5rem !important; color: var(--color-text-light); font-size: 1rem; }

        .empty-orders-box { display: flex; flex-direction: column; align-items: center; gap: .6rem; max-width: 340px; margin: 0 auto; }
        .empty-orders-box i { font-size: 2.8rem; opacity: .3; }
        .empty-orders-box strong { font-size: 1.1rem; color: var(--color-primary); font-family: var(--font-display); }
        .empty-orders-box span { font-size: .85rem; line-height: 1.5; }
        .empty-orders-box .btn-reset { margin-top: .5rem; padding: .55rem 1.3rem; background: var(--color-accent); color: var(--color-white); border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: .85rem; font-family: var(--font-body); text-decoration: none; transition: var(--transition); }
        .empty-orders-box .btn-reset:hover { background: var(--color-primary); transform: translateY(-2px); }

        .filter-badge { background: rgba(212, 165, 116, 0.15); border: 1px solid var(--color-accent); color: var(--color-accent); padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.9rem; font-weight: 600; margin-bottom: 1rem; display: inline-block; }

        @media (max-width: 992px) {
            .dashboard-main-content { margin-left: 0; padding: 5rem 1.5rem 1.5rem; }
            .stats-cards { grid-template-columns: repeat(2, 1fr); }
            .filter-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 768px) {
            .dashboard-main-content { padding: 5rem 1rem 1rem; }
            .dashboard-header { flex-direction: column; align-items: stretch; }
            .stats-cards { grid-template-columns: 1fr; }
            .filter-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
    <div class="dashboard">

        <?php include "../includes/sidebar.php"; ?>

        <main class="dashboard-main-content">

            <div class="dashboard-header">
                <h1 class="dashboard-header-title">
                    <?php if ($filter_email): ?>
                        Orders — <?php echo htmlspecialchars($filter_email); ?>
                    <?php else: ?>
                        Orders Management
                    <?php endif; ?>
                </h1>
                <div class="dashboard-header-actions">
                    <?php if ($filter_email): ?>
                        <a href="customers.php" class="btn-back">← Back to Customers</a>
                    <?php endif; ?>
                    <button class="btn-export">📥 Export Orders</button>
                </div>
            </div>

            <div class="stats-cards">
                <div class="stat-card total">
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-value"><?php echo $total_orders; ?></div>
                </div>
                <div class="stat-card completed">
                    <div class="stat-label">Delivered</div>
                    <div class="stat-value"><?php echo $delivered_orders; ?></div>
                </div>
                <div class="stat-card pending">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value"><?php echo $pending_orders; ?></div>
                </div>
                <div class="stat-card cancelled">
                    <div class="stat-label">Cancelled</div>
                    <div class="stat-value"><?php echo $cancelled_orders; ?></div>
                </div>
            </div>

            <form class="filter-section" method="GET">
                <div class="filter-grid">
                    <div class="form-group">
                        <label class="form-label">Search Orders</label>
                        <input type="text" name="search" class="form-input" placeholder="Search by Order ID, Customer Name..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="Delivered"   <?php echo (($_GET['status'] ?? '') == 'Delivered')   ? 'selected' : ''; ?>>Delivered</option>
                            <option value="pending"     <?php echo (($_GET['status'] ?? '') == 'pending')     ? 'selected' : ''; ?>>Pending</option>
                            <option value="processing"  <?php echo (($_GET['status'] ?? '') == 'processing')  ? 'selected' : ''; ?>>Processing</option>
                            <option value="cancelled"   <?php echo (($_GET['status'] ?? '') == 'cancelled')   ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date From</label>
                        <input type="date" name="date_from" class="form-input" value="<?php echo htmlspecialchars($_GET['date_from'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date To</label>
                        <input type="date" name="date_to" class="form-input" value="<?php echo htmlspecialchars($_GET['date_to'] ?? ''); ?>">
                    </div>
                    <button class="btn-filter" type="submit">Apply Filter</button>
                </div>
            </form>

            <div class="orders-table-section">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>City</th>
                            <th>State</th>
                            <th>Zip</th>
                            <th>Date</th>
                            <th>Country</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($rows) > 0): ?>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td><span class="order-id">#ORD-<?php echo h($row['order_id']); ?></span></td>
                                    <td>
                                        <div class="customer-info">
                                            <div class="customer-avatar"><?php echo h(strtoupper(substr($row['user_name'], 0, 1))); ?></div>
                                            <div class="customer-details">
                                                <span class="customer-name"><?php echo h($row['user_name']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo h($row['user_email']); ?></td>
                                    <td><?php echo h($row['user_phone']); ?></td>
                                    <td><?php echo h($row['user_address']); ?></td>
                                    <td><?php echo h($row['city']); ?></td>
                                    <td><?php echo h($row['state']); ?></td>
                                    <td><?php echo h($row['zip_code']); ?></td>
                                    <td><?php echo h($row['order_date']); ?></td>
                                    <td><?php echo h($row['select_country']); ?></td>
                                    <td>Rs. <?php echo h(number_format($row['total_amount'], 2)); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo h(strtolower($row['status'])); ?>">
                                            <?php echo h($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view-order.php?id=<?php echo $row['order_id']; ?>" class="btn-action" style="background:#3b82f6;color:white;text-decoration:none;">View</a>
                                            <a href="order-status.php?id=<?php echo $row['order_id']; ?>" class="btn-action" style="background:#10b981;color:white;text-decoration:none;">Edit</a>
                                            <a href="../invoice.php?id=<?php echo $row['order_id']; ?>" class="btn-action" style="background:#d4a574;color:white;text-decoration:none;" title="Download invoice PDF"><i class="fas fa-file-pdf"></i></a>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this order?');">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="order_id" value="<?php echo $row['order_id']; ?>">
                                                <button type="submit" name="delete_order" class="btn-action btn-delete">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr class="no-orders">
                                <td colspan="13">
                                    <div class="empty-orders-box">
                                        <i class="fas fa-box-open"></i>
                                        <strong>No orders found</strong>
                                        <span><?= $filter_email ? 'This customer has not placed any orders yet.' : ($has_active_filters ? 'Try adjusting your search or filters, or check back later.' : 'Your store is waiting for its first order. 🎉') ?></span>
                                        <?php if ($has_active_filters): ?>
                                        <a href="orders.php" class="btn-reset">Clear Filters</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pagination['pages'] > 1): ?>
            <div style="margin-top:1.5rem; padding:1.2rem 1.5rem; background:var(--color-white); border-radius:12px; box-shadow:var(--shadow-soft); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem;">
                <span style="font-size:0.9rem; color:var(--color-text-light); font-weight:600;">
                    Showing <?= $pagination['total']; ?> orders (Page <?= $pagination['page']; ?>/<?= $pagination['pages']; ?>)
                </span>
                <?= pagination_links($pagination); ?>
            </div>
            <?php endif; ?>

        </main>
    </div>

</body>

</html>