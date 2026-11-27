<?php
/**
 * Smart Student Career & Internship Management System
 * Authentication & Role Authorization Guards
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Check if User is Logged In
 */
if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

/**
 * Get Currently Logged In User Data
 */
if (!function_exists('get_logged_user')) {
    function get_logged_user() {
        if (!is_logged_in()) {
            return null;
        }
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT u.*, 
            s.id as student_table_id, COALESCE(s.full_name, 'Student') as student_name, s.profile_photo, s.profile_image, s.profile_completion,
            a.id as admin_table_id, COALESCE(a.full_name, a.name, 'System Administrator') as admin_name, a.designation
            FROM users u 
            LEFT JOIN students s ON u.id = s.user_id 
            LEFT JOIN admins a ON u.id = a.user_id 
            WHERE u.id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }
}

/**
 * Check if logged user is Student
 */
if (!function_exists('is_student')) {
    function is_student() {
        return is_logged_in() && ($_SESSION['role'] ?? '') === 'student';
    }
}

/**
 * Check if logged user is Admin
 */
if (!function_exists('is_admin')) {
    function is_admin() {
        return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
    }
}

/**
 * Get relative Web Root path
 */
if (!function_exists('get_base_url')) {
    function get_base_url() {
        $script_path = $_SERVER['SCRIPT_NAME'] ?? '';
        if (strpos($script_path, '/student/') !== false || strpos($script_path, '/admin/') !== false || strpos($script_path, '/auth/') !== false) {
            return '../';
        }
        return './';
    }
}

/**
 * Enforce Authentication Guard
 */
if (!function_exists('require_login')) {
    function require_login() {
        if (!is_logged_in()) {
            if (function_exists('set_flash_message')) {
                set_flash_message('warning', 'Please login to access this page.');
            }
            header("Location: " . get_base_url() . "login.php");
            exit();
        }
    }
}

/**
 * Enforce Student Authorization Guard
 */
if (!function_exists('require_student')) {
    function require_student() {
        require_login();
        if (!is_student()) {
            if (function_exists('set_flash_message')) {
                set_flash_message('danger', 'Unauthorized access! Student area only.');
            }
            header("Location: " . get_base_url() . "index.php");
            exit();
        }
    }
}

/**
 * Enforce Admin Authorization Guard
 */
if (!function_exists('require_admin')) {
    function require_admin() {
        require_login();
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin' AND status = 'active' LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        if (!is_admin() || !$stmt->fetchColumn()) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            if (function_exists('set_flash_message')) {
                session_start();
                set_flash_message('warning', 'Your administrator session is invalid or inactive. Please sign in again.');
            }
            $base_url = get_base_url();
            header("Location: " . $base_url . "admin/login.php");
            exit();
        }
    }
}
