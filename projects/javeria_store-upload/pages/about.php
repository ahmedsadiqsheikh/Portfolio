<?php
include "../config/connect.php";

// Fetch all about content from DB
function getSection($connect, $section) {
    $res = prepared_query("SELECT field_key, field_value FROM about_content WHERE section=? ORDER BY sort_order", [$section]);
    $data = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $data[$row['field_key']] = $row['field_value'];
    }
    return $data;
}

$ab_hero    = getSection($connect, 'hero');
$ab_story   = getSection($connect, 'story');
$ab_mission = getSection($connect, 'mission');
$ab_vision  = getSection($connect, 'vision');
$ab_values  = getSection($connect, 'values');
$ab_stats   = getSection($connect, 'stats');

// FAQs
$faqRes = prepared_query("SELECT field_key, field_value FROM about_content WHERE section=? ORDER BY sort_order", ['faq']);
$faqRaw = [];
while ($row = mysqli_fetch_assoc($faqRes)) {
    $faqRaw[$row['field_key']] = $row['field_value'];
}
$ab_faqs = [];
foreach ($faqRaw as $k => $v) {
    if (str_ends_with($k, '_q')) {
        $num = str_replace(['faq','_q'], '', $k);
        $ab_faqs[] = ['q' => $v, 'a' => $faqRaw["faq{$num}_a"] ?? ''];
    }
}

function abOut($data, $key, $default='') {
    return htmlspecialchars($data[$key] ?? $default);
}
?>
    <?php $root_path = "../";
$seo_title  = 'About Us - Javeria Store | Premium Cosmetics & Jewellery';
$seo_desc   = 'Learn about Javeria Store. We offer premium cosmetics and handcrafted jewellery. Discover our story and commitment to quality.';
$seo_type   = 'website';
$seo_schema = 'webpage';
include "../includes/nav.php"; ?>
    <style>
        /* compalsory styling start */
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

        /* compalsory styling end */

        .about-container {
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* ======= HERO SECTION - CROSSFADE BACKGROUND ======= */
        .about-hero {
            position: relative;
            height: 500px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* har ek background image alag div hai */
        .about-hero-bg {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }

        .about-hero-bg.about-hero-bg-active {
            opacity: 1;
        }

        /* dark overlay */
        .about-hero-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, 0.2);
            z-index: 1;
        }

        /* center content */
        .about-hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: var(--color-white);
            padding: 0 2rem;
        }

        .about-hero h1 {
            font-family: var(--font-display);
            font-size: 4rem;
            font-weight: 700;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease-out;
            text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.5);
        }

        .about-hero p {
            font-size: 1.3rem;
            opacity: 0.95;
            max-width: 700px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease-out 0.2s both;
            text-shadow: 1px 1px 5px rgba(0, 0, 0, 0.5);
        }

        /* about animation */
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

        /* about heading */
        .about-section-title {
            font-family: var(--font-display);
            text-align: center;
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 4rem;
            position: relative;
            animation: fadeInUp 0.8s ease-out;
        }

        .about-section-title::after {
            content: '';
            display: block;
            width: 100px;
            height: 4px;
            background: var(--color-accent);
            margin: 1rem auto 0;
        }

        /* about story section */
        .about-our-story {
            padding: 6rem 0;
            background: var(--color-white);
        }

        .about-story-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-story-text {
            animation: slideUp 0.6s ease-out 0.2s both;
        }

        .about-story-text h2 {
            font-family: var(--font-display);
            font-size: 3rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 2rem;
            position: relative;
        }

        .about-story-text h2::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: var(--color-accent);
            margin-top: 1rem;
        }

        .about-story-text p {
            font-size: 1.1rem;
            line-height: 1.8;
            color: var(--color-text-light);
            margin-bottom: 1.5rem;
        }

        .about-story-image {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-hover);
            animation: slideUp 0.6s ease-out 0.4s both;
        }

        .about-story-image img {
            width: 100%;
            height: 500px;
            object-fit: cover;
        }

        /* about mission and vision section */
        .about-mission-vision {
            padding: 6rem 0;
            background: var(--color-secondary);
        }

        .about-mission-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
        }

        .about-mission-card {
            background: var(--color-white);
            padding: 3rem;
            border-radius: 12px;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            animation: slideUp 0.6s ease-out both;
        }

        .about-mission-card:nth-child(1) {
            animation-delay: 0.2s;
        }

        .about-mission-card:nth-child(2) {
            animation-delay: 0.4s;
        }

        .about-mission-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .about-mission-card h3 {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 1rem;
        }

        .about-mission-card p {
            font-size: 1.1rem;
            line-height: 1.8;
            color: var(--color-text-light);
        }

        /* about ka values section */
        .about-values-section {
            padding: 6rem 0;
            background: var(--color-white);
        }

        .about-values-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2.5rem;
        }

        .about-value-card {
            text-align: center;
            padding: 2rem 1.5rem;
            border: 2px solid var(--color-border);
            border-radius: 12px;
            transition: var(--transition);
            animation: slideUp 0.6s ease-out both;
        }

        .about-value-card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .about-value-card:nth-child(2) {
            animation-delay: 0.2s;
        }

        .about-value-card:nth-child(3) {
            animation-delay: 0.3s;
        }

        .about-value-card:nth-child(4) {
            animation-delay: 0.4s;
        }

        .about-value-card:hover {
            border-color: var(--color-accent);
            transform: translateY(-5px);
        }

        .about-value-card h4 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 0.8rem;
        }

        .about-value-card p {
            font-size: 0.95rem;
            color: var(--color-text-light);
            line-height: 1.6;
        }

        /* about stats section */
        .about-stats-section {
            padding: 5rem 0;
            background: linear-gradient(135deg, var(--color-primary) 0%, #2c2c2c 100%);
            color: var(--color-white);
        }

        .about-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 3rem;
        }

        .about-stat-item {
            text-align: center;
            animation: fadeInUp 0.8s ease-out both;
        }

        .about-stat-item:nth-child(1) {
            animation-delay: 0.1s;
        }

        .about-stat-item:nth-child(2) {
            animation-delay: 0.2s;
        }

        .about-stat-item:nth-child(3) {
            animation-delay: 0.3s;
        }

        .about-stat-item:nth-child(4) {
            animation-delay: 0.4s;
        }

        .about-stat-number {
            font-family: var(--font-display);
            font-size: 4rem;
            font-weight: 700;
            color: var(--color-accent);
            margin-bottom: 0.5rem;
        }

        .about-stat-label {
            font-size: 1.2rem;
            font-weight: 300;
            opacity: 0.95;
        }

        /* about fAQ section */
        .about-faq-section {
            padding: 6rem 0;
            background: var(--color-secondary);
        }

        .about-faq-container {
            max-width: 900px;
            margin: 0 auto;
        }

        .about-faq-item {
            background: var(--color-white);
            margin-bottom: 1.5rem;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            animation: slideUp 0.6s ease-out both;
        }

        .about-faq-item:nth-child(1) {
            animation-delay: 0.1s;
        }

        .about-faq-item:nth-child(2) {
            animation-delay: 0.2s;
        }

        .about-faq-item:nth-child(3) {
            animation-delay: 0.3s;
        }

        .about-faq-item:nth-child(4) {
            animation-delay: 0.4s;
        }

        .about-faq-item:nth-child(5) {
            animation-delay: 0.5s;
        }

        .about-faq-item:nth-child(6) {
            animation-delay: 0.6s;
        }

        .about-faq-item:nth-child(7) {
            animation-delay: 0.7s;
        }

        .about-faq-item:nth-child(8) {
            animation-delay: 0.8s;
        }

        .about-faq-item:hover {
            box-shadow: var(--shadow-hover);
        }

        .about-faq-question {
            padding: 1.5rem 2rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
            font-weight: 600;
            font-size: 1.1rem;
            user-select: none;
        }

        .about-faq-question:hover {
            background: var(--color-secondary);
        }

        .about-faq-icon {
            font-size: 1.5rem;
            color: var(--color-accent);
            transition: var(--transition);
            font-weight: 700;
        }

        .about-faq-item.about-active .about-faq-icon {
            transform: rotate(45deg);
        }

        .about-faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            padding: 0 2rem;
        }

        .about-faq-item.about-active .about-faq-answer {
            max-height: 500px;
            padding: 0 2rem 1.5rem 2rem;
        }

        .about-faq-answer p {
            color: var(--color-text-light);
            line-height: 1.8;
            font-size: 1rem;
        }

        /* about responsive */
        @media (max-width: 992px) {
            .about-hero {
                height: 400px;
            }

            .about-story-layout {
                grid-template-columns: 1fr;
                gap: 3rem;
            }

            .about-mission-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .about-values-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 2rem;
            }

            .about-stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 2rem;
            }
        }

        @media (max-width: 768px) {
            .about-hero {
                height: 400px;
            }

            .about-hero h1 {
                font-size: 2.5rem;
            }

            .about-hero p {
                font-size: 1rem;
                padding: 0 1rem;
            }

            .about-our-story,
            .about-mission-vision,
            .about-values-section,
            .about-faq-section {
                padding: 3rem 0;
            }

            .about-story-image img {
                height: 350px;
            }

            .about-values-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }

            .about-stats-grid {
                grid-template-columns: 1fr;
                gap: 2.5rem;
            }

            .about-section-title {
                font-size: 2.5rem;
                margin-bottom: 2.5rem;
            }
        }

        @media (max-width: 576px) {
            .about-hero {
                height: 350px;
            }

            .about-hero h1 {
                font-size: 2rem;
            }

            .about-hero p {
                font-size: 0.95rem;
                padding: 0 0.5rem;
            }
        }

        @media (max-width: 400px) {
            .about-hero {
                height: 300px;
            }

            .about-hero h1 {
                font-size: 1.8rem;
            }
        }
    </style>

    <!-- hero section -->
    <section class="about-hero">

        <!-- Background Images - crossfade hoti hain -->
        <div class="about-hero-bg about-hero-bg-active" style="background-image: url('https://plus.unsplash.com/premium_photo-1661645440995-de46bfd972bc?fm=jpg&q=60&w=3000&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1yZWxhdGVkfDE2fHx8ZW58MHx8fHx8');"></div>
        <div class="about-hero-bg" style="background-image: url('<?php echo site_base_path(); ?>/assets/banners/about-2.jpg');"></div>
        <div class="about-hero-bg" style="background-image: url('<?php echo site_base_path(); ?>/assets/banners/about-3.jpg');"></div>
        <div class="about-hero-bg" style="background-image: url('<?php echo site_base_path(); ?>/assets/banners/about-4.jpg');"></div>

        <!-- dark overlay -->
        <div class="about-hero-overlay"></div>

        <!-- centered text -->
        <div class="about-hero-content">
            <h1><?php echo abOut($ab_hero, 'hero_title', 'About Javeria Store'); ?></h1>
            <p><?php echo abOut($ab_hero, 'hero_subtitle', 'Your trusted destination for exquisite jewelry and premium cosmetics since 2015'); ?></p>
        </div>

    </section>

    <!-- our story section -->
    <section class="about-our-story">
        <div class="about-container">
            <div class="about-story-layout">
                <div class="about-story-text">
                    <h2>Our Story</h2>
                    <p><?php echo abOut($ab_story, 'story_para1'); ?></p>
                    <p><?php echo abOut($ab_story, 'story_para2'); ?></p>
                    <p><?php echo abOut($ab_story, 'story_para3'); ?></p>
                    <p><?php echo abOut($ab_story, 'story_para4'); ?></p>
                </div>
                <div class="about-story-image">
                    <img src="<?php echo site_base_path(); ?>/assets/banners/about-store.jpg" alt="Our Store">
                </div>
            </div>
        </div>
    </section>

    <!-- mission and vision section -->
    <section class="about-mission-vision">
        <div class="about-container">
            <h2 class="about-section-title">Mission & Vision</h2>
            <div class="about-mission-grid">
                <div class="about-mission-card">
                    <h3><?php echo abOut($ab_mission, 'mission_title', 'Our Mission'); ?></h3>
                    <p><?php echo abOut($ab_mission, 'mission_text'); ?></p>
                </div>
                <div class="about-mission-card">
                    <h3><?php echo abOut($ab_vision, 'vision_title', 'Our Vision'); ?></h3>
                    <p><?php echo abOut($ab_vision, 'vision_text'); ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- about core values -->
    <section class="about-values-section">
        <div class="about-container">
            <h2 class="about-section-title">Our Core Values</h2>
            <div class="about-values-grid">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="about-value-card">
                    <h4><?php echo abOut($ab_values, "value{$i}_title"); ?></h4>
                    <p><?php echo abOut($ab_values, "value{$i}_text"); ?></p>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <!-- about stat section -->
    <section class="about-stats-section">
        <div class="about-container">
            <div class="about-stats-grid">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="about-stat-item">
                    <div class="about-stat-number"><?php echo abOut($ab_stats, "stat{$i}_number"); ?></div>
                    <div class="about-stat-label"><?php echo abOut($ab_stats, "stat{$i}_label"); ?></div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </section>

    <!-- about faq section -->
    <section class="about-faq-section">
        <div class="about-container">
            <h2 class="about-section-title">Frequently Asked Questions</h2>
            <div class="about-faq-container">
                <?php foreach ($ab_faqs as $faq): ?>
                <div class="about-faq-item">
                    <div class="about-faq-question" onclick="toggleFAQ(this)">
                        <span><?php echo htmlspecialchars($faq['q']); ?></span>
                        <span class="about-faq-icon">+</span>
                    </div>
                    <div class="about-faq-answer">
                        <p><?php echo htmlspecialchars($faq['a']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php include "../includes/footer.php"; ?>

    <script>
        // FAQ accordion
        function toggleFAQ(element) {
            const faqItem = element.parentElement;
            const allItems = document.querySelectorAll('.about-faq-item');
            allItems.forEach(item => {
                if (item !== faqItem) item.classList.remove('about-active');
            });
            faqItem.classList.toggle('about-active');
        }

        // Hero background crossfade - sirf image change hogi, koi slide nahi
        let currentAboutBg = 0;
        const aboutBgs = document.querySelectorAll('.about-hero-bg');
        const totalAboutBgs = aboutBgs.length;

        function nextAboutBg() {
            aboutBgs[currentAboutBg].classList.remove('about-hero-bg-active');
            currentAboutBg = (currentAboutBg + 1) % totalAboutBgs;
            aboutBgs[currentAboutBg].classList.add('about-hero-bg-active');
        }

        setInterval(nextAboutBg, 5000);
    </script>

</body>

</html>