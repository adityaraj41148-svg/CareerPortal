<?php
/**
 * Smart Student Career & Internship Management System
 * Logout Processor
 */

require_once __DIR__ . '/includes/functions.php';

// Capture role before destroying session
$was_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

setcookie('remember_token', '', time() - 3600, "/");

session_destroy();
session_start();

set_flash_message('success', 'You have been logged out successfully.');

if ($was_admin) {
    header("Location: admin/login.php");
} else {
    header("Location: login.php");
}
exit();
