<?php
$base_url = get_base_url();
?>
</div> <!-- End of .main-content -->

<!-- Main Footer -->
<footer class="footer-custom">
    <div class="container">
        <div class="row g-4">
            <!-- Col 1: About Project -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <i class="fas fa-graduation-cap text-warning fs-2 me-2"></i>
                    <span class="fs-4 text-white fw-bold">CareerPortal</span>
                </div>
                <p class="text-secondary mb-3">
                    Smart Student Career & Internship Management System designed to bridge the gap between ambitious students and top internship opportunities.
                </p>
                <div class="d-flex gap-3 social-links">
                    <a href="https://linkedin.com" target="_blank" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px; height:36px;"><i class="fab fa-linkedin-in"></i></a>
                    <a href="https://github.com" target="_blank" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px; height:36px;"><i class="fab fa-github"></i></a>
                    <a href="https://twitter.com" target="_blank" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px; height:36px;"><i class="fab fa-x-twitter"></i></a>
                    <a href="https://instagram.com" target="_blank" class="btn btn-sm btn-outline-light rounded-circle" style="width:36px; height:36px;"><i class="fab fa-instagram"></i></a>
                </div>
            </div>

            <!-- Col 2: Quick Links -->
            <div class="col-lg-2 col-md-6">
                <h5>Quick Links</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="<?php echo $base_url; ?>index.php"><i class="fas fa-angle-right me-1 text-warning"></i> Home</a></li>
                    <li><a href="<?php echo $base_url; ?>internships.php"><i class="fas fa-angle-right me-1 text-warning"></i> Internships</a></li>
                    <li><a href="<?php echo $base_url; ?>about.php"><i class="fas fa-angle-right me-1 text-warning"></i> About Us</a></li>
                    <li><a href="<?php echo $base_url; ?>contact.php"><i class="fas fa-angle-right me-1 text-warning"></i> Contact Us</a></li>
                    <li><a href="<?php echo $base_url; ?>register.php"><i class="fas fa-angle-right me-1 text-warning"></i> Register</a></li>
                </ul>
            </div>

            <!-- Col 3: Portal Access -->
            <div class="col-lg-3 col-md-6">
                <h5>Portal Access</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="<?php echo $base_url; ?>login.php"><i class="fas fa-user-graduate me-1 text-warning"></i> Student Login</a></li>
                    <li><a href="<?php echo $base_url; ?>student/dashboard.php"><i class="fas fa-tachometer-alt me-1 text-warning"></i> Student Dashboard</a></li>
                    <li><a href="<?php echo $base_url; ?>admin/login.php"><i class="fas fa-user-shield me-1 text-warning"></i> Admin Portal</a></li>
                    <li><a href="<?php echo $base_url; ?>student/resume.php"><i class="fas fa-file-pdf me-1 text-warning"></i> Resume Management</a></li>
                </ul>
            </div>

            <!-- Col 4: Contact Information -->
            <div class="col-lg-3 col-md-6">
                <h5>Contact Info</h5>
                <ul class="list-unstyled text-secondary d-flex flex-column gap-2 mb-0">
                    <li><i class="fas fa-map-marker-alt me-2 text-warning"></i> Department of Computer Science & Engineering</li>
                    <li><i class="fas fa-envelope me-2 text-warning"></i> support@careerportal.edu</li>
                    <li><i class="fas fa-phone-alt me-2 text-warning"></i> +91 98765 43210</li>
                    <li><i class="fas fa-clock me-2 text-warning"></i> Mon - Fri: 9:00 AM - 5:00 PM</li>
                </ul>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <p class="mb-0 text-secondary small">&copy; <?php echo date('Y'); ?> <strong>CareerPortal</strong> - College Minor Project. Designed for Real-World Deployment.</p>
            <p class="mb-0 text-secondary small">Built with PHP 8, MySQL, Bootstrap 5 & FontAwesome.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="<?php echo $base_url; ?>assets/js/script.js"></script>
</body>
</html>
