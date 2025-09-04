-- =============================================
-- Julia Center E-Learning Platform
-- Submission Tables Schema - Phase 3D
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table 1: exercises
-- Stores exercises created by teachers for modules
-- =============================================
CREATE TABLE IF NOT EXISTS `exercises` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `module_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to modules table',
    `title` VARCHAR(200) NOT NULL COMMENT 'Exercise title',
    `description` TEXT NOT NULL COMMENT 'Exercise instructions and description',
    `teacher_id` INT(11) UNSIGNED NOT NULL COMMENT 'Teacher who created this exercise',
    `due_date` DATETIME NULL COMMENT 'Exercise due date (optional)',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_module` (`module_id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_due_date` (`due_date`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_exercise_module` FOREIGN KEY (`module_id`) 
        REFERENCES `modules` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_exercise_teacher` FOREIGN KEY (`teacher_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE RESTRICT 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Exercises created by teachers';

-- =============================================
-- Table 2: exercise_submissions
-- Stores student submissions for exercises
-- =============================================
CREATE TABLE IF NOT EXISTS `exercise_submissions` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `exercise_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to exercises table',
    `user_id` INT(11) UNSIGNED NOT NULL COMMENT 'Student who submitted (foreign key to users)',
    `file_path` VARCHAR(255) NULL COMMENT 'Path to uploaded submission file',
    `status` ENUM('pending', 'reviewed', 'completed') NOT NULL DEFAULT 'pending' COMMENT 'Submission status',
    `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_student_exercise` (`exercise_id`, `user_id`),
    KEY `idx_exercise` (`exercise_id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_status` (`status`),
    KEY `idx_submitted_at` (`submitted_at`),
    CONSTRAINT `fk_submission_exercise` FOREIGN KEY (`exercise_id`) 
        REFERENCES `exercises` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_submission_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Student exercise submissions';

-- =============================================
-- Table 3: exercise_messages
-- Stores chat messages between teachers and students for exercise feedback
-- =============================================
CREATE TABLE IF NOT EXISTS `exercise_messages` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `submission_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to exercise_submissions table',
    `sender_id` INT(11) UNSIGNED NOT NULL COMMENT 'User who sent the message (student or teacher)',
    `message_type` ENUM('text', 'file', 'meeting_scheduled', 'meeting_instant') NOT NULL DEFAULT 'text' COMMENT 'Type of message',
    `message_text` TEXT NULL COMMENT 'Text content of the message',
    `file_path` VARCHAR(255) NULL COMMENT 'Path to attached file (if any)',
    `meeting_datetime` DATETIME NULL COMMENT 'Scheduled meeting date and time (if applicable)',
    `meeting_link` VARCHAR(500) NULL COMMENT 'Meeting link (Zoom, Teams, etc.)',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_submission` (`submission_id`),
    KEY `idx_sender` (`sender_id`),
    KEY `idx_message_type` (`message_type`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_message_submission` FOREIGN KEY (`submission_id`) 
        REFERENCES `exercise_submissions` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_message_sender` FOREIGN KEY (`sender_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Chat messages for exercise feedback';

-- =============================================
-- Table 4: payment_requests
-- Stores student payment requests for premium access
-- =============================================
CREATE TABLE IF NOT EXISTS `payment_requests` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL COMMENT 'Student requesting premium access',
    `phone_number` VARCHAR(20) NOT NULL COMMENT 'D17 phone number for payment',
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Payment amount in TND',
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending' COMMENT 'Payment request status',
    `processed_by` INT(11) UNSIGNED NULL COMMENT 'Manager who processed the request',
    `processed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'When the request was processed',
    `notes` TEXT NULL COMMENT 'Additional notes from manager',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_status` (`status`),
    KEY `idx_processed_by` (`processed_by`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_payment_processed_by` FOREIGN KEY (`processed_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Student payment requests for premium access';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Submission tables schema created successfully!' AS message;
SELECT 'New tables created: exercises, exercise_submissions, exercise_messages, payment_requests' AS tables;

-- Display table counts to verify creation
SELECT COUNT(*) AS total_exercises FROM exercises;
SELECT COUNT(*) AS total_exercise_submissions FROM exercise_submissions;
SELECT COUNT(*) AS total_exercise_messages FROM exercise_messages;
SELECT COUNT(*) AS total_payment_requests FROM payment_requests;