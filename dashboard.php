<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = getDBConnection();
$user = get_logged_user();
$student_id = $user['student_table_id'] ?? 0;

// Recalculate profile completion
$completion_pct = function_exists('update_profile_completion') ? update_profile_completion($student_id) : 50;

// Application Statistics
$stmt_total = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
$stmt_total->execute([$student_id]);
$total_apps = $stmt_total->fetchColumn();

$stmt_pending = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('Applied', 'Under Review')");
$stmt_pending->execute([$student_id]);
$pending_apps = $stmt_pending->fetchColumn();

$stmt_accepted = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('Accepted', 'Shortlisted')");
$stmt_accepted->execute([$student_id]);
$accepted_apps = $stmt_accepted->fetchColumn();

$stmt_rejected = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'Rejected'");
$stmt_rejected->execute([$student_id]);
$rejected_apps = $stmt_rejected->fetchColumn();

// Fetch Recent Applications
$stmt_recent_apps = $pdo->prepare("SELECT a.*, i.title as internship_title, i.company_name, i.location, i.work_type 
    FROM applications a 
    JOIN internships i ON a.internship_id = i.id 
    WHERE a.student_id = ? 
    ORDER BY a.applied_at DESC LIMIT 5");
$stmt_recent_apps->execute([$student_id]);
$recent_applications = $stmt_recent_apps->fetchAll();

// Fetch Recent Matching Internships
$stmt_rec = $pdo->query("SELECT * FROM internships WHERE status = 'Active' ORDER BY id DESC LIMIT 3");
$recent_internships = $stmt_rec->fetchAll();

$page_title = "Student Dashboard | Smart Student Career Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <div class="card border-0 bg-dark text-white rounded-4 shadow-lg mb-4 overflow-hidden" style="background: linear-gradient(135deg, #001229 0%, #002147 100%);">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold mb-2">Student Dashboard</span>
                    <h2 class="fw-bold mb-2">Welcome Back, <?php echo htmlspecialchars($user['student_name'] ?? 'Student'); ?>! 👋</h2>
                    <p class="text-secondary mb-4">Manage your profile, track active applications, and explore new internship opportunities.</p>

                    <div class="bg-white bg-opacity-10 p-3 rounded-3 border border-secondary" style="max-width: 500px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small text-light fw-semibold">Profile Completion Status</span>
                            <span class="badge bg-warning text-dark fw-bold"><?php echo $completion_pct; ?>%</span>
                        </div>
                        <div class="progress profile-progress-bar bg-secondary">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo $completion_pct; ?>%;" aria-valuenow="<?php echo $completion_pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <?php if ($completion_pct < 100): ?>
                            <small class="text-warning mt-2 d-block fs-7">
                                <i class="fas fa-exclamation-circle me-1"></i> Add your resume & skills to reach 100% completion! 
                                <a href="profile.php" class="text-white fw-bold text-decoration-underline ms-1">Update Profile</a>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4 text-center d-none d-lg-block">
                    <img src="../assets/images/default-avatar.svg" alt="Avatar" class="rounded-circle shadow-lg border border-3 border-warning" width="120" height="120">
                </div>
            </div>
        </div>
    </div>

    <!-- Stat Widgets Grid -->
    <div class="row g-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div>
                    <div class="stat-value"><?php echo $total_apps; ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
                <div class="stat-icon bg-soft-primary text-primary">
                    <i class="fas fa-paper-plane"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-warning"><?php echo $pending_apps; ?></div>
                    <div class="stat-label">In Review / Pending</div>
                </div>
                <div class="stat-icon bg-soft-warning text-warning">
                    <i class="fas fa-hourglass-half"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-success"><?php echo $accepted_apps; ?></div>
                    <div class="stat-label">Accepted / Shortlisted</div>
                </div>
                <div class="stat-icon bg-soft-success text-success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div>
                    <div class="stat-value text-danger"><?php echo $rejected_apps; ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
                <div class="stat-icon bg-soft-danger text-danger" style="background:#ffe4e6; color:#e11d48;">
                    <i class="fas fa-times-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Cards -->
    <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-th-large text-primary me-2"></i> Quick Actions</h5>
    <div class="row g-3 mb-5">
        <div class="col-6 col-md-4 col-lg-2">
            <a href="profile.php" class="text-decoration-none">
                <div class="custom-card p-3 text-center h-100">
                    <i class="fas fa-user-circle fs-2 text-primary mb-2"></i>
                    <h6 class="fw-bold text-dark mb-0">My Profile</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="resume.php" class="text-decoration-none">
                <div class="custom-card p-3 text-center h-100">
                    <i class="fas fa-file-pdf fs-2 text-danger mb-2"></i>
                    <h6 class="fw-bold text-dark mb-0">My Resume</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="../internships.php" class="text-decoration-none">
                <div class="custom-card p-3 text-center h-100">
                    <i class="fas fa-search-location fs-2 text-warning mb-2"></i>
                    <h6 class="fw-bold text-dark mb-0">Find Internships</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="applications.php" class="text-decoration-none">
                <div class="custom-card p-3 text-center h-100">
                    <i class="fas fa-clipboard-list fs-2 text-info mb-2"></i>
                    <h6 class="fw-bold text-dark mb-0">Applications</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="skills.php" class="text-decoration-none">
                <div class="custom-card p-3 text-center h-100">
                    <i class="fas fa-tools fs-2 text-success mb-2"></i>
                    <h6 class="fw-bold text-dark mb-0">My Skills</h6>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <a href="notifications.php" class="text-decoration-none">
                <div class="custom-card p-3 text-center h-100">
                    <i class="fas fa-bell fs-2 text-purple mb-2" style="color: #9333ea;"></i>
                    <h6 class="fw-bold text-dark mb-0">Notifications</h6>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Applications & Featured Internships -->
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="custom-card bg-white p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-history text-primary me-2"></i> Recent Applications</h5>
                    <a href="applications.php" class="btn btn-sm btn-outline-primary rounded-pill">View All</a>
                </div>

                <?php if (empty($recent_applications)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fs-1 mb-2"></i>
                        <p class="mb-0">You have not applied for any internships yet.</p>
                        <a href="../internships.php" class="btn btn-sm btn-warning rounded-pill mt-3 text-dark fw-bold">Browse Internships</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Internship / Company</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_applications as $app): ?>
                                    <tr>
                                        <td>
                                            <strong class="d-block text-dark"><?php echo htmlspecialchars($app['internship_title']); ?></strong>
                                            <small class="text-muted"><i class="fas fa-building text-secondary me-1"></i> <?php echo htmlspecialchars($app['company_name']); ?></small>
                                        </td>
                                        <td><small class="text-muted"><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></small></td>
                                        <td><?php echo get_status_badge($app['status']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="custom-card bg-white p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-star text-warning me-2"></i> Recommended Opportunities</h5>
                    <a href="../internships.php" class="btn btn-sm btn-outline-secondary rounded-pill">Explore</a>
                </div>

                <div class="d-flex flex-column gap-3">
                    <?php foreach ($recent_internships as $item): ?>
                        <div class="p-3 border rounded-3 bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <strong class="d-block text-dark mb-1"><?php echo htmlspecialchars($item['title']); ?></strong>
                                <div class="small text-muted mb-1"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($item['company_name']); ?></div>
                                <span class="badge bg-soft-primary"><?php echo htmlspecialchars($item['stipend']); ?></span>
                            </div>
                            <a href="../internship-details.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary rounded-pill">View</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
