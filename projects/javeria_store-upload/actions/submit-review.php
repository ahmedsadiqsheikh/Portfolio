<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
verify_csrf();

if(isset($_POST['submit_review']))
{

$product_id = (int)($_POST['product_id'] ?? 0);
$name = trim((string)($_POST['reviewer_name'] ?? ''));
$email = trim((string)($_POST['reviewer_email'] ?? ''));
$rating = (int)($_POST['rating'] ?? 0);
$review = trim((string)($_POST['review_text'] ?? ''));

$review_error = '';

if ($product_id <= 0)                          $review_error = 'Invalid product.';
elseif (!valid_name($name, 2, 60))             $review_error = 'Please enter a valid name.';
elseif (!valid_email($email))                  $review_error = 'Please enter a valid email address.';
elseif (!valid_int_range($rating, 1, 5))       $review_error = 'Rating must be between 1 and 5 stars.';
elseif (!valid_length($review, 5, 1000))       $review_error = 'Review must be between 5 and 1000 characters.';

if ($review_error) {
    header("Location: ../shop/product-detail.php?id=$product_id&review_error=" . urlencode($review_error));
    exit;
}

$query = "INSERT INTO reviews(product_id,reviewer_name,reviewer_email,rating,review_text,review_date)
VALUES(?,?,?,?,?,NOW())";

$inserted = db_query($connect, $query, [$product_id, $name, $email, $rating, $review]);

if ($inserted) {
    // Review data changed — refresh admin analytics (review counts/ratings)
    invalidate_admin_cache();
    header("Location: ../shop/product-detail.php?id=$product_id&review_success=1");
} else {
    header("Location: ../shop/product-detail.php?id=$product_id&review_error=" . urlencode('Your review could not be submitted. Please try again.'));
}
exit;

}
?>