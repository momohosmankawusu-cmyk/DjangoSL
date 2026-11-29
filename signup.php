<?php
/**
 * signup.php – User Registration Page
 * Handles form display and POST processing for DjangoSpark SL.
 * Passwords are stored as bcrypt hashes (PASSWORD_DEFAULT).
 */

require_once 'config/session.php';
require_once 'config/database.php';

requireGuest(); // Redirect to dashboard if already logged in

$pageTitle = 'Sign Up – DjangoSpark SL';
$errors    = [];
$formData  = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'role'      => 'member',
    'interests' => '',
    'bio'       => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitise inputs
    $full_name = trim(htmlspecialchars($_POST['full_name'] ?? ''));
    $username  = trim(htmlspecialchars($_POST['username']  ?? ''));
    $email     = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $role      = in_array($_POST['role'] ?? '', ['member', 'mentor']) ? $_POST['role'] : 'member';
    $interests = trim(htmlspecialchars($_POST['interests'] ?? ''));
    $bio       = trim(htmlspecialchars($_POST['bio'] ?? ''));
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm']  ?? '';

    $formData = compact('full_name', 'username', 'email', 'role', 'interests', 'bio');

    // ── Validation ──────────────────────────────────────────────────────────
    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    // ── Database checks ─────────────────────────────────────────────────────
    if (empty($errors)) {
        $db = getDB();

        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Username or email is already registered.';
        }
    }

    // ── Insert user ─────────────────────────────────────────────────────────
    if (empty($errors)) {
        $db   = getDB();
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare(
            'INSERT INTO users (full_name, username, email, password, role, interests, bio) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$full_name, $username, $email, $hash, $role, $interests, $bio]);

        flashMessage('success', 'Account created successfully! You can now log into DjangoSpark SL.');
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <meta name="description" content="Create your DjangoSpark SL account and join the Django Girls Sierra Leone community.">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require_once 'partials/header.php'; ?>

<main class="page-center">
    <div class="card" role="main" style="max-width: 580px;">
        <h1 class="card-title">Join DjangoSpark SL ✨</h1>
        <p class="card-subtitle">Ignite your coding journey with workshops, tutorials, and mentors</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <span>⚠️</span>
                <div><?= implode('<br>', $errors) ?></div>
            </div>
        <?php endif; ?>

        <form id="signup-form" action="signup.php" method="POST" novalidate>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <!-- Full Name -->
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <div class="input-wrap">
                        <span class="icon">👤</span>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            placeholder="e.g. Aminata Conteh"
                            value="<?= htmlspecialchars($formData['full_name']) ?>"
                            required
                            autocomplete="name"
                        >
                    </div>
                </div>

                <!-- Username -->
                <div class="form-group">
                    <label for="username">Username *</label>
                    <div class="input-wrap">
                        <span class="icon">@</span>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="aminata_dev"
                            value="<?= htmlspecialchars($formData['username']) ?>"
                            required
                            autocomplete="username"
                        >
                    </div>
                </div>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label for="email">Email Address *</label>
                <div class="input-wrap">
                    <span class="icon">✉️</span>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="<?= htmlspecialchars($formData['email']) ?>"
                        required
                        autocomplete="email"
                    >
                </div>
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <!-- Role -->
                <div class="form-group">
                    <label for="role">I am joining as *</label>
                    <div class="input-wrap">
                        <span class="icon">🏷️</span>
                        <select id="role" name="role" class="custom-select" required>
                            <option value="member" <?= $formData['role'] === 'member' ? 'selected' : '' ?>>Member / Student</option>
                            <option value="mentor" <?= $formData['role'] === 'mentor' ? 'selected' : '' ?>>Technical Mentor</option>
                        </select>
                    </div>
                </div>

                <!-- Technical Interests -->
                <div class="form-group">
                    <label for="interests">Primary Interest</label>
                    <div class="input-wrap">
                        <span class="icon">💡</span>
                        <input
                            type="text"
                            id="interests"
                            name="interests"
                            placeholder="e.g. Python, Web, APIs"
                            value="<?= htmlspecialchars($formData['interests']) ?>"
                        >
                    </div>
                </div>
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <!-- Password -->
                <div class="form-group">
                    <label for="password">Password *</label>
                    <div class="input-wrap">
                        <span class="icon">🔒</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Min 6 characters"
                            required
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="confirm">Confirm Password *</label>
                    <div class="input-wrap">
                        <span class="icon">🔑</span>
                        <input
                            type="password"
                            id="confirm"
                            name="confirm"
                            placeholder="Repeat password"
                            required
                            autocomplete="new-password"
                        >
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" id="signup-btn" style="margin-top: 10px;">
                🌟 Complete Registration
            </button>
        </form>

        <div class="divider">or</div>

        <div class="card-link">
            Already have an account? <a href="login.php">Sign in here</a>
        </div>
    </div>
</main>

<?php require_once 'partials/footer.php'; ?>
