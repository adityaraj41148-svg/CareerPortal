<?php
/**
 * Smart Student Career & Internship Management System
 * Global Utility Functions & Helper Methods
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

/**
 * Sanitize User Input to prevent XSS attacks
 */
if (!function_exists('clean_input')) {
    function clean_input($data) {
        if (is_array($data)) {
            return array_map('clean_input', $data);
        }
        $data = trim((string)$data);
        $data = stripslashes($data);
        return $data;
    }
}

if (!function_exists('sanitize')) {
    function sanitize($data) {
        return clean_input($data);
    }
}

/**
 * Safe Redirect Helper
 */
if (!function_exists('redirect')) {
    function redirect($url) {
        header("Location: " . $url);
        exit();
    }
}

/**
 * Format Date String
 */
if (!function_exists('format_date')) {
    function format_date($datetime, $format = 'M d, Y') {
        if (empty($datetime)) return 'N/A';
        return date($format, strtotime($datetime));
    }
}

/**
 * Generate CSRF Token for Forms
 */
if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

/**
 * Render Hidden CSRF Input Tag
 */
if (!function_exists('csrf_field')) {
    function csrf_field() {
        $token = generate_csrf_token();
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}

/**
 * Verify CSRF Token from POST Request
 */
if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
                set_flash_message('danger', 'Invalid security token (CSRF). Please try again.');
                header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
                exit();
            }
        }
    }
}

/**
 * Set Flash Message in Session
 */
if (!function_exists('set_flash_message')) {
    function set_flash_message($type, $message) {
        $_SESSION['flash_message'] = [
            'type' => $type, // success, danger, warning, info
            'text' => $message
        ];
    }
}

/**
 * Render & Clear Flash Message
 */
if (!function_exists('display_flash_message')) {
    function display_flash_message() {
        if (isset($_SESSION['flash_message'])) {
            $msg = $_SESSION['flash_message'];
            $icon = 'info-circle';
            if ($msg['type'] === 'success') $icon = 'check-circle';
            if ($msg['type'] === 'danger') $icon = 'exclamation-circle';
            if ($msg['type'] === 'warning') $icon = 'exclamation-triangle';

            echo '
            <div class="alert alert-' . htmlspecialchars($msg['type']) . ' alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-' . $icon . ' me-2"></i>' . htmlspecialchars($msg['text']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
            unset($_SESSION['flash_message']);
        }
    }
}

/**
 * Recalculate Student Profile Completion Percentage
 */
if (!function_exists('update_profile_completion')) {
    function update_profile_completion($student_id) {
        $pdo = getDBConnection();
        
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if (!$student) return 0;
        
        $stmt_skills = $pdo->prepare("SELECT COUNT(*) FROM student_skills WHERE student_id = ?");
        $stmt_skills->execute([$student_id]);
        $skills_count = $stmt_skills->fetchColumn();
        
        $points = 0;
        if (!empty($student['full_name'])) $points += 10;
        if (!empty($student['phone'])) $points += 10;
        if (!empty($student['college_name']) || !empty($student['college'])) $points += 10;
        if (!empty($student['course'])) $points += 10;
        if (!empty($student['city'])) $points += 10;
        if (!empty($student['career_objective']) || !empty($student['bio'])) $points += 15;
        if (!empty($student['resume_file']) || !empty($student['resume'])) $points += 15;
        if (!empty($student['education'])) $points += 10;
        if ($skills_count > 0) $points += 10;
        
        $completion = min(100, $points);
        
        $update = $pdo->prepare("UPDATE students SET profile_completion = ? WHERE id = ?");
        $update->execute([$completion, $student_id]);
        
        return $completion;
    }
}

/**
 * Create Notification for User
 */
if (!function_exists('create_notification')) {
    function create_notification($user_id, $title, $message, $type = 'info') {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)");
        return $stmt->execute([$user_id, $title, $message, $type]);
    }
}

if (!function_exists('log_activity')) {
    function log_activity($action, $entity_type, $entity_id, $description, $actor_user_id = null, $actor_name = null) {
        $pdo = getDBConnection();
        $actor_user_id = $actor_user_id ?? ($_SESSION['user_id'] ?? null);
        $actor_name = $actor_name ?? ($_SESSION['email'] ?? 'System');
        $stmt = $pdo->prepare(
            "INSERT INTO admin_activity_logs (actor_user_id, actor_name, action, entity_type, entity_id, description)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$actor_user_id, $actor_name, $action, $entity_type, $entity_id, $description]);
    }
}

/**
 * Get Unread Notification Count
 */
if (!function_exists('get_unread_notifications_count')) {
    function get_unread_notifications_count($user_id) {
        if (!$user_id) return 0;
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    }
}

/**
 * HTML Status Badge Formatter for Applications
 */
if (!function_exists('get_status_badge')) {
    function get_status_badge($status) {
        switch ($status) {
            case 'Pending':
                return '<span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="fas fa-clock me-1"></i> Pending</span>';
            case 'Applied':
                return '<span class="badge bg-primary px-3 py-2 rounded-pill"><i class="fas fa-paper-plane me-1"></i> Applied</span>';
            case 'Under Review':
                return '<span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="fas fa-search me-1"></i> Under Review</span>';
            case 'Shortlisted':
                return '<span class="badge bg-info text-dark px-3 py-2 rounded-pill"><i class="fas fa-star me-1"></i> Shortlisted</span>';
            case 'Accepted':
                return '<span class="badge bg-success px-3 py-2 rounded-pill"><i class="fas fa-check-circle me-1"></i> Accepted</span>';
            case 'Rejected':
                return '<span class="badge bg-danger px-3 py-2 rounded-pill"><i class="fas fa-times-circle me-1"></i> Rejected</span>';
            default:
                return '<span class="badge bg-secondary px-3 py-2 rounded-pill">' . htmlspecialchars($status) . '</span>';
        }
    }
}

if (!function_exists('get_application_status_badge')) {
    function get_application_status_badge($status) {
        return get_status_badge($status);
    }
}

/**
 * HTML Badge Formatter for Internship Work Type
 */
if (!function_exists('get_work_type_badge')) {
    function get_work_type_badge($work_type) {
        switch ($work_type) {
            case 'Work from Home':
                return '<span class="badge bg-soft-info text-info border border-info px-2 py-1"><i class="fas fa-laptop-house me-1"></i> Remote / WFH</span>';
            case 'In-Office':
                return '<span class="badge bg-soft-primary text-primary border border-primary px-2 py-1"><i class="fas fa-building me-1"></i> In-Office</span>';
            case 'Hybrid':
                return '<span class="badge bg-soft-purple text-purple border border-purple px-2 py-1"><i class="fas fa-network-wired me-1"></i> Hybrid</span>';
            default:
                return '<span class="badge bg-light text-dark px-2 py-1">' . htmlspecialchars($work_type) . '</span>';
        }
    }
}

/**
 * Time Elapsed String (e.g. 2 days ago)
 */
if (!function_exists('time_elapsed_string')) {
    function time_elapsed_string($datetime, $full = false) {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        $diff->w = floor($diff->d / 7);
        $diff->d -= $diff->w * 7;

        $string = array(
            'y' => 'year',
            'm' => 'month',
            'w' => 'week',
            'd' => 'day',
            'h' => 'hour',
            'i' => 'minute',
            's' => 'second',
        );
        foreach ($string as $k => &$v) {
            if ($diff->$k) {
                $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
            } else {
                unset($string[$k]);
            }
        }

        if (!$full) $string = array_slice($string, 0, 1);
        return $string ? implode(', ', $string) . ' ago' : 'just now';
    }
}
