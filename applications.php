<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = getDBConnection();
$user = get_logged_user();
$student_id = $user['student_table_id'] ?? 0;

$stmt = $pdo->prepare("SELECT a.*, i.title as internship_title, i.company_name, i.location, i.work_type, i.stipend, i.duration 
    FROM applications a 
    JOIN internships i ON a.internship_id = i.id 
    WHERE a.student_id = ? 
    ORDER BY a.applied_at DESC");
$stmt->execute([$student_id]);
$applications = $stmt->fetchAll();

$page_title = "My Applications | Student Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <div class="custom-card bg-white p-4 p-md-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 border-bottom pb-3">
            <div>
                <h4 class="fw-bold text-dark mb-1"><i class="fas fa-clipboard-list text-primary me-2"></i> My Internship Applications</h4>
                <p class="text-secondary small mb-0">Track real-time status and feedback of all your internship applications.</p>
            </div>
            <a href="../internships.php" class="btn btn-primary rounded-pill mt-3 mt-md-0 fw-bold">
                <i class="fas fa-search me-1"></i> Apply For More Internships
            </a>
        </div>

        <?php if (empty($applications)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-paper-plane display-1 mb-3 text-secondary opacity-50"></i>
                <h5>No Applications Found</h5>
                <p class="small">You haven't submitted any internship applications yet.</p>
                <a href="../internships.php" class="btn btn-warning rounded-pill px-4 fw-bold mt-2 text-dark">Explore Internships</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Internship Role</th>
                            <th>Company</th>
                            <th>Location & Stipend</th>
                            <th>Applied Date</th>
                            <th>Current Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $index => $app): ?>
                            <tr>
                                <td><strong><?php echo $index + 1; ?></strong></td>
                                <td>
                                    <strong class="d-block text-dark"><?php echo htmlspecialchars($app['internship_title']); ?></strong>
                                    <small class="text-muted"><?php echo get_work_type_badge($app['work_type']); ?></small>
                                </td>
                                <td><i class="fas fa-building text-primary me-1"></i> <?php echo htmlspecialchars($app['company_name']); ?></td>
                                <td>
                                    <small class="d-block text-dark"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?php echo htmlspecialchars($app['location']); ?></small>
                                    <small class="text-success fw-bold"><?php echo htmlspecialchars($app['stipend']); ?></small>
                                </td>
                                <td><small class="text-muted"><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></small></td>
                                <td><?php echo get_status_badge($app['status']); ?></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill" data-bs-toggle="modal" data-bs-target="#appModal<?php echo $app['id']; ?>">
                                        <i class="fas fa-eye me-1"></i> Details
                                    </button>
                                </td>
                            </tr>

                            <div class="modal fade" id="appModal<?php echo $app['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content rounded-4 border-0 shadow-lg">
                                        <div class="modal-header bg-dark text-white">
                                            <h5 class="modal-title fw-bold"><i class="fas fa-file-alt text-warning me-2"></i> Application Details</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-4">
                                            <div class="mb-3">
                                                <h5 class="fw-bold text-primary mb-1"><?php echo htmlspecialchars($app['internship_title']); ?></h5>
                                                <p class="text-muted small mb-0"><i class="fas fa-building me-1"></i> <?php echo htmlspecialchars($app['company_name']); ?></p>
                                            </div>

                                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span class="text-secondary small">Status:</span>
                                                    <div><?php echo get_status_badge($app['status']); ?></div>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <span class="text-secondary small">Applied On:</span>
                                                    <span class="small fw-semibold"><?php echo date('F d, Y - h:i A', strtotime($app['applied_at'])); ?></span>
                                                </div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="fw-bold text-dark d-block mb-1">Cover Letter Submitted:</label>
                                                <div class="p-3 bg-light rounded-3 text-secondary small border" style="white-space: pre-wrap; max-height: 150px; overflow-y: auto;">
                                                    <?php echo !empty($app['cover_letter']) ? htmlspecialchars($app['cover_letter']) : '<em>No cover letter submitted.</em>'; ?>
                                                </div>
                                            </div>

                                            <?php if (!empty($app['admin_remarks'])): ?>
                                                <div class="alert alert-info mb-0">
                                                    <strong class="d-block mb-1"><i class="fas fa-comment-dots me-1"></i> Administrator Remarks:</strong>
                                                    <small><?php echo htmlspecialchars($app['admin_remarks']); ?></small>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer bg-light border-0">
                                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
