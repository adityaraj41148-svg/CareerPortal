<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $email = clean_input($_POST['email'] ?? '');
    set_flash_message('info', 'If an account exists for ' . htmlspecialchars($email) . ', password reset instructions have been dispatched to your email.');
    header("Location: ../login.php");
    exit();
}

$page_title = "Forgot Password | Smart Student Career Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="custom-card bg-white p-4 p-md-5 shadow-lg rounded-4">
                <div class="text-center mb-4">
                    <div class="stat-icon bg-soft-primary text-primary mx-auto mb-3" style="width:64px; height:64px; font-size:1.8rem;">
                        <i class="fas fa-key"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-1">Reset Password</h2>
                    <p class="text-secondary small">Enter your email address to receive password reset instructions</p>
                </div>

                <?php display_flash_message(); ?>

                <form action="forgot-password.php" method="POST">
                    <?php echo csrf_field(); ?>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="fas fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold py-3 shadow mb-3">
                        Send Reset Instructions <i class="fas fa-paper-plane ms-2"></i>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <a href="../login.php" class="small text-primary text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Return to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
