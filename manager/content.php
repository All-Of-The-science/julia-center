<?php
/**
 * Content Management Interface
 * Phase 5E: Content Management Interface
 * This page allows managers to manage grades and subjects
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require manager authentication
requireManager();

// Include database connection
require_once '../db_connect.php';

// Get manager information for display
$manager_name = getUsername();
$manager_id = getUserId();

// Initialize variables
$grades = [];
$subjects = [];
$modules = [];
$lessons = [];
$exercises = [];
$error_message = '';
$success_message = '';

// Handle grade operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'add_grade':
            $result = addGrade($_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'edit_grade':
            $result = editGrade($_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'delete_grade':
            $result = deleteGrade($_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'add_subject':
            $result = addSubject($_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'edit_subject':
            $result = editSubject($_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
            
        case 'delete_subject':
            $result = deleteSubject($_POST);
            if ($result['success']) {
                $success_message = $result['message'];
            } else {
                $error_message = $result['message'];
            }
            break;
    }
}

/**
 * Add a new grade
 */
function addGrade($data) {
    try {
        // Validate input
        if (empty(trim($data['name']))) {
            return ['success' => false, 'message' => 'Le nom de la classe est obligatoire.'];
        }
        
        if (!isset($data['order_num']) || !is_numeric($data['order_num']) || $data['order_num'] < 1) {
            return ['success' => false, 'message' => 'L\'ordre d\'affichage doit être un nombre positif.'];
        }
        
        $name = trim($data['name']);
        $order_num = (int)$data['order_num'];
        
        // Get database connection
        $pdo = getDBConnection();
        if (!$pdo) {
            return ['success' => false, 'message' => 'Erreur de connexion à la base de données.'];
        }
        
        // Check if grade name already exists
        $check_stmt = $pdo->prepare("SELECT id FROM grades WHERE name = ?");
        $check_stmt->execute([$name]);
        if ($check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Une classe avec ce nom existe déjà.'];
        }
        
        // Check if order number already exists
        $order_check_stmt = $pdo->prepare("SELECT id FROM grades WHERE order_num = ?");
        $order_check_stmt->execute([$order_num]);
        if ($order_check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Une classe avec cet ordre d\'affichage existe déjà.'];
        }
        
        // Insert new grade
        $insert_stmt = $pdo->prepare("INSERT INTO grades (name, order_num) VALUES (?, ?)");
        $result = $insert_stmt->execute([$name, $order_num]);
        
        if ($result) {
            return ['success' => true, 'message' => 'Classe ajoutée avec succès.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de l\'ajout de la classe.'];
        }
        
    } catch (PDOException $e) {
        error_log("Grade addition error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur de base de données lors de l\'ajout.'];
    } catch (Exception $e) {
        error_log("General error in addGrade: " . $e->getMessage());
        return ['success' => false, 'message' => 'Une erreur inattendue s\'est produite.'];
    }
}

/**
 * Edit an existing grade
 */
function editGrade($data) {
    try {
        // Validate input
        if (empty($data['id']) || !is_numeric($data['id'])) {
            return ['success' => false, 'message' => 'ID de classe invalide.'];
        }
        
        if (empty(trim($data['name']))) {
            return ['success' => false, 'message' => 'Le nom de la classe est obligatoire.'];
        }
        
        if (!isset($data['order_num']) || !is_numeric($data['order_num']) || $data['order_num'] < 1) {
            return ['success' => false, 'message' => 'L\'ordre d\'affichage doit être un nombre positif.'];
        }
        
        $id = (int)$data['id'];
        $name = trim($data['name']);
        $order_num = (int)$data['order_num'];
        
        // Get database connection
        $pdo = getDBConnection();
        if (!$pdo) {
            return ['success' => false, 'message' => 'Erreur de connexion à la base de données.'];
        }
        
        // Check if grade exists
        $check_stmt = $pdo->prepare("SELECT id FROM grades WHERE id = ?");
        $check_stmt->execute([$id]);
        if (!$check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Classe introuvable.'];
        }
        
        // Check if grade name already exists (excluding current grade)
        $name_check_stmt = $pdo->prepare("SELECT id FROM grades WHERE name = ? AND id != ?");
        $name_check_stmt->execute([$name, $id]);
        if ($name_check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Une autre classe avec ce nom existe déjà.'];
        }
        
        // Check if order number already exists (excluding current grade)
        $order_check_stmt = $pdo->prepare("SELECT id FROM grades WHERE order_num = ? AND id != ?");
        $order_check_stmt->execute([$order_num, $id]);
        if ($order_check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Une autre classe avec cet ordre d\'affichage existe déjà.'];
        }
        
        // Update grade
        $update_stmt = $pdo->prepare("UPDATE grades SET name = ?, order_num = ? WHERE id = ?");
        $result = $update_stmt->execute([$name, $order_num, $id]);
        
        if ($result) {
            return ['success' => true, 'message' => 'Classe modifiée avec succès.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la modification de la classe.'];
        }
        
    } catch (PDOException $e) {
        error_log("Grade update error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur de base de données lors de la modification.'];
    } catch (Exception $e) {
        error_log("General error in editGrade: " . $e->getMessage());
        return ['success' => false, 'message' => 'Une erreur inattendue s\'est produite.'];
    }
}

/**
 * Delete a grade and all its associated subjects
 */
function deleteGrade($data) {
    try {
        // Validate input
        if (empty($data['id']) || !is_numeric($data['id'])) {
            return ['success' => false, 'message' => 'ID de classe invalide.'];
        }
        
        $id = (int)$data['id'];
        
        // Get database connection
        $pdo = getDBConnection();
        if (!$pdo) {
            return ['success' => false, 'message' => 'Erreur de connexion à la base de données.'];
        }
        
        // Check if grade exists
        $check_stmt = $pdo->prepare("SELECT name FROM grades WHERE id = ?");
        $check_stmt->execute([$id]);
        $grade = $check_stmt->fetch();
        if (!$grade) {
            return ['success' => false, 'message' => 'Classe introuvable.'];
        }
        
        // Count associated subjects
        $subjects_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM subjects WHERE grade_id = ?");
        $subjects_count_stmt->execute([$id]);
        $subjects_count = $subjects_count_stmt->fetch()['count'];
        
        // Begin transaction for safe deletion
        $pdo->beginTransaction();
        
        try {
            // Delete the grade (CASCADE will handle subjects, modules, lessons, exercises)
            $delete_stmt = $pdo->prepare("DELETE FROM grades WHERE id = ?");
            $result = $delete_stmt->execute([$id]);
            
            if ($result) {
                $pdo->commit();
                $message = "Classe \"{$grade['name']}\" supprimée avec succès.";
                if ($subjects_count > 0) {
                    $message .= " ({$subjects_count} matière(s) associée(s) également supprimée(s))";
                }
                return ['success' => true, 'message' => $message];
            } else {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Erreur lors de la suppression de la classe.'];
            }
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Grade deletion transaction error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la suppression de la classe et de ses données associées.'];
        }
        
    } catch (PDOException $e) {
        error_log("Grade deletion error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur de base de données lors de la suppression.'];
    } catch (Exception $e) {
        error_log("General error in deleteGrade: " . $e->getMessage());
        return ['success' => false, 'message' => 'Une erreur inattendue s\'est produite.'];
    }
}

/**
 * Get the next available order number for a grade
 */
function getNextOrderForGrade($grade_id, $table = 'subjects') {
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            return 1; // Default fallback
        }
        
        if ($table === 'subjects') {
            $stmt = $pdo->prepare("SELECT MAX(order_num) as max_order FROM subjects WHERE grade_id = ?");
        } else {
            $stmt = $pdo->prepare("SELECT MAX(order_num) as max_order FROM grades");
            $grade_id = null; // Not needed for grades table
        }
        
        $stmt->execute($grade_id ? [$grade_id] : []);
        $result = $stmt->fetch();
        
        return ($result && $result['max_order']) ? $result['max_order'] + 1 : 1;
        
    } catch (PDOException $e) {
        error_log("Error getting next order: " . $e->getMessage());
        return 1; // Default fallback
    }
}

/**
 * Add a new subject
 */
function addSubject($data) {
    try {
        // Validate input
        if (empty(trim($data['name']))) {
            return ['success' => false, 'message' => 'Le nom de la matière est obligatoire.'];
        }
        
        if (empty($data['grade_id']) || !is_numeric($data['grade_id'])) {
            return ['success' => false, 'message' => 'Veuillez sélectionner une classe valide.'];
        }
        
        if (!isset($data['order_num']) || !is_numeric($data['order_num']) || $data['order_num'] < 1) {
            return ['success' => false, 'message' => 'L\'ordre d\'affichage doit être un nombre positif.'];
        }
        
        if (!isset($data['premium_required']) || !in_array($data['premium_required'], ['0', '1'])) {
            return ['success' => false, 'message' => 'Le statut premium est obligatoire.'];
        }
        
        $name = trim($data['name']);
        $description = isset($data['description']) ? trim($data['description']) : '';
        $grade_id = (int)$data['grade_id'];
        $order_num = (int)$data['order_num'];
        $premium_required = (int)$data['premium_required'];
        
        // Get database connection
        $pdo = getDBConnection();
        if (!$pdo) {
            return ['success' => false, 'message' => 'Erreur de connexion à la base de données.'];
        }
        
        // Check if grade exists
        $grade_check_stmt = $pdo->prepare("SELECT name FROM grades WHERE id = ?");
        $grade_check_stmt->execute([$grade_id]);
        $grade = $grade_check_stmt->fetch();
        if (!$grade) {
            return ['success' => false, 'message' => 'La classe sélectionnée n\'existe pas.'];
        }
        
        // Check if subject name already exists in this grade
        $subject_check_stmt = $pdo->prepare("SELECT id FROM subjects WHERE name = ? AND grade_id = ?");
        $subject_check_stmt->execute([$name, $grade_id]);
        if ($subject_check_stmt->fetch()) {
            return ['success' => false, 'message' => "Une matière avec ce nom existe déjà dans la classe \"{$grade['name']}\"."];
        }
        
        // Check if order number already exists in this grade
        $order_check_stmt = $pdo->prepare("SELECT id FROM subjects WHERE order_num = ? AND grade_id = ?");
        $order_check_stmt->execute([$order_num, $grade_id]);
        if ($order_check_stmt->fetch()) {
            return ['success' => false, 'message' => "Une matière avec cet ordre d\'affichage existe déjà dans la classe \"{$grade['name']}\"."];
        }
        
        // Insert new subject
        $insert_stmt = $pdo->prepare("INSERT INTO subjects (name, description, grade_id, premium_required, order_num) VALUES (?, ?, ?, ?, ?)");
        $result = $insert_stmt->execute([$name, $description, $grade_id, $premium_required, $order_num]);
        
        if ($result) {
            $premium_text = $premium_required ? 'Premium' : 'Gratuite';
            return ['success' => true, 'message' => "Matière \"{$name}\" ({$premium_text}) ajoutée avec succès à la classe \"{$grade['name']}\"."];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de l\'ajout de la matière.'];
        }
        
    } catch (PDOException $e) {
        error_log("Subject addition error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur de base de données lors de l\'ajout.'];
    } catch (Exception $e) {
        error_log("General error in addSubject: " . $e->getMessage());
        return ['success' => false, 'message' => 'Une erreur inattendue s\'est produite.'];
    }
}

/**
 * Edit an existing subject
 */
function editSubject($data) {
    try {
        // Validate input
        if (empty($data['id']) || !is_numeric($data['id'])) {
            return ['success' => false, 'message' => 'ID de matière invalide.'];
        }
        
        if (empty(trim($data['name']))) {
            return ['success' => false, 'message' => 'Le nom de la matière est obligatoire.'];
        }
        
        if (empty($data['grade_id']) || !is_numeric($data['grade_id'])) {
            return ['success' => false, 'message' => 'Veuillez sélectionner une classe valide.'];
        }
        
        if (!isset($data['order_num']) || !is_numeric($data['order_num']) || $data['order_num'] < 1) {
            return ['success' => false, 'message' => 'L\'ordre d\'affichage doit être un nombre positif.'];
        }
        
        if (!isset($data['premium_required']) || !in_array($data['premium_required'], ['0', '1'])) {
            return ['success' => false, 'message' => 'Le statut premium est obligatoire.'];
        }
        
        $id = (int)$data['id'];
        $name = trim($data['name']);
        $description = isset($data['description']) ? trim($data['description']) : '';
        $grade_id = (int)$data['grade_id'];
        $order_num = (int)$data['order_num'];
        $premium_required = (int)$data['premium_required'];
        
        // Get database connection
        $pdo = getDBConnection();
        if (!$pdo) {
            return ['success' => false, 'message' => 'Erreur de connexion à la base de données.'];
        }
        
        // Check if subject exists
        $subject_check_stmt = $pdo->prepare("SELECT name FROM subjects WHERE id = ?");
        $subject_check_stmt->execute([$id]);
        if (!$subject_check_stmt->fetch()) {
            return ['success' => false, 'message' => 'Matière introuvable.'];
        }
        
        // Check if grade exists
        $grade_check_stmt = $pdo->prepare("SELECT name FROM grades WHERE id = ?");
        $grade_check_stmt->execute([$grade_id]);
        $grade = $grade_check_stmt->fetch();
        if (!$grade) {
            return ['success' => false, 'message' => 'La classe sélectionnée n\'existe pas.'];
        }
        
        // Check if subject name already exists in this grade (excluding current subject)
        $name_check_stmt = $pdo->prepare("SELECT id FROM subjects WHERE name = ? AND grade_id = ? AND id != ?");
        $name_check_stmt->execute([$name, $grade_id, $id]);
        if ($name_check_stmt->fetch()) {
            return ['success' => false, 'message' => "Une autre matière avec ce nom existe déjà dans la classe \"{$grade['name']}\"."];
        }
        
        // Check if order number already exists in this grade (excluding current subject)
        $order_check_stmt = $pdo->prepare("SELECT id FROM subjects WHERE order_num = ? AND grade_id = ? AND id != ?");
        $order_check_stmt->execute([$order_num, $grade_id, $id]);
        if ($order_check_stmt->fetch()) {
            return ['success' => false, 'message' => "Une autre matière avec cet ordre d\'affichage existe déjà dans la classe \"{$grade['name']}\"."];
        }
        
        // Update subject
        $update_stmt = $pdo->prepare("UPDATE subjects SET name = ?, description = ?, grade_id = ?, premium_required = ?, order_num = ? WHERE id = ?");
        $result = $update_stmt->execute([$name, $description, $grade_id, $premium_required, $order_num, $id]);
        
        if ($result) {
            $premium_text = $premium_required ? 'Premium' : 'Gratuite';
            return ['success' => true, 'message' => "Matière \"{$name}\" ({$premium_text}) modifiée avec succès dans la classe \"{$grade['name']}\"."];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de la modification de la matière.'];
        }
        
    } catch (PDOException $e) {
        error_log("Subject update error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur de base de données lors de la modification.'];
    } catch (Exception $e) {
        error_log("General error in editSubject: " . $e->getMessage());
        return ['success' => false, 'message' => 'Une erreur inattendue s\'est produite.'];
    }
}

/**
 * Delete a subject and all its associated modules, lessons, exercises
 */
function deleteSubject($data) {
    try {
        // Validate input
        if (empty($data['id']) || !is_numeric($data['id'])) {
            return ['success' => false, 'message' => 'ID de matière invalide.'];
        }
        
        $id = (int)$data['id'];
        
        // Get database connection
        $pdo = getDBConnection();
        if (!$pdo) {
            return ['success' => false, 'message' => 'Erreur de connexion à la base de données.'];
        }
        
        // Check if subject exists and get details
        $check_stmt = $pdo->prepare("
            SELECT s.name, g.name as grade_name 
            FROM subjects s 
            INNER JOIN grades g ON s.grade_id = g.id 
            WHERE s.id = ?
        ");
        $check_stmt->execute([$id]);
        $subject = $check_stmt->fetch();
        if (!$subject) {
            return ['success' => false, 'message' => 'Matière introuvable.'];
        }
        
        // Count associated modules
        $modules_count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM modules WHERE subject_id = ?");
        $modules_count_stmt->execute([$id]);
        $modules_count = $modules_count_stmt->fetch()['count'];
        
        // Count associated lessons (through modules)
        $lessons_count_stmt = $pdo->prepare("
            SELECT COUNT(l.id) as count 
            FROM lessons l 
            INNER JOIN modules m ON l.module_id = m.id 
            WHERE m.subject_id = ?
        ");
        $lessons_count_stmt->execute([$id]);
        $lessons_count = $lessons_count_stmt->fetch()['count'];
        
        // Count associated exercises (through modules)
        $exercises_count_stmt = $pdo->prepare("
            SELECT COUNT(e.id) as count 
            FROM exercises e 
            INNER JOIN modules m ON e.module_id = m.id 
            WHERE m.subject_id = ?
        ");
        $exercises_count_stmt->execute([$id]);
        $exercises_count = $exercises_count_stmt->fetch()['count'];
        
        // Begin transaction for safe deletion
        $pdo->beginTransaction();
        
        try {
            // Delete the subject (CASCADE will handle modules, lessons, exercises)
            $delete_stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
            $result = $delete_stmt->execute([$id]);
            
            if ($result) {
                $pdo->commit();
                
                $message = "Matière \"{$subject['name']}\" supprimée avec succès de la classe \"{$subject['grade_name']}\".";
                
                $deletions = [];
                if ($modules_count > 0) $deletions[] = "{$modules_count} module(s)";
                if ($lessons_count > 0) $deletions[] = "{$lessons_count} leçon(s)";
                if ($exercises_count > 0) $deletions[] = "{$exercises_count} exercice(s)";
                
                if (!empty($deletions)) {
                    $message .= " (" . implode(', ', $deletions) . " également supprimé(s))";
                }
                
                return ['success' => true, 'message' => $message];
            } else {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Erreur lors de la suppression de la matière.'];
            }
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Subject deletion transaction error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la suppression de la matière et de ses données associées.'];
        }
        
    } catch (PDOException $e) {
        error_log("Subject deletion error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Erreur de base de données lors de la suppression.'];
    } catch (Exception $e) {
        error_log("General error in deleteSubject: " . $e->getMessage());
        return ['success' => false, 'message' => 'Une erreur inattendue s\'est produite.'];
    }
}

try {
    // Get database connection
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Fetch all grades ordered by order_num
        $grades_stmt = $pdo->prepare("SELECT id, name, order_num, created_at FROM grades ORDER BY order_num ASC, name ASC");
        $grades_stmt->execute();
        $grades = $grades_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch all subjects with grade information
        $subjects_stmt = $pdo->prepare("
            SELECT s.id, s.name, s.description, s.grade_id, s.premium_required, s.order_num, s.created_at,
                   g.name as grade_name, g.order_num as grade_order
            FROM subjects s 
            INNER JOIN grades g ON s.grade_id = g.id 
            ORDER BY g.order_num ASC, s.order_num ASC, s.name ASC
        ");
        $subjects_stmt->execute();
        $subjects = $subjects_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch all modules with subject and grade information
        $modules_stmt = $pdo->prepare("
            SELECT m.id, m.subject_id, m.name, m.description, m.order_num, m.created_by, m.created_at,
                   s.name as subject_name, s.premium_required as subject_premium,
                   g.name as grade_name, g.order_num as grade_order,
                   u.username as creator_name
            FROM modules m 
            INNER JOIN subjects s ON m.subject_id = s.id 
            INNER JOIN grades g ON s.grade_id = g.id 
            LEFT JOIN users u ON m.created_by = u.id
            ORDER BY g.order_num ASC, s.order_num ASC, m.order_num ASC, m.name ASC
        ");
        $modules_stmt->execute();
        $modules = $modules_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch all lessons with module, subject and grade information
        $lessons_stmt = $pdo->prepare("
            SELECT l.id, l.module_id, l.title, l.video_url, l.pdf_path, l.teacher_id, l.order_num, l.created_at,
                   m.name as module_name,
                   s.name as subject_name, s.premium_required as subject_premium,
                   g.name as grade_name, g.order_num as grade_order,
                   u.username as teacher_name
            FROM lessons l 
            INNER JOIN modules m ON l.module_id = m.id 
            INNER JOIN subjects s ON m.subject_id = s.id 
            INNER JOIN grades g ON s.grade_id = g.id 
            LEFT JOIN users u ON l.teacher_id = u.id
            ORDER BY g.order_num ASC, s.order_num ASC, m.order_num ASC, l.order_num ASC, l.title ASC
        ");
        $lessons_stmt->execute();
        $lessons = $lessons_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch all exercises with module, subject and grade information
        $exercises_stmt = $pdo->prepare("
            SELECT e.id, e.module_id, e.title, e.description, e.teacher_id, e.due_date, e.created_at,
                   m.name as module_name,
                   s.name as subject_name, s.premium_required as subject_premium,
                   g.name as grade_name, g.order_num as grade_order,
                   u.username as teacher_name
            FROM exercises e 
            INNER JOIN modules m ON e.module_id = m.id 
            INNER JOIN subjects s ON m.subject_id = s.id 
            INNER JOIN grades g ON s.grade_id = g.id 
            LEFT JOIN users u ON e.teacher_id = u.id
            ORDER BY g.order_num ASC, s.order_num ASC, m.order_num ASC, e.due_date ASC, e.title ASC
        ");
        $exercises_stmt->execute();
        $exercises = $exercises_stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Impossible de se connecter à la base de données.";
    }
} catch (PDOException $e) {
    if (function_exists('isDevelopment') && isDevelopment()) {
        $error_message = "Erreur de base de données: " . $e->getMessage();
    } else {
        $error_message = "Une erreur s'est produite lors du chargement du contenu.";
    }
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="display-6 mb-2">
                        <i class="fas fa-book me-3"></i>
                        Gestion du Contenu
                    </h1>
                    <p class="text-muted mb-0">
                        Gérez les classes et matières de la plateforme
                    </p>
                </div>
                <div>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Retour au tableau de bord
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Content Statistics -->
    <div class="row mb-4">
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-primary mb-2">
                        <i class="fas fa-graduation-cap fa-2x"></i>
                    </div>
                    <h4 class="text-primary mb-0"><?php echo count($grades); ?></h4>
                    <small class="text-muted">Classes</small>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-success mb-2">
                        <i class="fas fa-book-open fa-2x"></i>
                    </div>
                    <h4 class="text-success mb-0"><?php echo count($subjects); ?></h4>
                    <small class="text-muted">Matières</small>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-info mb-2">
                        <i class="fas fa-layer-group fa-2x"></i>
                    </div>
                    <h4 class="text-info mb-0"><?php echo count($modules); ?></h4>
                    <small class="text-muted">Modules</small>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-warning mb-2">
                        <i class="fas fa-play-circle fa-2x"></i>
                    </div>
                    <h4 class="text-warning mb-0"><?php echo count($lessons); ?></h4>
                    <small class="text-muted">Leçons</small>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-danger mb-2">
                        <i class="fas fa-tasks fa-2x"></i>
                    </div>
                    <h4 class="text-danger mb-0"><?php echo count($exercises); ?></h4>
                    <small class="text-muted">Exercices</small>
                </div>
            </div>
        </div>
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <div class="text-secondary mb-2">
                        <i class="fas fa-crown fa-2x"></i>
                    </div>
                    <h4 class="text-secondary mb-0">
                        <?php echo count(array_filter($subjects, fn($s) => $s['premium_required'] == 1)); ?>
                    </h4>
                    <small class="text-muted">Premium</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Management Tabs -->
    <div class="card shadow-sm">
        <div class="card-header p-0">
            <ul class="nav nav-tabs nav-fill" id="contentTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="hierarchy-tab" data-bs-toggle="tab" data-bs-target="#hierarchy" type="button" role="tab" aria-controls="hierarchy" aria-selected="true">
                        <i class="fas fa-sitemap me-2"></i>
                        Vue Hiérarchique
                        <span class="badge bg-primary ms-2">Tout</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="grades-tab" data-bs-toggle="tab" data-bs-target="#grades" type="button" role="tab" aria-controls="grades" aria-selected="false">
                        <i class="fas fa-graduation-cap me-2"></i>
                        Classes
                        <span class="badge bg-primary ms-2"><?php echo count($grades); ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="subjects-tab" data-bs-toggle="tab" data-bs-target="#subjects" type="button" role="tab" aria-controls="subjects" aria-selected="false">
                        <i class="fas fa-book-open me-2"></i>
                        Matières
                        <span class="badge bg-success ms-2"><?php echo count($subjects); ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="modules-tab" data-bs-toggle="tab" data-bs-target="#modules" type="button" role="tab" aria-controls="modules" aria-selected="false">
                        <i class="fas fa-layer-group me-2"></i>
                        Modules
                        <span class="badge bg-info ms-2"><?php echo count($modules); ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="lessons-tab" data-bs-toggle="tab" data-bs-target="#lessons" type="button" role="tab" aria-controls="lessons" aria-selected="false">
                        <i class="fas fa-play-circle me-2"></i>
                        Leçons
                        <span class="badge bg-warning ms-2"><?php echo count($lessons); ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="exercises-tab" data-bs-toggle="tab" data-bs-target="#exercises" type="button" role="tab" aria-controls="exercises" aria-selected="false">
                        <i class="fas fa-tasks me-2"></i>
                        Exercices
                        <span class="badge bg-danger ms-2"><?php echo count($exercises); ?></span>
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="contentTabsContent">
                
                <!-- Hierarchical View Tab -->
                <div class="tab-pane fade show active" id="hierarchy" role="tabpanel" aria-labelledby="hierarchy-tab">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">
                            <i class="fas fa-sitemap me-2"></i>
                            Vue Hiérarchique du Contenu
                        </h5>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="expandAllBtn">
                                <i class="fas fa-expand-alt me-1"></i>
                                Tout Développer
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="collapseAllBtn">
                                <i class="fas fa-compress-alt me-1"></i>
                                Tout Réduire
                            </button>
                        </div>
                    </div>

                    <?php if (empty($grades)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-sitemap fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucun contenu trouvé</h5>
                            <p class="text-muted">Commencez par créer des classes pour organiser votre contenu.</p>
                        </div>
                    <?php else: ?>
                        <div class="hierarchy-container">
                            <?php foreach ($grades as $grade): ?>
                                <div class="hierarchy-item grade-item mb-4">
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="d-flex align-items-center">
                                                    <button class="btn btn-sm btn-outline-light me-3 toggle-btn" data-bs-toggle="collapse" data-bs-target="#grade-<?php echo $grade['id']; ?>">
                                                        <i class="fas fa-chevron-down"></i>
                                                    </button>
                                                    <i class="fas fa-graduation-cap me-2"></i>
                                                    <h6 class="mb-0"><?php echo htmlspecialchars($grade['name']); ?></h6>
                                                </div>
                                                <div class="d-flex align-items-center">
                                                    <?php 
                                                    $grade_subjects = array_filter($subjects, fn($s) => $s['grade_id'] == $grade['id']);
                                                    echo '<span class="badge bg-light text-dark me-2">' . count($grade_subjects) . ' matières</span>';
                                                    ?>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button class="btn btn-outline-light btn-sm add-subject-to-grade-btn" 
                                                                data-grade-id="<?php echo $grade['id']; ?>"
                                                                data-grade-name="<?php echo htmlspecialchars($grade['name']); ?>"
                                                                title="Ajouter Matière à cette Classe">
                                                            <i class="fas fa-plus"></i>
                                                        </button>
                                                        <button class="btn btn-outline-light btn-sm edit-grade-btn" 
                                                                data-grade-id="<?php echo $grade['id']; ?>"
                                                                data-grade-name="<?php echo htmlspecialchars($grade['name']); ?>"
                                                                data-grade-order="<?php echo $grade['order_num']; ?>"
                                                                title="Modifier">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="collapse" id="grade-<?php echo $grade['id']; ?>">
                                            <div class="card-body p-0">
                                                <?php if (empty($grade_subjects)): ?>
                                                    <div class="p-4 text-center text-muted">
                                                        <i class="fas fa-book-open fa-2x mb-2"></i>
                                                        <p class="mb-0">Aucune matière dans cette classe</p>
                                                    </div>
                                                <?php else: ?>
                                                    <?php foreach ($grade_subjects as $subject): ?>
                                                        <div class="hierarchy-item subject-item border-bottom">
                                                            <div class="p-3 bg-light">
                                                                <div class="d-flex justify-content-between align-items-center">
                                                                    <div class="d-flex align-items-center">
                                                                        <button class="btn btn-sm btn-outline-secondary me-3 toggle-btn" data-bs-toggle="collapse" data-bs-target="#subject-<?php echo $subject['id']; ?>">
                                                                            <i class="fas fa-chevron-down"></i>
                                                                        </button>
                                                                        <i class="fas fa-book-open me-2 text-success"></i>
                                                                        <strong class="text-success"><?php echo htmlspecialchars($subject['name']); ?></strong>
                                                                        <?php if ($subject['premium_required']): ?>
                                                                            <span class="badge bg-warning text-dark ms-2">Premium</span>
                                                                        <?php else: ?>
                                                                            <span class="badge bg-success ms-2">Gratuit</span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="d-flex align-items-center">
                                                                        <?php 
                                                                        $subject_modules = array_filter($modules, fn($m) => $m['subject_id'] == $subject['id']);
                                                                        echo '<span class="badge bg-info me-2">' . count($subject_modules) . ' modules</span>';
                                                                        ?>
                                                                        <div class="btn-group btn-group-sm" role="group">
                                                                            <button class="btn btn-outline-info btn-sm" title="Ajouter Module">
                                                                                <i class="fas fa-plus"></i>
                                                                            </button>
                                                                            <button class="btn btn-outline-secondary btn-sm" title="Modifier">
                                                                                <i class="fas fa-edit"></i>
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="collapse" id="subject-<?php echo $subject['id']; ?>">
                                                                <div class="ps-4">
                                                                    <?php if (empty($subject_modules)): ?>
                                                                        <div class="p-3 text-center text-muted">
                                                                            <i class="fas fa-layer-group fa-2x mb-2"></i>
                                                                            <p class="mb-0">Aucun module dans cette matière</p>
                                                                        </div>
                                                                    <?php else: ?>
                                                                        <?php foreach ($subject_modules as $module): ?>
                                                                            <div class="hierarchy-item module-item border-bottom border-light">
                                                                                <div class="p-3">
                                                                                    <div class="d-flex justify-content-between align-items-center">
                                                                                        <div class="d-flex align-items-center">
                                                                                            <button class="btn btn-sm btn-outline-info me-3 toggle-btn" data-bs-toggle="collapse" data-bs-target="#module-<?php echo $module['id']; ?>">
                                                                                                <i class="fas fa-chevron-down"></i>
                                                                                            </button>
                                                                                            <i class="fas fa-layer-group me-2 text-info"></i>
                                                                                            <strong class="text-info"><?php echo htmlspecialchars($module['name']); ?></strong>
                                                                                        </div>
                                                                                        <div class="d-flex align-items-center">
                                                                                            <?php 
                                                                                            $module_lessons = array_filter($lessons, fn($l) => $l['module_id'] == $module['id']);
                                                                                            $module_exercises = array_filter($exercises, fn($e) => $e['module_id'] == $module['id']);
                                                                                            echo '<span class="badge bg-warning text-dark me-1">' . count($module_lessons) . ' leçons</span>';
                                                                                            echo '<span class="badge bg-danger me-2">' . count($module_exercises) . ' exercices</span>';
                                                                                            ?>
                                                                                            <div class="btn-group btn-group-sm" role="group">
                                                                                                <button class="btn btn-outline-warning btn-sm" title="Ajouter Leçon">
                                                                                                    <i class="fas fa-plus"></i>
                                                                                                </button>
                                                                                                <button class="btn btn-outline-info btn-sm" title="Modifier">
                                                                                                    <i class="fas fa-edit"></i>
                                                                                                </button>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="collapse" id="module-<?php echo $module['id']; ?>">
                                                                                    <div class="ps-4">
                                                                                        <!-- Lessons -->
                                                                                        <?php if (!empty($module_lessons)): ?>
                                                                                            <div class="mb-3">
                                                                                                <h6 class="text-warning mb-2">
                                                                                                    <i class="fas fa-play-circle me-1"></i>
                                                                                                    Leçons
                                                                                                </h6>
                                                                                                <?php foreach ($module_lessons as $lesson): ?>
                                                                                                    <div class="d-flex justify-content-between align-items-center p-2 border rounded mb-2">
                                                                                                        <div class="d-flex align-items-center">
                                                                                                            <i class="fas fa-play-circle me-2 text-warning"></i>
                                                                                                            <span><?php echo htmlspecialchars($lesson['title']); ?></span>
                                                                                                            <?php if ($lesson['video_url']): ?>
                                                                                                                <i class="fas fa-video ms-2 text-primary" title="Vidéo disponible"></i>
                                                                                                            <?php endif; ?>
                                                                                                            <?php if ($lesson['pdf_path']): ?>
                                                                                                                <i class="fas fa-file-pdf ms-1 text-danger" title="PDF disponible"></i>
                                                                                                            <?php endif; ?>
                                                                                                        </div>
                                                                                                        <div class="btn-group btn-group-sm">
                                                                                                            <button class="btn btn-outline-warning btn-sm" title="Modifier">
                                                                                                                <i class="fas fa-edit"></i>
                                                                                                            </button>
                                                                                                            <button class="btn btn-outline-danger btn-sm" title="Supprimer">
                                                                                                                <i class="fas fa-trash"></i>
                                                                                                            </button>
                                                                                                        </div>
                                                                                                    </div>
                                                                                                <?php endforeach; ?>
                                                                                            </div>
                                                                                        <?php endif; ?>
                                                                                        
                                                                                        <!-- Exercises -->
                                                                                        <?php if (!empty($module_exercises)): ?>
                                                                                            <div class="mb-3">
                                                                                                <h6 class="text-danger mb-2">
                                                                                                    <i class="fas fa-tasks me-1"></i>
                                                                                                    Exercices
                                                                                                </h6>
                                                                                                <?php foreach ($module_exercises as $exercise): ?>
                                                                                                    <div class="d-flex justify-content-between align-items-center p-2 border rounded mb-2">
                                                                                                        <div class="d-flex align-items-center">
                                                                                                            <i class="fas fa-tasks me-2 text-danger"></i>
                                                                                                            <span><?php echo htmlspecialchars($exercise['title']); ?></span>
                                                                                                            <?php if ($exercise['due_date']): ?>
                                                                                                                <small class="text-muted ms-2">
                                                                                                                    <i class="fas fa-calendar me-1"></i>
                                                                                                                    <?php echo date('d/m/Y', strtotime($exercise['due_date'])); ?>
                                                                                                                </small>
                                                                                                            <?php endif; ?>
                                                                                                        </div>
                                                                                                        <div class="btn-group btn-group-sm">
                                                                                                            <button class="btn btn-outline-danger btn-sm" title="Modifier">
                                                                                                                <i class="fas fa-edit"></i>
                                                                                                            </button>
                                                                                                            <button class="btn btn-outline-danger btn-sm" title="Supprimer">
                                                                                                                <i class="fas fa-trash"></i>
                                                                                                            </button>
                                                                                                        </div>
                                                                                                    </div>
                                                                                                <?php endforeach; ?>
                                                                                            </div>
                                                                                        <?php endif; ?>
                                                                                        
                                                                                        <?php if (empty($module_lessons) && empty($module_exercises)): ?>
                                                                                            <div class="p-3 text-center text-muted">
                                                                                                <i class="fas fa-folder-open fa-2x mb-2"></i>
                                                                                                <p class="mb-0">Aucun contenu dans ce module</p>
                                                                                            </div>
                                                                                        <?php endif; ?>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        <?php endforeach; ?>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Grades Management Tab -->
                <div class="tab-pane fade" id="grades" role="tabpanel" aria-labelledby="grades-tab">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Gestion des Classes
                        </h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGradeModal">
                            <i class="fas fa-plus me-2"></i>
                            Ajouter une Classe
                        </button>
                    </div>

                    <?php if (empty($grades)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucune classe trouvée</h5>
                            <p class="text-muted">Commencez par ajouter des classes pour organiser votre contenu.</p>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addGradeModal">
                                <i class="fas fa-plus me-2"></i>
                                Ajouter la première classe
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">
                                            <i class="fas fa-sort-numeric-down me-2"></i>
                                            Ordre
                                        </th>
                                        <th scope="col">
                                            <i class="fas fa-graduation-cap me-2"></i>
                                            Nom de la Classe
                                        </th>
                                        <th scope="col">
                                            <i class="fas fa-book me-2"></i>
                                            Matières
                                        </th>
                                        <th scope="col">
                                            <i class="fas fa-calendar me-2"></i>
                                            Date de Création
                                        </th>
                                        <th scope="col">
                                            <i class="fas fa-cogs me-2"></i>
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grades as $grade): ?>
                                        <tr>
                                            <!-- Order Column -->
                                            <td>
                                                <span class="badge bg-secondary fs-6">
                                                    <?php echo $grade['order_num']; ?>
                                                </span>
                                            </td>

                                            <!-- Grade Name Column -->
                                            <td>
                                                <div class="fw-bold text-primary">
                                                    <?php echo htmlspecialchars($grade['name']); ?>
                                                </div>
                                                <small class="text-muted">ID: <?php echo $grade['id']; ?></small>
                                            </td>

                                            <!-- Subjects Count Column -->
                                            <td>
                                                <?php 
                                                $grade_subjects = array_filter($subjects, fn($s) => $s['grade_id'] == $grade['id']);
                                                $subjects_count = count($grade_subjects);
                                                $premium_count = count(array_filter($grade_subjects, fn($s) => $s['premium_required'] == 1));
                                                $free_count = $subjects_count - $premium_count;
                                                ?>
                                                <div class="d-flex gap-2">
                                                    <span class="badge bg-info">
                                                        <i class="fas fa-book me-1"></i>
                                                        <?php echo $subjects_count; ?> Total
                                                    </span>
                                                    <?php if ($premium_count > 0): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="fas fa-crown me-1"></i>
                                                            <?php echo $premium_count; ?> Premium
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($free_count > 0): ?>
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-unlock me-1"></i>
                                                            <?php echo $free_count; ?> Gratuit
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <!-- Creation Date Column -->
                                            <td>
                                                <div class="text-nowrap">
                                                    <?php echo date('d/m/Y', strtotime($grade['created_at'])); ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($grade['created_at'])); ?>
                                                </small>
                                            </td>

                                            <!-- Actions Column -->
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-outline-primary btn-sm edit-grade-btn" 
                                                            data-grade-id="<?php echo $grade['id']; ?>"
                                                            data-grade-name="<?php echo htmlspecialchars($grade['name']); ?>"
                                                            data-grade-order="<?php echo $grade['order_num']; ?>"
                                                            title="Modifier">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger btn-sm delete-grade-btn" 
                                                            data-grade-id="<?php echo $grade['id']; ?>"
                                                            data-grade-name="<?php echo htmlspecialchars($grade['name']); ?>"
                                                            data-subjects-count="<?php echo $subjects_count; ?>"
                                                            title="Supprimer">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Subjects Management Tab -->
                <div class="tab-pane fade" id="subjects" role="tabpanel" aria-labelledby="subjects-tab">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="mb-0">
                            <i class="fas fa-book-open me-2"></i>
                            Gestion des Matières
                        </h5>
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                            <i class="fas fa-plus me-2"></i>
                            Ajouter une Matière
                        </button>
                    </div>

                    <?php if (empty($subjects)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucune matière trouvée</h5>
                            <p class="text-muted">
                                <?php if (empty($grades)): ?>
                                    Vous devez d'abord créer des classes avant d'ajouter des matières.
                                <?php else: ?>
                                    Commencez par ajouter des matières à vos classes.
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($grades)): ?>
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                                    <i class="fas fa-plus me-2"></i>
                                    Ajouter la première matière
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Advanced Filters and Search -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h6 class="mb-0">
                                            <i class="fas fa-filter me-2"></i>
                                            Filtres et Recherche
                                        </h6>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="clearFiltersBtn">
                                            <i class="fas fa-times me-1"></i>
                                            Effacer les Filtres
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <!-- Search Input -->
                                    <div class="col-md-4">
                                        <label for="subjectSearch" class="form-label">Rechercher une matière</label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="fas fa-search"></i>
                                            </span>
                                            <input type="text" class="form-control" id="subjectSearch" placeholder="Nom de la matière...">
                                        </div>
                                    </div>
                                    
                                    <!-- Grade Filter -->
                                    <div class="col-md-3">
                                        <label for="gradeFilter" class="form-label">Filtrer par classe</label>
                                        <select class="form-select" id="gradeFilter">
                                            <option value="">Toutes les classes</option>
                                            <?php foreach ($grades as $grade): ?>
                                                <option value="<?php echo $grade['id']; ?>">
                                                    <?php echo htmlspecialchars($grade['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <!-- Premium Filter -->
                                    <div class="col-md-3">
                                        <label for="premiumFilter" class="form-label">Filtrer par statut</label>
                                        <select class="form-select" id="premiumFilter">
                                            <option value="">Tous les statuts</option>
                                            <option value="1">Premium seulement</option>
                                            <option value="0">Gratuit seulement</option>
                                        </select>
                                    </div>
                                    
                                    <!-- View Toggle -->
                                    <div class="col-md-2">
                                        <label class="form-label">Mode d'affichage</label>
                                        <div class="btn-group w-100" role="group">
                                            <input type="radio" class="btn-check" name="viewMode" id="cardView" checked>
                                            <label class="btn btn-outline-primary" for="cardView" title="Vue Cartes">
                                                <i class="fas fa-th-large"></i>
                                            </label>
                                            <input type="radio" class="btn-check" name="viewMode" id="tableView">
                                            <label class="btn btn-outline-primary" for="tableView" title="Vue Tableau">
                                                <i class="fas fa-table"></i>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Results Summary -->
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <span class="text-muted">
                                    <span id="visibleSubjectsCount"><?php echo count($subjects); ?></span> matière(s) affichée(s) 
                                    sur <span id="totalSubjectsCount"><?php echo count($subjects); ?></span> au total
                                </span>
                            </div>
                            <div>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-secondary" id="sortByName">
                                        <i class="fas fa-sort-alpha-down me-1"></i>
                                        Nom
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="sortByGrade">
                                        <i class="fas fa-graduation-cap me-1"></i>
                                        Classe
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="sortByDate">
                                        <i class="fas fa-calendar me-1"></i>
                                        Date
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Card View (Default) -->
                        <div id="subjectsCardView">
                            <?php 
                            // Group subjects by grade for better organization
                            $subjects_by_grade = [];
                            foreach ($subjects as $subject) {
                                $subjects_by_grade[$subject['grade_id']][] = $subject;
                            }
                            ?>
                            
                            <?php foreach ($grades as $grade): ?>
                                <?php 
                                $grade_subjects = $subjects_by_grade[$grade['id']] ?? [];
                                if (empty($grade_subjects)) continue;
                                ?>
                                
                                <div class="grade-group mb-4" data-grade-id="<?php echo $grade['id']; ?>">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="text-primary mb-0">
                                            <i class="fas fa-graduation-cap me-2"></i>
                                            <?php echo htmlspecialchars($grade['name']); ?>
                                            <span class="badge bg-primary ms-2"><?php echo count($grade_subjects); ?> matière(s)</span>
                                        </h6>
                                        <div class="d-flex align-items-center">
                                            <button class="btn btn-sm btn-success me-2 add-subject-to-grade-btn" 
                                                    data-grade-id="<?php echo $grade['id']; ?>"
                                                    data-grade-name="<?php echo htmlspecialchars($grade['name']); ?>"
                                                    title="Ajouter une Matière à <?php echo htmlspecialchars($grade['name']); ?>">
                                                <i class="fas fa-plus me-1"></i>
                                                Ajouter Matière
                                            </button>
                                            <button class="btn btn-sm btn-outline-primary grade-toggle" data-bs-toggle="collapse" data-bs-target="#gradeSubjects-<?php echo $grade['id']; ?>">
                                                <i class="fas fa-chevron-down"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="collapse show" id="gradeSubjects-<?php echo $grade['id']; ?>">
                                        <div class="row g-3">
                                            <?php foreach ($grade_subjects as $subject): ?>
                                                <div class="col-lg-4 col-md-6 subject-card" 
                                                     data-subject-name="<?php echo strtolower(htmlspecialchars($subject['name'])); ?>"
                                                     data-grade-id="<?php echo $subject['grade_id']; ?>"
                                                     data-premium="<?php echo $subject['premium_required']; ?>"
                                                     data-created="<?php echo $subject['created_at']; ?>">
                                                    <div class="card h-100 subject-item-card">
                                                        <div class="card-header d-flex justify-content-between align-items-center">
                                                            <div class="d-flex align-items-center">
                                                                <i class="fas fa-book-open text-success me-2"></i>
                                                                <span class="fw-bold text-success"><?php echo htmlspecialchars($subject['name']); ?></span>
                                                            </div>
                                                            <?php if ($subject['premium_required']): ?>
                                                                <span class="badge bg-warning text-dark">
                                                                    <i class="fas fa-crown me-1"></i>Premium
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success">
                                                                    <i class="fas fa-unlock me-1"></i>Gratuit
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="card-body">
                                                            <?php if (!empty($subject['description'])): ?>
                                                                <p class="card-text text-muted small mb-3">
                                                                    <?php echo htmlspecialchars(substr($subject['description'], 0, 120)); ?>
                                                                    <?php if (strlen($subject['description']) > 120): ?>...<?php endif; ?>
                                                                </p>
                                                            <?php endif; ?>
                                                            
                                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                                <small class="text-muted">
                                                                    <i class="fas fa-calendar me-1"></i>
                                                                    <?php echo date('d/m/Y', strtotime($subject['created_at'])); ?>
                                                                </small>
                                                                <span class="badge bg-secondary">
                                                                    Ordre: <?php echo $subject['order_num']; ?>
                                                                </span>
                                                            </div>
                                                            
                                                            <!-- Module count for this subject -->
                                                            <?php 
                                                            $subject_modules = array_filter($modules, fn($m) => $m['subject_id'] == $subject['id']);
                                                            $subject_lessons = array_filter($lessons, fn($l) => in_array($l['module_id'], array_column($subject_modules, 'id')));
                                                            $subject_exercises = array_filter($exercises, fn($e) => in_array($e['module_id'], array_column($subject_modules, 'id')));
                                                            ?>
                                                            
                                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                                <div class="d-flex gap-1">
                                                                    <span class="badge bg-info" title="Modules">
                                                                        <i class="fas fa-layer-group me-1"></i><?php echo count($subject_modules); ?>
                                                                    </span>
                                                                    <span class="badge bg-warning text-dark" title="Leçons">
                                                                        <i class="fas fa-play-circle me-1"></i><?php echo count($subject_lessons); ?>
                                                                    </span>
                                                                    <span class="badge bg-danger" title="Exercices">
                                                                        <i class="fas fa-tasks me-1"></i><?php echo count($subject_exercises); ?>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="card-footer bg-transparent">
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <small class="text-muted">ID: <?php echo $subject['id']; ?></small>
                                                                <div class="btn-group btn-group-sm" role="group">
                                                                    <button type="button" class="btn btn-outline-success edit-subject-btn" 
                                                                            data-subject-id="<?php echo $subject['id']; ?>"
                                                                            data-subject-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                                            data-subject-description="<?php echo htmlspecialchars($subject['description']); ?>"
                                                                            data-subject-grade="<?php echo $subject['grade_id']; ?>"
                                                                            data-subject-premium="<?php echo $subject['premium_required']; ?>"
                                                                            data-subject-order="<?php echo $subject['order_num']; ?>"
                                                                            title="Modifier">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    <button type="button" class="btn btn-outline-danger delete-subject-btn" 
                                                                            data-subject-id="<?php echo $subject['id']; ?>"
                                                                            data-subject-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                                            data-grade-name="<?php echo htmlspecialchars($subject['grade_name']); ?>"
                                                                            title="Supprimer">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Table View (Hidden by default) -->
                        <div id="subjectsTableView" style="display: none;">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col">
                                                <i class="fas fa-graduation-cap me-2"></i>
                                                Classe
                                            </th>
                                            <th scope="col">
                                                <i class="fas fa-sort-numeric-down me-2"></i>
                                                Ordre
                                            </th>
                                            <th scope="col">
                                                <i class="fas fa-book-open me-2"></i>
                                                Matière
                                            </th>
                                            <th scope="col">
                                                <i class="fas fa-layer-group me-2"></i>
                                                Contenu
                                            </th>
                                            <th scope="col">
                                                <i class="fas fa-crown me-2"></i>
                                                Statut
                                            </th>
                                            <th scope="col">
                                                <i class="fas fa-calendar me-2"></i>
                                                Date
                                            </th>
                                            <th scope="col">
                                                <i class="fas fa-cogs me-2"></i>
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody id="subjectsTableBody">
                                        <?php foreach ($subjects as $subject): ?>
                                            <tr class="subject-row" 
                                                data-subject-name="<?php echo strtolower(htmlspecialchars($subject['name'])); ?>"
                                                data-grade-id="<?php echo $subject['grade_id']; ?>"
                                                data-premium="<?php echo $subject['premium_required']; ?>"
                                                data-created="<?php echo $subject['created_at']; ?>">
                                                <!-- Grade Column -->
                                                <td>
                                                    <span class="badge bg-primary">
                                                        <?php echo htmlspecialchars($subject['grade_name']); ?>
                                                    </span>
                                                </td>

                                                <!-- Order Column -->
                                                <td>
                                                    <span class="badge bg-secondary fs-6">
                                                        <?php echo $subject['order_num']; ?>
                                                    </span>
                                                </td>

                                                <!-- Subject Name Column -->
                                                <td>
                                                    <div class="fw-bold text-success">
                                                        <?php echo htmlspecialchars($subject['name']); ?>
                                                    </div>
                                                    <?php if (!empty($subject['description'])): ?>
                                                        <small class="text-muted d-block" style="max-width: 300px;">
                                                            <?php echo htmlspecialchars(substr($subject['description'], 0, 100)); ?>
                                                            <?php if (strlen($subject['description']) > 100): ?>...<?php endif; ?>
                                                        </small>
                                                    <?php endif; ?>
                                                    <small class="text-muted">ID: <?php echo $subject['id']; ?></small>
                                                </td>

                                                <!-- Content Column -->
                                                <td>
                                                    <?php 
                                                    $subject_modules = array_filter($modules, fn($m) => $m['subject_id'] == $subject['id']);
                                                    $subject_lessons = array_filter($lessons, fn($l) => in_array($l['module_id'], array_column($subject_modules, 'id')));
                                                    $subject_exercises = array_filter($exercises, fn($e) => in_array($e['module_id'], array_column($subject_modules, 'id')));
                                                    ?>
                                                    <div class="d-flex gap-1">
                                                        <span class="badge bg-info" title="Modules">
                                                            <i class="fas fa-layer-group me-1"></i><?php echo count($subject_modules); ?>
                                                        </span>
                                                        <span class="badge bg-warning text-dark" title="Leçons">
                                                            <i class="fas fa-play-circle me-1"></i><?php echo count($subject_lessons); ?>
                                                        </span>
                                                        <span class="badge bg-danger" title="Exercices">
                                                            <i class="fas fa-tasks me-1"></i><?php echo count($subject_exercises); ?>
                                                        </span>
                                                    </div>
                                                </td>

                                                <!-- Premium Status Column -->
                                                <td>
                                                    <?php if ($subject['premium_required'] == 1): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <i class="fas fa-crown me-1"></i>
                                                            Premium
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-unlock me-1"></i>
                                                            Gratuit
                                                        </span>
                                                    <?php endif; ?>
                                                </td>

                                                <!-- Creation Date Column -->
                                                <td>
                                                    <div class="text-nowrap">
                                                        <?php echo date('d/m/Y', strtotime($subject['created_at'])); ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php echo date('H:i', strtotime($subject['created_at'])); ?>
                                                    </small>
                                                </td>

                                                <!-- Actions Column -->
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-outline-success btn-sm edit-subject-btn" 
                                                                data-subject-id="<?php echo $subject['id']; ?>"
                                                                data-subject-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                                data-subject-description="<?php echo htmlspecialchars($subject['description']); ?>"
                                                                data-subject-grade="<?php echo $subject['grade_id']; ?>"
                                                                data-subject-premium="<?php echo $subject['premium_required']; ?>"
                                                                data-subject-order="<?php echo $subject['order_num']; ?>"
                                                                title="Modifier">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger btn-sm delete-subject-btn" 
                                                                data-subject-id="<?php echo $subject['id']; ?>"
                                                                data-subject-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                                data-grade-name="<?php echo htmlspecialchars($subject['grade_name']); ?>"
                                                                title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Add Grade Modal -->
<div class="modal fade" id="addGradeModal" tabindex="-1" aria-labelledby="addGradeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addGradeModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    Ajouter une Classe
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addGradeForm">
                    <div class="mb-3">
                        <label for="gradeName" class="form-label">Nom de la Classe *</label>
                        <input type="text" class="form-control" id="gradeName" name="name" required 
                               placeholder="Ex: 7ème année, 1ère année secondaire...">
                    </div>
                    <div class="mb-3">
                        <label for="gradeOrder" class="form-label">Ordre d'Affichage *</label>
                                                                <input type="number" class="form-control" id="gradeOrder" name="order_num" required 
                                               min="1" value="<?php echo getNextOrderForGrade(null, 'grades'); ?>">
                        <div class="form-text">Détermine l'ordre d'affichage des classes (1 = premier)</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="saveGradeBtn">
                    <i class="fas fa-save me-2"></i>
                    Ajouter la Classe
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Grade Modal -->
<div class="modal fade" id="editGradeModal" tabindex="-1" aria-labelledby="editGradeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editGradeModalLabel">
                    <i class="fas fa-edit me-2"></i>
                    Modifier la Classe
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editGradeForm">
                    <input type="hidden" id="editGradeId" name="id">
                    <div class="mb-3">
                        <label for="editGradeName" class="form-label">Nom de la Classe *</label>
                        <input type="text" class="form-control" id="editGradeName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="editGradeOrder" class="form-label">Ordre d'Affichage *</label>
                        <input type="number" class="form-control" id="editGradeOrder" name="order_num" required min="1">
                        <div class="form-text">Détermine l'ordre d'affichage des classes (1 = premier)</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="updateGradeBtn">
                    <i class="fas fa-save me-2"></i>
                    Modifier la Classe
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Grade Modal -->
<div class="modal fade" id="deleteGradeModal" tabindex="-1" aria-labelledby="deleteGradeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteGradeModalLabel">
                    <i class="fas fa-trash me-2"></i>
                    Supprimer la Classe
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Attention !</strong> Cette action est irréversible.
                </div>
                <p>Êtes-vous sûr de vouloir supprimer la classe <strong id="deleteGradeName"></strong> ?</p>
                <div id="deleteGradeWarning" class="alert alert-warning" style="display: none;">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    Cette classe contient <strong id="deleteSubjectsCount"></strong> matière(s). 
                    Toutes les matières associées seront également supprimées.
                </div>
                <input type="hidden" id="deleteGradeId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteGradeBtn">
                    <i class="fas fa-trash me-2"></i>
                    Supprimer Définitivement
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-labelledby="addSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addSubjectModalLabel">
                    <i class="fas fa-plus me-2"></i>
                    Ajouter une Matière
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="addSubjectForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="subjectName" class="form-label">Nom de la Matière *</label>
                                <input type="text" class="form-control" id="subjectName" name="name" required 
                                       placeholder="Ex: Mathématiques, Physique, Arabe...">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="subjectGrade" class="form-label">Classe *</label>
                                <select class="form-select" id="subjectGrade" name="grade_id" required>
                                    <option value="">Sélectionner une classe</option>
                                    <?php foreach ($grades as $grade): ?>
                                        <option value="<?php echo $grade['id']; ?>">
                                            <?php echo htmlspecialchars($grade['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="subjectDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="subjectDescription" name="description" rows="3" 
                                  placeholder="Description de la matière (optionnel)"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="subjectOrder" class="form-label">Ordre d'Affichage *</label>
                                <input type="number" class="form-control" id="subjectOrder" name="order_num" required 
                                       min="1" value="1">
                                <div class="form-text">Détermine l'ordre d'affichage dans la classe (1 = premier)</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="subjectPremium" class="form-label">Statut *</label>
                                <select class="form-select" id="subjectPremium" name="premium_required" required>
                                    <option value="0">Matière Gratuite</option>
                                    <option value="1">Matière Premium</option>
                                </select>
                                <div class="form-text">Les matières premium nécessitent un abonnement</div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" id="saveSubjectBtn">
                    <i class="fas fa-save me-2"></i>
                    Ajouter la Matière
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-labelledby="editSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editSubjectModalLabel">
                    <i class="fas fa-edit me-2"></i>
                    Modifier la Matière
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editSubjectForm">
                    <input type="hidden" id="editSubjectId" name="id">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editSubjectName" class="form-label">Nom de la Matière *</label>
                                <input type="text" class="form-control" id="editSubjectName" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editSubjectGrade" class="form-label">Classe *</label>
                                <select class="form-select" id="editSubjectGrade" name="grade_id" required>
                                    <option value="">Sélectionner une classe</option>
                                    <?php foreach ($grades as $grade): ?>
                                        <option value="<?php echo $grade['id']; ?>">
                                            <?php echo htmlspecialchars($grade['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="editSubjectDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="editSubjectDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editSubjectOrder" class="form-label">Ordre d'Affichage *</label>
                                <input type="number" class="form-control" id="editSubjectOrder" name="order_num" required min="1">
                                <div class="form-text">Détermine l'ordre d'affichage dans la classe (1 = premier)</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="editSubjectPremium" class="form-label">Statut *</label>
                                <select class="form-select" id="editSubjectPremium" name="premium_required" required>
                                    <option value="0">Matière Gratuite</option>
                                    <option value="1">Matière Premium</option>
                                </select>
                                <div class="form-text">Les matières premium nécessitent un abonnement</div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" id="updateSubjectBtn">
                    <i class="fas fa-save me-2"></i>
                    Modifier la Matière
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Subject Modal -->
<div class="modal fade" id="deleteSubjectModal" tabindex="-1" aria-labelledby="deleteSubjectModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteSubjectModalLabel">
                    <i class="fas fa-trash me-2"></i>
                    Supprimer la Matière
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Attention !</strong> Cette action est irréversible.
                </div>
                <p>Êtes-vous sûr de vouloir supprimer la matière <strong id="deleteSubjectName"></strong> de la classe <strong id="deleteSubjectGrade"></strong> ?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    Tous les modules, cours et exercices associés à cette matière seront également supprimés.
                </div>
                <input type="hidden" id="deleteSubjectId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteSubjectBtn">
                    <i class="fas fa-trash me-2"></i>
                    Supprimer Définitivement
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.display-6 {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
    color: var(--jc-deep-navy);
}

.nav-tabs .nav-link {
    border: none;
    border-bottom: 3px solid transparent;
    color: var(--jc-deep-navy);
    font-weight: 500;
    padding: 1rem 1.5rem;
}

.nav-tabs .nav-link.active {
    background-color: transparent;
    border-bottom-color: var(--jc-deep-navy);
    color: var(--jc-deep-navy);
    font-weight: 600;
}

.nav-tabs .nav-link:hover {
    border-bottom-color: rgba(30, 60, 114, 0.3);
}

.table th {
    border-top: none;
    font-weight: 600;
    color: var(--jc-deep-navy);
    background-color: #f8f9fa;
    vertical-align: middle;
}

.table td {
    vertical-align: middle;
    padding: 1rem 0.75rem;
}

.table-hover tbody tr:hover {
    background-color: rgba(30, 60, 114, 0.05);
}

.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

.btn-group .btn {
    transition: all 0.2s ease;
}

.btn-group .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

.modal-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.modal-title {
    color: var(--jc-deep-navy);
    font-weight: 600;
}

/* Hierarchical view styles */
.hierarchy-container {
    max-height: 80vh;
    overflow-y: auto;
}

.hierarchy-item {
    transition: all 0.3s ease;
}

.hierarchy-item .card {
    border: 1px solid #dee2e6;
    margin-bottom: 0.5rem;
}

.hierarchy-item .toggle-btn {
    transition: transform 0.2s ease;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hierarchy-item .toggle-btn[aria-expanded="false"] i {
    transform: rotate(-90deg);
}

.hierarchy-item .toggle-btn[aria-expanded="true"] i {
    transform: rotate(0deg);
}

.subject-item {
    border-left: 4px solid #198754;
}

.module-item {
    border-left: 4px solid #0dcaf0;
}

.lesson-item {
    border-left: 4px solid #ffc107;
}

.exercise-item {
    border-left: 4px solid #dc3545;
}

/* Enhanced subjects cards */
.subject-item-card {
    transition: all 0.3s ease;
    border: 1px solid #dee2e6;
}

.subject-item-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    border-color: #198754;
}

.subject-item-card .card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    padding: 0.75rem 1rem;
}

.subject-item-card .card-footer {
    background-color: transparent !important;
    border-top: 1px solid #dee2e6;
    padding: 0.5rem 1rem;
}

/* Grade group styling */
.grade-group {
    border-left: 4px solid #0d6efd;
    padding-left: 1rem;
    margin-left: 0.5rem;
}

.grade-toggle {
    transition: transform 0.2s ease;
}

.grade-toggle[aria-expanded="false"] i {
    transform: rotate(-90deg);
}

.grade-toggle[aria-expanded="true"] i {
    transform: rotate(0deg);
}

/* Enhanced navigation tabs */
.nav-tabs .nav-link {
    border: none;
    border-bottom: 3px solid transparent;
    color: var(--jc-deep-navy);
    font-weight: 500;
    padding: 0.75rem 1rem;
    transition: all 0.2s ease;
}

.nav-tabs .nav-link.active {
    background-color: transparent;
    border-bottom-color: var(--jc-deep-navy);
    color: var(--jc-deep-navy);
    font-weight: 600;
}

.nav-tabs .nav-link:hover {
    border-bottom-color: rgba(30, 60, 114, 0.3);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .display-6 {
        font-size: 1.5rem;
    }
    
    .nav-tabs .nav-link {
        padding: 0.5rem 0.75rem;
        font-size: 0.8rem;
    }
    
    .nav-tabs .nav-link .badge {
        font-size: 0.6rem;
    }
    
    .btn-group .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    .hierarchy-container {
        max-height: 60vh;
    }
    
    .hierarchy-item .toggle-btn {
        width: 25px;
        height: 25px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Modal instances
    const addGradeModal = new bootstrap.Modal(document.getElementById('addGradeModal'));
    const editGradeModal = new bootstrap.Modal(document.getElementById('editGradeModal'));
    const deleteGradeModal = new bootstrap.Modal(document.getElementById('deleteGradeModal'));
    const addSubjectModal = new bootstrap.Modal(document.getElementById('addSubjectModal'));
    const editSubjectModal = new bootstrap.Modal(document.getElementById('editSubjectModal'));
    const deleteSubjectModal = new bootstrap.Modal(document.getElementById('deleteSubjectModal'));
    
    // Hierarchical view functionality
    const expandAllBtn = document.getElementById('expandAllBtn');
    const collapseAllBtn = document.getElementById('collapseAllBtn');
    
    if (expandAllBtn) {
        expandAllBtn.addEventListener('click', function() {
            const collapseElements = document.querySelectorAll('#hierarchy .collapse');
            collapseElements.forEach(collapse => {
                const bsCollapse = new bootstrap.Collapse(collapse, {show: true});
            });
            
            // Update toggle button icons
            const toggleButtons = document.querySelectorAll('#hierarchy .toggle-btn');
            toggleButtons.forEach(btn => {
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.style.transform = 'rotate(0deg)';
                }
            });
        });
    }
    
    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', function() {
            const collapseElements = document.querySelectorAll('#hierarchy .collapse');
            collapseElements.forEach(collapse => {
                const bsCollapse = new bootstrap.Collapse(collapse, {hide: true});
            });
            
            // Update toggle button icons
            const toggleButtons = document.querySelectorAll('#hierarchy .toggle-btn');
            toggleButtons.forEach(btn => {
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.style.transform = 'rotate(-90deg)';
                }
            });
        });
    }
    
    // Handle toggle button icon rotation
    const toggleButtons = document.querySelectorAll('.toggle-btn');
    toggleButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            if (icon) {
                setTimeout(() => {
                    const target = this.getAttribute('data-bs-target');
                    const targetElement = document.querySelector(target);
                    if (targetElement && targetElement.classList.contains('show')) {
                        icon.style.transform = 'rotate(0deg)';
                    } else {
                        icon.style.transform = 'rotate(-90deg)';
                    }
                }, 100);
            }
        });
    });
    
    // Enhanced subjects filtering and search functionality
    const subjectSearch = document.getElementById('subjectSearch');
    const gradeFilter = document.getElementById('gradeFilter');
    const premiumFilter = document.getElementById('premiumFilter');
    const clearFiltersBtn = document.getElementById('clearFiltersBtn');
    const cardView = document.getElementById('cardView');
    const tableView = document.getElementById('tableView');
    const subjectsCardView = document.getElementById('subjectsCardView');
    const subjectsTableView = document.getElementById('subjectsTableView');
    const visibleSubjectsCount = document.getElementById('visibleSubjectsCount');
    const totalSubjectsCount = document.getElementById('totalSubjectsCount');
    
    // Sort buttons
    const sortByName = document.getElementById('sortByName');
    const sortByGrade = document.getElementById('sortByGrade');
    const sortByDate = document.getElementById('sortByDate');
    
    // Filter and search function
    function filterSubjects() {
        const searchTerm = subjectSearch ? subjectSearch.value.toLowerCase() : '';
        const selectedGrade = gradeFilter ? gradeFilter.value : '';
        const selectedPremium = premiumFilter ? premiumFilter.value : '';
        
        let visibleCount = 0;
        
        // Filter cards
        const subjectCards = document.querySelectorAll('.subject-card');
        const gradeGroups = document.querySelectorAll('.grade-group');
        
        // Hide all grade groups initially
        gradeGroups.forEach(group => {
            group.style.display = 'none';
        });
        
        subjectCards.forEach(card => {
            const subjectName = card.getAttribute('data-subject-name');
            const gradeId = card.getAttribute('data-grade-id');
            const premium = card.getAttribute('data-premium');
            
            let shouldShow = true;
            
            // Apply search filter
            if (searchTerm && !subjectName.includes(searchTerm)) {
                shouldShow = false;
            }
            
            // Apply grade filter
            if (selectedGrade && gradeId !== selectedGrade) {
                shouldShow = false;
            }
            
            // Apply premium filter
            if (selectedPremium && premium !== selectedPremium) {
                shouldShow = false;
            }
            
            if (shouldShow) {
                card.style.display = 'block';
                visibleCount++;
                
                // Show the parent grade group
                const parentGroup = card.closest('.grade-group');
                if (parentGroup) {
                    parentGroup.style.display = 'block';
                }
            } else {
                card.style.display = 'none';
            }
        });
        
        // Filter table rows
        const subjectRows = document.querySelectorAll('.subject-row');
        subjectRows.forEach(row => {
            const subjectName = row.getAttribute('data-subject-name');
            const gradeId = row.getAttribute('data-grade-id');
            const premium = row.getAttribute('data-premium');
            
            let shouldShow = true;
            
            // Apply search filter
            if (searchTerm && !subjectName.includes(searchTerm)) {
                shouldShow = false;
            }
            
            // Apply grade filter
            if (selectedGrade && gradeId !== selectedGrade) {
                shouldShow = false;
            }
            
            // Apply premium filter
            if (selectedPremium && premium !== selectedPremium) {
                shouldShow = false;
            }
            
            row.style.display = shouldShow ? '' : 'none';
        });
        
        // Update visible count
        if (visibleSubjectsCount) {
            visibleSubjectsCount.textContent = visibleCount;
        }
        
        // Hide empty grade groups
        gradeGroups.forEach(group => {
            const visibleCards = group.querySelectorAll('.subject-card[style="display: block;"], .subject-card:not([style*="display: none"])');
            if (visibleCards.length === 0) {
                group.style.display = 'none';
            }
        });
    }
    
    // Sort function
    function sortSubjects(sortBy) {
        const cardView = document.getElementById('subjectsCardView');
        const tableBody = document.getElementById('subjectsTableBody');
        
        // Sort cards
        if (cardView) {
            const gradeGroups = Array.from(cardView.querySelectorAll('.grade-group'));
            gradeGroups.forEach(group => {
                const cards = Array.from(group.querySelectorAll('.subject-card'));
                
                cards.sort((a, b) => {
                    switch (sortBy) {
                        case 'name':
                            return a.getAttribute('data-subject-name').localeCompare(b.getAttribute('data-subject-name'));
                        case 'grade':
                            return a.getAttribute('data-grade-id') - b.getAttribute('data-grade-id');
                        case 'date':
                            return new Date(b.getAttribute('data-created')) - new Date(a.getAttribute('data-created'));
                        default:
                            return 0;
                    }
                });
                
                const container = group.querySelector('.row');
                cards.forEach(card => container.appendChild(card));
            });
        }
        
        // Sort table rows
        if (tableBody) {
            const rows = Array.from(tableBody.querySelectorAll('.subject-row'));
            
            rows.sort((a, b) => {
                switch (sortBy) {
                    case 'name':
                        return a.getAttribute('data-subject-name').localeCompare(b.getAttribute('data-subject-name'));
                    case 'grade':
                        return a.getAttribute('data-grade-id') - b.getAttribute('data-grade-id');
                    case 'date':
                        return new Date(b.getAttribute('data-created')) - new Date(a.getAttribute('data-created'));
                    default:
                        return 0;
                }
            });
            
            rows.forEach(row => tableBody.appendChild(row));
        }
        
        // Update button states
        document.querySelectorAll('#sortByName, #sortByGrade, #sortByDate').forEach(btn => {
            btn.classList.remove('btn-secondary');
            btn.classList.add('btn-outline-secondary');
        });
        
        const activeButton = document.getElementById('sortBy' + sortBy.charAt(0).toUpperCase() + sortBy.slice(1));
        if (activeButton) {
            activeButton.classList.remove('btn-outline-secondary');
            activeButton.classList.add('btn-secondary');
        }
    }
    
    // Event listeners for subjects tab
    if (subjectSearch) {
        subjectSearch.addEventListener('input', filterSubjects);
    }
    
    if (gradeFilter) {
        gradeFilter.addEventListener('change', filterSubjects);
    }
    
    if (premiumFilter) {
        premiumFilter.addEventListener('change', filterSubjects);
    }
    
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function() {
            if (subjectSearch) subjectSearch.value = '';
            if (gradeFilter) gradeFilter.value = '';
            if (premiumFilter) premiumFilter.value = '';
            filterSubjects();
        });
    }
    
    // View mode toggle
    if (cardView && tableView) {
        cardView.addEventListener('change', function() {
            if (this.checked) {
                if (subjectsCardView) subjectsCardView.style.display = 'block';
                if (subjectsTableView) subjectsTableView.style.display = 'none';
            }
        });
        
        tableView.addEventListener('change', function() {
            if (this.checked) {
                if (subjectsCardView) subjectsCardView.style.display = 'none';
                if (subjectsTableView) subjectsTableView.style.display = 'block';
            }
        });
    }
    
    // Sort event listeners
    if (sortByName) {
        sortByName.addEventListener('click', () => sortSubjects('name'));
    }
    
    if (sortByGrade) {
        sortByGrade.addEventListener('click', () => sortSubjects('grade'));
    }
    
    if (sortByDate) {
        sortByDate.addEventListener('click', () => sortSubjects('date'));
    }
    
    // Grade management event listeners
    document.querySelectorAll('.edit-grade-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const gradeId = this.dataset.gradeId;
            const gradeName = this.dataset.gradeName;
            const gradeOrder = this.dataset.gradeOrder;
            
            document.getElementById('editGradeId').value = gradeId;
            document.getElementById('editGradeName').value = gradeName;
            document.getElementById('editGradeOrder').value = gradeOrder;
            
            editGradeModal.show();
        });
    });
    
    document.querySelectorAll('.delete-grade-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const gradeId = this.dataset.gradeId;
            const gradeName = this.dataset.gradeName;
            const subjectsCount = parseInt(this.dataset.subjectsCount);
            
            document.getElementById('deleteGradeId').value = gradeId;
            document.getElementById('deleteGradeName').textContent = gradeName;
            
            if (subjectsCount > 0) {
                document.getElementById('deleteSubjectsCount').textContent = subjectsCount;
                document.getElementById('deleteGradeWarning').style.display = 'block';
            } else {
                document.getElementById('deleteGradeWarning').style.display = 'none';
            }
            
            deleteGradeModal.show();
        });
    });
    
    // Add subject to specific grade functionality
    document.querySelectorAll('.add-subject-to-grade-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const gradeId = this.dataset.gradeId;
            const gradeName = this.dataset.gradeName;
            
            // Pre-select the grade in the add subject modal
            const gradeSelect = document.getElementById('subjectGrade');
            if (gradeSelect) {
                gradeSelect.value = gradeId;
                
                // Trigger change event to update order number
                gradeSelect.dispatchEvent(new Event('change'));
            }
            
            // Update modal title to show grade context
            const modalTitle = document.getElementById('addSubjectModalLabel');
            if (modalTitle) {
                modalTitle.innerHTML = `
                    <i class="fas fa-plus me-2"></i>
                    Ajouter une Matière à ${gradeName}
                `;
            }
            
            // Show the modal
            addSubjectModal.show();
        });
    });
    
    // Update order number when grade changes in add subject form
    const subjectGradeSelect = document.getElementById('subjectGrade');
    const subjectOrderInput = document.getElementById('subjectOrder');
    
    if (subjectGradeSelect && subjectOrderInput) {
        subjectGradeSelect.addEventListener('change', function() {
            const selectedGradeId = this.value;
            
            if (selectedGradeId) {
                // Calculate next available order number for this grade
                const gradeSubjects = <?php echo json_encode($subjects); ?>;
                const gradeSubjectsList = gradeSubjects.filter(subject => subject.grade_id == selectedGradeId);
                
                let maxOrder = 0;
                gradeSubjectsList.forEach(subject => {
                    if (subject.order_num > maxOrder) {
                        maxOrder = subject.order_num;
                    }
                });
                
                // Set the next available order number
                subjectOrderInput.value = maxOrder + 1;
            } else {
                // Reset to 1 if no grade selected
                subjectOrderInput.value = 1;
            }
        });
    }
    
    // Subject management event listeners
    document.querySelectorAll('.edit-subject-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const subjectId = this.dataset.subjectId;
            const subjectName = this.dataset.subjectName;
            const subjectDescription = this.dataset.subjectDescription;
            const subjectGrade = this.dataset.subjectGrade;
            const subjectPremium = this.dataset.subjectPremium;
            const subjectOrder = this.dataset.subjectOrder;
            
            document.getElementById('editSubjectId').value = subjectId;
            document.getElementById('editSubjectName').value = subjectName;
            document.getElementById('editSubjectDescription').value = subjectDescription;
            document.getElementById('editSubjectGrade').value = subjectGrade;
            document.getElementById('editSubjectPremium').value = subjectPremium;
            document.getElementById('editSubjectOrder').value = subjectOrder;
            
            editSubjectModal.show();
        });
    });
    
    document.querySelectorAll('.delete-subject-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const subjectId = this.dataset.subjectId;
            const subjectName = this.dataset.subjectName;
            const gradeName = this.dataset.gradeName;
            
            document.getElementById('deleteSubjectId').value = subjectId;
            document.getElementById('deleteSubjectName').textContent = subjectName;
            document.getElementById('deleteSubjectGrade').textContent = gradeName;
            
            deleteSubjectModal.show();
        });
    });
    
    // Form submission handlers - Phase 5F Implementation
    document.getElementById('saveGradeBtn').addEventListener('click', function() {
        const form = document.getElementById('addGradeForm');
        const formData = new FormData(form);
        formData.append('action', 'add_grade');
        
        // Validate form
        const name = formData.get('name').trim();
        const orderNum = formData.get('order_num');
        
        if (!name) {
            showAlert('Le nom de la classe est obligatoire.', 'danger');
            return;
        }
        
        if (!orderNum || orderNum < 1) {
            showAlert('L\'ordre d\'affichage doit être un nombre positif.', 'danger');
            return;
        }
        
        // Disable button during submission
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ajout en cours...';
        
        // Submit form
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                // Reload page to show updated data and messages
                window.location.reload();
            } else {
                throw new Error('Erreur réseau');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Erreur lors de l\'ajout de la classe.', 'danger');
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-save me-2"></i>Ajouter la Classe';
        });
    });
    
    document.getElementById('updateGradeBtn').addEventListener('click', function() {
        const form = document.getElementById('editGradeForm');
        const formData = new FormData(form);
        formData.append('action', 'edit_grade');
        
        // Validate form
        const name = formData.get('name').trim();
        const orderNum = formData.get('order_num');
        const id = formData.get('id');
        
        if (!id) {
            showAlert('ID de classe manquant.', 'danger');
            return;
        }
        
        if (!name) {
            showAlert('Le nom de la classe est obligatoire.', 'danger');
            return;
        }
        
        if (!orderNum || orderNum < 1) {
            showAlert('L\'ordre d\'affichage doit être un nombre positif.', 'danger');
            return;
        }
        
        // Disable button during submission
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Modification en cours...';
        
        // Submit form
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                // Reload page to show updated data and messages
                window.location.reload();
            } else {
                throw new Error('Erreur réseau');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Erreur lors de la modification de la classe.', 'danger');
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-save me-2"></i>Modifier la Classe';
        });
    });
    
    document.getElementById('confirmDeleteGradeBtn').addEventListener('click', function() {
        const gradeId = document.getElementById('deleteGradeId').value;
        
        if (!gradeId) {
            showAlert('ID de classe manquant.', 'danger');
            return;
        }
        
        // Disable button during submission
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Suppression en cours...';
        
        // Create form data
        const formData = new FormData();
        formData.append('action', 'delete_grade');
        formData.append('id', gradeId);
        
        // Submit deletion
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                // Reload page to show updated data and messages
                window.location.reload();
            } else {
                throw new Error('Erreur réseau');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Erreur lors de la suppression de la classe.', 'danger');
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-trash me-2"></i>Supprimer Définitivement';
        });
    });
    
    // Helper function to show alerts
    function showAlert(message, type) {
        // Create alert element
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            <i class="fas fa-${type === 'danger' ? 'exclamation-circle' : 'check-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Insert at the top of the main container
        const mainContainer = document.querySelector('main .container-fluid');
        if (mainContainer) {
            mainContainer.insertBefore(alertDiv, mainContainer.firstChild);
            
            // Auto-dismiss after 5 seconds
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
    }
    
    // Subject form submission handlers - Phase 5G Implementation
    document.getElementById('saveSubjectBtn').addEventListener('click', function() {
        const form = document.getElementById('addSubjectForm');
        const formData = new FormData(form);
        formData.append('action', 'add_subject');
        
        // Validate form
        const name = formData.get('name').trim();
        const gradeId = formData.get('grade_id');
        const orderNum = formData.get('order_num');
        const premiumRequired = formData.get('premium_required');
        
        if (!name) {
            showAlert('Le nom de la matière est obligatoire.', 'danger');
            return;
        }
        
        if (!gradeId) {
            showAlert('Veuillez sélectionner une classe.', 'danger');
            return;
        }
        
        if (!orderNum || orderNum < 1) {
            showAlert('L\'ordre d\'affichage doit être un nombre positif.', 'danger');
            return;
        }
        
        if (premiumRequired === null || premiumRequired === '') {
            showAlert('Veuillez sélectionner le statut de la matière.', 'danger');
            return;
        }
        
        // Disable button during submission
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ajout en cours...';
        
        // Submit form
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                // Reload page to show updated data and messages
                window.location.reload();
            } else {
                throw new Error('Erreur réseau');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Erreur lors de l\'ajout de la matière.', 'danger');
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-save me-2"></i>Ajouter la Matière';
        });
    });
    
    document.getElementById('updateSubjectBtn').addEventListener('click', function() {
        const form = document.getElementById('editSubjectForm');
        const formData = new FormData(form);
        formData.append('action', 'edit_subject');
        
        // Validate form
        const id = formData.get('id');
        const name = formData.get('name').trim();
        const gradeId = formData.get('grade_id');
        const orderNum = formData.get('order_num');
        const premiumRequired = formData.get('premium_required');
        
        if (!id) {
            showAlert('ID de matière manquant.', 'danger');
            return;
        }
        
        if (!name) {
            showAlert('Le nom de la matière est obligatoire.', 'danger');
            return;
        }
        
        if (!gradeId) {
            showAlert('Veuillez sélectionner une classe.', 'danger');
            return;
        }
        
        if (!orderNum || orderNum < 1) {
            showAlert('L\'ordre d\'affichage doit être un nombre positif.', 'danger');
            return;
        }
        
        if (premiumRequired === null || premiumRequired === '') {
            showAlert('Veuillez sélectionner le statut de la matière.', 'danger');
            return;
        }
        
        // Disable button during submission
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Modification en cours...';
        
        // Submit form
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                // Reload page to show updated data and messages
                window.location.reload();
            } else {
                throw new Error('Erreur réseau');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Erreur lors de la modification de la matière.', 'danger');
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-save me-2"></i>Modifier la Matière';
        });
    });
    
    document.getElementById('confirmDeleteSubjectBtn').addEventListener('click', function() {
        const subjectId = document.getElementById('deleteSubjectId').value;
        
        if (!subjectId) {
            showAlert('ID de matière manquant.', 'danger');
            return;
        }
        
        // Disable button during submission
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Suppression en cours...';
        
        // Create form data
        const formData = new FormData();
        formData.append('action', 'delete_subject');
        formData.append('id', subjectId);
        
        // Submit deletion
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                // Reload page to show updated data and messages
                window.location.reload();
            } else {
                throw new Error('Erreur réseau');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Erreur lors de la suppression de la matière.', 'danger');
            // Re-enable button
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-trash me-2"></i>Supprimer Définitivement';
        });
    });
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
