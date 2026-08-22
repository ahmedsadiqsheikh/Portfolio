<?php
/**
 * Global head asset links — works from any page depth.
 *
 * Favicon paths are resolved relative to the site root so they stay valid on
 * root pages (index.php), subdirectories (shop/, pages/, user/), and the
 * admin panel alike.
 */
if (!defined('FAVICON_BASE')) {
    $fav_doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $fav_include  = str_replace('\\', '/', __DIR__);             // .../javeria_store/includes
    $fav_site     = rtrim(dirname($fav_include), '/');           // .../javeria_store
    $fav_base     = '';
    if ($fav_doc_root !== '' && strpos($fav_site, $fav_doc_root) === 0) {
        $fav_base = substr($fav_site, strlen($fav_doc_root));    // e.g. /javeria_store or ''
    } else {
        $fav_base = '/javeria_store';                              // fallback for unusual layouts
    }
    define('FAVICON_BASE', $fav_base);
}
?>
    <link rel="icon" href="<?= FAVICON_BASE ?>/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= FAVICON_BASE ?>/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= FAVICON_BASE ?>/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= FAVICON_BASE ?>/apple-touch-icon.png">
    <link rel="icon" type="image/svg+xml" href="<?= FAVICON_BASE ?>/favicon.svg">
    <link rel="shortcut icon" href="<?= FAVICON_BASE ?>/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://unpkg.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500;600;700&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" defer></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
