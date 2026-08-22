<?php
/**
 * Toggle Wishlist (Add/Remove)
 */
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
verify_csrf();

$visitor = visitor_id();
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0);
$redirect = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : (isset($_GET['redirect_url']) ? $_GET['redirect_url'] : '../index.php');

// Only allow same-site relative redirects (blocks open-redirect attacks incl. protocol-relative // URLs)
if ($redirect === '' || strpos($redirect, '://') !== false || substr($redirect, 0, 2) === '//'
    || !preg_match('@^(?:\.\.?/|/)[A-Za-z0-9_\-~&?=.#%:/]*$@', $redirect)) {
    $redirect = '../index.php';
}

if ($product_id > 0) {
    // Check if already in wishlist
    $check = db_query($connect, "SELECT id FROM wishlist WHERE ip_address=? AND product_id=?", [$visitor, $product_id]);
    if ($check && mysqli_num_rows($check) > 0) {
        // Remove
        $ok = db_query($connect, "DELETE FROM wishlist WHERE ip_address=? AND product_id=?", [$visitor, $product_id]);
        set_flash($ok ? 'info' : 'error', $ok ? 'Removed from wishlist.' : 'Could not update your wishlist.');
    } else {
        // Add
        $ok = db_query($connect, "INSERT INTO wishlist (ip_address, product_id) VALUES (?, ?)", [$visitor, $product_id]);
        set_flash($ok ? 'success' : 'error', $ok ? 'Added to wishlist.' : 'Could not update your wishlist.');
    }

    // Invalidate this visitor's cached wishlist count so the navbar badge refreshes
    if ($ok) {
        cache_delete('nav_wishlist_' . md5($visitor));
    }
}

header("Location: $redirect");
exit;
