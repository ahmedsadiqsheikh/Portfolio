<?php
$root_path = "../";
$seo_title  = 'My Wishlist - Javeria Store';
$seo_desc   = 'View and manage your wishlist at Javeria Store. Save your favorite cosmetics and jewellery for later.';
$seo_type   = 'website';
$seo_schema = 'webpage';
$seo_robots = 'noindex, nofollow';
include "../includes/nav.php"; ?>
<?php
include_once __DIR__ . "/../includes/helpers.php";
include "../config/connect.php";
ensure_product_sale_column($connect);

$visitor = visitor_id();

// Remove from wishlist (CSRF-protected)
if (isset($_GET['remove'])) {
    if (!verify_csrf_get()) {
        set_flash('error', 'Invalid security token. Please try again.');
    } else {
        $pid = (int)$_GET['remove'];
        $deleted = $pid > 0 ? db_query($connect, "DELETE FROM wishlist WHERE ip_address=? AND product_id=?", [$visitor, $pid]) : false;
        $removed = $deleted && mysqli_affected_rows($connect) > 0;
        // Invalidate this visitor's cached wishlist count so the navbar badge refreshes
        cache_delete('nav_wishlist_' . md5($visitor));
        set_flash($removed ? 'info' : 'error', $removed ? 'Removed from your wishlist.' : 'Could not remove that item from your wishlist.');
    }
    echo "<script>window.location='wishlist.php';</script>";
    exit;
}

$wish_items = db_query($connect, "
    SELECT p.product_id, p.product_name, p.product_description, p.product_price, p.sale_price, p.product_image, p.product_cat, p.featured_products, p.stock_quantity, p.created_at, w.created_at AS added_on
    FROM wishlist w
    JOIN products p ON p.product_id = w.product_id
    WHERE w.ip_address=?
    ORDER BY w.created_at DESC
", [$visitor]);
$has_items = $wish_items && mysqli_num_rows($wish_items) > 0;
?>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f8f6f2;--t:#2c2c2c;--tl:#666;--br:#ede8e0;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t)}
.container{max-width:1260px;margin:0 auto;padding:0 2rem}
.wl-section{padding:3rem 0}
.wl-hd{font-family:var(--fd);font-size:2.2rem;font-weight:700;color:var(--p);position:relative;padding-bottom:.75rem;margin-bottom:2rem}
.wl-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.wl-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1.5rem}
.wl-card{background:var(--w);border-radius:14px;overflow:hidden;border:1px solid var(--br);transition:all .3s;text-decoration:none;color:var(--t);position:relative}
.wl-card:hover{transform:translateY(-6px);box-shadow:0 8px 40px rgba(0,0,0,.12);border-color:var(--a)}
.wl-card-img{width:100%;padding-top:100%;position:relative;overflow:hidden;background:var(--b)}
.wl-card-img img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:all .3s}
.wl-card:hover .wl-card-img img{transform:scale(1.08)}
.wl-card-info{padding:1rem}
.wl-card-name{font-family:var(--fd);font-size:1rem;font-weight:600;margin-bottom:.3rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.wl-card-price{font-family:var(--fd);font-size:1.2rem;font-weight:700;color:var(--a);margin-bottom:.5rem}
.wl-card-actions{padding:0 1rem 1rem}
.wl-add-btn{width:100%;padding:.7rem;background:var(--p);color:var(--w);border:none;border-radius:8px;font-weight:700;font-size:.78rem;text-transform:uppercase;letter-spacing:.6px;cursor:pointer;transition:all .3s;font-family:var(--fb)}
.wl-add-btn:hover{background:var(--a);transform:translateY(-2px);box-shadow:0 4px 14px rgba(212,165,116,.35)}
.wl-remove{position:absolute;top:.6rem;right:.6rem;width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.9);border:none;cursor:pointer;color:#e74c3c;font-size:.9rem;transition:all .3s;display:flex;align-items:center;justify-content:center;z-index:2;text-decoration:none}
.wl-remove:hover{background:#e74c3c;color:#fff;transform:scale(1.1)}
.wl-empty{text-align:center;padding:4rem 2rem;color:var(--tl)}
.wl-empty i{font-size:4rem;margin-bottom:1rem;opacity:.4}
.wl-empty h3{font-family:var(--fd);font-size:1.5rem;color:var(--t);margin-bottom:.5rem}
.wl-empty p{margin-bottom:1.5rem}
.wl-empty a{display:inline-block;padding:.8rem 2rem;background:var(--p);color:var(--w);text-decoration:none;border-radius:8px;font-weight:600;transition:all .3s}
.wl-empty a:hover{background:var(--a);transform:translateY(-2px)}
@media(max-width:900px){.wl-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:576px){.wl-grid{grid-template-columns:1fr}}
</style>

<section class="wl-section">
    <div class="container">
        <h1 class="wl-hd">My Wishlist ❤️</h1>
        <?php if ($has_items): ?>
            <div class="wl-grid">
                <?php while ($item = mysqli_fetch_assoc($wish_items)): ?>
                    <div class="wl-card">
                        <a href="?remove=<?= $item['product_id']; ?>&token=<?= csrf_token(); ?>" class="wl-remove" title="Remove" onclick="return confirm('Remove from wishlist?')">✕</a>
                        <a href="product-detail.php?id=<?= $item['product_id']; ?>">
                            <div class="wl-card-img">
                                <?= product_sale_badge($item); ?>
                                <img src="<?= product_image_url($item['product_image'], $item['product_name'], $item['product_cat']); ?>" alt="<?= h($item['product_name']); ?>">
                            </div>
                            <div class="wl-card-info">
                                <div class="wl-card-name"><?= h($item['product_name']); ?></div>
                                <div class="wl-card-price"><?= product_price_html($item); ?></div>
                            </div>
                        </a>
                        <form action="../actions/add-to-cart.php" method="POST" class="wl-card-actions" onsubmit="setTimeout(()=>notifyAddToCart(<?= h(json_encode($item['product_name'])) ?>),100)">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?= (int)$item['product_id']; ?>">
                            <input type="hidden" name="qty" value="1">
                            <input type="hidden" name="redirect_url" value="<?= h($_SERVER['REQUEST_URI']); ?>">
                            <?php if (product_is_out($item)): ?>
                                <button type="button" class="wl-add-btn" disabled style="opacity:.55;cursor:not-allowed;background:#9aa0a6;box-shadow:none">Out of Stock</button>
                            <?php else: ?>
                                <button type="submit" name="cart" class="wl-add-btn"><i class="fas fa-shopping-bag" style="margin-right:.35rem"></i>Add to Cart</button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="wl-empty">
                <i class="far fa-heart"></i>
                <h3>Your wishlist is empty</h3>
                <p>Save your favorite products and find them here</p>
                <a href="all.php">Browse Products</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include "../includes/footer.php"; ?>
</body>
</html>
