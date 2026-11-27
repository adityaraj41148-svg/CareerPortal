<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$base_url = get_base_url();
$current_page = basename($_SERVER['PHP_SELF']);
$current_user = get_logged_user();
$unread_count = 0;
if (is_logged_in()) {
    $unread_count = get_unread_notifications_count($_SESSION['user_id']);
}
?>
<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?php echo $base_url; ?>index.php">
            <i class="fas fa-graduation-cap text-warning me-2 fs-3"></i>
            <span>Career<span>Portal</span></span>
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>index.php">
                        <i class="fas fa-home me-1 opacity-75"></i> Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'internships.php' || $current_page == 'internship-details.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>internships.php">
                        <i class="fas fa-briefcase me-1 opacity-75"></i> Internships
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'about.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>about.php">
                        <i class="fas fa-info-circle me-1 opacity-75"></i> About
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($current_page == 'contact.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>contact.php">
                        <i class="fas fa-envelope me-1 opacity-75"></i> Contact
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (!is_logged_in()): ?>
                    <a href="<?php echo $base_url; ?>login.php" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                        <i class="fas fa-sign-in-alt me-1"></i> Student Login
                    </a>
                    <a href="<?php echo $base_url; ?>register.php" class="btn btn-accent btn-sm px-3 rounded-pill">
                        <i class="fas fa-user-plus me-1"></i> Register
                    </a>
                    <a href="<?php echo $base_url; ?>admin/login.php" class="btn btn-outline-warning btn-sm px-3 rounded-pill">
                        <i class="fas fa-user-shield me-1"></i> Admin
                    </a>
                <?php elseif (is_student()): ?>
                    <a href="<?php echo $base_url; ?>student/notifications.php" class="btn btn-outline-light btn-sm rounded-circle position-relative me-2" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $unread_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <div class="dropdown">
                        <a class="btn btn-dark btn-sm rounded-pill dropdown-toggle d-flex align-items-center gap-2 px-3 border-secondary" href="#" role="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?php echo $base_url; ?>assets/images/default-avatar.svg" alt="User" class="rounded-circle" width="26" height="26">
                            <span><?php echo htmlspecialchars($current_user['student_name'] ?? 'Student'); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2" aria-labelledby="userMenu">
                            <li><h6 class="dropdown-header">Student Portal</h6></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>student/dashboard.php"><i class="fas fa-tachometer-alt text-primary me-2"></i> Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>student/profile.php"><i class="fas fa-user-circle text-info me-2"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>student/applications.php"><i class="fas fa-file-alt text-warning me-2"></i> My Applications</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>student/resume.php"><i class="fas fa-file-pdf text-danger me-2"></i> My Resume</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>student/skills.php"><i class="fas fa-tools text-success me-2"></i> Manage Skills</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo $base_url; ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </div>

                <?php elseif (is_admin()): ?>
                    <div class="dropdown">
                        <a class="btn btn-warning btn-sm rounded-pill dropdown-toggle d-flex align-items-center gap-2 px-3 fw-bold text-dark" href="#" role="button" id="adminMenu" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i>
                            <span>Admin: <?php echo htmlspecialchars($current_user['admin_name'] ?? 'Admin'); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2" aria-labelledby="adminMenu">
                            <li><h6 class="dropdown-header">Admin Control Panel</h6></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>admin.php?page=dashboard"><i class="fas fa-chart-line text-primary me-2"></i> Admin Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>admin.php?page=internships"><i class="fas fa-briefcase text-success me-2"></i> Manage Internships</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>admin.php?page=applications"><i class="fas fa-tasks text-warning me-2"></i> Review Applications</a></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>admin.php?page=students"><i class="fas fa-users text-info me-2"></i> Manage Students</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo $base_url; ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
