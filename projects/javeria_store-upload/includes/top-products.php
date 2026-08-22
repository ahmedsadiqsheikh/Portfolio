<?php
include_once __DIR__ . "/helpers.php";
include __DIR__ . "/../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);

// index.php pre-computes a deduplicated set (every homepage product shown once).
// When not provided (e.g. standalone include), fall back to the original query.
$rows = $GLOBALS['home_top_selling'] ?? null;
if ($rows === null) {
    $query = " SELECT 
products.product_id,
products.product_name,
products.product_price,
products.sale_price,
products.product_image,
products.product_description,
products.product_cat,
products.stock_quantity,
SUM(order_items.product_quantity) as total_sold

FROM order_items

JOIN products 
ON order_items.product_id = products.product_id

GROUP BY order_items.product_id

ORDER BY total_sold DESC

LIMIT 10
";

    $rows = cached_query($connect, $query, 'home_top_products', 300);
}
?>


<style>
:root{--color-primary:#1a1a1a;--color-secondary:#f8f8f8;--color-accent:#d4a574;--color-white:#fff;--color-text:#2c2c2c;--color-text-light:#666;--color-border:#e8e8e8;--font-display:'Cormorant Garamond',serif;--font-body:'Lato',sans-serif;--transition:all .4s cubic-bezier(.4,0,.2,1);--shadow-soft:0 2px 20px rgba(0,0,0,.06);--shadow-hover:0 8px 40px rgba(0,0,0,.12)}
*{margin:0;padding:0;box-sizing:border-box}
.top-product-section{padding:4rem 2rem 3rem;text-align:center;margin:0 auto;z-index:1}
.top-product-heading{font-family:var(--font-display);font-size:3.5rem;font-weight:600;color:var(--color-primary);letter-spacing:1px;animation:fadeInUp .8s ease-out}
@keyframes fadeInUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
.top-products-section{padding:4rem 2rem 2rem}
.top-products-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:2.5rem}
.top-product-card{background:var(--color-white);border:1px solid var(--color-border);border-radius:12px;overflow:hidden;transition:var(--transition)}
.top-product-card:hover{transform:translateY(-6px);box-shadow:0 12px 40px rgba(0,0,0,.1);border-color:var(--color-accent)}
.top-product-image-container{position:relative;width:100%;padding-top:100%;overflow:hidden;background:var(--color-secondary)}
.top-product-image{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:var(--transition)}
.top-product-card:hover .top-product-image{transform:scale(1.06)}
.top-bestseller-badge{position:absolute;top:12px;left:12px;background:var(--color-primary);color:var(--color-white);padding:.35rem .85rem;border-radius:50px;font-size:.72rem;font-weight:700;letter-spacing:.8px;text-transform:uppercase;z-index:2}
.top-product-info{padding:1.4rem 1.4rem 1.6rem}
.top-product-name{font-family:var(--font-display);font-size:1.35rem;font-weight:600;color:var(--color-primary);margin-bottom:.45rem}
.top-product-price{font-family:var(--font-display);font-size:1.65rem;font-weight:600;color:var(--color-accent);margin-bottom:1.2rem}
.top-product-actions{display:flex;gap:.6rem}
.featured-btn-primary,.featured-btn-secondary{flex:1;padding:.7rem .5rem;border-radius:8px;font-size:.78rem;font-weight:700;text-transform:uppercase;cursor:pointer;transition:var(--transition);font-family:var(--font-body);text-align:center;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;border:1.5px solid var(--color-primary)}
.featured-btn-primary{background:var(--color-primary);color:var(--color-white)}
.featured-btn-primary:hover{background:var(--color-accent);border-color:var(--color-accent);transform:translateY(-2px)}
.featured-btn-secondary{background:transparent;color:var(--color-primary)}
.featured-btn-secondary:hover{background:var(--color-primary);color:var(--color-white);transform:translateY(-2px)}
.more-products{display:none}
.more-products.show{display:contents}
.top-products-view-more-section{text-align:center;padding:3rem 2rem 6rem;max-width:80%;margin:0 auto}
.top-products-view-more-btn{display:inline-flex;align-items:center;gap:12px;width:100%;padding:18px 40px;background:var(--color-primary);color:var(--color-white);border:2px solid var(--color-primary);border-radius:50px;font-family:var(--font-display);font-size:1.2rem;font-weight:600;cursor:pointer;text-transform:uppercase}
.top-products-view-more-btn:hover{background:var(--color-accent);border-color:var(--color-accent);transform:translateY(-4px)}
.top-products-view-more-btn.hidden{display:none}
@media(max-width:1200px){.top-products-grid{grid-template-columns:repeat(3,1fr);gap:2rem}}
@media(max-width:968px){.top-products-grid{grid-template-columns:repeat(2,1fr)}.top-product-heading{font-size:2.5rem}}
@media(max-width:768px){.top-product-heading{font-size:2rem}.top-products-section{padding:3rem 1.5rem}}
@media(max-width:576px){.top-products-grid{grid-template-columns:1fr}.top-product-heading{font-size:1.8rem}.top-product-actions{flex-direction:column}}
</style>

<!-- Hero Section -->
    <section class="top-product-section" data-aos="fade-up" data-aos-duration="700">
        <h1 class="top-product-heading" data-aos="fade-up" data-aos-duration="800" data-aos-delay="100">Top Best Selling Products</h1>
    </section>

    <!-- Products Section -->
    <section class="top-products-section" data-aos="fade-up" data-aos-duration="700" data-aos-delay="200">
        <div class="top-products-grid" id="productsGrid">

            <?php
            $count = 0;

            if (count($rows) > 0) {

                foreach ($rows as $row) {

                    $count++;

                    if ($count == 5) {
                        echo '<div class="more-products" id="moreProducts">';
                    }
            ?>

                    <div class="top-product-card">

                        <div class="top-product-image-container">

                            <?php echo product_sale_badge($row, 'right'); ?>

                            <img<?= lazy_attr(); ?> src="<?php echo product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>"
                                class="top-product-image"
                                alt="<?php echo h($row['product_name']); ?>">

                            <div class="top-bestseller-badge">🔥 Best Seller</div>
                        </div>

                        <div class="top-product-info">

                            <h3 class="top-product-name">
                                <?php echo h($row['product_name']); ?>
                            </h3>

                            <p class="top-product-description">
                                <?php
                                $desc = $row['product_description'];
                                echo strlen($desc) > 120 ? substr(h($desc), 0, 120) . '...' : h($desc);
                                ?>
                            </p>

                            <div class="top-product-price">
                                <?php echo product_price_html($row); ?>
                            </div>

                            <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>

                            <div class="top-product-actions">

                                <form action="actions/add-to-cart.php" method="POST">
                                    <?= csrf_field(); ?>

                                    <input type="hidden" name="product_id" value="<?php echo h($row['product_id']); ?>">
                                    <input type="hidden" name="redirect_url" value="<?php echo h($_SERVER['REQUEST_URI']); ?>">

                                    <input type="hidden" name="qty" value="1">

                                    <?php if (product_is_out($row)): ?>
                                        <button type="button" class="btn btn-primary featured-btn-primary" disabled style="opacity:.55;cursor:not-allowed;background:#9aa0a6;border-color:#9aa0a6;box-shadow:none;">
                                            Out of Stock
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-primary featured-btn-primary" name="cart">
                                            Add to Cart
                                        </button>
                                    <?php endif; ?>

                                </form>

                                <a href="shop/product-detail.php?id=<?php echo $row['product_id']; ?>"
                                    class="btn btn-secondary featured-btn-secondary">
                                    View Details
                                </a>

                            </div>

                        </div>

                    </div>

            <?php
                }

                if ($count >= 5) {
                    echo '</div>';
                }
            }
            ?>

        </div>
    </section>

    <!-- View More Button Section -->
    <section class="top-products-view-more-section">
        <button class="top-products-view-more-btn" id="topproductsviewMoreBtn" onclick="showMoreProducts()">
            <span>View More Products</span>
            <span class="top-products-view-more-icon">↓</span>
        </button>
    </section>

    <script>
        function showMoreProducts() {
            const moreProducts = document.getElementById('moreProducts');
            const topproductsviewMoreBtn = document.getElementById('topproductsviewMoreBtn');

            // Show hidden products with animation
            moreProducts.classList.add('show');

            // Hide the button after clicking
            topproductsviewMoreBtn.classList.add('hidden');

            // Smooth scroll to the first new product
            setTimeout(() => {
                const firstNewProduct = moreProducts.querySelector('.top-product-card');
                if (firstNewProduct) {
                    firstNewProduct.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }
            }, 100);
        }
    </script>

