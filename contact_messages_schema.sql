-- =============================================
-- Julia Center E-Learning Platform
-- Contact Messages Table Schema - Phase 14H
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table: contact_messages
-- Stores contact form submissions from users
-- =============================================
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT 'Sender full name',
    `email` VARCHAR(150) NOT NULL COMMENT 'Sender email address',
    `phone` VARCHAR(20) NULL COMMENT 'Sender phone number (optional)',
    `subject` VARCHAR(200) NOT NULL COMMENT 'Message subject',
    `message` TEXT NOT NULL COMMENT 'Message content',
    `user_id` INT(11) UNSIGNED NULL COMMENT 'User ID if sender is logged in',
    `status` ENUM('unread', 'read', 'replied', 'archived') NOT NULL DEFAULT 'unread' COMMENT 'Message status',
    `priority` ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal' COMMENT 'Message priority',
    `replied_by` INT(11) UNSIGNED NULL COMMENT 'Manager who replied to this message',
    `replied_at` TIMESTAMP NULL COMMENT 'When the reply was sent',
    `reply_message` TEXT NULL COMMENT 'Reply message content',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the message was sent',
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Last update time',
    PRIMARY KEY (`id`),
    KEY `idx_status` (`status`),
    KEY `idx_priority` (`priority`),
    KEY `idx_created_at` (`created_at`),
    KEY `idx_email` (`email`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_replied_by` (`replied_by`),
    CONSTRAINT `fk_contact_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_contact_replier` FOREIGN KEY (`replied_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contact form messages from users';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Contact messages table schema created successfully!' AS message;
SELECT 'New table created: contact_messages' AS tables;

-- Display table structure
DESCRIBE contact_messages;