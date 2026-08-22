    <?php
    $seo_title  = 'Javeria Store - Premium Cosmetics & Jewellery';
    $seo_desc   = 'Discover exquisite beauty products and handcrafted jewelry at Javeria Store. Shop premium cosmetics, skincare, and jewellery online.';
    $seo_type   = 'website';
    $seo_schema = 'website';
    include "includes/nav.php";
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
            --transition: all 0.4s ease;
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
            color: var(--color-text);
        }

        /* ======= HERO BANNER SLIDER ======= */
        .main-hero-banner-slider {
            position: relative;
            width: 100%;
            height: 600px;
            overflow: hidden;
        }

        .main-hero-banner-slides {
            display: flex;
            width: 200%;
            height: 100%;
            transition: transform 0.8s ease-in-out;
        }

        .main-hero-banner-slide-image {
            min-width: 50%;
            height: 100%;
            position: relative;
            background-size: cover;
            background-position: center;
        }

        .main-hero-banner-slide-image::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.3);
        }

        .main-hero-banner-slide-content {
            position: absolute;
            top: 50%;
            left: 10%;
            transform: translateY(-50%);
            color: var(--color-white);
            max-width: 600px;
            z-index: 2;
        }

        .main-hero-banner-slide-subtitle {
            font-size: 1.2rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.95);
            font-weight: 700;
            display: inline-block;
            background: rgba(26, 26, 26, 0.55);
            padding: 0.45rem 1.1rem;
            border-radius: 50px;
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
        }

        .main-hero-banner-slide-title {
            font-family: var(--font-display);
            font-size: 4.5rem;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 1.5rem;
        }

        .main-hero-banner-slide-description {
            font-size: 1.2rem;
            line-height: 1.6;
            margin-bottom: 2rem;
            opacity: 0.95;
        }

        .main-hero-banner-shop-now-btn {
            display: inline-block;
            padding: 15px 40px;
            background: var(--color-accent);
            color: var(--color-white);
            text-decoration: none;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 4px;
            transition: var(--transition);
        }

        .main-hero-banner-shop-now-btn:hover {
            background: var(--color-primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* ── Hero Slider Controls ── */
        .hero-slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
            width: 52px;
            height: 52px;
            border-radius: 50%;
            border: 1.5px solid rgba(255, 255, 255, 0.35);
            background: rgba(26, 26, 26, 0.35);
            color: #fff;
            font-size: 1.3rem;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
        }
        .hero-slider-btn:hover {
            background: var(--color-accent);
            border-color: var(--color-accent);
            transform: translateY(-50%) scale(1.08);
        }
        .hero-slider-btn.prev { left: 24px; }
        .hero-slider-btn.next { right: 24px; }

        .hero-slider-dots {
            position: absolute;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 5;
            display: flex;
            gap: 10px;
        }
        .hero-slider-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            border: none;
            background: rgba(255, 255, 255, 0.45);
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 0;
        }
        .hero-slider-dot:hover { background: rgba(255, 255, 255, 0.85); transform: scale(1.15); }
        .hero-slider-dot.active {
            background: var(--color-accent);
            width: 28px;
            border-radius: 50px;
        }

        /* ── Hero Banner Responsive ── */
        @media (max-width: 992px) {
            .main-hero-banner-slider { height: 450px; }
            .main-hero-banner-slide-title { font-size: 3.2rem; }
            .main-hero-banner-slide-content { left: 5%; max-width: 500px; }
            .main-hero-banner-slide-description { font-size: 1rem; }
        }
        @media (max-width: 768px) {
            .main-hero-banner-slider { height: 380px; }
            .main-hero-banner-slide-title { font-size: 2.5rem; }
            .main-hero-banner-slide-subtitle { font-size: 0.9rem; letter-spacing: 1px; }
            .main-hero-banner-slide-description { font-size: 0.85rem; max-height: 2.8em; overflow: hidden; }
            .main-hero-banner-slide-content { left: 5%; right: 5%; max-width: none; }
            .main-hero-banner-shop-now-btn { padding: 12px 28px; font-size: 0.8rem; }
        }
        @media (max-width: 576px) {
            .main-hero-banner-slider { height: 320px; }
            .main-hero-banner-slide-title { font-size: 1.8rem; }
            .main-hero-banner-slide-subtitle { font-size: 0.75rem; letter-spacing: 2px; }
            .main-hero-banner-shop-now-btn { padding: 10px 22px; font-size: 0.7rem; }
            .main-hero-banner-slide-description { display: none; }
            .hero-slider-btn { width: 40px; height: 40px; font-size: 1rem; }
            .hero-slider-btn.prev { left: 12px; }
            .hero-slider-btn.next { right: 12px; }
            .hero-slider-dots { bottom: 18px; }
        }
        @media (max-width: 400px) {
            .main-hero-banner-slider { height: 280px; }
            .main-hero-banner-slide-title { font-size: 1.4rem; }
            .main-hero-banner-slide-content { left: 4%; right: 4%; }
        }
        @media (max-width: 320px) {
            .main-hero-banner-slider { height: 250px; }
            .main-hero-banner-slide-title { font-size: 1.2rem; }
            .main-hero-banner-shop-now-btn { padding: 8px 16px; font-size: 0.65rem; }
        }
    </style>

    <!-- Hero Banner Slider -->
    <section class="main-hero-banner-slider" data-aos="fade-in" data-aos-duration="1000">
        <div class="main-hero-banner-slides" id="bannerslides" aria-live="polite">
            <!-- Slide 1 - Cosmetics -->
            <div class="main-hero-banner-slide-image" style="background-image: url('https://images.unsplash.com/photo-1596462502278-27bfdc403348?w=1600&q=80');">
                <div class="main-hero-banner-slide-content">
                    <p class="main-hero-banner-slide-subtitle">Premium Beauty Collection</p>
                    <h1 class="main-hero-banner-slide-title">Discover Luxury Cosmetics</h1>
                    <p class="main-hero-banner-slide-description">Elevate your beauty routine with our curated selection of premium cosmetics and skincare products.</p>
                    <a href="shop/cosmetics.php" class="main-hero-banner-shop-now-btn">Shop Now</a>
                </div>
            </div>

            <!-- Slide 2 - Jewelry -->
            <div class="main-hero-banner-slide-image" style="background-image: url('<?php echo site_base_path(); ?>/assets/banners/home-jewellery.jpg');">
                <div class="main-hero-banner-slide-content">
                    <p class="main-hero-banner-slide-subtitle">Exquisite Jewelry</p>
                    <h1 class="main-hero-banner-slide-title">Timeless Elegance</h1>
                    <p class="main-hero-banner-slide-description">Explore our stunning collection of handcrafted jewelry designed to make every moment special.</p>
                    <a href="shop/jewellery.php" class="main-hero-banner-shop-now-btn">Shop Now</a>
                </div>
            </div>
        </div>

        <!-- Slider Controls -->
        <button type="button" class="hero-slider-btn prev" id="heroPrevBtn" aria-label="Previous slide" title="Previous">‹</button>
        <button type="button" class="hero-slider-btn next" id="heroNextBtn" aria-label="Next slide" title="Next">›</button>
        <div class="hero-slider-dots" id="heroDots"></div>
    </section>

    <!-- ═══ HOMEPAGE PRODUCT DATA (all sections computed once + deduped) ═══ -->
    <?php
    include_once __DIR__ . "/includes/helpers.php";
    include "config/connect.php";

    // Ensure the stock_quantity + sale_price columns exist (lazy self-heal on fresh databases)
    ensure_product_stock_column($connect);
    ensure_product_sale_column($connect);

    // ── All products, newest first — feeds the "Our Products" grid leftovers ──
    // LIMIT keeps the homepage bounded even with hundreds of products: the other
    // sections consume their picks (~28), and the remaining newest ~12 fill the
    // "Our Products" grid. The full catalog lives in shop/all.php (paginated).
    $home_all_products = cached_query($connect, "
        SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at
        FROM products ORDER BY product_id DESC LIMIT 40
    ", 'home_our_products', 300);

    // ── Top Best Selling — most sold (limit 10) ──
    $home_top_selling = cached_query($connect, "
        SELECT products.product_id, products.product_name, products.product_price, products.sale_price, products.product_image,
               products.product_description, products.product_cat, products.stock_quantity, SUM(order_items.product_quantity) AS total_sold
        FROM order_items
        JOIN products ON order_items.product_id = products.product_id
        GROUP BY order_items.product_id
        ORDER BY total_sold DESC
        LIMIT 20
    ", 'home_top_products', 300);

    // ── Best Sellers — top 4 most ordered ──
    $home_best = cached_query($connect, "
        SELECT p.product_id, p.product_name, p.product_description, p.product_price, p.sale_price, p.product_image, p.product_cat, p.featured_products, p.stock_quantity, p.created_at, COUNT(oi.product_id) AS order_count
        FROM products p
        LEFT JOIN order_items oi ON oi.product_id = p.product_id
        GROUP BY p.product_id
        ORDER BY order_count DESC
        LIMIT 20
    ", 'home_bestsellers', 300);

    // ── Trending — top 4 most reviewed ──
    $home_trend = cached_query($connect, "
        SELECT p.product_id, p.product_name, p.product_description, p.product_price, p.sale_price, p.product_image, p.product_cat, p.featured_products, p.stock_quantity, p.created_at, COUNT(r.review_id) AS review_count, COALESCE(ROUND(AVG(r.rating),1),0) AS avg_r
        FROM products p
        LEFT JOIN reviews r ON r.product_id = p.product_id
        GROUP BY p.product_id
        ORDER BY review_count DESC, avg_r DESC
        LIMIT 20
    ", 'home_trending', 300);

    // ── Flash Sale — active flash products ──
    $home_flash = cached_query($connect, "
        SELECT p.product_id, p.product_name, p.product_description, p.product_price, p.product_image, p.product_cat, p.featured_products, p.stock_quantity, p.created_at, fs.discount_percent, fs.end_time
        FROM flash_sales fs
        JOIN products p ON p.product_id = fs.product_id
        WHERE fs.is_active=1 AND fs.start_time <= NOW() AND fs.end_time > NOW()
        LIMIT 4
    ", 'home_flash_sales', 120);

    // ── Featured (featured_products flag) ──
    $home_featured = cached_query($connect, "
        SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at
        FROM products WHERE featured_products = 1 ORDER BY product_id DESC LIMIT 10
    ", 'home_featured', 300);

    // ── Deduplicate: every product appears exactly ONCE on the homepage ──
    // Small sections consume their products first; "Our Products" then shows the rest,
    // so all 30 products are visible without any single product repeating.
    $home_shown = [];
    $home_mark = function (&$rows) use (&$home_shown) {
        foreach ($rows as $r) { $home_shown[$r['product_id']] = true; }
    };
    $home_exclude = function ($rows) use (&$home_shown) {
        $out = [];
        foreach ($rows as $r) {
            if (!isset($home_shown[$r['product_id']])) { $out[] = $r; }
        }
        return $out;
    };

    // Each section takes its slice from a larger candidate pool (LIMIT 20 in the queries)
    // so that even when earlier sections consume the top products, later sections still
    // have enough "next best" products to stay filled — and nothing ever repeats.
    $home_mark($home_flash);
    $home_top_selling = array_slice($home_exclude($home_top_selling), 0, 10);
    $home_mark($home_top_selling);
    $home_best = array_slice($home_exclude($home_best), 0, 4);
    $home_mark($home_best);
    $home_trend = array_slice($home_exclude($home_trend), 0, 4);
    $home_mark($home_trend);
    $home_featured = array_slice($home_exclude($home_featured), 0, 6);
    $home_mark($home_featured);
    $home_our_products = $home_exclude($home_all_products);

    // Hand the pre-computed, deduped sets to the included section partials
    $GLOBALS['home_top_selling']     = $home_top_selling;
    $GLOBALS['home_our_products']    = $home_our_products;
    $GLOBALS['home_featured_products'] = $home_featured;
    ?>

    <?php
    include "includes/top-products.php";
    ?>
    <?php
    include "includes/our-products.php";
    ?>

    <!-- Flash Sale Section -->
    <?php if (count($home_flash) > 0): ?>
    <style>
        .fs-section{padding:3rem 0;background:linear-gradient(135deg,#1a1a1a,#2d1810);margin:2rem 0}
        .fs-container{max-width:1260px;margin:0 auto;padding:0 2rem}
        .fs-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:2rem}
        .fs-title{font-family:var(--font-display);font-size:2rem;font-weight:700;color:#d4a574;display:flex;align-items:center;gap:.8rem}
        .fs-title i{color:#ef4444;animation:pulse 1.5s infinite}
        @keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.15)}}
        .fs-timer{display:flex;align-items:center;gap:.5rem;background:rgba(255,255,255,.1);padding:.6rem 1.2rem;border-radius:50px}
        .fs-timer-unit{background:rgba(255,255,255,.15);padding:.3rem .6rem;border-radius:6px;color:#fff;font-weight:700;font-size:1.2rem;font-family:monospace;display:inline-flex;flex-direction:column;align-items:center;line-height:1}
        .fs-timer-label{font-size:.5rem;text-transform:uppercase;color:rgba(255,255,255,.5);letter-spacing:1px;margin-top:2px}
        .fs-timer-sep{color:#d4a574;font-weight:700;font-size:1.2rem}
        .fs-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.2rem}
        .fs-card{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:14px;overflow:hidden;transition:all .3s;text-decoration:none;color:#fff;position:relative}
        .fs-card:hover{transform:translateY(-6px);border-color:#d4a574;box-shadow:0 8px 40px rgba(0,0,0,.3)}
        .fs-badge{position:absolute;top:.6rem;right:.6rem;background:#ef4444;color:#fff;padding:.3rem .6rem;border-radius:6px;font-size:.7rem;font-weight:700;z-index:2}
        .fs-card-img{width:100%;padding-top:100%;position:relative;overflow:hidden;background:rgba(0,0,0,.2)}
        .fs-card-img img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:all .3s}
        .fs-card:hover .fs-card-img img{transform:scale(1.08)}
        .fs-card-info{padding:1rem}
        .fs-card-name{font-family:var(--font-display);font-size:1rem;font-weight:600;margin-bottom:.3rem}
        .fs-card-prices{display:flex;align-items:center;gap:.6rem}
        .fs-card-old{color:rgba(255,255,255,.4);text-decoration:line-through;font-size:.85rem}
        .fs-card-new{font-family:var(--font-display);font-size:1.2rem;font-weight:700;color:#d4a574}
        @media(max-width:900px){.fs-grid{grid-template-columns:repeat(2,1fr)}.fs-header{flex-direction:column;align-items:flex-start}}
        @media(max-width:576px){.fs-grid{grid-template-columns:1fr}}
    </style>
    <section class="fs-section" data-aos="fade-up" data-aos-duration="700">
        <div class="fs-container">
            <div class="fs-header">
                <h2 class="fs-title" data-aos="fade-right" data-aos-duration="600"><i class="fas fa-bolt"></i> Flash Sale</h2>
                <div class="fs-timer" id="flashSaleTimer">
                    <span style="color:#fff;font-size:.8rem;margin-right:.3rem">Ends in:</span>
                    <span style="color:#fff" id="fsCountdown">Loading...</span>
                </div>
            </div>
            <div class="fs-grid">
                <?php $fs_end = ''; foreach ($home_flash as $fs): 
                    $fs_end = $fs['end_time'];
                    $discounted = $fs['product_price'] * (1 - $fs['discount_percent']/100);
                ?>
                    <a href="shop/product-detail.php?id=<?= $fs['product_id']; ?>" class="fs-card">
                        <span class="fs-badge">-<?= round($fs['discount_percent']); ?>%</span>
                        <div class="fs-card-img">
                            <img <?= lazy_attr(); ?> src="<?= product_image_url($fs['product_image'], $fs['product_name'], $fs['product_cat']); ?>" alt="<?= h($fs['product_name']); ?>">
                        </div>
                        <div class="fs-card-info">
                            <div class="fs-card-name"><?= h($fs['product_name']); ?></div>
                            <div class="fs-card-prices">
                                <span class="fs-card-old">Rs. <?= number_format($fs['product_price']); ?></span>
                                <span class="fs-card-new">Rs. <?= number_format($discounted); ?></span>
                            </div>
                            <?= product_stock_badge($fs['stock_quantity'] ?? null); ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const endTime = '<?= $fs_end; ?>';
            if (endTime && typeof initFlashSaleTimer !== 'undefined') {
                initFlashSaleTimer(endTime, 'fsCountdown');
            }
        });
    </script>
    <?php endif; ?>

    <!-- Best Sellers -->
    <?php if (count($home_best) > 0): ?>
    <style>
        .bs-section{padding:3rem 0}
        .bs-container{max-width:1260px;margin:0 auto;padding:0 2rem}
        .bs-hd{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--color-primary);position:relative;padding-bottom:.75rem;width:fit-content;margin-bottom:.3rem}
        .bs-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--color-accent);border-radius:2px}
        .bs-sub{color:var(--color-text-light);margin-bottom:2rem}
        .bs-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5rem}
        .bs-card{background:var(--color-white);border-radius:14px;overflow:hidden;border:1px solid var(--color-border);transition:all .3s;text-decoration:none;color:var(--color-text)}
        .bs-card:hover{transform:translateY(-6px);box-shadow:var(--shadow-hover);border-color:var(--color-accent)}
        .bs-card-img{width:100%;padding-top:100%;position:relative;overflow:hidden;background:var(--color-secondary)}
        .bs-card-img img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:all .3s}
        .bs-card:hover .bs-card-img img{transform:scale(1.08)}
        .bs-card-info{padding:1rem}
        .bs-card-name{font-family:var(--font-display);font-size:1rem;font-weight:600;margin-bottom:.3rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .bs-card-price{font-family:var(--font-display);font-size:1.2rem;font-weight:700;color:var(--color-accent)}
        .bs-badge{display:inline-block;background:var(--color-accent);color:#fff;font-size:.6rem;font-weight:700;padding:.2rem .6rem;border-radius:4px;text-transform:uppercase;letter-spacing:.5px;margin-bottom:.3rem}
        @media(max-width:900px){.bs-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:576px){.bs-grid{grid-template-columns:1fr}}
    </style>
    <section class="bs-section" data-aos="fade-up" data-aos-duration="700">
        <div class="bs-container">
            <h2 class="bs-hd" data-aos="fade-right" data-aos-duration="600">Best Sellers</h2>
            <p class="bs-sub" data-aos="fade-right" data-aos-duration="600" data-aos-delay="100">Our most popular products loved by customers</p>
            <div class="bs-grid">
                <?php foreach ($home_best as $bs): ?>
                    <a href="shop/product-detail.php?id=<?= $bs['product_id']; ?>" class="bs-card">
                        <div class="bs-card-img">
                            <?= product_sale_badge($bs); ?>
                            <img <?= lazy_attr(); ?> src="<?= product_image_url($bs['product_image'], $bs['product_name'], $bs['product_cat']); ?>" alt="<?= h($bs['product_name']); ?>">
                        </div>
                        <div class="bs-card-info">
                            <div class="bs-badge">Best Seller</div>
                            <div class="bs-card-name"><?= h($bs['product_name']); ?></div>
                            <div class="bs-card-price"><?= product_price_html($bs); ?></div>
                            <?= product_stock_badge($bs['stock_quantity'] ?? null); ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Trending Products -->
    <?php if (count($home_trend) > 0): ?>
    <style>
        .tr-section{padding:1rem 0 3rem}
        .tr-container{max-width:1260px;margin:0 auto;padding:0 2rem}
        .tr-hd{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--color-primary);position:relative;padding-bottom:.75rem;width:fit-content;margin-bottom:.3rem}
        .tr-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--color-accent);border-radius:2px}
        .tr-sub{color:var(--color-text-light);margin-bottom:2rem}
        .tr-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5rem}
        .tr-card{background:var(--color-white);border-radius:14px;overflow:hidden;border:1px solid var(--color-border);transition:all .3s;text-decoration:none;color:var(--color-text)}
        .tr-card:hover{transform:translateY(-6px);box-shadow:var(--shadow-hover);border-color:var(--color-accent)}
        .tr-card-img{width:100%;padding-top:100%;position:relative;overflow:hidden;background:var(--color-secondary)}
        .tr-card-img img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:all .3s}
        .tr-card:hover .tr-card-img img{transform:scale(1.08)}
        .tr-card-info{padding:1rem}
        .tr-card-name{font-family:var(--font-display);font-size:1rem;font-weight:600;margin-bottom:.3rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .tr-card-price{font-family:var(--font-display);font-size:1.2rem;font-weight:700;color:var(--color-accent)}
        .tr-stars{color:#ffd700;font-size:.8rem;margin-bottom:.3rem}
        @media(max-width:900px){.tr-grid{grid-template-columns:repeat(2,1fr)}}
        @media(max-width:576px){.tr-grid{grid-template-columns:1fr}}
    </style>
    <section class="tr-section" data-aos="fade-up" data-aos-duration="700">
        <div class="tr-container">
            <h2 class="tr-hd" data-aos="fade-right" data-aos-duration="600">Trending Now</h2>
            <p class="tr-sub" data-aos="fade-right" data-aos-duration="600" data-aos-delay="100">Hot picks with the best reviews</p>
            <div class="tr-grid">
                <?php foreach ($home_trend as $tr): 
                    $stars_tr = str_repeat('★', round($tr['avg_r'])) . str_repeat('<span style="color:#e0d8cc">★</span>', 5 - round($tr['avg_r']));
                ?>
                    <a href="shop/product-detail.php?id=<?= $tr['product_id']; ?>" class="tr-card">
                        <div class="tr-card-img">
                            <?= product_sale_badge($tr); ?>
                            <img <?= lazy_attr(); ?> src="<?= product_image_url($tr['product_image'], $tr['product_name'], $tr['product_cat']); ?>" alt="<?= h($tr['product_name']); ?>">
                        </div>
                        <div class="tr-card-info">
                            <div class="tr-card-name"><?= h($tr['product_name']); ?></div>
                            <div class="tr-stars"><?= $stars_tr; ?></div>
                            <div class="tr-card-price"><?= product_price_html($tr); ?></div>
                            <?= product_stock_badge($tr['stock_quantity'] ?? null); ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Recently Viewed -->
    <style>
        .rv-section{padding:2rem 0 3rem;display:none}
        .rv-section.has-items{display:block}
        .rv-container{max-width:1260px;margin:0 auto;padding:0 2rem}
        .rv-hd{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--color-primary);position:relative;padding-bottom:.75rem;width:fit-content;margin-bottom:1.5rem}
        .rv-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--color-accent);border-radius:2px}
        .rv-scroll{display:flex;gap:1rem;overflow-x:auto;padding-bottom:.5rem;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch}
        .rv-scroll::-webkit-scrollbar{height:4px}
        .rv-scroll::-webkit-scrollbar-thumb{background:var(--color-border);border-radius:4px}
        .rv-card{flex:0 0 200px;background:var(--color-white);border:1px solid var(--color-border);border-radius:12px;overflow:hidden;text-decoration:none;color:var(--color-text);transition:all .3s;scroll-snap-align:start}
        .rv-card:hover{transform:translateY(-4px);border-color:var(--color-accent);box-shadow:var(--shadow-soft)}
        .rv-card img{width:100%;height:140px;object-fit:cover}
        .rv-info{padding:.6rem}
        .rv-name{font-size:.82rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .rv-price{font-family:var(--font-display);font-size:1rem;font-weight:700;color:var(--color-accent)}
    </style>
    <section class="rv-section" id="recentlyViewedSection" data-aos="fade-up" data-aos-duration="700">
        <div class="rv-container">
            <h2 class="rv-hd" data-aos="fade-right" data-aos-duration="600">Recently Viewed</h2>
            <div class="rv-scroll" id="recentlyViewedContainer"></div>
        </div>
    </section>

    <?php
    include "includes/shop-by-category.php";
    ?>
    <?php
    include "includes/featured-testimonial.php";
    ?>
    <?php
    include "includes/footer.php";
    ?>
    
<script>
        // ── Hero banner slider: autoplay + arrows + dots + swipe + keyboard ──
        (function () {
            const track = document.getElementById('bannerslides');
            if (!track) return;
            // track.children is an HTMLCollection, which has no .forEach() —
            // convert to a real array so the dot-building loop below works.
            const slides = Array.from(track.children);
            const total = slides.length;
            if (total < 2) return;

            let current = 0;
            let timer = null;
            const AUTOPLAY_MS = 5000;

            const prevBtn = document.getElementById('heroPrevBtn');
            const nextBtn = document.getElementById('heroNextBtn');
            const dotsWrap = document.getElementById('heroDots');

            // Build dot indicators
            const dots = [];
            slides.forEach((_, i) => {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'hero-slider-dot' + (i === 0 ? ' active' : '');
                dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                dot.addEventListener('click', () => goTo(i));
                dotsWrap.appendChild(dot);
                dots.push(dot);
            });

            function goTo(index) {
                current = (index + total) % total;
                track.style.transform = 'translateX(-' + (current * 50) + '%)';
                dots.forEach((d, i) => d.classList.toggle('active', i === current));
                resetAutoplay();
            }

            function nextSlide() { goTo(current + 1); }
            function prevSlide() { goTo(current - 1); }

            function startAutoplay() {
                stopAutoplay();
                timer = setInterval(nextSlide, AUTOPLAY_MS);
            }
            function stopAutoplay() {
                if (timer) { clearInterval(timer); timer = null; }
            }
            function resetAutoplay() { startAutoplay(); }

            prevBtn.addEventListener('click', prevSlide);
            nextBtn.addEventListener('click', nextSlide);

            // Pause on hover / focus, resume on leave
            track.addEventListener('mouseenter', stopAutoplay);
            track.addEventListener('mouseleave', startAutoplay);
            track.addEventListener('focusin', stopAutoplay);
            track.addEventListener('focusout', startAutoplay);

            // Keyboard: left/right arrows — only when the hero is on screen and
            // the focus isn't in a text field (search input, price fields, qty).
            document.addEventListener('keydown', (e) => {
                if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
                const t = e.target;
                if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
                const r = track.getBoundingClientRect();
                if (r.bottom < 0 || r.top > window.innerHeight) return; // off-screen
                e.preventDefault();
                e.key === 'ArrowLeft' ? prevSlide() : nextSlide();
            });

            // Touch swipe support
            let touchX = null;
            track.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
            track.addEventListener('touchend', (e) => {
                if (touchX === null) return;
                const dx = e.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 40) { dx < 0 ? nextSlide() : prevSlide(); }
                touchX = null;
            }, { passive: true });

            // Respect users who prefer reduced motion — no autoplay
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                stopAutoplay();
            } else {
                startAutoplay();
            }
        })();
</script>

</body>
</html>