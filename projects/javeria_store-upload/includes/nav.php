<?php
include_once __DIR__ . "/helpers.php";
include_once __DIR__ . "/seo.php";

if (session_status() === PHP_SESSION_NONE) {
    secure_session_start();
}

include __DIR__ . "/../config/connect.php";

// Mint the persistent visitor cookie before any output is sent so that
// wishlist lookups stay stable across localhost vs 127.0.0.1 and IP changes.
visitor_id();

if (!isset($root_path)) $root_path = "";
$rp = $root_path;

$visitor = visitor_id();

// Cache the cart count for 15 seconds per visitor to avoid a query on every page view
$cart_cache_key = 'nav_cart_' . md5($visitor);
$cart_count = cache_get($cart_cache_key);
if ($cart_count === null) {
    $count = "SELECT SUM(product_quantity) as total_items FROM add_to_cart WHERE ip_address=?";
    $count_query = prepared_query($count, [$visitor]);
    $count_data = $count_query ? mysqli_fetch_assoc($count_query) : null;
    $cart_count = $count_data['total_items'] ?? 0;
    cache_set($cart_cache_key, (int)$cart_count, 15);
}
$cart_count = (int)$cart_count;

// Cache the wishlist count for 15 seconds per visitor to avoid a query on every page view
$wishlist_cache_key = 'nav_wishlist_' . md5($visitor);
$wishlist_count = cache_get($wishlist_cache_key);
if ($wishlist_count === null) {
    $wcount = "SELECT COUNT(*) as total_items FROM wishlist WHERE ip_address=?";
    $wcount_query = prepared_query($wcount, [$visitor]);
    $wcount_data = $wcount_query ? mysqli_fetch_assoc($wcount_query) : null;
    $wishlist_count = $wcount_data['total_items'] ?? 0;
    cache_set($wishlist_cache_key, (int)$wishlist_count, 15);
}
$wishlist_count = (int)$wishlist_count;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    seo_render_head();
    ?>

    <?php
    include "links.php";
    ?>
    <script src="<?= $rp ?>assets/js/features.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/features.js'); ?>"></script>
    <script src="<?= $rp ?>assets/js/animations.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/animations.js'); ?>"></script>
    <script>window.JAVERIA_BASE = <?= json_encode(site_base_path(), JSON_UNESCAPED_SLASHES); ?>;</script>
    <style>
        :root {
            --color-primary: #1a1a1a;
            --color-secondary: #f8f8f8;
            --color-accent: #d4a574;
            --color-accent-dark: #b8895a;
            --color-white: #ffffff;
            --color-text: #2c2c2c;
            --color-text-light: #666666;
            --color-border: #e8e8e8;
            --color-bg: #ffffff;
            --card-bg: #ffffff;
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Lato', sans-serif;
            --transition: all 0.4s ease;
            --shadow-soft: 0 2px 20px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 8px 40px rgba(0, 0, 0, 0.12);
        }

        body { background: var(--color-bg); }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            color: var(--color-text);
            background: var(--color-white);
        }

        /* ══════════════════════════════
           MARQUEE
        ══════════════════════════════ */
        .navbar-marquee-bar {
            background: var(--color-primary);
            color: var(--color-white);
            padding: 10px 0;
            overflow: hidden;
            height: 40px;
            display: flex;
            align-items: center;
            position: relative;
            z-index: 999;
        }

        .navbar-marquee-content {
            display: flex;
            animation: navbar-scroll 30s linear infinite;
            white-space: nowrap;
        }

        .navbar-marquee-text {
            padding: 0 50px;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 1px;
        }

        .navbar-marquee-text::after {
            content: '✦';
            margin-left: 50px;
            opacity: 0.5;
        }

        @keyframes navbar-scroll {
            0% {
                transform: translateX(0);
            }

            100% {
                transform: translateX(-50%);
            }
        }

        /* ══════════════════════════════
           TEXT LOGO
        ══════════════════════════════ */
        .navbar-logo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            cursor: pointer;
            transition: opacity 0.4s ease, transform 0.4s ease;
            padding: 4px 0;
            user-select: none;
            flex-shrink: 0;
        }

        .navbar-logo-wrap:hover {
            opacity: 0.88;
            transform: scale(1.015);
        }

        .navbar-logo-javeria {
            font-family: var(--font-display);
            font-style: italic;
            font-size: 2.6rem;
            font-weight: 600;
            color: var(--color-accent);
            letter-spacing: 3px;
            line-height: 1;
        }

        .navbar-logo-rule {
            width: 100%;
            height: 1px;
            background: linear-gradient(to right, transparent, var(--color-accent), transparent);
            margin: 5px 0 4px;
        }

        .navbar-logo-sub {
            font-family: var(--font-body);
            font-size: 0.58rem;
            font-weight: 700;
            color: var(--color-text-light);
            letter-spacing: 4px;
            text-transform: uppercase;
            line-height: 1;
            white-space: nowrap;
        }

        /* ══════════════════════════════
           MAIN NAVBAR
        ══════════════════════════════ */
        .navbar-main {
            background: var(--color-white);
            border-bottom: 1px solid var(--color-border);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: var(--transition);
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 100px;
        }

        .navbar-main.navbar-scrolled {
            box-shadow: var(--shadow-hover);
        }

        .navbar-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .navbar-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 22px;
            cursor: pointer;
            color: var(--color-primary);
            transition: var(--transition);
        }

        .navbar-menu-toggle:hover {
            color: var(--color-accent);
        }

        /* ── Center nav links ── */
        .navbar-nav-links {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            list-style: none;
        }

        .navbar-nav-link {
            color: var(--color-text);
            text-decoration: none;
            font-size: 15.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 0;
            position: relative;
            transition: var(--transition);
            white-space: nowrap;
        }

        .navbar-nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--color-accent);
            transition: var(--transition);
            transform: translateX(-50%);
        }

        .navbar-nav-link:hover {
            color: var(--color-accent);
        }

        .navbar-nav-link:hover::after {
            width: 80%;
        }

        /* ── Right: actions ── */
        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 1.4rem;
        }

        /* ── User greeting ── */
        .navbar-user-greeting {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            line-height: 1.2;
            text-decoration: none;
        }

        .navbar-user-hi {
            font-size: 1rem;
            font-weight: 600;
            color: var(--color-text-light);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .navbar-user-name {
            font-family: var(--font-display);
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--color-accent);
            letter-spacing: 0.5px;
            line-height: 1;
        }

        .navbar-action-icon {
            font-size: 18px;
            color: var(--color-primary);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            text-decoration: none;
        }

        .navbar-action-icon:hover {
            color: var(--color-accent);
            transform: translateY(-2px);
        }

        .navbar-cart-link {
            position: relative;
        }

        .navbar-cart-counter {
            position: absolute;
            top: -10px;
            right: -12px;
            background: #d4a574;
            color: white;
            font-size: 11px;
            font-weight: bold;
            padding: 2px 4px;
            border-radius: 50%;
        }

        /* ══════════════════════════════
           HIDDEN CHECKBOXES
        ══════════════════════════════ */
        #navbar-search-toggle,
        #navbar-menu-toggle {
            display: none;
        }

        /* ══════════════════════════════
           PREMIUM SEARCH OVERLAY
        ══════════════════════════════ */
        .search-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 100000;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.4s ease, visibility 0.4s;
            overflow-y: auto;
        }

        .search-overlay.active {
            opacity: 1;
            visibility: visible;
            pointer-events: all;
        }

        .search-overlay-inner {
            max-width: 960px;
            margin: 0 auto;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        /* ── Search Header ── */
        .search-overlay-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: var(--color-white);
            border-radius: 16px;
            padding: 0.3rem 0.3rem 0.3rem 1.5rem;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.15);
            margin-top: 3rem;
            transition: var(--transition);
        }

        .search-overlay-header:focus-within {
            box-shadow: 0 8px 50px rgba(212, 165, 116, 0.25);
            border: 1px solid var(--color-accent);
        }

        .search-overlay-icon {
            color: var(--color-text-light);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .search-overlay-input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 1.15rem;
            font-family: var(--font-body);
            color: var(--color-text);
            background: transparent;
            padding: 1rem 0;
        }

        .search-overlay-input::placeholder {
            color: #aaa;
        }

        .search-overlay-clear {
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--color-text-light);
            cursor: pointer;
            padding: 0.5rem;
            display: none;
            transition: var(--transition);
        }

        .search-overlay-clear.visible {
            display: block;
        }

        .search-overlay-clear:hover {
            color: var(--color-primary);
            transform: rotate(90deg);
        }

        .search-overlay-close {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            background: var(--color-primary);
            color: var(--color-white);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1.5rem;
            transition: var(--transition);
            flex-shrink: 0;
        }

        .search-overlay-close:hover {
            background: var(--color-accent);
            transform: rotate(90deg);
        }

        /* ── Filters ── */
        .search-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            align-items: center;
        }

        .search-filter-pill {
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            border: 1.5px solid var(--color-border);
            background: rgba(255, 255, 255, 0.95);
            color: var(--color-text);
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: var(--transition);
            font-family: var(--font-body);
            user-select: none;
        }

        .search-filter-pill:hover {
            border-color: var(--color-accent);
            transform: translateY(-1px);
        }

        .search-filter-pill.active {
            background: var(--color-accent);
            color: var(--color-white);
            border-color: var(--color-accent);
        }

        .search-price-range {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.95);
            padding: 0.35rem 1rem;
            border-radius: 50px;
            border: 1.5px solid var(--color-border);
        }

        .search-price-input {
            width: 70px;
            padding: 0.3rem 0.5rem;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            font-size: 0.82rem;
            font-family: var(--font-body);
            outline: none;
            transition: var(--transition);
            text-align: center;
        }

        .search-price-input:focus {
            border-color: var(--color-accent);
        }

        .search-price-sep {
            color: var(--color-text-light);
            font-size: 0.8rem;
        }

        .search-rating-filter {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            background: rgba(255, 255, 255, 0.95);
            padding: 0.35rem 1rem;
            border-radius: 50px;
            border: 1.5px solid var(--color-border);
            cursor: pointer;
            transition: var(--transition);
        }

        .search-rating-filter:hover {
            border-color: var(--color-accent);
        }

        .search-rating-filter.active {
            background: var(--color-accent);
            border-color: var(--color-accent);
        }

        .search-rating-filter.active .search-star {
            color: #fff;
        }

        .search-star {
            color: #ffd700;
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-star.empty {
            color: #ddd;
        }

        .search-rating-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--color-text-light);
            margin-left: 0.2rem;
        }

        .search-rating-filter.active .search-rating-label {
            color: #fff;
        }

        /* ── View All Results Link ── */
        .search-view-all {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.85rem 1.5rem;
            background: var(--color-primary);
            color: var(--color-white);
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.88rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            transition: var(--transition);
            margin-top: 0.5rem;
        }
        .search-view-all:hover {
            background: var(--color-accent);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(212,165,116,0.35);
        }

        /* ── Suggestions Dropdown ── */
        .search-suggestions {
            background: var(--color-white);
            border-radius: 16px;
            box-shadow: 0 8px 40px rgba(0, 0, 0, 0.12);
            overflow: hidden;
            display: none;
            max-height: 360px;
            overflow-y: auto;
        }

        .search-suggestions.visible {
            display: block;
        }

        .search-suggestion-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1.2rem;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: var(--color-text);
        }

        .search-suggestion-item:hover {
            background: var(--color-secondary);
        }

        .search-suggestion-img {
            width: 44px;
            height: 44px;
            border-radius: 8px;
            object-fit: cover;
            background: var(--color-secondary);
            flex-shrink: 0;
        }

        .search-suggestion-info {
            flex: 1;
            min-width: 0;
        }

        .search-suggestion-name {
            font-size: 0.92rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .search-suggestion-cat {
            font-size: 0.75rem;
            color: var(--color-text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .search-suggestion-price {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 700;
            color: var(--color-accent);
            flex-shrink: 0;
        }

        .search-suggestion-item .hl {
            color: var(--color-accent);
            font-weight: 700;
        }

        .search-suggestion-item.sug-active {
            background: var(--color-secondary);
        }

        .search-suggestion-item.sug-active .search-suggestion-name {
            color: var(--color-accent-dark);
        }

        .search-suggestions-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            padding: 0.85rem 1.2rem;
            border-top: 1px solid var(--color-border);
            background: var(--color-secondary);
            font-size: 0.82rem;
            color: var(--color-text-light);
            text-decoration: none;
            transition: var(--transition);
            cursor: pointer;
        }

        .search-suggestions-footer:hover,
        .search-suggestions-footer.sug-active {
            background: var(--color-accent);
            color: var(--color-white);
        }

        .search-suggestions-footer .sug-count {
            font-weight: 700;
        }

        .search-suggestions-hint {
            padding: 1.1rem 1.2rem;
            color: var(--color-text-light);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .search-suggestions-hint i {
            color: var(--color-accent);
        }

        /* ── Results Grid ── */
        .search-results-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.2rem;
            display: none;
        }

        .search-results-grid.visible {
            display: grid;
        }

        .search-result-card {
            background: var(--color-white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.06);
            transition: var(--transition);
            text-decoration: none;
            color: var(--color-text);
            animation: fadeInUp 0.4s ease both;
        }

        .search-result-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }

        .search-result-img-wrap {
            position: relative;
            width: 100%;
            padding-top: 100%;
            overflow: hidden;
            background: var(--color-secondary);
        }

        .search-result-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .search-result-card:hover .search-result-img {
            transform: scale(1.08);
        }

        .search-result-info {
            padding: 0.9rem;
        }

        .search-result-name {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .search-result-stars {
            font-size: 0.75rem;
            color: #ffd700;
            margin-bottom: 0.3rem;
        }

        .search-result-stars .count {
            color: var(--color-text-light);
            font-size: 0.7rem;
            margin-left: 0.2rem;
        }

        .search-result-price {
            font-family: var(--font-display);
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--color-accent);
        }

        .search-no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            color: var(--color-text-light);
        }

        .search-no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .search-no-results h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            color: var(--color-text);
            margin-bottom: 0.3rem;
        }

        .search-loading {
            text-align: center;
            padding: 2rem;
            display: none;
        }

        .search-loading.visible {
            display: block;
        }

        .search-loading-spinner {
            display: inline-block;
            width: 36px;
            height: 36px;
            border: 3px solid var(--color-border);
            border-top-color: var(--color-accent);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* ── Responsive Search Overlay ── */
        @media (max-width: 768px) {
            .search-overlay-inner {
                padding: 1rem;
            }

            .search-overlay-header {
                margin-top: 1rem;
                padding: 0.2rem 0.2rem 0.2rem 1rem;
            }

            .search-overlay-input {
                font-size: 1rem;
                padding: 0.8rem 0;
            }

            .search-overlay-close {
                width: 42px;
                height: 42px;
                font-size: 1.3rem;
            }

            .search-results-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }

            .search-filters {
                gap: 0.5rem;
            }

            .search-price-range {
                padding: 0.25rem 0.8rem;
            }

            .search-price-input {
                width: 60px;
                font-size: 0.78rem;
            }
        }

        @media (max-width: 400px) {
            .search-results-grid {
                grid-template-columns: 1fr;
            }

            .search-overlay-inner {
                padding: 0.75rem;
            }

            .search-overlay-header {
                padding: 0.2rem 0.2rem 0.2rem 0.8rem;
            }
        }

        /* ══════════════════════════════
           MOBILE MENU SIDEBAR
        ══════════════════════════════ */
        .navbar-mobile-menu {
            position: fixed;
            top: 0;
            left: -290px;
            width: 290px;
            height: 100vh;
            background: var(--color-white);
            z-index: 10002;
            transition: var(--transition);
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.18);
            overflow-y: auto;
        }

        #navbar-menu-toggle:checked~.navbar-mobile-menu {
            left: 0;
        }

        .navbar-mobile-header {
            background: var(--color-primary);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-mobile-logo {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .navbar-mobile-logo-javeria {
            font-family: var(--font-display);
            font-style: italic;
            font-size: 1.6rem;
            font-weight: 600;
            color: var(--color-accent);
            letter-spacing: 2px;
            line-height: 1;
        }

        .navbar-mobile-logo-sub {
            font-family: var(--font-body);
            font-size: 0.5rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.55);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-top: 3px;
        }

        .navbar-mobile-close {
            background: none;
            border: none;
            font-size: 26px;
            color: var(--color-white);
            cursor: pointer;
            transition: var(--transition);
            line-height: 1;
        }

        .navbar-mobile-close:hover {
            transform: rotate(90deg);
            color: var(--color-accent);
        }

        .navbar-mobile-menu-list {
            list-style: none;
        }

        .navbar-mobile-menu-item {
            border-bottom: 1px solid var(--color-border);
        }

        .navbar-mobile-menu-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 22px;
            color: var(--color-text);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            transition: var(--transition);
        }

        .navbar-mobile-menu-link:hover {
            background: var(--color-secondary);
            color: var(--color-accent);
            padding-left: 28px;
        }

        /* Mobile user greeting */
        .navbar-mobile-user-greeting {
            padding: 14px 22px;
            background: rgba(212, 165, 116, 0.08);
            border-bottom: 1px solid var(--color-border);
            text-decoration: none;
        }

        .navbar-mobile-user-hi {
            font-size: 0.65rem;
            color: var(--color-text-light);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .navbar-mobile-user-name {
            font-family: var(--font-display);
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--color-accent);
        }

        /* ══════════════════════════════
           OVERLAYS
        ══════════════════════════════ */
        .navbar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.48);
            z-index: 10001;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease;
        }

        #navbar-search-toggle:checked~.navbar-search-overlay,
        #navbar-menu-toggle:checked~.navbar-menu-overlay {
            opacity: 1;
            pointer-events: all;
        }

        /* ══════════════════════════════
           RESPONSIVE
        ══════════════════════════════ */
        @media (max-width: 1300px) {
            .navbar-nav-links {
                gap: 1.2rem;
            }

            .navbar-nav-link {
                font-size: 14.5px;
            }
        }

        @media (max-width: 1100px) {
            .navbar-nav-links {
                gap: 0.9rem;
            }

            .navbar-nav-link {
                font-size: 13.5px;
                letter-spacing: 0.3px;
            }

            .navbar-main {
                padding: 0 1.5rem;
            }
        }

        @media (max-width: 900px) {
            .navbar-nav-links {
                gap: 0.7rem;
            }

            .navbar-nav-link {
                font-size: 12.5px;
                letter-spacing: 0.2px;
            }
        }

        @media (max-width: 768px) {
            .navbar-main {
                padding: 0 1rem;
            }

            .navbar-menu-toggle {
                display: block;
            }

            .navbar-nav-links {
                display: none;
            }

            .navbar-actions {
                gap: 1rem;
            }

            .navbar-action-icon {
                font-size: 17px;
            }

            .navbar-search-bar {
                padding: 0.9rem 1rem;
            }

            .navbar-user-greeting {
                display: none;
            }
        }

        @media (max-width: 576px) {
            .navbar-main {
                padding: 0 0.75rem;
            }

            .navbar-marquee-text {
                font-size: 11px;
                padding: 0 35px;
            }
        }

        @media (max-width: 400px) {
            .navbar-main {
                padding: 0 0.5rem;
                height: 90px;
            }

            .navbar-marquee-text {
                font-size: 10px;
                padding: 0 28px;
            }

            .navbar-actions {
                gap: 0.75rem;
            }

            .navbar-action-icon {
                font-size: 16px;
            }
        }

        @media (max-width: 320px) {
            .navbar-main {
                padding: 0 0.4rem;
                height: 85px;
            }

            .navbar-actions {
                gap: 0.6rem;
            }
        }

        @media (hover: none) and (pointer: coarse) {
            .navbar-action-icon {
                padding: 6px;
            }

            .navbar-mobile-menu-link {
                padding: 18px 22px;
            }
        }
    </style>
</head>

<body>
    <?php echo render_flash(); ?>
    <script>if(typeof PageLoader !== 'undefined') PageLoader.show('Welcome to Javeria Store');</script>

    <!-- ── Marquee ── -->
    <div class="navbar-marquee-bar">
        <div class="navbar-marquee-content">
            <span class="navbar-marquee-text">Welcome To Javeria Cosmetics and Jwellery Store</span>
            <span class="navbar-marquee-text">We Have a Best Products Of Cosmetics and Jwellery</span>
            <span class="navbar-marquee-text">Welcome To Javeria Cosmetics and Jwellery Store</span>
            <span class="navbar-marquee-text">We Have a Best Products Of Cosmetics and Jwellery</span>
            <span class="navbar-marquee-text">Welcome To Javeria Cosmetics and Jwellery Store</span>
            <span class="navbar-marquee-text">We Have a Best Products Of Cosmetics and Jwellery</span>
        </div>
    </div>

    <!-- ── Hidden Checkboxes ── -->
    <input type="checkbox" id="navbar-search-toggle">
    <input type="checkbox" id="navbar-menu-toggle">

    <!-- ── Overlays ── -->
    <label for="navbar-search-toggle" class="navbar-overlay navbar-search-overlay"></label>
    <label for="navbar-menu-toggle" class="navbar-overlay navbar-menu-overlay"></label>

    <!-- ── Premium Search Overlay ── -->
    <div class="search-overlay" id="searchOverlay" role="dialog" aria-modal="true" aria-label="Search products">
        <div class="search-overlay-inner">
            <!-- Search Header -->
            <div class="search-overlay-header">
                <i class="fas fa-search search-overlay-icon"></i>
                <input type="text" class="search-overlay-input" id="searchInput"
                    placeholder="Search for jewellery, cosmetics..." autocomplete="off"
                    aria-label="Search products">
                <button class="search-overlay-clear" id="searchClearBtn" title="Clear search" aria-label="Clear search">×</button>
                <button class="search-overlay-close" id="searchCloseBtn" title="Close search" aria-label="Close search">✕</button>
            </div>

            <!-- Filters -->
            <div class="search-filters" id="searchFilters">
                <!-- Category pills will be injected by JS -->
                <div class="search-price-range">
                    <span style="font-size:0.78rem;color:#666;">Rs.</span>
                    <input type="number" class="search-price-input" id="searchMinPrice"
                        placeholder="Min" min="0" value="">
                    <span class="search-price-sep">—</span>
                    <input type="number" class="search-price-input" id="searchMaxPrice"
                        placeholder="Max" min="0" value="">
                </div>
                <div class="search-rating-filter" id="searchRatingFilter" data-rating="0">
                    <span class="search-star">★</span>
                    <span class="search-rating-label">Min Rating</span>
                </div>
            </div>

            <!-- Loading -->
            <div class="search-loading" id="searchLoading">
                <div class="search-loading-spinner"></div>
            </div>

            <!-- Suggestions Dropdown -->
            <div class="search-suggestions" id="searchSuggestions"></div>

            <!-- Results Grid -->
            <div class="search-results-grid" id="searchResultsGrid"></div>
        </div>
    </div>

    <!-- ── Mobile Menu ── -->
    <div class="navbar-mobile-menu">
        <div class="navbar-mobile-header">
            <div class="navbar-mobile-logo">
                <span class="navbar-mobile-logo-javeria">Javeria</span>
                <span class="navbar-mobile-logo-sub">Cosmetics &amp; Jewellery</span>
            </div>
            <label for="navbar-menu-toggle" class="navbar-mobile-close">×</label>
        </div>
        <ul class="navbar-mobile-menu-list">

            <?php if (isset($_SESSION['user'])): ?>
                <li>
                    <a href="<?= $rp ?>user/profile.php" class="navbar-mobile-user-greeting">
                        <span class="navbar-mobile-user-hi">Welcome</span>
                        <span class="navbar-mobile-user-name"><?php echo h($_SESSION['user']); ?></span>
                    </a>

                </li>
            <?php endif; ?>

            <li class="navbar-mobile-menu-item"><a href="<?= $rp ?>index.php" class="navbar-mobile-menu-link">HOME <i class="fas fa-chevron-right"></i></a></li>
            <li class="navbar-mobile-menu-item"><a href="<?= $rp ?>shop/all.php" class="navbar-mobile-menu-link">SHOP ALL <i class="fas fa-chevron-right"></i></a></li>
            <li class="navbar-mobile-menu-item"><a href="<?= $rp ?>shop/cosmetics.php" class="navbar-mobile-menu-link">COSMETICS <i class="fas fa-chevron-right"></i></a></li>
            <li class="navbar-mobile-menu-item"><a href="<?= $rp ?>shop/jewellery.php" class="navbar-mobile-menu-link">JEWELLERY <i class="fas fa-chevron-right"></i></a></li>
            <li class="navbar-mobile-menu-item"><a href="<?= $rp ?>pages/about.php" class="navbar-mobile-menu-link">ABOUT US <i class="fas fa-chevron-right"></i></a></li>
            <li class="navbar-mobile-menu-item"><a href="<?= $rp ?>pages/contact.php" class="navbar-mobile-menu-link">CONTACT US <i class="fas fa-chevron-right"></i></a></li>

            <?php if (isset($_SESSION['user'])): ?>
                <li class="navbar-mobile-menu-item">
                    <a href="<?= $rp ?>user/logout.php" class="navbar-mobile-menu-link">LOGOUT <i class="fas fa-chevron-right"></i></a>
                </li>
            <?php else: ?>
                <li class="navbar-mobile-menu-item">
                    <a href="<?= $rp ?>user/login.php" class="navbar-mobile-menu-link">LOGIN <i class="fas fa-chevron-right"></i></a>
                </li>
            <?php endif; ?>

        </ul>
    </div>

    <!-- ── Main Navbar ── -->
    <nav class="navbar-main" id="navbar-main">

        <div class="navbar-left">
            <label for="navbar-menu-toggle" class="navbar-menu-toggle" aria-label="Open menu" title="Open menu">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </label>
            <a href="<?= $rp ?>index.php" class="navbar-logo-wrap">
                <span class="navbar-logo-javeria">Javeria</span>
                <div class="navbar-logo-rule"></div>
                <span class="navbar-logo-sub">Cosmetics &amp; Jewellery</span>
            </a>
        </div>

        <ul class="navbar-nav-links">
            <li><a href="<?= $rp ?>index.php" class="navbar-nav-link">HOME</a></li>
            <li><a href="<?= $rp ?>shop/all.php" class="navbar-nav-link">SHOP ALL</a></li>
            <li><a href="<?= $rp ?>shop/cosmetics.php" class="navbar-nav-link">COSMETICS</a></li>
            <li><a href="<?= $rp ?>shop/jewellery.php" class="navbar-nav-link">JEWELLERY</a></li>
            <li><a href="<?= $rp ?>pages/about.php" class="navbar-nav-link">ABOUT</a></li>
            <li><a href="<?= $rp ?>pages/contact.php" class="navbar-nav-link">CONTACT</a></li>

            <?php if (isset($_SESSION['user'])): ?>
                <li><a href="<?= $rp ?>user/logout.php" class="navbar-nav-link">LOGOUT</a></li>
            <?php else: ?>
                <li><a href="<?= $rp ?>user/login.php" class="navbar-nav-link">LOGIN</a></li>
            <?php endif; ?>
        </ul>

        <div class="navbar-actions">

            <!-- User greeting — right side, no link -->
            <?php if (isset($_SESSION['user'])): ?>
                <a href="<?= $rp ?>user/profile.php" class="navbar-user-greeting">
                    <span class="navbar-user-hi">Welcome</span>
                    <span class="navbar-user-name"><?php echo h($_SESSION['user']); ?></span>
                </a>
            <?php endif; ?>

            <label for="navbar-search-toggle" class="navbar-action-icon" title="Search" aria-label="Search">
                <i class="fas fa-search" aria-hidden="true"></i>
            </label>
            <a href="<?= $rp ?>shop/wishlist.php" class="navbar-action-icon navbar-cart-link" title="Wishlist" aria-label="Wishlist<?= $wishlist_count > 0 ? ', ' . (int)$wishlist_count . ' items' : '' ?>">
                <i class="far fa-heart" aria-hidden="true"></i>
                <?php if ($wishlist_count > 0): ?>
                    <span class="navbar-cart-counter" aria-hidden="true"><?php echo $wishlist_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= $rp ?>shop/compare.php" class="navbar-action-icon" title="Compare products" aria-label="Compare products" style="position:relative;">
                <i class="fas fa-balance-scale" aria-hidden="true"></i>
                <span class="navbar-cart-counter" id="compareBadge" aria-hidden="true" style="display:none;background:#e74c3c;font-size:10px;min-width:18px;height:18px;padding:0 4px;line-height:18px;">0</span>
            </a>
            <a href="<?= $rp ?>shop/cart.php" class="navbar-action-icon navbar-cart-link" title="Shopping cart" aria-label="Shopping cart<?= $cart_count > 0 ? ', ' . (int)$cart_count . ' items' : '' ?>">
                <i class="fas fa-shopping-bag" aria-hidden="true"></i>
                <?php if ($cart_count > 0): ?>
                    <span class="navbar-cart-counter" aria-hidden="true"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
        </div>

    </nav>

    <!-- ═══════════════════════════════════════════════════════ -->
    <!-- PREMIUM LIVE SEARCH JAVASCRIPT -->
    <!-- ═══════════════════════════════════════════════════════ -->
    <script id="search-script">
        // ── Scroll Effect ──
        window.addEventListener('scroll', () => {
            document.getElementById('navbar-main')
                .classList.toggle('navbar-scrolled', window.pageYOffset > 50);
        });

        // ── Premium Search Engine ──
        (function() {
            'use strict';

            // ── Absolute site base path injected by PHP (e.g. "/javeria_store" or "").
            //    Previously the URL was derived from .src of this INLINE script, which is
            //    always "" for inline scripts — that produced "/ajax/search.php" (site
            //    root) instead of "/javeria_store/ajax/search.php", breaking every search.
            var siteBase = <?= json_encode(site_base_path(), JSON_UNESCAPED_SLASHES); ?>;

            // ── Compute absolute search URL (works from any page depth) ──
            var searchUrl = siteBase + '/ajax/search.php';

            const overlay = document.getElementById('searchOverlay');
            const input = document.getElementById('searchInput');
            const clearBtn = document.getElementById('searchClearBtn');
            const closeBtn = document.getElementById('searchCloseBtn');
            const suggestions = document.getElementById('searchSuggestions');
            const resultsGrid = document.getElementById('searchResultsGrid');
            const loading = document.getElementById('searchLoading');
            const filters = document.getElementById('searchFilters');
            const minPrice = document.getElementById('searchMinPrice');
            const maxPrice = document.getElementById('searchMaxPrice');
            const ratingFilter = document.getElementById('searchRatingFilter');

            const searchTrigger = document.querySelector('label[for="navbar-search-toggle"]');

            let searchTimeout = null;
            let currentQuery = '';
            let activeRating = 0;
            let activeCategory = '';
            // Monotonic request id — stale responses (e.g. a debounced suggestions
            // fetch resolving after the user hit Enter) are ignored.
            let searchReqId = 0;

            // ── Open / Close ──
            let lastFocused = null;

            function openSearch() {
                // Keep the hidden checkbox in sync so the dark page-overlay CSS stays visible
                var toggle = document.getElementById('navbar-search-toggle');
                if (toggle) toggle.checked = true;
                lastFocused = document.activeElement;
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                setTimeout(() => input.focus(), 300);
                loadCategories();
            }

            function closeSearch() {
                // Uncheck the hidden checkbox so the dark page-overlay CSS is hidden again
                var toggle = document.getElementById('navbar-search-toggle');
                if (toggle) toggle.checked = false;
                overlay.classList.remove('active');
                document.body.style.overflow = '';
                input.value = '';
                clearBtn.classList.remove('visible');
                suggestions.classList.remove('visible');
                resultsGrid.classList.remove('visible');
                resultsGrid.innerHTML = '';
                // Return focus to whatever opened the overlay
                if (lastFocused && typeof lastFocused.focus === 'function') {
                    lastFocused.focus();
                }
                lastFocused = null;
            }

            // Trap Tab focus inside the open dialog
            overlay.addEventListener('keydown', (e) => {
                if (e.key !== 'Tab' || !overlay.classList.contains('active')) return;
                const focusables = overlay.querySelectorAll('button, input, select, textarea, a[href], [tabindex]:not([tabindex="-1"])');
                if (focusables.length === 0) return;
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            });

            // Open via search icon
            if (searchTrigger) {
                searchTrigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    openSearch();
                });
            }

            closeBtn.addEventListener('click', closeSearch);

            // Escape key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && overlay.classList.contains('active')) {
                    closeSearch();
                }
                // Ctrl+K or Cmd+K
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (overlay.classList.contains('active')) {
                        closeSearch();
                    } else {
                        openSearch();
                    }
                }
            });

            // Click outside to close
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    closeSearch();
                }
            });

            // ── Search Function ──
            // While typing (any length) we fetch the lightweight suggestion set and
            // show it as a dropdown. The full results grid is only rendered when the
            // user presses Enter, clicks the "See all results" footer, or the Enter
            // key fires. This gives the classic "type → instant suggestions" UX.
            function performSearch() {
                const q = input.value.trim();
                currentQuery = q;

                // Show/hide clear button
                if (q.length > 0) {
                    clearBtn.classList.add('visible');
                } else {
                    clearBtn.classList.remove('visible');
                }

                if (q.length === 0 && !activeCategory && !minPrice.value && !maxPrice.value && activeRating === 0) {
                    suggestions.classList.remove('visible');
                    resultsGrid.classList.remove('visible');
                    resultsGrid.innerHTML = '';
                    loading.classList.remove('visible');
                    return;
                }

                const params = new URLSearchParams();
                if (q) params.set('q', q);
                if (activeCategory) params.set('cat', activeCategory);
                if (minPrice.value) params.set('min_price', minPrice.value);
                if (maxPrice.value) params.set('max_price', maxPrice.value);
                if (activeRating > 0) params.set('min_rating', activeRating);

                // Typing → lightweight suggestions dropdown (always)
                params.set('mode', 'suggestions');
                fetchSuggestions(params);
            }

            function isCurrentReq(id) {
                return id === searchReqId;
            }

            function fetchSuggestions(params) {
                const id = ++searchReqId;
                loading.classList.add('visible');
                suggestions.classList.remove('visible');
                resultsGrid.classList.remove('visible');
                fetch(searchUrl + '?' + params.toString())
                    .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .then(data => {
                        if (!isCurrentReq(id)) return; // superseded by a newer search
                        loading.classList.remove('visible');
                        if (data.success) {
                            renderSuggestions(data);
                        } else {
                            suggestions.classList.remove('visible');
                        }
                    })
                    .catch(() => {
                        if (!isCurrentReq(id)) return;
                        loading.classList.remove('visible');
                        showError('Search unavailable. Please try again.');
                    });
            }

            function fetchFullResults(params) {
                const id = ++searchReqId;
                loading.classList.add('visible');
                fetch(searchUrl + '?' + params.toString())
                    .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                    .then(data => {
                        if (!isCurrentReq(id)) return; // superseded by a newer search
                        loading.classList.remove('visible');
                        suggestions.classList.remove('visible');
                        if (data.success) {
                            renderResults(data);
                        }
                    })
                    .catch(() => {
                        if (!isCurrentReq(id)) return;
                        loading.classList.remove('visible');
                        showError('Search unavailable. Please try again.');
                    });
            }

            function showError(msg) {
                resultsGrid.innerHTML = `
                    <div class="search-no-results">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h3>Oops!</h3>
                        <p>${msg}</p>
                    </div>
                `;
                resultsGrid.classList.add('visible');
            }

            // ── Render Suggestions ──
            function renderSuggestions(data) {
                const products = data.products || [];
                suggestions.innerHTML = '';
                currentQuery = input.value.trim();

                // A tiny hint row when the query is empty (popular categories)
                if (currentQuery.length === 0 && !activeCategory && activeRating === 0 && !minPrice.value && !maxPrice.value) {
                    if (products.length > 0) {
                        const hint = document.createElement('div');
                        hint.className = 'search-suggestions-hint';
                        hint.innerHTML = '<i class="fas fa-fire" aria-hidden="true"></i> Popular right now';
                        suggestions.appendChild(hint);
                    } else {
                        suggestions.classList.remove('visible');
                        return;
                    }
                }

                // Filtered attribute searches (category pill / rating / price) show
                // a plain list without the "See all" footer.
                const isAttrSearch = currentQuery.length === 0 && (activeCategory || activeRating > 0 || minPrice.value || maxPrice.value);

                products.forEach(p => {
                    const div = document.createElement('a');
                    div.className = 'search-suggestion-item';
                    div.href = p.url;
                    div.innerHTML = `
                        <img class="search-suggestion-img" src="${p.image}" alt="${escapeHtml(p.name)}" loading="lazy">
                        <div class="search-suggestion-info">
                            <div class="search-suggestion-name">${highlightMatch(escapeHtml(p.name), currentQuery)}</div>
                            <div class="search-suggestion-cat">${escapeHtml(p.category)}</div>
                        </div>
                        <div class="search-suggestion-price">Rs. ${escapeHtml(p.price)}</div>
                    `;
                    suggestions.appendChild(div);
                });

                // "See all N results for 'query'" footer
                if (currentQuery.length > 0) {
                    const footer = document.createElement('div');
                    footer.className = 'search-suggestions-footer';
                    footer.setAttribute('role', 'button');
                    footer.tabIndex = 0;
                    const total = data.total || products.length;
                    footer.innerHTML = `See all <span class="sug-count">${total}</span> results for "<strong>${escapeHtml(currentQuery)}</strong>" <i class="fas fa-arrow-right" aria-hidden="true"></i>`;
                    footer.addEventListener('click', () => runFullSearch());
                    footer.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); runFullSearch(); }
                    });
                    suggestions.appendChild(footer);
                }

                suggestions.classList.add('visible');
                resultsGrid.classList.remove('visible');
            }

            // ── Highlight the part of the name that matches the query ──
            function highlightMatch(name, q) {
                if (!q) return name;
                const idx = name.toLowerCase().indexOf(q.toLowerCase());
                if (idx === -1) return name;
                return name.slice(0, idx) + '<span class="hl">' + name.slice(idx, idx + q.length) + '</span>' + name.slice(idx + q.length);
            }

            // ── Full search from the suggestion footer / Enter key ──
            function runFullSearch() {
                const q = input.value.trim();
                currentQuery = q;
                if (q.length === 0 && !activeCategory && !minPrice.value && !maxPrice.value && activeRating === 0) {
                    return;
                }
                const params = new URLSearchParams();
                if (q) params.set('q', q);
                if (activeCategory) params.set('cat', activeCategory);
                if (minPrice.value) params.set('min_price', minPrice.value);
                if (maxPrice.value) params.set('max_price', maxPrice.value);
                if (activeRating > 0) params.set('min_rating', activeRating);
                params.set('mode', 'full');
                fetchFullResults(params);
            }

            // Move keyboard-active state across suggestion items and the footer
            function moveActive(newIdx, items, footer) {
                items.forEach(el => el.classList.remove('sug-active'));
                if (footer) footer.classList.remove('sug-active');
                if (newIdx === null || newIdx === undefined || newIdx < 0) return;
                if (footer && newIdx >= items.length) {
                    footer.classList.add('sug-active');
                    footer.scrollIntoView({ block: 'nearest' });
                    return;
                }
                items[newIdx].classList.add('sug-active');
                items[newIdx].scrollIntoView({ block: 'nearest' });
            }

            // ── Render Full Results ──
            function renderResults(data) {
                if (data.products.length === 0) {
                    resultsGrid.innerHTML = `
                        <div class="search-no-results">
                            <i class="fas fa-search"></i>
                            <h3>No products found</h3>
                            <p>Try adjusting your filters or search terms</p>
                        </div>
                    `;
                    resultsGrid.classList.add('visible');
                    return;
                }

                resultsGrid.innerHTML = '';
                data.products.forEach((p, idx) => {
                    const card = document.createElement('a');
                    card.className = 'search-result-card';
                    card.href = p.url;
                    card.style.animationDelay = (idx * 0.05) + 's';

                    const starsHtml = renderStars(p.avg_rating, p.review_count);

                    card.innerHTML = `
                        <div class="search-result-img-wrap">
                            <img class="search-result-img" src="${p.image}" alt="${p.name}">
                        </div>
                        <div class="search-result-info">
                            <div class="search-result-name">${escapeHtml(p.name)}</div>
                            <div class="search-result-stars">${starsHtml}</div>
                            <div class="search-result-price">Rs. ${escapeHtml(p.price)}</div>
                        </div>
                    `;
                    resultsGrid.appendChild(card);
                });

                // ── "View all results" link (when there are more matches) ──
                if (currentQuery && data.total > data.products.length) {
                    const viewAll = document.createElement('a');
                    viewAll.className = 'search-view-all';
                    viewAll.href = searchUrl.replace('/ajax/search.php', '') + '/shop/all.php?q=' + encodeURIComponent(currentQuery);
                    viewAll.innerHTML = `View all ${data.total} results <i class="fas fa-arrow-right"></i>`;
                    resultsGrid.appendChild(viewAll);
                }

                resultsGrid.classList.add('visible');
            }

            // ── Render Stars ──
            function renderStars(rating, count) {
                const full = Math.floor(rating);
                const half = (rating - full) >= 0.5 ? 1 : 0;
                let html = '';
                for (let i = 0; i < full; i++) html += '★';
                if (half) html += '★';
                for (let i = full + half; i < 5; i++) html += '<span class="empty">★</span>';
                if (count > 0) html += '<span class="count">(' + count + ')</span>';
                return html;
            }

            // ── Escape HTML ──
            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }

            // ── Load Categories ──
            function loadCategories() {
                // Check if already loaded
                if (filters.querySelector('.search-filter-pill')) return;

                fetch(searchUrl + '?q=&mode=suggestions')
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.categories) {
                            // Insert category pills before price range
                            const priceRange = filters.querySelector('.search-price-range');
                            data.categories.forEach(cat => {
                                const pill = document.createElement('button');
                                pill.className = 'search-filter-pill';
                                pill.dataset.cat = cat;
                                pill.textContent = cat;
                                pill.addEventListener('click', () => {
                                    const wasActive = pill.classList.contains('active');
                                    // Deactivate all category pills
                                    filters.querySelectorAll('.search-filter-pill')
                                        .forEach(p => p.classList.remove('active'));
                                    if (!wasActive) {
                                        pill.classList.add('active');
                                        activeCategory = cat;
                                    } else {
                                        activeCategory = '';
                                    }
                                    performSearch();
                                });
                                filters.insertBefore(pill, priceRange);
                            });
                        }
                    })
                    .catch(() => { console.warn('Failed to load categories'); });
            }

            // ── Clear Button ──
            clearBtn.addEventListener('click', () => {
                input.value = '';
                input.focus();
                clearBtn.classList.remove('visible');
                suggestions.classList.remove('visible');
                resultsGrid.classList.remove('visible');
                resultsGrid.innerHTML = '';
            });

            // ── Debounced Input (smooth live typing → instant suggestions) ──
            input.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(performSearch, 220);
            });

            // ── Keyboard navigation (↑ / ↓ / Enter) on the suggestion dropdown ──
            input.addEventListener('keydown', (e) => {
                const items = Array.from(suggestions.querySelectorAll('.search-suggestion-item'));
                const footer = suggestions.querySelector('.search-suggestions-footer');
                const activeIdx = items.findIndex(el => el.classList.contains('sug-active'));

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (activeIdx < items.length - 1) {
                        moveActive(activeIdx + 1, items, footer);
                    } else if (items.length > 0 && footer) {
                        moveActive(null, items, footer); // jump to footer
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (footer && footer.classList.contains('sug-active')) {
                        moveActive(items.length - 1, items, footer);
                    } else if (activeIdx > 0) {
                        moveActive(activeIdx - 1, items, footer);
                    } else {
                        moveActive(null, items, footer);
                    }
                } else if (e.key === 'Enter') {
                    const activeFooter = footer && footer.classList.contains('sug-active');
                    if (activeFooter) {
                        e.preventDefault();
                        runFullSearch();
                    } else if (activeIdx >= 0 && items[activeIdx]) {
                        e.preventDefault();
                        window.location.href = items[activeIdx].href;
                    } else {
                        e.preventDefault();
                        clearTimeout(searchTimeout);
                        runFullSearch();
                    }
                }
            });

            // ── Price Filter ──
            minPrice.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(performSearch, 500);
            });
            maxPrice.addEventListener('input', () => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(performSearch, 500);
            });

            // ── Rating Filter ──
            let ratingCycle = [0, 3, 4, 5];
            let ratingIdx = 0;

            ratingFilter.addEventListener('click', () => {
                ratingIdx = (ratingIdx + 1) % ratingCycle.length;
                activeRating = ratingCycle[ratingIdx];

                if (activeRating > 0) {
                    ratingFilter.classList.add('active');
                    // Update stars
                    let starsHtml = '';
                    for (let i = 0; i < 5; i++) {
                        starsHtml += i < activeRating ? '★' : '<span class="empty" style="color:#ddd;">★</span>';
                    }
                    ratingFilter.querySelector('.search-star').innerHTML = starsHtml + ' &amp; up';
                } else {
                    ratingFilter.classList.remove('active');
                    ratingFilter.querySelector('.search-star').innerHTML = '★';
                }
                performSearch();
            });

            // ── Keyboard shortcut hint ──
            console.log('🔍 Javeria Store Search: Press Ctrl+K or Cmd+K to search');
        })();
    </script>

