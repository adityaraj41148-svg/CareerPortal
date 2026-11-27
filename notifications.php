<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = getDBConnection();
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    verify_csrf_token();
    $stmt_read = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt_read->execute([$user_id]);
    set_flash_message('success', 'All notifications marked as read.');
    header("Location: notifications.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$page_title = "Notifications | Student Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="custom-card bg-white p-4 p-md-5">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 border-bottom pb-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-1"><i class="fas fa-bell text-warning me-2"></i> Notification Inbox</h4>
                        <p class="text-secondary small mb-0">Stay updated on your application progress and status alerts.</p>
                    </div>
                    <?php if (!empty($notifications)): ?>
                        <form action="notifications.php" method="POST" class="mt-3 mt-md-0">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="mark_all_read" value="1">
                            <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill">
                                <i class="fas fa-check-double me-1"></i> Mark All As Read
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if (empty($notifications)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-bell-slash display-1 mb-3 text-secondary opacity-50"></i>
                        <h5>No Notifications</h5>
                        <p class="small">You have no notification messages in your inbox.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($notifications as $notif): ?>
                            <div class="p-3 rounded-3 border d-flex align-items-start gap-3 <?php echo $notif['is_read'] ? 'bg-light opacity-75' : 'bg-white border-warning shadow-sm'; ?>">
                                <div class="stat-icon bg-soft-<?php echo $notif['type'] === 'success' ? 'success' : ($notif['type'] === 'danger' ? 'danger' : 'info'); ?> flex-shrink-0 mt-1">
                                    <i class="fas fa-<?php echo $notif['type'] === 'success' ? 'check-circle' : ($notif['type'] === 'danger' ? 'times-circle' : 'info-circle'); ?>"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="text-dark"><?php echo htmlspecialchars($notif['title']); ?></strong>
                                        <small class="text-muted fs-7"><?php echo time_elapsed_string($notif['created_at']); ?></small>
                                    </div>
                                    <p class="text-secondary small mb-0"><?php echo htmlspecialchars($notif['message']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
