-- =============================================
-- Julia Center E-Learning Platform
-- Notification Tables Schema - Phase 3F
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table: notifications
-- Stores all system notifications for users
-- =============================================
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to users table (recipient)',
    `type` ENUM('exercise_message', 'exercise_meeting', 'payment_approved', 'payment_rejected', 'teacher_approved', 'teacher_rejected', 'lesson_added', 'quiz_added', 'live_session_scheduled', 'live_session_reminder', 'premium_expired', 'general') NOT NULL COMMENT 'Type of notification',
    `title` VARCHAR(255) NOT NULL COMMENT 'Notification title/subject',
    `message` TEXT NOT NULL COMMENT 'Notification message content',
    `related_id` INT(11) UNSIGNED NULL COMMENT 'ID of related entity (exercise_id, lesson_id, etc.)',
    `is_read` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 = Unread, 1 = Read',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the notification was created',
    PRIMARY KEY (`id`),
    KEY `idx_user_notifications` (`user_id`),
    KEY `idx_unread_notifications` (`user_id`, `is_read`),
    KEY `idx_notification_type` (`type`),
    KEY `idx_related_id` (`related_id`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System notifications for users';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Notification tables schema created successfully!' AS message;
SELECT 'New table created: notifications' AS tables;

-- Display table count to verify creation
SELECT COUNT(*) AS total_notifications FROM notifications;