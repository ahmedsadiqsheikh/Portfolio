
<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}
?>

<?php
include "../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
ensure_product_images_table($connect);
verify_csrf();

/* =========================
   DELETE PRODUCT
========================= */
if (isset($_POST['delete'])) {
    $id = (int)$_POST['id'];

    prepared_query("DELETE FROM products WHERE product_id = ?", [$id]);

    // Product catalog changed — refresh storefront + admin caches
    invalidate_storefront_cache();
    invalidate_admin_cache();

    header("Location: products.php");
    exit;
}

/* =========================
   UPDATE PRODUCT (legacy inline form)
========================= */
if (isset($_POST['update'])) {

    $id           = (int)$_POST['id'];
    $update_title = trim((string)($_POST['title'] ?? ''));
    $update_dis   = trim((string)($_POST['dis'] ?? ''));
    $update_image = trim((string)($_POST['image'] ?? ''));
    $update_cat   = trim((string)($_POST['cat'] ?? ''));
    $update_price = trim((string)($_POST['price'] ?? ''));

    // Validate before writing
    if ($id > 0 && valid_length($update_title, 2, 120) && valid_length($update_dis, 1, 5000)
        && valid_enum($update_cat, ['Jewellery', 'Cosmetics'])
        && valid_amount($update_price, 1)) {
        $updatequery = "
            UPDATE products SET
                product_name        = ?,
                product_description = ?,
                product_image       = ?,
                product_cat         = ?,
                product_price       = ?
            WHERE product_id = ?
        ";

        prepared_query($updatequery, [$update_title, $update_dis, $update_image, $update_cat, $update_price, $id]);

        // Product catalog changed — refresh storefront + admin caches
        invalidate_storefront_cache();
        invalidate_admin_cache();
    }

    header("Location: products.php");
    exit;
}
//  yay search ki query hai 
$search = isset($_POST['search']) ? trim((string)$_POST['search']) : '';
$category = isset($_POST['category']) ? trim((string)$_POST['category']) : '';

$select_cols = "product_id, product_name, product_description, product_price, sale_price, brand, color, size, product_image, product_cat, featured_products, stock_quantity, created_at";
$search_params = [];
$like_term = $search !== '' ? sql_like_param($search) : '';

if ($search && $category) {

    $searchquery = "SELECT $select_cols FROM products 
              WHERE product_name LIKE ? 
              AND product_cat=?";
    $search_params = [$like_term, $category];
} elseif ($search) {

    $searchquery = "SELECT $select_cols FROM products 
              WHERE product_name LIKE ?";
    $search_params = [$like_term];
} elseif ($category) {

    $searchquery = "SELECT $select_cols FROM products 
              WHERE product_cat=?";
    $search_params = [$category];
} else {

    $searchquery = "SELECT $select_cols FROM products ORDER BY product_id";
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$pagination = paginate($connect, $searchquery, $per_page, $page, $search_params);
$rows = $pagination['rows'];

// Gallery image counts for the visible page (one grouped query)
$gal_counts = [];
$gal_ids = array_map('intval', array_column($rows, 'product_id'));
if (!empty($gal_ids)) {
    $g_res = mysqli_query($connect, "SELECT product_id, COUNT(*) AS c FROM product_images WHERE product_id IN (" . implode(',', $gal_ids) . ") GROUP BY product_id");
    if ($g_res) {
        while ($g = mysqli_fetch_assoc($g_res)) {
            $gal_counts[(int)$g['product_id']] = (int)$g['c'];
        }
    }
}

?>

<!-- Paginated result count -->
<?php $total_filtered = $pagination['total']; ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Javeria Store Admin</title>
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

        body {
            font-family: var(--font-body);
            background: var(--color-secondary);
            color: var(--color-text);
        }

        .dashboard { display: flex; min-height: 100vh; }

        .dashboard-main-content {
            flex: 1;
            margin-left: 260px;
            padding: 2rem;
            transition: var(--transition);
        }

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

        .dashboard-header-title {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 700;
            color: var(--color-primary);
        }

        .dashboard-header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn-primary {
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
            display: inline-block;
        }

        .btn-primary:hover {
            background: var(--color-primary);
            transform: translateY(-2px);
        }

        .search-filter-section {
            background: var(--color-white);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
        }

        .search-filter-grid {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }

        .form-group { display: flex; flex-direction: column; }

        .form-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--color-text);
            margin-bottom: 0.5rem;
        }

        .form-input,
        .form-select {
            padding: 0.7rem 1rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: var(--transition);
            font-family: var(--font-body);
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--color-accent);
        }

        .btn-filter {
            padding: 0.7rem 1.5rem;
            background: var(--color-accent);
            color: var(--color-white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            font-family: var(--font-body);
            white-space: nowrap;
        }

        .btn-filter:hover { background: var(--color-primary); }

        /* ── Products Grid ── */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2rem;
        }

        /* ── Card ── */
        .product-card {
            background: var(--color-white);
            border-radius: 16px;
            border: 1px solid var(--color-border);
            box-shadow: var(--shadow-soft);
            overflow: hidden;
            transition: var(--transition);
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 16px 48px rgba(0,0,0,0.13);
            border-color: var(--color-accent);
        }

        /* ── Image wrap ── */
        .product-image-wrap {
            position: relative;
            width: 100%;
            height: 260px;
            overflow: hidden;
            background: var(--color-secondary);
            flex-shrink: 0;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
            display: block;
        }

        .product-card:hover .product-image {
            transform: scale(1.07);
        }

        /* ── Category badge ── */
        .product-cat {
            position: absolute;
            top: 14px;
            left: 14px;
            background: var(--color-primary);
            color: var(--color-white);
            padding: 0.32rem 0.9rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            z-index: 2;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        /* ── Info ── */
        .product-info {
            padding: 1.6rem 1.7rem 1.8rem;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .product-info h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .product-info p {
            font-size: 0.88rem;
            color: var(--color-text-light);
            line-height: 1.7;
            margin-bottom: 1.1rem;
            flex: 1;
        }

        /* price row */
        .product-price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.3rem;
            padding-bottom: 1.1rem;
            border-bottom: 1px dashed var(--color-border);
        }

        .product-info h4 {
            font-family: var(--font-display);
            font-size: 1.7rem;
            font-weight: 700;
            color: var(--color-accent);
            margin: 0;
        }

        .product-id-badge {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--color-text-light);
            background: var(--color-secondary);
            border: 1px solid var(--color-border);
            padding: 0.25rem 0.7rem;
            border-radius: 50px;
            letter-spacing: 0.4px;
        }

        /* ── Actions ── */
        .card-actions {
            display: flex;
            gap: 0.7rem;
            margin-top: auto;
        }

        .card-actions form {
            flex: 1;
            display: flex;
        }

        .btn-update {
            flex: 1;
            text-align: center;
            padding: 0.75rem 0;
            background: var(--color-primary);
            color: var(--color-white);
            border: 1.5px solid var(--color-primary);
            border-radius: 9px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .btn-update:hover {
            background: var(--color-accent);
            border-color: var(--color-accent);
        }

        .btn-delete {
            width: 100%;
            padding: 0.75rem 0;
            background: transparent;
            color: var(--color-danger);
            border: 1.5px solid rgba(239,68,68,0.35);
            border-radius: 9px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            cursor: pointer;
            font-family: var(--font-body);
            transition: var(--transition);
        }

        .btn-delete:hover {
            background: var(--color-danger);
            border-color: var(--color-danger);
            color: var(--color-white);
        }

        /* ── Responsive ── */
        @media (max-width: 992px) {
            .dashboard-main-content {
                margin-left: 0;
                padding: 5rem 1.5rem 1.5rem;
            }

            .search-filter-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .dashboard-header {
                flex-direction: column;
                align-items: stretch;
            }
        }

        /* ── Admin Pagination ── */
        .admin-pagination-wrap {
            margin-top: 2rem;
            padding: 1.5rem;
            background: var(--color-white);
            border-radius: 12px;
            box-shadow: var(--shadow-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .admin-pagination-info { font-size: 0.9rem; color: var(--color-text-light); font-weight: 600; }
        .pagination-nav { display: inline-block; }
        .pagination-list { display: flex; list-style: none; gap: 0.3rem; align-items: center; flex-wrap: wrap; }
        .pagination-item { margin: 0; }
        .pagination-link {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 36px; height: 36px; padding: 0 0.6rem;
            border: 1px solid var(--color-border); border-radius: 6px;
            background: var(--color-white); color: var(--color-text);
            font-size: 0.85rem; font-weight: 600; text-decoration: none;
            transition: var(--transition);
        }
        .pagination-link:hover { border-color: var(--color-accent); color: var(--color-accent); }
        .pagination-item.active .pagination-link {
            background: var(--color-accent); color: var(--color-white); border-color: var(--color-accent);
        }
        .pagination-item.disabled .pagination-link { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
        .pagination-ellipsis span { display: inline-flex; align-items: center; min-width: 24px; color: var(--color-text-light); }
    </style>
</head>

<body>
    <div class="dashboard">

        <?php include "../includes/sidebar.php"; ?>

        <main class="dashboard-main-content">
            <header class="dashboard-header">
                <h1 class="dashboard-header-title">Products Management</h1>
                <div class="dashboard-header-actions">
                    <a href="add-product.php" class="btn-primary">+ Add New Product</a>
                </div>
            </header>

            <form method="POST">
                <?= csrf_field(); ?>
                <div class="search-filter-section">
                    <div class="search-filter-grid">
                        <div class="form-group">
                            <label class="form-label">Search Products</label>
                            <input type="text" class="form-input" name="search" placeholder="Search by name...">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <option value="jewellery">jwellry</option>
                                <option value="cosmetics">Cosmetics</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-filter">Apply Filter</button>
                    </div>
                </div>
            </form>

            <div class="products-grid">

                <?php foreach ($rows as $row) { ?>

                    <div class="product-card">

                        <div class="product-image-wrap">
                            <img<?= lazy_attr(); ?> src="<?= product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>" class="product-image" alt="<?= h($row['product_name']); ?>">
                            <span class="product-cat"><?= h($row['product_cat']); ?></span>
                            <?= product_sale_badge($row, 'right'); ?>
                        </div>

                        <div class="product-info">

                            <h3><?= h($row['product_name']); ?></h3>

                            <p><?php
                                echo strlen($row['product_description']) > 120
                                    ? substr(h($row['product_description']), 0, 120) . '...'
                                    : h($row['product_description']);
                            ?></p>

                            <?php $pd_attrs = array_filter([$row['brand'] ?? '', $row['color'] ?? '', $row['size'] ?? '']); ?>
                            <?php if (!empty($pd_attrs)): ?>
                                <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.9rem;">
                                    <?php foreach ($pd_attrs as $pa): ?>
                                        <span class="product-id-badge" style="text-transform:capitalize"><?= h($pa); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="product-price-row">
                                <h4><?= product_price_html($row); ?></h4>
                                <span class="product-id-badge">#<?= h($row['product_id']); ?></span>
                            </div>

                            <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:1rem;flex-wrap:wrap">
                                <?= product_stock_badge($row['stock_quantity'] ?? null); ?>
                                <?php if (($row['stock_quantity'] ?? null) !== null && (int)$row['stock_quantity'] > 5): ?>
                                    <span class="product-id-badge" style="color:var(--color-success);border-color:rgba(16,185,129,.35)">In Stock</span>
                                <?php endif; ?>
                                <?php if (isset($gal_counts[(int)$row['product_id']])): ?>
                                    <span class="product-id-badge" style="color:var(--color-info);border-color:rgba(59,130,246,.35)">📷 <?= (int)$gal_counts[(int)$row['product_id']]; ?> gallery</span>
                                <?php endif; ?>
                            </div>

                            <div class="card-actions">

                                <a href="edit-product.php?id=<?= $row['product_id']; ?>" class="btn-update">
                                    Update
                                </a>

                                <form method="POST">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?= $row['product_id']; ?>">
                                    <button type="submit" name="delete" class="btn-delete">
                                        Delete
                                    </button>
                                </form>

                            </div>

                        </div>

                    </div>

                <?php } ?>

            </div>

            <?php if ($pagination['pages'] > 1): ?>
            <div class="admin-pagination-wrap">
                <p class="admin-pagination-info">Showing <?= $pagination['total']; ?> products (Page <?= $pagination['page']; ?>/<?= $pagination['pages']; ?>)</p>
                <?= pagination_links($pagination); ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
</body>

</html>