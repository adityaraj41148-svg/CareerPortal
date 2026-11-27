<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$pdo = getDBConnection();

$search    = clean_input($_GET['search'] ?? '');
$location  = clean_input($_GET['location'] ?? '');
$work_type = clean_input($_GET['work_type'] ?? '');
$skill     = clean_input($_GET['skill'] ?? '');
$sort      = clean_input($_GET['sort'] ?? 'latest');

$sql = "SELECT * FROM internships WHERE status = 'Active'";
$params = [];

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR company_name LIKE ? OR description LIKE ? OR required_skills LIKE ?)";
    $term = "%" . $search . "%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

if (!empty($location)) {
    $sql .= " AND location = ?";
    $params[] = $location;
}

if (!empty($work_type)) {
    $sql .= " AND work_type = ?";
    $params[] = $work_type;
}

if (!empty($skill)) {
    $sql .= " AND required_skills LIKE ?";
    $params[] = "%" . $skill . "%";
}

if ($sort === 'deadline') {
    $sql .= " ORDER BY (deadline IS NULL), deadline ASC";
} else {
    $sql .= " ORDER BY created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$internships = $stmt->fetchAll();

$locations_list = $pdo->query("SELECT DISTINCT location FROM internships WHERE status = 'Active'")->fetchAll(PDO::FETCH_COLUMN);
$skills_list    = $pdo->query("SELECT COALESCE(skill_name, name) FROM skills ORDER BY 1 ASC")->fetchAll(PDO::FETCH_COLUMN);

$page_title = "Browse Internships | Smart Student Career Portal";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="bg-dark text-white py-5 mb-4" style="background: linear-gradient(135deg, #001229, #002147);">
    <div class="container text-center">
        <h1 class="fw-bold mb-2">Explore Internship Opportunities</h1>
        <p class="text-secondary lead mb-0">Discover roles from top companies matching your technical skills and domain interest.</p>
    </div>
</div>

<div class="container mb-5">
    <?php display_flash_message(); ?>

    <div class="custom-card bg-white p-4 mb-4">
        <form action="internships.php" method="GET">
            <div class="row g-3">
                <div class="col-lg-4">
                    <label class="form-label small fw-semibold text-secondary">Search Keywords</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Role, company, or skills..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary">Location</label>
                    <select name="location" class="form-select">
                        <option value="">All Locations</option>
                        <?php foreach ($locations_list as $loc): ?>
                            <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo ($location === $loc) ? 'selected' : ''; ?>><?php echo htmlspecialchars($loc); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary">Work Type</label>
                    <select name="work_type" class="form-select">
                        <option value="">All Types</option>
                        <option value="In-Office" <?php echo ($work_type === 'In-Office') ? 'selected' : ''; ?>>In-Office</option>
                        <option value="Work from Home" <?php echo ($work_type === 'Work from Home') ? 'selected' : ''; ?>>Work from Home</option>
                        <option value="Hybrid" <?php echo ($work_type === 'Hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary">Skill Filter</label>
                    <select name="skill" class="form-select">
                        <option value="">All Skills</option>
                        <?php foreach ($skills_list as $sk): ?>
                            <option value="<?php echo htmlspecialchars($sk); ?>" <?php echo ($skill === $sk) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sk); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary">Sort By</label>
                    <select name="sort" class="form-select">
                        <option value="latest" <?php echo ($sort === 'latest') ? 'selected' : ''; ?>>Latest Posted</option>
                        <option value="deadline" <?php echo ($sort === 'deadline') ? 'selected' : ''; ?>>Closing Soonest</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3 pt-3 border-top">
                <a href="internships.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Reset Filters</a>
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold"><i class="fas fa-filter me-1"></i> Apply Filters</button>
            </div>
        </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold text-dark mb-0">Found <span class="text-primary"><?php echo count($internships); ?></span> Active Internships</h5>
    </div>

    <div class="row g-4">
        <?php if (empty($internships)): ?>
            <div class="col-12 text-center py-5 bg-white rounded-3 border">
                <i class="fas fa-search-minus display-3 text-muted mb-3"></i>
                <h5 class="fw-bold text-dark">No Internships Found</h5>
                <p class="text-muted">Try adjusting your keyword search or location filters.</p>
                <a href="internships.php" class="btn btn-primary rounded-pill px-4">View All Internships</a>
            </div>
        <?php else: ?>
            <?php foreach ($internships as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="custom-card internship-card p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="company-logo-placeholder">
                                    <?php echo strtoupper(substr($item['company_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($item['title']); ?></h5>
                                    <p class="text-muted small mb-0"><i class="fas fa-building text-primary me-1"></i> <?php echo htmlspecialchars($item['company_name']); ?></p>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php echo get_work_type_badge($item['work_type']); ?>
                                <span class="badge bg-light text-dark border"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?php echo htmlspecialchars($item['location']); ?></span>
                                <span class="badge bg-light text-dark border"><i class="fas fa-clock text-info me-1"></i> <?php echo htmlspecialchars($item['duration']); ?></span>
                            </div>

                            <p class="text-secondary small mb-3">
                                <?php echo htmlspecialchars(substr($item['description'], 0, 120)) . '...'; ?>
                            </p>

                            <div class="mb-3">
                                <small class="text-muted d-block mb-1">Required Skills:</small>
                                <?php 
                                $req_skills = explode(',', $item['required_skills']);
                                foreach (array_slice($req_skills, 0, 3) as $sk):
                                ?>
                                    <span class="badge bg-soft-primary me-1 mb-1"><?php echo htmlspecialchars(trim($sk)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                            <div>
                                <small class="text-muted d-block fs-7">Stipend</small>
                                <span class="stipend-tag"><?php echo htmlspecialchars($item['stipend']); ?></span>
                            </div>
                            <a href="internship-details.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                                View Details <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
