<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = getDBConnection();
$user = get_logged_user();
$student_id = $user['student_table_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    verify_csrf_token();
    $action = $_POST['action'];

    if ($action === 'add') {
        $skill_id = intval($_POST['skill_id'] ?? 0);
        $custom_skill = clean_input($_POST['custom_skill'] ?? '');

        if ($skill_id > 0) {
            try {
                $stmt = $pdo->prepare("INSERT IGNORE INTO student_skills (student_id, skill_id) VALUES (?, ?)");
                $stmt->execute([$student_id, $skill_id]);
                set_flash_message('success', 'Skill added to your profile!');
            } catch (Exception $e) {}
        } elseif (!empty($custom_skill)) {
            try {
                $pdo->beginTransaction();
                $stmt_master = $pdo->prepare("INSERT IGNORE INTO skills (skill_name, name, category) VALUES (?, ?, 'Technical')");
                $stmt_master->execute([$custom_skill, $custom_skill]);
                
                $stmt_get = $pdo->prepare("SELECT id FROM skills WHERE skill_name = ? OR name = ? LIMIT 1");
                $stmt_get->execute([$custom_skill, $custom_skill]);
                $new_skill_id = $stmt_get->fetchColumn();

                if ($new_skill_id) {
                    $stmt_map = $pdo->prepare("INSERT IGNORE INTO student_skills (student_id, skill_id) VALUES (?, ?)");
                    $stmt_map->execute([$student_id, $new_skill_id]);
                }
                $pdo->commit();
                set_flash_message('success', 'New skill added successfully!');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
        }
    } elseif ($action === 'remove') {
        $skill_id = intval($_POST['skill_id'] ?? 0);
        if ($skill_id > 0) {
            $stmt_del = $pdo->prepare("DELETE FROM student_skills WHERE student_id = ? AND skill_id = ?");
            $stmt_del->execute([$student_id, $skill_id]);
            set_flash_message('success', 'Skill removed.');
        }
    }

    if (function_exists('update_profile_completion')) {
        update_profile_completion($student_id);
    }
    header("Location: skills.php");
    exit();
}

$stmt_my_skills = $pdo->prepare("SELECT sk.*, COALESCE(sk.skill_name, sk.name) as display_name FROM student_skills ss JOIN skills sk ON ss.skill_id = sk.id WHERE ss.student_id = ? ORDER BY display_name ASC");
$stmt_my_skills->execute([$student_id]);
$my_skills = $stmt_my_skills->fetchAll();
$my_skill_ids = array_column($my_skills, 'id');

$stmt_all_skills = $pdo->query("SELECT *, COALESCE(skill_name, name) as display_name FROM skills ORDER BY display_name ASC");
$all_skills = $stmt_all_skills->fetchAll();

$page_title = "My Skills | Student Portal";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?php display_flash_message(); ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="custom-card bg-white p-4">
                <h4 class="fw-bold text-dark mb-3"><i class="fas fa-plus-circle text-primary me-2"></i> Add Skills</h4>
                <p class="text-secondary small mb-4">Select skills from our list or type a custom skill.</p>

                <form action="skills.php" method="POST" class="mb-4">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Skill from List</label>
                        <div class="input-group">
                            <select name="skill_id" class="form-select" required>
                                <option value="">-- Choose Skill --</option>
                                <?php foreach ($all_skills as $sk): ?>
                                    <?php if (!in_array($sk['id'], $my_skill_ids)): ?>
                                        <option value="<?php echo $sk['id']; ?>"><?php echo htmlspecialchars($sk['display_name']); ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary fw-bold">Add</button>
                        </div>
                    </div>
                </form>

                <div class="text-center text-muted small my-3">--- OR ADD CUSTOM SKILL ---</div>

                <form action="skills.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Custom Skill Name</label>
                        <div class="input-group">
                            <input type="text" name="custom_skill" class="form-control" placeholder="e.g. Flutter, Docker" required>
                            <button type="submit" class="btn btn-outline-primary fw-bold">Add Custom</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="custom-card bg-white p-4 h-100">
                <h4 class="fw-bold text-dark mb-3"><i class="fas fa-tools text-success me-2"></i> My Skills</h4>
                <p class="text-secondary small mb-4">Your current skill set matched against internship postings.</p>

                <?php if (empty($my_skills)): ?>
                    <div class="text-center py-5 text-muted">No skills added yet. Use the panel on the left to add skills.</div>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($my_skills as $sk): ?>
                            <div class="badge bg-white text-dark border p-2 pe-3 rounded-pill shadow-sm d-inline-flex align-items-center gap-2">
                                <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width:24px; height:24px; font-size:0.75rem;">
                                    <i class="fas fa-code"></i>
                                </span>
                                <span class="fw-semibold fs-6"><?php echo htmlspecialchars($sk['display_name']); ?></span>
                                <form action="skills.php" method="POST" class="d-inline ms-1">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="skill_id" value="<?php echo $sk['id']; ?>">
                                    <button type="submit" class="btn-close border-0 bg-transparent p-0" onclick="return confirm('Remove skill?');"></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
