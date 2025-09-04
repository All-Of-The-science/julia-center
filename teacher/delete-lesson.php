<?php
/**
 * Simple Lesson Delete Function
 * Simplified version that handles deletion with a simple confirmation
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';
requireTeacher();
require_once '../db_connect.php';

$teacher_id = getUserId();
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lesson_id'])) {
    $lesson_id = (int)$_POST['lesson_id'];
    
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }

        // Start transaction
        $pdo->beginTransaction();

        try {
            // First, verify the lesson belongs to this teacher
            $stmt = $pdo->prepare("
                SELECT l.id, l.pdf_path, l.title 
                FROM lessons l 
                JOIN modules m ON l.module_id = m.id 
                JOIN subjects s ON m.subject_id = s.id 
                JOIN teacher_subjects ts ON s.id = ts.subject_id 
                WHERE l.id = ? AND l.teacher_id = ? AND ts.teacher_id = ?
            ");
            $stmt->execute([$lesson_id, $teacher_id, $teacher_id]);
            $lesson = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$lesson) {
                throw new Exception("Leçon non trouvée ou vous n'avez pas l'autorisation.");
            }

            // Delete associated quiz questions first (if any)
            $stmt = $pdo->prepare("
                DELETE qq FROM quiz_questions qq 
                JOIN quizzes q ON qq.quiz_id = q.id 
                WHERE q.lesson_id = ?
            ");
            $stmt->execute([$lesson_id]);

            // Delete associated quizzes
            $stmt = $pdo->prepare("DELETE FROM quizzes WHERE lesson_id = ?");
            $stmt->execute([$lesson_id]);

            // Delete the lesson
            $stmt = $pdo->prepare("DELETE FROM lessons WHERE id = ? AND teacher_id = ?");
            $result = $stmt->execute([$lesson_id, $teacher_id]);

            if ($result && $stmt->rowCount() > 0) {
                // Delete PDF file if it exists
                if (!empty($lesson['pdf_path'])) {
                    $pdf_file_path = '../' . $lesson['pdf_path'];
                    if (file_exists($pdf_file_path)) {
                        @unlink($pdf_file_path); // @ suppresses warnings
                    }
                }

                $pdo->commit();
                $response['success'] = true;
                $response['message'] = "Leçon \"" . htmlspecialchars($lesson['title']) . "\" supprimée avec succès!";
                
                error_log("Lesson deleted successfully: ID $lesson_id by teacher $teacher_id");
            } else {
                throw new Exception("Erreur lors de la suppression de la leçon.");
            }

        } catch (Exception $e) {
            $pdo->rollback();
            throw $e;
        }

    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
        error_log("Lesson deletion error: " . $e->getMessage());
    }
}

// Return JSON response for AJAX
header('Content-Type: application/json');
echo json_encode($response);
?>
