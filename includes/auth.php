<?php
/**
 * Session & Authentication Helpers
 * Workforce Management Solution
 *
 * Two separate session roles are supported in the same session:
 *   $_SESSION['role'] = 'admin' OR 'user'
 * Admin pages call require_admin(), user pages call require_user_login().
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['role']) && (isset($_SESSION['admin_id']) || isset($_SESSION['user_id']));
}

function require_admin_login() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: ../login.php");
        exit();
    }
}

function require_user_login() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
        header("Location: ../login.php");
        exit();
    }
}

function current_admin_id() {
    return $_SESSION['admin_id'] ?? null;
}

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function e($value) {
    // Safely print values into HTML and prevent XSS
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>
