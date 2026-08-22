<?php
/**
 * Database-backed Product Image Endpoint
 *
 * Serves product images from the products.product_image_data BLOB column
 * when available, falling back to the physical file (or a placeholder).
 *
 * Usage (root-relative, works from any page depth):
 *   product-image.php?path=assets/c11.jpg
 *   product-image.php?id=5
 *
 * Safe: only reads files inside the project root; unknown paths return a
 * lightweight SVG placeholder with a 404 status.
 */

require_once __DIR__ . '/includes/helpers.php';
include __DIR__ . '/config/connect.php';

ensure_product_image_columns($connect);

$path = isset($_GET['path']) ? trim((string)$_GET['path']) : '';
$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$blob = null;
$mime = 'image/jpeg';
$file = '';

// ─── Resolve: by product id, else by image path ───────────────
if ($id > 0) {
    $esc = (int)$id;
    $row = mysqli_fetch_assoc(prepared_query("SELECT product_image, product_image_data, product_image_mime FROM products WHERE product_id=?", [$esc]));
    if ($row) {
        $file = $row['product_image'];
        $blob = $row['product_image_data'];
        $mime = $row['product_image_mime'] ?: $mime;
    }
} elseif ($path !== '') {
    $row = mysqli_fetch_assoc(prepared_query("SELECT product_image_data, product_image_mime FROM products WHERE product_image=? LIMIT 1", [$path]));
    if ($row) {
        $blob = $row['product_image_data'];
        $mime = $row['product_image_mime'] ?: $mime;
    }
    $file = $path;
}

// ─── Serve BLOB from database ─────────────────────────────────
if ($blob !== null && $blob !== '') {
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($blob));
    header('Cache-Control: public, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    echo $blob;
    exit;
}

// ─── Fallback: physical file (only inside project root) ───────
if ($file !== '' && strpos($file, '://') === false) {
    $full = realpath(__DIR__ . '/' . $file);
    $root = realpath(__DIR__);
    if ($full && $root && strpos($full, $root) === 0 && is_file($full)) {
        $mime = function_exists('mime_content_type') ? (mime_content_type($full) ?: 'image/jpeg') : 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($full));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($full);
        exit;
    }
}

// ─── Placeholder (no image found) ─────────────────────────────
http_response_code(404);
header('Content-Type: image/svg+xml');
header('X-Content-Type-Options: nosniff');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64">'
   . '<rect width="64" height="64" fill="#f2efe9"/>'
   . '<text x="32" y="42" font-family="Georgia,serif" font-style="italic" font-size="28" fill="#d4a574" text-anchor="middle">J</text>'
   . '</svg>';
exit;
