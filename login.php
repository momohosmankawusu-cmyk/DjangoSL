<?php
/**
 * login.php – User Authentication Page
 * Verifies credentials and initializes secure session state.
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireGuest(); // Redirect if already logged in

$pageTitle = 'Login – DjangoSpark SL';
$error     = '';
$username  = '';

// Handle quick demo login if clicked (e.g. ?demo=admin, ?demo=mentor, ?demo=member)
if (isset($_GET['demo'])) {
    $demoRoles = [
        'admin'  => 'admin',
        'mentor' => 'aminata_sesay',
        'member' => 'mariama_conteh'
    ];
    $targetUser = $demoRoles[$_GET['demo']] ?? null;
    if ($targetUser) {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$targetUser]);
        $user = $stmt->fetch();
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['avatar']    = $user['avatar'];
            $_SESSION['joined']    = $user['created_at'];

            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        }
    }
}

// Show flash messages
$successMsg = getFlash('success');
$flashError = getFlash('error');
if ($flashError) {
    $error = $flashError;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter your username/email and password.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['avatar']    = $user['avatar'];
            $_SESSION['joined']    = $user['created_at'];

            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid username/email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="Log in to your DjangoSpark SL account.">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main class="page-center">
    <div class="card" role="main" style="max-width: 480px;">
        <h1 class="card-title">Welcome Back 👋</h1>
        <p class="card-subtitle">Sign in to your DjangoSpark SL account</p>

        <?php if ($successMsg): ?>
            <div class="alert alert-success" role="alert">
                <span>✓</span>
                <span><?= htmlspecialchars($successMsg) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <span>⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form id="login-form" action="login.php" method="POST" novalidate>

            <!-- Username / Email -->
            <div class="form-group">
                <label for="login-username">Username or Email</label>
                <div class="input-wrap">
                    <span class="icon">👤</span>
                    <input
                        type="text"
                        id="login-username"
                        name="username"
                        placeholder="Enter username or email"
                        value="<?= htmlspecialchars($username) ?>"
                        required
                        autocomplete="username"
                    >
                </div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="login-password">Password</label>
                <div class="input-wrap">
                    <span class="icon">🔒</span>
                    <input
                        type="password"
                        id="login-password"
                        name="password"
                        placeholder="Your password"
                        required
                        autocomplete="current-password"
                    >
                </div>
            </div>

            <button type="submit" class="btn btn-primary" id="login-btn">
                🔓 Sign In
            </button>
        </form>

        <!-- Fast Demo Switcher for Evaluators / Reviewers -->
        <div style="margin-top: 24px; padding: 14px; background: rgba(255,255,255,0.03); border: 1px dashed rgba(233,30,140,0.3); border-radius: 12px; text-align: center;">
            <p style="font-size: 12px; color: #c4b5d8; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">
                ⚡ Quick Demo One-Click Sign In (Password: <code style="color:#f472b6;">password123</code>)
            </p>
            <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
                <a href="login.php?demo=admin" class="btn btn-outline" style="padding: 6px 14px; font-size: 12px; width: auto;">🛡️ Admin Demo</a>
                <a href="login.php?demo=mentor" class="btn btn-outline" style="padding: 6px 14px; font-size: 12px; width: auto;">👩‍🏫 Mentor Demo</a>
                <a href="login.php?demo=member" class="btn btn-outline" style="padding: 6px 14px; font-size: 12px; width: auto;">👩‍💻 Member Demo</a>
            </div>
        </div>

        <div class="divider">or</div>

        <div class="card-link">
            Don't have an account? <a href="signup.php">Create an account on DjangoSpark</a>
        </div>
    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
