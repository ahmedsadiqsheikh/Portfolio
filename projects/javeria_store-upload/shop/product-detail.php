<?php
$root_path = "../";

include_once __DIR__ . "/../includes/helpers.php";
include_once __DIR__ . "/../includes/seo.php";
include "../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
ensure_product_images_table($connect);

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header("Location: all.php");
    exit;
}

// ── Product ──
$product = mysqli_fetch_assoc(prepared_query("SELECT product_id, product_name, product_description, product_price, sale_price, brand, color, size, product_image, product_cat, featured_products, stock_quantity, created_at FROM products WHERE product_id=?", [$id]));

// Product not found (e.g. stale link to a deleted/renumbered product) → back to shop
if (!$product) {
    header("Location: all.php");
    exit;
}

// ── Reviews & Avg Rating (computed BEFORE nav.php so the SEO schema can
//    include aggregateRating) ──
$reviews = prepared_query("SELECT * FROM reviews WHERE product_id=? ORDER BY review_date DESC", [$id]);
$avg_data = mysqli_fetch_assoc(prepared_query("SELECT COALESCE(ROUND(AVG(rating),1),0) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE product_id=?", [$id]));
$avg_rating = $avg_data['avg_r'];
$review_count = $avg_data['cnt'];

// SEO (seo_render_head() escapes values itself — no double-encoding here)
$seo_title     = $product['product_name'] . ' - Javeria Store';
$seo_desc      = strip_tags(substr($product['product_description'] ?? '', 0, 160));
$seo_image     = product_image_url($product['product_image'], $product['product_name'], $product['product_cat']);
$seo_url       = SITE_URL . '/shop/product-detail.php?id=' . $product['product_id'];
$seo_type      = 'product';
$seo_schema    = 'product';
$seo_keywords  = $product['product_name'] . ', ' . $product['product_cat'] . ', javeria store, buy online';

include "../includes/nav.php";

// ── Additional Images ──
$extra_images = prepared_query("SELECT * FROM product_images WHERE product_id=? ORDER BY id ASC", [$id]);

// ── Related Products ──
// Indexed alternative to ORDER BY RAND(): fetch a bounded pool from the
// category via the products(product_cat) index, then pick 4 at random in PHP
// — same visual variety, but no O(n) filesort on every product page.
// Note: the pool is the newest 12 in the category, so picks are random within
// those; bump LIMIT 12 if a category ever grows large.
$related = [];
$rel_q = prepared_query("SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at FROM products WHERE product_cat=? AND product_id!=? ORDER BY product_id DESC LIMIT 12", [$product['product_cat'], $id]);
if ($rel_q) {
    while ($rel_r = mysqli_fetch_assoc($rel_q)) {
        $related[] = $rel_r;
    }
    shuffle($related);
    $related = array_slice($related, 0, 4);
}

// ── Wishlist Check ──
$visitor = visitor_id();
$wish_check = prepared_query("SELECT id FROM wishlist WHERE ip_address=? AND product_id=?", [$visitor, $id]);
$in_wishlist = mysqli_num_rows($wish_check) > 0;
?>
<style>
:root {
    --clr-primary: #1a1a1a;
    --clr-accent: #d4a574;
    --clr-bg: #f8f6f2;
    --clr-white: #ffffff;
    --clr-text: #2c2c2c;
    --clr-text-light: #666;
    --clr-border: #ede8e0;
    --clr-gold: #ffd700;
    --font-display: 'Cormorant Garamond', serif;
    --font-body: 'Lato', sans-serif;
    --shadow-lg: 0 8px 40px rgba(0,0,0,0.12);
    --transition: all 0.35s cubic-bezier(.4,0,.2,1);
}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--font-body);background:var(--clr-bg);color:var(--clr-text);min-height:100vh}
.container{max-width:1260px;margin:0 auto;padding:0 2rem}

/* LAYOUT */
.pd-wrapper{padding:3rem 0 0}
.pd-grid{display:grid;grid-template-columns:1fr 1fr;gap:4rem;align-items:start;animation:pdFade .5s ease-out both}
@keyframes pdFade{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}

/* GALLERY */
.pd-gallery{position:relative}
.pd-main-img-wrap{position:relative;width:100%;padding-top:100%;border-radius:20px;overflow:hidden;background:#edeae4;cursor:crosshair;border:1px solid var(--clr-border)}
.pd-main-img-wrap img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:opacity .3s}
.pd-zoom-lens{position:absolute;width:160px;height:160px;border:2px solid var(--clr-accent);background:rgba(255,255,255,0.15);pointer-events:none;opacity:0;transition:opacity .15s;z-index:5;border-radius:50%;transform:translate(-50%,-50%)}
.pd-main-img-wrap:hover .pd-zoom-lens{opacity:1}
.pd-zoom-result{display:none;position:absolute;top:0;left:calc(100% + 20px);width:450px;height:450px;border:2px solid var(--clr-border);border-radius:16px;overflow:hidden;background:#fff;box-shadow:var(--shadow-lg);z-index:10}
.pd-zoom-result.active{display:block}
.pd-zoom-result img{position:absolute;width:200%;height:200%;max-width:none;pointer-events:none}
.pd-cat-badge{position:absolute;top:1rem;left:1rem;background:var(--clr-primary);color:var(--clr-accent);font-size:.65rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;padding:.4rem 1rem;border-radius:50px;z-index:2}

/* THUMBS */
.pd-thumbs{display:flex;gap:.8rem;margin-top:1rem;flex-wrap:wrap}
.pd-thumb{width:72px;height:72px;border-radius:12px;overflow:hidden;border:2px solid var(--clr-border);cursor:pointer;transition:var(--transition);background:#edeae4;flex-shrink:0}
.pd-thumb:hover{border-color:var(--clr-accent);transform:translateY(-2px)}
.pd-thumb.active{border-color:var(--clr-accent);box-shadow:0 0 0 3px rgba(212,165,116,0.2)}
.pd-thumb img{width:100%;height:100%;object-fit:cover}

/* INFO */
.pd-content{display:flex;flex-direction:column;gap:1.3rem}
.pd-title{font-family:var(--font-display);font-size:2.4rem;font-weight:700;color:var(--clr-primary);line-height:1.2;position:relative;padding-bottom:.75rem}
.pd-title::after{content:'';position:absolute;bottom:0;left:0;width:60px;height:3px;background:var(--clr-accent);border-radius:2px}
.pd-rating-row{display:flex;align-items:center;gap:.8rem}
.pd-stars{color:var(--clr-gold);font-size:1.2rem;letter-spacing:2px}
.pd-stars .empty{color:#e0d8cc}
.pd-rating-text{font-size:.85rem;color:var(--clr-text-light)}
.pd-price-row{display:flex;align-items:center;gap:.6rem}
.pd-price-label{font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#bbb}
.pd-price{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--clr-accent)}
.pd-stock-in,.pd-stock-low,.pd-stock-out{display:inline-flex;align-items:center;gap:.3rem;font-size:.68rem;font-weight:700;letter-spacing:.6px;text-transform:uppercase;padding:.32rem .8rem;border-radius:50px;margin-left:.4rem}
.pd-stock-in{background:rgba(16,185,129,.12);color:#059669;border:1px solid rgba(16,185,129,.3)}
.pd-stock-low{background:#fde68a;color:#92400e;border:1px solid #fcd34d}
.pd-stock-out{background:rgba(239,68,68,.12);color:#dc2626;border:1px solid rgba(239,68,68,.3)}
.pd-desc{font-size:.98rem;color:#4a4a4a;line-height:1.9;max-height:70px;overflow:hidden;transition:max-height .4s}
.pd-desc.show{max-height:2000px}
.pd-read-btn{background:none;border:none;color:var(--clr-accent);font-weight:600;cursor:pointer;font-size:.9rem;text-align:left;padding:0;transition:var(--transition)}
.pd-read-btn:hover{color:var(--clr-primary)}
.pd-divider{border:none;border-top:1px solid var(--clr-border)}

/* SPECS */
.pd-specs{display:grid;grid-template-columns:1fr 1fr;gap:.5rem 1.5rem}
.pd-spec-item{display:flex;gap:.5rem;font-size:.88rem}
.pd-spec-key{font-weight:700;color:var(--clr-primary);min-width:80px}
.pd-spec-val{color:var(--clr-text-light)}

/* ACTIONS */
.pd-actions{display:flex;flex-wrap:wrap;gap:1rem;align-items:center}
.pd-qty-wrap{display:flex;align-items:center;border:1.5px solid var(--clr-border);border-radius:10px;overflow:hidden;background:var(--clr-white)}
.pd-qty-btn{width:44px;height:44px;background:none;border:none;font-size:1.2rem;cursor:pointer;transition:var(--transition);color:var(--clr-text);font-family:var(--font-body)}
.pd-qty-btn:hover{background:var(--clr-bg);color:var(--clr-accent)}
.pd-qty-input{width:50px;height:44px;border:none;border-left:1.5px solid var(--clr-border);border-right:1.5px solid var(--clr-border);text-align:center;font-size:.95rem;font-family:var(--font-body);outline:none;background:transparent}
.pd-btn-cart{flex:1;min-width:160px;padding:0 2rem;height:50px;background:var(--clr-primary);color:var(--clr-white);border:2px solid var(--clr-primary);border-radius:10px;font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;cursor:pointer;transition:var(--transition);font-family:var(--font-body);display:flex;align-items:center;justify-content:center;gap:.5rem}
.pd-btn-cart:hover{background:var(--clr-accent);border-color:var(--clr-accent);transform:translateY(-2px);box-shadow:0 6px 20px rgba(212,165,116,0.3)}
.pd-btn-cart:active{transform:translateY(0)}
.pd-btn-wishlist{width:50px;height:50px;border-radius:10px;border:2px solid var(--clr-border);background:var(--clr-white);cursor:pointer;font-size:1.2rem;transition:var(--transition);display:flex;align-items:center;justify-content:center;color:#ccc;text-decoration:none}
.pd-btn-wishlist:hover{border-color:#e74c3c;color:#e74c3c;transform:translateY(-2px)}
.pd-btn-wishlist.active{border-color:#e74c3c;background:#e74c3c;color:#fff}
.pd-btn-compare{width:50px;height:50px;border-radius:10px;border:2px solid var(--clr-border);background:var(--clr-white);cursor:pointer;font-size:1.2rem;transition:var(--transition);display:flex;align-items:center;justify-content:center;color:#ccc;text-decoration:none}
.pd-btn-compare:hover{border-color:var(--clr-accent);color:var(--clr-accent);transform:translateY(-2px)}
.pd-btn-compare.active{border-color:var(--clr-accent);background:var(--clr-accent);color:#fff}

/* SHARE */
.pd-share{display:flex;align-items:center;gap:.6rem;margin-top:.5rem}
.pd-share-label{font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#bbb}
.pd-share-btn{width:38px;height:38px;border-radius:50%;border:1.5px solid var(--clr-border);background:var(--clr-white);cursor:pointer;transition:var(--transition);display:flex;align-items:center;justify-content:center;text-decoration:none;font-size:.9rem;color:var(--clr-text-light)}
.pd-share-btn:hover{border-color:var(--clr-accent);color:var(--clr-accent);transform:translateY(-2px)}
.pd-share-btn.whatsapp:hover{color:#25D366;border-color:#25D366}
.pd-share-btn.facebook:hover{color:#1877F2;border-color:#1877F2}
.pd-share-btn.twitter:hover{color:#1DA1F2;border-color:#1DA1F2}
.pd-share-btn.copy:hover{color:var(--clr-primary);border-color:var(--clr-primary)}
.pd-share-btn.copied{background:var(--clr-accent);color:#fff;border-color:var(--clr-accent)}

/* RELATED */
.related-section{padding:4rem 0}
.related-heading{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--clr-primary);margin-bottom:.5rem;position:relative;padding-bottom:.75rem;width:fit-content}
.related-heading::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--clr-accent);border-radius:2px}
.related-sub{font-size:.85rem;color:var(--clr-text-light);margin-bottom:2rem}
.related-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5rem}
.related-card{background:var(--clr-white);border-radius:14px;overflow:hidden;border:1px solid var(--clr-border);transition:var(--transition);text-decoration:none;color:var(--clr-text)}
.related-card:hover{transform:translateY(-6px);box-shadow:var(--shadow-lg);border-color:var(--clr-accent)}
.related-card-img{width:100%;padding-top:100%;position:relative;overflow:hidden;background:var(--clr-bg)}
.related-card-img img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:var(--transition)}
.related-card:hover .related-card-img img{transform:scale(1.08)}
.related-card-info{padding:1rem}
.related-card-name{font-family:var(--font-display);font-size:1rem;font-weight:600;margin-bottom:.3rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.related-card-price{font-family:var(--font-display);font-size:1.2rem;font-weight:700;color:var(--clr-accent)}

/* REVIEWS */
.review-section{padding:0 0 4rem}
.review-hd{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--clr-primary);position:relative;padding-bottom:.75rem;width:fit-content}
.review-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--clr-accent);border-radius:2px}
.review-sub{font-size:.85rem;color:var(--clr-text-light);margin-bottom:2rem}
.review-avg{display:flex;align-items:center;gap:1rem;background:var(--clr-white);padding:1.5rem 2rem;border-radius:14px;border:1px solid var(--clr-border);margin-bottom:2rem;flex-wrap:wrap}
.review-avg-score{font-family:var(--font-display);font-size:3rem;font-weight:700;color:var(--clr-primary);line-height:1}
.review-avg-right{display:flex;flex-direction:column;gap:.2rem}
.review-avg-stars{color:var(--clr-gold);font-size:1.4rem;letter-spacing:2px}
.review-avg-stars .empty{color:#e0d8cc}
.review-avg-label{font-size:.75rem;color:var(--clr-text-light);font-weight:600;letter-spacing:.5px;text-transform:uppercase}
.review-list{display:flex;flex-direction:column;gap:1rem;margin-bottom:3rem}
.review-card{background:var(--clr-white);border:1px solid var(--clr-border);border-radius:14px;padding:1.3rem 1.6rem;transition:var(--transition)}
.review-card:hover{border-color:var(--clr-accent);box-shadow:0 2px 10px rgba(0,0,0,0.04);transform:translateY(-2px)}
.review-card-name{font-family:var(--font-display);font-size:1.05rem;font-weight:700;color:var(--clr-primary)}
.review-card-stars{color:var(--clr-gold);font-size:.95rem;letter-spacing:2px;margin:.3rem 0}
.review-card-text{font-size:.9rem;color:#4a4a4a;line-height:1.7}
.review-card-date{font-size:.75rem;color:#bbb;margin-top:.5rem}

/* REVIEW FORM */
.review-form-wrap{background:var(--clr-white);border:1px solid var(--clr-border);border-radius:16px;padding:2rem}
.review-form-title{font-family:var(--font-display);font-size:1.3rem;font-weight:700;color:var(--clr-primary);margin-bottom:1.5rem}
.review-form{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem}
.review-form .full{grid-column:1/-1}
.review-form label{font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--clr-primary);display:block;margin-bottom:.35rem}
.review-form input,.review-form textarea{width:100%;padding:.75rem 1rem;border:1.5px solid var(--clr-border);border-radius:8px;font-size:.9rem;font-family:var(--font-body);outline:none;transition:var(--transition);background:var(--clr-bg)}
.review-form input:focus,.review-form textarea:focus{border-color:var(--clr-accent);background:var(--clr-white);box-shadow:0 0 0 3px rgba(212,165,116,0.1)}
.review-form textarea{resize:vertical;min-height:110px;line-height:1.7}
.review-stars-input{display:flex;flex-direction:row-reverse;gap:.3rem;width:fit-content}
.review-stars-input input{display:none}
.review-stars-input label{font-size:1.8rem;color:#e0d8cc;cursor:pointer;transition:color .2s;line-height:1;margin-bottom:0}
.review-stars-input input:checked~label,.review-stars-input label:hover,.review-stars-input label:hover~label{color:var(--clr-gold)}
.review-submit{padding:.9rem 2.5rem;background:var(--clr-primary);color:#fff;border:2px solid var(--clr-primary);border-radius:10px;font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;cursor:pointer;transition:var(--transition);font-family:var(--font-body);width:fit-content}
.review-submit:hover{background:var(--clr-accent);border-color:var(--clr-accent);transform:translateY(-2px);box-shadow:0 6px 20px rgba(212,165,116,0.3)}
.review-alert{padding:.9rem 1.2rem;border-radius:10px;font-size:.88rem;font-weight:600;margin-bottom:1.4rem}
.review-alert-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;border-left:4px solid #e05555}
.review-alert-success{background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;border-left:4px solid #10b981}

/* RESPONSIVE */
@media(max-width:1100px){.pd-grid{gap:2.5rem}.pd-zoom-result{width:320px;height:320px}}
@media(max-width:900px){.pd-zoom-result{display:none!important}.pd-grid{grid-template-columns:1fr;gap:2rem}.pd-main-img-wrap{max-width:500px;margin:0 auto}.pd-thumbs{justify-content:center}.container{padding:0 1.25rem}.related-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:576px){.pd-title{font-size:1.7rem}.pd-price{font-size:1.6rem}.pd-specs{grid-template-columns:1fr}.pd-actions{flex-direction:column}.pd-btn-cart{width:100%}.related-grid{grid-template-columns:1fr 1fr;gap:.8rem}.review-form{grid-template-columns:1fr}.review-form .full{grid-column:1}.container{padding:0 1rem}.review-form-wrap{padding:1.4rem}}
@media(max-width:400px){.related-grid{grid-template-columns:1fr}.pd-thumbs{gap:.6rem}.pd-thumb{width:60px;height:60px}.pd-share{flex-wrap:wrap}}
</style>

<div class="container pd-wrapper">
    <div class="pd-grid">
        <!-- LEFT: GALLERY -->
        <div class="pd-gallery">
            <div class="pd-main-img-wrap" id="mainImgWrap">
                <?php if (!empty($product['product_cat'])): ?>
                    <span class="pd-cat-badge"><?= h($product['product_cat']); ?></span>
                <?php endif; ?>
                <?= product_sale_badge($product, 'right'); ?>
                <img id="mainProductImg"
                    <?= lazy_attr(); ?>
                    src="<?= product_image_url($product['product_image'], $product['product_name'], $product['product_cat']); ?>"
                    alt="<?= h($product['product_name']); ?>">
                <div class="pd-zoom-lens" id="zoomLens"></div>
            </div>
            <div class="pd-zoom-result" id="zoomResult">
                <img id="zoomResultImg"
                    <?= lazy_attr(); ?>
                    src="<?= product_image_url($product['product_image'], $product['product_name'], $product['product_cat']); ?>"
                    alt="">
            </div>

            <!-- Thumbnails -->
            <div class="pd-thumbs" id="pdThumbs">
                <div class="pd-thumb active" data-img="<?= h(product_image_url($product['product_image'], $product['product_name'], $product['product_cat'])); ?>">
                    <img<?= lazy_attr(); ?> src="<?= product_image_url($product['product_image'], $product['product_name'], $product['product_cat']); ?>" alt="Main">
                </div>
                <?php if ($extra_images): while ($ei = mysqli_fetch_assoc($extra_images)): ?>
                    <div class="pd-thumb" data-img="<?= h(product_image_url($ei['image_path'], $product['product_name'])); ?>">
                        <img<?= lazy_attr(); ?> src="<?= product_image_url($ei['image_path'], $product['product_name']); ?>" alt="View">
                    </div>
                <?php endwhile; endif; ?>
            </div>
        </div>

        <!-- RIGHT: INFO -->
        <div class="pd-content">
            <h1 class="pd-title"><?= h($product['product_name']); ?></h1>

            <!-- Rating -->
            <div class="pd-rating-row">
                <div class="pd-stars" role="img" aria-label="Rated <?= number_format($avg_rating, 1); ?> out of 5 stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="<?= $i <= round($avg_rating) ? '' : 'empty'; ?>" aria-hidden="true">★</span>
                    <?php endfor; ?>
                </div>
                <span class="pd-rating-text">
                    <?= number_format($avg_rating, 1); ?> / 5
                    &nbsp;·&nbsp; <?= $review_count; ?> review<?= $review_count !== 1 ? 's' : ''; ?>
                </span>
            </div>

            <!-- Price -->
            <div class="pd-price-row">
                <span class="pd-price-label">Price</span>
                <?php if (product_is_on_sale($product)): ?>
                    <span class="pd-price pd-old-price" style="text-decoration:line-through;color:#b3aca2;font-size:1.3rem;">Rs. <?= h(number_format((float)$product['product_price'])); ?></span>
                    <span class="pd-price">Rs. <?= h(number_format(product_effective_price($product))); ?></span>
                    <span class="pd-sale-pct" style="display:inline-block;background:linear-gradient(135deg,#e05555,#c53030);color:#fff;font-size:.68rem;font-weight:800;letter-spacing:.5px;padding:.32rem .7rem;border-radius:50px;text-transform:uppercase;">-<?= (int)product_sale_percent($product); ?>%</span>
                <?php else: ?>
                    <span class="pd-price">Rs. <?= h(number_format((float)$product['product_price'])); ?></span>
                <?php endif; ?>
                <?php
                $pd_stock = $product['stock_quantity'] ?? null;
                if ($pd_stock === null): ?>
                    <span class="pd-stock-in">✓ In Stock</span>
                <?php elseif ((int)$pd_stock <= 0): ?>
                    <span class="pd-stock-out">Out of Stock</span>
                <?php elseif ((int)$pd_stock <= 5): ?>
                    <span class="pd-stock-low">🔥 Only <?= (int)$pd_stock; ?> left</span>
                <?php else: ?>
                    <span class="pd-stock-in">✓ In Stock</span>
                <?php endif; ?>
            </div>

            <hr class="pd-divider">

            <!-- Description -->
            <div>
                <p class="pd-desc" id="pdDesc"><?= h($product['product_description']); ?></p>
                <button class="pd-read-btn" id="pdReadBtn">Read More</button>
            </div>

            <hr class="pd-divider">

            <!-- Specifications -->
            <div>
                <h3 style="font-family:var(--font-display);font-size:1.1rem;font-weight:700;margin-bottom:0.7rem;">Specifications</h3>
                <div class="pd-specs">
                    <div class="pd-spec-item"><span class="pd-spec-key">Category</span><span class="pd-spec-val"><?= h($product['product_cat']); ?></span></div>
                    <?php if (!empty($product['brand'])): ?>
                    <div class="pd-spec-item"><span class="pd-spec-key">Brand</span><span class="pd-spec-val"><?= h($product['brand']); ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($product['color'])): ?>
                    <div class="pd-spec-item"><span class="pd-spec-key">Color</span><span class="pd-spec-val"><?= h($product['color']); ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($product['size'])): ?>
                    <div class="pd-spec-item"><span class="pd-spec-key">Size</span><span class="pd-spec-val"><?= h($product['size']); ?></span></div>
                    <?php endif; ?>
                    <div class="pd-spec-item"><span class="pd-spec-key">Product ID</span><span class="pd-spec-val">#<?= h($product['product_id']); ?></span></div>
                    <div class="pd-spec-item"><span class="pd-spec-key">Material</span><span class="pd-spec-val">Premium Quality</span></div>
                    <div class="pd-spec-item"><span class="pd-spec-key">Warranty</span><span class="pd-spec-val">7 Days Return</span></div>
                </div>
            </div>

            <hr class="pd-divider">

            <!-- Actions -->
            <form class="pd-actions" action="../actions/add-to-cart.php" method="POST">
                <?= csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?= $product['product_id']; ?>">
                <input type="hidden" name="product_name" value="<?= h($product['product_name']); ?>">
                <input type="hidden" name="product_price" value="<?= $product['product_price']; ?>">
                <input type="hidden" name="product_image" value="<?= $product['product_image']; ?>">
                <input type="hidden" name="redirect_url" value="<?= h($_SERVER['REQUEST_URI']); ?>">

                <?php $pd_out = $pd_stock !== null && (int)$pd_stock <= 0; ?>
                <?php if (!$pd_out): ?>
                <div class="pd-qty-wrap">
                    <button type="button" class="pd-qty-btn" onclick="qtyChange(-1)">−</button>
                    <input type="number" class="pd-qty-input" name="qty" id="pdQty" value="1" min="1" max="<?= $pd_stock !== null ? min((int)$pd_stock, 99) : 99; ?>" readonly>
                    <button type="button" class="pd-qty-btn" onclick="qtyChange(1)">+</button>
                </div>

                <button class="pd-btn-cart" type="submit" name="cart">
                    <i class="fas fa-shopping-bag"></i> Add to Cart
                </button>
                <?php else: ?>
                <button class="pd-btn-cart" type="button" disabled style="opacity:.55;cursor:not-allowed">
                    <i class="fas fa-ban"></i> Out of Stock
                </button>
                <?php endif; ?>

                <!-- Wishlist -->
                <a href="../actions/toggle-wishlist.php?product_id=<?= $product['product_id']; ?>&redirect_url=<?= urlencode($_SERVER['REQUEST_URI']); ?>&token=<?= csrf_token(); ?>"
                    class="pd-btn-wishlist <?= $in_wishlist ? 'active' : ''; ?>"
                    title="<?= $in_wishlist ? 'Remove from Wishlist' : 'Add to Wishlist'; ?>">
                    <i class="<?= $in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                </a>

                <!-- Compare -->
                <button type="button" class="pd-btn-compare" id="pdCompareBtn"
                    title="Add to Compare" aria-label="Add to Compare">
                    <i class="fas fa-balance-scale" aria-hidden="true"></i>
                </button>
            </form>

            <!-- Share (uses the protocol-aware SEO URL so shared links stay HTTPS on the live site) -->
            <div class="pd-share">
                <span class="pd-share-label">Share</span>
                <a href="https://wa.me/?text=<?= urlencode("Check out {$product['product_name']} at Javeria Store! {$seo_url}"); ?>"
                    target="_blank" rel="noopener" class="pd-share-btn whatsapp" title="Share on WhatsApp" aria-label="Share on WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($seo_url); ?>"
                    target="_blank" rel="noopener" class="pd-share-btn facebook" title="Share on Facebook" aria-label="Share on Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode("Check out {$product['product_name']} at Javeria Store! {$seo_url}"); ?>"
                    target="_blank" rel="noopener" class="pd-share-btn twitter" title="Share on X (Twitter)" aria-label="Share on X (Twitter)"><i class="fab fa-twitter" aria-hidden="true"></i></a>
                <button class="pd-share-btn copy" id="copyLinkBtn" title="Copy link" aria-label="Copy product link" onclick="copyPageLink()">
                    <i class="fas fa-link" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- RELATED PRODUCTS -->
<?php if (count($related) > 0): ?>
<section class="related-section" data-aos="fade-up" data-aos-duration="700">
    <div class="container">
        <h2 class="related-heading" data-aos="fade-right" data-aos-duration="600">Related Products</h2>
        <p class="related-sub" data-aos="fade-right" data-aos-duration="600" data-aos-delay="100">More items from <?= h($product['product_cat']); ?></p>
        <div class="related-grid">
            <?php foreach ($related as $rel_item): ?>
                <a href="product-detail.php?id=<?= $rel_item['product_id']; ?>" class="related-card">
                    <div class="related-card-img">
                        <?= product_sale_badge($rel_item); ?>
                        <img<?= lazy_attr(); ?> src="<?= product_image_url($rel_item['product_image'], $rel_item['product_name'], $rel_item['product_cat']); ?>"
                            alt="<?= h($rel_item['product_name']); ?>">
                    </div>
                    <div class="related-card-info">
                        <div class="related-card-name"><?= h($rel_item['product_name']); ?></div>
                        <div class="related-card-price"><?= product_price_html($rel_item); ?></div>
                        <?= product_stock_badge($rel_item['stock_quantity'] ?? null); ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- RECENTLY VIEWED -->
<style>
    .rv-section{padding:2rem 0 3rem;display:none}
    .rv-section.has-items{display:block}
    .rv-container{max-width:1260px;margin:0 auto;padding:0 2rem}
    .rv-hd{font-family:var(--font-display);font-size:2rem;font-weight:700;color:var(--clr-primary);position:relative;padding-bottom:.75rem;width:fit-content;margin-bottom:1.5rem}
    .rv-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--clr-accent);border-radius:2px}
    .rv-scroll{display:flex;gap:1rem;overflow-x:auto;padding-bottom:.5rem;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch}
    .rv-scroll::-webkit-scrollbar{height:4px}
    .rv-scroll::-webkit-scrollbar-thumb{background:var(--clr-border);border-radius:4px}
    .rv-card{flex:0 0 200px;background:var(--clr-white);border:1px solid var(--clr-border);border-radius:12px;overflow:hidden;text-decoration:none;color:var(--clr-text);transition:all .3s;scroll-snap-align:start}
    .rv-card:hover{transform:translateY(-4px);border-color:var(--clr-accent);box-shadow:var(--shadow-lg)}
    .rv-card img{width:100%;height:140px;object-fit:cover}
    .rv-info{padding:.6rem}
    .rv-name{font-size:.82rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .rv-price{font-family:var(--font-display);font-size:1rem;font-weight:700;color:var(--clr-accent)}
</style>
<section class="rv-section" id="recentlyViewedSection" data-aos="fade-up" data-aos-duration="700">
    <div class="rv-container">
        <h2 class="rv-hd" data-aos="fade-right" data-aos-duration="600">Recently Viewed</h2>
        <div class="rv-scroll" id="recentlyViewedContainer"></div>
    </div>
</section>

<!-- REVIEWS -->
<section class="review-section" data-aos="fade-up" data-aos-duration="700">
    <div class="container">
        <h2 class="review-hd" data-aos="fade-right" data-aos-duration="600">Customer Reviews</h2>
        <p class="review-sub" data-aos="fade-right" data-aos-duration="600" data-aos-delay="100">See what our customers are saying</p>

        <div class="review-avg">
            <span class="review-avg-score"><?= number_format($avg_rating, 1); ?></span>
            <div class="review-avg-right">
                <div class="review-avg-stars" role="img" aria-label="Rated <?= number_format($avg_rating, 1); ?> out of 5 stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="<?= $i <= round($avg_rating) ? '' : 'empty'; ?>" aria-hidden="true">★</span>
                    <?php endfor; ?>
                </div>
                <span class="review-avg-label"><?= $review_count; ?> review<?= $review_count !== 1 ? 's' : ''; ?></span>
            </div>
        </div>

        <div class="review-list">
            <?php if (mysqli_num_rows($reviews) > 0): ?>
                <?php while ($rv = mysqli_fetch_assoc($reviews)): ?>
                    <div class="review-card">
                        <div class="review-card-name"><?= h($rv['reviewer_name']); ?></div>
                        <div class="review-card-stars" role="img" aria-label="Rated <?= (int)$rv['rating']; ?> out of 5 stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="<?= $i <= $rv['rating'] ? '' : 'empty'; ?>" aria-hidden="true">★</span>
                            <?php endfor; ?>
                        </div>
                        <div class="review-card-text"><?= h($rv['review_text']); ?></div>
                        <div class="review-card-date"><?= date('F j, Y', strtotime($rv['review_date'])); ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color:var(--clr-text-light);font-size:0.95rem;text-align:center;padding:2rem;">
                    No reviews yet. Be the first to review!
                </p>
            <?php endif; ?>
        </div>

        <div class="review-form-wrap">
            <h3 class="review-form-title">Leave a Review</h3>

            <?php if (isset($_GET['review_error'])): ?>
                <div class="review-alert review-alert-error">⚠️ <?= h($_GET['review_error']) ?></div>
            <?php elseif (isset($_GET['review_success'])): ?>
                <div class="review-alert review-alert-success">✅ Thank you! Your review has been submitted.</div>
            <?php endif; ?>

            <form class="review-form" action="../actions/submit-review.php" method="POST">
                <?= csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?= $product['product_id']; ?>">
                <div>
                    <label>Your Name</label>
                    <input type="text" name="reviewer_name" placeholder="e.g. Ayesha Khan" required>
                </div>
                <div>
                    <label>Email Address</label>
                    <input type="email" name="reviewer_email" placeholder="e.g. ayesha@gmail.com" required>
                </div>
                <div class="full">
                    <label>Your Rating</label>
                    <div class="review-stars-input">
                        <input type="radio" id="s5" name="rating" value="5"><label for="s5" aria-label="5 stars">★</label>
                        <input type="radio" id="s4" name="rating" value="4"><label for="s4" aria-label="4 stars">★</label>
                        <input type="radio" id="s3" name="rating" value="3"><label for="s3" aria-label="3 stars">★</label>
                        <input type="radio" id="s2" name="rating" value="2"><label for="s2" aria-label="2 stars">★</label>
                        <input type="radio" id="s1" name="rating" value="1" checked><label for="s1" aria-label="1 star">★</label>
                    </div>
                </div>
                <div class="full">
                    <label>Your Review</label>
                    <textarea name="review_text" placeholder="Tell us what you think..." required></textarea>
                </div>
                <button class="review-submit" type="submit" name="submit_review">
                    <i class="fas fa-star" style="margin-right:0.4rem;"></i> Submit Review
                </button>
            </form>
        </div>
    </div>
</section>

<?php include "../includes/footer.php"; ?>

<script>
// ── Recently Viewed ──
if (typeof RecentlyViewed !== 'undefined') {
    RecentlyViewed.add({
        id: <?= $product['product_id']; ?>,
        name: '<?= h(str_replace("'", "\'", $product['product_name'])); ?>',
        price: '<?= number_format(product_effective_price($product)); ?>',
        image: '<?= product_image_url($product['product_image'], $product['product_name'], $product['product_cat']); ?>',
        url: '<?= site_base_path(); ?>/shop/product-detail.php?id=<?= $product['product_id']; ?>'
    });
}
// Let the Recently Viewed section on this page hide the product being viewed
window.RV_EXCLUDE_ID = <?= (int)$product['product_id']; ?>;
</script>
<script>
(function(){const d=document.getElementById('pdDesc'),b=document.getElementById('pdReadBtn');if(d&&b){if(d.scrollHeight<=70)b.style.display='none';b.onclick=function(){d.classList.toggle('show');b.textContent=d.classList.contains('show')?'Read Less':'Read More'}}})();
function qtyChange(d){const i=document.getElementById('pdQty');let v=parseInt(i.value)+d;const max=parseInt(i.getAttribute('max'))||99;if(v<1)v=1;if(v>max)v=max;i.value=v}
(function(){const m=document.getElementById('mainProductImg'),t=document.querySelectorAll('.pd-thumb');t.forEach(th=>{th.addEventListener('click',function(){t.forEach(t=>t.classList.remove('active'));this.classList.add('active');const s=this.dataset.img;m.src=s;const z=document.getElementById('zoomResultImg');if(z)z.src=s})})})();
(function(){const w=document.getElementById('mainImgWrap'),l=document.getElementById('zoomLens'),r=document.getElementById('zoomResult'),ri=document.getElementById('zoomResultImg');if(!w||!l||!r||!ri||window.innerWidth<900)return;w.addEventListener('mousemove',function(e){const rect=w.getBoundingClientRect();let x=e.clientX-rect.left,y=e.clientY-rect.top,lw=l.offsetWidth/2,lh=l.offsetHeight/2;x=Math.max(lw,Math.min(x,rect.width-lw));y=Math.max(lh,Math.min(y,rect.height-lh));l.style.left=x+'px';l.style.top=y+'px';ri.style.left=-(x*2-r.offsetWidth/2)+'px';ri.style.top=-(y*2-r.offsetHeight/2)+'px';r.classList.add('active')});w.addEventListener('mouseleave',function(){r.classList.remove('active')})})();
function copyPageLink(){const b=document.getElementById('copyLinkBtn'),u=window.location.href;if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(u).then(()=>{b.classList.add('copied');b.innerHTML='<i class=\"fas fa-check\"></i>';setTimeout(()=>{b.classList.remove('copied');b.innerHTML='<i class=\"fas fa-link\"></i>'},2000)})}else{const t=document.createElement('textarea');t.value=u;document.body.appendChild(t);t.select();document.execCommand('copy');document.body.removeChild(t);b.classList.add('copied');b.innerHTML='<i class=\"fas fa-check\"></i>';setTimeout(()=>{b.classList.remove('copied');b.innerHTML='<i class=\"fas fa-link\"></i>'},2000)}}
</script>
<script>
// ── Add to Compare ──
(function() {
    const btn = document.getElementById('pdCompareBtn');
    if (!btn || typeof CompareProducts === 'undefined') return;

    const product = {
        id: <?= (int)$product['product_id']; ?>,
        name: '<?= h(str_replace("'", "\\'", $product['product_name'])); ?>',
        price: '<?= number_format($product['product_price']); ?>',
        image: '<?= product_image_url($product['product_image'], $product['product_name'], $product['product_cat']); ?>',
        url: 'product-detail.php?id=<?= (int)$product['product_id']; ?>'
    };

    const inList = CompareProducts.getAll().some(p => p.id == product.id);
    if (inList) {
        btn.classList.add('active');
        btn.title = 'Remove from Compare';
    }

    btn.addEventListener('click', function() {
        CompareProducts.toggle(product);
        const nowIn = CompareProducts.getAll().some(p => p.id == product.id);
        btn.classList.toggle('active', nowIn);
        btn.title = nowIn ? 'Remove from Compare' : 'Add to Compare';
    });
})();
</script>

</body>
</html>