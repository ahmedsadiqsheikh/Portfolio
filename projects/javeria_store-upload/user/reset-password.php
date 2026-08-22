<?php
/**
 * Javeria Store - Reset Password
 * =============================
 * Step 2 of the password-reset flow. Validates the token emailed to the user
 * (constant-time comparison against the stored SHA-256 hash + expiry check),
 * then lets them set a new password. The token is single-use and is cleared
 * from the database as soon as the password is updated.
 */
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
ensure_user_reset_columns($connect);
verify_csrf();

// The reset token lives in the URL, so never let it travel in the Referer
// header to third-party resources (e.g. the Google Fonts CDN in links.php)
// or leak through history/referrer analytics.
header('Referrer-Policy: no-referrer');

/**
 * Validate a reset token for an email: constant-time hash comparison plus
 * expiry check. Returns true only while the token is still valid.
 */
function pwd_reset_validate_token($email, $token) {
    global $connect;
    if ($email === '' || $token === '' || !valid_email($email)) {
        return false;
    }
    $row = mysqli_fetch_assoc(prepared_query(
        "SELECT reset_token_hash, reset_token_expires FROM user_data WHERE LOWER(user_email)=LOWER(?)", [$email]
    ));
    if (!$row || empty($row['reset_token_hash'])) {
        return false;
    }
    if (!hash_equals($row['reset_token_hash'], hash('sha256', $token))) {
        return false;
    }
    // Expiry is stored as explicit UTC (see forgot-password.php), so parse it
    // as UTC to stay immune to PHP default-timezone differences.
    if (empty($row['reset_token_expires']) || strtotime($row['reset_token_expires'] . ' UTC') < time()) {
        return false;
    }
    return true;
}

$token = (string)($_POST['token'] ?? ($_GET['token'] ?? ''));
$email = trim((string)($_POST['email'] ?? ($_GET['email'] ?? '')));

$reset_errors  = [];
$token_valid   = $token !== '' && pwd_reset_validate_token($email, $token);

if (isset($_POST['reset'])) {

    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm'] ?? '');

    if (!$token_valid) {
        $reset_errors['_general'] = 'This reset link is invalid or has expired. Please request a new one.';
    } elseif (!valid_length($password, 6, 72)) {
        $reset_errors['password'] = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $reset_errors['confirm'] = 'Passwords do not match.';
    } else {
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        prepared_query(
            "UPDATE user_data SET user_pass=?, reset_token_hash=NULL, reset_token_expires=NULL WHERE LOWER(user_email)=LOWER(?)",
            [$new_hash, $email]
        );
        set_flash('success', 'Password updated successfully! Please sign in with your new password.');
        header("Location: login.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    $seo_title  = 'Reset Password - Javeria Store';
    $seo_desc   = 'Choose a new password for your Javeria Store account.';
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
        .a-error { background: #fef2f2; color: #b91c1c; border-left: 4px solid #ef4444; }
        .field { margin-bottom: 1.5rem; }
        .field label { display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--color-text-light); margin-bottom: 0.4rem; }
        .pw-wrap { position: relative; }
        .field input {
            width: 100%; padding: 0.9rem 1.1rem; border: 1.5px solid var(--color-border);
            border-radius: 10px; font-family: var(--font-body); font-size: 0.95rem; color: var(--color-text);
            background: var(--color-secondary); outline: none; transition: var(--transition);
        }
        .field input:focus { border-color: var(--color-accent); background: var(--color-white); box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1); }
        .input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
        .field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.35rem; font-weight: 600; }
        .toggle-password { position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 1.2rem; color: var(--color-text-light); }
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

        <?php echo render_flash(); ?>

        <?php if (isset($reset_errors['_general'])): ?>
            <div class="alert a-error"><?= h($reset_errors['_general']) ?></div>
        <?php endif; ?>

        <?php if (!$token_valid): ?>

            <h1 class="card-title">Invalid or Expired Link</h1>
            <p class="card-text">This password reset link is invalid or has expired. No problem — you can request a fresh one.</p>
            <a href="forgot-password.php" class="submit-btn" style="display:block;text-align:center;text-decoration:none;">Request a New Link</a>

        <?php else: ?>

            <h1 class="card-title">Set a New Password</h1>
            <p class="card-text">Choose a new password for <strong><?= h($email) ?></strong>. It must be at least 6 characters.</p>

            <form method="POST" novalidate>
                <?= csrf_field(); ?>
                <input type="hidden" name="token" value="<?= h($token) ?>">
                <input type="hidden" name="email" value="<?= h($email) ?>">

                <div class="field">
                    <label for="rp-password">New Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="password" id="rp-password" class="<?= isset($reset_errors['password']) ? 'input-error' : '' ?>" placeholder="Min 6 characters" required>
                        <button type="button" class="toggle-password" onclick="togglePw('rp-password')">👁️</button>
                    </div>
                    <?php if (isset($reset_errors['password'])): ?><span class="field-error"><?= h($reset_errors['password']) ?></span><?php endif; ?>
                </div>

                <div class="field">
                    <label for="rp-confirm">Confirm Password</label>
                    <div class="pw-wrap">
                        <input type="password" name="confirm" id="rp-confirm" class="<?= isset($reset_errors['confirm']) ? 'input-error' : '' ?>" placeholder="Re-enter password" required>
                        <button type="button" class="toggle-password" onclick="togglePw('rp-confirm')">👁️</button>
                    </div>
                    <?php if (isset($reset_errors['confirm'])): ?><span class="field-error"><?= h($reset_errors['confirm']) ?></span><?php endif; ?>
                </div>

                <button type="submit" name="reset" class="submit-btn">Update Password</button>
            </form>

        <?php endif; ?>

        <div class="card-foot">
            <a href="login.php">Back to Sign In</a>
        </div>

    </div>

    <script>
        function togglePw(id) {
            const el = document.getElementById(id);
            el.type = el.type === 'password' ? 'text' : 'password';
        }
    </script>

</body>
</html>
