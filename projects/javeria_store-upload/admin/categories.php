<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit(); }
include "../config/connect.php";
verify_csrf();

$cat_errors = [];

// Add Category
if (isset($_POST['add_cat'])) {
    $name = trim((string)($_POST['cat_name'] ?? ''));
    if (!valid_length($name, 2, 60)) {
        $cat_errors['cat_name'] = 'Category name must be 2-60 characters.';
    } else {
        prepared_query("INSERT INTO categories (category_name) VALUES (?)", [$name]);
        invalidate_storefront_cache(); // categories drive the shop-by-category sections
        echo "<script>window.location='categories.php?added=1';</script>";
    }
}

// Delete Category
if (isset($_POST['delete_cat'])) {
    $id = (int)$_POST['cat_id'];
    prepared_query("DELETE FROM categories WHERE category_id=?", [$id]);
    invalidate_storefront_cache();
    echo "<script>window.location='categories.php';</script>";
}

// Update Category
if (isset($_POST['update_cat'])) {
    $id = (int)$_POST['cat_id'];
    $name = trim((string)($_POST['cat_name'] ?? ''));
    if (!valid_length($name, 2, 60)) {
        $cat_errors['cat_name'] = 'Category name must be 2-60 characters.';
    } else {
        prepared_query("UPDATE categories SET category_name=? WHERE category_id=?", [$name, $id]);
        invalidate_storefront_cache();
        echo "<script>window.location='categories.php';</script>";
    }
}

$categories = prepared_query("SELECT * FROM categories ORDER BY category_id DESC");
$product_cats = prepared_query("SELECT DISTINCT product_cat FROM products ORDER BY product_cat");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Javeria Store Admin</title>
    <?php include "../includes/links.php"; ?>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f4f2ef;--t:#2c2c2c;--tl:#888;--br:#e8e4e0;--s:#10b981;--d:#ef4444;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif;--tr:all .3s}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t);min-height:100vh}
.dash{display:flex;min-height:100vh}
.dash-main{flex:1;margin-left:260px;padding:2rem;transition:var(--tr)}
.page-hd{font-family:var(--fd);font-size:2rem;font-weight:700;color:var(--p);margin-bottom:2rem;position:relative;padding-bottom:.75rem}
.page-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:2rem;align-items:start}
.card{background:var(--w);border-radius:14px;padding:1.5rem 1.8rem;box-shadow:0 4px 24px rgba(0,0,0,.05);border:1px solid var(--br)}
.card-hd{font-family:var(--fd);font-size:1.3rem;font-weight:700;color:var(--p);margin-bottom:1.2rem;padding-bottom:.6rem;border-bottom:1px solid var(--br)}
.form-group{margin-bottom:1rem}
.form-group label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--tl);display:block;margin-bottom:.35rem}
.form-input{width:100%;padding:.75rem 1rem;border:1.5px solid var(--br);border-radius:8px;font-size:.9rem;font-family:var(--fb);outline:none;transition:var(--tr);background:var(--b)}
.form-input:focus{border-color:var(--a);background:var(--w);box-shadow:0 0 0 3px rgba(212,165,116,.1)}
.btn{padding:.7rem 1.5rem;border:none;border-radius:8px;font-size:.82rem;font-weight:700;font-family:var(--fb);cursor:pointer;transition:var(--tr);text-transform:uppercase;letter-spacing:.5px}
.btn-primary{background:var(--p);color:var(--w)}.btn-primary:hover{background:var(--a);transform:translateY(-2px)}
.btn-danger{background:var(--d);color:var(--w)}.btn-danger:hover{background:#dc2626}
.btn-sm{padding:.4rem .9rem;font-size:.72rem}
.cat-table{width:100%;border-collapse:collapse}
.cat-table th{background:var(--p);color:var(--w);padding:.8rem 1rem;text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.5px}
.cat-table td{padding:.8rem 1rem;border-bottom:1px solid var(--br);font-size:.9rem}
.cat-table tr:last-child td{border-bottom:none}
.cat-table tbody tr{transition:var(--tr)}
.cat-table tbody tr:hover{background:#fdf8f4}
.cat-badge{display:inline-block;padding:.25rem .7rem;border-radius:50px;font-size:.7rem;font-weight:700;background:rgba(212,165,116,.12);color:var(--a)}
.cat-input-error{border-color:#e05555 !important;background:#fff5f5 !important}
.cat-field-error{display:block;font-size:.75rem;color:#e05555;margin-top:.3rem;font-weight:600}
.cat-alert{padding:.9rem 1.1rem;border-radius:8px;font-size:.88rem;font-weight:600;margin-bottom:1.2rem}
.cat-alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0}
.cat-alert-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-left:4px solid #e05555}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:8px}
.table-scroll .cat-table{min-width:520px}
@media(max-width:576px){.card{padding:1.2rem 1rem}}
.empty-state{text-align:center;padding:3rem;color:var(--tl)}
.empty-state i{font-size:3rem;margin-bottom:1rem;opacity:.4}
@media(max-width:992px){.dash-main{margin-left:0;padding:5rem 1rem 1rem}.grid-2{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="dash">
    <?php include "../includes/sidebar.php"; ?>
    <main class="dash-main">
        <h1 class="page-hd">Categories</h1>
        <div class="grid-2">
            <!-- Left: Add New -->
            <div class="card">
                <h2 class="card-hd">Add New Category</h2>
                <form method="POST" novalidate>
                    <?= csrf_field(); ?>
                    <?php if (isset($_GET['added'])): ?>
                        <div class="cat-alert cat-alert-success">✅ Category added successfully!</div>
                    <?php elseif (isset($cat_errors['cat_name'])): ?>
                        <div class="cat-alert cat-alert-error"><?= h($cat_errors['cat_name']) ?></div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Category Name</label>
                        <input type="text" name="cat_name" class="form-input <?= isset($cat_errors['cat_name']) ? 'cat-input-error' : '' ?>" placeholder="e.g. Skincare" value="<?= isset($_POST['cat_name']) ? h($_POST['cat_name']) : '' ?>" required>
                        <?php if (isset($cat_errors['cat_name'])): ?><span class="cat-field-error"><?= h($cat_errors['cat_name']) ?></span><?php endif; ?>
                    </div>
                    <button type="submit" name="add_cat" class="btn btn-primary">Add Category</button>
                </form>
                <hr style="border:none;border-top:1px solid var(--br);margin:2rem 0">
                <h2 class="card-hd" style="font-size:1rem">Product Categories (from DB)</h2>
                <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                    <?php while ($pc = mysqli_fetch_assoc($product_cats)): ?>
                        <span class="cat-badge"><?= h($pc['product_cat']); ?></span>
                    <?php endwhile; ?>
                </div>
            </div>

            <!-- Right: All Categories -->
            <div class="card">
                <h2 class="card-hd">All Categories (<?= mysqli_num_rows($categories); ?>)</h2>
                <?php if (mysqli_num_rows($categories) > 0): ?>
                <div class="table-scroll">
                <table class="cat-table">
                    <thead><tr><th>ID</th><th>Name</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                        <tr>
                            <td>#<?= $cat['category_id']; ?></td>
                            <td><strong><?= h($cat['category_name']); ?></strong></td>
                            <td>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this category?')">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="cat_id" value="<?= $cat['category_id']; ?>">
                                    <button type="submit" name="delete_cat" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <p>No categories yet</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>
