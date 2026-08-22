<?php
/**
 * Premium AJAX Search Endpoint
 * Supports: live search, suggestions, category/price/rating filters, sorting, pagination
 */
include_once __DIR__ . "/../includes/helpers.php";
include "../config/connect.php";
ensure_product_sale_column($connect);

header('Content-Type: application/json');

// ─── Build absolute base URL (works from any page depth) ────
$script_dir = dirname($_SERVER['SCRIPT_NAME']); // e.g. /javeria_store/ajax
$project_root = rtrim(dirname($script_dir), '/\\'); // e.g. /javeria_store
$base_href = $project_root ?: ''; // fallback to empty for root install

// ─── Parse Input ──────────────────────────────────────────────
$raw_q    = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$query    = $raw_q; // truthiness only — never interpolated into SQL
$cat      = isset($_GET['cat']) ? trim((string)$_GET['cat']) : '';
$min_price = isset($_GET['min_price']) ? (int)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (int)$_GET['max_price'] : 9999999;
$min_rating = isset($_GET['min_rating']) ? (int)$_GET['min_rating'] : 0;
$sort     = (string)($_GET['sort'] ?? 'featured');
$mode     = (string)($_GET['mode'] ?? 'full'); // 'suggestions' | 'full'

// ─── Pagination (full mode only) ─────────────────────────────
$limit = ($mode === 'suggestions') ? 8 : (isset($_GET['limit']) ? min(48, max(1, (int)$_GET['limit'])) : 24);
$page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// ─── Build WHERE (all values bound as prepared-statement parameters) ──
$where = [];
$params = [];

// Escape LIKE wildcards (% _ \) so a query containing them can't widen the match
$like_term = $raw_q !== '' ? sql_like_param($raw_q) : '';

if ($query) {
    $where[] = "(p.product_name LIKE ? OR p.product_description LIKE ?)";
    $params[] = $like_term;
    $params[] = $like_term;
}
if ($cat) {
    $where[] = "p.product_cat = ?";
    $params[] = $cat;
}
$where[] = "p.product_price >= ? AND p.product_price <= ?";
$params[] = $min_price;
$params[] = $max_price;

$where_clause = implode(' AND ', $where);

// ─── Sorting + Relevance ──────────────────────────────────────
// When a text query exists, name matches rank above description-only matches.
// The rank is computed as a SELECT column (name_rank) so the COUNT and page
// queries carry identical ? placeholders. The CASE placeholder sits before the
// WHERE ones, so its value is unshifted to the FRONT of $params.
$rank_col = '';
$relevance = '';
if ($query) {
    $rank_col  = "CASE WHEN p.product_name LIKE ? THEN 0 ELSE 1 END AS name_rank,";
    $relevance = "name_rank ASC,";
    array_unshift($params, $like_term);
}

switch ($sort) {
    case 'price_low':  $order = "ORDER BY $relevance p.product_price ASC"; break;
    case 'price_high': $order = "ORDER BY $relevance p.product_price DESC"; break;
    case 'newest':     $order = "ORDER BY $relevance p.product_id DESC"; break;
    case 'rating':
        // Sort by average rating (products with no reviews go last)
        $order = "ORDER BY $relevance avg_rating DESC, p.product_id DESC";
        break;
    default:           $order = "ORDER BY $relevance p.product_id DESC"; break;
}

// ─── Rating Filter (using subquery) ───────────────────────────
$having = '';
if ($min_rating > 0) {
    $having = "HAVING avg_rating >= $min_rating OR avg_rating IS NULL";
}

// ─── Base SQL (shared by count + page query) ─────────────────
$base_sql = "
    SELECT
        p.product_id, p.product_name, p.product_description, p.product_price, p.sale_price, p.product_image, p.product_cat, p.featured_products, p.created_at,
        $rank_col
        COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating,
        COUNT(r.review_id) AS review_count
    FROM products p
    LEFT JOIN reviews r ON r.product_id = p.product_id
    WHERE $where_clause
    GROUP BY p.product_id
    $having
";

// ─── Total match count (drives pagination + "View all results") ──
$total = 0;
$count_res = prepared_query("SELECT COUNT(*) AS c FROM ($base_sql) AS __count", $params);
if ($count_res && mysqli_num_rows($count_res) > 0) {
    $total = (int)mysqli_fetch_assoc($count_res)['c'];
}

// ─── Execute Query ($limit/$offset are integers) ──────────────
$result = prepared_query("$base_sql $order LIMIT $limit OFFSET $offset", $params);

// ─── Build Response ───────────────────────────────────────────
$products = [];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        // Effective price = sale price when on sale, else the regular price.
        // regular_price is also sent so the frontend can render a strikethrough.
        $eff_price  = (string)product_effective_price($row);
        $reg_price  = $row['product_price'];
        $on_sale    = product_is_on_sale($row);
        $sale_pct   = $on_sale ? (int)product_sale_percent($row) : 0;

        if ($mode === 'suggestions') {
            // Lightweight response for autocomplete
            $products[] = [
                'id'            => $row['product_id'],
                'name'          => $row['product_name'],
                'price'         => $eff_price,
                'regular_price' => $reg_price,
                'on_sale'       => $on_sale,
                'sale_percent'  => $sale_pct,
                'image'         => product_image_url($row['product_image'], $row['product_name'], $row['product_cat']),
                'category'      => $row['product_cat'],
                'url'           => $base_href . '/shop/product-detail.php?id=' . $row['product_id']
            ];
        } else {
            // Full response
            $products[] = [
                'id'           => $row['product_id'],
                'name'         => $row['product_name'],
                'description'  => mb_strlen($row['product_description']) > 120
                    ? mb_substr($row['product_description'], 0, 120) . '...'
                    : $row['product_description'],
                'price'        => $eff_price,
                'regular_price' => $reg_price,
                'on_sale'      => $on_sale,
                'sale_percent' => $sale_pct,
                'image'        => product_image_url($row['product_image'], $row['product_name'], $row['product_cat']),
                'category'     => $row['product_cat'],
                'avg_rating'   => (float)$row['avg_rating'],
                'review_count' => (int)$row['review_count'],
                'url'          => $base_href . '/shop/product-detail.php?id=' . $row['product_id']
            ];
        }
    }
}

// ─── Get categories for filter pills ──────────────────────────
$cat_result = prepared_query("SELECT DISTINCT product_cat FROM products ORDER BY product_cat");
$categories = [];
if ($cat_result) {
    while ($c = mysqli_fetch_assoc($cat_result)) {
        $categories[] = $c['product_cat'];
    }
}

// ─── Get price range for slider ───────────────────────────────
$price_range = mysqli_fetch_assoc(prepared_query(
    "SELECT MIN(product_price) AS min_p, MAX(product_price) AS max_p FROM products"
));

// ─── Output ───────────────────────────────────────────────────
echo json_encode([
    'success'    => true,
    'count'      => count($products),
    'total'      => $total,
    'page'       => $page,
    'pages'      => max(1, (int)ceil($total / max(1, $limit))),
    'limit'      => $limit,
    'products'   => $products,
    'categories' => $categories,
    'price_range' => [
        'min' => (float)($price_range['min_p'] ?? 0),
        'max' => (float)($price_range['max_p'] ?? 10000)
    ]
]);
