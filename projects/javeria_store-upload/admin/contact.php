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
// SAVE CONTACT INFO
// =============================================
if (isset($_POST['save_contact'])) {
    $fields = ['phone1','phone2','phone_hours','email1','email2','email_note',
               'address_line1','address_line2','address_line3','address_note',
               'banner_title','banner_subtitle','newsletter_title','newsletter_subtitle'];

    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            // Cap each field to a sane max length (2000 chars), then bind as a parameter
            $val = mb_substr((string)$_POST[$field], 0, 2000);
            // upsert (field keys come from the hardcoded whitelist above)
            $q = "INSERT INTO contact_info (field_key, field_value) VALUES (?,?)
                  ON DUPLICATE KEY UPDATE field_value=VALUES(field_value)";
            prepared_query($q, [$field, $val]);
        }
    }
    $success = "Contact info updated successfully!";
}

// =============================================
// FETCH ALL
// =============================================
$res = prepared_query("SELECT field_key, field_value FROM contact_info");
$ci  = [];
while ($row = mysqli_fetch_assoc($res)) {
    $ci[$row['field_key']] = $row['field_value'];
}

function ci($ci, $key) {
    return htmlspecialchars($ci[$key] ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Contact Info - Javeria Store</title>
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
        .dashboard-main-content { flex: 1; margin-left: 260px; padding: 2rem; }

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

        .success-banner {
            background: #d1fae5;
            border: 1px solid #6ee7b7;
            color: #065f46;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }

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
        .form-group input[type="email"],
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
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(212,165,116,0.12);
            background: var(--color-white);
        }

        .three-col { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }

        .info-block {
            background: var(--color-secondary);
            border-radius: 10px;
            padding: 1.5rem;
            border-top: 4px solid var(--color-accent);
        }
        .info-block .block-icon {
            font-size: 2rem;
            margin-bottom: 0.8rem;
        }
        .info-block .block-title {
            font-weight: 700;
            font-size: 1rem;
            color: var(--color-primary);
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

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

        /* preview cards */
        .preview-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--color-border);
        }
        .preview-card {
            background: var(--color-secondary);
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
        }
        .preview-card .pv-icon { font-size: 2.5rem; margin-bottom: 0.8rem; }
        .preview-card h4 { font-family: var(--font-display); font-size: 1.2rem; margin-bottom: 0.5rem; color: var(--color-primary); }
        .preview-card p { font-size: 0.9rem; color: var(--color-text-light); line-height: 1.6; }

        @media (max-width: 992px) {
            .dashboard-main-content { margin-left: 0; padding: 1rem; padding-top: 4rem; }
            .three-col, .two-col { grid-template-columns: 1fr; }
            .preview-cards { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .three-col { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include "../includes/sidebar.php"; ?>

<div class="dashboard">
    <div class="dashboard-main-content">

        <!-- Header -->
        <div class="dashboard-header">
            <div class="dashboard-header-title">📞 Manage Contact Info</div>
            <a href="../pages/contact.php" target="_blank" class="preview-link">👁️ Preview Contact Page</a>
        </div>

        <?php if (isset($success)): ?>
            <div class="success-banner">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field(); ?>
            <input type="hidden" name="save_contact" value="1">

            <!-- Banner Section -->
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">🖼️</span>
                    <h2>Banner Text</h2>
                </div>
                <div class="two-col">
                    <div class="form-group">
                        <label>Banner Title</label>
                        <input type="text" name="banner_title" value="<?php echo ci($ci,'banner_title'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Banner Subtitle</label>
                        <input type="text" name="banner_subtitle" value="<?php echo ci($ci,'banner_subtitle'); ?>">
                    </div>
                </div>
            </div>

            <!-- Contact Info Cards -->
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">📋</span>
                    <h2>Contact Information Cards</h2>
                </div>
                <div class="three-col">

                    <!-- Phone Card -->
                    <div class="info-block">
                        <div class="block-icon">📞</div>
                        <div class="block-title">Call Us Card</div>
                        <div class="form-group">
                            <label>Phone 1</label>
                            <input type="text" name="phone1" value="<?php echo ci($ci,'phone1'); ?>" placeholder="+92-300-1234567">
                        </div>
                        <div class="form-group">
                            <label>Phone 2</label>
                            <input type="text" name="phone2" value="<?php echo ci($ci,'phone2'); ?>" placeholder="+92-321-7654321">
                        </div>
                        <div class="form-group">
                            <label>Working Hours</label>
                            <input type="text" name="phone_hours" value="<?php echo ci($ci,'phone_hours'); ?>" placeholder="Mon - Sat, 9:00 AM - 8:00 PM">
                        </div>
                    </div>

                    <!-- Email Card -->
                    <div class="info-block">
                        <div class="block-icon">📧</div>
                        <div class="block-title">Email Us Card</div>
                        <div class="form-group">
                            <label>Email 1</label>
                            <input type="text" name="email1" value="<?php echo ci($ci,'email1'); ?>" placeholder="info@javeriastore.pk">
                        </div>
                        <div class="form-group">
                            <label>Email 2</label>
                            <input type="text" name="email2" value="<?php echo ci($ci,'email2'); ?>" placeholder="support@javeriastore.pk">
                        </div>
                        <div class="form-group">
                            <label>Email Note</label>
                            <input type="text" name="email_note" value="<?php echo ci($ci,'email_note'); ?>" placeholder="We reply within 24 hours">
                        </div>
                    </div>

                    <!-- Address Card -->
                    <div class="info-block">
                        <div class="block-icon">📍</div>
                        <div class="block-title">Visit Us Card</div>
                        <div class="form-group">
                            <label>Address Line 1</label>
                            <input type="text" name="address_line1" value="<?php echo ci($ci,'address_line1'); ?>" placeholder="Block 7, Clifton">
                        </div>
                        <div class="form-group">
                            <label>Address Line 2</label>
                            <input type="text" name="address_line2" value="<?php echo ci($ci,'address_line2'); ?>" placeholder="Karachi, Sindh">
                        </div>
                        <div class="form-group">
                            <label>Address Line 3</label>
                            <input type="text" name="address_line3" value="<?php echo ci($ci,'address_line3'); ?>" placeholder="Pakistan">
                        </div>
                        <div class="form-group">
                            <label>Address Note</label>
                            <input type="text" name="address_note" value="<?php echo ci($ci,'address_note'); ?>" placeholder="Come visit our showroom!">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Newsletter Section -->
            <div class="section-card">
                <div class="section-card-header">
                    <span class="section-icon">📩</span>
                    <h2>Newsletter Section</h2>
                </div>
                <div class="two-col">
                    <div class="form-group">
                        <label>Newsletter Title</label>
                        <input type="text" name="newsletter_title" value="<?php echo ci($ci,'newsletter_title'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Newsletter Subtitle</label>
                        <input type="text" name="newsletter_subtitle" value="<?php echo ci($ci,'newsletter_subtitle'); ?>">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-save">💾 Save All Contact Info</button>
        </form>

        <!-- Live Preview -->
        <div class="section-card" style="margin-top:2rem;">
            <div class="section-card-header">
                <span class="section-icon">👁️</span>
                <h2>Live Preview</h2>
            </div>
            <p style="color:var(--color-text-light); font-size:0.9rem;">Preview of how the contact cards will appear on the website:</p>
            <div class="preview-cards">
                <div class="preview-card">
                    <div class="pv-icon">📞</div>
                    <h4>Call Us</h4>
                    <p><?php echo ci($ci,'phone1'); ?><br><?php echo ci($ci,'phone2'); ?><br><em><?php echo ci($ci,'phone_hours'); ?></em></p>
                </div>
                <div class="preview-card">
                    <div class="pv-icon">📧</div>
                    <h4>Email Us</h4>
                    <p><?php echo ci($ci,'email1'); ?><br><?php echo ci($ci,'email2'); ?><br><em><?php echo ci($ci,'email_note'); ?></em></p>
                </div>
                <div class="preview-card">
                    <div class="pv-icon">📍</div>
                    <h4>Visit Us</h4>
                    <p><?php echo ci($ci,'address_line1'); ?><br><?php echo ci($ci,'address_line2'); ?><br><?php echo ci($ci,'address_line3'); ?><br><em><?php echo ci($ci,'address_note'); ?></em></p>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>
