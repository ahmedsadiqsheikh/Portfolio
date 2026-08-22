<?php
$root_path = "../";
$seo_title  = 'Jewellery & Accessories - Javeria Store';
$seo_desc   = 'Explore our exquisite collection of handcrafted jewellery and accessories at Javeria Store. Discover timeless elegance in every piece.';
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
    case 'newest':
        $order = "ORDER BY product_id DESC";
        break;
    default:
        $order = "ORDER BY product_id DESC";
        break;
}

$where_parts = ["product_cat = 'jewellery'"];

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

// Filter options for the sidebar (scoped to the jewellery catalog)
$filter_options = product_filter_options($connect, "product_cat = ?", ['jewellery']);

// Wishlist IDs for this visitor — drives the heart button active state on each card
$wishlist_ids = [];
$wl_res = prepared_query("SELECT product_id FROM wishlist WHERE ip_address=?", [visitor_id()]);
if ($wl_res) { while ($w = mysqli_fetch_assoc($wl_res)) { $wishlist_ids[(int)$w['product_id']] = true; } }
?>
<style>
        :root {
            --jewellery-gold: #d4a574;
            --jewellery-dark: #1a1a1a;
            --jewellery-light: #f8f8f8;
            --jewellery-white: #ffffff;
            --jewellery-text: #2c2c2c;
            --jewellery-muted: #666666;
            --jewellery-border: #e8e8e8;
            --jewellery-shadow: 0 2px 20px rgba(0, 0, 0, 0.06);
            --jewellery-shadow2: 0 8px 40px rgba(0, 0, 0, 0.12);
            --jewellery-ease: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            --jewellery-font-h: 'Cormorant Garamond', serif;
            --jewellery-font-b: 'Lato', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--jewellery-font-b);
            color: var(--jewellery-text);
            background: var(--jewellery-white);
        }

        .jewellery-container { margin: 0 auto; padding: 0 2rem; }

        /* ======= BANNER ======= */
        .jewellery-banner {
            position: relative;
            height: 520px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .jewellery-banner-image-wrapper {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            overflow: hidden;
        }

        .jewellery-banner-image {
            width: 100%; height: 100%;
            background-image: url('<?php echo site_base_path(); ?>/assets/jewellery-banner.jpg');
            background-size: cover;
            background-position: center;
            transition: transform 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .jewellery-banner:hover .jewellery-banner-image { transform: scale(1.08); }

        .jewellery-banner-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1;
        }

        .jewellery-banner-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: var(--jewellery-white);
            width: 100%;
        }

        .jewellery-banner-deco {
            color: var(--jewellery-gold);
            font-size: 0.72rem;
            letter-spacing: 6px;
            margin-bottom: 1.4rem;
            opacity: 0;
        }

        .jewellery-banner-title {
            font-family: var(--jewellery-font-h);
            font-size: 5rem;
            font-weight: 700;
            margin-bottom: 1.1rem;
            letter-spacing: 1px;
            text-shadow: 0 4px 28px rgba(0, 0, 0, 0.55);
            line-height: 1.08;
            opacity: 0;
        }

        .jewellery-banner-subtitle {
            font-size: 1rem;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--jewellery-gold);
            margin-bottom: 2rem;
            opacity: 0;
        }

        .jewellery-banner-desc {
            font-size: 1.05rem;
            color: rgba(255, 255, 255, 0.85);
            max-width: 600px;
            margin: 0 auto 2.2rem;
            line-height: 1.7;
            font-weight: 300;
            opacity: 0;
        }

        .jewellery-banner-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .jewellery-banner-divider-line { width: 60px; height: 1px; background: var(--jewellery-gold); opacity: 0.7; }
        .jewellery-banner-divider-diamond { width: 7px; height: 7px; background: var(--jewellery-gold); transform: rotate(45deg); }

        /* Keyframe kept for backward compat but GSAP handles banner animations */

        @keyframes jewellery-slide-up {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ======= BREADCRUMB ======= */
        .jewellery-breadcrumb-bar {
            background: var(--jewellery-white);
            border-bottom: 1px solid var(--jewellery-border);
            padding: 0.9rem 0;
        }

        .jewellery-breadcrumb-list {
            display: flex;
            list-style: none;
            gap: 0.5rem;
            color: var(--jewellery-muted);
            font-size: 0.88rem;
            align-items: center;
        }

        .jewellery-breadcrumb-list a { color: var(--jewellery-muted); text-decoration: none; transition: color 0.3s; }
        .jewellery-breadcrumb-list a:hover { color: var(--jewellery-gold); }

        /* ======= SHOP SECTION ======= */
        .jewellery-shop-wrap { padding: 2.5rem 0; }

        /* ======= TOOLBAR ======= */
        .jewellery-toolbar-bar {
            background: var(--jewellery-white);
            padding: 1.2rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            box-shadow: var(--jewellery-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            animation: jewellery-slide-up 0.6s ease-out;
        }

        .jewellery-results-label { font-weight: 600; font-size: 0.95rem; }

        .jewellery-toolbar-actions { display: flex; gap: 1rem; align-items: center; }

        .jewellery-view-switcher { display: flex; gap: 0.4rem; }

        .jewellery-view-switch-btn {
            width: 38px; height: 38px;
            border: 1px solid var(--jewellery-border);
            background: var(--jewellery-white);
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            transition: var(--jewellery-ease);
        }

        .jewellery-view-switch-btn:hover,
        .jewellery-view-switch-btn.jewellery-view-on {
            background: var(--jewellery-gold);
            color: var(--jewellery-white);
            border-color: var(--jewellery-gold);
        }

        .jewellery-sort-select {
            padding: 0.65rem 1rem;
            border: 1px solid var(--jewellery-border);
            border-radius: 8px;
            cursor: pointer;
            background: var(--jewellery-white);
            font-family: var(--jewellery-font-b);
            font-size: 0.9rem;
            min-width: 180px;
            outline: none;
        }

        .jewellery-sort-select:focus { border-color: var(--jewellery-gold); }

        /* ======= PRODUCT GRID ======= */
        .jewellery-product-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }

        .jewellery-product-card {
            background: var(--jewellery-white);
            border: 1px solid var(--jewellery-border);
            border-radius: 12px;
            overflow: hidden;
            transition: var(--jewellery-ease);
            cursor: pointer;
        }

        .jewellery-product-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--jewellery-shadow2);
            border-color: var(--jewellery-gold);
        }

        .jewellery-product-img-wrap {
            position: relative;
            width: 100%;
            padding-top: 100%;
            overflow: hidden;
            background: var(--jewellery-light);
        }

        .jewellery-product-img-wrap img {
            position: absolute;
            inset: 0;
            width: 100%; height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .jewellery-product-card:hover .jewellery-product-img-wrap img { transform: scale(1.08); }

        .jewellery-product-body { padding: 1.2rem; }

        .jewellery-product-name {
            font-family: var(--jewellery-font-h);
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--jewellery-dark);
            margin-bottom: 0.4rem;
            min-height: 2.4rem;
        }

        .jewellery-product-stars { color: #ffc107; font-size: 0.85rem; margin-bottom: 0.5rem; letter-spacing: 1px; }
        .jewellery-product-stars .empty { color: #e0d8cc; }
        .jewellery-rating-count { color: var(--jewellery-muted); font-size: 0.72rem; font-weight: 600; margin-left: 0.35rem; letter-spacing: 0; }
        .jwellery-product-disciption {
            font-size: 0.8rem;
            color: var(--jewellery-muted);
            line-height: 1.6;
            margin-bottom: 0.6rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .jewellery-product-price-row {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
        }

        .jewellery-price-main {
            font-family: var(--jewellery-font-h);
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--jewellery-gold);
        }

        .jewellery-price-strike { font-size: 0.9rem; color: var(--jewellery-muted); text-decoration: line-through; }

        .jewellery-btn-group { display: flex; gap: 0.5rem; }

        .jewellery-cart-btn {
            flex: 1;
            padding: 0.7rem 0.5rem;
            background: var(--jewellery-dark);
            color: var(--jewellery-white);
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-family: var(--jewellery-font-b);
            cursor: pointer;
            transition: var(--jewellery-ease);
            text-transform: uppercase;
            font-size: 0.78rem;
            letter-spacing: 0.5px;
        }

        .jewellery-cart-btn:hover { background: var(--jewellery-gold); transform: translateY(-2px); }

        .jewellery-view-btn {
            flex: 1;
            padding: 0.7rem 0.5rem;
            background: var(--jewellery-white);
            color: var(--jewellery-dark);
            border: 2px solid var(--jewellery-dark);
            border-radius: 6px;
            font-weight: 700;
            font-family: var(--jewellery-font-b);
            cursor: pointer;
            transition: var(--jewellery-ease);
            text-transform: uppercase;
            font-size: 0.78rem;
            letter-spacing: 0.5px;
            text-decoration: none;
            text-align: center;
        }

        .jewellery-view-btn:hover {
            background: var(--jewellery-gold);
            color: var(--jewellery-white);
            border-color: var(--jewellery-gold);
            transform: translateY(-5px);
        }

        /* ======= RESPONSIVE ======= */
        @media (max-width: 1200px) {
            .jewellery-product-grid { grid-template-columns: repeat(3, 1fr); }
            .jewellery-banner-title { font-size: 3.8rem; }
        }

        @media (max-width: 992px) { .jewellery-product-grid { grid-template-columns: repeat(2, 1fr); } }

        @media (max-width: 768px) {
            .jewellery-banner { height: 400px; }
            .jewellery-banner-title { font-size: 2.8rem; }
            .jewellery-banner-subtitle { font-size: 0.8rem; letter-spacing: 2px; }
            .jewellery-banner-desc { font-size: 0.92rem; padding: 0 1rem; }
            .jewellery-container { padding: 0 1.25rem; }
        }

        @media (max-width: 576px) {
            .jewellery-banner { height: 340px; }
            .jewellery-banner-title { font-size: 2rem; }
            .jewellery-banner-deco { display: none; }
            .jewellery-banner-desc { display: none; }
            .jewellery-product-grid { grid-template-columns: repeat(2, 1fr); gap: 1rem; }
            .jewellery-container { padding: 0 1rem; }
            .jewellery-toolbar-bar { padding: 1rem; }
            /* Toolbar stacks on phones */
            .jewellery-toolbar-actions { width: 100%; justify-content: space-between; }
            .jewellery-sort-select { min-width: 0; flex: 1; }
        }

        @media (max-width: 400px) {
            .jewellery-banner-title { font-size: 1.7rem; }
            .jewellery-product-grid { grid-template-columns: 1fr; }
        }

        /* ── Premium Card Hover Effects ── */
        .jewellery-product-card {
            position: relative;
            will-change: transform;
            transform-style: preserve-3d;
        }
        .jewellery-product-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 12px;
            opacity: 0;
            transition: opacity 0.4s ease;
            box-shadow: 0 0 30px rgba(212,165,116,0.15), 0 0 60px rgba(212,165,116,0.05);
            pointer-events: none;
        }
        .jewellery-product-card:hover::after { opacity: 1; }
        .jewellery-product-img-wrap img { transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94); }
        .jewellery-product-card:hover .jewellery-product-img-wrap img { transform: scale(1.15); }
        .jewellery-product-body { transition: transform 0.3s ease; }
        .jewellery-product-card:hover .jewellery-product-body { transform: translateY(-2px); }
        .jewellery-cart-btn, .jewellery-view-btn {
            position: relative; overflow: hidden;
            transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .jewellery-cart-btn:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(212,165,116,0.35); }
        .jewellery-view-btn:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
        .jewellery-toolbar-bar { transition: transform 0.4s ease, box-shadow 0.4s ease; }

        /* ── Pagination ── */
        .jewellery-pagination-wrap { margin-top: 3rem; display: flex; justify-content: center; }
        .pagination-nav { display: inline-block; }
        .pagination-list { display: flex; list-style: none; gap: 0.4rem; align-items: center; flex-wrap: wrap; }
        .pagination-item { margin: 0; }
        .pagination-link {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 40px; height: 40px; padding: 0 0.8rem;
            border: 1px solid var(--jewellery-border); border-radius: 8px;
            background: var(--jewellery-white); color: var(--jewellery-text);
            font-size: 0.9rem; font-weight: 600; text-decoration: none;
            transition: var(--jewellery-ease);
        }
        .pagination-link:hover { border-color: var(--jewellery-gold); color: var(--jewellery-gold); }
        .pagination-item.active .pagination-link {
            background: var(--jewellery-gold); color: var(--jewellery-white); border-color: var(--jewellery-gold);
        }
        .pagination-item.disabled .pagination-link { opacity: 0.4; cursor: not-allowed; pointer-events: none; }
        .pagination-ellipsis span { display: inline-flex; align-items: center; min-width: 30px; color: var(--jewellery-muted); }
    </style>

    <!-- ===== BANNER ===== -->
    <section class="jewellery-banner">
        <div class="jewellery-banner-image-wrapper">
            <div class="jewellery-banner-image"></div>
        </div>
        <div class="jewellery-banner-overlay"></div>
        <div class="jewellery-container jewellery-banner-content">
            <p class="jewellery-banner-deco" data-aos="fade-down" data-aos-duration="600">◆ ─── ◆ ─── ◆</p>
            <h1 class="jewellery-banner-title" data-aos="fade-up" data-aos-duration="800">Jewelry & Accessories</h1>
            <p class="jewellery-banner-subtitle" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">Timeless Elegance in Every Piece</p>
            <p class="jewellery-banner-desc" data-aos="fade-up" data-aos-duration="800" data-aos-delay="350">
                Discover our exquisite collection of handcrafted jewelry — from sparkling diamonds
                to lustrous pearls, each piece tells a story of beauty and craftsmanship.
            </p>
            <div class="jewellery-banner-divider">
                <div class="jewellery-banner-divider-line"></div>
                <div class="jewellery-banner-divider-diamond"></div>
                <div class="jewellery-banner-divider-line"></div>
            </div>
        </div>
    </section>

    <!-- ===== BREADCRUMB ===== -->
    <div class="jewellery-breadcrumb-bar">
        <div class="jewellery-container">
            <ul class="jewellery-breadcrumb-list">
                <li><a href="../index.php">Home</a></li>
                <li>›</li>
                <li>Jewelry</li>
            </ul>
        </div>
    </div>

    <!-- ===== SHOP SECTION ===== -->
    <section class="jewellery-shop-wrap">
        <div class="jewellery-container">

            <?= render_product_filters($filter_options, false); ?>

            <div class="jewellery-toolbar-bar" data-aos="fade-up" data-aos-duration="600">
                <div class="jewellery-results-label">
                    Showing <?php echo $pagination['total']; ?> products (Page <?php echo $pagination['page']; ?>/<?php echo $pagination['pages']; ?>)
                </div>
                <div class="jewellery-toolbar-actions">
                    <div class="jewellery-view-switcher">
                        <button class="jewellery-view-switch-btn jewellery-view-on">⊞</button>
                        <button class="jewellery-view-switch-btn">☰</button>
                    </div>
                    <label for="jewellerySort" class="sr-only" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Sort products</label>
                    <select id="jewellerySort" class="jewellery-sort-select" aria-label="Sort products" onchange="window.location.href='jewellery.php?sort='+this.value">
                        <option value="featured" <?php echo $sort == 'featured' ? 'selected' : ''; ?>>Sort by: Featured</option>
                        <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    </select>
                </div>
            </div>

            <div class="jewellery-product-grid" id="productsGrid">
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $row): ?>
                        <div class="jewellery-product-card">
                            <div class="jewellery-product-img-wrap">
                                <?php echo product_sale_badge($row); ?>
                                <img<?= lazy_attr(); ?> src="<?php echo product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>" alt="<?php echo h($row['product_name']); ?>">
                                <a href="../actions/toggle-wishlist.php?product_id=<?= (int)$row['product_id'] ?>&redirect_url=<?= urlencode($_SERVER['REQUEST_URI']) ?>&token=<?= csrf_token() ?>"
                                    class="card-wishlist-btn<?= isset($wishlist_ids[(int)$row['product_id']]) ? ' active' : '' ?>"
                                    title="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'Remove from Wishlist' : 'Add to Wishlist' ?>"
                                    aria-label="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                                    <i class="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'fas' : 'far' ?> fa-heart" aria-hidden="true"></i>
                                </a>
                            </div>
                            <div class="jewellery-product-body">
                                <div class="jewellery-product-name"><?php echo h($row['product_name']); ?></div>
                                <div class="jwellery-product-disciption">
                                    <?php echo strlen($row['product_description']) > 120 ? substr(h($row['product_description']), 0, 120) . '...' : h($row['product_description']); ?>
                                </div>
                                <div class="jewellery-product-stars" role="img" aria-label="Rated <?= number_format((float)($row['avg_rating'] ?? 0), 1); ?> out of 5 stars">
                                    <?= str_repeat('★', round((float)($row['avg_rating'] ?? 0))); ?><span class="empty"><?= str_repeat('★', 5 - round((float)($row['avg_rating'] ?? 0))); ?></span>
                                    <?php if ((int)($row['review_count'] ?? 0) > 0): ?><span class="jewellery-rating-count">(<?= (int)$row['review_count']; ?>)</span><?php endif; ?>
                                </div>
                                <div class="jewellery-product-price-row">
                                    <span class="jewellery-price-main"><?php echo product_price_html($row); ?></span>
                                </div>
                                <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>
                                <form action="../actions/add-to-cart.php" method="POST" onsubmit="setTimeout(()=>notifyAddToCart(<?= h(json_encode($row['product_name'])) ?>),100)">
                                    <?= csrf_field(); ?>
                                    <div class="jewellery-btn-group">
                                        <input type="hidden" name="qty" value="1">
                                        <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                                        <input type="hidden" name="redirect_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                                        <button type="button" class="card-compare-btn"
                                            data-compare="<?= h(json_encode(['id' => (int)$row['product_id'], 'name' => $row['product_name'], 'price' => number_format(product_effective_price($row)), 'image' => product_image_url($row['product_image'], $row['product_name'], $row['product_cat']), 'url' => 'product-detail.php?id=' . (int)$row['product_id']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                            title="Add to Compare" aria-label="Add to Compare">
                                            <i class="fas fa-balance-scale" aria-hidden="true"></i>
                                        </button>
                                        <?php if (product_is_out($row)): ?>
                                            <button type="button" class="jewellery-cart-btn" disabled style="opacity:.55;cursor:not-allowed;background:#9aa0a6;box-shadow:none;">Out of Stock</button>
                                        <?php else: ?>
                                            <button type="submit" name="cart" class="jewellery-cart-btn">Add to Cart</button>
                                        <?php endif; ?>
                                        <a href="product-detail.php?id=<?php echo $row['product_id']; ?>" class="jewellery-view-btn">View Details</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column:1/-1;text-align:center;padding:4rem 2rem;color:var(--jewellery-muted)">
                        <i class="fas fa-gem" style="font-size:3rem;opacity:.4;margin-bottom:1rem;display:block"></i>
                        <h3 style="font-family:var(--jewellery-font-h);font-size:1.5rem;color:var(--jewellery-dark);margin-bottom:.5rem">No jewellery found</h3>
                        <p style="margin-bottom:1.5rem">Check back soon for new arrivals</p>
                        <a href="jewellery.php" style="display:inline-block;padding:.8rem 2rem;background:var(--jewellery-dark);color:#fff;text-decoration:none;border-radius:8px;font-weight:600">Refresh</a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($pagination['pages'] > 1): ?>
            <div class="jewellery-pagination-wrap">
                <?= pagination_links($pagination); ?>
            </div>
            <?php endif; ?>

            <?= product_filters_end(); ?>

        </div>
    </section>

    <?php include "../includes/footer.php"; ?>

</body>

</html>