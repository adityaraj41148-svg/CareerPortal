<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = getDBConnection();
$user = get_logged_user();
$student_id = $user['student_table_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    
    $full_name        = clean_input($_POST['full_name'] ?? '');
    $phone            = clean_input($_POST['phone'] ?? '');
    $college_name     = clean_input($_POST['college_name'] ?? '');
    $course           = clean_input($_POST['course'] ?? '');
    $semester         = clean_input($_POST['semester'] ?? '');
    $city             = clean_input($_POST['city'] ?? '');
    $bio              = clean_input($_POST['bio'] ?? '');
    $career_objective = clean_input($_POST['career_objective'] ?? $bio);
    $education        = clean_input($_POST['education'] ?? '');
    $experience       = clean_input($_POST['experience'] ?? '');
    $certifications   = clean_input($_POST['certifications'] ?? '');
    $linkedin_url     = clean_input($_POST['linkedin_url'] ?? '');
    $github_url       = clean_input($_POST['github_url'] ?? '');

    $profile_photo = $user['profile_photo'] ?? 'default-avatar.svg';
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_photo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
        
        if (in_array($ext, $allowed)) {
            $new_name = 'profile_' . $student_id . '_' . time() . '.' . $ext;
            $upload_dir = __DIR__ . '/../uploads/profiles/';
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $new_name)) {
                $profile_photo = $new_name;
            }
        }
    }

    try {
        $stmt_up = $pdo->prepare("UPDATE students SET 
            full_name = ?, phone = ?, college_name = ?, college = ?, course = ?, semester = ?, city = ?,
            bio = ?, career_objective = ?, education = ?, experience = ?, certifications = ?, 
            linkedin_url = ?, github_url = ?, profile_photo = ?, profile_image = ?
            WHERE id = ?");
        $stmt_up->execute([
            $full_name, $phone, $college_name, $college_name, $course, $semester, $city,
            $career_objective, $career_objective, $education, $experience, $certifications,
            $linkedin_url, $github_url, $profile_photo, $profile_photo, $student_id
        ]);

        if (function_exists('update_profile_completion')) {
            update_profile_completion($student_id);
        }

        set_flash_message('success', 'Profile updated successfully!');
        header("Location: profile.php");
        exit();

    } catch (Exception $e) {
        set_flash_message('danger', 'Error updating profile details.');
    }
}

$stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
$completion_pct = function_exists('update_profile_completion') ? update_profile_completion($student_id) : 75;

$page_title = "My Profile | Student Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="custom-card bg-white p-4 text-center">
                <div class="position-relative d-inline-block mb-3">
                    <img src="../assets/images/default-avatar.svg" alt="Profile Photo" class="rounded-circle shadow border border-3 border-primary" width="120" height="120">
                </div>
                
                <h4 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($student['full_name'] ?? 'Student'); ?></h4>
                <p class="text-muted small mb-2"><i class="fas fa-university me-1 text-primary"></i> <?php echo htmlspecialchars($student['college_name'] ?? 'College'); ?></p>
                <span class="badge bg-soft-primary text-primary px-3 py-1 rounded-pill mb-3"><?php echo htmlspecialchars($student['course'] ?? 'Course'); ?></span>

                <div class="border-top pt-3 text-start">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-semibold text-secondary">Profile Strength</small>
                        <small class="fw-bold text-success"><?php echo $completion_pct; ?>%</small>
                    </div>
                    <div class="progress profile-progress-bar">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $completion_pct; ?>%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="custom-card bg-white p-4 p-md-5">
                <h4 class="fw-bold text-dark mb-4 border-bottom pb-3"><i class="fas fa-user-edit text-primary me-2"></i> Manage Student Profile</h4>

                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>

                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-id-card me-2"></i> Personal Information</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($student['full_name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Email Address (Read-only)</label>
                            <input type="email" class="form-control bg-light text-muted" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                            <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($student['city'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-graduation-cap me-2"></i> Academic Information</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="form-label fw-semibold">College / University Name <span class="text-danger">*</span></label>
                            <input type="text" name="college_name" class="form-control" value="<?php echo htmlspecialchars($student['college_name'] ?? $student['college'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Course / Branch <span class="text-danger">*</span></label>
                            <input type="text" name="course" class="form-control" value="<?php echo htmlspecialchars($student['course'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Current Semester <span class="text-danger">*</span></label>
                            <input type="text" name="semester" class="form-control" value="<?php echo htmlspecialchars($student['semester'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <h5 class="fw-bold text-primary mb-3"><i class="fas fa-briefcase me-2"></i> Bio & Summary</h5>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Bio / Career Objective</label>
                        <textarea name="career_objective" rows="3" class="form-control" placeholder="Write a brief summary..."><?php echo htmlspecialchars($student['career_objective'] ?? $student['bio'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg rounded-pill fw-bold px-4">
                        <i class="fas fa-save me-2"></i> Save Profile Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
