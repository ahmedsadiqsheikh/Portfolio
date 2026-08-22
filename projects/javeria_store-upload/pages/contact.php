<?php
$root_path = "../";
$seo_title  = 'Contact Us - Javeria Store | Get in Touch';
$seo_desc   = 'Contact Javeria Store for inquiries about our premium cosmetics and jewellery. We are here to help you.';
$seo_type   = 'website';
$seo_schema = 'webpage';
include "../includes/nav.php";
?><?php
include_once __DIR__ . "/../includes/helpers.php";
include "../config/connect.php";
verify_csrf();

// Fetch contact info from DB
$ciRes = prepared_query("SELECT field_key, field_value FROM contact_info");
$ci = [];
while ($row = mysqli_fetch_assoc($ciRes)) {
    $ci[$row['field_key']] = $row['field_value'];
}
function getCI($ci, $key, $default='') {
    return htmlspecialchars($ci[$key] ?? $default);
}

$contact_errors = [];
$old_contact = array_combine(['name','email','phone','subject','message'], array_map(function ($f) { return isset($_POST[$f]) ? htmlspecialchars((string)$_POST[$f], ENT_QUOTES) : ''; }, ['name','email','phone','subject','message']));

if (isset($_POST['submit'])) {

    $name    = trim((string)($_POST['name'] ?? ''));
    $email   = trim((string)($_POST['email'] ?? ''));
    $phone   = trim((string)($_POST['phone'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    // ── Server-side validation ──
    if (!valid_name($name, 2, 80))                      $contact_errors['name'] = 'Please enter a valid name.';
    if (!valid_email($email))                           $contact_errors['email'] = 'Please enter a valid email address.';
    if ($phone !== '' && !valid_phone($phone))          $contact_errors['phone'] = 'Please enter a valid phone number.';
    if (!valid_enum($subject, ['general','product','order','complaint','feedback']))
                                                        $contact_errors['subject'] = 'Please choose a subject.';
    if (!valid_length($message, 10, 2000))              $contact_errors['message'] = 'Message must be between 10 and 2000 characters.';

    if (empty($contact_errors)) {
        $query = "INSERT INTO contact_messages(name,email,phone,subject,message)
    VALUES(?,?,?,?,?)";

        $result = prepared_query($query, [$name, $email, $phone, $subject, $message]);

        if ($result) {
            $contact_errors['_success'] = 'Message sent successfully';

            // ── Email notification: new contact message → admin ──
            // Use raw validated values ($name/$email/$subject/$message are SQL-escaped for the DB)
            include_once __DIR__ . "/../includes/mailer.php";
            include_once __DIR__ . "/../includes/mail-templates.php";
            send_email_to_admin(mail_subject_contact_admin(),
                mail_template_contact_admin(
                    trim((string)($_POST['name'] ?? '')),
                    trim((string)($_POST['email'] ?? '')),
                    trim((string)($_POST['subject'] ?? '')),
                    trim((string)($_POST['message'] ?? ''))
                ));
        } else {
            $contact_errors['_error'] = 'Message not sent. Please try again.';
        }
    }
}

?>
    <style>
        /* main complasory style */
        :root {
            --color-primary: #1a1a1a;
            --color-secondary: #f8f8f8;
            --color-accent: #d4a574;
            --color-white: #ffffff;
            --color-text: #2c2c2c;
            --color-text-light: #666666;
            --color-border: #e8e8e8;
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Lato', sans-serif;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-soft: 0 2px 20px rgba(0, 0, 0, 0.06);
            --shadow-hover: 0 8px 40px rgba(0, 0, 0, 0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            line-height: 1.6;
            color: var(--color-text);
        }

        .contact-container {
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* top banner image hai*/
        .contact-banner {
            position: relative;
            height: 500px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .contact-banner-image-wrapper {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .contact-banner-image {
            width: 100%;
            height: 100%;
            background-image: url('<?php echo site_base_path(); ?>/assets/contactbanner.jpeg');
            background-size: cover;
            background-position: center;
            transition: transform 0.6s ease;
        }

        .contact-banner:hover .contact-banner-image {
            transform: scale(1.1);
        }

        .contact-banner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1;
        }

        /* contact ka  banner content  */
        .contact-banner-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: var(--color-white);
        }

        .contact-banner h1 {
            font-family: var(--font-display);
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease-out;
            text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.5);
        }

        .contact-banner p {
            font-size: 1.3rem;
            opacity: 0.95;
            animation: fadeInUp 0.8s ease-out 0.2s both;
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 0.5);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* contact info cards */
        .contact-info-section {
            padding: 4rem 0;
            background: var(--color-secondary);
            margin-top: -3rem;
            position: relative;
            z-index: 10;
        }

        .contact-info-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }

        .contact-info-card {
            background: var(--color-white);
            padding: 2.5rem 2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            animation: slideUp 0.6s ease-out both;
        }

        .contact-info-card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .contact-info-card:nth-child(2) {
            animation-delay: 0.2s;
        }

        .contact-info-card:nth-child(3) {
            animation-delay: 0.3s;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .contact-info-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .contact-info-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--color-accent) 0%, #c9996b 100%);
            color: var(--color-white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1.5rem;
            transition: var(--transition);
        }

        .contact-info-card:hover .contact-info-icon {
            transform: scale(1.1) rotate(10deg);
        }

        .contact-info-card h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 0.8rem;
        }

        .contact-info-card p {
            color: var(--color-text-light);
            font-size: 1rem;
            line-height: 1.8;
        }

        .contact-info-card a {
            color: var(--color-accent);
            text-decoration: none;
            font-weight: 600;
        }

        .contact-info-card a:hover {
            text-decoration: underline;
        }

        /* main contact section */
        .contact-main-section {
            padding: 5rem 0;
            background: var(--color-white);
        }

        .contact-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
        }

        /* contact form */
        .contact-form-wrapper h2 {
            font-family: var(--font-display);
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 1rem;
        }

        .contact-form-wrapper p {
            color: var(--color-text-light);
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .contact-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .contact-form-group {
            display: flex;
            flex-direction: column;
        }

        .contact-form-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--color-text);
        }

        .contact-form-group input,
        .contact-form-group textarea,
        .contact-form-group select {
            padding: 1rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            font-size: 1rem;
            font-family: var(--font-body);
            transition: var(--transition);
        }

        .contact-form-group input:focus,
        .contact-form-group textarea:focus,
        .contact-form-group select:focus {
            outline: none;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
        }

        .contact-form-group textarea {
            min-height: 150px;
            resize: vertical;
        }

        .contact-submit-btn {
            padding: 1rem 3rem;
            background: var(--color-primary);
            color: var(--color-white);
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .contact-submit-btn:hover {
            background: var(--color-accent);
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .contact-input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
        .contact-field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.35rem; font-weight: 600; }
        .contact-alert { padding: 0.9rem 1.1rem; border-radius: 8px; font-size: 0.88rem; font-weight: 600; margin-bottom: 1.2rem; }
        .contact-alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .contact-alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

        /* map section */
        .contact-map-container {
            width: 100%;
            height: 450px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
        }


        .google-map {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* newsletter section */
        .contact-newsletter-section {
            background: linear-gradient(135deg, var(--color-accent) 0%, #c9996b 100%);
            padding: 5rem 0;
            color: var(--color-white);
            text-align: center;
        }

        .contact-newsletter-content h2 {
            font-family: var(--font-display);
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .contact-newsletter-content p {
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            opacity: 0.95;
        }

        .contact-newsletter-form {
            display: flex;
            gap: 1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .contact-newsletter-input {
            flex: 1;
            padding: 1.2rem 1.5rem;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-family: var(--font-body);
        }

        .contact-newsletter-input:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.3);
        }

        .contact-newsletter-btn {
            padding: 1.2rem 3rem;
            background: var(--color-primary);
            color: var(--color-white);
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .contact-newsletter-btn:hover {
            background: var(--color-white);
            color: var(--color-primary);
            transform: scale(1.05);
        }

        /* contact ki  responsive */
        @media (max-width: 992px) {
            .contact-info-cards {
                grid-template-columns: 1fr;
            }

            .contact-layout {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
        }

        @media (max-width: 768px) {
            .contact-banner {
                height: 400px;
            }

            .contact-banner h1 {
                font-size: 2.5rem;
            }

            .contact-banner p {
                font-size: 1.1rem;
            }

            .contact-newsletter-form {
                flex-direction: column;
            }
        }

        @media (max-width: 576px) {
            .contact-container {
                padding: 0 1rem;
            }

            .contact-banner {
                height: 350px;
            }

            .contact-banner h1 {
                font-size: 2rem;
            }
        }
    </style>
    <!-- top banner image section -->
    <section class="contact-banner">
        <div class="contact-banner-image-wrapper">
            <div class="contact-banner-image"></div>
        </div>

        <!-- background image kay liyay dark overlay -->
        <div class="contact-banner-overlay"></div>
        <div class="contact-container">
            <div class="contact-banner-content">
                <h1><?php echo getCI($ci, 'banner_title', 'Get In Touch'); ?></h1>
                <p><?php echo getCI($ci, 'banner_subtitle', "We'd love to hear from you! Reach out with any questions or concerns."); ?></p>
            </div>
        </div>
    </section>

    <!-- Contact Info Cards -->
    <section class="contact-info-section">
        <div class="contact-container">
            <div class="contact-info-cards">
                <div class="contact-info-card">
                    <div class="contact-info-icon">📞</div>
                    <h3>Call Us</h3>
                    <p>
                        <?php echo getCI($ci, 'phone1'); ?><br>
                        <?php echo getCI($ci, 'phone2'); ?>
                    </p>
                    <p style="margin-top: 0.5rem;"><?php echo getCI($ci, 'phone_hours'); ?></p>
                </div>

                <div class="contact-info-card">
                    <div class="contact-info-icon">📧</div>
                    <h3>Email Us</h3>
                    <p>
                        <a href="mailto:<?php echo getCI($ci, 'email1'); ?>"><?php echo getCI($ci, 'email1'); ?></a><br>
                        <a href="mailto:<?php echo getCI($ci, 'email2'); ?>"><?php echo getCI($ci, 'email2'); ?></a>
                    </p>
                    <p style="margin-top: 0.5rem;"><?php echo getCI($ci, 'email_note'); ?></p>
                </div>

                <div class="contact-info-card">
                    <div class="contact-info-icon">📍</div>
                    <h3>Visit Us</h3>
                    <p>
                        <?php echo getCI($ci, 'address_line1'); ?><br>
                        <?php echo getCI($ci, 'address_line2'); ?><br>
                        <?php echo getCI($ci, 'address_line3'); ?>
                    </p>
                    <p style="margin-top: 0.5rem;"><?php echo getCI($ci, 'address_note'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Contact Section -->
    <section class="contact-main-section">
        <div class="contact-container">
            <div class="contact-layout">
                <!-- Contact Form -->
                <div class="contact-form-wrapper">
                    <h2>Send Us a Message</h2>
                    <p>Fill out the form below and we'll get back to you as soon as possible.</p>

                    <form class="contact-form" method="POST" novalidate>
                        <?= csrf_field() ?>

                        <?php if (!empty($contact_errors['_success'])): ?>
                            <div class="contact-alert contact-alert-success">✅ <?= h($contact_errors['_success']) ?></div>
                        <?php elseif (!empty($contact_errors['_error'])): ?>
                            <div class="contact-alert contact-alert-error">⚠️ <?= h($contact_errors['_error']) ?></div>
                        <?php elseif (!empty($contact_errors)): ?>
                            <div class="contact-alert contact-alert-error">Please fix the highlighted fields below.</div>
                        <?php endif; ?>

                        <div class="contact-form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" value="<?= $old_contact['name'] ?>" class="<?= isset($contact_errors['name']) ? 'contact-input-error' : '' ?>" placeholder="Enter your name" required>
                            <?php if (isset($contact_errors['name'])): ?><span class="contact-field-error"><?= h($contact_errors['name']) ?></span><?php endif; ?>
                        </div>

                        <div class="contact-form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" id="email" name="email" value="<?= $old_contact['email'] ?>" class="<?= isset($contact_errors['email']) ? 'contact-input-error' : '' ?>" placeholder="your@email.com" required>
                            <?php if (isset($contact_errors['email'])): ?><span class="contact-field-error"><?= h($contact_errors['email']) ?></span><?php endif; ?>
                        </div>

                        <div class="contact-form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?= $old_contact['phone'] ?>" class="<?= isset($contact_errors['phone']) ? 'contact-input-error' : '' ?>" placeholder="+92-300-1234567">
                            <?php if (isset($contact_errors['phone'])): ?><span class="contact-field-error"><?= h($contact_errors['phone']) ?></span><?php endif; ?>
                        </div>

                        <div class="contact-form-group">
                            <label for="subject">Subject *</label>
                            <select id="subject" name="subject" required>
                                <option value="" <?= $old_contact['subject'] === '' ? 'selected' : '' ?>>Select a subject</option>
                                <option value="general" <?= $old_contact['subject'] === 'general' ? 'selected' : '' ?>>General Inquiry</option>
                                <option value="product" <?= $old_contact['subject'] === 'product' ? 'selected' : '' ?>>Product Question</option>
                                <option value="order" <?= $old_contact['subject'] === 'order' ? 'selected' : '' ?>>Order Status</option>
                                <option value="complaint" <?= $old_contact['subject'] === 'complaint' ? 'selected' : '' ?>>Complaint</option>
                                <option value="feedback" <?= $old_contact['subject'] === 'feedback' ? 'selected' : '' ?>>Feedback</option>
                            </select>
                            <?php if (isset($contact_errors['subject'])): ?><span class="contact-field-error"><?= h($contact_errors['subject']) ?></span><?php endif; ?>
                        </div>

                        <div class="contact-form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" class="<?= isset($contact_errors['message']) ? 'contact-input-error' : '' ?>" placeholder="Write your message here..." required><?= $old_contact['message'] ?></textarea>
                            <?php if (isset($contact_errors['message'])): ?><span class="contact-field-error"><?= h($contact_errors['message']) ?></span><?php endif; ?>
                        </div>

                        <button type="submit" name="submit" class="contact-submit-btn">Send Message</button>
                    </form>
                </div>

                <!-- map section-->
                <!-- <div class="contact-map-wrapper">
                    <h2>Find Us Here</h2>
                    <p>Visit our showroom in Clifton, Karachi to explore our complete collection.</p>

                    <div class="contact-map-container">
                        <div class="contact-map-placeholder">
                            <span class="contact-icon">🗺️</span>
                            <p>Map Location: Block 7, Clifton, Karachi</p>
                            <p style="font-size: 0.9rem;">(Embed Google Maps iframe here)</p>
                        </div>
                    </div>
                </div> -->

                <div class="contact-map-container">
                    <iframe
                        src="https://www.google.com/maps?q=Block+7+Clifton+Karachi&output=embed"
                        loading="lazy"
                        allowfullscreen
                        title="Map showing Javeria Store location in Block 7, Clifton, Karachi"
                        class="google-map">
                    </iframe>
                </div>
            </div>
        </div>
    </section>

    <!-- newsletter section -->
    <section class="contact-newsletter-section">
        <div class="contact-container">
            <div class="contact-newsletter-content">
                <h2><?php echo getCI($ci, 'newsletter_title', 'Subscribe to Our Newsletter'); ?></h2>
                <p><?php echo getCI($ci, 'newsletter_subtitle', 'Get the latest updates on new products, exclusive offers, and beauty tips!'); ?></p>

                <form class="contact-newsletter-form" method="POST" action="../actions/newsletter.php" onsubmit="handleNewsletter(event)">
                    <?= csrf_field() ?>
                    <label for="contactNewsletterEmail" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Email address for newsletter</label>
                    <input type="email" class="contact-newsletter-input" id="contactNewsletterEmail" name="email" placeholder="Enter your email address" autocomplete="email" required>
                    <button type="submit" class="contact-newsletter-btn">Subscribe</button>
                </form>
            </div>
        </div>
    </section>


    <?php
    include "../includes/footer.php";
    ?>

</body>

</html>