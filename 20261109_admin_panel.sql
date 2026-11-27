-- Data-preserving schema updates required by the admin panel.
-- Safe to run repeatedly against an existing CareerPortal database.

SET @careerportal_has_category = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'internships'
      AND COLUMN_NAME = 'category'
);
SET @careerportal_category_sql = IF(
    @careerportal_has_category = 0,
    'ALTER TABLE internships ADD COLUMN category VARCHAR(100) NOT NULL DEFAULT ''General'' AFTER company_name',
    'SELECT ''internships.category already exists'''
);
PREPARE careerportal_category_stmt FROM @careerportal_category_sql;
EXECUTE careerportal_category_stmt;
DEALLOCATE PREPARE careerportal_category_stmt;

ALTER TABLE applications
    MODIFY COLUMN status ENUM('Pending', 'Applied', 'Under Review', 'Shortlisted', 'Accepted', 'Rejected')
    NOT NULL DEFAULT 'Applied';

CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT NULL,
    actor_name VARCHAR(150) NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_activity_created_at (created_at),
    INDEX idx_admin_activity_entity (entity_type, entity_id),
    CONSTRAINT fk_admin_activity_actor
        FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
