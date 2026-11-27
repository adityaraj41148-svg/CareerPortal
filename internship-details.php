<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$id = intval($_GET['id'] ?? 0);
$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT * FROM internships WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$internship = $stmt->fetch();

if (!$internship) {
    set_flash_message('danger', 'Internship not found or has been removed.');
    header("Location: internships.php");
    exit();
}

$page_title = htmlspecialchars($internship['title'] ?? 'Internship Details') . " | Smart Student Career Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$user = get_logged_user();
$already_applied = false;
$existing_application = null;
$has_resume = false;

if (is_student() && $user) {
    $student_id = $user['student_table_id'];

    $stmt_app = $pdo->prepare("SELECT * FROM applications WHERE student_id = ? AND internship_id = ? LIMIT 1");
    $stmt_app->execute([$student_id, $id]);
    $existing_application = $stmt_app->fetch();
    if ($existing_application) {
        $already_applied = true;
    }

    $stmt_res = $pdo->prepare("SELECT COALESCE(resume_file, resume) FROM students WHERE id = ?");
    $stmt_res->execute([$student_id]);
    $res_file = $stmt_res->fetchColumn();
    if (!empty($res_file)) {
        $has_resume = true;
    }
}
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                    <div class="custom-card internship-main-card bg-white p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="company-logo-placeholder" style="width:64px; height:64px; font-size:1.8rem;">
                                <?php echo strtoupper(substr($internship['company_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h2 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($internship['title']); ?></h2>
                                <h5 class="text-primary mb-0"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($internship['company_name']); ?></h5>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-4 pb-3 border-bottom">
                            <?php echo get_work_type_badge($internship['work_type']); ?>
                            <span class="badge bg-light text-dark border px-3 py-2"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?php echo htmlspecialchars($internship['location']); ?></span>
                            <span class="badge bg-light text-dark border px-3 py-2"><i class="fas fa-clock text-info me-1"></i> Duration: <?php echo htmlspecialchars($internship['duration']); ?></span>
                            <span class="badge bg-light text-dark border px-3 py-2"><i class="fas fa-calendar-alt text-warning me-1"></i> Deadline: <?php echo date('M d, Y', strtotime($internship['deadline'] ?? $internship['application_deadline'])); ?></span>
                        </div>

                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-align-left text-primary me-2"></i> Role Description & Responsibilities</h5>
                        <div class="text-secondary leading-relaxed mb-4" style="white-space: pre-wrap; font-size:1.02rem;"><?php echo htmlspecialchars($internship['description']); ?></div>

                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-tools text-success me-2"></i> Required Technical Skills</h5>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <?php
                            $skills = explode(',', $internship['required_skills']);
                            foreach ($skills as $sk):
                            ?>
                                <span class="badge bg-soft-primary fs-6 px-3 py-2 rounded-pill"><?php echo htmlspecialchars(trim($sk)); ?></span>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($internship['eligibility'])): ?>
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-user-check text-info me-2"></i> Eligibility Criteria</h5>
                            <div class="p-3 bg-light rounded-3 text-secondary mb-4 border" style="white-space: pre-wrap;"><?php echo htmlspecialchars($internship['eligibility']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-4">
                        <div class="custom-card bg-white p-4 internship-sidebar-card">
                            <h5 class="fw-bold text-dark mb-3">Application Summary</h5>

                            <div class="p-3 bg-light rounded-3 mb-4 border">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small">Stipend:</span>
                                    <strong class="text-success fs-5"><?php echo htmlspecialchars($internship['stipend']); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small">Location:</span>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($internship['location']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted small">Work Type:</span>
                                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($internship['work_type']); ?></span>
                                </div>
                            </div>

                            <?php if ($already_applied): ?>
                                <div class="alert alert-success border-0 shadow-sm text-center mb-0">
                                    <i class="fas fa-check-circle fs-2 text-success mb-2 d-block"></i>
                                    <strong class="d-block text-dark">Already Applied!</strong>
                                    <small class="text-muted d-block mb-2">Applied on <?php echo date('M d, Y', strtotime($existing_application['applied_at'])); ?></small>
                                    <div><?php echo get_status_badge($existing_application['status']); ?></div>
                                    <a href="student/applications.php" class="btn btn-sm btn-outline-success rounded-pill mt-3 w-100">Track Application</a>
                                </div>
                            <?php elseif (!is_logged_in()): ?>
                                <div class="text-center">
                                    <p class="text-muted small mb-3">Login to your student account to apply for this internship.</p>
                                    <a href="login.php" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold shadow">
                                        <i class="fas fa-sign-in-alt me-1"></i> Login to Apply
                                    </a>
                                </div>
                            <?php elseif (is_admin()): ?>
                                <div class="alert alert-info text-center mb-0">
                                    <i class="fas fa-user-shield me-1"></i> Logged in as Administrator.
                                </div>
                            <?php elseif (!$has_resume): ?>
                                <div class="alert alert-warning border-0 text-center mb-0">
                                    <i class="fas fa-exclamation-triangle fs-3 text-warning mb-2 d-block"></i>
                                    <strong class="d-block text-dark mb-1">Resume Upload Required</strong>
                                    <p class="text-secondary small mb-3">Please upload your resume before applying for internships.</p>
                                    <a href="student/resume.php" class="btn btn-warning btn-md w-100 rounded-pill fw-bold text-dark">
                                        <i class="fas fa-upload me-1"></i> Upload Resume
                                    </a>
                                </div>
                            <?php else: ?>
                                <button type="button" class="btn btn-warning btn-lg w-100 rounded-pill fw-bold py-3 shadow text-dark" data-bs-toggle="modal" data-bs-target="#applyModal">
                                    Apply Now <i class="fas fa-paper-plane ms-2"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (is_student() && !$already_applied && $has_resume): ?>
                <div class="modal fade" id="applyModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content rounded-4 border-0 shadow-lg">
                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title fw-bold"><i class="fas fa-paper-plane text-warning me-2"></i> Submit Internship Application</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="apply.php" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="internship_id" value="<?php echo $internship['id']; ?>">

                                <div class="modal-body p-4">
                                    <div class="alert alert-light border p-3 rounded-3 mb-4">
                                        <strong class="d-block text-dark"><?php echo htmlspecialchars($internship['title']); ?></strong>
                                        <small class="text-muted"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($internship['company_name']); ?> | <?php echo htmlspecialchars($internship['location']); ?></small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-dark">Cover Letter / Note to Hiring Manager <span class="text-danger">*</span></label>
                                        <textarea name="cover_letter" rows="5" class="form-control" placeholder="Explain why you are a great fit for this internship role..." required></textarea>
                                    </div>
                                </div>

                                <div class="modal-footer bg-light border-0">
                                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-warning rounded-pill px-5 fw-bold text-dark">Confirm & Submit Application</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php require_once __DIR__ . '/includes/footer.php'; ?>