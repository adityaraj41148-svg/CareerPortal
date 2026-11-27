<?php
/**
 * Smart Student Career & Internship Management System
 * Application Submit Handler
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: internships.php");
    exit();
}

verify_csrf_token();

$internship_id = intval($_POST['internship_id'] ?? 0);
$cover_letter  = clean_input($_POST['cover_letter'] ?? '');

if ($internship_id <= 0 || empty($cover_letter)) {
    set_flash_message('danger', 'Please provide a cover letter before submitting your application.');
    header("Location: internship-details.php?id=" . $internship_id);
    exit();
}

$pdo = getDBConnection();
$user = get_logged_user();
$student_id = $user['student_table_id'];

// 1. Verify Internship exists and is Active
$stmt_int = $pdo->prepare("SELECT title, company_name FROM internships WHERE id = ? AND status = 'Active' LIMIT 1");
$stmt_int->execute([$internship_id]);
$internship = $stmt_int->fetch();

if (!$internship) {
    set_flash_message('danger', 'This internship is no longer accepting applications.');
    header("Location: internships.php");
    exit();
}

// 2. Prevent Duplicate Application
$stmt_check = $pdo->prepare("SELECT id FROM applications WHERE student_id = ? AND internship_id = ? LIMIT 1");
$stmt_check->execute([$student_id, $internship_id]);
if ($stmt_check->rowCount() > 0) {
    set_flash_message('warning', 'You have already applied for this internship.');
    header("Location: internship-details.php?id=" . $internship_id);
    exit();
}

// 3. Verify Resume Uploaded
$stmt_res = $pdo->prepare("SELECT COALESCE(resume_file, resume) FROM students WHERE id = ?");
$stmt_res->execute([$student_id]);
$resume = $stmt_res->fetchColumn();

if (empty($resume)) {
    set_flash_message('danger', 'Please upload your resume before applying for internships.');
    header("Location: student/resume.php");
    exit();
}

try {
    // 4. Insert Application
    $stmt_app = $pdo->prepare("INSERT INTO applications (internship_id, student_id, cover_letter, resume, status) VALUES (?, ?, ?, ?, 'Applied')");
    $stmt_app->execute([$internship_id, $student_id, $cover_letter, $resume]);
    log_activity(
        'Application submitted',
        'application',
        $pdo->lastInsertId(),
        $user['student_name'] . ' applied for ' . $internship['title'] . ' at ' . $internship['company_name'],
        $_SESSION['user_id'],
        $user['student_name']
    );

    // 5. Notify Student
    create_notification($_SESSION['user_id'], 'Application Submitted!', 'Your application for ' . $internship['title'] . ' at ' . $internship['company_name'] . ' has been submitted successfully.', 'success');

    set_flash_message('success', 'Application submitted successfully! You can track your status in your student dashboard.');
    header("Location: student/applications.php");
    exit();

} catch (Exception $e) {
    set_flash_message('danger', 'System error while submitting application. Please try again.');
    header("Location: internship-details.php?id=" . $internship_id);
    exit();
}
