<?php
/**
 * Fixed Quiz Creation Form
 * This completely fixes the quiz creation functionality
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';
requireTeacher();
require_once '../db_connect.php';

// Get teacher information
$teacher_id = getUserId();
$teacher_name = getUsername();

// Initialize variables
$lesson = null;
$error_message = '';
$success_message = '';
$lesson_id = null;

// Get lesson ID from URL
if (!isset($_GET['lesson_id']) || !is_numeric($_GET['lesson_id'])) {
    $error_message = "ID de leçon invalide.";
} else {
    $lesson_id = (int)$_GET['lesson_id'];
}

// Fetch the lesson to create quiz for
if ($lesson_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get lesson with module and subject information, ensuring it belongs to this teacher
            $stmt = $pdo->prepare("
                SELECT 
                    l.id,
                    l.title,
                    l.video_url,
                    l.pdf_path,
                    l.module_id,
                    l.order_num,
                    l.created_at,
                    m.name as module_name,
                    s.name as subject_name,
                    s.id as subject_id,
                    g.name as grade_name,
                    q.id as existing_quiz_id
                FROM lessons l
                JOIN modules m ON l.module_id = m.id
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                JOIN teacher_subjects ts ON s.id = ts.subject_id
                LEFT JOIN quizzes q ON l.id = q.lesson_id
                WHERE l.id = ? AND l.teacher_id = ? AND ts.teacher_id = ?
            ");
            
            $stmt->execute([$lesson_id, $teacher_id, $teacher_id]);
            $lesson = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$lesson) {
                $error_message = "Leçon non trouvée ou vous n'avez pas l'autorisation de créer un quiz pour cette leçon.";
            } else if ($lesson['existing_quiz_id']) {
                $error_message = "Cette leçon a déjà un quiz associé. Chaque leçon ne peut avoir qu'un seul quiz.";
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération de la leçon.";
        error_log("Error fetching lesson for quiz creation: " . $e->getMessage());
    }
}

// Process quiz creation form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lesson && !$lesson['existing_quiz_id']) {
    // Debug: Log form submission
    error_log("Quiz form submitted for lesson $lesson_id by teacher $teacher_id");
    error_log("POST data: " . print_r($_POST, true));
    
    try {
        require_once '../includes/upload_helpers.php';
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }

        // Validate quiz title
        if (empty(trim($_POST['quiz_title']))) {
            throw new Exception("Le titre du quiz est obligatoire.");
        }
        
        $quiz_title = trim($_POST['quiz_title']);
        if (strlen($quiz_title) > 255) {
            throw new Exception("Le titre du quiz ne peut pas dépasser 255 caractères.");
        }

        // Validate question mode
        if (!isset($_POST['question_mode']) || !in_array($_POST['question_mode'], ['text', 'pdf'])) {
            throw new Exception("Mode de question invalide.");
        }
        
        $question_mode = $_POST['question_mode'];
        $pdf_path = null;
        
        if ($question_mode === 'pdf') {
            // Validate file upload
            if (!isset($_FILES['quiz_pdf']) || $_FILES['quiz_pdf']['error'] === UPLOAD_ERR_NO_FILE) {
                throw new Exception("Veuillez sélectionner un fichier pour les questions du quiz.");
            }
            
            // Handle file upload (supports images and PDFs)
            $upload_dir = __DIR__ . '/../uploads/quiz_questions';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $upload_result = uploadFile($_FILES['quiz_pdf'], $upload_dir, 'quiz_question');
            
            if (!$upload_result['success']) {
                throw new Exception("Erreur lors du téléchargement du fichier: " . $upload_result['message']);
            }
            
            // Store relative path for database
            $pdf_path = 'uploads/quiz_questions/' . $upload_result['filename'];
            
            // Validate single question format for PDF mode
            if (empty($_POST['quiz_type_single'])) {
                throw new Exception("Veuillez sélectionner un type de quiz.");
            }
        } else {
            // Validate questions array for text mode
            if (!isset($_POST['questions']) || !is_array($_POST['questions']) || empty($_POST['questions'])) {
                throw new Exception("Vous devez ajouter au moins une question au quiz.");
            }
        }

        // Handle questions based on mode
        $valid_questions = [];
        
        if ($question_mode === 'pdf') {
            // Process single question for PDF mode
            $quiz_type = $_POST['quiz_type_single'];
            $explanation = trim($_POST['quiz_explanation_single'] ?? '');
            
            if ($quiz_type === 'mcq') {
                $option_a = trim($_POST['option_a_single'] ?? '');
                $option_b = trim($_POST['option_b_single'] ?? '');
                $option_c = trim($_POST['option_c_single'] ?? '');
                $option_d = trim($_POST['option_d_single'] ?? '');
                $correct_answer = $_POST['correct_answer_single'] ?? '';
                
                // Validate MCQ requirements
                if (empty($option_a) || empty($option_b)) {
                    throw new Exception("Les options A et B sont obligatoires pour un quiz à choix multiples.");
                }
                
                if (empty($correct_answer) || !in_array($correct_answer, ['a', 'b', 'c', 'd'])) {
                    throw new Exception("Veuillez sélectionner une réponse correcte valide.");
                }
                
                $valid_questions[] = [
                    'text' => 'Question basée sur le fichier joint: ' . htmlspecialchars($_FILES['quiz_pdf']['name']) . "\n\nFichier: " . $pdf_path,
                    'type' => 'mcq',
                    'option_a' => $option_a,
                    'option_b' => $option_b,
                    'option_c' => $option_c,
                    'option_d' => $option_d,
                    'correct' => $correct_answer,
                    'explanation' => $explanation,
                    'order_num' => 1
                ];
                
            } elseif ($quiz_type === 'true_false') {
                $tf_answer = $_POST['tf_answer_single'] ?? '';
                
                if (empty($tf_answer) || !in_array($tf_answer, ['a', 'b'])) {
                    throw new Exception("Veuillez sélectionner une réponse correcte (Vrai ou Faux).");
                }
                
                $valid_questions[] = [
                    'text' => 'Question basée sur le fichier joint: ' . htmlspecialchars($_FILES['quiz_pdf']['name']) . "\n\nFichier: " . $pdf_path,
                    'type' => 'true_false',
                    'option_a' => 'Vrai',
                    'option_b' => 'Faux',
                    'option_c' => '',
                    'option_d' => '',
                    'correct' => $tf_answer,
                    'explanation' => $explanation,
                    'order_num' => 1
                ];
            } else {
                throw new Exception("Type de quiz invalide.");
            }
        } else {
            // Process multiple questions for text mode
            $questions = $_POST['questions'];

            // Validate each question
            foreach ($questions as $index => $question) {
                if (!is_array($question)) {
                    continue; // Skip invalid questions
                }

                // Validate question text
                if (!isset($question['text']) || empty(trim($question['text']))) {
                    continue; // Skip empty questions
                }

                // Validate question type
                if (!isset($question['type']) || !in_array($question['type'], ['mcq', 'true_false'])) {
                    continue; // Skip invalid type questions
                }

                // Validate correct answer
                if (!isset($question['correct']) || empty($question['correct']) || !in_array($question['correct'], ['a', 'b', 'c', 'd'])) {
                    continue; // Skip questions without correct answer
                }

                $processed_question = [
                    'text' => trim($question['text']),
                    'type' => $question['type'],
                    'correct' => $question['correct'],
                    'explanation' => isset($question['explanation']) ? trim($question['explanation']) : '',
                    'order_num' => count($valid_questions) + 1
                ];

                // Handle options based on question type
                if ($question['type'] === 'mcq') {
                    $processed_question['option_a'] = trim($question['option_a'] ?? '');
                    $processed_question['option_b'] = trim($question['option_b'] ?? '');
                    $processed_question['option_c'] = trim($question['option_c'] ?? '');
                    $processed_question['option_d'] = trim($question['option_d'] ?? '');

                    // Require at least options A and B for MCQ
                    if (empty($processed_question['option_a']) || empty($processed_question['option_b'])) {
                        continue; // Skip incomplete MCQ questions
                    }
                } else { // true_false
                    $processed_question['option_a'] = 'Vrai';
                    $processed_question['option_b'] = 'Faux';
                    $processed_question['option_c'] = '';
                    $processed_question['option_d'] = '';

                    // For true/false, only 'a' (true) or 'b' (false) are valid
                    if (!in_array($question['correct'], ['a', 'b'])) {
                        continue; // Skip invalid true/false questions
                    }
                }

                $valid_questions[] = $processed_question;
            }
        }

        if (empty($valid_questions)) {
            throw new Exception("Aucune question valide trouvée. Veuillez ajouter au moins une question complète.");
        }

        // Start database transaction
        $pdo->beginTransaction();

        try {
            // Insert quiz with question mode and PDF path
            $stmt = $pdo->prepare("
                INSERT INTO quizzes (lesson_id, title, pdf_path, question_mode, created_by) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([$lesson_id, $quiz_title, $pdf_path, $question_mode, $teacher_id]);

            if (!$result) {
                throw new Exception("Erreur lors de la création du quiz.");
            }

            $quiz_id = $pdo->lastInsertId();

            // Insert questions for both text and PDF modes
            if (!empty($valid_questions)) {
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
                        throw new Exception("Erreur lors de l'insertion de la question " . $question['order_num'] . ".");
                    }
                }
            }

            // Commit transaction
            $pdo->commit();

            if ($question_mode === 'text') {
                $success_message = "Quiz \"" . htmlspecialchars($quiz_title) . "\" créé avec succès avec " . count($valid_questions) . " question(s)!";
            } else {
                $success_message = "Quiz \"" . htmlspecialchars($quiz_title) . "\" créé avec succès avec le fichier de question téléchargé!";
            }
            
            // Clear form data
            $_POST = [];
            
            // Update lesson data to show quiz exists
            $lesson['existing_quiz_id'] = $quiz_id;

            error_log("Quiz created successfully: Quiz ID $quiz_id ($question_mode mode) for lesson $lesson_id by teacher $teacher_id");
            
            // Redirect to my-lessons.php with success message to avoid the confusion
            header("Location: my-lessons.php?quiz_created=1&quiz_title=" . urlencode($quiz_title) . "&lesson_id=" . $lesson_id);
            exit();

        } catch (Exception $e) {
            $pdo->rollback();
            
            // Delete uploaded PDF if database insertion failed
            if ($question_mode === 'pdf' && isset($upload_result['path']) && file_exists($upload_result['path'])) {
                unlink($upload_result['path']);
            }
            
            throw $e;
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Quiz creation error for teacher $teacher_id, lesson $lesson_id: " . $e->getMessage());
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
                            <i class="fas fa-plus-circle me-3"></i>
                            Créer un Quiz
                        </h1>
                        <?php if ($lesson): ?>
                            <p class="mb-0 opacity-75">
                                Leçon: <?php echo htmlspecialchars($lesson['title']); ?>
                            </p>
                            <small class="opacity-50">
                                <?php echo htmlspecialchars($lesson['grade_name'] . ' - ' . $lesson['subject_name']); ?> | 
                                Module: <?php echo htmlspecialchars($lesson['module_name']); ?>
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
                        <i class="fas fa-plus-circle me-1"></i>Créer Quiz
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
                    <div class="mt-2">
                        <a href="my-lessons.php" class="btn btn-success btn-sm">
                            <i class="fas fa-list-alt me-1"></i>Retour aux leçons
                        </a>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$lesson || $lesson['existing_quiz_id']): ?>
        <!-- Quiz Cannot Be Created -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-exclamation-triangle fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Impossible de créer le quiz</h4>
                        <p class="text-muted mb-4">
                            <?php if (!$lesson): ?>
                                La leçon demandée n'existe pas ou vous n'avez pas l'autorisation de créer un quiz pour cette leçon.
                            <?php else: ?>
                                Cette leçon a déjà un quiz associé.
                            <?php endif; ?>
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
        <!-- Quiz Creation Form -->
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2 text-success"></i>
                            Créer un Quiz
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="quizForm" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="lesson_id" value="<?php echo htmlspecialchars($lesson_id); ?>">
                            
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
                                       value="<?php echo htmlspecialchars($_POST['quiz_title'] ?? 'Quiz: ' . $lesson['title']); ?>"
                                       placeholder="Ex: Quiz - Introduction aux équations"
                                       maxlength="255"
                                       required>
                                <div class="invalid-feedback">
                                    Veuillez saisir un titre pour ce quiz.
                                </div>
                            </div>

                            <!-- Question Mode Selection -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-cogs me-2 text-primary"></i>
                                    Mode de Création <span class="text-danger">*</span>
                                </label>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check form-check-custom">
                                            <input class="form-check-input" type="radio" name="question_mode" id="mode_text" value="text" 
                                                   <?php echo (!isset($_POST['question_mode']) || $_POST['question_mode'] === 'text') ? 'checked' : ''; ?> required>
                                            <label class="form-check-label" for="mode_text">
                                                <div class="mode-option">
                                                    <div class="text-primary mb-2">
                                                        <i class="fas fa-keyboard fa-2x"></i>
                                                    </div>
                                                    <h6 class="mb-1">Questions Texte</h6>
                                                    <small class="text-muted">Créez des questions QCM ou Vrai/Faux avec du texte</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check form-check-custom">
                                            <input class="form-check-input" type="radio" name="question_mode" id="mode_pdf" value="pdf" 
                                                   <?php echo (isset($_POST['question_mode']) && $_POST['question_mode'] === 'pdf') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="mode_pdf">
                                                <div class="mode-option">
                                                    <div class="text-danger mb-2">
                                                        <i class="fas fa-file-upload fa-2x"></i>
                                                    </div>
                                                    <h6 class="mb-1">Questions Fichier</h6>
                                                    <small class="text-muted">Téléchargez un fichier avec vos questions</small>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="alert alert-info border-0 mt-2" role="alert">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <small><strong>Note:</strong> En mode fichier, les questions seront affichées depuis votre fichier. Les étudiants pourront toujours répondre aux questions via l'interface du quiz.</small>
                                </div>
                            </div>

                            <!-- Questions Section -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-question-circle me-2 text-primary"></i>
                                    Questions du Quiz <span class="text-danger">*</span>
                                </label>

                                <!-- Text Mode Questions -->
                                <div id="textModeSection">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div class="text-muted">
                                            <small>Créez vos questions directement dans l'interface</small>
                                        </div>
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
                                        <!-- Questions will be added here by JavaScript -->
                                    </div>

                                    <div class="alert alert-info mt-3" role="alert">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Instructions:</strong><br>
                                        Ajoutez au moins une question pour créer le quiz. Vous pouvez mélanger les types de questions.
                                    </div>
                                </div>

                                <!-- PDF Mode Section -->
                                <div id="pdfModeSection" style="display: none;">
                                    <div class="text-muted mb-3">
                                        <small>Téléchargez un fichier contenant vos questions</small>
                                    </div>
                                    <div class="mb-3">
                                        <input type="file" 
                                               class="form-control form-control-lg" 
                                               id="quiz_pdf" 
                                               name="quiz_pdf" 
                                               accept=".pdf,.jpg,.jpeg,.png,.gif,.bmp,.webp">
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner un fichier pour les questions.
                                        </div>
                                    </div>
                                    <div class="alert alert-warning border-0" role="alert">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Instructions importantes:</strong>
                                        <ul class="mb-0 mt-2">
                                            <li>Formats acceptés: PDF, JPG, PNG, GIF, BMP, WebP</li>
                                            <li>Taille maximale: 10 MB</li>
                                            <li>Le fichier remplace le texte des questions seulement</li>
                                            <li>Assurez-vous que vos questions sont claires et lisibles</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Quiz Type Selection -->
                            <div class="mb-3">
                                <label for="quiz_type_single" class="form-label fw-bold">
                                    <i class="fas fa-list-ul me-2 text-info"></i>
                                    Type de Quiz <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="quiz_type_single" name="quiz_type_single">
                                    <option value="">Choisir un type...</option>
                                    <option value="mcq" <?php echo (($_POST['quiz_type_single'] ?? '') === 'mcq') ? 'selected' : ''; ?>>Choix Multiple (A, B, C, D)</option>
                                    <option value="true_false" <?php echo (($_POST['quiz_type_single'] ?? '') === 'true_false') ? 'selected' : ''; ?>>Vrai/Faux</option>
                                </select>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Sélectionnez le type de réponse pour votre quiz
                                </small>
                            </div>

                            <!-- MCQ Options -->
                            <div id="mcq-options-single" class="quiz-options mb-4" style="display: none;">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="option_a_single" class="form-label">Option A <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="option_a_single" name="option_a_single" 
                                               value="<?php echo htmlspecialchars($_POST['option_a_single'] ?? ''); ?>" 
                                               placeholder="Première option...">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="option_b_single" class="form-label">Option B <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="option_b_single" name="option_b_single" 
                                               value="<?php echo htmlspecialchars($_POST['option_b_single'] ?? ''); ?>" 
                                               placeholder="Deuxième option...">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="option_c_single" class="form-label">Option C</label>
                                        <input type="text" class="form-control" id="option_c_single" name="option_c_single" 
                                               value="<?php echo htmlspecialchars($_POST['option_c_single'] ?? ''); ?>" 
                                               placeholder="Troisième option (optionnelle)...">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="option_d_single" class="form-label">Option D</label>
                                        <input type="text" class="form-control" id="option_d_single" name="option_d_single" 
                                               value="<?php echo htmlspecialchars($_POST['option_d_single'] ?? ''); ?>" 
                                               placeholder="Quatrième option (optionnelle)...">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="correct_answer_single" class="form-label fw-bold text-success">
                                        <i class="fas fa-check me-2"></i>Bonne Réponse <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="correct_answer_single" name="correct_answer_single">
                                        <option value="">Sélectionnez la bonne réponse...</option>
                                        <option value="a" <?php echo (($_POST['correct_answer_single'] ?? '') === 'a') ? 'selected' : ''; ?>>Option A</option>
                                        <option value="b" <?php echo (($_POST['correct_answer_single'] ?? '') === 'b') ? 'selected' : ''; ?>>Option B</option>
                                        <option value="c" <?php echo (($_POST['correct_answer_single'] ?? '') === 'c') ? 'selected' : ''; ?>>Option C</option>
                                        <option value="d" <?php echo (($_POST['correct_answer_single'] ?? '') === 'd') ? 'selected' : ''; ?>>Option D</option>
                                    </select>
                                </div>
                            </div>

                            <!-- True/False Options -->
                            <div id="tf-options-single" class="quiz-options mb-4" style="display: none;">
                                <div class="mb-3">
                                    <label for="tf_answer_single" class="form-label fw-bold text-success">
                                        <i class="fas fa-check me-2"></i>Bonne Réponse <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="tf_answer_single" name="tf_answer_single">
                                        <option value="">Sélectionnez la bonne réponse...</option>
                                        <option value="a" <?php echo (($_POST['tf_answer_single'] ?? '') === 'a') ? 'selected' : ''; ?>>Vrai</option>
                                        <option value="b" <?php echo (($_POST['tf_answer_single'] ?? '') === 'b') ? 'selected' : ''; ?>>Faux</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Quiz Explanation -->
                            <div class="mb-4">
                                <label for="quiz_explanation_single" class="form-label fw-bold">
                                    <i class="fas fa-lightbulb me-2 text-success"></i>
                                    Explication (Optionnel)
                                </label>
                                <textarea class="form-control" 
                                         id="quiz_explanation_single" 
                                         name="quiz_explanation_single" 
                                         rows="3"
                                         placeholder="Expliquez la bonne réponse ou donnez des détails supplémentaires..."
                                         maxlength="1000"><?php echo htmlspecialchars($_POST['quiz_explanation_single'] ?? ''); ?></textarea>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Ajoutez une explication pour aider les étudiants à comprendre (max 1000 caractères)
                                </small>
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
                                        Créer le Quiz
                                    </button>
                                </div>
                            </div>
                        </form>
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

.question-card {
    border-left: 4px solid #28a745;
    margin-bottom: 1rem;
}

.question-card.mcq {
    border-left-color: #007bff;
}

.question-card.true-false {
    border-left-color: #28a745;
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

.form-control, .form-select {
    border-radius: 8px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #28a745;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
}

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

/* Question mode selection styling */
.form-check-custom {
    border: 2px solid #e9ecef;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s ease;
    cursor: pointer;
    height: 100%;
}

.form-check-custom:hover {
    border-color: #28a745;
    background-color: rgba(40, 167, 69, 0.05);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.form-check-custom .form-check-input:checked ~ .form-check-label .mode-option {
    color: #28a745;
}

.form-check-custom .form-check-input:checked {
    background-color: #28a745;
    border-color: #28a745;
}

.form-check-custom .form-check-input {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 20px;
    height: 20px;
}

.mode-option {
    text-align: center;
    padding: 10px 0;
}

.mode-option h6 {
    color: #2c5aa0;
    font-weight: 600;
}

/* File input styling for quiz PDF */
input[type="file"]#quiz_pdf {
    padding: 12px;
}

input[type="file"]#quiz_pdf::-webkit-file-upload-button {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    margin-right: 10px;
    cursor: pointer;
    font-weight: 500;
}

input[type="file"]#quiz_pdf::-webkit-file-upload-button:hover {
    background: #1e7e34;
}
</style>

<script>
// 🔥 ULTRA CLEAN DIAGNOSTIC VERSION - NO DUPLICATES
console.log('🔥 JavaScript Loading...');

let questionIndex = 0;

// Clean form handling - no debug alerts

document.addEventListener('DOMContentLoaded', function() {
    console.log('🔥 DOM Ready');
    
    const form = document.getElementById('quizForm');
    const submitBtn = document.getElementById('submitBtn');
    
    // Basic mode switching
    const textMode = document.getElementById('mode_text');
    const pdfMode = document.getElementById('mode_pdf');
    const textSection = document.getElementById('textModeSection');
    const pdfSection = document.getElementById('pdfModeSection');
    
    function switchMode() {
        if (textMode && textMode.checked) {
            if (textSection) textSection.style.display = 'block';
            if (pdfSection) pdfSection.style.display = 'none';
            if (document.querySelectorAll('.question-card').length === 0) {
                addQuestion('mcq');
            }
        } else if (pdfMode && pdfMode.checked) {
            if (textSection) textSection.style.display = 'none';
            if (pdfSection) pdfSection.style.display = 'block';
        }
    }
    
    if (textMode) textMode.addEventListener('change', switchMode);
    if (pdfMode) pdfMode.addEventListener('change', switchMode);
    
    // Quiz type for PDF mode
    const quizType = document.getElementById('quiz_type_single');
    const mcqOptions = document.getElementById('mcq-options-single');
    const tfOptions = document.getElementById('tf-options-single');
    
    if (quizType) {
        quizType.addEventListener('change', function() {
            if (mcqOptions) mcqOptions.style.display = this.value === 'mcq' ? 'block' : 'none';
            if (tfOptions) tfOptions.style.display = this.value === 'true_false' ? 'block' : 'none';
        });
    }
    
    // Initialize
    switchMode();
    
    console.log('✅ Quiz form initialized');
});

// Minimal functions for text mode
function addQuestion(type = 'mcq') {
    const container = document.getElementById('questionsContainer');
    if (!container) return;
    
    const html = `
        <div class="card mb-3 question-card">
            <div class="card-body">
                <input type="hidden" name="questions[${questionIndex}][type]" value="${type}">
                <textarea name="questions[${questionIndex}][text]" class="form-control mb-2 question-text" placeholder="Question..." required></textarea>
                <input type="text" name="questions[${questionIndex}][option_a]" class="form-control mb-1" placeholder="Option A" required>
                <input type="text" name="questions[${questionIndex}][option_b]" class="form-control mb-1" placeholder="Option B" required>
                <select name="questions[${questionIndex}][correct]" class="form-control" required>
                    <option value="">Bonne réponse...</option>
                    <option value="a">A</option>
                    <option value="b">B</option>
                </select>
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="btn btn-sm btn-danger mt-2">Supprimer</button>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    questionIndex++;
}

function removeQuestion(btn) { btn.closest('.question-card').remove(); }
function updateQuestionNumbers() { /* simplified */ }
function previewQuiz() { alert('Aperçu non disponible en mode debug'); }
function formatFileSize(bytes) { return Math.round(bytes/1024) + ' KB'; }
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
