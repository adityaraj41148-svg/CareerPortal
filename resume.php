<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = getDBConnection();
$user = get_logged_user();
$student_id = $user['student_table_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    
    if (isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['resume_file'];
        $fileName = $file['name'];
        $fileTmp = $file['tmp_name'];
        $fileSize = $file['size'];
        
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx'];

        if (!in_array($fileExt, $allowed)) {
            set_flash_message('danger', 'Only PDF, DOC, or DOCX files are permitted.');
            header("Location: resume.php");
            exit();
        }

        if ($fileSize > (5 * 1024 * 1024)) {
            set_flash_message('danger', 'File size exceeds maximum 5MB limit.');
            header("Location: resume.php");
            exit();
        }

        $stmt_old = $pdo->prepare("SELECT COALESCE(resume_file, resume) FROM students WHERE id = ?");
        $stmt_old->execute([$student_id]);
        $old_resume = $stmt_old->fetchColumn();

        $upload_dir = __DIR__ . '/../uploads/resumes/';
        if ($old_resume && file_exists($upload_dir . $old_resume)) {
            @unlink($upload_dir . $old_resume);
        }

        $new_filename = 'resume_' . $student_id . '_' . bin2hex(random_bytes(6)) . '.' . $fileExt;
        
        if (move_uploaded_file($fileTmp, $upload_dir . $new_filename) || copy($fileTmp, $upload_dir . $new_filename)) {
            $stmt_up = $pdo->prepare("UPDATE students SET resume_file = ?, resume = ? WHERE id = ?");
            $stmt_up->execute([$new_filename, $new_filename, $student_id]);
            
            if (function_exists('update_profile_completion')) {
                update_profile_completion($student_id);
            }
            set_flash_message('success', 'Resume uploaded and saved successfully!');
        } else {
            set_flash_message('danger', 'Failed to save resume file on server.');
        }
    } else {
        set_flash_message('danger', 'Please select a valid file to upload.');
    }
    header("Location: resume.php");
    exit();
}

$stmt = $pdo->prepare("SELECT COALESCE(resume_file, resume) as active_resume, full_name FROM students WHERE id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();
$active_resume = $student['active_resume'] ?? '';
$resume_exists = !empty($active_resume) && file_exists(__DIR__ . '/../uploads/resumes/' . $active_resume);

$page_title = "Resume Management | Student Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="custom-card bg-white p-4 p-md-5">
                <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
                    <h4 class="fw-bold text-dark mb-0"><i class="fas fa-file-pdf text-danger me-2"></i> Student Resume Vault</h4>
                    <span class="badge bg-soft-info text-info"><i class="fas fa-shield-alt me-1"></i> Format Security Active</span>
                </div>

                <?php if ($resume_exists): ?>
                    <div class="alert alert-success border-0 shadow-sm d-flex align-items-center justify-content-between p-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-check-circle fs-2 text-success"></i>
                            <div>
                                <strong class="d-block text-dark">Uploaded Resume File Active</strong>
                                <small class="text-muted">File: <code><?php echo htmlspecialchars($active_resume); ?></code></small>
                            </div>
                        </div>
                        <a href="../uploads/resumes/<?php echo htmlspecialchars($active_resume); ?>" target="_blank" class="btn btn-success btn-sm px-3 rounded-pill fw-bold">
                            <i class="fas fa-external-link-alt me-1"></i> View Resume
                        </a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center gap-3 p-3 mb-4">
                        <i class="fas fa-exclamation-triangle fs-2 text-warning"></i>
                        <div>
                            <strong class="d-block text-dark">No Resume Uploaded Yet</strong>
                            <small class="text-secondary">Upload your PDF or DOC resume to apply for internships.</small>
                        </div>
                    </div>
                <?php endif; ?>

                <form action="resume.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>

                    <div class="card border-dashed p-4 text-center bg-light mb-4 rounded-3" style="border: 2px dashed #cbd5e1;">
                        <i class="fas fa-cloud-upload-alt text-primary display-3 mb-3"></i>
                        <h5 class="fw-bold text-dark mb-2"><?php echo $resume_exists ? 'Replace Existing Resume' : 'Upload New Resume (PDF/DOC/DOCX)'; ?></h5>
                        <p class="text-muted small mb-3">PDF, DOC, or DOCX formats accepted. Maximum file size is 5MB.</p>

                        <div class="col-md-8 mx-auto">
                            <input type="file" id="resume_file" name="resume_file" class="form-control" accept=".pdf,.doc,.docx" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-4">Back to Dashboard</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                            <i class="fas fa-upload me-2"></i> <?php echo $resume_exists ? 'Upload & Replace Resume' : 'Save Resume'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
