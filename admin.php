<?php
/**
 * Smart Student Career & Internship Management System
 * Admin Panel Entry & Control Dashboard (admin.php)
 * Main Entry Point: http://localhost/project/admin.php
 */

// Include Core Database, Functions & Auth Modules
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();

$pdo = getDBConnection();
$page = $_GET['page'] ?? 'dashboard';
$page = preg_replace('/[^a-z_]/', '', strtolower($page));
if (!in_array($page, ['dashboard', 'internships', 'applications', 'students', 'notifications', 'settings'], true)) {
    $page = 'dashboard';
}

// CSV Export Handler
if ($page === 'students' && isset($_GET['export']) && $_GET['export'] === 'csv') {
    $search_csv = trim($_GET['search'] ?? '');
    $course_csv = trim($_GET['course'] ?? '');
    $date_from_csv = trim($_GET['date_from'] ?? '');
    $date_to_csv = trim($_GET['date_to'] ?? '');
    $status_csv = trim($_GET['account_status'] ?? '');
    $sql_csv = "SELECT s.id, s.full_name, u.email, s.phone, COALESCE(s.college_name, s.college) as college_name, s.course, s.semester, s.city, u.status as account_status, s.profile_completion, u.created_at as registered_at
                FROM students s JOIN users u ON s.user_id = u.id";
    $csv_where = ["u.role = 'student'"];
    $params_csv = [];
    if (!empty($search_csv)) {
        $csv_where[] = "(s.full_name LIKE ? OR u.email LIKE ? OR s.phone LIKE ? OR CAST(s.id AS CHAR) = ?)";
        $term_csv = "%" . $search_csv . "%";
        $params_csv = [$term_csv, $term_csv, $term_csv, $search_csv];
    }
    if ($course_csv !== '') {
        $csv_where[] = "s.course = ?";
        $params_csv[] = $course_csv;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from_csv)) {
        $csv_where[] = "DATE(u.created_at) >= ?";
        $params_csv[] = $date_from_csv;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to_csv)) {
        $csv_where[] = "DATE(u.created_at) <= ?";
        $params_csv[] = $date_to_csv;
    }
    if (in_array($status_csv, ['active', 'inactive'], true)) {
        $csv_where[] = "u.status = ?";
        $params_csv[] = $status_csv;
    }
    $sql_csv .= " WHERE " . implode(' AND ', $csv_where) . " ORDER BY u.created_at DESC, s.id DESC";
    $stmt_csv = $pdo->prepare($sql_csv);
    $stmt_csv->execute($params_csv);
    $rows_csv = $stmt_csv->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="students_export_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student ID', 'Full Name', 'Email', 'Phone', 'College', 'Course', 'Semester', 'City', 'Status', 'Profile %', 'Registered At']);
    foreach ($rows_csv as $row_csv) {
        fputcsv($out, [
            $row_csv['id'],
            $row_csv['full_name'],
            $row_csv['email'],
            $row_csv['phone'],
            $row_csv['college_name'],
            $row_csv['course'],
            $row_csv['semester'],
            $row_csv['city'],
            $row_csv['account_status'],
            $row_csv['profile_completion'] . '%',
            $row_csv['registered_at'],
        ]);
    }
    fclose($out);
    exit();
}

// ----------------------------------------------------
// POST ACTION HANDLERS (Internships, Applications, Students, Settings)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf_token();
    $action = $_POST['action'];

    if ($action === 'add_internship' || $action === 'edit_internship') {
        $company_name    = clean_input($_POST['company_name'] ?? '');
        $category        = clean_input($_POST['category'] ?? 'General');
        $title           = clean_input($_POST['title'] ?? '');
        $description     = clean_input($_POST['description'] ?? '');
        $location        = clean_input($_POST['location'] ?? '');
        $work_type       = clean_input($_POST['work_type'] ?? 'In-Office');
        $duration        = clean_input($_POST['duration'] ?? '');
        $stipend         = clean_input($_POST['stipend'] ?? '');
        $required_skills = clean_input($_POST['required_skills'] ?? '');
        $eligibility     = clean_input($_POST['eligibility'] ?? '');
        $raw_deadline    = clean_input($_POST['deadline'] ?? '');
        $status          = clean_input($_POST['status'] ?? 'Active');

        $date_value = DateTime::createFromFormat('Y-m-d', $raw_deadline);
        $deadline = $date_value && $date_value->format('Y-m-d') === $raw_deadline ? $raw_deadline : '';
        $allowed_work_types = ['Work from Home', 'In-Office', 'Hybrid'];
        $allowed_internship_statuses = ['Active', 'Closed'];

        if ($company_name === '' || $category === '' || $title === '' || $description === '' || $location === '' ||
            $duration === '' || $stipend === '' || $required_skills === '' || $deadline === '' ||
            !in_array($work_type, $allowed_work_types, true) ||
            !in_array($status, $allowed_internship_statuses, true)) {
            set_flash_message('danger', 'Please complete all required internship fields using valid work type, status, and deadline values.');
            header("Location: admin.php?page=internships");
            exit();
        }

        if ($action === 'add_internship') {
            $stmt = $pdo->prepare("INSERT INTO internships (company_name, category, title, description, location, work_type, duration, stipend, required_skills, eligibility, deadline, application_deadline, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$company_name, $category, $title, $description, $location, $work_type, $duration, $stipend, $required_skills, $eligibility, $deadline, $deadline, $status]);
            log_activity('Created internship', 'internship', $pdo->lastInsertId(), $title . ' at ' . $company_name);
            set_flash_message('success', 'New internship posting created successfully!');
        } elseif ($action === 'edit_internship') {
            $internship_id = intval($_POST['internship_id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE internships SET company_name = ?, category = ?, title = ?, description = ?, location = ?, work_type = ?, duration = ?, stipend = ?, required_skills = ?, eligibility = ?, deadline = ?, application_deadline = ?, status = ? WHERE id = ?");
            $stmt->execute([$company_name, $category, $title, $description, $location, $work_type, $duration, $stipend, $required_skills, $eligibility, $deadline, $deadline, $status, $internship_id]);
            if ($stmt->rowCount() || $pdo->query("SELECT COUNT(*) FROM internships WHERE id = " . $internship_id)->fetchColumn()) {
                log_activity('Updated internship', 'internship', $internship_id, $title . ' at ' . $company_name);
                set_flash_message('success', 'Internship posting updated successfully!');
            } else {
                set_flash_message('warning', 'The internship could not be found.');
            }
        }
        header("Location: admin.php?page=internships");
        exit();

    } elseif ($action === 'delete_internship') {
        $internship_id = intval($_POST['internship_id'] ?? 0);
        $stmt_del = $pdo->prepare("SELECT title, company_name FROM internships WHERE id = ?");
        $stmt_del->execute([$internship_id]);
        $deleted_internship = $stmt_del->fetch();
        $stmt_del = $pdo->prepare("DELETE FROM internships WHERE id = ?");
        $stmt_del->execute([$internship_id]);
        if ($stmt_del->rowCount() && $deleted_internship) {
            log_activity('Deleted internship', 'internship', $internship_id, $deleted_internship['title'] . ' at ' . $deleted_internship['company_name']);
            set_flash_message('success', 'Internship posting and its linked applications were deleted.');
        } else {
            set_flash_message('warning', 'The internship could not be found.');
        }
        header("Location: admin.php?page=internships");
        exit();

    } elseif ($action === 'toggle_internship_status') {
        $internship_id = intval($_POST['internship_id'] ?? 0);
        $stmt_toggle = $pdo->prepare("UPDATE internships SET status = IF(status = 'Active', 'Closed', 'Active') WHERE id = ?");
        $stmt_toggle->execute([$internship_id]);
        if ($stmt_toggle->rowCount()) {
            $stmt_status = $pdo->prepare("SELECT title, status FROM internships WHERE id = ?");
            $stmt_status->execute([$internship_id]);
            $changed = $stmt_status->fetch();
            log_activity('Changed internship status', 'internship', $internship_id, $changed['title'] . ' is now ' . $changed['status']);
            set_flash_message('success', 'Internship status changed to ' . $changed['status'] . '.');
        } else {
            set_flash_message('warning', 'The internship could not be found.');
        }
        header("Location: admin.php?page=internships");
        exit();

    } elseif ($action === 'update_application_status') {
        $application_id = intval($_POST['application_id'] ?? 0);
        $new_status     = clean_input($_POST['status'] ?? '');
        $admin_remarks  = clean_input($_POST['admin_remarks'] ?? '');
        $valid_application_statuses = ['Pending', 'Applied', 'Under Review', 'Shortlisted', 'Accepted', 'Rejected'];

        if ($application_id > 0 && in_array($new_status, $valid_application_statuses, true)) {
            $stmt_app = $pdo->prepare("SELECT a.*, s.user_id as student_user_id, s.full_name, i.title as internship_title, i.company_name 
                FROM applications a 
                JOIN students s ON a.student_id = s.id 
                JOIN internships i ON a.internship_id = i.id 
                WHERE a.id = ? LIMIT 1");
            $stmt_app->execute([$application_id]);
            $app_data = $stmt_app->fetch();

            if ($app_data) {
                try {
                    $pdo->beginTransaction();
                    $stmt_up = $pdo->prepare("UPDATE applications SET status = ?, admin_remarks = ? WHERE id = ?");
                    $stmt_up->execute([$new_status, $admin_remarks, $application_id]);
                    $notif_type = ($new_status === 'Accepted') ? 'success' : (($new_status === 'Rejected') ? 'danger' : 'info');
                    $notif_title = "Application Status Updated: " . $new_status;
                    $notif_msg = "Your application for " . $app_data['internship_title'] . " at " . $app_data['company_name'] . " has been updated to '" . $new_status . "'.";
                    if ($admin_remarks !== '') {
                        $notif_msg .= " Remarks: " . $admin_remarks;
                    }
                    create_notification($app_data['student_user_id'], $notif_title, $notif_msg, $notif_type);
                    log_activity('Updated application status', 'application', $application_id, $app_data['full_name'] . ' / ' . $app_data['internship_title'] . ': ' . $new_status);
                    $pdo->commit();
                    set_flash_message('success', 'Application status updated and notification sent to ' . $app_data['full_name'] . '.');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Admin application status update failed: ' . $e->getMessage());
                    set_flash_message('danger', 'The application status could not be saved. Please try again.');
                }
            } else {
                set_flash_message('warning', 'The application could not be found.');
            }
        } else {
            set_flash_message('danger', 'Please select a valid application status.');
        }
        header("Location: admin.php?page=applications");
        exit();

    } elseif ($action === 'edit_student') {
        $student_id = intval($_POST['student_id'] ?? 0);
        $full_name = clean_input($_POST['full_name'] ?? '');
        $email = clean_input($_POST['email'] ?? '');
        $phone = clean_input($_POST['phone'] ?? '');
        $college_name = clean_input($_POST['college_name'] ?? '');
        $course = clean_input($_POST['course'] ?? '');
        $semester = clean_input($_POST['semester'] ?? '');
        $city = clean_input($_POST['city'] ?? '');

        if ($student_id <= 0 || $full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash_message('danger', 'Enter a student name and a valid email address.');
        } else {
            try {
                $pdo->beginTransaction();
                $stmt_student = $pdo->prepare("SELECT user_id FROM students WHERE id = ?");
                $stmt_student->execute([$student_id]);
                $student_user_id = $stmt_student->fetchColumn();
                if (!$student_user_id) {
                    throw new RuntimeException('Student record was not found.');
                }
                $stmt_user = $pdo->prepare("UPDATE users SET name = ?, email = ? WHERE id = ? AND role = 'student'");
                $stmt_user->execute([$full_name, $email, $student_user_id]);
                $stmt_student = $pdo->prepare("UPDATE students SET full_name = ?, phone = ?, college_name = ?, college = ?, course = ?, semester = ?, city = ? WHERE id = ?");
                $stmt_student->execute([$full_name, $phone, $college_name, $college_name, $course, $semester, $city, $student_id]);
                log_activity('Edited student profile', 'student', $student_id, $full_name . ' (' . $email . ')');
                $pdo->commit();
                set_flash_message('success', 'Student details updated successfully.');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Admin student update failed: ' . $e->getMessage());
                set_flash_message('danger', 'Student details could not be saved. Verify that the email address is not already in use.');
            }
        }
        header("Location: admin.php?page=students");
        exit();

    } elseif ($action === 'delete_student') {
        $target_user_id = intval($_POST['user_id'] ?? 0);
        if ($target_user_id > 0) {
            try {
                $stmt_student = $pdo->prepare("SELECT id, full_name FROM students WHERE user_id = ?");
                $stmt_student->execute([$target_user_id]);
                $deleted_student = $stmt_student->fetch();
                $stmt_del = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
                $stmt_del->execute([$target_user_id]);
                if ($stmt_del->rowCount() && $deleted_student) {
                    log_activity('Deleted student account', 'student', $deleted_student['id'], $deleted_student['full_name']);
                    set_flash_message('success', 'Student account and linked records deleted successfully.');
                } else {
                    set_flash_message('warning', 'The student account could not be found.');
                }
            } catch (Exception $e) {
                error_log('Admin student deletion failed: ' . $e->getMessage());
                set_flash_message('danger', 'Error deleting student account. Please try again.');
            }
        }
        header("Location: admin.php?page=students");
        exit();

    } elseif ($action === 'toggle_student_status') {
        $target_user_id = intval($_POST['user_id'] ?? 0);
        if ($target_user_id > 0) {
            $stmt_toggle = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ? AND role = 'student'");
            $stmt_toggle->execute([$target_user_id]);
            if ($stmt_toggle->rowCount()) {
                $stmt_status = $pdo->prepare("SELECT status, name FROM users WHERE id = ?");
                $stmt_status->execute([$target_user_id]);
                $changed = $stmt_status->fetch();
                log_activity('Changed student account status', 'student', $target_user_id, $changed['name'] . ' is now ' . $changed['status']);
                set_flash_message('success', 'Student account status changed to ' . ucfirst($changed['status']) . '.');
            } else {
                set_flash_message('warning', 'The student account could not be found.');
            }
        }
        header("Location: admin.php?page=students");
        exit();

    } elseif ($action === 'update_admin_settings') {
        $full_name        = clean_input($_POST['full_name'] ?? '');
        $designation      = clean_input($_POST['designation'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        try {
            if ($full_name === '' || $designation === '') {
                throw new InvalidArgumentException('Name and designation are required.');
            }
            if ($new_password !== '') {
                $stmt_pwd = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt_pwd->execute([$_SESSION['user_id']]);
                $db_pass = $stmt_pwd->fetchColumn();

                if (!$db_pass || !password_verify($current_password, $db_pass)) {
                    throw new InvalidArgumentException('Current password is incorrect.');
                }
                if ($new_password !== $confirm_password) {
                    throw new InvalidArgumentException('New password and confirm password do not match.');
                }
                if (strlen($new_password) < 6) {
                    throw new InvalidArgumentException('New password must be at least 6 characters long.');
                }
            }
            $pdo->beginTransaction();
            $stmt_up = $pdo->prepare("UPDATE admins SET name = ?, full_name = ?, designation = ? WHERE user_id = ?");
            $stmt_up->execute([$full_name, $full_name, $designation, $_SESSION['user_id']]);
            if ($new_password !== '') {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_pass_up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt_pass_up->execute([$new_hash, $_SESSION['user_id']]);
            }
            log_activity('Updated admin settings', 'admin', $_SESSION['user_id'], 'Administrator profile or password updated');
            $pdo->commit();
            set_flash_message('success', 'Admin profile and security settings updated successfully.');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!($e instanceof InvalidArgumentException)) {
                error_log('Admin settings update failed: ' . $e->getMessage());
            }
            set_flash_message('danger', $e->getMessage() ?: 'System error updating admin settings.');
        }

        header("Location: admin.php?page=settings");
        exit();
    }
}

// ----------------------------------------------------
// FETCH SYSTEM WIDE STATISTICS
// ----------------------------------------------------
$total_students     = (int) ($pdo->query("SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id WHERE u.role = 'student'")->fetchColumn() ?? 0);
$total_internships  = (int) ($pdo->query("SELECT COUNT(*) FROM internships")->fetchColumn() ?? 0);
$active_internships = (int) ($pdo->query("SELECT COUNT(*) FROM internships WHERE LOWER(status) = 'active'")->fetchColumn() ?? 0);
$total_apps         = (int) ($pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn() ?? 0);
$pending_apps       = (int) ($pdo->query("SELECT COUNT(*) FROM applications WHERE status IN ('Pending', 'Applied', 'Under Review')")->fetchColumn() ?? 0);
$accepted_apps      = (int) ($pdo->query("SELECT COUNT(*) FROM applications WHERE LOWER(status) = 'accepted'")->fetchColumn() ?? 0);
$rejected_apps      = (int) ($pdo->query("SELECT COUNT(*) FROM applications WHERE LOWER(status) = 'rejected'")->fetchColumn() ?? 0);
$total_admins       = (int) ($pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() ?? 0);

$page_title = "Admin Control Panel | Career Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <!-- Admin Top Banner -->
    <div class="card border-0 text-white rounded-4 shadow-lg mb-4 overflow-hidden" style="background: linear-gradient(135deg, #001229 0%, #002147 100%);">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold mb-2"><i class="fas fa-user-shield me-1"></i> Admin Control Panel</span>
                    <h2 class="fw-bold mb-1">System Administration Center</h2>
                    <p class="text-secondary mb-0">Overview of student registrations, internship postings, applications, and portal settings.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-warning rounded-pill px-4 fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#addInternshipModal">
                        <i class="fas fa-plus-circle me-1"></i> Post New Internship
                    </button>
                    <a href="logout.php" class="btn btn-outline-danger rounded-pill px-3">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
    

    <!-- Live System Statistics Widgets -->
    <div class="row g-4 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-primary"><?php echo $total_students; ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-icon bg-soft-primary text-primary"><i class="fas fa-users"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-info"><?php echo $active_internships; ?> / <?php echo $total_internships; ?></div>
                    <div class="stat-label">Active Internships</div>
                </div>
                <div class="stat-icon bg-soft-info text-info"><i class="fas fa-briefcase"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-purple" style="color: #9333ea;"><?php echo $total_apps; ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
                <div class="stat-icon bg-soft-purple text-purple"><i class="fas fa-file-alt"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-warning"><?php echo $pending_apps; ?></div>
                    <div class="stat-label">Pending Review</div>
                </div>
                <div class="stat-icon bg-soft-warning text-warning"><i class="fas fa-clock"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-success"><?php echo $accepted_apps; ?></div>
                    <div class="stat-label">Accepted / Placed</div>
                </div>
                <div class="stat-icon bg-soft-success text-success"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-danger"><?php echo $rejected_apps; ?></div>
                    <div class="stat-label">Rejected Apps</div>
                </div>
                <div class="stat-icon bg-soft-warning text-danger"><i class="fas fa-times-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-dark"><?php echo $total_admins; ?></div>
                    <div class="stat-label">Admin Users</div>
                </div>
                <div class="stat-icon bg-light text-dark"><i class="fas fa-user-shield"></i></div>
            </div>
        </div>
    </div>

    <!-- Admin Section Navigation Pills -->
    <div class="card border-0 shadow-sm rounded-4 p-2 mb-4 bg-white">
        <ul class="nav nav-pills nav-fill flex-column flex-sm-row">
            <li class="nav-item">
                <a class="nav-link fw-semibold <?php echo ($page === 'dashboard') ? 'active bg-primary' : 'text-dark'; ?>" href="admin.php?page=dashboard">
                    <i class="fas fa-chart-line me-2"></i> Overview Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold <?php echo ($page === 'internships') ? 'active bg-primary' : 'text-dark'; ?>" href="admin.php?page=internships">
                    <i class="fas fa-briefcase me-2"></i> Manage Internships
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold <?php echo ($page === 'applications') ? 'active bg-primary' : 'text-dark'; ?>" href="admin.php?page=applications">
                    <i class="fas fa-tasks me-2"></i> Applications Review
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold <?php echo ($page === 'students') ? 'active bg-primary' : 'text-dark'; ?>" href="admin.php?page=students">
                    <i class="fas fa-user-graduate me-2"></i> Student Directory
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold <?php echo ($page === 'notifications') ? 'active bg-primary' : 'text-dark'; ?>" href="admin.php?page=notifications">
                    <i class="fas fa-bell me-2"></i> Activity Log
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold <?php echo ($page === 'settings') ? 'active bg-primary' : 'text-dark'; ?>" href="admin.php?page=settings">
                    <i class="fas fa-cog me-2"></i> Settings
                </a>
            </li>
        </ul>
    </div>

    <?php if ($page === 'dashboard'): ?>
        <!-- PAGE 1: OVERVIEW DASHBOARD -->
        <?php
        $stmt_recent = $pdo->query("SELECT a.*, s.full_name as student_name, u.email, COALESCE(s.college_name, s.college) as college_name, i.title as internship_title, i.company_name 
            FROM applications a 
            JOIN students s ON a.student_id = s.id 
            JOIN users u ON s.user_id = u.id
            JOIN internships i ON a.internship_id = i.id 
            ORDER BY a.applied_at DESC LIMIT 6");
        $recent_applications = $stmt_recent->fetchAll();

        $stmt_students = $pdo->query("SELECT s.*, u.email, u.created_at AS registered_at FROM students s JOIN users u ON s.user_id = u.id WHERE u.role = 'student' ORDER BY u.created_at DESC, s.id DESC LIMIT 5");
        $recent_students = $stmt_students->fetchAll();

        $stmt_internships_recent = $pdo->query("SELECT i.*, COUNT(a.id) as applicant_count FROM internships i LEFT JOIN applications a ON i.id = a.internship_id GROUP BY i.id ORDER BY i.id DESC LIMIT 5");
        $recent_internships = $stmt_internships_recent->fetchAll();
        ?>
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="custom-card bg-white p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-history text-primary me-2"></i> Recent Application Submissions</h5>
                        <a href="admin.php?page=applications" class="btn btn-sm btn-outline-primary rounded-pill">View All Applications</a>
                    </div>

                    <?php if (empty($recent_applications)): ?>
                        <div class="text-center py-4 text-muted">No applications submitted yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th>Position & Company</th>
                                        <th>Applied Date</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_applications as $app): ?>
                                        <tr>
                                            <td>
                                                <strong class="d-block text-dark"><?php echo htmlspecialchars($app['student_name']); ?></strong>
                                                <small class="text-muted"><?php echo htmlspecialchars($app['email']); ?></small>
                                            </td>
                                            <td>
                                                <strong class="d-block text-dark"><?php echo htmlspecialchars($app['internship_title']); ?></strong>
                                                <small class="text-muted"><?php echo htmlspecialchars($app['company_name']); ?></small>
                                            </td>
                                            <td><small class="text-muted"><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></small></td>
                                            <td><?php echo get_status_badge($app['status']); ?></td>
                                            <td>
                                                <a href="admin.php?page=applications&id=<?php echo $app['id']; ?>" class="btn btn-sm btn-primary rounded-pill px-3">Review</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="custom-card bg-white p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-user-plus text-success me-2"></i> Recent Registrations</h5>
                        <a href="admin.php?page=students" class="btn btn-sm btn-outline-secondary rounded-pill">View All</a>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <?php if (empty($recent_students)): ?>
                            <div class="text-center py-4 text-muted">No students have registered yet.</div>
                        <?php endif; ?>
                        <?php foreach ($recent_students as $st): ?>
                            <div class="p-3 border rounded-3 bg-light d-flex align-items-center gap-3">
                                <div class="stat-icon bg-soft-primary text-primary flex-shrink-0" style="width:40px; height:40px; font-size:1.1rem;">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <strong class="d-block text-dark text-truncate"><?php echo htmlspecialchars($st['full_name']); ?></strong>
                                    <small class="text-muted d-block text-truncate"><?php echo htmlspecialchars($st['email']); ?></small>
                                    <small class="text-secondary fs-7 d-block"><?php echo htmlspecialchars($st['registered_at']); ?></small>
                                    <a class="btn btn-sm btn-outline-primary rounded-pill mt-2" href="admin.php?page=students&amp;student_id=<?php echo (int)$st['id']; ?>&amp;view_student=<?php echo (int)$st['id']; ?>">View Profile</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Internships Section on Overview Dashboard -->
        <div class="custom-card bg-white p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-briefcase text-warning me-2"></i> Recent Internship Postings</h5>
                <a href="admin.php?page=internships" class="btn btn-sm btn-outline-warning rounded-pill text-dark fw-bold">Manage All Internships</a>
            </div>
            <?php if (empty($recent_internships)): ?>
                <div class="text-center py-4 text-muted">No internship postings recorded yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Role & Company</th>
                                <th>Work Type</th>
                                <th>Stipend</th>
                                <th>Applicants</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_internships as $ri): ?>
                                <tr>
                                    <td>
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($ri['title']); ?></strong>
                                        <small class="text-muted"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($ri['company_name']); ?></small>
                                    </td>
                                    <td><?php echo get_work_type_badge($ri['work_type']); ?></td>
                                    <td><small class="text-success fw-bold"><?php echo htmlspecialchars($ri['stipend']); ?></small></td>
                                    <td>
                                        <span class="badge bg-soft-primary text-primary px-3 py-1 rounded-pill fw-bold">
                                            <?php echo $ri['applicant_count']; ?> applicants
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (strtolower($ri['status']) === 'active'): ?>
                                            <span class="badge bg-success px-2 py-1"><i class="fas fa-check-circle me-1"></i> Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary px-2 py-1"><i class="fas fa-lock me-1"></i> Closed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="admin.php?page=internships" class="btn btn-sm btn-outline-primary rounded-pill px-3">Manage</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($page === 'internships'): ?>
        <!-- PAGE 2: MANAGE INTERNSHIPS -->
        <?php
        $search_int = trim($_GET['search_int'] ?? '');
        $status_int = trim($_GET['status_int'] ?? '');
        $company_int = trim($_GET['company_int'] ?? '');
        $category_int = trim($_GET['category_int'] ?? '');

        $int_where = [];
        $int_params = [];
        if (!empty($search_int)) {
            $int_where[] = "(i.company_name LIKE ? OR i.title LIKE ? OR i.location LIKE ?)";
            $t = "%" . $search_int . "%";
            $int_params = array_merge($int_params, [$t, $t, $t]);
        }
        if (!empty($status_int)) {
            $int_where[] = "i.status = ?";
            $int_params[] = $status_int;
        }
        if ($company_int !== '') {
            $int_where[] = "i.company_name LIKE ?";
            $int_params[] = '%' . $company_int . '%';
        }
        if ($category_int !== '') {
            $int_where[] = "i.category = ?";
            $int_params[] = $category_int;
        }
        $int_where_sql = count($int_where) > 0 ? " WHERE " . implode(" AND ", $int_where) : "";

        $sql_int = "SELECT i.*, COUNT(a.id) as total_applicants 
            FROM internships i 
            LEFT JOIN applications a ON i.id = a.internship_id" . $int_where_sql . "
            GROUP BY i.id 
            ORDER BY i.id DESC";
        $stmt_int = $pdo->prepare($sql_int);
        $stmt_int->execute($int_params);
        $internships = $stmt_int->fetchAll();
        $internship_categories = $pdo->query("SELECT DISTINCT category FROM internships WHERE category IS NOT NULL AND category <> '' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
        ?>
        <div class="custom-card bg-white p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 border-bottom pb-3">
                <div>
                    <h4 class="fw-bold text-dark mb-1"><i class="fas fa-briefcase text-primary me-2"></i> Internship Postings Management</h4>
                    <p class="text-secondary small mb-0">Total: <strong><?php echo count($internships); ?></strong> posting(s). Create, edit, toggle status, or delete internship opportunities.</p>
                </div>
                <button type="button" class="btn btn-warning rounded-pill mt-3 mt-md-0 fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#addInternshipModal">
                    <i class="fas fa-plus-circle me-1"></i> Add New Internship
                </button>
            </div>

            <!-- Internships Search & Filter -->
            <form action="admin.php" method="GET" class="row g-2 mb-4 p-3 bg-light rounded-3 border">
                <input type="hidden" name="page" value="internships">
                <div class="col-md-4">
                    <input type="text" name="search_int" class="form-control form-control-sm" placeholder="Search by company, title, location..." value="<?php echo htmlspecialchars($search_int); ?>">
                </div>
                <div class="col-md-3">
                    <input type="text" name="company_int" class="form-control form-control-sm" placeholder="Company" value="<?php echo htmlspecialchars($company_int); ?>">
                </div>
                <div class="col-md-2">
                    <select name="category_int" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach ($internship_categories as $category_option): ?>
                            <option value="<?php echo htmlspecialchars($category_option); ?>" <?php echo ($category_int === $category_option) ? 'selected' : ''; ?>><?php echo htmlspecialchars($category_option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status_int" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="Active" <?php echo ($status_int === 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Closed" <?php echo ($status_int === 'Closed') ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                <div class="col-md-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold">Filter</button>
                    <a href="admin.php?page=internships" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
                </div>
            </form>

            <?php if (empty($internships)): ?>
                <div class="text-center py-5 text-muted">No internships posted yet. Click "Add New Internship" to publish an opportunity.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>Role & Company</th>
                                <th>Work Type & Location</th>
                                <th>Stipend & Duration</th>
                                <th>Deadline</th>
                                <th>Applicants</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($internships as $index => $item): ?>
                                <tr>
                                    <td><strong><?php echo $index + 1; ?></strong></td>
                                    <td>
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($item['title']); ?></strong>
                                        <small class="text-primary"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($item['company_name']); ?></small>
                                        <small class="text-muted d-block"><?php echo htmlspecialchars($item['category'] ?? 'General'); ?></small>
                                    </td>
                                    <td>
                                        <small class="d-block text-dark"><?php echo get_work_type_badge($item['work_type']); ?></small>
                                        <small class="text-muted"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?php echo htmlspecialchars($item['location']); ?></small>
                                    </td>
                                    <td>
                                        <small class="d-block text-success fw-bold"><?php echo htmlspecialchars($item['stipend']); ?></small>
                                        <small class="text-muted"><i class="fas fa-clock me-1"></i> <?php echo htmlspecialchars($item['duration']); ?></small>
                                    </td>
                                    <td>
                                        <small class="fw-semibold">
                                            <?php echo date('M d, Y', strtotime($item['deadline'] ?? $item['application_deadline'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill fw-bold">
                                            <i class="fas fa-users me-1"></i> <?php echo $item['total_applicants']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="admin.php" method="POST" class="d-inline">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="action" value="toggle_internship_status">
                                            <input type="hidden" name="internship_id" value="<?php echo $item['id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $item['status']; ?>">
                                            <button type="submit" class="btn btn-sm border-0 p-0" title="Click to toggle Active/Closed status">
                                                <?php if (strtolower($item['status']) === 'active'): ?>
                                                    <span class="badge bg-success px-2 py-1"><i class="fas fa-check-circle me-1"></i> Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary px-2 py-1"><i class="fas fa-lock me-1"></i> Closed</span>
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="internship-details.php?id=<?php echo (int)$item['id']; ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info rounded-pill me-1" title="View internship details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill me-1" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $item['id']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" data-bs-toggle="modal" data-bs-target="#deleteIntModal<?php echo $item['id']; ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Edit Internship Modal -->
                                <div class="modal fade" id="editModal<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title fw-bold"><i class="fas fa-edit text-warning me-2"></i> Edit Internship Opportunity</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form action="admin.php" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="edit_internship">
                                                <input type="hidden" name="internship_id" value="<?php echo $item['id']; ?>">
                                                
                                                <div class="modal-body p-4">
                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                                                            <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($item['company_name']); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                                                            <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($item['category'] ?? 'General'); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Internship Title <span class="text-danger">*</span></label>
                                                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($item['title']); ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
                                                            <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($item['location']); ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold">Work Type <span class="text-danger">*</span></label>
                                                            <select name="work_type" class="form-select" required>
                                                                <option value="In-Office" <?php echo ($item['work_type'] === 'In-Office') ? 'selected' : ''; ?>>In-Office</option>
                                                                <option value="Work from Home" <?php echo ($item['work_type'] === 'Work from Home') ? 'selected' : ''; ?>>Work from Home</option>
                                                                <option value="Hybrid" <?php echo ($item['work_type'] === 'Hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-semibold">Stipend Amount <span class="text-danger">*</span></label>
                                                            <input type="text" name="stipend" class="form-control" value="<?php echo htmlspecialchars($item['stipend']); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Duration <span class="text-danger">*</span></label>
                                                            <input type="text" name="duration" class="form-control" value="<?php echo htmlspecialchars($item['duration']); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Application Deadline <span class="text-danger">*</span></label>
                                                            <input type="date" name="deadline" class="form-control" value="<?php echo htmlspecialchars($item['deadline'] ?? $item['application_deadline']); ?>" required>
                                                        </div>
                                                        <div class="col-md-12">
                                                            <label class="form-label fw-semibold">Required Skills (Comma-separated) <span class="text-danger">*</span></label>
                                                            <input type="text" name="required_skills" class="form-control" value="<?php echo htmlspecialchars($item['required_skills']); ?>" required>
                                                        </div>
                                                        <div class="col-md-12">
                                                            <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                                                            <textarea name="description" rows="4" class="form-control" required><?php echo htmlspecialchars($item['description']); ?></textarea>
                                                        </div>
                                                        <div class="col-md-12">
                                                            <label class="form-label fw-semibold">Eligibility Criteria</label>
                                                            <textarea name="eligibility" rows="2" class="form-control"><?php echo htmlspecialchars($item['eligibility']); ?></textarea>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-semibold">Posting Status</label>
                                                            <select name="status" class="form-select">
                                                                <option value="Active" <?php echo (strtolower($item['status']) === 'active') ? 'selected' : ''; ?>>Active</option>
                                                                <option value="Closed" <?php echo (strtolower($item['status']) === 'closed') ? 'selected' : ''; ?>>Closed</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light border-0">
                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Update Internship</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Delete Internship Modal -->
                                <div class="modal fade" id="deleteIntModal<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title fw-bold"><i class="fas fa-trash me-2"></i> Confirm Deletion</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form action="admin.php" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete_internship">
                                                <input type="hidden" name="internship_id" value="<?php echo $item['id']; ?>">
                                                <div class="modal-body p-4 text-center">
                                                    <p>Are you sure you want to delete the posting for:</p>
                                                    <h5 class="fw-bold text-danger mb-2"><?php echo htmlspecialchars($item['title']); ?> (<?php echo htmlspecialchars($item['company_name']); ?>)?</h5>
                                                </div>
                                                <div class="modal-footer bg-light border-0">
                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Delete Posting</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($page === 'applications'): ?>
        <!-- PAGE 3: REVIEW APPLICATIONS -->
        <?php
        $status_filter  = trim($_GET['status'] ?? '');
        $int_filter     = intval($_GET['internship_id'] ?? 0);
        $student_filter = intval($_GET['student_id'] ?? 0);
        $target_app_id  = intval($_GET['id'] ?? 0);
        $search_app     = trim($_GET['search_app'] ?? '');

        $sql = "SELECT a.*, s.full_name as student_name, u.email, COALESCE(s.college_name, s.college) as college_name, COALESCE(a.resume, s.resume_file, s.resume) as active_resume,
                i.title as internship_title, i.company_name, i.location, i.stipend 
                FROM applications a 
                JOIN students s ON a.student_id = s.id 
                JOIN users u ON s.user_id = u.id
                JOIN internships i ON a.internship_id = i.id WHERE 1=1";
        $params = [];

        if ($target_app_id > 0) {
            $sql .= " AND a.id = ?";
            $params[] = $target_app_id;
        } else {
            if ($student_filter > 0) {
                $sql .= " AND a.student_id = ?";
                $params[] = $student_filter;
            }
            if (!empty($status_filter)) {
                $sql .= " AND a.status = ?";
                $params[] = $status_filter;
            }
            if ($int_filter > 0) {
                $sql .= " AND a.internship_id = ?";
                $params[] = $int_filter;
            }
            if (!empty($search_app)) {
                $sql .= " AND (s.full_name LIKE ? OR u.email LIKE ? OR i.title LIKE ? OR i.company_name LIKE ?)";
                $term_app = "%" . $search_app . "%";
                $params = array_merge($params, [$term_app, $term_app, $term_app, $term_app]);
            }
        }

        $sql .= " ORDER BY a.applied_at DESC";
        $stmt_apps = $pdo->prepare($sql);
        $stmt_apps->execute($params);
        $applications = $stmt_apps->fetchAll();

        $all_internships = $pdo->query("SELECT id, title, company_name FROM internships ORDER BY title ASC")->fetchAll();
        ?>

        <div class="custom-card bg-white p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 border-bottom pb-3">
                <div>
                    <h4 class="fw-bold text-dark mb-1"><i class="fas fa-tasks text-primary me-2"></i> Applications Review & Status Update</h4>
                    <p class="text-secondary small mb-0">Filter applications, inspect cover letters and resumes, and update applicant statuses.</p>
                </div>
            </div>

            <form action="admin.php" method="GET" class="row g-3 mb-4 p-3 bg-light rounded-3 border">
                <input type="hidden" name="page" value="applications">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Search Student / Company</label>
                    <input type="text" name="search_app" class="form-control form-control-sm" placeholder="Student name, email, company..." value="<?php echo htmlspecialchars($search_app); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Filter by Internship</label>
                    <select name="internship_id" class="form-select form-select-sm">
                        <option value="0">All Internships</option>
                        <?php foreach ($all_internships as $int_item): ?>
                            <option value="<?php echo $int_item['id']; ?>" <?php echo ($int_filter == $int_item['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($int_item['title']); ?> (<?php echo htmlspecialchars($int_item['company_name']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Filter by Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php echo ($status_filter === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="Applied" <?php echo ($status_filter === 'Applied') ? 'selected' : ''; ?>>Applied</option>
                        <option value="Under Review" <?php echo ($status_filter === 'Under Review') ? 'selected' : ''; ?>>Under Review</option>
                        <option value="Shortlisted" <?php echo ($status_filter === 'Shortlisted') ? 'selected' : ''; ?>>Shortlisted</option>
                        <option value="Accepted" <?php echo ($status_filter === 'Accepted') ? 'selected' : ''; ?>>Accepted</option>
                        <option value="Rejected" <?php echo ($status_filter === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>

                <div class="col-md-4 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold">Filter</button>
                    <a href="admin.php?page=applications" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
                </div>
            </form>

            <?php if (empty($applications)): ?>
                <div class="text-center py-5 text-muted">No applications found matching the selected filters.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Application ID</th>
                                <th>Student Applicant</th>
                                <th>Target Role & Company</th>
                                <th>Applied Date</th>
                                <th>Resume</th>
                                <th>Status</th>
                                <th class="text-center">Review & Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $index => $app): ?>
                                <?php 
                                $res_file = basename((string)($app['active_resume'] ?? ''));
                                $res_rel_path = '';
                                if (!empty($res_file)) {
                                    if (file_exists(__DIR__ . '/uploads/resumes/' . $res_file)) {
                                        $res_rel_path = 'uploads/resumes/' . $res_file;
                                    } elseif (file_exists(__DIR__ . '/uploads/' . $res_file)) {
                                        $res_rel_path = 'uploads/' . $res_file;
                                    }
                                }
                                ?>
                                <tr>
                                    <td><strong><?php echo (int)$app['id']; ?></strong></td>
                                    <td>
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($app['student_name']); ?></strong>
                                        <small class="text-muted"><?php echo htmlspecialchars($app['email']); ?></small>
                                    </td>
                                    <td>
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($app['internship_title']); ?></strong>
                                        <small class="text-primary"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($app['company_name']); ?></small>
                                    </td>
                                    <td><small class="text-muted"><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></small></td>
                                    <td>
                                        <?php if (!empty($res_rel_path)): ?>
                                            <a href="<?php echo htmlspecialchars($res_rel_path); ?>" target="_blank" class="badge bg-danger text-white text-decoration-none px-2 py-1">
                                                <i class="fas fa-file-pdf me-1"></i> View Resume
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border">No Resume</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo get_status_badge($app['status']); ?></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $app['id']; ?>">
                                            <i class="fas fa-edit me-1"></i> Update Status
                                        </button>
                                    </td>
                                </tr>

                                <!-- Status Update Modal -->
                                <div class="modal fade" id="updateModal<?php echo $app['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title fw-bold"><i class="fas fa-tasks text-warning me-2"></i> Review Application & Change Status</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form action="admin.php" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="update_application_status">
                                                <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                
                                                <div class="modal-body p-4">
                                                    <div class="p-3 bg-light rounded-3 mb-4 border">
                                                        <div class="row g-2">
                                                            <div class="col-md-6">
                                                                <strong class="text-muted small d-block">Student Applicant:</strong>
                                                                <span class="fw-bold text-dark"><?php echo htmlspecialchars($app['student_name']); ?> (<?php echo htmlspecialchars($app['email']); ?>)</span>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong class="text-muted small d-block">Internship Position:</strong>
                                                                <span class="fw-bold text-primary"><?php echo htmlspecialchars($app['internship_title']); ?> (<?php echo htmlspecialchars($app['company_name']); ?>)</span>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong class="text-muted small d-block">Application Date:</strong>
                                                                <span class="text-dark"><?php echo htmlspecialchars(format_date($app['applied_at'], 'M d, Y H:i')); ?></span>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong class="text-muted small d-block">Location / Stipend:</strong>
                                                                <span class="text-dark"><?php echo htmlspecialchars(($app['location'] ?? 'N/A') . ' / ' . ($app['stipend'] ?? 'N/A')); ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($res_rel_path)): ?>
                                                        <p><a class="btn btn-sm btn-outline-danger" href="<?php echo htmlspecialchars($res_rel_path); ?>" target="_blank" rel="noopener"><i class="fas fa-file-pdf me-1"></i> Open Submitted Resume</a></p>
                                                    <?php endif; ?>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold text-dark">Cover Letter Submitted:</label>
                                                        <div class="p-3 bg-white rounded-3 text-secondary small border" style="white-space: pre-wrap; max-height: 120px; overflow-y: auto;">
                                                            <?php echo !empty($app['cover_letter']) ? htmlspecialchars($app['cover_letter']) : '<em>No cover letter submitted.</em>'; ?>
                                                        </div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold text-dark">Select New Application Status <span class="text-danger">*</span></label>
                                                        <select name="status" class="form-select form-select-lg" required>
                                                            <option value="Pending" <?php echo ($app['status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                                            <option value="Applied" <?php echo ($app['status'] === 'Applied') ? 'selected' : ''; ?>>Applied</option>
                                                            <option value="Under Review" <?php echo ($app['status'] === 'Under Review') ? 'selected' : ''; ?>>Under Review</option>
                                                            <option value="Shortlisted" <?php echo ($app['status'] === 'Shortlisted') ? 'selected' : ''; ?>>Shortlisted</option>
                                                            <option value="Accepted" <?php echo ($app['status'] === 'Accepted') ? 'selected' : ''; ?>>Accepted / Selected</option>
                                                            <option value="Rejected" <?php echo ($app['status'] === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold text-dark">Admin Remarks for Student</label>
                                                        <textarea name="admin_remarks" rows="3" class="form-control" placeholder="e.g. Profile shortlisted for preliminary interview round..."><?php echo htmlspecialchars($app['admin_remarks'] ?? ''); ?></textarea>
                                                    </div>
                                                </div>

                                                <div class="modal-footer bg-light border-0">
                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-warning rounded-pill px-5 fw-bold text-dark">Save Status & Send Notification</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($page === 'students'): ?>
        <!-- PAGE 4: STUDENT DIRECTORY -->
        <?php
        $search = clean_input($_GET['search'] ?? '');
        $course_filter = clean_input($_GET['course'] ?? '');
        $date_from = clean_input($_GET['date_from'] ?? '');
        $date_to = clean_input($_GET['date_to'] ?? '');
        $account_status_filter = clean_input($_GET['account_status'] ?? '');
        $student_id_filter = max(0, (int)($_GET['student_id'] ?? 0));
        $student_page = max(1, (int)($_GET['student_page'] ?? 1));
        $student_page_size = 20;
        $student_where = ["u.role = 'student'"];
        $student_params = [];

        if ($student_id_filter > 0) {
            $student_where[] = "s.id = ?";
            $student_params[] = $student_id_filter;
        }
        if ($search !== '') {
            $student_where[] = "(s.full_name LIKE ? OR u.email LIKE ? OR s.phone LIKE ? OR CAST(s.id AS CHAR) = ?)";
            $search_term = '%' . $search . '%';
            $student_params = [$search_term, $search_term, $search_term, $search];
        }
        if ($course_filter !== '') {
            $student_where[] = "s.course = ?";
            $student_params[] = $course_filter;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
            $student_where[] = "DATE(u.created_at) >= ?";
            $student_params[] = $date_from;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
            $student_where[] = "DATE(u.created_at) <= ?";
            $student_params[] = $date_to;
        }
        if (in_array($account_status_filter, ['active', 'inactive'], true)) {
            $student_where[] = "u.status = ?";
            $student_params[] = $account_status_filter;
        }
        $student_where_sql = implode(' AND ', $student_where);

        $count_students = $pdo->prepare("SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id WHERE " . $student_where_sql);
        $count_students->execute($student_params);
        $student_total = (int)$count_students->fetchColumn();
        $student_pages = max(1, (int)ceil($student_total / $student_page_size));
        $student_page = min($student_page, $student_pages);
        $student_offset = ($student_page - 1) * $student_page_size;

        $sql = "SELECT s.*, u.email, u.status as account_status, u.created_at as registered_at
                FROM students s JOIN users u ON s.user_id = u.id
                WHERE " . $student_where_sql . "
                ORDER BY u.created_at DESC, s.id DESC LIMIT ? OFFSET ?";
        $stmt_st = $pdo->prepare($sql);
        $student_query_params = $student_params;
        $student_query_params[] = $student_page_size;
        $student_query_params[] = $student_offset;
        foreach ($student_query_params as $param_index => $param_value) {
            $stmt_st->bindValue($param_index + 1, $param_value, $param_index >= count($student_params) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt_st->execute();
        $students = $stmt_st->fetchAll();
        $student_courses = $pdo->query("SELECT DISTINCT s.course FROM students s JOIN users u ON s.user_id = u.id WHERE u.role = 'student' AND s.course IS NOT NULL AND s.course <> '' ORDER BY s.course")->fetchAll(PDO::FETCH_COLUMN);
        $student_export_query = $_GET;
        unset($student_export_query['student_page'], $student_export_query['export']);
        $student_export_query['page'] = 'students';
        $student_export_url = 'admin.php?' . http_build_query($student_export_query + ['export' => 'csv']);
        $student_pagination_query = $_GET;
        unset($student_pagination_query['student_page']);
        ?>

        <div class="custom-card bg-white p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 border-bottom pb-3">
                <div>
                    <h4 class="fw-bold text-dark mb-1"><i class="fas fa-users text-primary me-2"></i> Registered Students Directory</h4>
                    <p class="text-secondary small mb-0">Search registered student accounts, inspect profiles and resumes, and manage accounts.</p>
                </div>
                
                <a href="<?php echo htmlspecialchars($student_export_url); ?>" class="btn btn-sm btn-outline-success rounded-pill mt-3 mt-md-0">
                    <i class="fas fa-file-csv me-1"></i> Export CSV
                </a>
            </div>

            <form action="admin.php" method="GET" class="row g-2 mb-4 p-3 bg-light rounded-3 border">
                    <input type="hidden" name="page" value="students">
                <div class="col-lg-4">
                    <input type="search" name="search" class="form-control form-control-sm" placeholder="Name, email, phone, or student ID" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-lg-2">
                    <select name="course" class="form-select form-select-sm">
                        <option value="">All Courses</option>
                        <?php foreach ($student_courses as $course_option): ?>
                            <option value="<?php echo htmlspecialchars($course_option); ?>" <?php echo ($course_filter === $course_option) ? 'selected' : ''; ?>><?php echo htmlspecialchars($course_option); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2">
                    <input type="date" name="date_from" class="form-control form-control-sm" aria-label="Registration date from" value="<?php echo htmlspecialchars($date_from); ?>">
                </div>
                <div class="col-lg-2">
                    <input type="date" name="date_to" class="form-control form-control-sm" aria-label="Registration date to" value="<?php echo htmlspecialchars($date_to); ?>">
                </div>
                <div class="col-lg-2">
                    <select name="account_status" class="form-select form-select-sm">
                        <option value="">All Account Statuses</option>
                        <option value="active" <?php echo ($account_status_filter === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($account_status_filter === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">Search / Filter</button>
                    <a href="admin.php?page=students" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
                </div>
            </form>

            <p class="small text-muted"><?php echo $student_total; ?> student record(s) found.</p>

            <?php if (empty($students)): ?>
                <div class="text-center py-5 text-muted">No student records found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Student ID</th>
                                <th>Full Name / Email</th>
                                <th>Phone</th>
                                <th>College / Course</th>
                                <th>Registration Date</th>
                                <th>Account Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $st): ?>
                                <?php 
                                $active_res = basename((string)($st['resume_file'] ?? $st['resume'] ?? ''));
                                $res_rel_path = '';
                                if (!empty($active_res)) {
                                    if (file_exists(__DIR__ . '/uploads/resumes/' . $active_res)) {
                                        $res_rel_path = 'uploads/resumes/' . $active_res;
                                    } elseif (file_exists(__DIR__ . '/uploads/' . $active_res)) {
                                        $res_rel_path = 'uploads/' . $active_res;
                                    }
                                }
                                ?>
                                <tr>
                                    <td><strong><?php echo (int)$st['id']; ?></strong></td>
                                    <td>
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($st['full_name']); ?></strong>
                                        <small class="text-muted"><?php echo htmlspecialchars($st['email']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($st['phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <strong class="d-block text-dark fs-7"><?php echo htmlspecialchars($st['college_name'] ?? $st['college'] ?? ''); ?></strong>
                                        <small class="text-primary"><?php echo htmlspecialchars($st['course'] ?? ''); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars(format_date($st['registered_at'])); ?></td>
                                    <td><span class="badge bg-<?php echo $st['account_status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo htmlspecialchars(ucfirst($st['account_status'])); ?></span></td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-outline-info rounded-pill me-1" data-bs-toggle="modal" data-bs-target="#studentModal<?php echo $st['id']; ?>">
                                                <i class="fas fa-eye"></i> View Profile
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill me-1" data-bs-toggle="modal" data-bs-target="#editStudentModal<?php echo $st['id']; ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form action="admin.php" method="POST" class="d-inline">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="toggle_student_status">
                                                <input type="hidden" name="user_id" value="<?php echo (int)$st['user_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill me-1" title="Toggle student account status">
                                                    <?php echo $st['account_status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $st['id']; ?>">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- View Student Modal -->
                                <div class="modal fade" id="studentModal<?php echo $st['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title fw-bold"><i class="fas fa-user-graduate text-warning me-2"></i> Full Student Profile</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="row g-3 mb-3">
                                                    <div class="col-md-6">
                                                        <strong class="text-muted d-block small">Full Name:</strong>
                                                        <span class="fs-5 fw-bold text-dark"><?php echo htmlspecialchars($st['full_name']); ?></span>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong class="text-muted d-block small">Email Address:</strong>
                                                        <span class="text-dark fw-semibold"><?php echo htmlspecialchars($st['email']); ?></span>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong class="text-muted d-block small">College:</strong>
                                                        <span class="text-dark"><?php echo htmlspecialchars($st['college_name'] ?? $st['college'] ?? ''); ?></span>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong class="text-muted d-block small">Course & Semester:</strong>
                                                        <span class="text-dark"><?php echo htmlspecialchars(($st['course'] ?? '') . ' - ' . ($st['semester'] ?? '')); ?></span>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong class="text-muted d-block small">Phone:</strong>
                                                        <span class="text-dark"><?php echo htmlspecialchars($st['phone'] ?? 'N/A'); ?></span>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <strong class="text-muted d-block small">City / Gender / Date of Birth:</strong>
                                                        <span class="text-dark"><?php echo htmlspecialchars(($st['city'] ?? 'N/A') . ' / ' . ($st['gender'] ?? 'N/A') . ' / ' . ($st['date_of_birth'] ?? 'N/A')); ?></span>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <strong class="text-muted d-block small">Address:</strong>
                                                        <span class="text-dark"><?php echo nl2br(htmlspecialchars($st['address'] ?? 'N/A')); ?></span>
                                                    </div>
                                                </div>

                                                <div class="mb-3">
                                                    <strong class="text-muted d-block small mb-1">Career Objective / Bio:</strong>
                                                    <div class="p-3 bg-light rounded-3 text-secondary small border"><?php echo !empty($st['career_objective']) ? htmlspecialchars($st['career_objective']) : (!empty($st['bio']) ? htmlspecialchars($st['bio']) : '<em>No bio specified.</em>'); ?></div>
                                                </div>
                                                <?php foreach (['education' => 'Education', 'experience' => 'Experience', 'certifications' => 'Certifications'] as $profile_field => $profile_label): ?>
                                                    <?php if (!empty($st[$profile_field])): ?>
                                                        <div class="mb-3">
                                                            <strong class="text-muted d-block small mb-1"><?php echo $profile_label; ?>:</strong>
                                                            <div class="p-3 bg-light rounded-3 text-secondary small border"><?php echo nl2br(htmlspecialchars($st[$profile_field])); ?></div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                                <div class="d-flex flex-wrap gap-3 mb-3">
                                                    <?php if (!empty($st['linkedin_url'])): ?><a href="<?php echo htmlspecialchars($st['linkedin_url']); ?>" target="_blank" rel="noopener">LinkedIn profile</a><?php endif; ?>
                                                    <?php if (!empty($st['github_url'])): ?><a href="<?php echo htmlspecialchars($st['github_url']); ?>" target="_blank" rel="noopener">GitHub profile</a><?php endif; ?>
                                                </div>

                                                <a href="admin.php?page=applications&amp;student_id=<?php echo (int)$st['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill mb-3">
                                                    <i class="fas fa-file-alt me-1"></i> View Student Applications
                                                </a>

                                                <?php if (!empty($res_rel_path)): ?>
                                                    <div class="alert alert-success d-flex justify-content-between align-items-center mb-0">
                                                        <span><i class="fas fa-file-pdf me-2"></i> Resume file available</span>
                                                        <a href="<?php echo htmlspecialchars($res_rel_path); ?>" target="_blank" class="btn btn-sm btn-success fw-bold px-3">Download Resume</a>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer bg-light border-0">
                                                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Edit Student Modal -->
                                <div class="modal fade" id="editStudentModal<?php echo $st['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-dark text-white">
                                                <h5 class="modal-title fw-bold"><i class="fas fa-user-edit text-warning me-2"></i> Edit Student Details</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form action="admin.php" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="edit_student">
                                                <input type="hidden" name="student_id" value="<?php echo (int)$st['id']; ?>">
                                                <div class="modal-body p-4">
                                                    <div class="row g-3">
                                                        <div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control" name="full_name" value="<?php echo htmlspecialchars($st['full_name']); ?>" required></div>
                                                        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?php echo htmlspecialchars($st['email']); ?>" required></div>
                                                        <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?php echo htmlspecialchars($st['phone'] ?? ''); ?>"></div>
                                                        <div class="col-md-6"><label class="form-label">College</label><input class="form-control" name="college_name" value="<?php echo htmlspecialchars($st['college_name'] ?? $st['college'] ?? ''); ?>"></div>
                                                        <div class="col-md-6"><label class="form-label">Course</label><input class="form-control" name="course" value="<?php echo htmlspecialchars($st['course'] ?? ''); ?>"></div>
                                                        <div class="col-md-6"><label class="form-label">Semester</label><input class="form-control" name="semester" value="<?php echo htmlspecialchars($st['semester'] ?? ''); ?>"></div>
                                                        <div class="col-md-6"><label class="form-label">City</label><input class="form-control" name="city" value="<?php echo htmlspecialchars($st['city'] ?? ''); ?>"></div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light border-0">
                                                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary rounded-pill">Save Student Details</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Delete Student Modal -->
                                <div class="modal fade" id="deleteModal<?php echo $st['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content rounded-4 border-0 shadow-lg">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> Confirm Account Deletion</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form action="admin.php" method="POST">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="action" value="delete_student">
                                                <input type="hidden" name="user_id" value="<?php echo $st['user_id']; ?>">
                                                <div class="modal-body p-4 text-center">
                                                    <p class="mb-2">Are you sure you want to delete the student account for:</p>
                                                    <h5 class="fw-bold text-danger mb-3"><?php echo htmlspecialchars($st['full_name']); ?> (<?php echo htmlspecialchars($st['email']); ?>)?</h5>
                                                </div>
                                                <div class="modal-footer bg-light border-0">
                                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Delete Account</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($student_id_filter > 0 && $student_id_filter === (int)($_GET['view_student'] ?? 0) && !empty($students)): ?>
                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            var studentProfileModal = document.getElementById('studentModal<?php echo (int)$student_id_filter; ?>');
                            if (studentProfileModal && window.bootstrap) {
                                bootstrap.Modal.getOrCreateInstance(studentProfileModal).show();
                            }
                        });
                    </script>
                <?php endif; ?>
                <?php if ($student_pages > 1): ?>
                    <nav aria-label="Student directory pages">
                        <ul class="pagination justify-content-center mt-4">
                            <?php for ($page_number = 1; $page_number <= $student_pages; $page_number++): ?>
                                <?php
                                $page_query = $student_pagination_query;
                                $page_query['page'] = 'students';
                                $page_query['student_page'] = $page_number;
                                ?>
                                <li class="page-item <?php echo $page_number === $student_page ? 'active' : ''; ?>">
                                    <a class="page-link" href="admin.php?<?php echo htmlspecialchars(http_build_query($page_query)); ?>"><?php echo $page_number; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    <?php elseif ($page === 'notifications'): ?>
        <!-- PAGE 5: SYSTEM ACTIVITY LOG -->
        <?php
        $stmt_activity = $pdo->query("SELECT actor_name, action, entity_type, entity_id, description, created_at FROM admin_activity_logs ORDER BY created_at DESC LIMIT 100");
        $activity_logs = $stmt_activity->fetchAll();
        ?>
        <div class="custom-card bg-white p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                <h4 class="fw-bold text-dark mb-0"><i class="fas fa-history text-warning me-2"></i> Administrator Activity Log</h4>
                <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill fw-bold">Latest 100 events</span>
            </div>

            <?php if (empty($activity_logs)): ?>
                <div class="text-center py-5 text-muted">No administrator actions have been recorded yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Administrator</th>
                                <th>Action</th>
                                <th>Record</th>
                                <th>Details</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activity_logs as $entry): ?>
                                <tr>
                                    <td><strong class="text-dark"><?php echo htmlspecialchars($entry['actor_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($entry['action']); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($entry['entity_type'])); ?><?php echo $entry['entity_id'] !== null ? ' #' . (int)$entry['entity_id'] : ''; ?></td>
                                    <td><small class="text-secondary"><?php echo htmlspecialchars($entry['description']); ?></small></td>
                                    <td><small class="text-muted" title="<?php echo htmlspecialchars($entry['created_at']); ?>"><?php echo htmlspecialchars(format_date($entry['created_at'], 'M d, Y H:i')); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($page === 'settings'): ?>
        <!-- PAGE 6: ADMIN SETTINGS -->
        <?php $admin_user = get_logged_user(); ?>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="custom-card bg-white p-4 p-md-5">
                    <h4 class="fw-bold text-dark mb-4 border-bottom pb-3"><i class="fas fa-cog text-primary me-2"></i> Administrator Settings</h4>

                    <form action="admin.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_admin_settings">

                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-user-shield me-2"></i> Profile Information</h5>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Admin Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($admin_user['admin_name'] ?? 'Administrator'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Designation</label>
                                <input type="text" name="designation" class="form-control" value="<?php echo htmlspecialchars($admin_user['designation'] ?? 'System Coordinator'); ?>" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-semibold">Email Address (Read-only)</label>
                                <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($admin_user['email']); ?>" readonly>
                            </div>
                        </div>

                        <h5 class="fw-bold text-primary mb-3"><i class="fas fa-key me-2"></i> Update Security Password</h5>
                        <p class="text-secondary small mb-3">Leave password fields empty if you do not wish to change your current password.</p>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Current Password</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Enter current admin password">
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Re-type new password">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold text-dark">
                            <i class="fas fa-save me-1"></i> Save Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Post New Internship -->
<div class="modal fade" id="addInternshipModal" tabindex="-1" aria-labelledby="addInternshipModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="addInternshipModalLabel"><i class="fas fa-plus-circle text-warning me-2"></i> Post New Internship Opportunity</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="admin.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="add_internship">
                
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                            <input type="text" name="company_name" class="form-control" placeholder="e.g. TechNova Solutions" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold">Internship Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Python & ML Developer Intern" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" class="form-control" placeholder="e.g. Software Development" value="General" required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
                            <input type="text" name="location" class="form-control" placeholder="e.g. Bangalore, Remote" required>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label fw-semibold">Work Type <span class="text-danger">*</span></label>
                            <select name="work_type" class="form-select" required>
                                <option value="In-Office">In-Office</option>
                                <option value="Work from Home">Work from Home</option>
                                <option value="Hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label fw-semibold">Stipend Amount <span class="text-danger">*</span></label>
                            <input type="text" name="stipend" class="form-control" placeholder="e.g. ₹15,000 / month" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold">Duration <span class="text-danger">*</span></label>
                            <input type="text" name="duration" class="form-control" placeholder="e.g. 6 Months" required>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold">Application Deadline <span class="text-danger">*</span></label>
                            <input type="date" name="deadline" class="form-control" required>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label fw-semibold">Required Skills (Comma-separated) <span class="text-danger">*</span></label>
                            <input type="text" name="required_skills" class="form-control" placeholder="e.g. Python, MySQL, Git" required>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                            <textarea name="description" rows="4" class="form-control" placeholder="Role description & responsibilities..." required></textarea>
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label fw-semibold">Eligibility Criteria</label>
                            <textarea name="eligibility" rows="2" class="form-control" placeholder="e.g. B.Tech CSE/IT, MCA pre-final year students"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-5 fw-bold text-dark">Publish Internship</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
