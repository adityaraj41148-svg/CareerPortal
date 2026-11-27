<?php
/**
 * Smart Student Career & Internship Management System
 * Student Registration Page
 */

// Include core functions and authentication before any HTML output
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// If user is already authenticated, redirect to their dashboard immediately
if (is_logged_in()) {
    header("Location: " . (is_student() ? 'student/dashboard.php' : 'admin.php'));
    exit();
}

$page_title = "Student Registration | Smart Student Career Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="custom-card bg-white p-4 p-md-5 shadow-lg rounded-4">
                <div class="text-center mb-4">
                    <div class="stat-icon bg-soft-primary text-primary mx-auto mb-3" style="width:64px; height:64px; font-size:1.8rem;">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h2 class="fw-bold text-dark mb-1">Create Student Account</h2>
                    <p class="text-secondary small">Join the portal to apply for top internships and track your career growth</p>
                </div>

                <?php display_flash_message(); ?>

                <form id="registrationForm" action="auth/register_process.php" method="POST">
                    <?php echo csrf_field(); ?>
                    
                    <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-user me-2"></i> Personal & Account Info</h5>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" placeholder="e.g. Aditya Kumar" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="student@example.com" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" id="phone" name="phone" class="form-control" placeholder="10-digit mobile number" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                            <input type="text" name="city" class="form-control" placeholder="e.g. Bangalore" required>
                        </div>
                    </div>

                    <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-university me-2"></i> Academic Details</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">College / University Name <span class="text-danger">*</span></label>
                            <input type="text" name="college_name" class="form-control" placeholder="e.g. National Institute of Technology" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Course / Degree <span class="text-danger">*</span></label>
                            <select name="course" class="form-select" required>
                                <option value="">Select Course</option>
                                <option value="B.Tech Computer Science">B.Tech Computer Science & Engg</option>
                                <option value="B.Tech Information Technology">B.Tech Information Technology</option>
                                <option value="B.Tech Electronics & Comm">B.Tech Electronics & Comm</option>
                                <option value="BCA">BCA (Bachelor of Computer Applications)</option>
                                <option value="MCA">MCA (Master of Computer Applications)</option>
                                <option value="B.Sc Computer Science">B.Sc Computer Science</option>
                                <option value="M.Tech Software Engineering">M.Tech Software Engineering</option>
                                <option value="Other">Other Branch / Degree</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Current Semester <span class="text-danger">*</span></label>
                            <select name="semester" class="form-select" required>
                                <option value="">Select Semester</option>
                                <option value="1st Semester">1st Semester</option>
                                <option value="2nd Semester">2nd Semester</option>
                                <option value="3rd Semester">3rd Semester</option>
                                <option value="4th Semester">4th Semester</option>
                                <option value="5th Semester">5th Semester</option>
                                <option value="6th Semester">6th Semester</option>
                                <option value="7th Semester">7th Semester</option>
                                <option value="8th Semester">8th Semester</option>
                                <option value="Passed Out / Graduated">Passed Out / Graduated</option>
                            </select>
                        </div>
                    </div>

                    <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fas fa-lock me-2"></i> Password</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 6 characters" minlength="6" required>
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-type password" required>
                                <button class="btn btn-outline-secondary toggle-password" type="button" data-target="confirm_password">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold py-3 shadow">
                        Complete Registration <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <p class="mb-0 text-secondary">Already have an account? <a href="login.php" class="fw-bold text-primary text-decoration-none">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
