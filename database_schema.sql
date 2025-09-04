-- =============================================
-- Julia Center E-Learning Platform
-- Core Database Schema - Phase 0D
-- Created: 2025
-- =============================================

-- Create database if it doesn't exist
CREATE DATABASE IF NOT EXISTS julia_center_db 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE julia_center_db;

-- =============================================
-- Table 1: grades
-- Stores different educational grades/levels
-- =============================================
CREATE TABLE IF NOT EXISTS `grades` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT 'Grade name (e.g., 7ème année, 8ème année, 9ème année, 1ère année, 2ème année, 3ème année, 4ème année)',
    `order_num` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order for sorting',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_grade_name` (`name`),
    KEY `idx_order` (`order_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Educational grades/levels';

-- =============================================
-- Table 2: users
-- Stores all users (students, teachers, managers)
-- =============================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL COMMENT 'Unique username for login',
    `email` VARCHAR(255) NOT NULL COMMENT 'Email address for login and communication',
    `password` VARCHAR(255) NOT NULL COMMENT 'Hashed password',
    `role` ENUM('student', 'teacher', 'manager') NOT NULL DEFAULT 'student' COMMENT 'User role in the system',
    `grade_id` INT(11) UNSIGNED NULL COMMENT 'Grade ID for students (NULL for teachers/managers)',
    `premium_status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 = Free, 1 = Premium',
    `premium_expires_at` DATETIME NULL DEFAULT NULL COMMENT 'Premium expiration date',
    `language_preference` ENUM('ar', 'fr', 'en') NOT NULL DEFAULT 'fr' COMMENT 'Preferred language',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_username` (`username`),
    UNIQUE KEY `unique_email` (`email`),
    KEY `idx_role` (`role`),
    KEY `idx_premium` (`premium_status`, `premium_expires_at`),
    KEY `idx_grade` (`grade_id`),
    CONSTRAINT `fk_user_grade` FOREIGN KEY (`grade_id`) 
        REFERENCES `grades` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System users';

-- =============================================
-- Table 3: subjects
-- Stores subjects for each grade
-- =============================================
CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT 'Subject name (e.g., Mathematics, Physics, Arabic)',
    `description` TEXT NULL COMMENT 'Subject description',
    `grade_id` INT(11) UNSIGNED NOT NULL COMMENT 'Associated grade',
    `premium_required` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = Free, 1 = Premium required',
    `order_num` INT(11) NOT NULL DEFAULT 0 COMMENT 'Display order for sorting',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_grade_subject` (`grade_id`),
    KEY `idx_order` (`order_num`),
    KEY `idx_premium` (`premium_required`),
    UNIQUE KEY `unique_subject_per_grade` (`name`, `grade_id`),
    CONSTRAINT `fk_subject_grade` FOREIGN KEY (`grade_id`) 
        REFERENCES `grades` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Subjects per grade';

-- =============================================
-- Insert sample data for testing
-- =============================================

-- Insert grades (Tunisian education system)
INSERT INTO `grades` (`name`, `order_num`) VALUES
('7ème année', 1),
('8ème année', 2),
('9ème année', 3),
('1ère année secondaire', 4),
('2ème année secondaire', 5),
('3ème année secondaire', 6),
('4ème année secondaire', 7);

-- Insert a sample manager user (password: admin123)
-- Note: In production, use proper password hashing
INSERT INTO `users` (`username`, `email`, `password`, `role`, `grade_id`, `premium_status`, `language_preference`) VALUES
('admin', 'admin@juliacenter.tn', '$2y$10$YourHashedPasswordHere', 'manager', NULL, 0, 'fr');

-- Insert sample subjects for 7ème année
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Cours de mathématiques pour 7ème année', 1, 1, 1),
('Physique', 'Cours de physique pour 7ème année', 1, 1, 2),
('Sciences de la vie et de la terre', 'Cours de SVT pour 7ème année', 1, 1, 3),
('Arabe', 'Cours de langue arabe pour 7ème année', 1, 0, 4), -- Free subject as example
('Français', 'Cours de langue française pour 7ème année', 1, 1, 5),
('Anglais', 'Cours de langue anglaise pour 7ème année', 1, 1, 6);

-- =============================================
-- Display success message
-- =============================================
SELECT 'Database schema created successfully!' AS message;
SELECT 'Tables created: grades, users, subjects' AS tables;
SELECT COUNT(*) AS total_grades FROM grades;
SELECT COUNT(*) AS total_users FROM users;
SELECT COUNT(*) AS total_subjects FROM subjects;