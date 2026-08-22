<?php
/**
 * Dynamic robots.txt
 * Serves robots directives with a correctly-built sitemap URL (host + base path).
 * .htaccess rewrites /robots.txt to this file when mod_rewrite is available.
 */
include_once __DIR__ . '/includes/seo.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex'); // never index the robots.txt response itself
?>
User-agent: *
Allow: /

# ── Private / admin areas (never index) ──
Disallow: /admin/
Disallow: /actions/
Disallow: /ajax/
Disallow: /config/
Disallow: /database/
Disallow: /includes/
Disallow: /cache/
Disallow: /logs/
Disallow: /vendor/

# ── Session / account pages (noindexed too — no search value) ──
Disallow: /user/login.php
Disallow: /user/profile.php
Disallow: /user/logout.php
Disallow: /user/my-orders.php
Disallow: /shop/cart.php
Disallow: /shop/checkout.php
Disallow: /shop/wishlist.php
Disallow: /shop/compare.php
Disallow: /shop/buy-now.php
Disallow: /shop/payment-redirect.php

# ── Public areas (most-specific match wins) ──
Allow: /shop/
Allow: /pages/
Allow: /assets/
Allow: /uploads/

# Sitemap
Sitemap: <?= SITE_URL ?>/sitemap.xml
