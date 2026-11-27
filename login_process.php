<?php
/**
 * Smart Student Career & Internship Management System
 * Backend Authentication & Session Processor
 */

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit();
}

verify_csrf_token();

$email    = clean_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

$is_admin_request = (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'admin') !== false);
$fallback_login = $is_admin_request ? "../admin/login.php" : "../login.php";

if (empty($email) || empty($password)) {
    set_flash_message('danger', 'Please enter both email address and password.');
    header("Location: " . $fallback_login);
    exit();
}

$pdo = getDBConnection();

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] !== 'active') {
            set_flash_message('danger', 'Your account has been deactivated. Please contact administrator.');
            header("Location: " . ($user['role'] === 'admin' ? "../admin/login.php" : "../login.php"));
            exit();
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];

        if ($remember) {
            $token = bin2hex(random_bytes(16));
            setcookie('remember_token', $token, time() + (86400 * 30), "/", "", false, true);
        }

        if ($user['role'] === 'admin') {
            set_flash_message('success', 'Welcome back, Administrator!');
            header("Location: ../admin.php");
        } else {
            set_flash_message('success', 'Welcome back to your career portal!');
            header("Location: ../student/dashboard.php");
        }
        exit();
    } else {
        set_flash_message('danger', 'Invalid email address or password.');
        header("Location: " . $fallback_login);
        exit();
    }
} catch (Exception $e) {
    set_flash_message('danger', 'System error during login authentication.');
    header("Location: " . $fallback_login);
    exit();
}
