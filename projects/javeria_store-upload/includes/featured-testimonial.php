<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include __DIR__ . "/../config/connect.php";
ensure_product_stock_column($connect);
ensure_product_sale_column($connect);
verify_csrf();

if (isset($_POST['submit_review'])) {

    $name   = trim((string)($_POST['name'] ?? ''));
    $review = trim((string)($_POST['review_text'] ?? ''));
    $rating = (int)($_POST['rating'] ?? 0);

    $imagePath = '';
    if (!empty($_FILES['image']['name'])) {
        $imagePath = validate_upload('image', 'uploads/') ?: '';
    }

    // Validate: name, review length, rating 1-5
    if (valid_name($name, 2, 60) && valid_length($review, 5, 1000) && valid_int_range($rating, 1, 5)) {
        $query = "INSERT INTO testimonials(name,review_text,rating,image)
VALUES(?,?,?,?)";
        if (db_query($connect, $query, [$name, $review, $rating, $imagePath])) {
            invalidate_storefront_cache(); // testimonials render on the homepage
            set_flash('success', 'Thank you! Your review has been submitted successfully.');
        } else {
            set_flash('error', 'Your review could not be submitted. Please try again.');
        }
        header("Location: featured-testimonials.php");
        exit();
    }

    header("Location: featured-testimonials.php?error=1");
    exit();
}


// index.php pre-computes a deduplicated featured set for the homepage.
// When not provided (e.g. featured-testimonials.php page), fall back to the query.
$featured_products = $GLOBALS['home_featured_products'] ?? null;
if ($featured_products === null) {
    $res = prepared_query("
SELECT product_id, product_name, product_description, product_price, sale_price, product_image, product_cat, featured_products, stock_quantity, created_at FROM products
WHERE featured_products = 1
ORDER BY product_id DESC
LIMIT 10
");
    $featured_products = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
}

$testimonial_query = prepared_query("
SELECT * FROM testimonials
ORDER BY created_at DESC
LIMIT 10
");

?>

<style>
:root{--color-primary:#1a1a1a;--color-secondary:#f8f8f8;--color-accent:#d4a574;--color-white:#fff;--color-text:#2c2c2c;--color-text-light:#666;--color-border:#e8e8e8;--font-display:'Cormorant Garamond',serif;--font-body:'Lato',sans-serif;--transition:all .4s cubic-bezier(.4,0,.2,1)}
*{margin:0;padding:0;box-sizing:border-box}
.success-message{background:#d4edda;color:#155724;padding:1rem 2rem;text-align:center;font-size:1.1rem;margin:1rem auto;max-width:600px;border-radius:8px;border:1px solid #c3e6cb}

/* ===== FEATURED PRODUCTS ===== */
.featured-product-section{padding:5rem 2rem;background:linear-gradient(135deg,#fafafa,#f5f0eb)}
.featured-product-container{max-width:1300px;margin:0 auto}
.featured-product-section-title{font-family:var(--font-display);font-size:3rem;font-weight:600;color:var(--color-primary);text-align:center;margin-bottom:3rem}
.featured-product-section-title::after{content:'';display:block;width:80px;height:3px;background:var(--color-accent);margin:12px auto 0;border-radius:2px}
.featured-product-slider{position:relative;display:flex;align-items:center;gap:1rem}
.featured-product-track{display:flex;gap:1rem;overflow:hidden;width:100%;transition:transform .5s cubic-bezier(.4,0,.2,1)}
.featured-product-item{min-width:calc(20% - .8rem);background:var(--color-white);border:1px solid var(--color-border);border-radius:12px;overflow:hidden;transition:var(--transition);flex-shrink:0}
.featured-product-item:hover{transform:translateY(-4px);box-shadow:0 8px 30px rgba(0,0,0,.1);border-color:var(--color-accent)}
.featured-product-img-wrap{width:100%;padding-top:100%;position:relative;overflow:hidden;background:var(--color-secondary)}
.featured-product-img{position:absolute;top:0;left:0;width:100%;height:100%;object-fit:cover;transition:var(--transition)}
.featured-product-item:hover .featured-product-img{transform:scale(1.08)}
.featured-product-info{padding:1.2rem;text-align:center}
.featured-product-name{font-family:var(--font-display);font-size:1.15rem;font-weight:600;color:var(--color-primary);margin-bottom:.4rem}
.featured-product-price{font-family:var(--font-display);font-size:1.3rem;font-weight:700;color:var(--color-accent)}
.featured-product-slider-btn{position:absolute;z-index:10;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;border:none;background:var(--color-white);color:var(--color-primary);font-size:1.5rem;cursor:pointer;box-shadow:0 2px 12px rgba(0,0,0,.15);transition:var(--transition);display:flex;align-items:center;justify-content:center}
.featured-product-slider-btn:hover{background:var(--color-accent);color:var(--color-white)}
.featured-product-slider-btn-prev{left:-12px}
.featured-product-slider-btn-next{right:-12px}

/* ===== TESTIMONIALS ===== */
.testimonials-section{padding:5rem 2rem;background:var(--color-white)}
.testimonials-container{max-width:1100px;margin:0 auto}
.testimonials-section-title{font-family:var(--font-display);font-size:3rem;font-weight:600;color:var(--color-primary);text-align:center;margin-bottom:3rem}
.testimonials-section-title::after{content:'';display:block;width:80px;height:3px;background:var(--color-accent);margin:12px auto 0;border-radius:2px}
.testimonials-slider{position:relative;display:flex;align-items:center;gap:1rem}
.testimonials-slides-wrapper{overflow:hidden;width:100%;padding:1rem 0}
.testimonials-track{display:flex;transition:transform .5s cubic-bezier(.4,0,.2,1)}
.testimonials-card{background:var(--color-secondary);border-radius:16px;padding:2rem 1.8rem;text-align:center;flex-shrink:0;border:1px solid var(--color-border);transition:var(--transition)}
.testimonials-card:hover{transform:translateY(-4px);box-shadow:0 8px 30px rgba(0,0,0,.08)}
.testimonials-img-wrap{width:80px;height:80px;border-radius:50%;overflow:hidden;margin:0 auto 1rem;border:3px solid var(--color-accent)}
.testimonials-customer-img{width:100%;height:100%;object-fit:cover;display:block}
.testimonials-avatar-fallback{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#d4a574,#b8895a);color:#fff;font-family:var(--font-display);font-size:1.9rem;font-weight:600;letter-spacing:1px}
.testimonials-stars{color:#f5a623;font-size:1.4rem;margin-bottom:.6rem}
.testimonials-customer-name{font-family:var(--font-display);font-size:1.2rem;font-weight:600;color:var(--color-primary);margin-bottom:.3rem}
.testimonials-name-divider{width:40px;height:2px;background:var(--color-accent);margin:0 auto .8rem;border-radius:2px}
.testimonials-review{font-style:italic;color:var(--color-text-light);line-height:1.7;font-size:.95rem}
.testimonials-slider-btn{position:absolute;z-index:10;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;border:none;background:var(--color-white);color:var(--color-primary);font-size:1.5rem;cursor:pointer;box-shadow:0 2px 12px rgba(0,0,0,.15);transition:var(--transition);display:flex;align-items:center;justify-content:center}
.testimonials-slider-btn:hover{background:var(--color-accent);color:var(--color-white)}
.testimonials-slider-btn-prev{left:-12px}
.testimonials-slider-btn-next{right:-12px}

/* ===== ADD TESTIMONIAL FORM ===== */
.add-testimonial-section{padding:5rem 2rem;background:linear-gradient(135deg,#f5f0eb,#fafafa)}
.add-testimonial-inner{max-width:720px;margin:0 auto;background:var(--color-white);padding:3rem 3.5rem;border-radius:20px;box-shadow:0 4px 30px rgba(0,0,0,.06)}
.add-testimonial-title{font-family:var(--font-display);font-size:2.5rem;font-weight:600;color:var(--color-primary);text-align:center;margin-bottom:.5rem}
.add-testimonial-subtitle{text-align:center;color:var(--color-text-light);margin-bottom:2.5rem;font-size:1.05rem}
.add-testimonial-form{display:flex;flex-direction:column;gap:1.5rem}
.add-testimonial-row{display:grid;grid-template-columns:1fr 1fr;gap:1.5rem}
.add-testimonial-field{display:flex;flex-direction:column;gap:.4rem}
.add-testimonial-field label{font-weight:600;font-size:.9rem;color:var(--color-primary);text-transform:uppercase;letter-spacing:.5px}
.add-testimonial-field input,.add-testimonial-field textarea{padding:.75rem 1rem;border:1.5px solid var(--color-border);border-radius:8px;font-family:var(--font-body);font-size:.95rem;transition:var(--transition);background:var(--color-secondary)}
.add-testimonial-field input:focus,.add-testimonial-field textarea:focus{outline:none;border-color:var(--color-accent);box-shadow:0 0 0 3px rgba(212,165,116,.15)}
.add-testimonial-field textarea{min-height:120px;resize:vertical}
.add-testimonial-stars-wrap{display:flex;flex-direction:column;gap:.4rem}
.add-testimonial-stars-wrap label{font-weight:600;font-size:.9rem;color:var(--color-primary);text-transform:uppercase;letter-spacing:.5px}
.at-stars{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:.15rem}
.at-stars input{display:none}
.at-stars label{cursor:pointer;font-size:2rem;color:#ddd;transition:var(--transition)}
.at-stars label:hover,.at-stars label:hover~label,.at-stars input:checked~label{color:#f5a623}
.add-testimonial-submit{padding:1rem 2rem;background:var(--color-primary);color:var(--color-white);border:none;border-radius:8px;font-size:1rem;font-weight:600;text-transform:uppercase;cursor:pointer;transition:var(--transition);font-family:var(--font-body);letter-spacing:1px}
.add-testimonial-submit:hover{background:var(--color-accent);transform:translateY(-2px)}

@media(max-width:992px){.featured-product-section-title,.testimonials-section-title,.add-testimonial-title{font-size:2.2rem}.add-testimonial-inner{padding:2.5rem 2rem}}
@media(max-width:768px){.featured-product-section,.testimonials-section,.add-testimonial-section{padding:3rem 1.5rem}.add-testimonial-inner{padding:2rem 1.5rem}.featured-product-section-title,.testimonials-section-title,.add-testimonial-title{font-size:1.8rem}.add-testimonial-row{grid-template-columns:1fr}}
@media(max-width:576px){.featured-product-section-title,.testimonials-section-title,.add-testimonial-title{font-size:1.5rem}}
</style>

<?php if (isset($_GET['success'])) { ?>
        <div class="success-message">
            Thank you! Your review has been submitted successfully.
        </div>
    <?php } ?>

    <!-- ===================== -->
    <!-- FEATURED PRODUCTS     -->
    <!-- ===================== -->
    <section class="featured-product-section" data-aos="fade-up" data-aos-duration="700">
        <div class="featured-product-container">
            <h2 class="featured-product-section-title" data-aos="fade-up" data-aos-duration="800">Featured Products</h2>
            <div class="featured-product-slider">
                <button class="featured-product-slider-btn featured-product-slider-btn-prev" onclick="moveFeaturedProducts(-1)">‹</button>
                <div class="featured-product-track" id="featuredProductTrack">

                    <?php foreach ($featured_products as $row) {

                        $id = $row['product_id'];
                        $name = $row['product_name'];

                    ?>

                        <a href="shop/product-detail.php?id=<?php echo (int)$id; ?>" style="text-decoration:none;color:inherit;">

                            <div class="featured-product-item">

                                <div class="featured-product-img-wrap">

                                    <?php echo product_sale_badge($row); ?>

                                    <img src="<?php echo product_image_url($row['product_image'], $row['product_name'], $row['product_cat']); ?>" class="featured-product-img" alt="<?php echo h($row['product_name']); ?>">

                                </div>

                                <div class="featured-product-info">

                                    <div class="featured-product-name"><?php echo h($name); ?></div>

                                    <div class="featured-product-price"><?php echo product_price_html($row); ?></div>

                                    <?php echo product_stock_badge($row['stock_quantity'] ?? null); ?>

                                </div>

                            </div>

                        </a>

                    <?php } ?>

                </div>
                <button class="featured-product-slider-btn featured-product-slider-btn-next" onclick="moveFeaturedProducts(1)">›</button>
            </div>
        </div>
    </section>

    <!-- ===================== -->
    <!-- TESTIMONIALS          -->
    <!-- ===================== -->
    <section class="testimonials-section" data-aos="fade-up" data-aos-duration="700">
        <div class="testimonials-container">
            <h2 class="testimonials-section-title" data-aos="fade-up" data-aos-duration="800">What Our Customers Say</h2>
            <div class="testimonials-slider">
                <button class="testimonials-slider-btn testimonials-slider-btn-prev" onclick="moveTestimonials(-1)">‹</button>
                <div class="testimonials-slides-wrapper">
                    <div class="testimonials-track" id="testimonialsTrack">

                        <?php while ($row = mysqli_fetch_assoc($testimonial_query)) {
                            $image  = $row['image'];
                            $name   = $row['name'];
                            $review = $row['review_text'];
                            $rating = $row['rating'];
                            $stars  = str_repeat("★", $rating);
                            $avatar = testimonial_avatar_url($image);
                        ?>

                            <div class="testimonials-card">

                                <div class="testimonials-img-wrap">
                                    <?php if ($avatar): ?>
                                        <img src="<?php echo h($avatar); ?>"
                                            alt="<?php echo h($name); ?>"
                                            class="testimonials-customer-img" loading="lazy">
                                    <?php else: ?>
                                        <div class="testimonials-avatar-fallback" aria-hidden="true"><?php echo h(avatar_initials($name)); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="testimonials-stars"><?php echo h($stars); ?></div>

                                <div class="testimonials-customer-name"><?php echo h($name); ?></div>

                                <div class="testimonials-name-divider"></div>

                                <p class="testimonials-review">"<?php echo h($review); ?>"</p>

                            </div>

                        <?php } ?>

                    </div>
                </div>
                <button class="testimonials-slider-btn testimonials-slider-btn-next" onclick="moveTestimonials(1)">›</button>
            </div>
        </div>
    </section>

    <!-- ========================= -->
    <!-- ADD YOUR TESTIMONIAL      -->
    <!-- ========================= -->
    <section class="add-testimonial-section" data-aos="fade-up" data-aos-duration="700">
        <div class="add-testimonial-inner">

            <h2 class="add-testimonial-title" data-aos="fade-up" data-aos-duration="800">Share Your Experience</h2>
            <p class="add-testimonial-subtitle" data-aos="fade-up" data-aos-duration="800" data-aos-delay="100">We'd love to hear what you think about Javeria Store</p>

            <form class="add-testimonial-form" method="POST" enctype="multipart/form-data">
                <?= csrf_field(); ?>

                <div class="add-testimonial-row">
                    <div class="add-testimonial-field">
                        <label>Your Name</label>
                        <input type="text" name="name" placeholder="e.g. Ayesha Khan">
                    </div>
                    <div class="add-testimonial-field">
                        <label>Profile Photo</label>
                        <input type="file" name="image">
                    </div>
                </div>

                <div class="add-testimonial-stars-wrap">
                    <label>Your Rating</label>
                    <div class="at-stars">
                        <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                        <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                        <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                        <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                        <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                    </div>
                </div>

                <div class="add-testimonial-field">
                    <label>Your Review</label>
                    <textarea name="review_text" placeholder="Tell us about your shopping experience at Javeria Store..."></textarea>
                </div>

                <button class="add-testimonial-submit" type="submit" name="submit_review">Submit Review</button>

            </form>
        </div>
    </section>

    <script>
        /* ======================== */
        /* FEATURED PRODUCTS SLIDER */
        /* ======================== */
        let featuredProductIndex = 0;
        const featuredProductTrack = document.getElementById('featuredProductTrack');
        const featuredProductItems = document.querySelectorAll('.featured-product-item');
        const featuredProductTotal = featuredProductItems.length;

        function getVisibleFeaturedProducts() {
            const w = window.innerWidth;
            if (w <= 480) return 2;
            if (w <= 768) return 2;
            if (w <= 992) return 3;
            if (w <= 1200) return 4;
            return 5;
        }

        function getFeaturedProductGap() {
            const w = window.innerWidth;
            if (w <= 480) return 8;
            if (w <= 640) return 10;
            if (w <= 768) return 12;
            return 16;
        }

        function moveFeaturedProducts(dir) {
            const visible = getVisibleFeaturedProducts();
            const maxIndex = featuredProductTotal - visible;
            featuredProductIndex += dir;
            if (featuredProductIndex < 0) featuredProductIndex = 0;
            if (featuredProductIndex > maxIndex) featuredProductIndex = maxIndex;
            const itemWidth = featuredProductItems[0].offsetWidth;
            const gap = getFeaturedProductGap();
            featuredProductTrack.style.transform = `translateX(-${featuredProductIndex * (itemWidth + gap)}px)`;
        }

        /* ======================== */
        /* TESTIMONIALS SLIDER      */
        /* ======================== */
        let testimonialsIndex = 0;
        const testimonialsTrack = document.getElementById('testimonialsTrack');
        const testimonialsCards = document.querySelectorAll('.testimonials-card');
        const testimonialsTotal = testimonialsCards.length;

        function getVisibleTestimonials() {
            const w = window.innerWidth;
            if (w <= 768) return 1;
            if (w <= 1200) return 2;
            return 3;
        }

        function setTestimonialsWidth() {
            const visible = getVisibleTestimonials();
            const gap = 24;
            const wrapper = document.querySelector('.testimonials-slides-wrapper');
            const total = wrapper.offsetWidth;
            const w = (total - gap * (visible - 1)) / visible;
            testimonialsCards.forEach(c => c.style.minWidth = w + 'px');
            testimonialsTrack.style.gap = gap + 'px';
        }

        function moveTestimonials(dir) {
            const visible = getVisibleTestimonials();
            const maxIndex = testimonialsTotal - visible;
            testimonialsIndex += dir;
            if (testimonialsIndex < 0) testimonialsIndex = 0;
            if (testimonialsIndex > maxIndex) testimonialsIndex = maxIndex;
            const cardWidth = testimonialsCards[0].offsetWidth;
            testimonialsTrack.style.transform = `translateX(-${testimonialsIndex * (cardWidth + 24)}px)`;
        }

        setTestimonialsWidth();
        window.addEventListener('resize', () => {
            setTestimonialsWidth();
            testimonialsIndex = 0;
            testimonialsTrack.style.transform = 'translateX(0)';
        });
    </script>

