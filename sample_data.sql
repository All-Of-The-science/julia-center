-- =============================================
-- Sample Data Insertion for Julia Center E-Learning Platform
-- Phase 4C: Sample Data Insertion
-- This file inserts sample grades and subjects for testing
-- =============================================

USE julia_center_db;

-- =============================================
-- Clear existing sample data (if any)
-- =============================================
DELETE FROM subjects WHERE id > 0;
DELETE FROM grades WHERE id > 0;

-- Reset auto-increment counters
ALTER TABLE subjects AUTO_INCREMENT = 1;
ALTER TABLE grades AUTO_INCREMENT = 1;

-- =============================================
-- Insert 3 grades (7th, 8th, 9th) - Tunisian system
-- =============================================
INSERT INTO `grades` (`name`, `order_num`) VALUES
('7ème année', 1),
('8ème année', 2),
('9ème année', 3);

-- =============================================
-- Insert 5 subjects per grade (mix of free and premium)
-- Total: 15 subjects across 3 grades
-- Pattern: 2 premium subjects and 3 free subjects per grade
-- =============================================

-- Subjects for 7ème année (grade_id = 1)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Cours de mathématiques pour 7ème année incluant algèbre de base et géométrie', 1, 1, 1),
('Physique', 'Introduction aux concepts physiques fondamentaux pour 7ème année', 1, 1, 2),
('Arabe', 'Cours de langue arabe : grammaire, littérature et expression écrite', 1, 0, 3),
('Français', 'Langue française : grammaire, vocabulaire et compréhension', 1, 0, 4),
('Sciences de la vie et de la terre', 'Découverte du monde vivant et de l\'environnement', 1, 0, 5);

-- Subjects for 8ème année (grade_id = 2)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Mathématiques avancées pour 8ème année : équations et fonctions', 2, 1, 1),
('Physique-Chimie', 'Principes de physique et chimie pour niveau intermédiaire', 2, 1, 2),
('Arabe', 'Approfondissement de la langue arabe et analyse littéraire', 2, 0, 3),
('Français', 'Perfectionnement en français : rédaction et analyse de textes', 2, 0, 4),
('Histoire-Géographie', 'Histoire de la Tunisie et géographie du monde arabe', 2, 0, 5);

-- Subjects for 9ème année (grade_id = 3)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Préparation au diplôme : algèbre et géométrie avancées', 3, 1, 1),
('Sciences physiques', 'Physique et chimie : préparation aux examens nationaux', 3, 1, 2),
('Arabe', 'Maîtrise de la langue arabe : préparation aux examens officiels', 3, 0, 3),
('Français', 'Français niveau diplôme : dissertation et commentaire de texte', 3, 0, 4),
('Anglais', 'Langue anglaise : communication et compréhension écrite', 3, 0, 5);

-- =============================================
-- Verification queries
-- =============================================
SELECT 'Sample data inserted successfully!' AS message;

SELECT 'Grades Summary:' AS info;
SELECT id, name, order_num FROM grades ORDER BY order_num;

SELECT 'Subjects Summary:' AS info;
SELECT 
    s.id,
    s.name AS subject_name,
    g.name AS grade_name,
    CASE WHEN s.premium_required = 1 THEN 'Premium' ELSE 'Free' END AS access_type,
    s.order_num
FROM subjects s
JOIN grades g ON s.grade_id = g.id
ORDER BY g.order_num, s.order_num;

SELECT 'Access Distribution:' AS info;
SELECT 
    g.name AS grade,
    COUNT(*) AS total_subjects,
    SUM(CASE WHEN s.premium_required = 1 THEN 1 ELSE 0 END) AS premium_subjects,
    SUM(CASE WHEN s.premium_required = 0 THEN 1 ELSE 0 END) AS free_subjects
FROM grades g
LEFT JOIN subjects s ON g.id = s.grade_id
GROUP BY g.id, g.name
ORDER BY g.order_num;


-- =============================================
-- Additional Classes Insertion for Julia Center E-Learning Platform
-- Phase 4C: Extended Sample Data Insertion
-- This file inserts the remaining classes following the same pattern
-- =============================================
USE julia_center_db;

-- =============================================
-- Insert additional grades (Secondary levels) - Tunisian system
-- Continuing from grade_id 4 onwards
-- =============================================
INSERT INTO `grades` (`name`, `order_num`) VALUES
('1ère année Secondaire', 4),
('2ème sc', 5),
('2ème info', 6),
('2ème lettres', 7),
('2ème éco', 8),
('3ème sc', 9),
('3ème math', 10),
('3ème technique', 11),
('3ème info', 12),
('3ème éco', 13),
('3ème lettres', 14),
('4ème sc', 15),
('4ème math', 16),
('4ème technique', 17),
('4ème info', 18),
('4ème éco', 19),
('4ème lettres', 20);

-- =============================================
-- Insert 5 subjects per grade (mix of free and premium)
-- Pattern: 2 premium subjects and 3 free subjects per grade
-- =============================================

-- Subjects for 1ère année Secondaire (grade_id = 4)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Mathématiques de première année secondaire : fonctions et trigonométrie', 4, 1, 1),
('Physique-Chimie', 'Sciences physiques niveau secondaire : mécanique et chimie organique', 4, 1, 2),
('Arabe', 'Langue arabe niveau secondaire : analyse littéraire approfondie', 4, 0, 3),
('Français', 'Français secondaire : littérature et expression écrite avancée', 4, 0, 4),
('Histoire-Géographie', 'Histoire contemporaine et géographie humaine', 4, 0, 5);

-- Subjects for 2ème sc (grade_id = 5)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Mathématiques section sciences : analyse et algèbre linéaire', 5, 1, 1),
('Physique', 'Physique avancée : mécanique et électricité', 5, 1, 2),
('Chimie', 'Chimie organique et inorganique niveau avancé', 5, 0, 3),
('Sciences naturelles', 'Biologie et géologie pour section scientifique', 5, 0, 4),
('Français', 'Français technique et scientifique', 5, 0, 5);

-- Subjects for 2ème info (grade_id = 6)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Algorithmique', 'Programmation et structures de données fondamentales', 6, 1, 1),
('Mathématiques', 'Mathématiques pour l\'informatique : logique et statistiques', 6, 1, 2),
('Base de données', 'Conception et gestion des bases de données relationnelles', 6, 0, 3),
('Systèmes d\'exploitation', 'Fonctionnement des systèmes informatiques', 6, 0, 4),
('Français', 'Communication technique en français', 6, 0, 5);

-- Subjects for 2ème lettres (grade_id = 7)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Littérature arabe', 'Étude approfondie de la littérature arabe classique et moderne', 7, 1, 1),
('Littérature française', 'Analyse des œuvres littéraires françaises contemporaines', 7, 1, 2),
('Philosophie', 'Introduction aux concepts philosophiques fondamentaux', 7, 0, 3),
('Histoire', 'Histoire des civilisations et analyse historique', 7, 0, 4),
('Anglais', 'Langue anglaise avancée : littérature et composition', 7, 0, 5);

-- Subjects for 2ème éco (grade_id = 8)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Économie générale', 'Principes économiques et analyse des marchés', 8, 1, 1),
('Comptabilité', 'Comptabilité générale et analyse financière', 8, 1, 2),
('Mathématiques', 'Mathématiques appliquées à l\'économie et statistiques', 8, 0, 3),
('Droit', 'Introduction au droit commercial et civil', 8, 0, 4),
('Français', 'Communication professionnelle et rédaction administrative', 8, 0, 5);

-- Subjects for 3ème sc (grade_id = 9)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Mathématiques avancées : calcul intégral et équations différentielles', 9, 1, 1),
('Physique', 'Physique moderne : ondes et physique quantique', 9, 1, 2),
('Chimie', 'Chimie analytique et cinétique chimique', 9, 0, 3),
('Sciences naturelles', 'Biologie moléculaire et génétique', 9, 0, 4),
('Français', 'Préparation au baccalauréat : dissertation scientifique', 9, 0, 5);

-- Subjects for 3ème math (grade_id = 10)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Mathématiques supérieures : analyse complexe et géométrie dans l\'espace', 10, 1, 1),
('Physique', 'Physique mathématique : mécanique analytique', 10, 1, 2),
('Chimie', 'Chimie physique et thermodynamique', 10, 0, 3),
('Sciences naturelles', 'Biologie et écosystèmes', 10, 0, 4),
('Français', 'Expression écrite scientifique et technique', 10, 0, 5);

-- Subjects for 3ème technique (grade_id = 11)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Technologie', 'Systèmes techniques et automatisation industrielle', 11, 1, 1),
('Mathématiques', 'Mathématiques appliquées aux sciences techniques', 11, 1, 2),
('Physique appliquée', 'Physique des systèmes techniques et électronique', 11, 0, 3),
('Dessin technique', 'Conception et représentation technique', 11, 0, 4),
('Français', 'Communication technique professionnelle', 11, 0, 5);

-- Subjects for 3ème info (grade_id = 12)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Programmation avancée', 'Langages de programmation orientée objet et développement web', 12, 1, 1),
('Réseaux informatiques', 'Architecture et administration des réseaux', 12, 1, 2),
('Base de données avancées', 'Administration et optimisation des SGBD', 12, 0, 3),
('Génie logiciel', 'Méthodologies de développement et gestion de projets', 12, 0, 4),
('Mathématiques', 'Mathématiques pour l\'informatique : graphes et combinatoire', 12, 0, 5);

-- Subjects for 3ème éco (grade_id = 13)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Économie approfondie', 'Macroéconomie et politique économique', 13, 1, 1),
('Comptabilité analytique', 'Contrôle de gestion et analyse des coûts', 13, 1, 2),
('Statistiques', 'Statistiques descriptives et inférentielles en économie', 13, 0, 3),
('Management', 'Principes de gestion et organisation d\'entreprise', 13, 0, 4),
('Droit commercial', 'Droit des affaires et législation commerciale', 13, 0, 5);

-- Subjects for 3ème lettres (grade_id = 14)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Littérature arabe', 'Littérature arabe contemporaine et critique littéraire', 14, 1, 1),
('Philosophie', 'Philosophie moderne et éthique', 14, 1, 2),
('Histoire', 'Histoire contemporaine et analyse géopolitique', 14, 0, 3),
('Géographie', 'Géographie humaine et aménagement du territoire', 14, 0, 4),
('Français', 'Littérature française et méthodologie de l\'essai', 14, 0, 5);

-- Subjects for 4ème sc (grade_id = 15)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Préparation supérieure : analyse avancée et probabilités', 15, 1, 1),
('Physique', 'Physique expérimentale et théorique niveau terminal', 15, 1, 2),
('Chimie', 'Chimie organique avancée et biochimie', 15, 0, 3),
('Sciences naturelles', 'Biologie avancée et biotechnologies', 15, 0, 4),
('Préparation concours', 'Méthodologie et préparation aux concours scientifiques', 15, 0, 5);

-- Subjects for 4ème math (grade_id = 16)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mathématiques', 'Mathématiques terminales : topologie et analyse fonctionnelle', 16, 1, 1),
('Physique', 'Physique théorique : relativité et mécanique quantique', 16, 1, 2),
('Informatique', 'Modélisation mathématique et algorithmes numériques', 16, 0, 3),
('Chimie', 'Chimie quantique et spectroscopie', 16, 0, 4),
('Préparation concours', 'Préparation aux grandes écoles et concours d\'ingénieurs', 16, 0, 5);

-- Subjects for 4ème technique (grade_id = 17)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Projet technique', 'Conception et réalisation de projets techniques complets', 17, 1, 1),
('Automatisme', 'Systèmes automatisés et contrôle industriel', 17, 1, 2),
('Électronique', 'Électronique analogique et numérique avancée', 17, 0, 3),
('Mécanique', 'Mécanique des fluides et résistance des matériaux', 17, 0, 4),
('Stage professionnel', 'Préparation et suivi de stage en entreprise', 17, 0, 5);

-- Subjects for 4ème info (grade_id = 18)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Projet informatique', 'Développement d\'applications complètes et déploiement', 18, 1, 1),
('Sécurité informatique', 'Cybersécurité et protection des systèmes d\'information', 18, 1, 2),
('Intelligence artificielle', 'Introduction au machine learning et IA', 18, 0, 3),
('Développement mobile', 'Création d\'applications mobiles multiplateformes', 18, 0, 4),
('Stage technique', 'Immersion professionnelle en entreprise IT', 18, 0, 5);

-- Subjects for 4ème éco (grade_id = 19)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Économie internationale', 'Commerce international et mondialisation économique', 19, 1, 1),
('Finance d\'entreprise', 'Gestion financière et analyse d\'investissement', 19, 1, 2),
('Marketing', 'Stratégies marketing et comportement du consommateur', 19, 0, 3),
('Entrepreneuriat', 'Création d\'entreprise et business plan', 19, 0, 4),
('Stage commercial', 'Application pratique en environnement professionnel', 19, 0, 5);

-- Subjects for 4ème lettres (grade_id = 20)
INSERT INTO `subjects` (`name`, `description`, `grade_id`, `premium_required`, `order_num`) VALUES
('Mémoire littéraire', 'Recherche et rédaction d\'un mémoire de fin d\'études', 20, 1, 1),
('Littérature comparée', 'Étude comparative des littératures mondiale et maghrébine', 20, 1, 2),
('Sociologie', 'Analyse sociologique de la société tunisienne contemporaine', 20, 0, 3),
('Psychologie', 'Introduction à la psychologie sociale et cognitive', 20, 0, 4),
('Communication', 'Techniques de communication et média', 20, 0, 5);

-- =============================================
-- Verification queries for all classes
-- =============================================
SELECT 'Extended sample data inserted successfully!' AS message;

SELECT 'Complete Grades Summary:' AS info;
SELECT id, name, order_num FROM grades ORDER BY order_num;

SELECT 'Total Statistics:' AS info;
SELECT 
    COUNT(DISTINCT g.id) AS total_grades,
    COUNT(s.id) AS total_subjects,
    SUM(CASE WHEN s.premium_required = 1 THEN 1 ELSE 0 END) AS total_premium_subjects,
    SUM(CASE WHEN s.premium_required = 0 THEN 1 ELSE 0 END) AS total_free_subjects
FROM grades g
LEFT JOIN subjects s ON g.id = s.grade_id;

SELECT 'Access Distribution by Grade:' AS info;
SELECT 
    g.name AS grade,
    COUNT(*) AS total_subjects,
    SUM(CASE WHEN s.premium_required = 1 THEN 1 ELSE 0 END) AS premium_subjects,
    SUM(CASE WHEN s.premium_required = 0 THEN 1 ELSE 0 END) AS free_subjects
FROM grades g
LEFT JOIN subjects s ON g.id = s.grade_id
GROUP BY g.id, g.name
ORDER BY g.order_num;