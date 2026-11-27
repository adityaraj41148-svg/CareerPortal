<?php
/**
 * Smart Student Career & Internship Management System
 * Student & User Login Page
 */

// Include core functions and authentication before any HTML output
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// If user is already authenticated, redirect to their appropriate dashboard immediately
if (is_logged_in()) {
    header("Location: " . (is_student() ? 'student/dashboard.php' : 'admin.php'));
    exit();
}

// Handle login POST processing if submitted directly to login.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();

    $email    = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        set_flash_message('danger', 'Please enter both email address and password.');
        header("Location: login.php");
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
                header("Location: login.php");
                exit();
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            if ($remember) {
                $token = bin2hex(random_bytes(16));
                setcookie('remember_token', $token, time() + (86400 * 30), "/", "", false, true);
            }

            if ($user['role'] === 'admin') {
                set_flash_message('success', 'Welcome back, Administrator!');
                header("Location: admin.php");
            } else {
                set_flash_message('success', 'Welcome back to your career portal!');
                header("Location: student/dashboard.php");
            }
            exit();
        } else {
            set_flash_message('danger', 'Invalid email address or password.');
            header("Location: login.php");
            exit();
        }
    } catch (Exception $e) {
        set_flash_message('danger', 'System error during login authentication.');
        header("Location: login.php");
        exit();
    }
}

// Include HTML layout components only after all header/redirect checks are complete
$page_title = "Login | Smart Student Career Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="custom-card bg-white p-4 p-md-5 shadow-lg rounded-4">
                <div class="text-center mb-4">
                    <div class="stat-icon bg-soft-primary text-primary mx-auto mb-3" style="width:64px; height:64px; font-size:1.8rem;">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-1">Welcome Back</h2>
                    <p class="text-secondary small">Login to access your dashboard, applications, and internships</p>
                </div>

                <?php display_flash_message(); ?>

                <form action="auth/login_process.php" method="POST">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="fas fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="fas fa-key"></i></span>
                            <input type="password" id="login_password" name="password" class="form-control" placeholder="Enter your password" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="login_password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label small text-secondary" for="remember">Remember me</label>
                        </div>
                        <a href="auth/forgot-password.php" class="small text-primary text-decoration-none">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold py-3 shadow mb-3">
                        Account Login <i class="fas fa-sign-in-alt ms-2"></i>
                    </button>
                </form>

                <div class="alert alert-light border p-3 rounded-3 mt-3">
                    <small class="fw-bold text-dark d-block mb-1"><i class="fas fa-info-circle text-info me-1"></i> Quick Demo Credentials:</small>
                    <div class="d-flex justify-content-between small text-muted">
                        <span><strong>Student:</strong> student@example.com</span>
                        <span><strong>Pass:</strong> student123</span>
                    </div>
                    <div class="d-flex justify-content-between small text-muted mt-1">
                        <span><strong>Admin:</strong> admin@careerportal.com</span>
                        <span><strong>Pass:</strong> admin123</span>
                    </div>
                </div>

                <div class="text-center mt-4 pt-3 border-top">
                    <p class="mb-0 text-secondary">Don't have a student account? <a href="register.php" class="fw-bold text-primary text-decoration-none">Register here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

