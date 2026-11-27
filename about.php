<?php
$page_title = "About Us | Smart Student Career & Internship Management System";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="bg-dark text-white py-5 mb-5" style="background: linear-gradient(135deg, #001229, #002147);">
    <div class="container text-center">
        <h1 class="fw-bold mb-2">About The Project</h1>
        <p class="text-secondary lead mb-0">Empowering student careers through transparent, tech-driven internship management.</p>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-5 align-items-center mb-5">
        <div class="col-lg-6">
            <span class="badge bg-soft-primary text-primary px-3 py-2 rounded-pill fw-semibold mb-3">Project Vision</span>
            <h2 class="fw-bold mb-3 text-dark">Smart Student Career & Internship Management System</h2>
            <p class="text-secondary leading-relaxed mb-3">
                This application was developed as a college minor project designed with a production-grade architecture. It solves the fragmentation problem in student career development by providing a centralized platform where students can build profiles, upload PDF resumes, manage technical skills, and apply directly to verified internship roles.
            </p>
            <p class="text-secondary leading-relaxed mb-4">
                Administrators can monitor student engagement, review applicant resumes, post new opportunities, and provide instant real-time application feedback.
            </p>

            <div class="row g-3">
                <div class="col-6">
                    <div class="p-3 bg-white rounded-3 border">
                        <i class="fas fa-bullseye text-primary fs-3 mb-2"></i>
                        <h6 class="fw-bold mb-1">Our Mission</h6>
                        <small class="text-muted">Bridge academic learning with hands-on corporate internship experience.</small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 bg-white rounded-3 border">
                        <i class="fas fa-eye text-warning fs-3 mb-2"></i>
                        <h6 class="fw-bold mb-1">Our Vision</h6>
                        <small class="text-muted">Create a seamless, transparent placement environment for every student.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="custom-card p-4 bg-white shadow-lg">
                <h4 class="fw-bold mb-4 border-bottom pb-3"><i class="fas fa-cogs text-warning me-2"></i> Core System Capabilities</h4>
                <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                    <li class="d-flex align-items-start">
                        <div class="badge bg-soft-success text-success p-2 rounded-circle me-3 mt-1"><i class="fas fa-check"></i></div>
                        <div>
                            <strong class="d-block text-dark">Secure Authentication</strong>
                            <span class="text-muted small">Session management, CSRF tokens, and BCRYPT password hashing.</span>
                        </div>
                    </li>
                    <li class="d-flex align-items-start">
                        <div class="badge bg-soft-primary text-primary p-2 rounded-circle me-3 mt-1"><i class="fas fa-check"></i></div>
                        <div>
                            <strong class="d-block text-dark">Resume Upload System</strong>
                            <span class="text-muted small">MIME-validated PDF storage with isolated execution security.</span>
                        </div>
                    </li>
                    <li class="d-flex align-items-start">
                        <div class="badge bg-soft-info text-info p-2 rounded-circle me-3 mt-1"><i class="fas fa-check"></i></div>
                        <div>
                            <strong class="d-block text-dark">Dynamic Application Tracking</strong>
                            <span class="text-muted small">5-stage status workflow (Applied, Under Review, Shortlisted, Accepted, Rejected).</span>
                        </div>
                    </li>
                    <li class="d-flex align-items-start">
                        <div class="badge bg-soft-purple text-purple p-2 rounded-circle me-3 mt-1"><i class="fas fa-check"></i></div>
                        <div>
                            <strong class="d-block text-dark">Automated Notifications</strong>
                            <span class="text-muted small">Real-time alerts sent to student accounts upon administrative status updates.</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
