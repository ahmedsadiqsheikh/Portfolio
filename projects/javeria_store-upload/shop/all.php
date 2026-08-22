<?php
$root_path = "../";
include_once __DIR__ . "/../includes/helpers.php";
include_once __DIR__ . "/../includes/product-filters.php";
include "../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
ensure_product_attr_columns($connect);

// ── Search + Sort params ──
// NOTE: read the raw query string here — escaping happens ONCE below (in $like),
// and display/URL output uses h()/urlencode() on the un-escaped raw value.
$search_q = trim((string)($_GET['q'] ?? ''));
$sort     = (string)($_GET['sort'] ?? 'featured');

switch ($sort) {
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

// Search WHERE clause (bound as a prepared parameter — never interpolated)
$where_parts = [];
$paginate_params = [];
if ($search_q !== '') {
    $like_term = sql_like_param($search_q);
    $where_parts[] = "(product_name LIKE ? OR product_description LIKE ?)";
    $paginate_params[] = $like_term;
    $paginate_params[] = $like_term;
}

// ── Product filters: price / category / brand / rating / color / size ──
$filters = product_filters_where(true); // Shop All page includes the Category filter
$where_parts = array_merge($where_parts, $filters['where_list']);
$paginate_params = array_merge($paginate_params, $filters['params']);
$where_sql = !empty($where_parts) ? ' WHERE ' . implode(' AND ', $where_parts) : '';

// ── SEO (search results are noindex to avoid duplicate thin pages) ──
if ($search_q !== '') {
    $seo_title  = 'Search: ' . $search_q . ' - Javeria Store';
    $seo_desc   = 'Search results for "' . $search_q . '" at Javeria Store. Find cosmetics and jewellery matching your search.';
    $seo_robots = 'noindex, follow';
} else {
    $seo_title  = 'Shop All Products - Javeria Store | Cosmetics & Jewellery';
    $seo_desc   = 'Browse our complete collection of premium cosmetics and handcrafted jewellery. Shop beauty products, skincare, makeup, and accessories online.';
    $seo_robots = 'index, follow';
}
$seo_type   = 'website';
$seo_schema = 'webpage';

include "../includes/nav.php";
?>
<?php
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$base_sql = "SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at,
               (SELECT COALESCE(ROUND(AVG(r.rating),1),0) FROM reviews r WHERE r.product_id = products.product_id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.product_id = products.product_id) AS review_count
               FROM products $where_sql $order";
$pagination = paginate($connect, $base_sql, $per_page, $page, $paginate_params);
$rows = $pagination['rows'];

// Filter options for the sidebar (whole catalog scope on Shop All)
$filter_options = product_filter_options($connect);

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

        .container {
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Banner */
        .shop-banner {
            position: relative;
            height: 500px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--color-white);
        }

        .shop-banner-image-wrapper {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .shop-banner-image {
            width: 100%;
            height: 100%;
            background-image: url('<?php echo site_base_path(); ?>/assets/banners/shop-all.jpg');
            background-size: cover;
            background-position: center;
            transition: transform 0.6s ease;
        }

        .shop-banner:hover .shop-banner-image {
            transform: scale(1.1);
        }

        .shop-banner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1;
        }

        .shop-banner-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .shop-banner h1 {
            font-family: var(--font-display);
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            opacity: 0;
            text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.5);
        }

        .shop-banner p {
            font-size: 1.3rem;
            opacity: 0;
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 0.5);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Breadcrumb */
        .breadcrumb {
            padding: 1.5rem 0;
            background: var(--color-white);
            border-bottom: 1px solid var(--color-border);
        }

        .breadcrumb-list {
            display: flex;
            list-style: none;
            gap: 0.5rem;
            color: var(--color-text-light);
            flex-wrap: wrap;
        }

        .breadcrumb-list a {
            color: var(--color-text-light);
            text-decoration: none;
            transition: var(--transition);
        }

        .breadcrumb-list a:hover {
            color: var(--color-accent);
        }

        /* Shop */
        .shop-all-section {
            padding: 3rem 0;
        }

        /* Toolbar */
        .shop-all-products-toolbar {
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

        .shop-all-results-info {
            font-weight: 600;
            color: var(--color-text);
        }

        .shop-all-toolbar-right {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .shop-all-view-toggle {
            display: flex;
            gap: 0.5rem;
        }

        .shop-all-view-btn {
            width: 40px;
            height: 40px;
            border: 1px solid var(--color-border);
            background: var(--color-white);
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1.1rem;
        }

        .shop-all-view-btn:hover,
        .shop-all-view-btn.active {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }

        .sho-all-sort-select {
            padding: 0.7rem 1rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            font-size: 0.95rem;
            cursor: pointer;
            background: var(--color-white);
            transition: var(--transition);
            min-width: 180px;
        }

        .sho-all-sort-select:focus {
            outline: none;
            border-color: var(--color-accent);
        }

        /* Products Grid */
        .shop-all-products-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }

        .shop-all-product-card {
            background: var(--color-white);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
        }

        .shop-all-product-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-hover);
            border-color: var(--color-accent);
        }

        .shop-all-product-image {
            position: relative;
            width: 100%;
            padding-top: 100%;
            overflow: hidden;
            background: var(--color-secondary);
        }

        .shop-all-product-image img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .shop-allproduct-info {
            padding: 1.2rem;
        }

        .shop-all-product-name {
            font-family: var(--font-display);
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 0.5rem;
            min-height: 2.5rem;
        }

        .shop-all-product-rating {
            color: #ffd700;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            letter-spacing: 1px;
        }

        .shop-all-product-rating .empty {
            color: #e0d8cc;
        }

        .shop-all-rating-count {
            color: var(--color-text-light);
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 0.35rem;
            letter-spacing: 0;
        }

        .shop-all-product-disciption {
            font-size: 0.82rem;
            color: var(--color-text-light);
            line-height: 1.6;
            margin-bottom: 0.6rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .shop-all-product-price {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .shop-all-current-price {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-accent);
        }

        .shop-all-card-btns {
            display: flex;
            gap: 0.5rem;
        }

        .shop-all-add-to-cart {
            flex: 1;
            padding: 0.7rem 0.5rem;
            background: var(--color-primary);
            color: var(--color-white);
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.82rem;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .shop-all-add-to-cart:hover {
            background: var(--color-accent);
        }

        .shop-all-view-details {
            flex: 1;
            padding: 0.7rem 0.5rem;
            background: var(--color-white);
            color: var(--color-primary);
            border: 2px solid var(--color-primary);
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.82rem;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-decoration: none;
            text-align: center;
        }

        .shop-all-view-details:hover {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .shop-all-products-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 992px) {
            .shop-all-products-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .shop-banner {
                height: 400px;
            }

            .shop-banner h1 {
                font-size: 2.5rem;
            }

            .shop-banner p {
                font-size: 1.1rem;
            }

            .shop-all-products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.2rem;
            }

            .container {
                padding: 0 1.25rem;
            }
        }

        @media (max-width: 576px) {
            .shop-banner {
                height: 350px;
            }

            .shop-banner h1 {
                font-size: 2rem;
            }

            .container {
                padding: 0 1rem;
            }

            /* Toolbar stacks on phones */
            .shop-all-toolbar-right {
                width: 100%;
                justify-content: space-between;
            }

            .sho-all-sort-select {
                min-width: 0;
                flex: 1;
            }
        }

        @media (max-width: 400px) {
            .shop-all-products-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ── Card Hover Effects ── */
        .shop-all-product-card {
            position: relative;
        }
        .shop-all-product-card .shop-all-product-image img {
            transition: transform 0.4s ease;
        }
        .shop-all-product-card:hover .shop-all-product-image img {
            transform: scale(1.05);
        }
        .shop-allproduct-info {
            position: relative;
            z-index: 1;
        }
        .shop-all-add-to-cart:hover {
            background: var(--color-accent);
        }
        .shop-all-view-details:hover {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }

        /* ── Pagination ── */
        .shop-pagination-wrap {
            margin-top: 3rem;
            display: flex;
            justify-content: center;
        }
        .pagination-nav { display: inline-block; }
        .pagination-list {
            display: flex;
            list-style: none;
            gap: 0.4rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .pagination-item { margin: 0; }
        .pagination-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            padding: 0 0.8rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            background: var(--color-white);
            color: var(--color-text);
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
        }
        .pagination-link:hover { border-color: var(--color-accent); color: var(--color-accent); }
        .pagination-item.active .pagination-link {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }
        .pagination-item.disabled .pagination-link {
            opacity: 0.4;
            cursor: not-allowed;
            pointer-events: none;
        }
        .pagination-ellipsis span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 30px;
            color: var(--color-text-light);
        }
    </style>

    <script>
        // Grid / List view toggle (accessibility: buttons announce pressed state)
        (function() {
            const grid = document.getElementById('productsGrid');
            const btns = document.querySelectorAll('.shop-all-view-toggle .shop-all-view-btn');
            if (!grid || !btns.length) return;
            btns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const isList = this.textContent.trim() === '☰';
                    btns.forEach(b => {
                        b.classList.toggle('active', b === this);
                        b.setAttribute('aria-pressed', b === this ? 'true' : 'false');
                    });
                    grid.classList.toggle('list-view', isList);
                });
            });
        })();
    </script>
    <style>
        .shop-all-products-grid.list-view { grid-template-columns: 1fr !important; }
        .shop-all-products-grid.list-view .shop-all-product-card { display: flex !important; flex-direction: row; align-items: center; gap: 1rem; }
        .shop-all-products-grid.list-view .shop-all-product-card .shop-all-product-image,
        .shop-all-products-grid.list-view .shop-all-product-card .shop-allproduct-info { flex: 1; min-width: 0; }
    </style>

    <!-- Banner -->
    <section class="shop-banner">
        <div class="shop-banner-image-wrapper">
            <div class="shop-banner-image"></div>
        </div>
        <div class="shop-banner-overlay"></div>
        <div class="container">
            <div class="shop-banner-content">
                <h1 data-aos="fade-up" data-aos-duration="800">Shop All Products</h1>
                <p data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">Discover Our Complete Collection of Jewelry & Beauty</p>
            </div>
        </div>
    </section>

    <!-- Breadcrumb -->
    <section class="breadcrumb">
        <div class="container">
            <ul class="breadcrumb-list">
                <li><a href="../index.php">Home</a></li>
                <li>›</li>
                <li>Shop All Products</li>
            </ul>
        </div>
    </section>

    <!-- Shop Section -->
    <section class="shop-all-section">
        <div class="container">

            <?= render_product_filters($filter_options, true); ?>

            <div class="shop-all-products-toolbar" data-aos="fade-up" data-aos-duration="600">
                <div class="shop-all-results-info">
                    <?php if ($search_q !== ''): ?>
                        <?= $pagination['total']; ?> result<?= $pagination['total'] !== 1 ? 's' : ''; ?> for "<strong><?= h($search_q); ?></strong>" (Page <?php echo $pagination['page']; ?>/<?php echo $pagination['pages']; ?>)
                        <a href="all.php" style="color:var(--color-accent);margin-left:.5rem;font-size:.8rem;text-decoration:none">✕ Clear</a>
                    <?php else: ?>
                        Showing <?php echo $pagination['total']; ?> products (Page <?php echo $pagination['page']; ?>/<?php echo $pagination['pages']; ?>)
                    <?php endif; ?>
                </div>
                <div class="shop-all-toolbar-right">
                    <div class="shop-all-view-toggle" role="group" aria-label="Change product display">
                        <button type="button" class="shop-all-view-btn active" aria-label="Grid view" aria-pressed="true">⊞</button>
                        <button type="button" class="shop-all-view-btn" aria-label="List view" aria-pressed="false">☰</button>
                    </div>
                    <label for="shopAllSort" class="sr-only" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Sort products</label>
                    <select id="shopAllSort" class="sho-all-sort-select" aria-label="Sort products" onchange="window.location.href='all.php?<?= $search_q !== '' ? 'q=' . urlencode($search_q) . '&' : ''; ?>sort='+this.value">
                        <option value="featured" <?= $sort == 'featured' ? 'selected' : ''; ?>>Sort by: Featured</option>
                        <option value="price_low" <?= $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?= $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="newest" <?= $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    </select>
                </div>
            </div>

            <div class="shop-all-products-grid" id="productsGrid">
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $row): ?>
                        <div class="shop-all-product-card">
                            <div class="shop-all-product-image">
                                <?php echo product_sale_badge($row); ?>
                                <img<?= lazy_attr(); ?> src="<?php echo product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>" alt="<?php echo h($row['product_name']); ?>">
                                <a href="../actions/toggle-wishlist.php?product_id=<?= (int)$row['product_id'] ?>&redirect_url=<?= urlencode($_SERVER['REQUEST_URI']) ?>&token=<?= csrf_token() ?>"
                                    class="card-wishlist-btn<?= isset($wishlist_ids[(int)$row['product_id']]) ? ' active' : '' ?>"
                                    title="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'Remove from Wishlist' : 'Add to Wishlist' ?>"
                                    aria-label="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'Remove from wishlist' : 'Add to wishlist' ?>">
                                    <i class="<?= isset($wishlist_ids[(int)$row['product_id']]) ? 'fas' : 'far' ?> fa-heart" aria-hidden="true"></i>
                                </a>
                            </div>
                            <div class="shop-allproduct-info">
                                <div class="shop-all-product-name"><?php echo h($row['product_name']); ?></div>
                                <div class="shop-all-product-disciption">
                                    <?php echo strlen($row['product_description']) > 120 ? substr(h($row['product_description']), 0, 120) . '...' : h($row['product_description']); ?>
                                </div>
                                <div class="shop-all-product-rating" role="img" aria-label="Rated <?= number_format((float)($row['avg_rating'] ?? 0), 1); ?> out of 5 stars">
                                    <?= str_repeat('★', round((float)($row['avg_rating'] ?? 0))); ?><span class="empty"><?= str_repeat('★', 5 - round((float)($row['avg_rating'] ?? 0))); ?></span>
                                    <?php if ((int)($row['review_count'] ?? 0) > 0): ?><span class="shop-all-rating-count">(<?= (int)$row['review_count']; ?>)</span><?php endif; ?>
                                </div>
                                <div class="shop-all-product-price">
                                    <span class="shop-all-current-price"><?php echo product_price_html($row); ?></span>
                                </div>
                                <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>
                                <form action="../actions/add-to-cart.php" method="POST" onsubmit="setTimeout(()=>notifyAddToCart(<?= h(json_encode($row['product_name'])) ?>),100)">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                                    <input type="hidden" name="redirect_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <div class="shop-all-card-btns">
                                        <button type="button" class="card-compare-btn"
                                            data-compare="<?= h(json_encode(['id' => (int)$row['product_id'], 'name' => $row['product_name'], 'price' => number_format(product_effective_price($row)), 'image' => product_image_url($row['product_image'], $row['product_name'], $row['product_cat']), 'url' => 'product-detail.php?id=' . (int)$row['product_id']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)); ?>"
                                            title="Add to Compare" aria-label="Add to Compare">
                                            <i class="fas fa-balance-scale" aria-hidden="true"></i>
                                        </button>
                                        <?php if (product_is_out($row)): ?>
                                            <button type="button" class="shop-all-add-to-cart" disabled style="opacity:.55;cursor:not-allowed;background:#9aa0a6;box-shadow:none;">Out of Stock</button>
                                        <?php else: ?>
                                            <button type="submit" name="cart" class="shop-all-add-to-cart">Add to Cart</button>
                                        <?php endif; ?>
                                        <a href="product-detail.php?id=<?php echo $row['product_id']; ?>" class="shop-all-view-details">View Details</a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column:1/-1;text-align:center;padding:4rem 2rem;color:var(--color-text-light)">
                        <i class="fas fa-box-open" style="font-size:3rem;opacity:.4;margin-bottom:1rem;display:block"></i>
                        <h3 style="font-family:var(--font-display);font-size:1.5rem;color:var(--color-primary);margin-bottom:.5rem"><?= $search_q !== '' ? 'No products match your search' : 'No products found'; ?></h3>
                        <p style="margin-bottom:1.5rem"><?= $search_q !== '' ? 'Try a different keyword, or browse the full collection.' : 'Try adjusting your filters or check back later.'; ?></p>
                        <a href="all.php" class="shop-all-view-details" style="display:inline-block;padding:.8rem 2rem">Reset Filters</a>
                    </div>
                <?php endif; ?>
            </div>



            <?php if ($pagination['pages'] > 1): ?>
            <div class="shop-pagination-wrap" data-aos="fade-up" data-aos-delay="200">
                <?= pagination_links($pagination); ?>
            </div>
            <?php endif; ?>

            <?= product_filters_end(); ?>

        </div>
    </section>

    <?php include "../includes/footer.php"; ?>

</body>

</html>