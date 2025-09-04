<?php
/**
 * Student Quiz Interface
 * Phase 8I: Student Quiz Interface
 * This page allows students to take quizzes and stores their attempts
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';

// Require user to be logged in (students can take quizzes)
requireLogin();

// Include database connection
require_once 'db_connect.php';

// Get user information
$user_id = getUserId();
$username = getUsername();
$user_role = getUserRole();

// Initialize variables
$quiz = null;
$questions = [];
$error_message = '';
$success_message = '';
$quiz_id = null;
$quiz_completed = false;
$user_attempt = null;

// Get quiz ID from URL
if (!isset($_GET['quiz_id']) || !is_numeric($_GET['quiz_id'])) {
    $error_message = "ID de quiz invalide.";
} else {
    $quiz_id = (int)$_GET['quiz_id'];
}

// Fetch quiz and questions
if ($quiz_id) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get quiz with lesson and subject information
            $stmt = $pdo->prepare("
                SELECT 
                    q.id,
                    q.title,
                    q.created_at,
                    l.id as lesson_id,
                    l.title as lesson_title,
                    l.video_url,
                    l.pdf_path,
                    m.name as module_name,
                    s.name as subject_name,
                    s.id as subject_id,
                    g.name as grade_name,
                    g.id as grade_id,
                    u.username as teacher_name
                FROM quizzes q
                JOIN lessons l ON q.lesson_id = l.id
                JOIN modules m ON l.module_id = m.id
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                JOIN users u ON q.created_by = u.id
                WHERE q.id = ?
            ");
            
            $stmt->execute([$quiz_id]);
            $quiz = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$quiz) {
                $error_message = "Quiz non trouvé.";
            } else {
                // Check if user has already taken this quiz
                $stmt = $pdo->prepare("
                    SELECT id, score, total_questions, completed_at 
                    FROM quiz_attempts 
                    WHERE quiz_id = ? AND user_id = ?
                    ORDER BY completed_at DESC 
                    LIMIT 1
                ");
                $stmt->execute([$quiz_id, $user_id]);
                $user_attempt = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user_attempt) {
                    $quiz_completed = true;
                } else {
                    // Get quiz questions in order
                    $stmt = $pdo->prepare("
                        SELECT 
                            id, question_text, question_type, option_a, option_b, 
                            option_c, option_d, correct_answer, explanation, order_num
                        FROM quiz_questions 
                        WHERE quiz_id = ? 
                        ORDER BY order_num ASC
                    ");
                    $stmt->execute([$quiz_id]);
                    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (empty($questions)) {
                        $error_message = "Ce quiz ne contient aucune question.";
                    }
                }
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération du quiz.";
        error_log("Error fetching quiz for student: " . $e->getMessage());
    }
}

// Process quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $quiz && !$quiz_completed && !empty($questions)) {
    try {
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }

        // Validate that user hasn't already taken this quiz
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?");
        $stmt->execute([$quiz_id, $user_id]);
        $attempt_count = $stmt->fetchColumn();
        
        if ($attempt_count > 0) {
            throw new Exception("Vous avez déjà passé ce quiz.");
        }

        // Validate answers
        if (!isset($_POST['answers']) || !is_array($_POST['answers'])) {
            throw new Exception("Veuillez répondre à au moins une question.");
        }

        $user_answers = $_POST['answers'];
        $correct_count = 0;
        $total_questions = count($questions);

        // Calculate score by comparing answers
        foreach ($questions as $question) {
            $question_id = $question['id'];
            $correct_answer = $question['correct_answer'];
            
            // Check if user provided an answer for this question
            if (isset($user_answers[$question_id])) {
                $user_answer = $user_answers[$question_id];
                
                // Validate answer format
                if (in_array($user_answer, ['a', 'b', 'c', 'd'])) {
                    if ($user_answer === $correct_answer) {
                        $correct_count++;
                    }
                }
            }
        }

        // Store quiz attempt in database
        $stmt = $pdo->prepare("
            INSERT INTO quiz_attempts (quiz_id, user_id, score, total_questions) 
            VALUES (?, ?, ?, ?)
        ");
        $result = $stmt->execute([$quiz_id, $user_id, $correct_count, $total_questions]);

        if (!$result) {
            throw new Exception("Erreur lors de l'enregistrement de votre tentative.");
        }

        // Mark as completed and set success message
        $quiz_completed = true;
        $user_attempt = [
            'score' => $correct_count,
            'total_questions' => $total_questions,
            'completed_at' => date('Y-m-d H:i:s')
        ];

        $percentage = $total_questions > 0 ? round(($correct_count / $total_questions) * 100, 1) : 0;
        $success_message = "Quiz terminé! Vous avez obtenu {$correct_count}/{$total_questions} ({$percentage}%) bonnes réponses.";

        error_log("Quiz completed: User $user_id scored $correct_count/$total_questions on quiz $quiz_id");

    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Quiz submission error for user $user_id, quiz $quiz_id: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-quiz text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-graduation-cap me-3"></i>
                            <?php echo htmlspecialchars($quiz_completed ? 'Résultat du Quiz' : 'Passer le Quiz'); ?>
                        </h1>
                        <?php if ($quiz): ?>
                            <p class="mb-0 opacity-75">
                                <?php echo htmlspecialchars($quiz['title']); ?>
                            </p>
                            <small class="opacity-50">
                                <?php echo htmlspecialchars($quiz['grade_name'] . ' - ' . $quiz['subject_name']); ?> | 
                                Professeur: <?php echo htmlspecialchars($quiz['teacher_name']); ?>
                            </small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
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
                        <a href="student_dashboard.php" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <?php if ($quiz): ?>
                        <li class="breadcrumb-item">
                            <a href="subjects.php" class="text-decoration-none">
                                <i class="fas fa-book me-1"></i>Matières
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="lesson.php?id=<?php echo htmlspecialchars($quiz['lesson_id']); ?>" class="text-decoration-none">
                                <i class="fas fa-play-circle me-1"></i>Leçon
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-graduation-cap me-1"></i>Quiz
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
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <i class="fas fa-trophy me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="btn-group" role="group">
                                <a href="lesson.php?id=<?php echo htmlspecialchars($quiz['lesson_id']); ?>" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-play-circle me-1"></i>Retour Leçon
                                </a>
                                <a href="subjects.php" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-book me-1"></i>Mes Matières
                                </a>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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
                            <i class="fas fa-question-circle fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Quiz non trouvé</h4>
                        <p class="text-muted mb-4">
                            Le quiz demandé n'existe pas ou n'est pas disponible.
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <a href="subjects.php" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-book me-2"></i>
                                    Voir mes matières
                                </a>
                                <a href="student_dashboard.php" class="btn btn-outline-secondary w-100">
                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Tableau de bord
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif ($quiz_completed): ?>
        <!-- Quiz Results -->
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10">
                <div class="card border-0 shadow-lg">
                    <div class="card-header bg-success text-white">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-0">
                                    <i class="fas fa-trophy me-2"></i>
                                    Résultat du Quiz
                                </h5>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <small>
                                    <?php echo date('d/m/Y H:i', strtotime($user_attempt['completed_at'])); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-5">
                        <?php 
                        $score = $user_attempt['score'];
                        $total = $user_attempt['total_questions'];
                        $percentage = $total > 0 ? round(($score / $total) * 100, 1) : 0;
                        ?>
                        
                        <!-- Score Display -->
                        <div class="text-center mb-5">
                            <div class="score-circle mx-auto mb-4" style="width: 150px; height: 150px;">
                                <div class="d-flex align-items-center justify-content-center h-100 bg-light rounded-circle border border-3 border-success">
                                    <div class="text-center">
                                        <div class="display-4 fw-bold text-success"><?php echo htmlspecialchars($percentage); ?>%</div>
                                        <small class="text-muted"><?php echo htmlspecialchars($score . '/' . $total); ?></small>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 class="text-success mb-2">
                                <?php if ($percentage >= 80): ?>
                                    <i class="fas fa-star me-2"></i>Excellent travail!
                                <?php elseif ($percentage >= 60): ?>
                                    <i class="fas fa-thumbs-up me-2"></i>Bien joué!
                                <?php elseif ($percentage >= 40): ?>
                                    <i class="fas fa-hand-paper me-2"></i>Peut mieux faire
                                <?php else: ?>
                                    <i class="fas fa-redo me-2"></i>À retravailler
                                <?php endif; ?>
                            </h4>
                            
                            <p class="text-muted mb-4">
                                Vous avez répondu correctement à <strong><?php echo htmlspecialchars($score); ?></strong> 
                                question<?php echo htmlspecialchars($score > 1 ? 's' : ''); ?> sur <strong><?php echo htmlspecialchars($total); ?></strong>.
                            </p>
                        </div>

                        <!-- Performance Analysis -->
                        <div class="row mb-4">
                            <div class="col-md-4 text-center mb-3">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                        <h5 class="card-title"><?php echo htmlspecialchars($score); ?></h5>
                                        <p class="card-text small text-muted">Bonnes réponses</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                                        <h5 class="card-title"><?php echo htmlspecialchars($total - $score); ?></h5>
                                        <p class="card-text small text-muted">Erreurs</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <i class="fas fa-clock fa-2x text-info mb-2"></i>
                                        <h5 class="card-title"><?php echo date('H:i', strtotime($user_attempt['completed_at'])); ?></h5>
                                        <p class="card-text small text-muted">Heure de fin</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <a href="lesson.php?id=<?php echo htmlspecialchars($quiz['lesson_id']); ?>" class="btn btn-outline-primary btn-lg w-100">
                                    <i class="fas fa-play-circle me-2"></i>
                                    Retour à la leçon
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="subjects.php" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-book me-2"></i>
                                    Mes matières
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Quiz Taking Interface -->
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12">
                <!-- Quiz Information -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-0">
                                    <i class="fas fa-info-circle me-2 text-primary"></i>
                                    Information sur le Quiz
                                </h5>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge bg-primary">
                                    <?php echo htmlspecialchars(count($questions)); ?> question<?php echo htmlspecialchars(count($questions) > 1 ? 's' : ''); ?>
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
                                    <strong>Professeur:</strong> <?php echo htmlspecialchars($quiz['teacher_name']); ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <div class="alert alert-info mb-0">
                                    <small>
                                        <i class="fas fa-lightbulb me-1"></i>
                                        <strong>Instructions:</strong><br>
                                        • Lisez attentivement chaque question<br>
                                        • Sélectionnez une seule réponse par question<br>
                                        • Vous ne pouvez passer ce quiz qu'une seule fois
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quiz Form -->
                <form id="quizForm" method="POST" novalidate>
                    <input type="hidden" name="quiz_id" value="<?php echo htmlspecialchars($quiz_id); ?>">
                    
                    <?php foreach ($questions as $index => $question): ?>
                        <div class="card border-0 shadow-sm mb-4 question-card">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">
                                    <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($index + 1); ?></span>
                                    <?php if ($question['question_type'] === 'mcq'): ?>
                                        <i class="fas fa-list-ul me-2 text-primary"></i>Question à Choix Multiple
                                    <?php else: ?>
                                        <i class="fas fa-check-circle me-2 text-success"></i>Question Vrai/Faux
                                    <?php endif; ?>
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="mb-4">
                                    <?php 
                                    // Check if this is a file-based question
                                    $question_text = $question['question_text'];
                                    $file_path = null;
                                    $file_exists = false;
                                    $file_error = '';
                                    
                                    // Extract file path if it exists in the question text
                                    if (strpos($question_text, 'Fichier: ') !== false) {
                                        $parts = explode('Fichier: ', $question_text);
                                        if (count($parts) > 1) {
                                            $file_path = trim($parts[1]);
                                            $question_display_text = trim($parts[0]);
                                            
                                            // Validate file path and check existence
                                            if (!empty($file_path)) {
                                                // Construct full file path
                                                $full_file_path = __DIR__ . '/' . ltrim($file_path, '/');
                                                
                                                // Security check - ensure file is within project directory
                                                $real_project_path = realpath(__DIR__);
                                                $real_file_path = realpath($full_file_path);
                                                
                                                if ($real_file_path && strpos($real_file_path, $real_project_path) === 0) {
                                                    if (file_exists($full_file_path)) {
                                                        $file_exists = true;
                                                        // Additional file size check (max 50MB)
                                                        if (filesize($full_file_path) > 50 * 1024 * 1024) {
                                                            $file_error = 'Le fichier est trop volumineux (maximum 50MB).';
                                                            $file_exists = false;
                                                        }
                                                    } else {
                                                        $file_error = 'Le fichier de question est introuvable.';
                                                    }
                                                } else {
                                                    $file_error = 'Chemin de fichier non autorisé pour des raisons de sécurité.';
                                                }
                                            } else {
                                                $file_error = 'Chemin de fichier vide ou invalide.';
                                            }
                                        } else {
                                            $question_display_text = $question_text;
                                        }
                                    } else {
                                        $question_display_text = $question_text;
                                    }
                                    ?>
                                    
                                    <h5 class="question-text"><?php echo nl2br(htmlspecialchars($question_display_text)); ?></h5>
                                    
                                    <?php if ($file_path): ?>
                                        <!-- Display the uploaded question file -->
                                        <div class="question-file-container mt-3 mb-4">
                                            <div class="card border-primary">
                                                <div class="card-header bg-primary text-white">
                                                    <h6 class="mb-0">
                                                        <i class="fas fa-file-alt me-2"></i>
                                                        Fichier de Question
                                                    </h6>
                                                </div>
                                                <div class="card-body text-center p-4">
                                                    <?php if (!empty($file_error)): ?>
                                                        <!-- File Error Display -->
                                                        <div class="alert alert-danger text-center">
                                                            <i class="fas fa-exclamation-triangle fa-2x text-danger mb-3"></i>
                                                            <h6 class="text-danger mb-2">Erreur de Fichier</h6>
                                                            <p class="mb-3"><?php echo htmlspecialchars($file_error); ?></p>
                                                            <small class="text-muted">
                                                                Chemin: <?php echo htmlspecialchars($file_path); ?>
                                                            </small>
                                                        </div>
                                                    <?php elseif ($file_exists): ?>
                                                        <?php 
                                                        $file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                                                        $file_url = $file_path;
                                                        ?>
                                                        
                                                        <?php if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'])): ?>
                                                            <!-- Enhanced Image Display -->
                                                            <div class="question-file-display">
                                                                <div class="image-loading text-center mb-3" style="display: none;">
                                                                    <i class="fas fa-spinner fa-spin me-2"></i>Chargement de l'image...
                                                                </div>
                                                                <img src="<?php echo htmlspecialchars($file_url); ?>" 
                                                                     class="img-fluid rounded shadow-sm question-image" 
                                                                     alt="Question Image"
                                                                     style="max-width: 100%; height: auto; display: block; margin: 0 auto; cursor: pointer;"
                                                                     onclick="openImageModal(this)"
                                                                     onload="hideImageLoading(this)"
                                                                     onerror="showImageError(this)">
                                                                <div class="image-error text-center mt-3" style="display: none;">
                                                                    <div class="alert alert-warning">
                                                                        <i class="fas fa-image me-2"></i>Impossible de charger l'image.
                                                                        <br><a href="<?php echo htmlspecialchars($file_url); ?>" target="_blank" class="btn btn-sm btn-primary mt-2">
                                                                            <i class="fas fa-external-link-alt me-2"></i>Ouvrir dans un nouvel onglet
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                                <small class="text-muted d-block mt-2">
                                                                    <i class="fas fa-info-circle me-1"></i>Cliquez pour agrandir l'image
                                                                </small>
                                                            </div>
                                                            
                                                        <?php elseif ($file_extension === 'pdf'): ?>
                                                            <!-- Enhanced PDF Display -->
                                                            <div class="question-file-display">
                                                                <div class="pdf-loading text-center mb-3">
                                                                    <i class="fas fa-spinner fa-spin me-2"></i>Chargement du PDF...
                                                                </div>
                                                                <iframe src="<?php echo htmlspecialchars($file_url); ?>#toolbar=1&navpanes=0&scrollbar=1" 
                                                                        class="quiz-pdf-viewer"
                                                                        title="PDF Viewer"
                                                                        style="width: 100%; height: 600px; border: none; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);"
                                                                        onload="hidePdfLoading()"
                                                                        onerror="showPdfError()">
                                                                </iframe>
                                                                <div class="pdf-error text-center mt-3" style="display: none;">
                                                                    <div class="alert alert-warning">
                                                                        <i class="fas fa-file-pdf me-2"></i>Votre navigateur ne supporte pas l'affichage des PDF.
                                                                        <br><a href="<?php echo htmlspecialchars($file_url); ?>" target="_blank" class="btn btn-primary btn-sm mt-2">
                                                                            <i class="fas fa-external-link-alt me-2"></i>Ouvrir le PDF
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                                <div class="pdf-controls text-center mt-2">
                                                                    <small class="text-muted">
                                                                        <i class="fas fa-download me-2"></i>
                                                                        <a href="<?php echo htmlspecialchars($file_url); ?>" download class="text-decoration-none">
                                                                            Télécharger le PDF
                                                                        </a>
                                                                    </small>
                                                                </div>
                                                            </div>
                                                            
                                                        <?php elseif (in_array($file_extension, ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'])): ?>
                                                            <!-- Enhanced Office Document Display -->
                                                            <div class="question-file-display">
                                                                <div class="office-loading text-center mb-3">
                                                                    <i class="fas fa-spinner fa-spin me-2"></i>Chargement du document...
                                                                </div>
                                                                <iframe src="https://view.officeapps.live.com/op/embed.aspx?src=<?php echo urlencode(($_SERVER['HTTPS'] ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/' . ltrim($file_url, '/')); ?>" 
                                                                        class="quiz-office-viewer"
                                                                        title="Office Document Viewer"
                                                                        style="width: 100%; height: 600px; border: none; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);"
                                                                        onload="hideOfficeLoading()"
                                                                        onerror="showOfficeError()">
                                                                </iframe>
                                                                <div class="office-error text-center mt-3" style="display: none;">
                                                                    <div class="alert alert-info">
                                                                        <i class="fas fa-file-word me-2"></i>Document Office
                                                                        <br><a href="<?php echo htmlspecialchars($file_url); ?>" target="_blank" class="btn btn-primary btn-sm mt-2">
                                                                            <i class="fas fa-external-link-alt me-2"></i>Ouvrir le document
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            
                                                        <?php elseif (in_array($file_extension, ['txt', 'rtf'])): ?>
                                                            <!-- Enhanced Text File Display -->
                                                            <div class="question-file-display">
                                                                <div class="bg-light p-3 rounded" style="max-height: 400px; overflow-y: auto; text-align: left;">
                                                                    <pre style="white-space: pre-wrap; font-family: 'Segoe UI', sans-serif; margin: 0; font-size: 0.9rem;"><?php 
                                                                        $full_file_path = __DIR__ . '/' . $file_path;
                                                                        if ($file_exists && filesize($full_file_path) < 50000) {
                                                                            echo htmlspecialchars(file_get_contents($full_file_path));
                                                                        } else {
                                                                            echo "Fichier trop volumineux ou inaccessible.";
                                                                        }
                                                                    ?></pre>
                                                                </div>
                                                                <small class="text-muted d-block mt-2">
                                                                    <i class="fas fa-file-alt me-1"></i>Fichier texte • 
                                                                    <a href="<?php echo htmlspecialchars($file_url); ?>" download class="text-decoration-none">
                                                                        Télécharger
                                                                    </a>
                                                                </small>
                                                            </div>
                                                            
                                                        <?php else: ?>
                                                            <!-- Fallback for unsupported file types -->
                                                            <div class="question-file-display text-center">
                                                                <div class="alert alert-info">
                                                                    <i class="fas fa-file fa-3x text-info mb-3"></i>
                                                                    <h6>Fichier de Question</h6>
                                                                    <p class="text-muted mb-3">Type: <?php echo strtoupper($file_extension); ?></p>
                                                                    <a href="<?php echo htmlspecialchars($file_url); ?>" 
                                                                       target="_blank" 
                                                                       class="btn btn-primary btn-sm">
                                                                        <i class="fas fa-external-link-alt me-2"></i>Ouvrir le fichier
                                                                    </a>
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <!-- File not found fallback -->
                                                        <div class="alert alert-warning text-center">
                                                            <i class="fas fa-file-excel fa-2x text-warning mb-3"></i>
                                                            <h6 class="text-warning mb-2">Fichier Introuvable</h6>
                                                            <p class="mb-0">Le fichier de question n'a pas pu être trouvé ou chargé.</p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="options-container">
                                    <?php
                                    $options = [
                                        'a' => $question['option_a'],
                                        'b' => $question['option_b'],
                                        'c' => $question['option_c'],
                                        'd' => $question['option_d']
                                    ];
                                    
                                    foreach ($options as $key => $option):
                                        if (!empty($option)):
                                    ?>
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" 
                                                   type="radio" 
                                                   name="answers[<?php echo htmlspecialchars($question['id']); ?>]" 
                                                   value="<?php echo htmlspecialchars($key); ?>" 
                                                   id="q<?php echo htmlspecialchars($question['id']); ?>_<?php echo htmlspecialchars($key); ?>"
                                                   required>
                                            <label class="form-check-label" 
                                                   for="q<?php echo htmlspecialchars($question['id']); ?>_<?php echo htmlspecialchars($key); ?>">
                                                <span class="option-letter"><?php echo strtoupper($key); ?>)</span>
                                                <?php echo htmlspecialchars($option); ?>
                                            </label>
                                        </div>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Submit Section -->
                    <div class="card border-0 shadow-lg">
                        <div class="card-body p-4 text-center">
                            <div class="mb-4">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-flag-checkered me-2"></i>
                                    Prêt à soumettre votre quiz?
                                </h5>
                                <p class="text-muted mb-0">
                                    Assurez-vous d'avoir répondu à toutes les questions avant de soumettre.
                                    <br><strong>Attention:</strong> Vous ne pourrez pas modifier vos réponses après soumission.
                                </p>
                            </div>
                            
                            <div class="row justify-content-center">
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-outline-warning btn-lg w-100 mb-3" onclick="reviewAnswers()">
                                        <i class="fas fa-eye me-2"></i>
                                        Vérifier mes réponses
                                    </button>
                                    <button type="submit" class="btn btn-success btn-lg w-100" id="submitBtn">
                                        <i class="fas fa-paper-plane me-2"></i>
                                        Soumettre le Quiz
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>


<style>
.bg-gradient-quiz {
    background: linear-gradient(135deg, #007bff 0%, #6610f2 100%);
}

.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

.question-card {
    border-left: 4px solid #007bff;
    transition: all 0.3s ease;
}

.question-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.form-check-input:checked {
    background-color: #007bff;
    border-color: #007bff;
}

.form-check-label {
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.form-check-label:hover {
    background-color: #f8f9fa;
}

.form-check-input:checked + .form-check-label {
    background-color: #e3f2fd;
    color: #1976d2;
    font-weight: 500;
}

.option-letter {
    font-weight: bold;
    color: #007bff;
    margin-right: 0.5rem;
}

.question-text {
    line-height: 1.6;
    color: #333;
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

.score-circle {
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.1));
}

/* Alert styling */
.alert {
    border-radius: 10px;
    border: none;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.alert-info {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
    color: #0c5460;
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
    color: #007bff;
}

.breadcrumb-item.active {
    color: #007bff;
    font-weight: 500;
}

/* Progress indication */
.question-card.answered {
    border-left-color: #28a745;
}

.question-card.answered .card-header {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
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
    
    .card-body {
        padding: 1.5rem;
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

/* Form validation styling */
.was-validated .form-check-input:valid {
    border-color: #198754;
}

.was-validated .form-check-input:invalid {
    border-color: #dc3545;
}

.was-validated .form-check-input:invalid + .form-check-label {
    color: #dc3545;
}

/* File-based question styling */
.question-file-container .card {
    border: 2px dashed #007bff;
    transition: all 0.3s ease;
}

.question-file-container .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,123,255,0.2);
}

.question-file-container {
    border-radius: 8px;
    overflow: hidden;
}

/* File Display Styles for quiz questions */
.question-file-display {
    margin: 20px 0;
    border-radius: 8px;
    overflow: hidden;
}

.quiz-pdf-viewer, .quiz-office-viewer {
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border-radius: 8px;
}

.question-file-display img {
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('quizForm');
    const submitBtn = document.getElementById('submitBtn');
    
    if (form && submitBtn) {
        // Track answered questions
        const radioInputs = form.querySelectorAll('input[type="radio"]');
        
        radioInputs.forEach(radio => {
            radio.addEventListener('change', function() {
                const questionCard = this.closest('.question-card');
                questionCard.classList.add('answered');
                updateProgress();
            });
        });
        
        // Form submission with loading state (no confirmation for better UX)
        form.addEventListener('submit', function(e) {
            // Bootstrap form validation
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                form.classList.add('was-validated');
                return false;
            }
            
            const totalQuestions = document.querySelectorAll('.question-card').length;
            const answeredQuestions = document.querySelectorAll('.question-card.answered').length;
            
            // Add loading state to submit button immediately (no confirmation needed)
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Soumission en cours...';
            
            // Log status for debugging (but allow submission regardless)
            if (answeredQuestions < totalQuestions) {
                const unansweredCount = totalQuestions - answeredQuestions;
                console.log(`Quiz submitted with ${unansweredCount} unanswered question(s). Answered: ${answeredQuestions}/${totalQuestions}`);
            } else {
                console.log(`Quiz submitted with all ${totalQuestions} questions answered.`);
            }
            
            form.classList.add('was-validated');
            // Form will submit naturally - no need to call form.submit()
        });
    }
});

function updateProgress() {
    const totalQuestions = document.querySelectorAll('.question-card').length;
    const answeredQuestions = document.querySelectorAll('.question-card.answered').length;
    
    // Update submit button text with progress
    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) {
        if (answeredQuestions === totalQuestions) {
            submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Soumettre le Quiz (Complet)';
            submitBtn.classList.remove('btn-success');
            submitBtn.classList.add('btn-success');
        } else {
            submitBtn.innerHTML = `<i class="fas fa-paper-plane me-2"></i>Soumettre le Quiz (${answeredQuestions}/${totalQuestions})`;
        }
    }
}

function reviewAnswers() {
    const totalQuestions = document.querySelectorAll('.question-card').length;
    const answeredQuestions = document.querySelectorAll('.question-card.answered').length;
    const unansweredCount = totalQuestions - answeredQuestions;
    
    let message = `Révision de vos réponses:\n\n`;
    message += `• Questions répondues: ${answeredQuestions}/${totalQuestions}\n`;
    
    if (unansweredCount > 0) {
        message += `• Questions non répondues: ${unansweredCount}\n`;
        message += `\nLes questions non répondues sont marquées comme incorrectes.`;
    } else {
        message += `• Toutes les questions ont été répondues ✓\n`;
        message += `\nVous êtes prêt à soumettre votre quiz!`;
    }
    
    alert(message);
    
    // Scroll to first unanswered question if any
    if (unansweredCount > 0) {
        const firstUnanswered = document.querySelector('.question-card:not(.answered)');
        if (firstUnanswered) {
            firstUnanswered.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstUnanswered.style.animation = 'pulse 2s';
        }
    }
}

// Enhanced functionality for quiz file display
document.addEventListener('DOMContentLoaded', function() {
    // Add responsive handling for file displays
    const fileDisplays = document.querySelectorAll('.question-file-display');
    fileDisplays.forEach(function(display) {
        // Add loading indicator for iframes
        const iframes = display.querySelectorAll('iframe');
        iframes.forEach(function(iframe) {
            // Add loading state
            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'text-center p-3 loading-indicator';
            loadingDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Chargement du fichier...';
            display.insertBefore(loadingDiv, iframe);
            
            iframe.addEventListener('load', function() {
                // Remove loading indicator
                const loadingElement = display.querySelector('.loading-indicator');
                if (loadingElement) {
                    loadingElement.remove();
                }
            });
            
            // Handle iframe load errors
            iframe.addEventListener('error', function() {
                const loadingElement = display.querySelector('.loading-indicator');
                if (loadingElement) {
                    loadingElement.innerHTML = '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>Impossible de charger le fichier dans le navigateur.</div>';
                }
            });
        });
    });
});

// Add pulse animation for highlighting
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(0, 123, 255, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(0, 123, 255, 0); }
        100% { box-shadow: 0 0 0 0 rgba(0, 123, 255, 0); }
    }
`;
document.head.appendChild(style);

// Enhanced file display functions
function hideImageLoading(img) {
    const container = img.closest('.question-file-display');
    if (container) {
        const loading = container.querySelector('.image-loading');
        if (loading) loading.style.display = 'none';
    }
}

function showImageError(img) {
    const container = img.closest('.question-file-display');
    if (container) {
        img.style.display = 'none';
        const errorDiv = container.querySelector('.image-error');
        if (errorDiv) errorDiv.style.display = 'block';
    }
}

function openImageModal(img) {
    // Create modal overlay
    const modal = document.createElement('div');
    modal.className = 'image-modal-overlay';
    modal.style.cssText = `
        position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
        background: rgba(0,0,0,0.8); z-index: 10000; display: flex; 
        align-items: center; justify-content: center; cursor: pointer;
    `;
    
    // Create modal image
    const modalImg = document.createElement('img');
    modalImg.src = img.src;
    modalImg.alt = img.alt;
    modalImg.style.cssText = `
        max-width: 90%; max-height: 90%; border-radius: 8px; 
        box-shadow: 0 8px 32px rgba(0,0,0,0.5);
    `;
    
    modal.appendChild(modalImg);
    document.body.appendChild(modal);
    
    // Close modal on click
    modal.addEventListener('click', function() {
        document.body.removeChild(modal);
    });
    
    // Close modal on escape key
    const closeOnEscape = function(e) {
        if (e.key === 'Escape') {
            document.body.removeChild(modal);
            document.removeEventListener('keydown', closeOnEscape);
        }
    };
    document.addEventListener('keydown', closeOnEscape);
}

function hidePdfLoading() {
    const loadingElements = document.querySelectorAll('.pdf-loading');
    loadingElements.forEach(loading => {
        loading.style.display = 'none';
    });
}

function showPdfError() {
    const errorElements = document.querySelectorAll('.pdf-error');
    errorElements.forEach(error => {
        error.style.display = 'block';
    });
    hidePdfLoading();
}

function hideOfficeLoading() {
    const loadingElements = document.querySelectorAll('.office-loading');
    loadingElements.forEach(loading => {
        loading.style.display = 'none';
    });
}

function showOfficeError() {
    const errorElements = document.querySelectorAll('.office-error');
    errorElements.forEach(error => {
        error.style.display = 'block';
    });
    hideOfficeLoading();
}

// Auto-hide loading states after timeout (fallback)
setTimeout(function() {
    document.querySelectorAll('.pdf-loading, .office-loading').forEach(loading => {
        loading.style.display = 'none';
    });
}, 10000); // Hide after 10 seconds if not loaded

</script>

<?php
// Include footer template
require_once 'includes/footer.php';
?>
