<?php
/**
 * Javeria Store - Forgot Password (request page)
 * =============================================
 * Step 1 of the password-reset flow. The user enters their email and — when
 * an account exists — receives a single-use, 30-minute reset link by email.
 *
 * Security notes:
 *  - Identical success message whether or not the account exists (anti user
 *    enumeration) and rate-limited per email + per IP (email-bombing guard).
 *  - Only the SHA-256 HASH of the token is stored; the plaintext token is sent
 *    exclusively to the user's inbox and never persisted.
 */
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
ensure_user_reset_columns($connect);
verify_csrf();

/**
 * True when this key has exceeded $max attempts within $window seconds.
 * (Mirrors the login brute-force limiter in helpers.php, keyed by cache.)
 */
function pwd_reset_rate_limited($key, $max, $window) {
    $data = cache_get($key, null);
    if (!is_array($data)) {
        return false;
    }
    $cutoff = time() - $window;
    $count = 0;
    foreach ($data as $ts) {
        if ((int)$ts >= $cutoff) {
            $count++;
        }
    }
    return $count >= $max;
}

/** Record a reset request for this key, pruning old entries. */
function pwd_reset_rate_record($key, $window) {
    $data = cache_get($key, null);
    if (!is_array($data)) {
        $data = [];
    }
    $data[] = time();
    $cutoff = time() - $window;
    $fresh = [];
    foreach ($data as $ts) {
        if ((int)$ts >= $cutoff) {
            $fresh[] = (int)$ts;
        }
    }
    cache_set($key, $fresh, $window);
}

$forgot_errors  = [];
$forgot_success = '';
$old_email      = '';

if (isset($_POST['submit'])) {

    $email      = trim((string)($_POST['email'] ?? ''));
    $old_email  = $email;

    if (!valid_email($email)) {
        $forgot_errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($forgot_errors)) {
        // Per-email: 3 requests / 30 min · Per-IP: 10 requests / 1 hour
        $em_key = 'pwd_reset_em_' . md5(strtolower($email));
        $ip_key = 'pwd_reset_ip_' . md5(get_client_ip());

        if (pwd_reset_rate_limited($em_key, 3, 1800) || pwd_reset_rate_limited($ip_key, 10, 3600)) {
            $forgot_errors['_general'] = 'Too many reset requests. Please wait a while before trying again.';
        }
    }

    if (empty($forgot_errors)) {
        // Consume a rate slot for every valid-format request (before the
        // existence check) so timing/limits are identical for all addresses.
        pwd_reset_rate_record('pwd_reset_em_' . md5(strtolower($email)), 1800);
        pwd_reset_rate_record('pwd_reset_ip_' . md5(get_client_ip()), 3600);

        $row = mysqli_fetch_assoc(prepared_query(
            "SELECT user_email FROM user_data WHERE LOWER(user_email)=LOWER(?)", [$email]
        ));

        if ($row) {
            $token   = bin2hex(random_bytes(32));          // 64 hex chars
            $hash    = hash('sha256', $token);
            // Stored as explicit UTC so the expiry check is immune to PHP/MySQL
            // timezone differences (XAMPP web PHP and CLI can differ).
            $expires = gmdate('Y-m-d H:i:s', time() + 1800); // 30 minutes

            prepared_query(
                "UPDATE user_data SET reset_token_hash=?, reset_token_expires=? WHERE LOWER(user_email)=LOWER(?)",
                [$hash, $expires, $email]
            );

            include_once __DIR__ . "/../includes/seo.php";
            include_once __DIR__ . "/../includes/mailer.php";
            include_once __DIR__ . "/../includes/mail-templates.php";

            $reset_url = rtrim(SITE_URL, '/') . '/user/reset-password.php?token=' . urlencode($token) . '&email=' . urlencode($row['user_email']);
            send_email($row['user_email'], '', mail_subject_password_reset(), mail_template_password_reset($reset_url, $row['user_email']));
        }

        // Anti-enumeration: identical message in both cases
        $forgot_success = 'If an account exists for that email address, a password reset link has been sent. Please check your inbox (and spam folder).';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    $seo_title  = 'Forgot Password - Javeria Store';
    $seo_desc   = 'Reset your Javeria Store account password.';
    $seo_robots = 'noindex, nofollow';
    $seo_type   = 'website';
    $seo_schema = 'webpage';
    include_once __DIR__ . "/../includes/seo.php";
    seo_render_head();
    $root_path = "../";
    include "../includes/links.php";
    ?>
    <style>
        :root {
            --color-primary: #1a1a1a;
            --color-accent: #d4a574;
            --color-white: #ffffff;
            --color-secondary: #f8f8f8;
            --color-border: #e8e8e8;
            --color-text: #2c2c2c;
            --color-text-light: #666666;
            --font-display: 'Cormorant Garamond', serif;
            --font-body: 'Lato', sans-serif;
            --transition: all 0.4s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: var(--font-body);
            background: linear-gradient(135deg, #1a1a1a 0%, #2c2c2c 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .auth-back-btn {
            align-self: flex-start;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: rgba(255, 255, 255, 0.75);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            margin-bottom: 1.2rem;
            padding: 0.5rem 1rem 0.5rem 0.7rem;
            border: 1.5px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            transition: var(--transition);
        }
        .auth-back-btn:hover { color: #fff; border-color: var(--color-accent); background: rgba(212, 165, 116, 0.1); transform: translateX(-3px); }
        .auth-back-btn svg { width: 15px; height: 15px; stroke: currentColor; fill: none; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }
        .auth-card {
            width: 100%;
            max-width: 460px;
            background: var(--color-white);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 3rem 2.5rem;
            position: relative;
            overflow: hidden;
        }
        .auth-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, transparent, var(--color-accent), transparent); }
        .card-logo { font-family: var(--font-display); font-size: 2rem; font-weight: 700; color: var(--color-accent); text-align: center; margin-bottom: 0.4rem; }
        .card-sub { text-align: center; font-size: 0.78rem; color: var(--color-text-light); letter-spacing: 0.5px; margin-bottom: 2rem; }
        .card-title { font-family: var(--font-display); font-size: 2rem; font-weight: 700; color: var(--color-primary); text-align: center; margin-bottom: 0.5rem; }
        .card-text { text-align: center; font-size: 0.9rem; color: var(--color-text-light); line-height: 1.7; margin-bottom: 2rem; }
        .alert { padding: 0.82rem 1rem; border-radius: 9px; font-size: 0.85rem; font-weight: 600; line-height: 1.5; margin-bottom: 1.2rem; }
        .a-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .a-error { background: #fef2f2; color: #b91c1c; border-left: 4px solid #ef4444; }
        .field { margin-bottom: 1.5rem; }
        .field label { display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--color-text-light); margin-bottom: 0.4rem; }
        .field input {
            width: 100%; padding: 0.9rem 1.1rem; border: 1.5px solid var(--color-border);
            border-radius: 10px; font-family: var(--font-body); font-size: 0.95rem; color: var(--color-text);
            background: var(--color-secondary); outline: none; transition: var(--transition);
        }
        .field input:focus { border-color: var(--color-accent); background: var(--color-white); box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1); }
        .input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
        .field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.35rem; font-weight: 600; }
        .submit-btn {
            width: 100%; padding: 1rem; background: linear-gradient(135deg, var(--color-primary) 0%, #2c2c2c 100%);
            color: var(--color-white); border: none; border-radius: 10px; font-size: 1rem; font-weight: 700;
            cursor: pointer; transition: var(--transition); text-transform: uppercase; letter-spacing: 1px;
            font-family: var(--font-body);
        }
        .submit-btn:hover { background: linear-gradient(135deg, var(--color-accent) 0%, #c9996b 100%); transform: translateY(-2px); }
        .card-foot { text-align: center; margin-top: 1.4rem; font-size: 0.85rem; color: var(--color-text-light); }
        .card-foot a { color: var(--color-accent); font-weight: 600; text-decoration: none; }
        .card-foot a:hover { text-decoration: underline; }
        @media (max-width: 480px) {
            body { padding: 1rem; }
            .auth-card { padding: 2rem 1.4rem; }
        }
    </style>
</head>
<body>

    <a href="login.php" class="auth-back-btn">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Sign In
    </a>

    <div class="auth-card">

        <div class="card-logo">Javeria Store</div>
        <div class="card-sub">Account Recovery</div>

        <h1 class="card-title">Forgot Password?</h1>
        <p class="card-text">Enter the email address you used to sign up and we will email you a link to reset your password.</p>

        <?php echo render_flash(); ?>

        <?php if ($forgot_success): ?>
            <div class="alert a-success">✅ <?= h($forgot_success) ?></div>
        <?php endif; ?>

        <?php if (isset($forgot_errors['_general'])): ?>
            <div class="alert a-error"><?= h($forgot_errors['_general']) ?></div>
        <?php endif; ?>

        <?php if (!$forgot_success): ?>
        <form method="POST" novalidate>
            <?= csrf_field(); ?>
            <div class="field">
                <label for="fp-email">Email Address</label>
                <input type="email" name="email" id="fp-email" class="<?= isset($forgot_errors['email']) ? 'input-error' : '' ?>" placeholder="your@email.com" value="<?= h($old_email) ?>" required autofocus>
                <?php if (isset($forgot_errors['email'])): ?><span class="field-error"><?= h($forgot_errors['email']) ?></span><?php endif; ?>
            </div>
            <button type="submit" name="submit" class="submit-btn">Send Reset Link</button>
        </form>
        <?php endif; ?>

        <div class="card-foot">
            Remembered it? <a href="login.php">Sign In</a>
        </div>

    </div>

</body>
</html>
