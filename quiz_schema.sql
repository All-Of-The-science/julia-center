-- =============================================
-- Julia Center E-Learning Platform
-- Quiz Tables Schema - Phase 3E
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Table 1: quizzes
-- Stores quizzes associated with lessons
-- =============================================
CREATE TABLE IF NOT EXISTS `quizzes` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `lesson_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to lessons table',
    `title` VARCHAR(255) NOT NULL COMMENT 'Quiz title',
    `created_by` INT(11) UNSIGNED NOT NULL COMMENT 'Teacher who created the quiz',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the quiz was created',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_lesson_quiz` (`lesson_id`),
    KEY `idx_created_by` (`created_by`),
    KEY `idx_created_at` (`created_at`),
    CONSTRAINT `fk_quiz_lesson` FOREIGN KEY (`lesson_id`) 
        REFERENCES `lessons` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_quiz_creator` FOREIGN KEY (`created_by`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Quizzes linked to lessons';

-- =============================================
-- Table 2: quiz_questions
-- Stores individual questions for each quiz
-- =============================================
CREATE TABLE IF NOT EXISTS `quiz_questions` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `quiz_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to quizzes table',
    `question_text` TEXT NOT NULL COMMENT 'The question text',
    `question_type` ENUM('mcq', 'true_false') NOT NULL COMMENT 'Type of question: MCQ or True/False',
    `option_a` VARCHAR(255) NULL COMMENT 'Option A for MCQ (or True for True/False)',
    `option_b` VARCHAR(255) NULL COMMENT 'Option B for MCQ (or False for True/False)',
    `option_c` VARCHAR(255) NULL COMMENT 'Option C for MCQ (NULL for True/False)',
    `option_d` VARCHAR(255) NULL COMMENT 'Option D for MCQ (NULL for True/False)',
    `correct_answer` ENUM('a', 'b', 'c', 'd') NOT NULL COMMENT 'Correct answer: a, b, c, or d',
    `explanation` TEXT NULL COMMENT 'Explanation for the correct answer',
    `order_num` INT(11) NOT NULL DEFAULT 0 COMMENT 'Question order within quiz',
    PRIMARY KEY (`id`),
    KEY `idx_quiz_question` (`quiz_id`),
    KEY `idx_order` (`order_num`),
    CONSTRAINT `fk_question_quiz` FOREIGN KEY (`quiz_id`) 
        REFERENCES `quizzes` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Questions within quizzes';

-- =============================================
-- Table 3: quiz_attempts
-- Stores student quiz attempt results
-- =============================================
CREATE TABLE IF NOT EXISTS `quiz_attempts` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `quiz_id` INT(11) UNSIGNED NOT NULL COMMENT 'Foreign key to quizzes table',
    `user_id` INT(11) UNSIGNED NOT NULL COMMENT 'Student who took the quiz',
    `score` INT(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Number of correct answers',
    `total_questions` INT(11) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Total number of questions in quiz',
    `completed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When the quiz was completed',
    PRIMARY KEY (`id`),
    KEY `idx_quiz_attempt` (`quiz_id`),
    KEY `idx_user_attempt` (`user_id`),
    KEY `idx_completed_at` (`completed_at`),
    KEY `idx_user_quiz` (`user_id`, `quiz_id`),
    CONSTRAINT `fk_attempt_quiz` FOREIGN KEY (`quiz_id`) 
        REFERENCES `quizzes` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE,
    CONSTRAINT `fk_attempt_user` FOREIGN KEY (`user_id`) 
        REFERENCES `users` (`id`) 
        ON DELETE CASCADE 
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Student quiz attempts and scores';

-- =============================================
-- Display success message
-- =============================================
SELECT 'Quiz tables schema created successfully!' AS message;
SELECT 'New tables created: quizzes, quiz_questions, quiz_attempts' AS tables;

-- Display table counts to verify creation
SELECT COUNT(*) AS total_quizzes FROM quizzes;
SELECT COUNT(*) AS total_quiz_questions FROM quiz_questions;
SELECT COUNT(*) AS total_quiz_attempts FROM quiz_attempts;