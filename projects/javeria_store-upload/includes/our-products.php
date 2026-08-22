<?php
include_once __DIR__ . "/helpers.php";
include __DIR__ . "/../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);

// Handle search
$search = isset($_POST['search']) ? trim((string)$_POST['search']) : '';
if ($search) {
    $query  = "SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at FROM products WHERE product_name LIKE ?";
    $result = prepared_query($query, [sql_like_param($search)]);
    $rows   = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
} else {
    // index.php pre-computes the deduplicated leftover set (every homepage product
    // shown exactly once, newest first). Fall back to a bounded slice when standalone
    // so a large catalog never renders hundreds of cards on the homepage.
    $rows = $GLOBALS['home_our_products'] ?? null;
    if ($rows === null) {
        $query = "SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at FROM products ORDER BY product_id DESC LIMIT 12";
        $rows  = cached_query($connect, $query, 'home_our_products', 300);
    }
}
?>


<style>
:root{--color-primary:#1a1a1a;--color-secondary:#f8f8f8;--color-accent:#d4a574;--color-white:#fff;--color-text:#2c2c2c;--color-text-light:#666;--color-border:#e8e8e8;--font-display:'Cormorant Garamond',serif;--font-body:'Lato',sans-serif;--transition:all .4s cubic-bezier(.4,0,.2,1);--shadow-soft:0 2px 20px rgba(0,0,0,.06);--shadow-hover:0 8px 40px rgba(0,0,0,.12)}
*{margin:0;padding:0;box-sizing:border-box}
.product-hero{padding:4rem 2rem 3rem;text-align:center;margin:0 auto}
.product-section-title{font-family:var(--font-display);font-size:3.5rem;font-weight:600;color:var(--color-primary);margin-bottom:1rem}
.product-section-title::after{content:'';display:block;width:100px;height:4px;background:var(--color-accent);margin:15px auto 0;border-radius:2px}
.product-section-subtitle{font-size:1.1rem;color:var(--color-text-light);margin-bottom:3rem}
.our-main-products{background:var(--color-white);padding:2rem 2rem 6rem}
.home-products-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:2.5rem}
.product-card{background:var(--color-white);border:1px solid var(--color-border);border-radius:8px;overflow:hidden;transition:var(--transition)}
.product-card:hover{transform:translateY(-8px);box-shadow:0 8px 40px rgba(0,0,0,.1);border-color:var(--color-accent)}
.product-image-container{position:relative;width:100%;padding-top:100%;overflow:hidden;background:var(--color-secondary)}
.product-img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:var(--transition)}
.product-card:hover .product-img{transform:scale(1.08)}
.product-info{padding:1.5rem;text-align:center}
.product-name{font-family:var(--font-display);font-size:1.2rem;font-weight:500;color:var(--color-primary);margin-bottom:.8rem}
.product-price{font-family:var(--font-display);font-size:1.5rem;font-weight:600;color:var(--color-accent);margin-bottom:1rem}
.product-actions{display:flex;gap:.8rem}
.our-product-btn-primary,.our-product-btn-secondary{flex:1;padding:5px;border-radius:4px;font-size:.9rem;font-weight:600;text-transform:uppercase;cursor:pointer;transition:var(--transition);font-family:var(--font-body);text-align:center;text-decoration:none}
.our-product-btn-primary{background:var(--color-primary);color:var(--color-white);border:none}
.our-product-btn-primary:hover{background:var(--color-accent);transform:translateY(-2px)}
.our-product-btn-secondary{background:transparent;color:var(--color-primary);border:1px solid var(--color-primary)}
.our-product-btn-secondary:hover{background:var(--color-primary);color:var(--color-white);transform:translateY(-2px)}
@media(max-width:1200px){.home-products-grid{grid-template-columns:repeat(4,1fr);gap:2rem}}
@media(max-width:992px){.home-products-grid{grid-template-columns:repeat(3,1fr)}.product-section-title{font-size:2.5rem}}
@media(max-width:768px){.home-products-grid{grid-template-columns:repeat(2,1fr)}.product-section-title{font-size:2rem}.product-hero{padding:3rem 1.5rem}}
@media(max-width:576px){.home-products-grid{grid-template-columns:1fr}.product-section-title{font-size:1.8rem}.product-actions{flex-direction:column}}
.our-products-view-all{display:inline-block;margin-top:-1.5rem;margin-bottom:1.5rem;padding:.7rem 1.8rem;background:var(--color-primary);color:var(--color-white);text-decoration:none;text-transform:uppercase;font-size:.8rem;font-weight:700;letter-spacing:1px;border-radius:4px;transition:var(--transition)}
.our-products-view-all:hover{background:var(--color-accent);transform:translateY(-2px)}
.our-products-view-all span{display:inline-block;transition:transform .3s}
.our-products-view-all:hover span{transform:translateX(4px)}
</style>    <!-- Hero Section -->
    <div class="product-hero" data-aos="fade-up" data-aos-duration="700">
        <h1 class="product-section-title" data-aos="fade-up" data-aos-duration="800">Our Products</h1>
        <p class="product-section-subtitle" data-aos="fade-up" data-aos-duration="800" data-aos-delay="100">Discover our exquisite collection of fine jewelry and premium cosmetics</p>
        <a href="shop/all.php" class="our-products-view-all" data-aos="fade-up" data-aos-duration="800" data-aos-delay="150">View All Products <span aria-hidden="true">→</span></a>
    </div>

    <!-- Products Section -->
    <section class="our-main-products" data-aos="fade-up" data-aos-duration="700" data-aos-delay="200">
        <div class="container-fluid main-product-container">
            <div class="home-products-grid">
                <?php
                if (count($rows) > 0) {
                    foreach ($rows as $row) {
                ?>
                        <div class="product-card">
                            <div class="product-image-container">
                                <?php echo product_sale_badge($row); ?>
                                <img<?= lazy_attr(); ?> src="<?php echo product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>"
                                    alt="<?php echo h($row['product_name']); ?>"
                                    class="product-img">
                            </div>

                            <div class="product-info">
                                <div class="product-name">
                                    <?php echo h($row['product_name']); ?>
                                </div>

                                <div class="product-disciption">
                                    <?php
                                    // 120 characters se lamba ho to truncate karo
                                    $desc = $row['product_description'];
                                    echo strlen($desc) > 120
                                        ? substr(h($desc), 0, 120) . '...'
                                        : h($desc);
                                    ?>
                                </div>


                                <div class="product-price">
                                    <?php echo product_price_html($row); ?>
                                </div>

                                <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>

                                <!-- Form start -->
                                <form action="actions/add-to-cart.php" method="POST">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                                    <input type="hidden" name="redirect_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <div class="product-actions">
                                        <?php if (product_is_out($row)): ?>
                                            <button type="button" class="btn btn-primary our-product-btn-primary" disabled style="opacity:.55;cursor:not-allowed;background:#9aa0a6;box-shadow:none;">Out of Stock</button>
                                        <?php else: ?>
                                            <button type="submit" name="cart" class="btn btn-primary our-product-btn-primary">Add to Cart</button>
                                        <?php endif; ?>
                                        <a href="shop/product-detail.php?id=<?php echo $row['product_id']; ?>" class="btn btn-secondary our-product-btn-secondary">
                                            View Details
                                        </a>
                                    </div>
                                </form>
                                <!-- Form end -->

                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo "<p style='grid-column: 1/-1; text-align:center; color:var(--color-text-light); padding:2rem 0;'>No products found</p>";
                }
                ?>
            </div>
        </div>
        </div>
    </section>
