<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
verify_csrf();

if (isset($_POST['cart'])) { // get_client_ip() comes from includes/helpers.php

    // Validate redirect: only allow same-site relative paths (blocks open-redirect & JS injection)
    $redirect = $_POST['redirect_url'] ?? '../index.php';
    if ($redirect === '' || strpos($redirect, '://') !== false || substr($redirect, 0, 2) === '//'
        || !preg_match('@^(?:\.\.?/|/)[A-Za-z0-9_\-~&?=.#%:/]*$@', $redirect)) {
        $redirect = '../index.php';
    }

    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity   = (int)($_POST['qty'] ?? 0);
    $visitor    = visitor_id();

    // Validate product id + quantity
    if ($product_id <= 0 || !valid_int_range($quantity, 1, 99)) {
        set_flash('error', 'Invalid product or quantity.');
        header("Location: ../index.php");
        exit;
    }

    // Product fetch
    $product_query = db_query($connect, "SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at FROM products WHERE product_id=?", [$product_id]);
    $product = $product_query ? mysqli_fetch_assoc($product_query) : null;

    if (!$product) {
        set_flash('error', 'Product not found.');
        header("Location: $redirect");
        exit;
    }

    // Inventory check — NULL stock means "not tracked" (always allowed);
    // otherwise reject out-of-stock items and quantities above what we have.
    $stock = $product['stock_quantity'] ?? null;
    if ($stock !== null) {
        $stock = (int)$stock;
        if ($stock <= 0) {
            set_flash('error', 'Sorry, this product is currently out of stock.');
            header("Location: $redirect");
            exit;
        }
        if ($quantity > $stock) {
            set_flash('error', "Only $stock left in stock.");
            header("Location: $redirect");
            exit;
        }
    }

    $product_name  = $product['product_name'];
    $product_image = $product['product_image'];
    // Charge the sale price when the product is on sale, else the regular price
    $product_price = product_effective_price($product);

    // CHECK product already cart me hai ya nahi
    $check = db_query($connect, "
SELECT * FROM add_to_cart
WHERE product_id=?
AND ip_address=?
", [$product_id, $visitor]);

    if ($check && mysqli_num_rows($check) > 0) {
        set_flash('info', 'Product already added in cart!');
        header("Location: $redirect");
        exit;
    }

    // INSERT product
    $inserted = db_query($connect, "
    INSERT INTO add_to_cart 
    (ip_address, product_id, product_name, product_image, product_quantity, product_price)
    VALUES 
    (?, ?, ?, ?, ?, ?)
    ", [$visitor, $product_id, $product_name, $product_image, $quantity, $product_price]);

    // Invalidate this visitor's cached cart count so the navbar badge refreshes
    if ($inserted) {
        cache_delete('nav_cart_' . md5($visitor));
    }

    set_flash($inserted ? 'success' : 'error', $inserted ? 'Product successfully added to cart!' : 'Could not add the product to your cart. Please try again.');
    header("Location: $redirect");
    exit;
}
