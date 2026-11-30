<?php
/**
 * Session helper — include at top of every protected page.
 */

if (session_status() === PHP_SESSION_NONE) {
    $currentSavePath = session_save_path();
    if (empty($currentSavePath) || !is_writable($currentSavePath)) {
        $sessDir = __DIR__ . '/../data/sessions';
        if (!is_dir($sessDir)) {
            mkdir($sessDir, 0755, true);
        }
        session_save_path($sessDir);
    }
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash']['error'] = 'Please log in to access this page.';
        header('Location: login.php');
        exit;
    }
}

function requireGuest(): void {
    if (isLoggedIn()) {
        header('Location: dashboard.php');
        exit;
    }
}

function isAdmin(): bool {
    return isLoggedIn() && (($_SESSION['role'] ?? '') === 'admin');
}

function isMentor(): bool {
    return isLoggedIn() && (in_array($_SESSION['role'] ?? '', ['mentor', 'admin']));
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        $_SESSION['flash']['error'] = 'Access denied. Administrator privileges required.';
        header('Location: dashboard.php');
        exit;
    }
}

function flashMessage(string $key, string $message): void {
    $_SESSION['flash'][$key] = $message;
}

function getFlash(string $key): string {
    $msg = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function hasFlash(string $key): bool {
    return !empty($_SESSION['flash'][$key]);
}
