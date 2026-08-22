<?php
include_once __DIR__ . "/../includes/helpers.php";
secure_session_start();
include "../config/connect.php";
verify_csrf();

if(!isset($_SESSION['email'])){
header("Location: login.php");
exit();
}

$email = $_SESSION['email'] ?? '';

// Self-heal: add address columns to user_data if missing (first visit only)
ensure_user_profile_columns($connect);

$query = prepared_query("SELECT * FROM user_data WHERE user_email=?", [$email]);
$user = $query ? mysqli_fetch_assoc($query) : null;


$profile_errors = [];
$profile_success = '';
$address_errors = [];
$address_success = '';

// ─── UPDATE ACCOUNT DETAILS (name, phone, address) ───
if(isset($_POST['update_profile'])){

    $firstname = trim((string)($_POST['firstname'] ?? ''));
    $lastname  = trim((string)($_POST['lastname'] ?? ''));
    $phone     = trim((string)($_POST['phone'] ?? ''));
    $address   = trim((string)($_POST['user_address'] ?? ''));
    $city      = trim((string)($_POST['user_city'] ?? ''));
    $state     = trim((string)($_POST['user_state'] ?? ''));
    $zip       = trim((string)($_POST['user_zip'] ?? ''));
    $country   = trim((string)($_POST['user_country'] ?? ''));

    if (!valid_name($firstname, 2, 50))                     $address_errors['firstname'] = 'Please enter a valid first name.';
    if (!valid_name($lastname, 2, 50))                      $address_errors['lastname'] = 'Please enter a valid last name.';
    if (!valid_phone($phone))                               $address_errors['phone'] = 'Please enter a valid phone number.';
    if (!valid_length($address, 0, 120))                    $address_errors['user_address'] = 'Address must be 120 characters or fewer.';
    if (!valid_length($city, 0, 80))                        $address_errors['user_city'] = 'City must be 80 characters or fewer.';
    if (!valid_length($state, 0, 80))                       $address_errors['user_state'] = 'State must be 80 characters or fewer.';
    if (!valid_length($zip, 0, 20))                         $address_errors['user_zip'] = 'ZIP must be 20 characters or fewer.';
    if (!valid_length($country, 0, 80))                     $address_errors['user_country'] = 'Country must be 80 characters or fewer.';

    if (empty($address_errors)) {
        $updated = prepared_query("
            UPDATE user_data SET
                user_firstname=?,
                user_lastname=?,
                user_phone=?,
                user_address=?,
                user_city=?,
                user_state=?,
                user_zip=?,
                user_country=?
            WHERE user_email=?
        ", [$firstname, $lastname, $phone, $address, $city, $state, $zip, $country, $email]);

        if ($updated) {
            $address_success = 'Profile updated successfully!';
            // Refresh the displayed user data
            $query = prepared_query("SELECT * FROM user_data WHERE user_email=?", [$email]);
            $user = $query ? mysqli_fetch_assoc($query) : null;
        } else {
            $address_errors['_general'] = 'Could not save your profile. Please try again.';
        }
    }
}

if(isset($_POST['update_password'])){

$current = $_POST['current_password'];
$new = $_POST['new_password'];

$db_pass = $user['user_pass'];

if(!valid_length($current, 1, 100)){
    $profile_errors['current_password'] = 'Please enter your current password.';
}elseif(!password_verify($current,$db_pass)){
    $profile_errors['current_password'] = 'Current password is incorrect.';
}elseif(!valid_length($new, 6, 72)){
    $profile_errors['new_password'] = 'New password must be at least 6 characters.';
}else{

$new_hash = password_hash($new,PASSWORD_DEFAULT);

prepared_query("
UPDATE user_data 
SET user_pass=? 
WHERE user_email=?
", [$new_hash, $email]);

$profile_success = 'Password Updated Successfully';

}

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Javeria Store</title>
    <?php include "../includes/links.php"; ?>
    <style>
        :root {
            --color-primary:    #1a1a1a;
            --color-secondary:  #f8f8f8;
            --color-accent:     #d4a574;
            --color-white:      #ffffff;
            --color-text:       #2c2c2c;
            --color-text-light: #666666;
            --color-border:     #e8e8e8;
            --font-display:     'Cormorant Garamond', serif;
            --font-body:        'Lato', sans-serif;
            --transition:       all 0.3s ease;
            --shadow-soft:      0 2px 20px rgba(0,0,0,0.06);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-body);
            background: var(--color-secondary);
            color: var(--color-text);
        }

        .profile-page {
            min-height: 80vh;
            padding: 4rem 1.5rem;
        }

        .profile-container {
            max-width: 860px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            align-items: start;
        }

        .profile-page-title {
            grid-column: 1 / -1;
            font-family: var(--font-display);
            font-size: 3rem;
            font-weight: 600;
            color: var(--color-primary);
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .profile-page-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 3px;
            background: var(--color-accent);
            margin: 12px auto 0;
            border-radius: 2px;
        }

        .profile-card {
            background: var(--color-white);
            border-radius: 16px;
            box-shadow: var(--shadow-soft);
            padding: 2rem;
        }

        .card-title {
            font-family: var(--font-display);
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--color-primary);
            margin-bottom: 1.5rem;
            padding-bottom: 0.8rem;
            border-bottom: 2px solid var(--color-border);
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .card-title i { color: var(--color-accent); font-size: 1.2rem; }

        .profile-avatar-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 1.8rem;
            gap: 0.6rem;
        }

        .profile-avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: var(--color-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-display);
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--color-white);
        }

        .profile-avatar-name {
            font-family: var(--font-display);
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--color-primary);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.85rem 0;
            border-bottom: 1px solid var(--color-border);
            gap: 1rem;
        }

        .info-row:last-child { border-bottom: none; }

        .info-label {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--color-text-light);
            white-space: nowrap;
        }

        .info-value {
            font-size: 0.97rem;
            color: var(--color-primary);
            font-weight: 500;
            text-align: right;
            word-break: break-all;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            margin-bottom: 1.1rem;
        }

        .field label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: var(--color-text-light);
        }

        .field input[type="password"],
        .field input[type="text"],
        .field input[type="tel"],
        .field input[type="email"] {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1.5px solid var(--color-border);
            border-radius: 10px;
            font-family: var(--font-body);
            font-size: 0.95rem;
            color: var(--color-text);
            outline: none;
            transition: var(--transition);
            background: var(--color-white);
        }

        .field input[type="password"]:focus,
        .field input[type="text"]:focus,
        .field input[type="tel"]:focus,
        .field input[type="email"]:focus {
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(212,165,116,0.12);
        }

        .field input::placeholder { color: #bbb; }

        .profile-card-full { grid-column: 1 / -1; }

        .edit-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 1.2rem;
        }

        .profile-links {
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
            margin-top: 1.4rem;
        }

        .profile-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.85rem 1rem;
            background: var(--color-primary);
            color: var(--color-white);
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.88rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            transition: var(--transition);
        }

        .profile-link:hover {
            background: var(--color-accent);
            transform: translateY(-2px);
        }

        .profile-link i { color: var(--color-accent); }
        .profile-link:hover i { color: var(--color-white); }

        button[name="update_password"],
        button[name="update_profile"] {
            width: 100%;
            padding: 0.9rem;
            background: var(--color-accent);
            color: var(--color-white);
            border: none;
            border-radius: 10px;
            font-family: var(--font-display);
            font-size: 1.05rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 0.4rem;
        }

        button[name="update_password"]:hover,
        button[name="update_profile"]:hover {
            background: #c9965d;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212,165,116,0.35);
        }

        .profile-input-error { border-color: #e05555 !important; background: #fff5f5 !important; }
        .profile-field-error { display: block; font-size: 0.78rem; color: #e05555; margin-top: 0.3rem; font-weight: 600; }
        .profile-alert { padding: 0.9rem 1.1rem; border-radius: 8px; font-size: 0.88rem; font-weight: 600; margin-bottom: 1.2rem; }
        .profile-alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .profile-alert-error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-left: 4px solid #e05555; }

        @media (max-width: 768px) {
            .profile-container { grid-template-columns: 1fr; }
            .profile-page { padding: 3rem 1rem; }
            .profile-page-title { font-size: 2.2rem; }
            .edit-grid { grid-template-columns: 1fr; }
            .profile-card-full { grid-column: auto; }
        }
    </style>
</head>
<body>

    <?php
    $root_path = "../";
$seo_title  = 'My Profile - Javeria Store';
$seo_desc   = 'Manage your profile and orders at Javeria Store.';
$seo_type   = 'website';
$seo_schema = 'webpage';
$seo_robots = 'noindex, nofollow';
include "../includes/nav.php"; ?>

    <div class="profile-page">
        <div class="profile-container">

            <h2 class="profile-page-title">My Profile</h2>

            <!-- Info Card -->
            <div class="profile-card">
                <div class="card-title">
                    <i class="fas fa-user"></i> Account Details
                </div>

                <div class="profile-avatar-wrap">
                    <div class="profile-avatar">
                        <?php echo h(strtoupper(substr($user['user_firstname'], 0, 1))); ?>
                    </div>
                    <div class="profile-avatar-name">
                        <?php echo h($user['user_firstname'] . ' ' . $user['user_lastname']); ?>
                    </div>
                </div>

                <div class="info-row">
                    <span class="info-label">First Name</span>
                    <span class="info-value"><?php echo h($user['user_firstname']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Last Name</span>
                    <span class="info-value"><?php echo h($user['user_lastname']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo h($user['user_email']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phone</span>
                    <span class="info-value"><?php echo h($user['user_phone']); ?></span>
                </div>
                <?php if (!empty($user['user_address'])): ?>
                <div class="info-row">
                    <span class="info-label">Address</span>
                    <span class="info-value"><?php echo h(trim($user['user_address'] . ', ' . $user['user_city'] . ', ' . $user['user_state'] . ', ' . $user['user_zip'] . ', ' . $user['user_country'], ', ')); ?></span>
                </div>
                <?php endif; ?>
                <div class="profile-links">
                    <a href="my-orders.php" class="profile-link">
                        <i class="fas fa-box-open"></i> My Orders
                    </a>
                    <a href="../shop/wishlist.php" class="profile-link">
                        <i class="fas fa-heart"></i> My Wishlist
                    </a>
                </div>
            </div>

            <!-- Password Card -->
            <div class="profile-card">
                <div class="card-title">
                    <i class="fas fa-lock"></i> Change Password
                </div>

                <form method="POST" novalidate>
                    <?php if ($profile_success): ?>
                        <div class="profile-alert profile-alert-success">✅ <?= h($profile_success) ?></div>
                    <?php elseif (!empty($profile_errors)): ?>
                        <div class="profile-alert profile-alert-error">Please fix the highlighted fields below.</div>
                    <?php endif; ?>
                    <div class="field">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="<?= isset($profile_errors['current_password']) ? 'profile-input-error' : '' ?>" placeholder="Current Password" required>
                        <?php if (isset($profile_errors['current_password'])): ?><span class="profile-field-error"><?= h($profile_errors['current_password']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="<?= isset($profile_errors['new_password']) ? 'profile-input-error' : '' ?>" placeholder="New Password" required>
                        <?php if (isset($profile_errors['new_password'])): ?><span class="profile-field-error"><?= h($profile_errors['new_password']) ?></span><?php endif; ?>
                    </div>
                    <?= csrf_field() ?>
                    <button type="submit" name="update_password">Update Password</button>
                </form>
            </div>

            <!-- Edit Details Card -->
            <div class="profile-card profile-card-full">
                <div class="card-title">
                    <i class="fas fa-user-edit"></i> Edit Details
                </div>

                <form method="POST" novalidate>
                    <?php if ($address_success): ?>
                        <div class="profile-alert profile-alert-success">✅ <?= h($address_success) ?></div>
                    <?php elseif (!empty($address_errors)): ?>
                        <div class="profile-alert profile-alert-error"><?= h($address_errors['_general'] ?? 'Please fix the highlighted fields below.') ?></div>
                    <?php endif; ?>

                    <div class="edit-grid">
                        <div class="field">
                            <label>First Name</label>
                            <input type="text" name="firstname" class="<?= isset($address_errors['firstname']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_firstname']); ?>" required>
                            <?php if (isset($address_errors['firstname'])): ?><span class="profile-field-error"><?= h($address_errors['firstname']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>Last Name</label>
                            <input type="text" name="lastname" class="<?= isset($address_errors['lastname']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_lastname']); ?>" required>
                            <?php if (isset($address_errors['lastname'])): ?><span class="profile-field-error"><?= h($address_errors['lastname']) ?></span><?php endif; ?>
                        </div>
                    </div>

                    <div class="field">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="<?= isset($address_errors['phone']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_phone']); ?>" placeholder="+92-300-1234567" required>
                        <?php if (isset($address_errors['phone'])): ?><span class="profile-field-error"><?= h($address_errors['phone']) ?></span><?php endif; ?>
                    </div>

                    <div class="edit-grid">
                        <div class="field">
                            <label>Address</label>
                            <input type="text" name="user_address" class="<?= isset($address_errors['user_address']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_address']); ?>" placeholder="House / Flat No">
                            <?php if (isset($address_errors['user_address'])): ?><span class="profile-field-error"><?= h($address_errors['user_address']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>City</label>
                            <input type="text" name="user_city" class="<?= isset($address_errors['user_city']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_city']); ?>" placeholder="City">
                            <?php if (isset($address_errors['user_city'])): ?><span class="profile-field-error"><?= h($address_errors['user_city']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>State</label>
                            <input type="text" name="user_state" class="<?= isset($address_errors['user_state']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_state']); ?>" placeholder="State">
                            <?php if (isset($address_errors['user_state'])): ?><span class="profile-field-error"><?= h($address_errors['user_state']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>ZIP Code</label>
                            <input type="text" name="user_zip" class="<?= isset($address_errors['user_zip']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_zip']); ?>" placeholder="ZIP / Postal Code">
                            <?php if (isset($address_errors['user_zip'])): ?><span class="profile-field-error"><?= h($address_errors['user_zip']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>Country</label>
                            <input type="text" name="user_country" class="<?= isset($address_errors['user_country']) ? 'profile-input-error' : '' ?>" value="<?= h($user['user_country']); ?>" placeholder="Country">
                            <?php if (isset($address_errors['user_country'])): ?><span class="profile-field-error"><?= h($address_errors['user_country']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>Default Email</label>
                            <input type="email" value="<?= h($user['user_email']); ?>" disabled title="Email is used to sign in and cannot be changed here">
                            <small style="color:var(--color-text-light);font-size:.75rem;">Email is your sign-in ID and can't be changed from here.</small>
                        </div>
                    </div>

                    <?= csrf_field() ?>
                    <button type="submit" name="update_profile">Save Details</button>
                </form>
            </div>

        </div>
    </div>

    <?php include "../includes/footer.php"; ?>

</body>
</html>