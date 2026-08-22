<?php
// The footer links below are prefixed with $rp (relative path to the site
// root), normally set by nav.php from $root_path. Guard against pages that
// skip nav.php or accidentally reuse $rp for something else (e.g. as a loop
// variable, which previously turned the footer links into "Array") — fall
// back to an absolute base path that works from any page depth.
if (!isset($rp) || !is_string($rp)) {
    $rp = rtrim(site_base_path(), '/') . '/';
}
?>
<style>
/* ═══════════════════════════════════════════
   FOOTER STYLES
   ═══════════════════════════════════════════ */
footer {
    background: #1a1a1a;
    color: rgba(255, 255, 255, 0.85);
    padding: 4rem 2rem 2rem;
    margin-top: 0;
    position: relative;
    overflow: hidden;
}

footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, transparent, #d4a574, transparent);
}

.footer-container {
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
}

/* Newsletter */
.newsletter-section {
    text-align: center;
    padding: 0 0 3rem 0;
    margin-bottom: 3rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.newsletter-section h2 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 2rem;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 0.5rem;
}

.newsletter-section p {
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 1.5rem;
    font-size: 1rem;
}

.newsletter-form {
    display: flex;
    max-width: 500px;
    margin: 0 auto;
    gap: 0;
    border-radius: 50px;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.15);
    transition: all 0.3s ease;
}

.newsletter-form:focus-within {
    border-color: #d4a574;
    box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.15);
}

.newsletter-input {
    flex: 1;
    padding: 0.9rem 1.5rem;
    border: none;
    outline: none;
    font-size: 0.95rem;
    font-family: 'Lato', sans-serif;
    background: transparent;
    color: #ffffff;
}

.newsletter-input::placeholder {
    color: rgba(255, 255, 255, 0.4);
}

.newsletter-btn {
    padding: 0.9rem 2rem;
    background: #d4a574;
    color: #ffffff;
    border: none;
    cursor: pointer;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 2px;
    font-family: 'Lato', sans-serif;
    transition: all 0.3s ease;
}

.newsletter-btn:hover {
    background: #c4966a;
}

/* Footer Grid */
.footer-content {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1.3fr;
    gap: 2.5rem;
    margin-bottom: 3rem;
}

/* Text Logo Column */
.footer-text-logo {
    display: inline-flex;
    flex-direction: column;
    align-items: flex-start;
    text-decoration: none;
    cursor: pointer;
    transition: opacity 0.3s ease;
    margin-bottom: 1rem;
}

.footer-text-logo:hover {
    opacity: 0.85;
}

.footer-logo-javeria {
    font-family: 'Cormorant Garamond', serif;
    font-style: italic;
    font-size: 2.2rem;
    font-weight: 600;
    color: #d4a574;
    letter-spacing: 3px;
    line-height: 1;
}

.footer-logo-rule {
    width: 100%;
    height: 1px;
    background: linear-gradient(to right, transparent, #d4a574, transparent);
    margin: 5px 0 4px;
}

.footer-logo-sub {
    font-family: 'Lato', sans-serif;
    font-size: 0.5rem;
    font-weight: 700;
    color: rgba(255, 255, 255, 0.5);
    letter-spacing: 4px;
    text-transform: uppercase;
    line-height: 1;
    white-space: nowrap;
}

.footer-description {
    color: rgba(255, 255, 255, 0.55);
    font-size: 0.9rem;
    line-height: 1.7;
    max-width: 300px;
}

/* Footer Columns */
.footer-column h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 1.2rem;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 1.2rem;
    position: relative;
    padding-bottom: 0.6rem;
}

.footer-column h3::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 30px;
    height: 2px;
    background: #d4a574;
}

.footer-column ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-column ul li {
    margin-bottom: 0.7rem;
}

.footer-column ul li a {
    color: rgba(255, 255, 255, 0.6);
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    position: relative;
    padding-left: 0;
}

.footer-column ul li a:hover {
    color: #d4a574;
    padding-left: 5px;
}

/* Contact Items */
.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 0.7rem;
    margin-bottom: 0.9rem;
    font-size: 0.9rem;
    color: rgba(255, 255, 255, 0.6);
}

.contact-item i {
    color: #d4a574;
    font-size: 0.9rem;
    margin-top: 3px;
    width: 16px;
    text-align: center;
}

/* Social Media */
.social-media {
    display: flex;
    justify-content: center;
    gap: 1.2rem;
    margin-bottom: 2.5rem;
    padding-top: 2rem;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.social-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1.5px solid rgba(255, 255, 255, 0.2);
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    font-size: 1.1rem;
    transition: all 0.3s ease;
}

.social-icon:hover {
    background: #d4a574;
    border-color: #d4a574;
    color: #ffffff;
    transform: translateY(-3px);
}

/* Copyright */
.footer-bottom {
    text-align: center;
    padding-top: 1.5rem;
    border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.footer-bottom p {
    color: rgba(255, 255, 255, 0.35);
    font-size: 0.82rem;
    letter-spacing: 0.5px;
}

/* Responsive */
@media (max-width: 992px) {
    .footer-content {
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }

    footer {
        padding: 3.5rem 1.5rem 2rem;
    }
}

@media (max-width: 576px) {
    .footer-content {
        grid-template-columns: 1fr;
        text-align: center;
    }

    .footer-column h3::after {
        left: 50%;
        transform: translateX(-50%);
    }

    .footer-text-logo {
        align-items: center;
    }

    .footer-description {
        max-width: none;
    }

    .contact-item {
        justify-content: center;
    }

    .newsletter-form {
        flex-direction: column;
        border-radius: 12px;
    }

    .newsletter-input,
    .newsletter-btn {
        width: 100%;
        text-align: center;
    }

    footer {
        padding: 3rem 1rem 1.5rem;
    }
}
</style>

<footer>
        <div class="footer-container">

            <!-- Newsletter -->
            <div class="newsletter-section">
                <h2>Get Latest Updates</h2>
                <p>Subscribe to our newsletter for exclusive offers</p>
                <form class="newsletter-form" method="POST" action="<?= $rp ?>actions/newsletter.php" onsubmit="handleNewsletter(event)">
                    <?= csrf_field() ?>
                    <label for="footerNewsletterEmail" class="sr-only" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Email address for newsletter</label>
                    <input type="email" class="newsletter-input" id="footerNewsletterEmail" name="email" placeholder="Enter your email" autocomplete="email" required>
                    <button type="submit" class="newsletter-btn">SUBSCRIBE</button>
                </form>
            </div>

            <!-- Footer Grid -->
            <div class="footer-content">

                <!-- Text Logo Column -->
                <div class="footer-logo-section">
                    <a href="<?= $rp ?>index.php" class="footer-text-logo">
                        <span class="footer-logo-javeria">Javeria</span>
                        <div class="footer-logo-rule"></div>
                        <span class="footer-logo-sub">Cosmetics &amp; Jewellery</span>
                    </a>
                    <p class="footer-description">Your trusted destination for exquisite jewelry and premium cosmetics.</p>
                </div>

                <!-- Quick Links -->
                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul>
                        <li><a href="<?= $rp ?>index.php">Home</a></li>
                        <li><a href="<?= $rp ?>shop/all.php">Shop All</a></li>
                        <li><a href="<?= $rp ?>shop/jewellery.php">Jewellery</a></li>
                        <li><a href="<?= $rp ?>pages/about.php">About Us</a></li>
                        <li><a href="<?= $rp ?>pages/contact.php">Contact</a></li>
                    </ul>
                </div>

                <!-- Customer Care -->
                <div class="footer-column">
                    <h3>Customer Care</h3>
                    <ul>
                        <li><a href="<?= $rp ?>pages/privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="<?= $rp ?>pages/terms.php">Terms Of Service</a></li>
                        <li><a href="<?= $rp ?>pages/refund.php">Refund Policy</a></li>
                        <li><a href="<?= $rp ?>pages/shipping.php">Shipping</a></li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="footer-column">
                    <h3>Contact Info</h3>
                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Clifton, Karachi</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <span>+92-333-1371483</span>
                    </div>
                    <div class="contact-item">
                        <i class="fas fa-envelope"></i>
                        <span>info@javeria.com</span>
                    </div>
                </div>

            </div>

            <!-- Social Media -->
            <div class="social-media">
                <a href="https://wa.me/923418042575" target="_blank" rel="noopener" class="social-icon" aria-label="Chat with us on WhatsApp">
                    <i class="fab fa-whatsapp" aria-hidden="true"></i>
                </a>
                <a href="https://instagram.com" target="_blank" rel="noopener" class="social-icon" aria-label="Follow us on Instagram">
                    <i class="fab fa-instagram" aria-hidden="true"></i>
                </a>
            </div>

            <!-- Copyright -->
            <div class="footer-bottom">
                <p>&copy; <?= date('Y'); ?> Javeria Store. All Rights Reserved.</p>
            </div>

        </div>
    </footer>

    <script>
        function handleNewsletter(event) {
            event.preventDefault();
            const form = event.target;
            const email = form.querySelector('input[type="email"]').value;
            let msg = form.querySelector('.newsletter-msg');
            if (!msg) {
                msg = document.createElement('p');
                msg.className = 'newsletter-msg';
                msg.setAttribute('role', 'status');
                form.appendChild(msg);
            }
            // Adapt message color to the section background (footer vs gold contact section)
            const onGold = form.classList.contains('contact-newsletter-form');
            msg.style.cssText = 'margin-top:0.9rem;color:' + (onGold ? '#ffffff' : '#d4a574') + ';font-size:0.9rem;font-weight:600;';
            msg.textContent = 'Subscribing...';

            const formData = new FormData(form);
            fetch(form.action, { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data && data.success) {
                        msg.textContent = data.message || 'Subscribed!';
                        form.reset();
                    } else {
                        msg.textContent = (data && data.message) ? data.message : 'Subscription failed. Please try again.';
                    }
                })
                .catch(() => {
                    msg.textContent = 'Subscription failed. Please try again.';
                });
        }
    </script>

</body>

</html>