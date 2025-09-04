-- =============================================
-- Julia Center E-Learning Platform
-- Module Tables Schema - Phase 3A
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table 1: teacher_subjects
-- Links teachers to the subjects they are assigned to teach
-- =============================================
CREATE TABLE IF NOT EXISTS `teacher_subjects` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `teacher_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to users table (teacher)',
    `subject_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to subjects table',
    `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the assignment was made',
    `assigned_by` INT(11) UNSIGNED NULL COMMENT 'Which manager assigned this (foreign key to users)',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_teacher_subject` (`teacher_id`, `subject_id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_subject` (`subject_id`),
    KEY `idx_assigned_by` (`assigned_by`),
    CONSTRAINT `fk_teacher_subjects_teacher` FOREIGN KEY (`teacher_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_teacher_subjects_subject` FOREIGN KEY (`subject_id`) 
        REFERENCES `subjects` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_teacher_subjects_assigned_by` FOREIGN KEY (`assigned_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Teacher subject assignments';

-- =============================================
-- Table 2: modules
-- Stores modules (topics) within each subject
-- =============================================
CREATE TABLE IF NOT EXISTS `modules` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `subject_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to subjects table',
    `name` VARCHAR(200) NOT NULL COMMENT 'Module name/title',
    `description` TEXT NULL COMMENT 'Module description',
    `order_num` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order within the subject',
    `created_by` INT(11) UNSIGNED NOT NULL COMMENT 'Teacher who created this module',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_subject_module` (`subject_id`),
    KEY `idx_order` (`order_num`),
    KEY `idx_created_by` (`created_by`),
    UNIQUE KEY `unique_module_per_subject` (`subject_id`, `name`),
    CONSTRAINT `fk_module_subject` FOREIGN KEY (`subject_id`) 
        REFERENCES `subjects` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_module_created_by` FOREIGN KEY (`created_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Subject modules/topics';

-- =============================================
-- Table 3: lessons
-- Stores individual lessons within each module
-- =============================================
CREATE TABLE IF NOT EXISTS `lessons` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `module_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to modules table',
    `title` VARCHAR(200) NOT NULL COMMENT 'Lesson title',
    `video_url` VARCHAR(500) NULL COMMENT 'YouTube/Vimeo video URL',
    `pdf_path` VARCHAR(255) NULL COMMENT 'Path to uploaded PDF file',
    `teacher_id` INT(11) UNSIGNED NOT NULL COMMENT 'Teacher who created this lesson',
    `order_num` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order within the module',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_module_lesson` (`module_id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_order` (`order_num`),
    CONSTRAINT `fk_lesson_module` FOREIGN KEY (`module_id`) 
        REFERENCES `modules` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_lesson_teacher` FOREIGN KEY (`teacher_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Individual lessons within modules';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Module tables schema created successfully!' AS message;
SELECT 'New tables created: teacher_subjects, modules, lessons' AS tables;

-- Display table counts to verify creation
SELECT COUNT(*) AS total_teacher_subjects FROM teacher_subjects;
SELECT COUNT(*) AS total_modules FROM modules;
SELECT COUNT(*) AS total_lessons FROM lessons;