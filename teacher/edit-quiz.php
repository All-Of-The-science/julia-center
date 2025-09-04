<?php
/**
 * Quiz Edit Form
 * Phase 8H Extended: Quiz Edit Form
 * This page provides the form interface for teachers to edit existing quizzes
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require teacher authentication
requireTeacher();

// Include database connection
require_once '../db_connect.php';

// Get teacher information
$teacher_id = getUserId();
$teacher_name = getUsername();

// Initialize variables
$quiz = null;
$lesson = null;
$questions = [];
$error_message = '';
$success_message = '';
$quiz_id = null;

// Get quiz ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error_message = "ID de quiz invalide.";
} else {
    $quiz_id = (int)$_GET['id'];
}

// Fetch the quiz to edit
if ($quiz_id) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get quiz with lesson and subject information, ensuring it belongs to this teacher
            $stmt = $pdo->prepare("
                SELECT 
                    q.id,
                    q.title,
                    q.lesson_id,
                    q.created_at,
                    l.title as lesson_title,
                    l.video_url,
                    l.pdf_path,
                    l.module_id,
                    l.order_num as lesson_order,
                    m.name as module_name,
                    s.name as subject_name,
                    s.id as subject_id,
                    g.name as grade_name
                FROM quizzes q
                JOIN lessons l ON q.lesson_id = l.id
                JOIN modules m ON l.module_id = m.id
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                JOIN teacher_subjects ts ON s.id = ts.subject_id
                WHERE q.id = ? AND q.created_by = ? AND ts.teacher_id = ?
            ");
            
            $stmt->execute([$quiz_id, $teacher_id, $teacher_id]);
            $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($quiz) {
                // Get quiz questions
                $stmt = $pdo->prepare("
                    SELECT id, question_text, question_type, option_a, option_b, 
                           option_c, option_d, correct_answer, explanation, order_num
                    FROM quiz_questions 
                    WHERE quiz_id = ? 
                    ORDER BY order_num ASC
                ");
                $stmt->execute([$quiz_id]);
                $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $error_message = "Quiz non trouvé ou vous n'avez pas l'autorisation de le modifier.";
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération du quiz.";
        error_log("Error fetching quiz for editing: " . $e->getMessage());
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $quiz && !empty($_POST['quiz_title'])) {
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }

        // Validate quiz title
        $quiz_title = trim($_POST['quiz_title']);
        if (empty($quiz_title)) {
            throw new Exception("Le titre du quiz est requis.");
        }

        // Validate questions
        if (!isset($_POST['questions']) || !is_array($_POST['questions']) || empty($_POST['questions'])) {
            throw new Exception("Au moins une question est requise.");
        }

        $questions_data = $_POST['questions'];
        $valid_questions = [];

        // Process each question
        foreach ($questions_data as $index => $question_data) {
            if (empty(trim($question_data['text']))) {
                continue; // Skip empty questions
            }

            $question_text = trim($question_data['text']);
            $question_type = $question_data['type'] ?? 'mcq';
            
            if (!in_array($question_type, ['mcq', 'true_false'])) {
                $question_type = 'mcq';
            }

            // Validate correct answer
            if (!isset($question_data['correct']) || empty($question_data['correct'])) {
                throw new Exception("Réponse correcte manquante pour la question " . ($index + 1) . ".");
            }

            $correct_answer = $question_data['correct'];
            if (!in_array($correct_answer, ['a', 'b', 'c', 'd'])) {
                throw new Exception("Réponse correcte invalide pour la question " . ($index + 1) . ".");
            }

            // Process options
            $option_a = trim($question_data['option_a'] ?? '');
            $option_b = trim($question_data['option_b'] ?? '');
            $option_c = trim($question_data['option_c'] ?? '');
            $option_d = trim($question_data['option_d'] ?? '');
            $explanation = trim($question_data['explanation'] ?? '');

            // For MCQ, ensure required options exist
            if ($question_type === 'mcq') {
                if (empty($option_a) || empty($option_b)) {
                    throw new Exception("Les options A et B sont requises pour les questions à choix multiples (Question " . ($index + 1) . ").");
                }
            } else {
                // For true/false, set standard options
                $option_a = 'Vrai';
                $option_b = 'Faux';
                $option_c = '';
                $option_d = '';
            }

            $valid_questions[] = [
                'id' => $question_data['id'] ?? null,
                'text' => $question_text,
                'type' => $question_type,
                'option_a' => $option_a,
                'option_b' => $option_b,
                'option_c' => $option_c,
                'option_d' => $option_d,
                'correct' => $correct_answer,
                'explanation' => $explanation,
                'order_num' => $index + 1
            ];
        }

        if (empty($valid_questions)) {
            throw new Exception("Au moins une question valide est requise.");
        }

        // Start transaction
        $pdo->beginTransaction();

        try {
            // Update quiz title
            $stmt = $pdo->prepare("UPDATE quizzes SET title = ? WHERE id = ?");
            $result = $stmt->execute([$quiz_title, $quiz_id]);

            if (!$result) {
                throw new Exception("Erreur lors de la mise à jour du quiz.");
            }

            // Delete existing questions
            $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE quiz_id = ?");
            $stmt->execute([$quiz_id]);

            // Insert updated questions
            $stmt = $pdo->prepare("
                INSERT INTO quiz_questions (
                    quiz_id, question_text, question_type, option_a, option_b, 
                    option_c, option_d, correct_answer, explanation, order_num
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($valid_questions as $question) {
                $result = $stmt->execute([
                    $quiz_id,
                    $question['text'],
                    $question['type'],
                    $question['option_a'],
                    $question['option_b'],
                    $question['option_c'],
                    $question['option_d'],
                    $question['correct'],
                    $question['explanation'],
                    $question['order_num']
                ]);

                if (!$result) {
                    throw new Exception("Erreur lors de la mise à jour de la question " . $question['order_num'] . ".");
                }
            }

            // Commit transaction
            $pdo->commit();

            $success_message = "Quiz \"" . htmlspecialchars($quiz_title) . "\" mis à jour avec succès avec " . count($valid_questions) . " question(s)!";
            
            // Refresh quiz data
            $quiz['title'] = $quiz_title;
            
            // Refresh questions data
            $stmt = $pdo->prepare("
                SELECT id, question_text, question_type, option_a, option_b, 
                       option_c, option_d, correct_answer, explanation, order_num
                FROM quiz_questions 
                WHERE quiz_id = ? 
                ORDER BY order_num ASC
            ");
            $stmt->execute([$quiz_id]);
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log("Quiz updated successfully: Quiz ID $quiz_id by teacher $teacher_id");

        } catch (Exception $e) {
            $pdo->rollback();
            throw $e;
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Quiz update error for teacher $teacher_id, quiz $quiz_id: " . $e->getMessage());
    }
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-quiz text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-edit me-3"></i>
                            Modifier le Quiz
                        </h1>
                        <?php if ($quiz): ?>
                            <p class="mb-0 opacity-75">
                                <?php echo htmlspecialchars($quiz['title']); ?>
                            </p>
                            <small class="opacity-50">
                                Leçon: <?php echo htmlspecialchars($quiz['lesson_title']); ?> | 
                                <?php echo htmlspecialchars($quiz['grade_name'] . ' - ' . $quiz['subject_name']); ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($teacher_name); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-clock me-2"></i>
                            <?php echo date('d/m/Y H:i'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Breadcrumb Navigation -->
    <div class="row mb-3">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="index.php" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="my-lessons.php" class="text-decoration-none">
                            <i class="fas fa-list-alt me-1"></i>Mes Leçons
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-edit me-1"></i>Modifier Quiz
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if ($error_message): ?>
        <!-- Error Message -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <!-- Success Message -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-success alert-dismissible" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$quiz): ?>
        <!-- Quiz Not Found -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-exclamation-triangle fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Quiz non trouvé</h4>
                        <p class="text-muted mb-4">
                            Le quiz demandé n'existe pas ou vous n'avez pas l'autorisation de le modifier.
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <a href="my-lessons.php" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-list-alt me-2"></i>
                                    Retour à mes leçons
                                </a>
                                <a href="index.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Lesson Information -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-0">
                                    <i class="fas fa-info-circle me-2 text-primary"></i>
                                    Information sur la Leçon
                                </h5>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge bg-primary">
                                    Leçon <?php echo htmlspecialchars($quiz['lesson_order']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h6 class="text-primary mb-2">
                                    <?php echo htmlspecialchars($quiz['lesson_title']); ?>
                                </h6>
                                <p class="mb-2">
                                    <strong>Module:</strong> <?php echo htmlspecialchars($quiz['module_name']); ?><br>
                                    <strong>Matière:</strong> <?php echo htmlspecialchars($quiz['subject_name']); ?><br>
                                    <strong>Niveau:</strong> <?php echo htmlspecialchars($quiz['grade_name']); ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <div class="alert alert-info mb-0">
                                    <small>
                                        <i class="fas fa-lightbulb me-1"></i>
                                        <strong>Rappel:</strong><br>
                                        • Vous pouvez modifier le titre et les questions<br>
                                        • Les questions existantes seront remplacées<br>
                                        • Au moins une question est requise
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz Edit Form -->
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2 text-success"></i>
                            Modifier le Quiz
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="quizForm" method="POST" novalidate>
                            <input type="hidden" name="quiz_id" value="<?php echo htmlspecialchars($quiz_id); ?>">
                            
                            <!-- Quiz Title -->
                            <div class="mb-4">
                                <label for="quiz_title" class="form-label fw-bold">
                                    <i class="fas fa-heading me-2 text-primary"></i>
                                    Titre du Quiz <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg" 
                                       id="quiz_title" 
                                       name="quiz_title" 
                                       value="<?php echo htmlspecialchars($_POST['quiz_title'] ?? $quiz['title']); ?>"
                                       placeholder="Ex: Quiz - Introduction aux équations"
                                       maxlength="255"
                                       required>
                                <div class="invalid-feedback">
                                    Veuillez saisir un titre pour ce quiz.
                                </div>
                                <small class="form-text text-muted">
                                    Donnez un titre clair et descriptif à votre quiz.
                                </small>
                            </div>

                            <!-- Questions Section -->
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <label class="form-label fw-bold mb-0">
                                        <i class="fas fa-question-circle me-2 text-primary"></i>
                                        Questions du Quiz <span class="text-danger">*</span>
                                    </label>
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addQuestion('mcq')">
                                            <i class="fas fa-plus me-1"></i>QCM
                                        </button>
                                        <button type="button" class="btn btn-outline-success btn-sm" onclick="addQuestion('true_false')">
                                            <i class="fas fa-plus me-1"></i>Vrai/Faux
                                        </button>
                                    </div>
                                </div>

                                <!-- Questions Container -->
                                <div id="questionsContainer">
                                    <!-- Existing questions will be loaded here by JavaScript -->
                                </div>

                                <div class="alert alert-info mt-3" role="alert">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Instructions:</strong><br>
                                    Ajoutez au moins une question pour modifier le quiz. Vous pouvez mélanger les types de questions.
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="row mt-5">
                                <div class="col-md-4 mb-3">
                                    <a href="my-lessons.php" class="btn btn-outline-secondary btn-lg w-100">
                                        <i class="fas fa-arrow-left me-2"></i>
                                        Annuler
                                    </a>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <button type="button" class="btn btn-outline-warning btn-lg w-100" 
                                            onclick="previewQuiz()">
                                        <i class="fas fa-eye me-2"></i>
                                        Aperçu
                                    </button>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <button type="submit" class="btn btn-success btn-lg w-100" id="submitBtn">
                                        <i class="fas fa-save me-2"></i>
                                        Mettre à Jour
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Question Templates (Hidden) -->
        <div id="questionTemplates" style="display: none;">
            <!-- MCQ Template -->
            <div data-type="mcq">
                <div class="card border-0 shadow-sm mb-4 question-card mcq">
                    <div class="card-header bg-light">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-0">
                                    <span class="badge bg-primary me-2 question-number">INDEX</span>
                                    <i class="fas fa-list-ul me-2 text-primary"></i>
                                    Question à Choix Multiple
                                </h6>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <button type="button" class="btn btn-outline-danger btn-sm" 
                                        onclick="removeQuestion(this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="questions[INDEX][type]" value="mcq">
                        <input type="hidden" name="questions[INDEX][id]" value="">
                        
                        <!-- Question Text -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Question <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control question-text" 
                                      name="questions[INDEX][text]" 
                                      rows="3" 
                                      placeholder="Écrivez votre question ici..."
                                      required></textarea>
                        </div>

                        <!-- Options -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option A <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" 
                                       name="questions[INDEX][option_a]" 
                                       placeholder="Première option..." required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option B <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" 
                                       name="questions[INDEX][option_b]" 
                                       placeholder="Deuxième option..." required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option C</label>
                                <input type="text" class="form-control" 
                                       name="questions[INDEX][option_c]" 
                                       placeholder="Troisième option (optionnelle)">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Option D</label>
                                <input type="text" class="form-control" 
                                       name="questions[INDEX][option_d]" 
                                       placeholder="Quatrième option (optionnelle)">
                            </div>
                        </div>

                        <!-- Correct Answer -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Réponse Correcte <span class="text-danger">*</span>
                            </label>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="questions[INDEX][correct]" value="a" id="correct_INDEX_a" required>
                                        <label class="form-check-label" for="correct_INDEX_a">A</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="questions[INDEX][correct]" value="b" id="correct_INDEX_b">
                                        <label class="form-check-label" for="correct_INDEX_b">B</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="questions[INDEX][correct]" value="c" id="correct_INDEX_c">
                                        <label class="form-check-label" for="correct_INDEX_c">C</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="questions[INDEX][correct]" value="d" id="correct_INDEX_d">
                                        <label class="form-check-label" for="correct_INDEX_d">D</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Explanation -->
                        <div class="mb-3">
                            <label class="form-label">
                                Explication <small class="text-muted">(optionnelle)</small>
                            </label>
                            <textarea class="form-control" 
                                      name="questions[INDEX][explanation]" 
                                      rows="2" 
                                      placeholder="Expliquez pourquoi cette réponse est correcte..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- True/False Template -->
            <div data-type="true_false">
                <div class="card border-0 shadow-sm mb-4 question-card true-false">
                    <div class="card-header bg-light">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-0">
                                    <span class="badge bg-success me-2 question-number">INDEX</span>
                                    <i class="fas fa-check-circle me-2 text-success"></i>
                                    Question Vrai/Faux
                                </h6>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <button type="button" class="btn btn-outline-danger btn-sm" 
                                        onclick="removeQuestion(this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="questions[INDEX][type]" value="true_false">
                        <input type="hidden" name="questions[INDEX][id]" value="">
                        <input type="hidden" name="questions[INDEX][option_a]" value="Vrai">
                        <input type="hidden" name="questions[INDEX][option_b]" value="Faux">
                        <input type="hidden" name="questions[INDEX][option_c]" value="">
                        <input type="hidden" name="questions[INDEX][option_d]" value="">
                        
                        <!-- Question Text -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Affirmation <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control question-text" 
                                      name="questions[INDEX][text]" 
                                      rows="3" 
                                      placeholder="Écrivez votre affirmation ici..."
                                      required></textarea>
                        </div>

                        <!-- Correct Answer -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                Cette affirmation est: <span class="text-danger">*</span>
                            </label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="questions[INDEX][correct]" value="a" id="tf_correct_INDEX_a" required>
                                        <label class="form-check-label" for="tf_correct_INDEX_a">
                                            <i class="fas fa-check text-success me-2"></i>Vraie
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" 
                                               name="questions[INDEX][correct]" value="b" id="tf_correct_INDEX_b">
                                        <label class="form-check-label" for="tf_correct_INDEX_b">
                                            <i class="fas fa-times text-danger me-2"></i>Fausse
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Explanation -->
                        <div class="mb-3">
                            <label class="form-label">
                                Explication <small class="text-muted">(optionnelle)</small>
                            </label>
                            <textarea class="form-control" 
                                      name="questions[INDEX][explanation]" 
                                      rows="2" 
                                      placeholder="Expliquez pourquoi cette réponse est correcte..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
.bg-gradient-quiz {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
}

.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.form-control, .form-select {
    border-radius: 8px;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.form-control:focus, .form-select:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

.form-control-lg {
    padding: 0.75rem 1rem;
    font-size: 1rem;
}

.btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.btn-lg {
    padding: 0.75rem 1.5rem;
    font-size: 1rem;
}

.question-card {
    border-left: 4px solid #28a745;
}

.question-card.mcq {
    border-left-color: #007bff;
}

.question-card.true-false {
    border-left-color: #28a745;
}

/* Form validation styling */
.was-validated .form-control:valid {
    border-color: #198754;
}

.was-validated .form-control:invalid {
    border-color: #dc3545;
}

/* Alert styling */
.alert {
    border-radius: 10px;
    border: none;
}

.alert-info {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
    color: #0c5460;
}

/* Input group styling */
.input-group-text {
    background: #f8f9fa;
    border-color: #dee2e6;
}

/* Radio button styling */
.form-check-input:checked {
    background-color: #28a745;
    border-color: #28a745;
}

/* Breadcrumb styling */
.breadcrumb {
    background: transparent;
    padding: 0;
    margin: 0;
}

.breadcrumb-item a {
    color: #6c757d;
    text-decoration: none;
}

.breadcrumb-item a:hover {
    color: #28a745;
}

.breadcrumb-item.active {
    color: #28a745;
    font-weight: 500;
}

/* Icon styling */
.fa-2x, .fa-3x, .fa-4x {
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .container-fluid {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .display-6 {
        font-size: 1.75rem;
    }
    
    .btn-lg {
        font-size: 0.9rem;
        padding: 0.6rem 1.2rem;
    }
    
    .form-control-lg {
        font-size: 0.9rem;
    }
}

/* Loading state for submit button */
.btn.loading {
    opacity: 0.7;
    pointer-events: none;
}

.btn.loading::after {
    content: '';
    display: inline-block;
    width: 1rem;
    height: 1rem;
    margin-left: 0.5rem;
    border: 2px solid currentColor;
    border-radius: 50%;
    border-right-color: transparent;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Enhanced form focus styles */
.form-control:focus {
    outline: none;
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

/* Form text styling */
.form-text {
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* Enhanced card styling */
.card-body {
    background: linear-gradient(135deg, #ffffff 0%, #f8fff9 100%);
}

/* Question numbering */
.question-number {
    font-weight: bold;
    color: #28a745;
}
</style>

<script>
let questionIndex = 0;

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('quizForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Load existing questions
    loadExistingQuestions();
    
    // Form submission validation
    form.addEventListener('submit', function(e) {
        const questions = document.querySelectorAll('.question-card');
        
        if (questions.length === 0) {
            e.preventDefault();
            
            // Show custom validation message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-warning alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Attention:</strong> Vous devez ajouter au moins une question pour modifier le quiz.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            form.insertBefore(alertDiv, form.firstChild);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            return false;
        }
        
        // Validate each question
        let isValid = true;
        questions.forEach((question, index) => {
            const questionText = question.querySelector('.question-text');
            const correctAnswer = question.querySelector('input[name*="[correct]"]:checked');
            
            if (!questionText.value.trim()) {
                questionText.classList.add('is-invalid');
                isValid = false;
            } else {
                questionText.classList.remove('is-invalid');
            }
            
            if (!correctAnswer) {
                // Find the correct answer container and mark as invalid
                const correctContainer = question.querySelector('[name*="[correct]"]').closest('.mb-3');
                correctContainer.classList.add('is-invalid');
                isValid = false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            return false;
        }
        
        // Add loading state to submit button
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
    });
    
    // Bootstrap form validation
    form.addEventListener('submit', function(e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add('was-validated');
    });
    
    // Character counter for quiz title
    const titleInput = document.getElementById('quiz_title');
    addCharacterCounter(titleInput, 255);
});

function loadExistingQuestions() {
    // Load existing questions from PHP data
    const existingQuestions = <?php echo json_encode($questions); ?>;
    
    existingQuestions.forEach((question, index) => {
        addExistingQuestion(question, index);
    });
    
    // If no questions exist, add one empty question
    if (existingQuestions.length === 0) {
        addQuestion('mcq');
    }
}

function addExistingQuestion(question, index) {
    const container = document.getElementById('questionsContainer');
    const template = document.querySelector(`[data-type="${question.question_type}"]`);
    
    if (!template) {
        console.error('Template not found for type:', question.question_type);
        return;
    }
    
    const questionHtml = template.innerHTML.replace(/INDEX/g, questionIndex);
    const questionDiv = document.createElement('div');
    questionDiv.innerHTML = questionHtml;
    
    container.appendChild(questionDiv);
    
    // Fill in existing data
    const newQuestion = questionDiv.querySelector('.question-card');
    newQuestion.querySelector('input[name*="[id]"]').value = question.id;
    newQuestion.querySelector('textarea[name*="[text]"]').value = question.question_text;
    
    if (question.question_type === 'mcq') {
        newQuestion.querySelector('input[name*="[option_a]"]').value = question.option_a;
        newQuestion.querySelector('input[name*="[option_b]"]').value = question.option_b;
        newQuestion.querySelector('input[name*="[option_c]"]').value = question.option_c || '';
        newQuestion.querySelector('input[name*="[option_d]"]').value = question.option_d || '';
    }
    
    // Set correct answer
    const correctRadio = newQuestion.querySelector(`input[name*="[correct]"][value="${question.correct_answer}"]`);
    if (correctRadio) {
        correctRadio.checked = true;
    }
    
    // Set explanation
    const explanationField = newQuestion.querySelector('textarea[name*="[explanation]"]');
    if (explanationField) {
        explanationField.value = question.explanation || '';
    }
    
    // Update question numbers
    updateQuestionNumbers();
    
    // Add event listeners for the new question
    setupQuestionEventListeners(newQuestion);
    
    questionIndex++;
}

function addQuestion(type = 'mcq') {
    const container = document.getElementById('questionsContainer');
    const template = document.querySelector(`[data-type="${type}"]`);
    
    if (!template) {
        console.error('Template not found for type:', type);
        return;
    }
    
    const questionHtml = template.innerHTML.replace(/INDEX/g, questionIndex);
    const questionDiv = document.createElement('div');
    questionDiv.innerHTML = questionHtml;
    
    container.appendChild(questionDiv);
    
    // Update question numbers
    updateQuestionNumbers();
    
    // Add event listeners for the new question
    const newQuestion = questionDiv.querySelector('.question-card');
    setupQuestionEventListeners(newQuestion);
    
    questionIndex++;
    
    // Scroll to new question
    newQuestion.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function removeQuestion(button) {
    const questionCard = button.closest('.question-card').parentElement;
    questionCard.remove();
    updateQuestionNumbers();
}

function updateQuestionNumbers() {
    const questions = document.querySelectorAll('.question-number');
    questions.forEach((numberSpan, index) => {
        numberSpan.textContent = index + 1;
    });
}

function setupQuestionEventListeners(questionElement) {
    // Add validation for question text
    const questionText = questionElement.querySelector('.question-text');
    questionText.addEventListener('blur', function() {
        if (!this.value.trim()) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
    // Add validation for correct answer selection
    const correctRadios = questionElement.querySelectorAll('input[name*="[correct]"]');
    correctRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            const container = this.closest('.mb-3');
            container.classList.remove('is-invalid');
        });
    });
}

function previewQuiz() {
    const questions = document.querySelectorAll('.question-card');
    
    if (questions.length === 0) {
        alert('Veuillez ajouter au moins une question pour prévisualiser le quiz.');
        return;
    }
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    let previewHtml = `
        <div class="modal fade" id="previewModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Aperçu du Quiz</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <h4>${escapeHtml(document.getElementById('quiz_title').value)}</h4>
                        <hr>
    `;
    
    questions.forEach((question, index) => {
        const questionText = question.querySelector('.question-text').value;
        const questionType = question.querySelector('input[name*="[type]"]').value;
        
        previewHtml += `<div class="mb-4">
            <h6>Question ${index + 1}</h6>
            <p>${escapeHtml(questionText)}</p>
        `;
        
        if (questionType === 'mcq') {
            const optionA = question.querySelector('input[name*="[option_a]"]').value;
            const optionB = question.querySelector('input[name*="[option_b]"]').value;
            const optionC = question.querySelector('input[name*="[option_c]"]').value;
            const optionD = question.querySelector('input[name*="[option_d]"]').value;
            
            previewHtml += '<div class="form-check">';
            if (optionA) previewHtml += `<input class="form-check-input" type="radio" disabled><label class="form-check-label">A) ${escapeHtml(optionA)}</label><br>`;
            if (optionB) previewHtml += `<input class="form-check-input" type="radio" disabled><label class="form-check-label">B) ${escapeHtml(optionB)}</label><br>`;
            if (optionC) previewHtml += `<input class="form-check-input" type="radio" disabled><label class="form-check-label">C) ${escapeHtml(optionC)}</label><br>`;
            if (optionD) previewHtml += `<input class="form-check-input" type="radio" disabled><label class="form-check-label">D) ${escapeHtml(optionD)}</label><br>`;
            previewHtml += '</div>';
        } else {
            previewHtml += `
                <div class="form-check">
                    <input class="form-check-input" type="radio" disabled><label class="form-check-label">Vrai</label><br>
                    <input class="form-check-input" type="radio" disabled><label class="form-check-label">Faux</label>
                </div>
            `;
        }
        
        previewHtml += '</div>';
    });
    
    previewHtml += `
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('previewModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to body
    document.body.insertAdjacentHTML('beforeend', previewHtml);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('previewModal'));
    modal.show();
}

function addCharacterCounter(input, maxLength) {
    const counterDiv = document.createElement('div');
    counterDiv.className = 'text-end text-muted small mt-1';
    
    const countSpan = document.createElement('span');
    countSpan.className = 'char-count';
    countSpan.textContent = input.value.length;
    
    counterDiv.appendChild(countSpan);
    counterDiv.appendChild(document.createTextNode(`/${maxLength} caractères`));
    
    input.parentNode.appendChild(counterDiv);
    
    input.addEventListener('input', function() {
        const count = this.value.length;
        const counter = counterDiv.querySelector('.char-count');
        counter.textContent = count;
        
        if (count > maxLength * 0.9) {
            counter.parentNode.classList.add('text-warning');
        } else {
            counter.parentNode.classList.remove('text-warning');
        }
    });
}
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>

