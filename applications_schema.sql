-- =============================================
-- Julia Center E-Learning Platform
-- Application Tables Schema - Phase 3B
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table 1: teacher_applications
-- Stores teacher application requests from users
-- =============================================
CREATE TABLE IF NOT EXISTS `teacher_applications` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to users table (applicant)',
    `experience` TEXT NOT NULL COMMENT 'Teaching experience description',
    `motivation` TEXT NOT NULL COMMENT 'Motivation for becoming a teacher',
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' COMMENT 'Application status',
    `reviewed_by` INT(11) UNSIGNED NULL COMMENT 'Manager who reviewed the application',
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'When the application was reviewed',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the application was submitted',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user_application` (`user_id`),
    KEY `idx_status` (`status`),
    KEY `idx_reviewed_by` (`reviewed_by`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_teacher_application_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_teacher_application_reviewer` FOREIGN KEY (`reviewed_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Teacher application requests';

-- =============================================
-- Table 2: teacher_application_subjects
-- Stores which subjects each teacher application requests to teach
-- =============================================
CREATE TABLE IF NOT EXISTS `teacher_application_subjects` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `application_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to teacher_applications table',
    `subject_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to subjects table',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_application_subject` (`application_id`, `subject_id`),
    KEY `idx_application` (`application_id`),
    KEY `idx_subject` (`subject_id`),
    CONSTRAINT `fk_application_subjects_application` FOREIGN KEY (`application_id`) 
        REFERENCES `teacher_applications` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_application_subjects_subject` FOREIGN KEY (`subject_id`) 
        REFERENCES `subjects` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Subjects requested in teacher applications';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Application tables schema created successfully!' AS message;
SELECT 'New tables created: teacher_applications, teacher_application_subjects' AS tables;

-- Display table counts to verify creation
SELECT COUNT(*) AS total_teacher_applications FROM teacher_applications;
SELECT COUNT(*) AS total_teacher_application_subjects FROM teacher_application_subjects;