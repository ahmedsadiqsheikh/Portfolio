<?php
/**
 * SEO Master Helper
 * Meta Tags · Open Graph · Twitter Card · Schema.org · Canonical · Robots
 *
 * Usage in any page BEFORE including nav.php:
 *
 *   $seo_title       = 'Product Name - Javeria Store';
 *   $seo_desc        = 'Beautiful product description...';
 *   $seo_image       = 'path/to/image.jpg';
 *   $seo_url         = 'https://example.com/shop/product-detail.php?id=5';
 *   $seo_type        = 'product';         // or 'website', 'article', 'page'
 *   $seo_schema      = 'product';         // or 'organization', 'webpage', 'breadcrumb'
 *   $seo_keywords    = 'cosmetics, beauty, skincare';
 *   $seo_robots      = 'index, follow';   // default
 *   $seo_canonical   = 'https://example.com/shop/product-detail.php?id=5';
 *   include "includes/nav.php";
 */

// ─── Default Site Info ──────────────────────────────────────────
define('SITE_NAME', 'Javeria Store');
define('SITE_DESC', 'Javeria Store — Premium Cosmetics & Jewellery. Discover exquisite beauty products and handcrafted jewelry.');

// Build SITE_URL dynamically: protocol-aware + derived base path (e.g. /javeria_store)
// instead of a hardcoded 'http://host/javeria_store' string.
$site_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$site_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$site_doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$site_include  = str_replace('\\', '/', dirname(__DIR__)); // e.g. .../javeria_store
$site_base     = '';
if ($site_doc_root !== '' && strpos($site_include, $site_doc_root) === 0) {
    $site_base = substr($site_include, strlen($site_doc_root)); // e.g. /javeria_store
} else {
    // Fallback for symlink / vhost-alias layouts where the site lives outside
    // DOCUMENT_ROOT (prevents silently dropping the /javeria_store base path).
    $site_base = '/javeria_store';
}
define('SITE_URL', $site_protocol . '://' . $site_host . $site_base);
define('SITE_ORIGIN', $site_protocol . '://' . $site_host);
define('SITE_BASE', $site_base);
define('SITE_LOGO', SITE_URL . '/favicon.svg');

// ─── Page-level defaults ────────────────────────────────────────
$seo_title     = $seo_title     ?? 'Javeria Store - Premium Cosmetics & Jewellery';
$seo_desc      = $seo_desc      ?? SITE_DESC;
$seo_image     = $seo_image     ?? SITE_LOGO;
$seo_url       = $seo_url       ?? SITE_URL;
$seo_type      = $seo_type      ?? 'website';
$seo_schema    = $seo_schema    ?? 'webpage';
$seo_keywords  = $seo_keywords  ?? 'javeria store, cosmetics, jewellery, beauty, skincare, makeup, jewelry, online store';
$seo_robots    = $seo_robots    ?? 'index, follow';
$seo_canonical = $seo_canonical ?? '';

// Build canonical (self-referencing, but strip ?page=1 so the first page of a
// paginated series doesn't create a duplicate canonical URL).
if (empty($seo_canonical)) {
    $seo_canonical = $site_protocol . '://' . $site_host . $_SERVER['REQUEST_URI'];
    // Strip 'page=1' (and any trailing ? or & left behind)
    $seo_canonical = preg_replace('/([?&])page=1(&|$)/', '$1', $seo_canonical);
    $seo_canonical = rtrim($seo_canonical, '?&');
}

/**
 * Convert a possibly-relative URL into an absolute one for Open Graph / Twitter
 * Card / JSON-LD, which all require absolute URLs.
 *
 * Handles: 'assets/x.jpg', '/assets/x.jpg', '/javeria_store/assets/x.jpg',
 * and 'https://…' (passed through unchanged). Empty values fall back to the logo.
 */
function seo_absolute_url($path) {
    $p = (string)$path;
    if ($p === '') {
        return SITE_LOGO;
    }
    if (preg_match('#^https?://#i', $p)) {
        return $p;
    }
    if ($p[0] === '/') {
        // Root-relative. If it already contains the base path (e.g.
        // /javeria_store/…), prefix only the origin; otherwise prefix SITE_URL
        // (which itself includes the base path).
        if (SITE_BASE !== '' && strpos($p, SITE_BASE) === 0) {
            return SITE_ORIGIN . $p;
        }
        return SITE_URL . $p;
    }
    // Plain relative path (e.g. assets/x.jpg)
    return SITE_URL . '/' . $p;
}

/**
 * Render all SEO meta tags.
 * Call this inside <head> after setting $seo_* variables.
 */
function seo_render_head() {
    global $seo_title, $seo_desc, $seo_image, $seo_url, $seo_type;
    global $seo_keywords, $seo_robots, $seo_canonical;

    $safe_title = h($seo_title);
    $safe_desc  = h($seo_desc);
    $safe_keyw  = h($seo_keywords);
    $safe_canon = h($seo_canonical);
    $safe_image = h(seo_absolute_url($seo_image));
    $safe_url   = h($seo_url);

    echo "\n";
    echo "    <!-- ═══ SEO Meta Tags ═══ -->\n";
    echo "    <title>{$safe_title}</title>\n";
    echo "    <meta name=\"description\" content=\"{$safe_desc}\">\n";
    echo "    <meta name=\"keywords\" content=\"{$safe_keyw}\">\n";
    echo "    <meta name=\"robots\" content=\"{$seo_robots}\">\n";
    echo "    <link rel=\"canonical\" href=\"{$safe_canon}\">\n";
    echo "\n";

    // ── Open Graph ──
    echo "    <!-- ═══ Open Graph ═══ -->\n";
    echo "    <meta property=\"og:site_name\" content=\"" . h(SITE_NAME) . "\">\n";
    echo "    <meta property=\"og:title\" content=\"{$safe_title}\">\n";
    echo "    <meta property=\"og:description\" content=\"{$safe_desc}\">\n";
    echo "    <meta property=\"og:image\" content=\"{$safe_image}\">\n";
    echo "    <meta property=\"og:url\" content=\"{$safe_url}\">\n";
    echo "    <meta property=\"og:type\" content=\"{$seo_type}\">\n";
    echo "    <meta property=\"og:locale\" content=\"en_US\">\n";
    echo "\n";

    // ── Twitter Card ──
    echo "    <!-- ═══ Twitter Card ═══ -->\n";
    echo "    <meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    echo "    <meta name=\"twitter:site\" content=\"@javeria_store\">\n";
    echo "    <meta name=\"twitter:title\" content=\"{$safe_title}\">\n";
    echo "    <meta name=\"twitter:description\" content=\"{$safe_desc}\">\n";
    echo "    <meta name=\"twitter:image\" content=\"{$safe_image}\">\n";
    echo "\n";

    // ── Schema.org JSON-LD ──
    echo "    <!-- ═══ Schema.org JSON-LD ═══ -->\n";
    seo_render_schema_jsonld();
    echo "\n";

    // ── Additional meta ──
    echo "    <meta name=\"theme-color\" content=\"#1a1a1a\">\n";
    echo "    <meta name=\"application-name\" content=\"" . h(SITE_NAME) . "\">\n";
    echo "    <meta http-equiv=\"X-UA-Compatible\" content=\"IE=edge\">\n";
    echo "\n";
}

/**
 * Render JSON-LD structured data based on page type.
 */
function seo_render_schema_jsonld() {
    global $seo_schema, $seo_title, $seo_desc, $seo_image, $seo_url;
    global $seo_type, $seo_canonical, $product;
    global $avg_rating, $review_count; // set by product-detail.php for aggregateRating

    $safe_url   = h($seo_url);
    $safe_canon = h($seo_canonical);
    $safe_title = h($seo_title);
    $safe_desc  = h($seo_desc);
    $safe_image = h(seo_absolute_url($seo_image));

    switch ($seo_schema) {
        case 'product':
            // Product schema — needs $product data
            $prod_name  = isset($product) ? h($product['product_name']) : $safe_title;
            $prod_price = isset($product) ? h($product['product_price']) : '0';
            $prod_cat   = isset($product) ? h($product['product_cat']) : '';
            $prod_img   = isset($product) ? h(seo_absolute_url(product_image_url($product['product_image'], $product['product_name'], $product['product_cat']))) : $safe_image;
?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Product",
        "name": "<?= $prod_name ?>",
        "description": "<?= $safe_desc ?>",
        "image": "<?= $prod_img ?>",
        "sku": "JAVERIA-<?= isset($product) ? $product['product_id'] : '' ?>",
        "category": "<?= $prod_cat ?>",
        "url": "<?= $safe_url ?>",
        <?php if (!empty($review_count)): ?>
        "aggregateRating": {
            "@type": "AggregateRating",
            "ratingValue": "<?= h(number_format((float)$avg_rating, 1)) ?>",
            "reviewCount": "<?= (int)$review_count ?>"
        },
        <?php endif; ?>
        "offers": {
            "@type": "Offer",
            "url": "<?= $safe_url ?>",
            "priceCurrency": "PKR",
            "price": "<?= $prod_price ?>",
            "availability": "https://schema.org/InStock",
            "seller": {
                "@type": "Organization",
                "name": "<?= h(SITE_NAME) ?>"
            }
        },
        "brand": {
            "@type": "Brand",
            "name": "<?= h(SITE_NAME) ?>"
        }
    }
    </script>
<?php
            break;

        case 'organization':
?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "<?= h(SITE_NAME) ?>",
        "url": "<?= SITE_URL ?>",
        "logo": "<?= SITE_LOGO ?>",
        "description": "<?= h(SITE_DESC) ?>",
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+92-XXX-XXXXXXX",
            "contactType": "customer service",
            "availableLanguage": ["English", "Urdu"]
        },
        "sameAs": [
            "https://facebook.com/javeriastore",
            "https://instagram.com/javeriastore",
            "https://twitter.com/javeria_store"
        ]
    }
    </script>
<?php
            break;

        case 'webpage':
        case 'website':
        default:
            $schema_type = ($seo_schema === 'website') ? 'WebSite' : 'WebPage';
?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "<?= $schema_type ?>",
        "name": "<?= $safe_title ?>",
        "description": "<?= $safe_desc ?>",
        "url": "<?= $safe_url ?>",
        "image": "<?= $safe_image ?>",
        "about": "<?= h(SITE_DESC) ?>",
        "potentialAction": {
            "@type": "SearchAction",
            "target": "<?= SITE_URL ?>/shop/all.php?q={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    }
    </script>
<?php
            break;
    }
}

/**
 * Render breadcrumb JSON-LD.
 * Pass array of ['name'=>'...', 'url'=>'...'] items.
 */
function seo_breadcrumb_jsonld($items) {
    if (empty($items)) return;
    $item_list = [];
    foreach ($items as $i => $item) {
        $item_list[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['name'],
            'item' => $item['url'],
        ];
    }
?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "BreadcrumbList",
        "itemListElement": <?= json_encode($item_list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
    }
    </script>
<?php
}
