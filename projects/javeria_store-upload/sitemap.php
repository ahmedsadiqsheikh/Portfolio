<?php
/**
 * Dynamic XML Sitemap (served at /sitemap.xml via .htaccess rewrite)
 * Lists all public, indexable pages + products for search engines.
 *
 * Session/app pages (cart, checkout, wishlist, compare, payment, login) are
 * deliberately excluded — they are noindexed and add no search value.
 * Visit: http://localhost/javeria_store/sitemap.xml
 */
header('Content-Type: application/xml; charset=utf-8');

include_once __DIR__ . '/includes/helpers.php';
include_once __DIR__ . '/includes/seo.php';
include __DIR__ . '/config/connect.php';

$base = SITE_URL; // protocol-aware + derived base path (e.g. http://localhost/javeria_store)

// ── Static Pages (lastmod derived from each file's mtime) ──
$pages = [
    ['path' => '/',                            'priority' => '1.0', 'changefreq' => 'daily'],
    ['path' => '/shop/all.php',                'priority' => '0.9', 'changefreq' => 'daily'],
    ['path' => '/shop/cosmetics.php',          'priority' => '0.8', 'changefreq' => 'daily'],
    ['path' => '/shop/jewellery.php',          'priority' => '0.8', 'changefreq' => 'daily'],
    ['path' => '/pages/about.php',             'priority' => '0.6', 'changefreq' => 'monthly'],
    ['path' => '/pages/contact.php',           'priority' => '0.6', 'changefreq' => 'monthly'],
    ['path' => '/pages/privacy-policy.php',    'priority' => '0.3', 'changefreq' => 'yearly'],
    ['path' => '/pages/refund.php',            'priority' => '0.3', 'changefreq' => 'yearly'],
    ['path' => '/pages/shipping.php',          'priority' => '0.3', 'changefreq' => 'yearly'],
    ['path' => '/pages/terms.php',             'priority' => '0.3', 'changefreq' => 'yearly'],
];

// ── Dynamic Product Pages (lastmod = product's created_at) ──
$product_res = prepared_query("SELECT product_id, created_at FROM products WHERE 1");
$product_urls = [];
if ($product_res) {
    while ($p = mysqli_fetch_assoc($product_res)) {
        $lastmod = !empty($p['created_at']) ? date('Y-m-d', strtotime($p['created_at'])) : date('Y-m-d');
        $product_urls[] = [
            'path'       => '/shop/product-detail.php?id=' . (int)$p['product_id'],
            'lastmod'    => $lastmod,
            'priority'   => '0.7',
            'changefreq' => 'weekly',
        ];
    }
}

// ── Output XML ──
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <?php foreach ($pages as $page): ?>
    <url>
        <loc><?= $base . $page['path'] ?></loc>
        <lastmod><?= date('Y-m-d', filemtime(__DIR__ . '/' . ltrim($page['path'], '/'))) ?></lastmod>
        <priority><?= $page['priority'] ?></priority>
        <changefreq><?= $page['changefreq'] ?></changefreq>
    </url>
    <?php endforeach; ?>
    <?php foreach ($product_urls as $pu): ?>
    <url>
        <loc><?= $base . $pu['path'] ?></loc>
        <lastmod><?= $pu['lastmod'] ?></lastmod>
        <priority><?= $pu['priority'] ?></priority>
        <changefreq><?= $pu['changefreq'] ?></changefreq>
    </url>
    <?php endforeach; ?>
</urlset>
