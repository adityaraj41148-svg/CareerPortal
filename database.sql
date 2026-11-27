-- ========================================================
-- Smart Student Career & Internship Management System
-- Database Schema & Seed Data
-- Database Name: career_portal
-- Compatible with MySQL 5.7+ / MariaDB 10.2+ / PHP 8+
-- ========================================================

CREATE DATABASE IF NOT EXISTS `career_portal` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `career_portal`;

-- Never drop existing tables here: importing this file must not erase user data.

-- --------------------------------------------------------
-- 1. Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Table structure for table `students`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `full_name` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `gender` VARCHAR(20) DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `college_name` VARCHAR(150) DEFAULT NULL,
  `college` VARCHAR(150) DEFAULT NULL,
  `course` VARCHAR(100) DEFAULT NULL,
  `semester` VARCHAR(20) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `career_objective` TEXT DEFAULT NULL,
  `education` TEXT DEFAULT NULL,
  `experience` TEXT DEFAULT NULL,
  `certifications` TEXT DEFAULT NULL,
  `linkedin_url` VARCHAR(255) DEFAULT NULL,
  `github_url` VARCHAR(255) DEFAULT NULL,
  `profile_photo` VARCHAR(255) DEFAULT 'default-avatar.svg',
  `profile_image` VARCHAR(255) DEFAULT 'default-avatar.svg',
  `resume_file` VARCHAR(255) DEFAULT NULL,
  `resume` VARCHAR(255) DEFAULT NULL,
  `profile_completion` INT DEFAULT 20,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Table structure for table `admins`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `name` VARCHAR(100) DEFAULT 'System Administrator',
  `full_name` VARCHAR(100) DEFAULT 'System Administrator',
  `designation` VARCHAR(100) DEFAULT 'Head Placement Coordinator',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Table structure for table `skills`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `skill_name` VARCHAR(100) NOT NULL UNIQUE,
  `name` VARCHAR(100) DEFAULT NULL,
  `category` VARCHAR(50) DEFAULT 'Technical',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Table structure for table `student_skills`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `skill_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`skill_id`) REFERENCES `skills`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_student_skill` (`student_id`, `skill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Table structure for table `internships`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `internships` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(100) NOT NULL DEFAULT 'General',
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(100) NOT NULL,
  `work_type` ENUM('Work from Home', 'In-Office', 'Hybrid') NOT NULL DEFAULT 'In-Office',
  `duration` VARCHAR(50) NOT NULL,
  `stipend` VARCHAR(50) NOT NULL,
  `required_skills` VARCHAR(255) NOT NULL,
  `eligibility` TEXT DEFAULT NULL,
  `deadline` DATE DEFAULT NULL,
  `application_deadline` DATE DEFAULT NULL,
  `status` ENUM('Active', 'Closed') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Table structure for table `applications`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `internship_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `resume` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Pending', 'Applied', 'Under Review', 'Shortlisted', 'Accepted', 'Rejected') NOT NULL DEFAULT 'Applied',
  `admin_remarks` TEXT DEFAULT NULL,
  `applied_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`internship_id`) REFERENCES `internships`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_student_internship` (`student_id`, `internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Table structure for table `notifications`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `actor_user_id` INT DEFAULT NULL,
  `actor_name` VARCHAR(150) NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_id` BIGINT UNSIGNED DEFAULT NULL,
  `description` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_admin_activity_created_at` (`created_at`),
  INDEX `idx_admin_activity_entity` (`entity_type`, `entity_id`),
  CONSTRAINT `fk_admin_activity_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- SEED DEFAULT USERS & DATA
-- ========================================================

-- Insert Admin User (Password: admin123)
-- Hash generated via password_hash('admin123', PASSWORD_DEFAULT)
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'System Administrator', 'admin@careerportal.com', '$2y$10$vQHYNJ9OOaNFuBY912h/KezuDqU9XpQeIQ5fXpHyeHElcIFp3iYWK', 'admin', 'active');

INSERT IGNORE INTO `admins` (`id`, `user_id`, `name`, `full_name`, `designation`) VALUES
(1, 1, 'System Administrator', 'System Administrator', 'Head Placement Coordinator');

-- Insert Student User (Password: student123)
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(2, 'Aditya Kumar', 'student@example.com', '$2y$10$vQHYNJ9OOaNFuBY912h/KezuDqU9XpQeIQ5fXpHyeHElcIFp3iYWK', 'student', 'active');

INSERT IGNORE INTO `students` (`id`, `user_id`, `full_name`, `phone`, `gender`, `date_of_birth`, `college_name`, `college`, `course`, `semester`, `city`, `address`, `bio`, `career_objective`, `education`, `experience`, `certifications`, `linkedin_url`, `github_url`, `profile_photo`, `profile_image`, `resume_file`, `resume`, `profile_completion`) VALUES
(1, 2, 'Aditya Kumar', '9876543210', 'Male', '2003-05-15', 'National Institute of Technology', 'National Institute of Technology', 'Computer Science & Engineering', '6th Semester', 'Bangalore', '123 College Road, Bangalore', 'Passionate full stack developer looking for internship opportunities.', 'To gain real-world industrial experience in web application development.', 'B.Tech CSE - 8.5 CGPA (2022-2026)', 'Freelance Web Developer (6 Months)', 'AWS Certified Cloud Practitioner', 'https://linkedin.com/in/adityakumar', 'https://github.com/adityakumar', 'default-avatar.svg', 'default-avatar.svg', NULL, NULL, 75);

-- Seed Skills
INSERT IGNORE INTO `skills` (`id`, `skill_name`, `name`, `category`) VALUES
(1, 'HTML5', 'HTML5', 'Technical'),
(2, 'CSS3', 'CSS3', 'Technical'),
(3, 'JavaScript', 'JavaScript', 'Technical'),
(4, 'PHP', 'PHP', 'Technical'),
(5, 'MySQL', 'MySQL', 'Technical'),
(6, 'Java', 'Java', 'Technical'),
(7, 'Python', 'Python', 'Technical'),
(8, 'C++', 'C++', 'Technical'),
(9, 'React', 'React', 'Technical'),
(10, 'Communication', 'Communication', 'Soft Skill'),
(11, 'Problem Solving', 'Problem Solving', 'Soft Skill'),
(12, 'Node.js', 'Node.js', 'Technical'),
(13, 'Git & GitHub', 'Git & GitHub', 'Technical'),
(14, 'Data Analysis', 'Data Analysis', 'Technical'),
(15, 'UI/UX Design', 'UI/UX Design', 'Design');

-- Seed Student Skills
INSERT IGNORE INTO `student_skills` (`student_id`, `skill_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 10);

-- Seed Internships
INSERT IGNORE INTO `internships` (`id`, `company_name`, `title`, `description`, `location`, `work_type`, `duration`, `stipend`, `required_skills`, `eligibility`, `deadline`, `application_deadline`, `status`) VALUES
(1, 'TechNova Solutions', 'Full Stack Web Developer Intern', 'We are looking for a dynamic Full Stack Web Developer intern to assist in building modern web applications using PHP, MySQL, HTML5, and Bootstrap. You will collaborate with senior developers on real client projects.', 'Bangalore', 'In-Office', '6 Months', '₹15,000 / month', 'PHP, MySQL, HTML5, CSS3, JavaScript', 'B.Tech CSE/IT, MCA, BCA students in final or pre-final year.', '2026-11-30', '2026-11-30', 'Active'),
(2, 'DataMind Analytics', 'Data Science & Python Intern', 'Join our AI & Analytics team to build data pipelines, analyze large datasets, and develop predictive machine learning models using Python and SQL.', 'Remote', 'Work from Home', '3 Months', '₹12,000 / month', 'Python, MySQL, Data Analysis', 'Students pursuing Computer Science, Data Science, or Statistics with strong SQL knowledge.', '2026-12-15', '2026-12-15', 'Active'),
(3, 'PixelCraft Studios', 'UI/UX & Front-End Developer Intern', 'Design user-friendly interfaces, create wireframes, and code responsive landing pages using Bootstrap, CSS3, and JavaScript.', 'Mumbai', 'Hybrid', '4 Months', '₹10,000 / month', 'HTML5, CSS3, JavaScript, UI/UX Design', 'Students with passion for graphic design and web design skills.', '2026-11-15', '2026-11-15', 'Active'),
(4, 'CyberShield Systems', 'Software Development Intern (Java/C++)', 'Work on backend system logic, API endpoints, and optimization of high-performance software modules.', 'Hyderabad', 'In-Office', '6 Months', '₹18,000 / month', 'Java, C++, Problem Solving, Git & GitHub', 'Pre-final or final year B.Tech students with good DSA knowledge.', '2026-10-31', '2026-10-31', 'Active'),
(5, 'CloudMatrix Technologies', 'Cloud & DevOps Intern', 'Assist in managing AWS cloud resources, CI/CD pipelines, containerization, and automated deployment scripts.', 'Pune', 'Work from Home', '3 Months', '₹14,000 / month', 'Git & GitHub, Python, Problem Solving', 'Engineering students with basic Linux and cloud networking knowledge.', '2026-12-01', '2026-12-01', 'Active');

-- Seed Sample Application
INSERT IGNORE INTO `applications` (`id`, `internship_id`, `student_id`, `cover_letter`, `status`, `admin_remarks`) VALUES
(1, 1, 1, 'I am excited to apply for the Full Stack Web Developer Intern role. I have solid hands-on experience with PHP, MySQL, and front-end development.', 'Under Review', 'Profile shortlisted for preliminary screening.');

-- Seed Sample Notifications
INSERT IGNORE INTO `notifications` (`user_id`, `title`, `message`, `type`, `is_read`) VALUES
(2, 'Welcome to CareerPortal!', 'Your student profile has been created successfully. Complete your profile and upload your resume to apply for internships.', 'success', 0),
(2, 'Application Status Updated', 'Your application for Full Stack Web Developer Intern at TechNova Solutions is currently Under Review.', 'info', 0);
