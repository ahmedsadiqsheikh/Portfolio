<?php
$root_path = "../";
$seo_title  = 'Cosmetics & Beauty Products - Javeria Store';
$seo_desc   = 'Shop premium cosmetics and beauty products at Javeria Store. Discover makeup, skincare, and beauty essentials for your daily routine.';
$seo_type   = 'website';
$seo_schema = 'webpage';
include "../includes/nav.php";
?>

<?php
include_once __DIR__ . "/../includes/helpers.php";
include_once __DIR__ . "/../includes/product-filters.php";
include "../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
ensure_product_attr_columns($connect);

// Sort parameter handle karo
$sort = (string)($_GET['sort'] ?? 'featured');

switch($sort) {
    case 'price_low':
        $order = "ORDER BY CAST(product_price AS UNSIGNED) ASC";
        break;
    case 'price_high':
        $order = "ORDER BY CAST(product_price AS UNSIGNED) DESC";
        break;
    default:
        $order = "ORDER BY product_id DESC";
        break;
}

$where_parts = ["product_cat = 'cosmetics'"];

// ── Product filters: price / brand / rating / color / size (category is fixed here) ──
$filters = product_filters_where(false);
$where_parts = array_merge($where_parts, $filters['where_list']);
$where_sql = ' WHERE ' . implode(' AND ', $where_parts);

$base_sql = "SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at,
               (SELECT COALESCE(ROUND(AVG(r.rating),1),0) FROM reviews r WHERE r.product_id = products.product_id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.product_id = products.product_id) AS review_count
               FROM products $where_sql $order";
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$pagination = paginate($connect, $base_sql, $per_page, $page, $filters['params']);
$rows = $pagination['rows'];

// Filter options for the sidebar (scoped to the cosmetics catalog)
$filter_options = product_filter_options($connect, "product_cat = ?", ['cosmetics']);

// Wishlist IDs for this visitor — drives the heart button active state on each card
$wishlist_ids = [];
$wl_res = prepared_query("SELECT product_id FROM wishlist WHERE ip_address=?", [visitor_id()]);
if ($wl_res) { while ($w = mysqli_fetch_assoc($wl_res)) { $wishlist_ids[(int)$w['product_id']] = true; } }
?>
<style>
        :root {
            --color-primary: #1a1a1a;
            --color-secondary: #f8f8f8;
            --color-accent: #d4a574;
            --color-white: #ffffff;
            --color-text: #2c2c2c;
            --color-text-light: #666666;
            --color-border: #e8e8e8;
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Lato', sans-serif;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-soft: 0 2px 20px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 8px 40px rgba(0, 0, 0, 0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            line-height: 1.6;
            color: var(--color-text);
        }

        .cosmetics-container {
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Banner */
        .cosmetics-banner {
            position: relative;
            color: var(--color-white);
            padding: 5rem 0;
            text-align: center;
            overflow: hidden;
            min-height: 450px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cosmetics-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url('<?php echo site_base_path(); ?>/assets/banners/cosmetics-banner.jpg');
            background-size: cover;
            background-position: center;
            transition: transform 0.8s ease-out;
            z-index: 0;
        }

        .cosmetics-banner:hover::before {
            transform: scale(1.08);
        }

        .cosmetics-banner::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1;
        }

        .cosmetics-banner-content {
            position: relative;
            z-index: 2;
        }

        .cosmetics-banner h1 {
            font-family: var(--font-display);
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            opacity: 0;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        .cosmetics-banner p {
            font-size: 1.3rem;
            opacity: 0;
            text-shadow: 1px 1px 4px rgba(0, 0, 0, 0.5);
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Breadcrumb */
        .cosmetics-breadcrumb {
            padding: 1.5rem 0;
            background: var(--color-white);
            border-bottom: 1px solid var(--color-border);
        }

        .cosmetics-breadcrumb-list {
            display: flex;
            list-style: none;
            gap: 0.5rem;
            color: var(--color-text-light);
            flex-wrap: wrap;
        }

        .cosmetics-breadcrumb-list a {
            color: var(--color-text-light);
            text-decoration: none;
            transition: var(--transition);
        }

        .cosmetics-breadcrumb-list a:hover { color: var(--color-accent); }

        /* Shop */
        .cosmetics-shop-section { padding: 3rem 0; }

        /* Toolbar */
        .cosmetics-products-toolbar {
            background: var(--color-white);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            animation: slideUp 0.6s ease-out;
        }

        .cosmetics-results-info { font-weight: 600; color: var(--color-text); }

        .cosmetics-toolbar-right {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .cosmetics-view-toggle { display: flex; gap: 0.5rem; }

        .cosmetics-view-btn {
            width: 40px;
            height: 40px;
            border: 1px solid var(--color-border);
            background: var(--color-white);
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1.1rem;
        }

        .cosmetics-view-btn:hover,
        .cosmetics-view-btn.cosmetics-active {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }

        .cosmetics-sort-select {
            padding: 0.7rem 1rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            cursor: pointer;
            background: var(--color-white);
            font-size: 0.95rem;
            transition: var(--transition);
            min-width: 180px;
        }

        .cosmetics-sort-select:focus {
            outline: none;
            border-color: var(--color-accent);
        }

        /* Products Grid */
        .cosmetics-products-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }

        .cosmetics-product-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
        }

        .cosmetics-product-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
            border-color: var(--color-accent);
        }

        .cosmetics-product-image {
            position: relative;
            width: 100%;
            padding-top: 100%;
            overflow: hidden;
            background: var(--color-secondary);
        }

        .cosmetics-product-image img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .cosmetics-product-card:hover .cosmetics-product-image img { transform: scale(1.1); }

        .cosmetics-product-info { padding: 1.2rem; }

        .cosmetics-product-brand {
            font-size: 0.8rem;
            color: var(--color-accent);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.3rem;
            font-weight: 700;
        }

        .cosmetics-product-name {
            font-family: var(--font-display);
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 0.5rem;
            min-height: 2.5rem;
        }

        .cosmetics-product-rating {
            color: #ffd700;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            letter-spacing: 1px;
        }

        .cosmetics-product-rating .empty {
            color: #e0d8cc;
        }

        .cosmetics-rating-count {
            color: var(--color-text-light);
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.35rem;
            letter-spacing: 0;
        }

        .cosmetics-product-disciption {
            font-size: 0.82rem;
            color: var(--color-text-light);
            line-height: 1.6;
            margin-bottom: 0.6rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .cosmetic-product-price {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .cosmetic-current-price {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-accent);
        }

        .cosmetics-card-btns { display: flex; gap: 0.5rem; }

        .cosmetics-add-to-cart {
            flex: 1;
            padding: 0.7rem 0.5rem;
            background: var(--color-primary);
            color: var(--color-white);
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            font-size: 0.82rem;
            letter-spacing: 0.5px;
        }

        .cosmetics-add-to-cart:hover {
            background: var(--color-accent);
            transform: translateY(-2px);
        }

        .cosmetics-view-details {
            flex: 1;
            padding: 0.7rem 0.5rem;
            background: var(--color-white);
            color: var(--color-primary);
            border: 2px solid var(--color-primary);
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            font-size: 0.82rem;
            letter-spacing: 0.5px;
            text-align: center;
            text-decoration: none;
        }

        .cosmetics-view-details:hover {
            background: var(--color-accent);
            color: var(--color-white);
            transform: translateY(-5px);
            border-color: var(--color-accent);
        }

        /* Responsive */
        @media (max-width: 1200px) { .cosmetics-products-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 992px) { .cosmetics-products-grid { grid-template-columns: repeat(2, 1fr); } }

        @media (max-width: 768px) {
            .cosmetics-banner h1 { font-size: 2.5rem; }
            .cosmetics-banner p { font-size: 1.1rem; }
            .cosmetics-banner { padding: 4rem 0; min-height: 350px; }
            .cosmetics-products-grid { grid-template-columns: repeat(2, 1fr); gap: 1.2rem; }
            .cosmetics-container { padding: 0 1.25rem; }
        }

        @media (max-width: 576px) {
            .cosmetics-banner h1 { font-size: 2rem; }
            .cosmetics-banner { padding: 3rem 0; min-height: 300px; }
            .cosmetics-products-grid { grid-template-columns: repeat(2, 1fr); gap: 1rem; }
            .cosmetics-container { padding: 0 1rem; }
            /* Toolbar stacks on phones */
            .cosmetics-toolbar-right { width: 100%; justify-content: space-between; }
            .cosmetics-sort-select { min-width: 0; flex: 1; }
        }

        @media (max-width: 400px) { .cosmetics-products-grid { grid-template-columns: 1fr; } }

        /* ── Premium Card Hover Effects ── */
        .cosmetics-product-card {
            position: relative;
            will-change: transform;
            transform-style: preserve-3d;
        }
        .cosmetics-product-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 12px;
            opacity: 0;
            transition: opacity 0.4s ease;
            box-shadow: 0 0 30px rgba(212,165,116,0.15), 0 0 60px rgba(212,165,116,0.05);
            pointer-events: none;
        }
        .cosmetics-product-card:hover::after { opacity: 1; }
        .cosmetics-product-image img { transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .cosmetics-product-card:hover .cosmetics-product-image img { transform: scale(1.15); }
        .cosmetics-product-info { transition: transform 0.3s ease; }
        .cosmetics-product-card:hover .cosmetics-product-info { transform: translateY(-2px); }
        .cosmetics-add-to-cart, .cosmetics-view-details {
            position: relative; overflow: hidden;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .cosmetics-add-to-cart:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(212,165,116,0.35); }
        .cosmetics-view-details:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
        .cosmetics-products-toolbar { transition: transform 0.4s ease, box-shadow 0.4s ease; }

        /* ── Pagination ── */
        .cosmetics-pagination-wrap { margin-top: 3rem; display: flex; justify-content: center; }
        .pagination-nav { display: inline-block; }
        .pagination-list { display: flex; list-style: none; gap: 0.4rem; align-items: center; flex-wrap: wrap; }
        .pagination-item { margin: 0; }
        .pagination-link {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 40px; height: 40px; padding: 0 0.8rem;
            border: 1px solid var(--color-border); border-radius: 8px;
            background: var(--color-white); color: var(--color-text);
            font-size: 0.9rem; font-weight: 600; text-decoration: none;
            transition: var(--transition);
        }
        .pagination-link:hover { border-color: var(--color-accent); color: var(--color-accent); }
        .pagination-item.active .pagination-link {
            background: var(--color-accent); color: var(--color-white); border-color: var(--color-accent);
        }
        .pagination-item.disabled .pagination-link { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
        .pagination-ellipsis span { display: inline-flex; align-items: center; min-width: 30px; color: var(--color-text-light); }
    </style>

    <script>
        // Grid / List view toggle (accessibility: buttons announce pressed state)
        (function() {
            const grid = document.getElementById('productsGrid');
            const btns = document.querySelectorAll('.cosmetics-view-toggle .cosmetics-view-btn');
            if (!grid || !btns.length) return;
            btns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const isList = this.textContent.trim() === '☰';
                    btns.forEach(b => {
                        b.classList.toggle('cosmetics-active', b === this);
                        b.setAttribute('aria-pressed', b === this ? 'true' : 'false');
                    });
                    grid.classList.toggle('list-view', isList);
                });
            });
        })();
    </script>
    <style>
        .cosmetics-products-grid.list-view { grid-template-columns: 1fr !important; }
        .cosmetics-products-grid.list-view .cosmetics-product-card { display: flex !important; flex-direction: row; align-items: center; gap: 1rem; }
        .cosmetics-products-grid.list-view .cosmetics-product-card .cosmetics-product-image,
        .cosmetics-products-grid.list-view .cosmetics-product-card .cosmetics-product-info { flex: 1; min-width: 0; }    </style>


    <!-- Banner -->
    <section class="cosmetics-banner">
        <div class="cosmetics-container">
            <div class="cosmetics-banner-content">
                <h1 data-aos="fade-up" data-aos-duration="800">Cosmetics & Beauty</h1>
                <p data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">Discover Your Perfect Look with Premium Beauty Products</p>
            </div>
        </div>
    </section>

    <!-- Breadcrumb -->
    <section class="cosmetics-breadcrumb">
        <div class="cosmetics-container">
            <ul class="cosmetics-breadcrumb-list">
                <li><a href="../index.php">Home</a></li>
                <li>›</li>
                <li>Cosmetics</li>
            </ul>
        </div>
    </section>

    <!-- Shop Section -->
    <section class="cosmetics-shop-section">
        <div class="cosmetics-container">

            <?= render_product_filters($filter_options, false); ?>

            <div class="cosmetics-products-toolbar" data-aos="fade-up" data-aos-duration="600">
                <div class="cosmetics-results-info">
                    Showing <?php echo $pagination['total']; ?> products (Page <?php echo $pagination['page']; ?>/<?php echo $pagination['pages']; ?>)
                </div>
                <div class="cosmetics-toolbar-right">
                    <div class="cosmetics-view-toggle" role="group" aria-label="Change product display">
                        <button type="button" class="cosmetics-view-btn cosmetics-active" aria-label="Grid view" aria-pressed="true">⊞</button>
                        <button type="button" class="cosmetics-view-btn" aria-label="List view" aria-pressed="false">☰</button>
                    </div>
                    <label for="cosmeticsSort" class="sr-only" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Sort products</label>
                    <select id="cosmeticsSort" class="cosmetics-sort-select" aria-label="Sort products" onchange="window.location.href='cosmetics.php?sort='+this.value">
                        <option value="featured" <?php echo $sort == 'featured' ? 'selected' : ''; ?>>Sort by: Featured</option>
                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </div>
            </div>

            <div class="cosmetics-products-grid" id="productsGrid">
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $row): ?>
                        <div class="cosmetics-product-card">
                            <div class="cosmetics-product-image">
                                <?php echo product_sale_badge($row); ?>
                                <img<?= lazy_attr(); ?> src="<?php echo product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>" alt="<?php echo h($row['product_name']); ?>">
                                <a href="../actions/toggle-wishlist.php?product_id=<?= (int)$row['product_id'] ?>&redirect_url=<?= urlencode($_SERVER['REQUEST_URI']) ?>&token=<?= csrf_token() ?>"
                                    class="card-wishlist-btn<?= isset($wishlist_ids[(int)$row['product_id']]) ? ' active' : '' ?>"
                                    title="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'Remove from Wishlist' : 'Add to Wishlist' ?>"
                                    aria-label="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                                    <i class="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'fas' : 'far' ?> fa-heart" aria-hidden="true"></i>
                                </a>
                            </div>
                            <div class="cosmetics-product-info">
                                <div class="cosmetics-product-brand"><?php echo h($row['product_cat']); ?></div>
                                <div class="cosmetics-product-name"><?php echo h($row['product_name']); ?></div>
                                <div class="cosmetics-product-disciption">
                                    <?php echo strlen($row['product_description']) > 120 ? substr(h($row['product_description']), 0, 120) . '...' : h($row['product_description']); ?>
                                </div>
                                <div class="cosmetics-product-rating" role="img" aria-label="Rated <?= number_format((float)($row['avg_rating'] ?? 0), 1); ?> out of 5 stars">
                                    <?= str_repeat('★', round((float)($row['avg_rating'] ?? 0))); ?><span class="empty"><?= str_repeat('★', 5 - round((float)($row['avg_rating'] ?? 0))); ?></span>
                                    <?php if ((int)($row['review_count'] ?? 0) > 0): ?><span class="cosmetics-rating-count">(<?= (int)$row['review_count']; ?>)</span><?php endif; ?>
                                </div>
                                <div class="cosmetic-product-price">
                                    <span class="cosmetic-current-price"><?php echo product_price_html($row); ?></span>
                                </div>
                                <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>
                                <form action="../actions/add-to-cart.php" method="POST" onsubmit="setTimeout(()=>notifyAddToCart(<?= h(json_encode($row['product_name'])) ?>),100)">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                                    <input type="hidden" name="redirect_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <div class="cosmetics-card-btns">
                                        <button type="button" class="card-compare-btn"
                                            data-compare="<?= h(json_encode(['id' => (int)$row['product_id'], 'name' => $row['product_name'], 'price' => number_format(product_effective_price($row)), 'image' => product_image_url($row['product_image'], $row['product_name'], $row['product_cat']), 'url' => 'product-detail.php?id=' . (int)$row['product_id']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                            title="Add to Compare" aria-label="Add to Compare">
                                            <i class="fas fa-balance-scale" aria-hidden="true"></i>
                                        </button>
                                        <?php if (product_is_out($row)): ?>
                                            <button type="button" class="cosmetics-add-to-cart" disabled style="opacity:.55;cursor:not-allowed;background:#9aa0a6;box-shadow:none;">Out of Stock</button>
                                        <?php else: ?>
                                            <button type="submit" name="cart" class="cosmetics-add-to-cart">Add to Cart</button>
                                        <?php endif; ?>
                                        <a href="product-detail.php?id=<?php echo $row['product_id']; ?>" class="cosmetics-view-details">View Details</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column:1/-1;text-align:center;padding:4rem 2rem;color:var(--color-text-light)">
                        <i class="fas fa-paint-brush" style="font-size:3rem;opacity:.4;margin-bottom:1rem;display:block"></i>
                        <h3 style="font-family:var(--font-display);font-size:1.5rem;color:var(--color-primary);margin-bottom:.5rem">No cosmetics found</h3>
                        <p style="margin-bottom:1.5rem">Check back soon for new beauty products</p>
                        <a href="cosmetics.php" class="cosmetics-view-details" style="display:inline-block;padding:.8rem 2rem">Refresh</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($pagination['pages'] > 1): ?>
            <div class="cosmetics-pagination-wrap">
                <?= pagination_links($pagination); ?>
            </div>
            <?php endif; ?>

            <?= product_filters_end(); ?>

        </div>
    </section>

    <?php include "../includes/footer.php"; ?>

</body>

</html>