-- =============================================
-- Julia Center E-Learning Platform
-- Live Sessions Table Schema - Phase 3C
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table: live_sessions
-- Stores live session information and recordings
-- =============================================
CREATE TABLE IF NOT EXISTS `live_sessions` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `subject_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to subjects table',
    `teacher_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to users table (teacher)',
    `title` VARCHAR(200) NOT NULL COMMENT 'Session title/topic',
    `description` TEXT NULL COMMENT 'Session description',
    `session_datetime` DATETIME NOT NULL COMMENT 'Scheduled date and time of the session',
    `meeting_link` VARCHAR(500) NULL COMMENT 'Video conferencing link (Zoom, Teams, etc.)',
    `recording_url` VARCHAR(500) NULL COMMENT 'URL to recorded session (YouTube, Vimeo, etc.)',
    `pdf_path` VARCHAR(255) NULL COMMENT 'Path to session PDF materials',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the session was scheduled',
    PRIMARY KEY (`id`),
    KEY `idx_subject` (`subject_id`),
    KEY `idx_teacher` (`teacher_id`),
    KEY `idx_session_date` (`session_datetime`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_live_session_subject` FOREIGN KEY (`subject_id`) 
        REFERENCES `subjects` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_live_session_teacher` FOREIGN KEY (`teacher_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Live sessions and recordings';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Live sessions table schema created successfully!' AS message;
SELECT 'New table created: live_sessions' AS tables;

-- Display table count to verify creation
SELECT COUNT(*) AS total_live_sessions FROM live_sessions;