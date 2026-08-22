<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
verify_csrf();

// if (isset($_POST['remove'])) {  // get_client_ip() comes from includes/helpers.php

//     $cart_id = $_POST['cart_id'];
//     $ip = get_client_ip();

//     mysqli_query(
//         $connect,
//         "DELETE FROM add_to_cart 
//          WHERE cart_id='$cart_id' 
//          AND ip_address='$ip'"
//     );

//     header("Location: cart.php");
//     exit;
// }

if(isset($_POST['remove'])){

    $cart_id = (int)($_POST['cart_id'] ?? 0);
    $visitor = visitor_id();

    $deleted  = db_query($connect,"
    DELETE FROM add_to_cart
    WHERE cart_id=?
    AND ip_address=?
    ", [$cart_id, $visitor]);
    $affected = $deleted ? mysqli_affected_rows($connect) : 0;
    $success  = $deleted && $affected > 0;

    // Invalidate this visitor's cached cart count so the navbar badge refreshes
    if ($success) {
        cache_delete('nav_cart_' . md5($visitor));
    }

    set_flash($success ? 'success' : 'error', $success ? 'Item removed from your cart.' : 'Could not remove the item from your cart.');
    header("Location: ../shop/cart.php");
    exit;
}
?>