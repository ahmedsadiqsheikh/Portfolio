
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
ensure_product_images_table($connect);
verify_csrf();

/* =========================
   PRODUCT ID GET
========================= */

$id = (int)($_GET['id'] ?? 0);

if(!$id){
header("Location: products.php");
exit;
}

/* =========================
   PRODUCT FETCH
========================= */

$query = "SELECT product_id, product_name, product_description, product_price, sale_price, brand, color, size, product_image, product_cat, featured_products, stock_quantity, created_at FROM products WHERE product_id=?";
$result = prepared_query($query, [$id]);

$product = $result ? mysqli_fetch_assoc($result) : null;

/* ── Existing gallery images (extra product photos) ── */
$gallery_rows = [];
$g_res = prepared_query("SELECT * FROM product_images WHERE product_id=? ORDER BY id ASC", [$id]);
if ($g_res) {
    while ($g = mysqli_fetch_assoc($g_res)) {
        $gallery_rows[] = $g;
    }
}

/* =========================
   UPDATE PRODUCT
========================= */

$edit_errors = [];

if(isset($_POST['update'])){

$title = trim((string)($_POST['title'] ?? ''));
$desc  = trim((string)($_POST['description'] ?? ''));
$cat   = trim((string)($_POST['category'] ?? ''));
$price = trim((string)($_POST['price'] ?? ''));
$stock_raw = trim((string)($_POST['stock'] ?? ''));
$sale_raw = trim((string)($_POST['sale_price'] ?? ''));
$brand = trim((string)($_POST['brand'] ?? ''));
$color = trim((string)($_POST['color'] ?? ''));
$size  = trim((string)($_POST['size'] ?? ''));

if (!valid_length($title, 2, 120))                            $edit_errors['title'] = 'Product title must be 2-120 characters.';
if (!valid_length($desc, 1, 5000))                            $edit_errors['description'] = 'Description must not exceed 5000 characters.';
if (!valid_enum($cat, ['Jewellery', 'Cosmetics']))            $edit_errors['category'] = 'Please choose a valid category.';
if (!valid_amount($price, 1))                                 $edit_errors['price'] = 'Please enter a valid price greater than 0.';
if ($stock_raw !== '' && !valid_int_range($stock_raw, 0, 99999)) $edit_errors['stock'] = 'Stock must be a whole number between 0 and 99999.';
if ($sale_raw !== '' && !valid_amount($sale_raw, 0.01))       $edit_errors['sale_price'] = 'Sale price must be greater than 0.';
elseif ($sale_raw !== '' && (float)$sale_raw >= (float)$price) $edit_errors['sale_price'] = 'Sale price must be lower than the regular price.';
if ($brand !== '' && !valid_length($brand, 1, 80))           $edit_errors['brand'] = 'Brand must be 80 characters or less.';
if ($color !== '' && !valid_length($color, 1, 40))           $edit_errors['color'] = 'Color must be 40 characters or less.';
if ($size  !== '' && !valid_length($size, 1, 40))            $edit_errors['size'] = 'Size must be 40 characters or less.';

if (!empty($edit_errors)) { $image = ''; } else {

$image = trim((string)($_POST['image'] ?? '')); // default old image

// Keep existing BLOB unless a new file replaces it
$blobSet = "product_image_data=product_image_data, product_image_mime=product_image_mime";
$blob_params = [];

// agar new image upload hui hai (validated) — also stored in the DB as a BLOB
if(!empty($_FILES['image_file']['name'])){
    $uploaded = validate_upload('image_file', 'assets/');
    if ($uploaded) {
        $image = $uploaded;
        $full = __DIR__ . '/../' . $uploaded;
        if (is_file($full)) {
            $blobData = file_get_contents($full);
            $blobMime = function_exists('mime_content_type') ? (mime_content_type($full) ?: 'image/jpeg') : 'image/jpeg';
            $blobSet = "product_image_data=?, product_image_mime=?";
            $blob_params = [$blobData, $blobMime];
        }
    }
}

ensure_product_image_columns($connect);
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
ensure_product_attr_columns($connect);

$update = "
UPDATE products SET
product_name=?,
product_description=?,
product_image=?,
$blobSet,
product_cat=?,
product_price=?,
sale_price=?,
brand=?,
color=?,
size=?,
stock_quantity=?
WHERE product_id=?
";

prepared_query($update, array_merge([$title, $desc, $image], $blob_params, [$cat, $price, $sale_raw === '' ? null : (float)$sale_raw, $brand === '' ? null : $brand, $color === '' ? null : $color, $size === '' ? null : $size, $stock_raw === '' ? null : (int)$stock_raw, $id]));

// ── Gallery: delete checked images, then add newly uploaded ones ──
if (!empty($_POST['delete_gallery']) && is_array($_POST['delete_gallery'])) {
    foreach ($_POST['delete_gallery'] as $gid) {
        $gid = (int)$gid;
        if ($gid > 0) {
            prepared_query("DELETE FROM product_images WHERE id=? AND product_id=?", [$gid, $id]);
        }
    }
}
save_gallery_uploads($connect, $id);

// Product catalog changed — refresh storefront + admin caches
invalidate_storefront_cache();
invalidate_admin_cache();

header("Location: products.php?updated=1");
exit;

}

} // end empty($edit_errors)

?>

<!DOCTYPE html>
<html>
<head>

<title>Update Product</title>

<?php include "../includes/links.php"; ?>

<style>

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: 'Lato', 'Segoe UI', sans-serif;
        background: #f8f8f8;
        min-height: 100vh;
        padding: 2.5rem 1.5rem;
    }

    /* ── Back link ── */
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: #888;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        text-decoration: none;
        margin-bottom: 1.5rem;
        transition: color 0.2s;
    }

    .back-link:hover { color: #d4a574; }
    .back-link::before { content: '←'; font-size: 1.1rem; }

    .update-box {
        width: 100%;
        max-width: 780px;
        margin: 0 auto;
        background: #ffffff;
        border-radius: 16px;
        box-shadow: 0 4px 30px rgba(0,0,0,0.08);
        overflow: hidden;
    }

    /* ── Header strip ── */
    .update-box-header {
        background: #1a1a1a;
        padding: 1.8rem 2.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .update-box h2 {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: 2rem;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: 0.5px;
    }

    .update-box-header span {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: rgba(255,255,255,0.4);
        background: rgba(255,255,255,0.07);
        padding: 0.35rem 0.9rem;
        border-radius: 50px;
        border: 1px solid rgba(255,255,255,0.1);
    }

    /* ── Form body ── */
    .update-box-body {
        padding: 2.5rem;
    }

    /* 2-column grid */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.4rem;
    }

    .form-grid .form-group-full {
        grid-column: 1 / -1;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .form-group label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #888;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 0.85rem 1.1rem;
        border: 1.5px solid #e8e8e8;
        border-radius: 9px;
        font-family: inherit;
        font-size: 0.95rem;
        color: #1a1a1a;
        background: #fafafa;
        outline: none;
        transition: border-color 0.25s, box-shadow 0.25s, background 0.2s;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
        border-color: #d4a574;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(212,165,116,0.12);
    }

    .form-group textarea {
        resize: vertical;
        min-height: 120px;
        line-height: 1.7;
    }

    /* file input */
    .form-group input[type="file"] {
        padding: 0.65rem 1rem;
        cursor: pointer;
        color: #666;
    }

    .form-group input[type="file"]::-webkit-file-upload-button {
        background: #1a1a1a;
        color: #fff;
        border: none;
        padding: 0.4rem 1rem;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        margin-right: 0.8rem;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        transition: background 0.2s;
    }

    .form-group input[type="file"]::-webkit-file-upload-button:hover {
        background: #d4a574;
    }

    /* ── Submit ── */
    .btn-update {
        display: block;
        width: 100%;
        margin-top: 2rem;
        padding: 1rem;
        background: #1a1a1a;
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-family: inherit;
        font-size: 0.88rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: background 0.25s, transform 0.2s, box-shadow 0.2s;
    }

    .btn-update:hover {
        background: #d4a574;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(212,165,116,0.35);
    }

    .input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
    .field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.3rem; font-weight: 600; }
    .edit-alert { padding: 0.9rem 1.2rem; border-radius: 10px; font-size: 0.9rem; font-weight: 600; margin-bottom: 1.2rem; }
    .edit-alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
    .edit-alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-left: 4px solid #e05555; }

    @media (max-width: 600px) {
        .form-grid { grid-template-columns: 1fr; }
        .update-box-body { padding: 1.5rem; }
        .update-box-header { padding: 1.4rem 1.5rem; }
    }

</style>

</head>

<body>

<a href="products.php" class="back-link">Back to Products</a>

<div class="update-box">

    <div class="update-box-header">
        <h2>Update Product</h2>
        <span>ID: #<?= $id ?></span>
    </div>

    <div class="update-box-body">
        <form method="POST" enctype="multipart/form-data" novalidate>
            <?= csrf_field(); ?>

            <?php if (!empty($edit_errors)): ?>
                <div class="edit-alert edit-alert-error">⚠️ Please fix the highlighted fields below.</div>
            <?php elseif (isset($_GET['updated'])): ?>
                <div class="edit-alert edit-alert-success">✅ Product updated successfully!</div>
            <?php endif; ?>

        <div class="form-grid">

            <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="title" value="<?= isset($_POST['title']) ? h($_POST['title']) : h($product['product_name']); ?>" class="<?= isset($edit_errors['title']) ? 'input-error' : '' ?>">
            <?php if (isset($edit_errors['title'])): ?><span class="field-error"><?= h($edit_errors['title']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" value="<?= isset($_POST['category']) ? h($_POST['category']) : h($product['product_cat']); ?>" class="<?= isset($edit_errors['category']) ? 'input-error' : '' ?>">
            <?php if (isset($edit_errors['category'])): ?><span class="field-error"><?= h($edit_errors['category']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Brand <span style="font-weight:400;text-transform:none;color:#aaa">(optional)</span></label>
            <input type="text" name="brand" maxlength="80" value="<?= isset($_POST['brand']) ? h(trim((string)$_POST['brand'])) : (!empty($product['brand']) ? h($product['brand']) : ''); ?>" class="<?= isset($edit_errors['brand']) ? 'input-error' : '' ?>" placeholder="e.g. L'Oreal, Mehran">
            <?php if (isset($edit_errors['brand'])): ?><span class="field-error"><?= h($edit_errors['brand']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Color <span style="font-weight:400;text-transform:none;color:#aaa">(optional)</span></label>
            <input type="text" name="color" maxlength="40" value="<?= isset($_POST['color']) ? h(trim((string)$_POST['color'])) : (!empty($product['color']) ? h($product['color']) : ''); ?>" class="<?= isset($edit_errors['color']) ? 'input-error' : '' ?>" placeholder="e.g. Gold, Rose, Black">
            <?php if (isset($edit_errors['color'])): ?><span class="field-error"><?= h($edit_errors['color']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Size <span style="font-weight:400;text-transform:none;color:#aaa">(optional)</span></label>
            <input type="text" name="size" maxlength="40" value="<?= isset($_POST['size']) ? h(trim((string)$_POST['size'])) : (!empty($product['size']) ? h($product['size']) : ''); ?>" class="<?= isset($edit_errors['size']) ? 'input-error' : '' ?>" placeholder="e.g. One Size, S, M, L, 50ml">
            <?php if (isset($edit_errors['size'])): ?><span class="field-error"><?= h($edit_errors['size']) ?></span><?php endif; ?>
            </div>

            <div class="form-group form-group-full">
            <label>Description</label>
            <textarea name="description" class="<?= isset($edit_errors['description']) ? 'input-error' : '' ?>"><?= isset($_POST['description']) ? h($_POST['description']) : h($product['product_description']); ?></textarea>
            <?php if (isset($edit_errors['description'])): ?><span class="field-error"><?= h($edit_errors['description']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Image URL</label>
            <input type="text" name="image" value="<?= h($product['product_image']); ?>">
            </div>

            <div class="form-group">
            <label>Choose Image File</label>
            <input type="file" name="image_file" accept="image/*">
            </div>

            <div class="form-group form-group-full">
            <label>Gallery Images</label>
            <?php if (!empty($gallery_rows)): ?>
                <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:.9rem;">
                    <?php foreach ($gallery_rows as $gi => $gimg): ?>
                        <div id="gal-<?= (int)$gimg['id']; ?>" style="position:relative;width:76px;height:76px;border-radius:8px;overflow:hidden;border:1.5px solid #e8e8e8;transition:opacity .2s;">
                            <img src="<?= h(product_image_url($gimg['image_path'], $product['product_name'])); ?>" alt="Gallery <?= $gi + 1; ?>" style="width:100%;height:100%;object-fit:cover;">
                            <label title="Mark for deletion" style="position:absolute;top:4px;right:4px;background:#e05555;color:#fff;width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:800;cursor:pointer;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.35);">
                                <input type="checkbox" name="delete_gallery[]" value="<?= (int)$gimg['id']; ?>" style="display:none;" onchange="var d=document.getElementById('gal-<?= (int)$gimg['id']; ?>');d.style.opacity=this.checked?0.4:1;">
                                ✕
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="font-size:.82rem;color:#999;margin-bottom:.6rem;">No extra gallery images yet.</p>
            <?php endif; ?>
            <input type="file" name="gallery_images[]" accept="image/*" multiple>
            <span style="font-size:.72rem;color:#999;margin-top:.35rem;">PNG/JPG/WEBP — up to 4 new images. ✕ button par click karke delete karein (checkbox dim ho jayega).</span>
            </div>

            <div class="form-group">
            <label>Price (Rs.)</label>
            <input type="number" name="price" value="<?= isset($_POST['price']) ? h($_POST['price']) : h($product['product_price']); ?>" class="<?= isset($edit_errors['price']) ? 'input-error' : '' ?>">
            <?php if (isset($edit_errors['price'])): ?><span class="field-error"><?= h($edit_errors['price']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Sale Price (Rs.) <span style="font-weight:400;text-transform:none;color:#aaa">(optional)</span></label>
            <input type="number" name="sale_price" min="0" step="0.01" value="<?= isset($_POST['sale_price']) ? h(trim((string)$_POST['sale_price'])) : ($product['sale_price'] !== null ? h($product['sale_price']) : ''); ?>" class="<?= isset($edit_errors['sale_price']) ? 'input-error' : '' ?>" placeholder="Blank = no sale">
            <?php if (isset($edit_errors['sale_price'])): ?><span class="field-error"><?= h($edit_errors['sale_price']) ?></span><?php endif; ?>
            </div>

            <div class="form-group">
            <label>Stock Quantity</label>
            <input type="number" name="stock" min="0" max="99999" value="<?= isset($_POST['stock']) ? h(trim((string)$_POST['stock'])) : ($product['stock_quantity'] !== null ? h($product['stock_quantity']) : ''); ?>" class="<?= isset($edit_errors['stock']) ? 'input-error' : '' ?>" placeholder="Blank = unlimited">
            <?php if (isset($edit_errors['stock'])): ?><span class="field-error"><?= h($edit_errors['stock']) ?></span><?php endif; ?>
            </div>

        </div>

        <button type="submit" name="update" class="btn-update">
        Update Product
        </button>

        </form>
    </div>

</div>

</body>
</html>