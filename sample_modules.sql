-- =============================================
-- Julia Center E-Learning Platform
-- Sample Modules Data - Phase 7C
-- Created: 2025
-- =============================================

-- Use the existing database
USE julia_center_db;

-- =============================================
-- Insert sample modules for existing subjects
-- Each subject will have 2-3 modules with proper order_num
-- =============================================

-- First, let's get the subject IDs and insert modules
-- Note: We assume subjects exist from the initial schema

-- Insert modules for Mathématiques (assuming subject_id = 1)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) VALUES
-- Mathematics modules for 7ème année
(1, 'Les nombres entiers relatifs', 'Introduction aux nombres positifs et négatifs, opérations de base', 1, 1),
(1, 'Les fractions et nombres décimaux', 'Comprendre les fractions, conversions et opérations arithmétiques', 2, 1),
(1, 'Géométrie plane', 'Figures géométriques, périmètres, aires et propriétés des formes', 3, 1);

-- Insert modules for Physique (assuming subject_id = 2)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) VALUES
-- Physics modules for 7ème année
(2, 'La matière et ses états', 'États de la matière: solide, liquide, gazeux et leurs transformations', 1, 1),
(2, 'Forces et mouvement', 'Introduction aux forces, équilibre et mouvement des objets', 2, 1),
(2, 'Optique et lumière', 'Propagation de la lumière, réflexion, réfraction et instruments optiques', 3, 1);

-- Insert modules for Sciences de la vie et de la terre (assuming subject_id = 3)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) VALUES
-- SVT modules for 7ème année
(3, 'La cellule - unité du vivant', 'Structure et fonction de la cellule, observation microscopique', 1, 1),
(3, 'La nutrition chez les végétaux', 'Photosynthèse, respiration et nutrition des plantes', 2, 1),
(3, 'Le corps humain et la santé', 'Système digestif, respiratoire et importance de l\'hygiène', 3, 1);

-- Insert modules for Arabe (assuming subject_id = 4) - Free subject
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) VALUES
-- Arabic modules for 7ème année
(4, 'قواعد النحو الأساسية', 'المبتدأ والخبر، الفعل والفاعل، أساسيات النحو العربي', 1, 1),
(4, 'القراءة والفهم', 'تطوير مهارات القراءة وفهم النصوص العربية', 2, 1);

-- Insert modules for Français (assuming subject_id = 5)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) VALUES
-- French modules for 7ème année
(5, 'Grammaire française', 'Les temps verbaux, accords et structure des phrases', 1, 1),
(5, 'Expression écrite', 'Rédaction de textes, description et narration', 2, 1),
(5, 'Littérature et lecture', 'Découverte de textes littéraires et analyse de récits', 3, 1);

-- Insert modules for Anglais (assuming subject_id = 6)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) VALUES
-- English modules for 7ème année
(6, 'Basic Grammar and Tenses', 'Present, past and future tenses, sentence structure', 1, 1),
(6, 'Vocabulary Building', 'Essential vocabulary for daily communication and school topics', 2, 1),
(6, 'Reading Comprehension', 'Understanding English texts and developing reading skills', 3, 1);

-- =============================================
-- If we have more subjects, add modules for them too
-- Let's add some conditional modules based on existing subjects
-- =============================================

-- Check if we have subjects for 8ème année and add modules
-- Mathematics for 8ème année (if exists)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) 
SELECT s.id, 'Équations du premier degré', 'Résolution d\'équations linéaires et applications', 1, 1
FROM subjects s 
WHERE s.name = 'Mathématiques' AND s.grade_id = (SELECT id FROM grades WHERE name = '8ème année')
LIMIT 1;

INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) 
SELECT s.id, 'Fonctions linéaires', 'Introduction aux fonctions, représentation graphique', 2, 1
FROM subjects s 
WHERE s.name = 'Mathématiques' AND s.grade_id = (SELECT id FROM grades WHERE name = '8ème année')
LIMIT 1;

-- Physics for 8ème année (if exists)
INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) 
SELECT s.id, 'Électricité de base', 'Circuits électriques simples, courant et tension', 1, 1
FROM subjects s 
WHERE s.name = 'Physique' AND s.grade_id = (SELECT id FROM grades WHERE name = '8ème année')
LIMIT 1;

INSERT INTO `modules` (`subject_id`, `name`, `description`, `order_num`, `created_by`) 
SELECT s.id, 'Mécanique', 'Vitesse, accélération et lois du mouvement', 2, 1
FROM subjects s 
WHERE s.name = 'Physique' AND s.grade_id = (SELECT id FROM grades WHERE name = '8ème année')
LIMIT 1;

-- =============================================
-- Display success message and statistics
-- =============================================
SELECT 'Sample modules data inserted successfully!' AS message;
SELECT COUNT(*) AS total_modules_inserted FROM modules;

-- Display modules by subject for verification
SELECT 
    s.name as subject_name,
    g.name as grade_name,
    COUNT(m.id) as modules_count
FROM subjects s
LEFT JOIN modules m ON s.id = m.subject_id
LEFT JOIN grades g ON s.grade_id = g.id
GROUP BY s.id, s.name, g.name
ORDER BY g.order_num, s.order_num;

-- Display detailed modules list
SELECT 
    g.name as grade_name,
    s.name as subject_name,
    m.name as module_name,
    m.order_num,
    m.created_at
FROM modules m
JOIN subjects s ON m.subject_id = s.id
JOIN grades g ON s.grade_id = g.id
ORDER BY g.order_num, s.order_num, m.order_num;