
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
verify_csrf();

$add_errors = [];
$old_add = array_combine(['title','discription','cat','price','image_url'], array_map(function ($f) { return isset($_POST[$f]) ? htmlspecialchars((string)$_POST[$f], ENT_QUOTES) : ''; }, ['title','discription','cat','price','image_url']));

if (isset($_POST['upload'])) {

    $title = trim((string)($_POST['title'] ?? ''));
    $dis   = trim((string)($_POST['discription'] ?? ''));
    $cat   = trim((string)($_POST['cat'] ?? ''));
    $featured = isset($_POST['featured']) ? 1 : 0;
    $price = trim((string)($_POST['price'] ?? ''));
    $stock_raw = trim((string)($_POST['stock'] ?? ''));
    $sale_raw = trim((string)($_POST['sale_price'] ?? ''));
    $brand = trim((string)($_POST['brand'] ?? ''));
    $color = trim((string)($_POST['color'] ?? ''));
    $size  = trim((string)($_POST['size'] ?? ''));

    // Server-side validation
    if (!valid_length($title, 2, 120))                            $add_errors['title'] = 'Product title must be 2-120 characters.';
    if (!valid_length($dis, 1, 5000))                             $add_errors['discription'] = 'Description must not exceed 5000 characters.';
    if (!valid_enum($cat, ['Jewellery', 'Cosmetics']))            $add_errors['cat'] = 'Please choose a valid category.';
    if (!valid_amount($price, 1))                                 $add_errors['price'] = 'Please enter a valid price greater than 0.';
    if ($stock_raw !== '' && !valid_int_range($stock_raw, 0, 99999)) $add_errors['stock'] = 'Stock must be a whole number between 0 and 99999.';
    if ($sale_raw !== '' && !valid_amount($sale_raw, 0.01))       $add_errors['sale_price'] = 'Sale price must be greater than 0.';
    elseif ($sale_raw !== '' && (float)$sale_raw >= (float)$price) $add_errors['sale_price'] = 'Sale price must be lower than the regular price.';
    if ($brand !== '' && !valid_length($brand, 1, 80))           $add_errors['brand'] = 'Brand must be 80 characters or less.';
    if ($color !== '' && !valid_length($color, 1, 40))           $add_errors['color'] = 'Color must be 40 characters or less.';
    if ($size  !== '' && !valid_length($size, 1, 40))            $add_errors['size'] = 'Size must be 40 characters or less.';
    if (empty($_FILES['image']['name']) && !empty($_POST['image_url']) && !valid_url($_POST['image_url']))
                                                                  $add_errors['image_url'] = 'Please enter a valid image URL (http/https).';
    if (empty($_FILES['image']['name']) && empty($_POST['image_url']))
                                                                  $add_errors['image'] = 'Please upload an image or provide an image URL.';

    if (!empty($add_errors)) {
        $imagePath = '';
    } else {

    $imagePath = "";
    $blobData  = null;
    $blobMime  = null;

    // CASE 1: File Upload (validated) — also stored in the DB as a BLOB
    if (!empty($_FILES['image']['name'])) {
        $uploaded = validate_upload('image', 'assets/');
        if ($uploaded) {
            $imagePath = $uploaded;
            $full = __DIR__ . '/../' . $uploaded;
            if (is_file($full)) {
                $blobData = file_get_contents($full);
                $blobMime = function_exists('mime_content_type') ? (mime_content_type($full) ?: 'image/jpeg') : 'image/jpeg';
            }
        }
    }
    // CASE 2: Image URL (no local bytes to store)
    else if (!empty($_POST['image_url'])) {
        $imagePath = trim((string)$_POST['image_url']);
    }

    // Final insert (BLOB bytes are bound as parameters — never embedded in SQL)
    if (!empty($imagePath)) {
        ensure_product_image_columns($connect);
        $insert_cols = 'product_name, product_description, product_image';
        $insert_vals = '?,?,?';
        $insert_params = [$title, $dis, $imagePath];
        if ($blobData !== null) {
            $insert_cols .= ', product_image_data, product_image_mime';
            $insert_vals .= ',?,?';
            $insert_params[] = $blobData;
            $insert_params[] = $blobMime;
        }
        $insert_cols .= ', product_cat, product_price, featured_products';
        $insert_vals .= ',?,?,' . $featured; // $featured is an int (0|1)
        $insert_params[] = $cat;
        $insert_params[] = $price;

        // Stock quantity — blank means "not tracked" (NULL), so existing flows stay untouched
        ensure_product_stock_column($connect);
        $insert_cols .= ', stock_quantity';
        $insert_vals .= ',?';
        $insert_params[] = $stock_raw === '' ? null : (int)$stock_raw;

        // Sale price — blank means "not on sale" (NULL). Drives the -X% badge.
        ensure_product_sale_column($connect);
        $insert_cols .= ', sale_price';
        $insert_vals .= ',?';
        $insert_params[] = $sale_raw === '' ? null : (float)$sale_raw;

        // Brand / Color / Size — blank means "not set" (NULL). Drive the filter sidebar.
        ensure_product_attr_columns($connect);
        $insert_cols .= ', brand, color, size';
        $insert_vals .= ',?,?,?';
        $insert_params[] = $brand === '' ? null : $brand;
        $insert_params[] = $color === '' ? null : $color;
        $insert_params[] = $size === '' ? null : $size;

        $query = "INSERT INTO products ($insert_cols) VALUES ($insert_vals)";
        prepared_query($query, $insert_params);
        $new_product_id = mysqli_insert_id($connect);

        // ── Extra gallery images (optional, max 4) ──
        if ($new_product_id > 0) {
            save_gallery_uploads($connect, $new_product_id);
        }

        // Product catalog changed — refresh storefront + admin caches
        invalidate_storefront_cache();
        invalidate_admin_cache();

        header("Location: add-product.php?success=1");
        exit;
    }
    } // end empty($add_errors)
}

?>
<!DOCTYPE html>
<html>

<head>
    <title>Add Product</title>
    <?php include "../includes/links.php"; ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            --color-primary: #1a1a1a;
            --color-secondary: #f8f8f8;
            --color-accent: #d4a574;
            --color-accent-light: rgba(212, 165, 116, 0.12);
            --color-accent-mid: rgba(212, 165, 116, 0.25);
            --color-white: #ffffff;
            --color-text: #2c2c2c;
            --color-text-light: #666666;
            --color-border: #e8e8e8;
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Lato', sans-serif;
            --transition: all 0.3s ease;
            --shadow-soft: 0 2px 20px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 8px 40px rgba(212, 165, 116, 0.22);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5ede0 0%, #ede3d5 50%, #e8ddd0 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem 1rem;
        }

        .product-add-wrapper {
            width: 100%;
            max-width: 680px;
        }

        .product-add-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.12);
            overflow: hidden;
        }

        .product-add-header {
            background: #1a1a1a;
            padding: 2rem 2.5rem;
            text-align: center;
        }

        .product-add-header h2 {
            color: #ffffff;
            font-size: 1.9rem;
            font-weight: 600;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }

        .product-add-header-line {
            width: 50px;
            height: 3px;
            background: #d4a574;
            border-radius: 2px;
            margin: 0 auto;
        }

        .product-add-body {
            padding: 2.5rem;
        }

        .product-add-form {
            display: flex;
            flex-direction: column;
            gap: 1.4rem;
        }

        .product-add-field {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }

        .product-add-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1a1a1a;
        }

        .product-add-input,
        .product-add-textarea {
            width: 100%;
            padding: 0.85rem 1.1rem;
            border: 1.5px solid #e8e0d5;
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            color: #2c2c2c;
            background: #f8f6f2;
            transition: all 0.3s ease;
            outline: none;
        }

        .product-add-input:focus,
        .product-add-textarea:focus {
            border-color: #d4a574;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.15);
        }

        .product-add-textarea {
            resize: vertical;
            min-height: 110px;
            line-height: 1.6;
        }

        .product-add-input::placeholder,
        .product-add-textarea::placeholder {
            color: #aaa;
            font-weight: 300;
        }

        /* Checkboxes */
        .product-add-checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
        }

        .product-add-checkbox-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.85rem 1.1rem;
            border: 1.5px solid #e8e0d5;
            border-radius: 10px;
            background: #f8f6f2;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .product-add-checkbox-item:hover {
            border-color: #d4a574;
            background: #fdf8f3;
        }

        .product-add-checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #d4a574;
            cursor: pointer;
            flex-shrink: 0;
        }

        .product-add-checkbox-label {
            font-size: 0.95rem;
            font-weight: 600;
            color: #2c2c2c;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        /* ======= IMAGE SECTION ======= */
        .product-add-image-section {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }

        /* Upload Drop Zone */
        .product-add-upload-zone {
            position: relative;
            border: 2px dashed #d4a574;
            border-radius: 12px;
            background: #fdf8f3;
            padding: 2rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .product-add-upload-zone:hover {
            background: #faf3ea;
            border-color: #c4956a;
        }

        .product-add-upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        .product-add-upload-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 0.25rem;
        }

        .product-add-upload-hint {
            font-size: 0.8rem;
            color: #aaa;
        }

        /* OR divider */
        .product-add-or-divider {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            color: #bbb;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .product-add-or-divider::before,
        .product-add-or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e8e0d5;
        }

        /* URL input with icon prefix */
        .product-add-url-wrap {
            position: relative;
        }

        .product-add-url-prefix {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1rem;
            pointer-events: none;
        }

        .product-add-url-input {
            width: 100%;
            padding: 0.95rem 1.1rem 0.95rem 2.7rem;
            border: 1.5px solid #e8e0d5;
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            color: #2c2c2c;
            background: #f8f6f2;
            transition: all 0.3s ease;
            outline: none;
        }

        .product-add-url-input:focus {
            border-color: #d4a574;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.15);
        }

        .product-add-url-input::placeholder {
            color: #aaa;
            font-weight: 300;
        }

        /* Submit button */
        .product-add-btn {
            width: 100%;
            padding: 1rem;
            background: #1a1a1a;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 700;
            font-family: inherit;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            cursor: pointer;
            transition: all 0.35s ease;
            margin-top: 0.4rem;
        }

        .product-add-btn:hover {
            background: #d4a574;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(212, 165, 116, 0.4);
        }

        .product-add-btn:active {
            transform: translateY(0);
        }

        .product-add-input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
        .product-add-field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.3rem; font-weight: 600; }
        .product-add-alert { padding: 0.9rem 1.1rem; border-radius: 10px; font-size: 0.88rem; font-weight: 600; }
        .product-add-alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .product-add-alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-left: 4px solid #e05555; }

        @media (max-width: 576px) {
            .product-add-body {
                padding: 1.8rem 1.2rem;
            }

            .product-add-header {
                padding: 1.6rem 1.2rem;
            }

            .product-add-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>

    <?php include "../includes/sidebar.php"; ?>


    <div class="product-add-wrapper">
        <div class="product-add-card">

            <div class="product-add-header">
                <h2>Add Product</h2>
                <div class="product-add-header-line"></div>
            </div>

            <div class="product-add-body">
                <form class="product-add-form" method="POST" enctype="multipart/form-data" novalidate>
                    <?= csrf_field(); ?>

                    <?php if (isset($_GET['success'])): ?>
                        <div class="product-add-alert product-add-alert-success">✅ Product added successfully!</div>
                    <?php elseif (!empty($add_errors)): ?>
                        <div class="product-add-alert product-add-alert-error">⚠️ Please fix the highlighted fields below.</div>
                    <?php endif; ?>

                    <div class="product-add-field">
                        <label class="product-add-label">Product Title</label>
                        <input class="product-add-input <?= isset($add_errors['title']) ? 'product-add-input-error' : '' ?>" type="text" name="title" placeholder="Product Title" value="<?= $old_add['title'] ?>" required>
                        <?php if (isset($add_errors['title'])): ?><span class="product-add-field-error"><?= h($add_errors['title']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Description</label>
                        <textarea class="product-add-textarea <?= isset($add_errors['discription']) ? 'product-add-input-error' : '' ?>" name="discription" placeholder="Product Description"><?= $old_add['discription'] ?></textarea>
                        <?php if (isset($add_errors['discription'])): ?><span class="product-add-field-error"><?= h($add_errors['discription']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Category</label>
                        <div class="product-add-checkbox-group">
                            <div class="product-add-checkbox-item">
                                <input type="radio" name="cat" value="Jewellery" id="cat-jewellery" <?= $old_add['cat'] === 'Jewellery' ? 'checked' : '' ?> required>
                                <label class="product-add-checkbox-label" for="cat-jewellery">
                                    💍 Jewellery
                                </label>
                            </div>
                            <div class="product-add-checkbox-item">
                                <input type="radio" name="cat" value="Cosmetics" id="cat-cosmetics" <?= $old_add['cat'] === 'Cosmetics' ? 'checked' : '' ?> required>
                                <label class="product-add-checkbox-label" for="cat-cosmetics">
                                    💄 Cosmetics
                                </label>
                            </div>
                        </div>
                        <?php if (isset($add_errors['cat'])): ?><span class="product-add-field-error"><?= h($add_errors['cat']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Brand <span style="font-weight:400;color:#aaa;text-transform:none">(optional — filter sidebar me dikhega)</span></label>
                        <input class="product-add-input <?= isset($add_errors['brand']) ? 'product-add-input-error' : '' ?>" type="text" name="brand" placeholder="e.g. L'Oreal, Mehran, Gul Ahmed" value="<?= isset($_POST['brand']) ? h(trim((string)$_POST['brand'])) : '' ?>">
                        <?php if (isset($add_errors['brand'])): ?><span class="product-add-field-error"><?= h($add_errors['brand']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Color <span style="font-weight:400;color:#aaa;text-transform:none">(optional)</span></label>
                        <input class="product-add-input <?= isset($add_errors['color']) ? 'product-add-input-error' : '' ?>" type="text" name="color" placeholder="e.g. Gold, Rose, Black" value="<?= isset($_POST['color']) ? h(trim((string)$_POST['color'])) : '' ?>">
                        <?php if (isset($add_errors['color'])): ?><span class="product-add-field-error"><?= h($add_errors['color']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Size <span style="font-weight:400;color:#aaa;text-transform:none">(optional)</span></label>
                        <input class="product-add-input <?= isset($add_errors['size']) ? 'product-add-input-error' : '' ?>" type="text" name="size" placeholder="e.g. One Size, S, M, L, 50ml" value="<?= isset($_POST['size']) ? h(trim((string)$_POST['size'])) : '' ?>">
                        <?php if (isset($add_errors['size'])): ?><span class="product-add-field-error"><?= h($add_errors['size']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Featured Product</label>

                        <div class="product-add-checkbox-item">

                            <input type="checkbox" name="featured" value="1" id="featured-product">

                            <label class="product-add-checkbox-label" for="featured-product">
                                ⭐ Add to Featured Products
                            </label>

                        </div>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Price</label>
                        <input class="product-add-input <?= isset($add_errors['price']) ? 'product-add-input-error' : '' ?>" type="number" name="price" placeholder="Price" value="<?= $old_add['price'] ?>">
                        <?php if (isset($add_errors['price'])): ?><span class="product-add-field-error"><?= h($add_errors['price']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Stock Quantity</label>
                        <input class="product-add-input <?= isset($add_errors['stock']) ? 'product-add-input-error' : '' ?>" type="number" name="stock" min="0" max="99999" placeholder="e.g. 25 (leave blank for unlimited)" value="<?= isset($_POST['stock']) ? h(trim((string)$_POST['stock'])) : '' ?>">
                        <?php if (isset($add_errors['stock'])): ?><span class="product-add-field-error"><?= h($add_errors['stock']) ?></span><?php endif; ?>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Sale Price (optional)</label>
                        <input class="product-add-input <?= isset($add_errors['sale_price']) ? 'product-add-input-error' : '' ?>" type="number" name="sale_price" min="0" step="0.01" placeholder="e.g. 700 — a -X% sale badge shows automatically" value="<?= isset($_POST['sale_price']) ? h(trim((string)$_POST['sale_price'])) : '' ?>">
                        <?php if (isset($add_errors['sale_price'])): ?><span class="product-add-field-error"><?= h($add_errors['sale_price']) ?></span><?php endif; ?>
                    </div>

                    <!-- IMAGE SECTION -->
                    <div class="product-add-field">
                        <label class="product-add-label">Product Image</label>
                        <div class="product-add-image-section">

                            <!-- Upload Zone -->
                            <div class="product-add-upload-zone">
                                <input type="file" name="image" accept="image/*">
                                <div class="product-add-upload-title">Click to upload image</div>
                                <div class="product-add-upload-hint">PNG, JPG, WEBP supported</div>
                            </div>

                            <!-- OR Divider -->
                            <div class="product-add-or-divider">or paste image URL</div>

                            <!-- URL Input -->
                            <div class="product-add-url-wrap">
                                <span class="product-add-url-prefix">🔗</span>
                                <input class="product-add-url-input <?= isset($add_errors['image_url']) ? 'product-add-input-error' : '' ?>" type="text" name="image_url" placeholder="https://example.com/image.jpg" value="<?= $old_add['image_url'] ?>">
                                <?php if (isset($add_errors['image_url'])): ?><span class="product-add-field-error"><?= h($add_errors['image_url']) ?></span><?php endif; ?>
                            </div>
                            <?php if (isset($add_errors['image'])): ?><span class="product-add-field-error"><?= h($add_errors['image']) ?></span><?php endif; ?>

                        </div>
                    </div>

                    <div class="product-add-field">
                        <label class="product-add-label">Gallery Images (optional)</label>
                        <div class="product-add-image-section">
                            <div class="product-add-upload-zone">
                                <input type="file" name="gallery_images[]" accept="image/*" multiple>
                                <div class="product-add-upload-title">Click to upload multiple images</div>
                                <div class="product-add-upload-hint">PNG, JPG, WEBP — up to 4 extra images (main image ke ilawa). Product detail page par gallery thumbnails ke roop mein dikhengi.</div>
                            </div>
                        </div>
                    </div>

                    <button class="product-add-btn" name="upload">Add Product</button>

                </form>
            </div>

        </div>
    </div>

</body>

</html>