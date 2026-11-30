<?php
/**
 * Shared header partial — included by every page.
 * $pageTitle must be set before including this file.
 */

require_once __DIR__ . '/../config/session.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'DjangoSpark SL – Empowering Women in Tech') ?></title>
    <meta name="description" content="DjangoSpark SL – An empowering web platform for Django Girls Sierra Leone featuring coding workshops, tutorials, and mentorship.">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="site-header" role="banner">
    <a href="index.php" class="logo" aria-label="DjangoSpark SL Home">
        <img src="assets/django_girls_logo.jpg" alt="DjangoSpark SL Logo">
        <span class="logo-text">DjangoSpark <span class="flag-badge">SL</span></span>
    </a>

    <nav class="header-nav" aria-label="Site navigation">
        <a href="index.php">Home</a>
        <a href="events.php">Events</a>
        <a href="resources.php">Resources</a>
        <a href="projects.php">Projects</a>
        <a href="community.php">Community</a>
        <a href="members.php">Members</a>

        <?php if (isLoggedIn()): ?>
            <a href="mentorship.php">Mentorship</a>
            <a href="dashboard.php" style="font-weight: 600; color: #f472b6;">Dashboard</a>

            <?php if (isAdmin()): ?>
                <a href="admin.php" class="btn-nav" style="background: rgba(245,158,11,0.2); border: 1px solid #f59e0b; color: #fbbf24;">
                    🛡️ Admin Panel
                </a>
            <?php endif; ?>

            <a href="profile.php" style="display: inline-flex; align-items: center; gap: 6px;">
                <span>👤</span>
                <span><?= htmlspecialchars($_SESSION['username'] ?? 'Profile') ?></span>
            </a>

            <a href="logout.php" class="btn-nav" style="background: rgba(239,68,68,0.2); border-color: #ef4444; color: #f87171;">
                Logout
            </a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="signup.php" class="btn-nav">Sign Up</a>
        <?php endif; ?>
    </nav>
</header>
