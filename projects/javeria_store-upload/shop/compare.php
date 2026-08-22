<?php
$root_path = "../";
include_once __DIR__ . "/../includes/helpers.php";
include "../config/connect.php";

// Lazy self-heal: these columns/tables must exist for the comparison rows
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
ensure_product_attr_columns($connect);

$seo_title  = 'Compare Products - Javeria Store';
$seo_desc   = 'Compare your favorite cosmetics and jewellery products side by side at Javeria Store.';
$seo_type   = 'website';
$seo_schema = 'webpage';
$seo_robots = 'noindex, nofollow';
include "../includes/nav.php";

// ── Parse the ids to compare (?ids=1,2,3 — max 4, validated ints, deduped) ──
$ids = [];
foreach (explode(',', (string)($_GET['ids'] ?? '')) as $part) {
    $n = (int)trim($part);
    if ($n > 0 && !in_array($n, $ids, true)) {
        $ids[] = $n;
    }
    if (count($ids) >= 4) break;
}

// ── Fetch full product data server-side (brand/size/rating/stock need the DB) ──
$products = [];
if (!empty($ids)) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $res = prepared_query("
        SELECT p.product_id, p.product_name, p.product_description, p.product_price, p.sale_price,
               p.brand, p.color, p.size, p.stock_quantity, p.product_cat, p.product_image,
               COALESCE(ROUND(AVG(r.rating),1),0) AS avg_r, COUNT(r.review_id) AS review_count
        FROM products p
        LEFT JOIN reviews r ON r.product_id = p.product_id
        WHERE p.product_id IN ($ph)
        GROUP BY p.product_id
    ", $ids);
    if ($res) {
        $by_id = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $by_id[(int)$row['product_id']] = $row;
        }
        // Preserve the requested order (IN clause does not)
        foreach ($ids as $id) {
            if (isset($by_id[$id])) $products[] = $by_id[$id];
        }
    }
}
?>
<style>
:root{--p:#1a1a1a;--a:#d4a574;--w:#fff;--b:#f8f6f2;--t:#2c2c2c;--tl:#666;--br:#ede8e0;--fd:'Cormorant Garamond',serif;--fb:'Lato',sans-serif}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:var(--fb);background:var(--b);color:var(--t)}
.container{max-width:1260px;margin:0 auto;padding:0 2rem}
.cp-section{padding:3rem 0}
.cp-hd{font-family:var(--fd);font-size:2.2rem;font-weight:700;color:var(--p);position:relative;padding-bottom:.75rem;margin-bottom:.5rem}
.cp-hd::after{content:'';position:absolute;bottom:0;left:0;width:50%;height:3px;background:var(--a);border-radius:2px}
.cp-sub{color:var(--tl);margin-bottom:2rem}
.cp-sub .cp-count{font-weight:700;color:var(--a)}
.cp-table-wrap{overflow-x:auto;background:var(--w);border-radius:16px;border:1px solid var(--br);padding:1.5rem;animation:cpFade .5s ease-out both}
@keyframes cpFade{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}
.cp-table{width:100%;border-collapse:collapse;min-width:640px}
.cp-table th,.cp-table td{padding:1rem 1.2rem;text-align:center;border-bottom:1px solid var(--br);vertical-align:middle}
.cp-table th{background:var(--p);color:var(--w);font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
.cp-table tr:last-child td{border-bottom:none}
.cp-label{font-weight:700;color:var(--p);text-align:left!important;font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;background:var(--b)!important;white-space:nowrap}
.cp-img{width:100px;height:100px;object-fit:cover;border-radius:10px;border:1px solid var(--br)}
.cp-name{font-family:var(--fd);font-size:1rem;font-weight:600;color:var(--p);margin-top:.4rem}
.cp-cat{display:inline-block;background:rgba(212,165,116,.15);color:#b8895a;font-size:.62rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:.25rem .6rem;border-radius:50px;margin-top:.3rem}
.cp-price{font-family:var(--fd);font-size:1.3rem;font-weight:700;color:var(--a)}
.cp-old-price{font-size:.85rem;color:#b3aca2;text-decoration:line-through;font-weight:400;margin-right:.3rem}
.cp-sale-pct{display:inline-block;background:linear-gradient(135deg,#e05555,#c53030);color:#fff;font-size:.62rem;font-weight:800;padding:.2rem .5rem;border-radius:50px;margin-left:.3rem;vertical-align:middle}
.cp-stars{color:#ffd700;font-size:.95rem;letter-spacing:1px}
.cp-stars .empty{color:#e0d8cc}
.cp-rating-count{font-size:.75rem;color:var(--tl);margin-left:.3rem}
.cp-desc{font-size:.85rem;color:#4a4a4a;line-height:1.7;max-width:220px;margin:0 auto}
.cp-remove{color:#e74c3c;text-decoration:none;font-size:.78rem;font-weight:600;transition:all .3s;background:none;border:none;cursor:pointer;font-family:var(--fb)}
.cp-remove:hover{text-decoration:underline}
.cp-btn{display:inline-block;padding:.6rem 1.2rem;background:var(--p);color:var(--w);text-decoration:none;border-radius:8px;font-size:.78rem;font-weight:600;transition:all .3s;border:none;cursor:pointer;font-family:var(--fb)}
.cp-btn:hover{background:var(--a);transform:translateY(-2px)}
.cp-btn-block{display:block;width:100%;margin:.25rem 0;text-align:center}
.cp-empty{text-align:center;padding:4rem 2rem;color:var(--tl)}
.cp-empty i{font-size:4rem;margin-bottom:1rem;opacity:.4}
.cp-empty h3{font-family:var(--fd);font-size:1.5rem;color:var(--t);margin-bottom:.5rem}
.cp-tools{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-top:1rem;flex-wrap:wrap}
.cp-swipe-hint{display:none;text-align:center;font-size:.72rem;color:var(--tl);margin-top:.6rem;letter-spacing:.5px}
.cp-actions-cell{display:flex;flex-direction:column;gap:.35rem;align-items:stretch;max-width:180px;margin:0 auto}
/* Highlight the better/worse price in the Price row */
.cp-price .best{color:#059669;position:relative}
.cp-price .best::after{content:'✓';font-size:.6rem;margin-left:.2rem}
@media(max-width:768px){
    .cp-table-wrap{padding:1rem;-webkit-overflow-scrolling:touch}
    .cp-table{min-width:560px}
    .cp-table th:first-child,
    .cp-table td:first-child{
        position:sticky;left:0;z-index:2;
        background:var(--b);
        box-shadow:2px 0 8px rgba(0,0,0,.06);
    }
    .cp-table thead th:first-child{background:var(--p);color:var(--w)}
    .cp-img{width:80px;height:80px}
    .cp-swipe-hint{display:block}
}
</style>

<section class="cp-section">
    <div class="container">
        <h1 class="cp-hd">Compare Products</h1>
        <?php if (!empty($products)): ?>
            <p class="cp-sub">Comparing <span class="cp-count"><?= count($products); ?></span> of 4 products side by side</p>
        <?php else: ?>
            <p class="cp-sub">Compare up to 4 products side by side</p>
        <?php endif; ?>

        <?php if (empty($products)): ?>
            <div class="cp-empty">
                <i class="fas fa-balance-scale"></i>
                <h3>No products to compare</h3>
                <p>Tap the <i class="fas fa-balance-scale" style="color:var(--a)"></i> balance icon on any product card (or its detail page) to add it here. You can compare up to 4 products.</p>
                <a href="all.php" class="cp-btn">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="cp-table-wrap">
                <table class="cp-table">
                    <thead>
                        <tr>
                            <th>Feature</th>
                            <?php foreach ($products as $p): ?>
                                <th>
                                    <button type="button" class="cp-remove"
                                        onclick="CompareProducts.remove(<?= (int)$p['product_id']; ?>);location.href='compare.php?ids=<?= implode(',', array_diff($ids, [(int)$p['product_id']])); ?>'"
                                        title="Remove from compare">✕ Remove</button>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $eff_prices = array_map('product_effective_price', $products);
                        $best_price = !empty($eff_prices) ? min($eff_prices) : 0;
                        $stars = function ($p) {
                            $r = (int)round((float)$p['avg_r']);
                            return str_repeat('★', $r) . '<span class="empty">' . str_repeat('★', 5 - $r) . '</span>';
                        };
                        $desc = function ($p) {
                            $d = strip_tags($p['product_description'] ?? '');
                            return mb_strlen($d) > 110 ? mb_substr($d, 0, 110) . '…' : ($d !== '' ? $d : '—');
                        };
                        $cells_for = function ($fn) use ($products) {
                            return implode('', array_map($fn, $products));
                        };
                        ?>
                        <tr>
                            <td class="cp-label">Product</td>
                            <?= $cells_for(function ($p) {
                                return '<td>
                                    <img class="cp-img" src="' . product_image_url($p['product_image'], $p['product_name'], $p['product_cat']) . '" alt="' . h($p['product_name']) . '" loading="lazy">
                                    <div class="cp-name">' . h($p['product_name']) . '</div>
                                    <span class="cp-cat">' . h($p['product_cat']) . '</span>
                                </td>';
                            }); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Price</td>
                            <?= $cells_for(function ($p) use ($best_price) {
                                $eff = (float)product_effective_price($p);
                                $best = ($eff > 0 && $eff == $best_price) ? 'best' : '';
                                $html = '<div class="cp-price"><span class="' . $best . '">Rs. ' . number_format($eff) . '</span>';
                                if (product_is_on_sale($p)) {
                                    $html .= ' <span class="cp-old-price">Rs. ' . number_format((float)$p['product_price']) . '</span>';
                                    $html .= ' <span class="cp-sale-pct">-' . (int)product_sale_percent($p) . '%</span>';
                                }
                                return '<td>' . $html . '</div></td>';
                            }); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Brand</td>
                            <?= $cells_for(fn($p) => '<td>' . h($p['brand'] ?: '—') . '</td>'); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Color</td>
                            <?= $cells_for(fn($p) => '<td>' . h($p['color'] ?: '—') . '</td>'); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Size</td>
                            <?= $cells_for(fn($p) => '<td>' . h($p['size'] ?: '—') . '</td>'); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Rating</td>
                            <?= $cells_for(function ($p) use ($stars) {
                                return '<td><div class="cp-stars">' . $stars($p) . '</div><div class="cp-rating-count">' . number_format((float)$p['avg_r'], 1) . ' (' . (int)$p['review_count'] . ' review' . ($p['review_count'] != 1 ? 's' : '') . ')</div></td>';
                            }); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Availability</td>
                            <?= $cells_for(function ($p) {
                                // Reuse the shared badge helper for out/low stock; show
                                // an explicit "In Stock" state when it renders nothing.
                                $badge = product_stock_badge($p['stock_quantity'] ?? null);
                                if ($badge !== '') return '<td>' . $badge . '</td>';
                                return '<td><span style="display:inline-block;background:rgba(16,185,129,.12);color:#059669;border:1px solid rgba(16,185,129,.3);font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:.3rem .7rem;border-radius:50px">✓ In Stock</span></td>';
                            }); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Description</td>
                            <?= $cells_for(fn($p) => '<td><div class="cp-desc">' . h($desc($p)) . '</div></td>'); ?>
                        </tr>
                        <tr>
                            <td class="cp-label">Action</td>
                            <?= $cells_for(function ($p) {
                                $out = '<td><div class="cp-actions-cell">';
                                $out .= '<a href="product-detail.php?id=' . (int)$p['product_id'] . '" class="cp-btn cp-btn-block">View Details</a>';
                                $out .= '<form action="../actions/add-to-cart.php" method="POST">' . csrf_field() .
                                    '<input type="hidden" name="product_id" value="' . (int)$p['product_id'] . '">' .
                                    '<input type="hidden" name="product_name" value="' . h($p['product_name']) . '">' .
                                    '<input type="hidden" name="product_price" value="' . product_effective_price($p) . '">' .
                                    '<input type="hidden" name="product_image" value="' . h($p['product_image']) . '">' .
                                    '<input type="hidden" name="qty" value="1">' .
                                    '<input type="hidden" name="redirect_url" value="' . h($_SERVER['REQUEST_URI']) . '">';
                                if (product_is_out($p)) {
                                    $out .= '<button type="button" class="cp-btn cp-btn-block" disabled style="opacity:.5;background:#9aa0a6;cursor:not-allowed">Out of Stock</button>';
                                } else {
                                    $out .= '<button type="submit" name="cart" class="cp-btn cp-btn-block">Add to Cart</button>';
                                }
                                $out .= '</form></div></td>';
                                return $out;
                            }); ?>
                        </tr>
                    </tbody>
                </table>
                <div class="cp-swipe-hint">← Swipe to see all products →</div>
                <div class="cp-tools">
                    <span style="font-size:.78rem;color:var(--tl)">Up to 4 products — add more with the <i class="fas fa-balance-scale" style="color:var(--a)"></i> icon on any product</span>
                    <button onclick="CompareProducts.clear();location.href='compare.php'" class="cp-btn" style="background:#e74c3c">Clear All</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
// ── Keep the compare badge + localStorage list in sync with the URL ──
// If the visitor reached compare.php without ids (e.g. via the navbar icon)
// but has products in the compare list, redirect so the server renders them.
document.addEventListener('DOMContentLoaded', function() {
    const urlIds = <?= json_encode(array_map('strval', $ids)); ?>;
    if (urlIds.length === 0) {
        const items = CompareProducts.getAll();
        if (items.length > 0) {
            location.replace('compare.php?ids=' + items.map(p => p.id).join(','));
        }
    }
});
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>
