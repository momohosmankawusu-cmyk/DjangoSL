<?php
/**
 * profile.php – Member Profile View & Edit
 * Allows members to update details, upload an avatar, and view their activity stats.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireLogin();

$pageTitle = 'My Profile – DjangoSpark SL';
$userId    = $_SESSION['user_id'];
$db        = getDB();

$successMsg = getFlash('success');
$errors     = [];

// Fetch user data
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle Profile Details Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim(htmlspecialchars($_POST['full_name'] ?? ''));
    $email     = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $phone     = trim(htmlspecialchars($_POST['phone'] ?? ''));
    $bio       = trim(htmlspecialchars($_POST['bio'] ?? ''));
    $interests = trim(htmlspecialchars($_POST['interests'] ?? ''));

    if (empty($full_name)) {
        $errors[] = 'Full name cannot be empty.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }

    // Check email uniqueness if changed
    if (empty($errors) && $email !== $user['email']) {
        $chk = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$email, $userId]);
        if ($chk->fetch()) {
            $errors[] = 'This email is already in use by another member.';
        }
    }

    // Avatar upload handling
    $avatarPath = $user['avatar'];
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $file     = $_FILES['avatar'];
        $maxBytes = 2 * 1024 * 1024; // 2MB
        $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mime     = $finfo->file($file['tmp_name']);

        if ($file['size'] > $maxBytes) {
            $errors[] = 'Profile picture must be under 2MB.';
        } elseif (!in_array($mime, $allowed)) {
            $errors[] = 'Allowed formats: JPG, PNG, WEBP, GIF.';
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newFileName = 'avatar_' . $userId . '_' . time() . '.' . strtolower($ext);
            $destination = __DIR__ . '/uploads/avatars/' . $newFileName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $avatarPath = 'uploads/avatars/' . $newFileName;
                $_SESSION['avatar'] = $avatarPath;
            } else {
                $errors[] = 'Failed to upload image. Please try again.';
            }
        }
    }

    if (empty($errors)) {
        $updateStmt = $db->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, interests = ?, avatar = ? WHERE id = ?');
        $updateStmt->execute([$full_name, $email, $phone, $bio, $interests, $avatarPath, $userId]);

        $_SESSION['full_name'] = $full_name;
        $_SESSION['email']     = $email;

        flashMessage('success', 'Profile updated successfully!');
        header('Location: profile.php');
        exit;
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!password_verify($current_password, $user['password'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $errors[] = 'New passwords do not match.';
    } else {
        $newHash = password_hash($new_password, PASSWORD_DEFAULT);
        $pwdStmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $pwdStmt->execute([$newHash, $userId]);

        flashMessage('success', 'Your password has been changed securely.');
        header('Location: profile.php');
        exit;
    }
}

// Query user participation statistics
$eventCount    = (int) $db->query("SELECT COUNT(*) FROM event_registrations WHERE user_id = {$userId}")->fetchColumn();
$progressCount = (int) $db->query("SELECT COUNT(*) FROM user_progress WHERE user_id = {$userId}")->fetchColumn();
$topicCount    = (int) $db->query("SELECT COUNT(*) FROM forum_topics WHERE user_id = {$userId}")->fetchColumn();
$replyCount    = (int) $db->query("SELECT COUNT(*) FROM forum_replies WHERE user_id = {$userId}")->fetchColumn();

$initial = strtoupper(mb_substr($user['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main class="page-container">
    <div class="dashboard-wrap">

        <div class="page-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1>Member Profile 👩‍💻</h1>
                <p style="color: #c4b5d8;">Manage your personal details, avatar, and security settings</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline" style="width: auto;">← Back to Dashboard</a>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success" role="alert">
                <span>✓</span>
                <span><?= htmlspecialchars($successMsg) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <span>⚠️</span>
                <div><?= implode('<br>', $errors) ?></div>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">

            <!-- Left Column: Avatar & Summary Card -->
            <div class="card" style="text-align: center; height: fit-content;">
                <div style="margin: 0 auto 16px; width: 110px; height: 110px; border-radius: 50%; overflow: hidden; border: 3px solid #e91e8c; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #e91e8c, #8b5cf6);">
                    <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])): ?>
                        <img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <span style="font-size: 42px; font-weight: 700; color: #fff;"><?= $initial ?></span>
                    <?php endif; ?>
                </div>

                <h2 style="font-size: 20px; margin-bottom: 4px;"><?= htmlspecialchars($user['full_name']) ?></h2>
                <p style="color: #c4b5d8; font-size: 14px; margin-bottom: 12px;">@<?= htmlspecialchars($user['username']) ?></p>

                <span class="badge" style="background: rgba(233,30,140,0.2); border: 1px solid #e91e8c; color: #f472b6; padding: 4px 14px; border-radius: 50px; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em; font-weight: 700;">
                    <?= strtoupper(htmlspecialchars($user['role'])) ?>
                </span>

                <div style="margin-top: 24px; text-align: left; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 16px;">
                    <div class="info-row" style="font-size: 13px; padding: 8px 0;">
                        <span class="info-label">Member Since</span>
                        <span class="info-val"><?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                    </div>
                    <div class="info-row" style="font-size: 13px; padding: 8px 0;">
                        <span class="info-label">Events Enrolled</span>
                        <span class="info-val" style="color: #f472b6; font-weight: 600;"><?= $eventCount ?></span>
                    </div>
                    <div class="info-row" style="font-size: 13px; padding: 8px 0;">
                        <span class="info-label">Tutorials Finished</span>
                        <span class="info-val" style="color: #10b981; font-weight: 600;"><?= $progressCount ?></span>
                    </div>
                    <div class="info-row" style="font-size: 13px; padding: 8px 0;">
                        <span class="info-label">Community Posts</span>
                        <span class="info-val"><?= $topicCount + $replyCount ?></span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Profile Edit Form & Password Form -->
            <div style="display: flex; flex-direction: column; gap: 24px;">

                <!-- Edit Profile Form -->
                <div class="card">
                    <h2 style="font-size: 18px; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                        <span>✏️</span> Edit Personal Details
                    </h2>

                    <form action="profile.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="update_profile" value="1">

                        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="form-group">
                                <label for="full_name">Full Name *</label>
                                <div class="input-wrap">
                                    <span class="icon">👤</span>
                                    <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <div class="input-wrap">
                                    <span class="icon">✉️</span>
                                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="form-group">
                                <label for="phone">Phone / WhatsApp</label>
                                <div class="input-wrap">
                                    <span class="icon">📞</span>
                                    <input type="text" id="phone" name="phone" placeholder="+232 XX XXXXXX" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="interests">Interests & Tech Skills</label>
                                <div class="input-wrap">
                                    <span class="icon">💻</span>
                                    <input type="text" id="interests" name="interests" placeholder="e.g. Python, Django, APIs, HTML/CSS" value="<?= htmlspecialchars($user['interests'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="bio">Bio / About Me</label>
                            <textarea id="bio" name="bio" rows="3" class="custom-textarea" placeholder="Tell the community about yourself, your goals, or what you are learning..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="avatar">Upload Profile Picture (JPG, PNG, WEBP, max 2MB)</label>
                            <input type="file" id="avatar" name="avatar" accept="image/*" class="custom-file-input">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: auto; padding: 12px 28px;">
                            💾 Save Profile Changes
                        </button>
                    </form>
                </div>

                <!-- Change Password Form -->
                <div class="card">
                    <h2 style="font-size: 18px; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
                        <span>🔐</span> Change Password
                    </h2>

                    <form action="profile.php" method="POST">
                        <input type="hidden" name="change_password" value="1">

                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <div class="input-wrap">
                                <span class="icon">🔒</span>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                        </div>

                        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <div class="input-wrap">
                                    <span class="icon">🔑</span>
                                    <input type="password" id="new_password" name="new_password" placeholder="Min 6 characters" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <div class="input-wrap">
                                    <span class="icon">🔑</span>
                                    <input type="password" id="confirm_password" name="confirm_password" required>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-outline" style="width: auto; padding: 10px 24px;">
                            Update Password
                        </button>
                    </form>
                </div>

            </div>

        </div>

    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
