<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}
?>
<?php
include "../config/connect.php";
verify_csrf();

// =============================================
// SAVE / UPDATE
// =============================================
if (isset($_POST['save_section'])) {
    $section = trim((string)($_POST['section'] ?? ''));

    // Whitelist of editable field keys per section — never persist arbitrary
    // POST keys (e.g. csrf_token or injected fields) into about_content.
    $allowed_keys = [
        'hero'           => ['hero_title', 'hero_subtitle'],
        'story'          => ['story_para1', 'story_para2', 'story_para3', 'story_para4'],
        'mission_vision' => ['mission_title', 'mission_text', 'vision_title', 'vision_text'],
        'values'         => [
            'value1_title', 'value1_text', 'value2_title', 'value2_text',
            'value3_title', 'value3_text', 'value4_title', 'value4_text',
        ],
        'stats'          => [
            'stat1_number', 'stat1_label', 'stat2_number', 'stat2_label',
            'stat3_number', 'stat3_label', 'stat4_number', 'stat4_label',
        ],
        'faq'            => [], // dynamic — built below from existing FAQ keys
    ];

    // FAQ keys are dynamic (faqN_q / faqN_a): only allow keys that already
    // exist in the table so a tampered form can't inject new fields.
    if ($section === 'faq') {
        $faqRes = prepared_query("SELECT field_key FROM about_content WHERE section=?", ['faq']);
        if ($faqRes) {
            while ($fr = mysqli_fetch_assoc($faqRes)) {
                $allowed_keys['faq'][] = $fr['field_key'];
            }
        }
    }

    if (!isset($allowed_keys[$section])) {
        $success = "Unknown section. Nothing was saved.";
    } else {
        foreach ($_POST as $key => $value) {
            if (!in_array((string)$key, $allowed_keys[$section], true)) continue;
            // Update if exists (both key and value bound as parameters)
            $q = "UPDATE about_content SET field_value=? WHERE field_key=? AND section=?";
            prepared_query($q, [(string)$value, (string)$key, $section]);
        }
        $success = ucfirst($section) . " section updated successfully!";
    }
}

// =============================================
// ADD NEW FAQ
// =============================================
if (isset($_POST['add_faq'])) {
    $q_text = trim((string)($_POST['new_faq_q'] ?? ''));
    $a_text = trim((string)($_POST['new_faq_a'] ?? ''));

    // Length validation
    if (!valid_length($q_text, 3, 200)) { $success = "FAQ question must be 3-200 characters."; }
    elseif (!valid_length($a_text, 3, 2000)) { $success = "FAQ answer must be 3-2000 characters."; }
    else {

    // find next faq number
    $maxRes = prepared_query("SELECT MAX(sort_order) as mx FROM about_content WHERE section=?", ['faq']);
    $maxRow = $maxRes ? mysqli_fetch_assoc($maxRes) : null;
    $next   = ($maxRow['mx'] ?? 0) + 1;
    $faqNum = ceil($next / 2) + 1;

    prepared_query("INSERT INTO about_content (section, field_key, field_value, sort_order) VALUES ('faq',?,?,?)", ["faq{$faqNum}_q", $q_text, $next]);
    $next++;
    prepared_query("INSERT INTO about_content (section, field_key, field_value, sort_order) VALUES ('faq',?,?,?)", ["faq{$faqNum}_a", $a_text, $next]);
    $success = "New FAQ added!";
    }
}

// =============================================
// DELETE FAQ
// =============================================
if (isset($_POST['delete_faq'])) {
    $faq_q_key = (string)($_POST['faq_q_key'] ?? '');
    $faq_a_key = (string)($_POST['faq_a_key'] ?? '');
    prepared_query("DELETE FROM about_content WHERE field_key=? AND section='faq'", [$faq_q_key]);
    prepared_query("DELETE FROM about_content WHERE field_key=? AND section='faq'", [$faq_a_key]);
    $success = "FAQ deleted!";
}

// =============================================
// FETCH ALL DATA
// =============================================
function getAboutSection($connect, $section) {
    $res  = prepared_query("SELECT field_key, field_value FROM about_content WHERE section=? ORDER BY sort_order", [$section]);
    $data = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $data[$row['field_key']] = $row['field_value'];
    }
    return $data;
}

$hero    = getAboutSection($connect, 'hero');
$story   = getAboutSection($connect, 'story');
$mission = getAboutSection($connect, 'mission');
$vision  = getAboutSection($connect, 'vision');
$values  = getAboutSection($connect, 'values');
$stats   = getAboutSection($connect, 'stats');

// FAQs - fetch pairs
$faqRes = prepared_query("SELECT field_key, field_value FROM about_content WHERE section=? ORDER BY sort_order", ['faq']);
$faqRaw = [];
while ($row = mysqli_fetch_assoc($faqRes)) {
    $faqRaw[$row['field_key']] = $row['field_value'];
}
// build pairs
$faqs = [];
foreach ($faqRaw as $k => $v) {
    if (str_ends_with($k, '_q')) {
        $num = str_replace(['faq', '_q'], '', $k);
        $aKey = "faq{$num}_a";
        $faqs[] = ['q_key' => $k, 'a_key' => $aKey, 'q' => $v, 'a' => $faqRaw[$aKey] ?? ''];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage About Page - Javeria Store</title>
    <?php include "../includes/links.php"; ?>
    <style>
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
            --transition: all 0.3s ease;
            --shadow-soft: 0 2px 20px rgba(0,0,0,0.06);
            --shadow-hover: 0 8px 40px rgba(212,165,116,0.22);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-body); background: var(--color-secondary); color: var(--color-text); }

        .dashboard { display: flex; min-height: 100vh; }
        .dashboard-main-content { flex: 1; margin-left: 260px; padding: 2rem; transition: var(--transition); }

        /* header */
        .dashboard-header {
            background: var(--color-white);
            padding: 1.5rem 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .dashboard-header-title { font-family: var(--font-display); font-size: 2rem; font-weight: 700; color: var(--color-primary); }

        /* success banner */
        .success-banner {
            background: #d1fae5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

        /* section cards */
        .section-card {
            background: var(--color-white);
            border-radius: 14px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
        }
        .section-card-header {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--color-border);
        }
        .section-card-header h2 {
            font-family: var(--font-display);
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--color-primary);
        }
        .section-icon { font-size: 1.5rem; }

        /* form elements */
        .form-group { margin-bottom: 1.2rem; }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.4rem;
            color: var(--color-text);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 0.9rem 1rem;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            font-family: var(--font-body);
            font-size: 0.95rem;
            color: var(--color-text);
            transition: var(--transition);
            background: var(--color-secondary);
        }
        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(212,165,116,0.12);
            background: var(--color-white);
        }
        .form-group textarea { min-height: 90px; resize: vertical; }

        /* grid layouts */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .four-col { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; }

        /* value cards */
        .value-card-group {
            background: var(--color-secondary);
            border-radius: 10px;
            padding: 1.2rem;
            border-left: 4px solid var(--color-accent);
        }
        .value-card-group .card-label {
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--color-accent);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.8rem;
        }

        /* stat cards */
        .stat-card-group {
            background: var(--color-secondary);
            border-radius: 10px;
            padding: 1.2rem;
            border-left: 4px solid #1a1a1a;
            text-align: center;
        }
        .stat-card-group .card-label {
            font-weight: 700;
            font-size: 0.8rem;
            color: var(--color-text-light);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.8rem;
        }

        /* FAQ items */
        .faq-item {
            background: var(--color-secondary);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--color-accent);
            position: relative;
        }
        .faq-item .faq-num {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 700;
            color: var(--color-accent);
            margin-bottom: 0.8rem;
        }
        .faq-delete-btn {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: #fee2e2;
            color: #dc2626;
            border: none;
            border-radius: 6px;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
        }
        .faq-delete-btn:hover { background: #dc2626; color: white; }

        /* new faq box */
        .add-faq-box {
            background: #f0fdf4;
            border: 2px dashed #86efac;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
        .add-faq-box h4 { color: #166534; font-weight: 700; margin-bottom: 1rem; }

        /* buttons */
        .btn-save {
            background: var(--color-primary);
            color: var(--color-white);
            border: none;
            padding: 0.9rem 2.5rem;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn-save:hover { background: var(--color-accent); transform: translateY(-2px); }

        .btn-add-faq {
            background: #166534;
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 0.5rem;
        }
        .btn-add-faq:hover { background: #15803d; }

        /* tab navigation */
        .tab-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            background: var(--color-white);
            padding: 1rem;
            border-radius: 12px;
            box-shadow: var(--shadow-soft);
        }
        .tab-btn {
            padding: 0.6rem 1.2rem;
            border: 2px solid var(--color-border);
            background: var(--color-secondary);
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
            color: var(--color-text);
        }
        .tab-btn:hover, .tab-btn.active { background: var(--color-accent); border-color: var(--color-accent); color: white; }

        /* preview link */
        .preview-link {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            background: var(--color-secondary);
            border: 2px solid var(--color-border);
            border-radius: 8px;
            color: var(--color-text);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        .preview-link:hover { border-color: var(--color-accent); color: var(--color-accent); }

        @media (max-width: 992px) {
            .dashboard-main-content { margin-left: 0; padding: 1rem; padding-top: 4rem; }
            .two-col, .four-col { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .two-col { grid-template-columns: 1fr; }
            .four-col { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<div class="dashboard">
    <div class="dashboard-main-content">

        <!-- Header -->
        <div class="dashboard-header">
            <div class="dashboard-header-title">📝 Manage About Page</div>
            <a href="../pages/about.php" target="_blank" class="preview-link">👁️ Preview About Page</a>
        </div>

        <?php if (isset($success)): ?>
            <div class="success-banner">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Tab Navigation -->
        <div class="tab-nav">
            <button class="tab-btn active" onclick="showTab('hero')">🏠 Hero</button>
            <button class="tab-btn" onclick="showTab('story')">📖 Our Story</button>
            <button class="tab-btn" onclick="showTab('mission')">🎯 Mission & Vision</button>
            <button class="tab-btn" onclick="showTab('values')">💎 Core Values</button>
            <button class="tab-btn" onclick="showTab('stats')">📊 Stats</button>
            <button class="tab-btn" onclick="showTab('faqs')">❓ FAQs</button>
        </div>

        <!-- ======= HERO TAB ======= -->
        <div id="tab-hero" class="tab-section">
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">🏠</span>
                    <h2>Hero Section</h2>
                </div>
                <form method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section" value="hero">
                    <div class="form-group">
                        <label>Hero Title</label>
                        <input type="text" name="hero_title" value="<?php echo htmlspecialchars($hero['hero_title'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Hero Subtitle</label>
                        <input type="text" name="hero_subtitle" value="<?php echo htmlspecialchars($hero['hero_subtitle'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn-save">💾 Save Hero</button>
                </form>
            </div>
        </div>

        <!-- ======= STORY TAB ======= -->
        <div id="tab-story" class="tab-section" style="display:none;">
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">📖</span>
                    <h2>Our Story Section</h2>
                </div>
                <form method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section" value="story">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                    <div class="form-group">
                        <label>Paragraph <?php echo $i; ?></label>
                        <textarea name="story_para<?php echo $i; ?>"><?php echo htmlspecialchars($story["story_para{$i}"] ?? ''); ?></textarea>
                    </div>
                    <?php endfor; ?>
                    <button type="submit" class="btn-save">💾 Save Story</button>
                </form>
            </div>
        </div>

        <!-- ======= MISSION & VISION TAB ======= -->
        <div id="tab-mission" class="tab-section" style="display:none;">
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">🎯</span>
                    <h2>Mission & Vision</h2>
                </div>
                <form method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section" value="mission_vision">
                    <div class="two-col">
                        <div>
                            <div class="form-group">
                                <label>Mission Title</label>
                                <input type="text" name="mission_title" value="<?php echo htmlspecialchars($mission['mission_title'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Mission Text</label>
                                <textarea style="min-height:180px;" name="mission_text"><?php echo htmlspecialchars($mission['mission_text'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div>
                            <div class="form-group">
                                <label>Vision Title</label>
                                <input type="text" name="vision_title" value="<?php echo htmlspecialchars($vision['vision_title'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Vision Text</label>
                                <textarea style="min-height:180px;" name="vision_text"><?php echo htmlspecialchars($vision['vision_text'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn-save">💾 Save Mission & Vision</button>
                </form>
            </div>
        </div>

        <!-- ======= VALUES TAB ======= -->
        <div id="tab-values" class="tab-section" style="display:none;">
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">💎</span>
                    <h2>Core Values (4 Cards)</h2>
                </div>
                <form method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section" value="values">
                    <div class="two-col">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div class="value-card-group">
                            <div class="card-label">Value Card <?php echo $i; ?></div>
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" name="value<?php echo $i; ?>_title" value="<?php echo htmlspecialchars($values["value{$i}_title"] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="value<?php echo $i; ?>_text"><?php echo htmlspecialchars($values["value{$i}_text"] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    <button type="submit" class="btn-save">💾 Save Core Values</button>
                </form>
            </div>
        </div>

        <!-- ======= STATS TAB ======= -->
        <div id="tab-stats" class="tab-section" style="display:none;">
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">📊</span>
                    <h2>Stats Section (4 Numbers)</h2>
                </div>
                <form method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section" value="stats">
                    <div class="four-col">
                        <?php for ($i = 1; $i <= 4; $i++): ?>
                        <div class="stat-card-group">
                            <div class="card-label">Stat <?php echo $i; ?></div>
                            <div class="form-group">
                                <label>Number</label>
                                <input type="text" name="stat<?php echo $i; ?>_number" value="<?php echo htmlspecialchars($stats["stat{$i}_number"] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Label</label>
                                <input type="text" name="stat<?php echo $i; ?>_label" value="<?php echo htmlspecialchars($stats["stat{$i}_label"] ?? ''); ?>">
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    <button type="submit" class="btn-save">💾 Save Stats</button>
                </form>
            </div>
        </div>

        <!-- ======= FAQs TAB ======= -->
        <div id="tab-faqs" class="tab-section" style="display:none;">
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">❓</span>
                    <h2>FAQs</h2>
                </div>

                <!-- Edit existing FAQs -->
                <?php foreach ($faqs as $idx => $faq): ?>
                <form method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="save_section" value="1">
                    <input type="hidden" name="section" value="faq">
                    <div class="faq-item">
                        <div class="faq-num">FAQ #<?php echo $idx + 1; ?></div>
                        <!-- delete button -->
                        <button type="submit" form="del-<?php echo $idx; ?>" class="faq-delete-btn">🗑️ Delete</button>
                        <div class="form-group">
                            <label>Question</label>
                            <input type="text" name="<?php echo $faq['q_key']; ?>" value="<?php echo htmlspecialchars($faq['q']); ?>">
                        </div>
                        <div class="form-group">
                            <label>Answer</label>
                            <textarea name="<?php echo $faq['a_key']; ?>"><?php echo htmlspecialchars($faq['a']); ?></textarea>
                        </div>
                        <button type="submit" class="btn-save" style="padding: 0.6rem 1.5rem; font-size:0.85rem;">💾 Save This FAQ</button>
                    </div>
                </form>

                <!-- separate delete form -->
                <form method="POST" id="del-<?php echo $idx; ?>" style="display:none;">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="delete_faq" value="1">
                    <input type="hidden" name="faq_q_key" value="<?php echo $faq['q_key']; ?>">
                    <input type="hidden" name="faq_a_key" value="<?php echo $faq['a_key']; ?>">
                </form>
                <?php endforeach; ?>

                <!-- Add new FAQ -->
                <div class="add-faq-box">
                    <h4>➕ Add New FAQ</h4>
                    <form method="POST">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="add_faq" value="1">
                        <div class="form-group">
                            <label>New Question</label>
                            <input type="text" name="new_faq_q" placeholder="Enter question..." required>
                        </div>
                        <div class="form-group">
                            <label>New Answer</label>
                            <textarea name="new_faq_a" placeholder="Enter answer..." required></textarea>
                        </div>
                        <button type="submit" class="btn-add-faq">➕ Add FAQ</button>
                    </form>
                </div>
            </div>
        </div>

    </div><!-- end main-content -->
</div><!-- end dashboard -->

<script>
function showTab(tabName) {
    // hide all
    document.querySelectorAll('.tab-section').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
    // show selected
    document.getElementById('tab-' + tabName).style.display = 'block';
    event.target.classList.add('active');
}

// auto scroll to success
<?php if (isset($success)): ?>
window.scrollTo({ top: 0, behavior: 'smooth' });
<?php endif; ?>
</script>

</body>
</html>
