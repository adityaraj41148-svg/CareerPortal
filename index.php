<?php
// Define Page Title
$page_title = "Smart Student Career & Internship Management System | Home";

// Include Core Database & Security Modules First
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Initialize Database Connection
$pdo = getDBConnection();

// Include Header & Navigation Components
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// ----------------------------------------------------
// FETCH LATEST ACTIVE INTERNSHIPS FROM DATABASE
// ----------------------------------------------------
$latest_internships = [];
if ($pdo) {
    try {
        $stmt_latest = $pdo->prepare("SELECT * FROM internships WHERE LOWER(status) = 'active' ORDER BY created_at DESC LIMIT 6");
        $stmt_latest->execute();
        $latest_internships = $stmt_latest->fetchAll();
    } catch (PDOException $e) {
        error_log("Database error in index.php (latest_internships): " . $e->getMessage());
        $latest_internships = [];
    }
}

// ----------------------------------------------------
// FETCH SYSTEM STATISTICS FROM DATABASE
// ----------------------------------------------------
$stat_internships = 0;
$stat_students = 0;
$stat_applications = 0;
$stat_placed = 0;

if ($pdo) {
    try {
        $stat_internships  = (int) ($pdo->query("SELECT COUNT(*) FROM internships WHERE LOWER(status) = 'active'")->fetchColumn() ?? 0);
        $stat_students     = (int) ($pdo->query("SELECT COUNT(*) FROM students")->fetchColumn() ?? 0);
        $stat_applications = (int) ($pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn() ?? 0);
        $stat_placed       = (int) ($pdo->query("SELECT COUNT(*) FROM applications WHERE LOWER(status) = 'accepted'")->fetchColumn() ?? 0);
    } catch (PDOException $e) {
        error_log("Database error in index.php (statistics): " . $e->getMessage());
    }
}
?>

<!-- Hero Section -->
<section class="hero-section text-white">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-semibold mb-3">
                    <i class="fas fa-rocket me-1"></i> Student Career Portal
                </span>

                <h1 class="hero-title mb-3">
                    Build Your Career.<br>
                    <span class="text-warning">Find Your Opportunity.</span>
                </h1>

                <p class="hero-subtitle mb-4">
                    Discover internships, improve your skills and manage your career journey from one platform. Designed for ambitious students ready to excel.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="internships.php" class="btn btn-warning btn-lg px-4 py-3 rounded-pill shadow-lg text-dark fw-bold">
                        <i class="fas fa-search me-2"></i> Explore Internships
                    </a>

                    <?php if (!is_logged_in()): ?>
                        <a href="register.php" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill">
                            <i class="fas fa-user-plus me-2"></i> Create Account
                        </a>
                    <?php else: ?>
                        <a href="<?php echo is_student() ? 'student/dashboard.php' : 'admin.php'; ?>" class="btn btn-outline-light btn-lg px-4 py-3 rounded-pill">
                            <i class="fas fa-tachometer-alt me-2"></i> Go to Dashboard
                        </a>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-4 text-light small pt-2">
                    <div><i class="fas fa-check-circle text-success me-1"></i> Verified Companies</div>
                    <div><i class="fas fa-check-circle text-success me-1"></i> Free for Students</div>
                    <div><i class="fas fa-check-circle text-success me-1"></i> Real-time Application Tracking</div>
                </div>
            </div>

            <!-- Quick Internship Search Card -->
            <div class="col-lg-5">
                <div class="card border-0 bg-dark text-white rounded-4 shadow-lg p-4" style="background: rgba(0, 18, 41, 0.95) !important; border: 1px solid rgba(255,255,255,0.15) !important;">
                    <div class="card-body">
                        <h5 class="fw-bold text-warning mb-3">
                            <i class="fas fa-search me-2"></i> Quick Internship Search
                        </h5>

                        <form action="internships.php" method="GET">
                            <div class="mb-3">
                                <label class="form-label small text-secondary">Keyword / Skill / Role</label>
                                <input type="text" name="search" class="form-control bg-dark text-white border-secondary" placeholder="e.g. Web Developer, Python, PHP">
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Location</label>
                                    <select name="location" class="form-select bg-dark text-white border-secondary">
                                        <option value="">All Locations</option>
                                        <option value="Bangalore">Bangalore</option>
                                        <option value="Mumbai">Mumbai</option>
                                        <option value="Hyderabad">Hyderabad</option>
                                        <option value="Pune">Pune</option>
                                        <option value="Remote">Remote / WFH</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small text-secondary">Work Type</label>
                                    <select name="work_type" class="form-select bg-dark text-white border-secondary">
                                        <option value="">All Types</option>
                                        <option value="In-Office">In-Office</option>
                                        <option value="Work from Home">Work from Home</option>
                                        <option value="Hybrid">Hybrid</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-warning w-100 fw-bold py-2 rounded-3 text-dark">
                                Find Opportunities <i class="fas fa-arrow-right ms-1"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- System Flash Message Container -->
<div class="container mt-4">
    <?php display_flash_message(); ?>
</div>

<!-- Section: Why Choose Us -->
<section class="py-5">
    <div class="container">
        <div class="text-center section-title mx-auto" style="max-width:700px;">
            <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill fw-semibold mb-2">Platform Highlights</span>
            <h2>Why Choose Our Career System</h2>
            <p>Empowering students with verified internship listings, resume management, and application tracking.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center h-100">
                    <div class="stat-icon bg-soft-primary text-primary mx-auto mb-3"><i class="fas fa-building"></i></div>
                    <h5 class="fw-bold mb-2">Verified Postings</h5>
                    <p class="text-muted small mb-0">Access genuine internship opportunities managed by campus administrators.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center h-100">
                    <div class="stat-icon bg-soft-success text-success mx-auto mb-3"><i class="fas fa-file-pdf"></i></div>
                    <h5 class="fw-bold mb-2">Resume Vault</h5>
                    <p class="text-muted small mb-0">Upload and manage your PDF resume securely in one centralized place.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center h-100">
                    <div class="stat-icon bg-soft-warning text-warning mx-auto mb-3"><i class="fas fa-tasks"></i></div>
                    <h5 class="fw-bold mb-2">Application Tracking</h5>
                    <p class="text-muted small mb-0">Track application stages live: Applied, Under Review, Shortlisted, Accepted, or Rejected.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="custom-card p-4 text-center h-100">
                    <div class="stat-icon bg-soft-purple text-purple mx-auto mb-3"><i class="fas fa-bell"></i></div>
                    <h5 class="fw-bold mb-2">Instant Alerts</h5>
                    <p class="text-muted small mb-0">Receive real-time notification alerts whenever your application status updates.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Latest Active Internships -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <span class="badge bg-soft-success text-success px-3 py-2 rounded-pill fw-semibold mb-2">Featured Opportunities</span>
                <h2 class="mb-0 fw-bold">Latest Internship Postings</h2>
            </div>
            <a href="internships.php" class="btn btn-outline-primary rounded-pill mt-3 mt-md-0 fw-semibold">
                View All Internships <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php if (empty($latest_internships)): ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-briefcase text-muted fs-1 mb-3 d-block"></i>
                    <p class="text-muted">No active internships posted yet. Check back soon!</p>
                </div>
            <?php else: ?>
                <?php foreach ($latest_internships as $item): ?>
                    <?php
                    $company  = !empty($item['company_name']) ? (string)$item['company_name'] : 'Company';
                    $title    = !empty($item['title']) ? (string)$item['title'] : 'Internship Opportunity';
                    $stipend  = !empty($item['stipend']) ? (string)$item['stipend'] : 'N/A';
                    $location = !empty($item['location']) ? (string)$item['location'] : 'Remote';
                    $duration = !empty($item['duration']) ? (string)$item['duration'] : 'Flexible';
                    $wtype    = !empty($item['work_type']) ? (string)$item['work_type'] : 'In-Office';
                    $int_id   = isset($item['id']) ? (int) $item['id'] : 0;
                    $desc     = !empty($item['description']) ? (string)$item['description'] : '';
                    $desc_trimmed = (mb_strlen($desc) > 120) ? mb_substr($desc, 0, 120) . '...' : $desc;
                    $first_letter = mb_substr(trim($company), 0, 1);
                    if ($first_letter === '') $first_letter = 'C';
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="custom-card internship-card p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="company-logo-placeholder">
                                        <?php echo htmlspecialchars(strtoupper($first_letter)); ?>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($title); ?></h5>
                                        <p class="text-muted small mb-0"><i class="fas fa-building text-primary me-1"></i> <?php echo htmlspecialchars($company); ?></p>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php echo get_work_type_badge($wtype); ?>
                                    <span class="badge bg-light text-dark border"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?php echo htmlspecialchars($location); ?></span>
                                    <span class="badge bg-light text-dark border"><i class="fas fa-clock text-info me-1"></i> <?php echo htmlspecialchars($duration); ?></span>
                                </div>

                                <p class="text-secondary small mb-3">
                                    <?php echo htmlspecialchars($desc_trimmed); ?>
                                </p>

                                <div class="mb-3">
                                    <small class="text-muted d-block mb-1">Required Skills:</small>
                                    <?php
                                    $req_skills = !empty($item['required_skills']) ? explode(',', $item['required_skills']) : [];
                                    if (!empty($req_skills)):
                                        foreach (array_slice($req_skills, 0, 3) as $sk):
                                            $sk_clean = trim($sk);
                                            if ($sk_clean === '') continue;
                                    ?>
                                            <span class="badge bg-soft-primary me-1 mb-1"><?php echo htmlspecialchars($sk_clean); ?></span>
                                        <?php endforeach;
                                    else: ?>
                                        <span class="text-muted small">General Skills</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                                <div>
                                    <small class="text-muted d-block">Stipend</small>
                                    <span class="stipend-tag"><?php echo htmlspecialchars($stipend); ?></span>
                                </div>
                                <a href="internship-details.php?id=<?php echo $int_id; ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                    View Details <i class="fas fa-chevron-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Section: Statistics Counter -->
<section class="py-5 bg-dark text-white">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <div class="stat-value text-warning mb-2"><?php echo number_format($stat_internships); ?>+</div>
                    <div class="stat-label text-light">Active Internships</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <div class="stat-value text-info mb-2"><?php echo number_format($stat_students); ?>+</div>
                    <div class="stat-label text-light">Registered Students</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <div class="stat-value text-success mb-2"><?php echo number_format($stat_applications); ?>+</div>
                    <div class="stat-label text-light">Applications Submitted</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3">
                    <div class="stat-value mb-2" style="color: #f43f5e;"><?php echo number_format($stat_placed); ?>+</div>
                    <div class="stat-label text-light">Students Placed</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: How It Works -->
<section class="py-5">
    <div class="container">
        <div class="text-center section-title mx-auto" style="max-width:700px;">
            <span class="badge bg-soft-info text-info px-3 py-2 rounded-pill fw-semibold mb-2">Step-by-Step Guide</span>
            <h2>How It Works</h2>
            <p>Your journey from student to successful intern in four quick and simple steps.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="text-center p-3">
                    <div class="rounded-circle bg-primary text-white mx-auto d-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:60px; height:60px;">1</div>
                    <h5 class="fw-bold">Create Account</h5>
                    <p class="text-muted small">Register with your student details, course, and college information.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="text-center p-3">
                    <div class="rounded-circle bg-primary text-white mx-auto d-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:60px; height:60px;">2</div>
                    <h5 class="fw-bold">Build Profile & Resume</h5>
                    <p class="text-muted small">Upload your PDF resume, specify technical skills, and add academic details.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="text-center p-3">
                    <div class="rounded-circle bg-primary text-white mx-auto d-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:60px; height:60px;">3</div>
                    <h5 class="fw-bold">Search & Apply</h5>
                    <p class="text-muted small">Filter internships by domain, work type, location, and apply with cover letter.</p>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="text-center p-3">
                    <div class="rounded-circle bg-success text-white mx-auto d-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:60px; height:60px;">4</div>
                    <h5 class="fw-bold">Track & Get Selected</h5>
                    <p class="text-muted small">Receive real-time notifications on application status changes and acceptance.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section: Call to Action -->
<section class="py-5" style="background: linear-gradient(135deg, #001229, #002147);">
    <div class="container text-center text-white py-4">
        <h2 class="fw-bold mb-3">Ready to Start Your Internship Journey?</h2>
        <p class="lead mb-4 text-light" style="max-width: 600px; margin: 0 auto;">Join hundreds of students currently advancing their careers through our platform.</p>
        <?php if (!is_logged_in()): ?>
            <a href="register.php" class="btn btn-warning btn-lg px-5 py-3 rounded-pill fw-bold shadow text-dark">
                Register as Student Now <i class="fas fa-user-plus ms-2"></i>
            </a>
        <?php else: ?>
            <?php if (is_admin()): ?>
                <a href="admin.php" class="btn btn-warning btn-lg px-5 py-3 rounded-pill fw-bold shadow text-dark">
                    Go to Admin Dashboard <i class="fas fa-tachometer-alt ms-2"></i>
                </a>
            <?php else: ?>
                <a href="student/dashboard.php" class="btn btn-warning btn-lg px-5 py-3 rounded-pill fw-bold shadow text-dark">
                    Go to Student Dashboard <i class="fas fa-tachometer-alt ms-2"></i>
                </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>