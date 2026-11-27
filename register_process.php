<?php
/**
 * Smart Student Career & Internship Management System
 * Registration Processor
 */

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../register.php");
    exit();
}

verify_csrf_token();

$full_name    = clean_input($_POST['full_name'] ?? '');
$email        = clean_input($_POST['email'] ?? '');
$phone        = clean_input($_POST['phone'] ?? '');
$city         = clean_input($_POST['city'] ?? '');
$college_name = clean_input($_POST['college_name'] ?? '');
$course       = clean_input($_POST['course'] ?? '');
$semester     = clean_input($_POST['semester'] ?? '');
$password     = $_POST['password'] ?? '';
$confirm_pwd  = $_POST['confirm_password'] ?? '';

if (empty($full_name) || empty($email) || empty($phone) || empty($college_name) || empty($course) || empty($semester) || empty($password)) {
    set_flash_message('danger', 'All required fields must be filled in.');
    header("Location: ../register.php");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash_message('danger', 'Please provide a valid email address.');
    header("Location: ../register.php");
    exit();
}

if ($password !== $confirm_pwd) {
    set_flash_message('danger', 'Passwords do not match. Please verify your password entry.');
    header("Location: ../register.php");
    exit();
}

if (strlen($password) < 6) {
    set_flash_message('danger', 'Password must be at least 6 characters long.');
    header("Location: ../register.php");
    exit();
}

$pdo = getDBConnection();

try {
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->rowCount() > 0) {
        set_flash_message('danger', 'An account with this email address already exists. Please login.');
        header("Location: ../register.php");
        exit();
    }

    $pdo->beginTransaction();

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt_user = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'student', 'active')");
    $stmt_user->execute([$full_name, $email, $hashed_password]);
    $user_id = $pdo->lastInsertId();

    $stmt_student = $pdo->prepare("INSERT INTO students (user_id, full_name, phone, college_name, college, course, semester, city, profile_completion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 30)");
    $stmt_student->execute([$user_id, $full_name, $phone, $college_name, $college_name, $course, $semester, $city]);

    create_notification($user_id, 'Welcome to CareerPortal!', 'Your student profile has been created successfully. Complete your profile and upload your resume to apply for internships.', 'success');
    log_activity('Student registered', 'student', $pdo->lastInsertId(), $full_name . ' (' . $email . ')', $user_id, $full_name);

    $pdo->commit();

    set_flash_message('success', 'Registration successful! You can now log in with your credentials.');
    header("Location: ../login.php");
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash_message('danger', 'An error occurred during registration. Please try again.');
    header("Location: ../register.php");
    exit();
}
