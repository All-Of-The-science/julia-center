-- =============================================
-- Julia Center E-Learning Platform
-- System Settings Table Schema - Phase 3G
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table: system_settings
-- Stores key-value pairs for system configuration
-- =============================================
CREATE TABLE IF NOT EXISTS `system_settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL COMMENT 'Unique key for the setting',
    `setting_value` TEXT NULL COMMENT 'Value of the setting (can be JSON, text, number)',
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'When the setting was last updated',
    `updated_by` INT(11) UNSIGNED NULL COMMENT 'Manager who last updated this setting',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_setting_key` (`setting_key`),
    KEY `idx_updated_at` (`updated_at`),
    KEY `idx_updated_by` (`updated_by`),
    CONSTRAINT `fk_setting_updater` FOREIGN KEY (`updated_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE SET NULL 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System configuration settings';

-- =============================================
-- Insert default system settings
-- =============================================
INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Julia Center'),
('site_title', 'Julia Center - E-Learning Platform'),
('admin_email', 'admin@juliacenter.tn'),
('contact_phone', '+216 XX XXX XXX'),
('contact_address', 'Tunis, Tunisia'),
('premium_price_monthly', '30'),
('premium_currency', 'TND'),
('default_premium_duration', '30'),
('maintenance_mode', '0'),
('registration_enabled', '1'),
('max_file_size_mb', '10'),
('allowed_file_types', 'pdf,doc,docx,jpg,jpeg,png'),
('session_timeout_minutes', '60'),
('notification_email_enabled', '1'),
('live_session_buffer_minutes', '15');

-- =============================================
-- Display success message
-- =============================================
SELECT 'System settings table schema created successfully!' AS message;
SELECT 'New table created: system_settings' AS tables;

-- Display table count to verify creation and show inserted settings
SELECT COUNT(*) AS total_system_settings FROM system_settings;
SELECT 'Default settings inserted:' AS info;
SELECT setting_key, setting_value FROM system_settings ORDER BY setting_key;