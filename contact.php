<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token();
    $name = clean_input($_POST['name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $message = clean_input($_POST['message'] ?? '');

    if (!empty($name) && !empty($email) && !empty($message)) {
        set_flash_message('success', 'Thank you, ' . htmlspecialchars($name) . '! Your message has been sent successfully.');
    } else {
        set_flash_message('danger', 'Please fill in all required fields.');
    }
    header("Location: contact.php");
    exit();
}

$page_title = "Contact Us | Smart Student Career Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="bg-dark text-white py-5 mb-5" style="background: linear-gradient(135deg, #001229, #002147);">
    <div class="container text-center">
        <h1 class="fw-bold mb-2">Get In Touch</h1>
        <p class="text-secondary lead mb-0">Have questions about student registration or internship postings? We are here to help.</p>
    </div>
</div>

<div class="container mb-5">
    <?php display_flash_message(); ?>

    <div class="row g-5">
        <div class="col-lg-7">
            <div class="custom-card p-4 p-md-5 bg-white">
                <h3 class="fw-bold mb-4 text-dark"><i class="fas fa-paper-plane text-primary me-2"></i> Send Us A Message</h3>
                <form action="contact.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Your Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Rahul Sharma" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="name@college.edu" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="Inquiry topic...">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Your Message <span class="text-danger">*</span></label>
                        <textarea name="message" rows="5" class="form-control" placeholder="Type your message details here..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg px-4 rounded-pill fw-bold">
                        <i class="fas fa-paper-plane me-2"></i> Submit Inquiry
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="d-flex flex-column gap-4">
                <div class="custom-card p-4 bg-white d-flex align-items-start gap-3">
                    <div class="stat-icon bg-soft-primary text-primary flex-shrink-0"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Placement Cell Address</h6>
                        <p class="text-secondary small mb-0">Training & Placement Office, Admin Building, Department of Computer Science & Engineering.</p>
                    </div>
                </div>

                <div class="custom-card p-4 bg-white d-flex align-items-start gap-3">
                    <div class="stat-icon bg-soft-success text-success flex-shrink-0"><i class="fas fa-envelope"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Email Support</h6>
                        <p class="text-secondary small mb-0">placement@careerportal.edu<br>support@careerportal.edu</p>
                    </div>
                </div>

                <div class="custom-card p-4 bg-white d-flex align-items-start gap-3">
                    <div class="stat-icon bg-soft-warning text-warning flex-shrink-0"><i class="fas fa-phone-alt"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Helpline Phone</h6>
                        <p class="text-secondary small mb-0">+91 98765 43210 (Mon-Fri 9:00 AM - 5:00 PM)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
