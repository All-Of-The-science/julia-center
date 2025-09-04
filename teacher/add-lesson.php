<?php
/**
 * Lesson Upload Form
 * Phase 8A: Lesson Upload Form HTML (Enhanced with module pre-selection)
 * This page provides the form interface for teachers to add new lessons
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
$modules = [];
$error_message = '';
$success_message = '';
$selected_module_id = null;
$selected_subject_id = null;

// Include upload helpers
require_once '../includes/upload_helpers.php';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token (basic form validation)
    if (!isset($_POST['module_id']) || !is_numeric($_POST['module_id'])) {
        $error_message = "Veuillez sélectionner un module valide.";
    } elseif (empty(trim($_POST['title']))) {
        $error_message = "Le titre de la leçon est requis.";
    } else {
        // Get form data
        $module_id = (int)$_POST['module_id'];
        $title = trim($_POST['title']);
        $video_url = !empty(trim($_POST['video_url'])) ? trim($_POST['video_url']) : null;
        
        // Validate that at least video OR PDF is provided
        $has_video = !empty($video_url);
        $has_pdf = isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE;
        
        if (!$has_video && !$has_pdf) {
            $error_message = "Vous devez fournir au moins une vidéo OU un fichier PDF pour créer une leçon.";
        } else {
            try {
                $pdo = getDBConnection();
                
                if (!$pdo) {
                    throw new Exception("Erreur de connexion à la base de données.");
                }
                
                // Verify the module belongs to this teacher
                $stmt = $pdo->prepare("
                    SELECT m.id, m.name as module_name, s.name as subject_name
                    FROM modules m
                    JOIN subjects s ON m.subject_id = s.id
                    JOIN teacher_subjects ts ON s.id = ts.subject_id
                    WHERE m.id = ? AND ts.teacher_id = ?
                ");
                $stmt->execute([$module_id, $teacher_id]);
                $module = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$module) {
                    throw new Exception("Ce module ne vous est pas assigné ou n'existe pas.");
                }
                
                // Handle PDF file upload if provided
                $pdf_path = null;
                if ($has_pdf) {
                    $upload_dir = '../uploads/lessons';
                    
                    // Check if upload directory exists and is writable
                    $permission_check = checkUploadPermissions($upload_dir);
                    if (!$permission_check['writable']) {
                        throw new Exception("Erreur de configuration du système de fichiers: " . $permission_check['message']);
                    }
                    
                    // Upload the PDF file
                    $upload_result = uploadFile($_FILES['pdf_file'], $upload_dir, 'lesson');
                    
                    if (!$upload_result['success']) {
                        throw new Exception("Erreur lors de l'upload du PDF: " . $upload_result['message']);
                    }
                    
                    $pdf_path = 'uploads/lessons/' . $upload_result['filename'];
                }
                
                // Validate video URL format if provided
                if ($has_video) {
                    // Basic URL validation
                    if (!filter_var($video_url, FILTER_VALIDATE_URL)) {
                        throw new Exception("L'URL de la vidéo n'est pas valide.");
                    }
                    
                    // Check if it's a supported video platform (YouTube, Vimeo, Cloudflare R2)
                    $supported_platforms = ['youtube.com', 'youtu.be', 'vimeo.com'];
                    $url_host = parse_url($video_url, PHP_URL_HOST);
                    
                    if (!$url_host) {
                        throw new Exception("L'URL de la vidéo n'est pas valide.");
                    }
                    
                    $url_host = strtolower(str_replace('www.', '', $url_host));
                    
                    $is_supported = false;
                    
                    // Check for traditional platforms
                    foreach ($supported_platforms as $platform) {
                        if (strpos($url_host, $platform) !== false) {
                            $is_supported = true;
                            break;
                        }
                    }
                    
                    // Check for Cloudflare R2 storage URLs
                    if (!$is_supported) {
                        // R2 URLs typically end with .r2.cloudflarestorage.com or custom domains
                        // Also accept direct video file URLs (.mp4, .webm, .ogg, etc.)
                        if (strpos($url_host, '.r2.cloudflarestorage.com') !== false ||
                            strpos($url_host, 'r2.dev') !== false ||
                            preg_match('/\.(mp4|webm|ogg|avi|mov)$/i', $video_url)) {
                            $is_supported = true;
                        }
                    }
                    
                    if (!$is_supported) {
                        throw new Exception("Seules les vidéos YouTube, Vimeo et Cloudflare R2 sont supportées.");
                    }
                }
                
                // Get the next order number for this module
                $stmt = $pdo->prepare("SELECT COALESCE(MAX(order_num), 0) + 1 as next_order FROM lessons WHERE module_id = ?");
                $stmt->execute([$module_id]);
                $next_order = $stmt->fetchColumn();
                
                // Insert the lesson into database
                $stmt = $pdo->prepare("
                    INSERT INTO lessons (module_id, title, video_url, pdf_path, teacher_id, order_num) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $result = $stmt->execute([
                    $module_id,
                    $title,
                    $video_url,
                    $pdf_path,
                    $teacher_id,
                    $next_order
                ]);
                
                if ($result) {
                    $lesson_id = $pdo->lastInsertId();
                    
                    // Handle quiz creation if provided
                    $quiz_created = false;
                    
                    // Check if quiz should be created (either text question or file upload)
                    $has_text_question = !empty(trim($_POST['quiz_question'])) && !empty(trim($_POST['quiz_type'])) && ($_POST['quiz_question_mode'] ?? 'text') === 'text';
                    $has_file_question = !empty(trim($_POST['quiz_question_mode'])) && $_POST['quiz_question_mode'] === 'file' && isset($_FILES['quiz_question_file']) && $_FILES['quiz_question_file']['error'] !== UPLOAD_ERR_NO_FILE;
                    
                    if ($has_text_question || $has_file_question) {
                        $quiz_question = '';
                        $quiz_type = '';
                        $quiz_explanation = !empty(trim($_POST['quiz_explanation'])) ? trim($_POST['quiz_explanation']) : '';
                        $quiz_question_mode = $_POST['quiz_question_mode'] ?? 'text';
                        $quiz_file_path = null;
                        
                        if ($quiz_question_mode === 'file') {
                            // Handle file upload for question
                            $upload_dir = '../uploads/quiz_questions';
                            
                            // Ensure upload directory exists first
                            if (!file_exists($upload_dir)) {
                                if (!mkdir($upload_dir, 0755, true)) {
                                    throw new Exception("Impossible de créer le répertoire de téléchargement des questions.");
                                }
                            }
                            
                            // Check if upload directory exists and is writable
                            $permission_check = checkUploadPermissions($upload_dir);
                            if (!$permission_check['writable']) {
                                throw new Exception("Erreur de configuration du système de fichiers: " . $permission_check['message']);
                            }
                            
                            // Validate the uploaded file before processing
                            if (!isset($_FILES['quiz_question_file']) || $_FILES['quiz_question_file']['error'] !== UPLOAD_ERR_OK) {
                                $upload_error = $_FILES['quiz_question_file']['error'] ?? UPLOAD_ERR_NO_FILE;
                                $error_msg = "Erreur lors du téléchargement du fichier";
                                
                                switch ($upload_error) {
                                    case UPLOAD_ERR_INI_SIZE:
                                    case UPLOAD_ERR_FORM_SIZE:
                                        $error_msg = "Le fichier est trop volumineux (max 10MB)";
                                        break;
                                    case UPLOAD_ERR_NO_FILE:
                                        $error_msg = "Aucun fichier sélectionné pour la question";
                                        break;
                                    case UPLOAD_ERR_PARTIAL:
                                        $error_msg = "Le téléchargement du fichier est incomplet";
                                        break;
                                }
                                throw new Exception($error_msg);
                            }
                            
                            $upload_result = uploadFile($_FILES['quiz_question_file'], $upload_dir, 'quiz_question');
                            if (!$upload_result['success']) {
                                throw new Exception("Erreur lors du téléchargement du fichier de question: " . $upload_result['message']);
                            }
                            
                            $quiz_file_path = 'uploads/quiz_questions/' . $upload_result['filename'];
                            $quiz_question = 'Question en fichier: ' . $_FILES['quiz_question_file']['name'];
                            $quiz_type = $_POST['quiz_type'] ?? 'mcq'; // Default to MCQ for file questions
                        } else {
                            // Text mode
                            $quiz_question = trim($_POST['quiz_question']);
                            $quiz_type = trim($_POST['quiz_type']);
                        }
                        
                        // Create quiz title based on lesson title
                        $quiz_title = "Quiz: " . $title;
                        
                        // Insert quiz using the same structure as add-quiz.php
                        $quiz_stmt = $pdo->prepare("
                            INSERT INTO quizzes (lesson_id, title, pdf_path, question_mode, created_by) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $quiz_result = $quiz_stmt->execute([
                            $lesson_id,
                            $quiz_title,
                            $quiz_file_path, // Use pdf_path field for question files
                            $quiz_question_mode,
                            $teacher_id
                        ]);
                        
                        if ($quiz_result) {
                            $quiz_id = $pdo->lastInsertId();
                            
                            // Insert questions only for text mode
                            if ($quiz_question_mode === 'text') {
                                // Prepare question data based on type
                                $option_a = '';
                                $option_b = '';
                                $option_c = '';
                                $option_d = '';
                                $correct_answer = '';
                                
                                if ($quiz_type === 'mcq') {
                                    // Multiple choice options
                                    $option_a = trim($_POST['option_a'] ?? '');
                                    $option_b = trim($_POST['option_b'] ?? '');
                                    $option_c = trim($_POST['option_c'] ?? '');
                                    $option_d = trim($_POST['option_d'] ?? '');
                                    $correct_answer = strtolower(trim($_POST['correct_answer'] ?? ''));
                                    
                                    // Validate that at least A and B are filled
                                    if (empty($option_a) || empty($option_b)) {
                                        throw new Exception("Les options A et B sont obligatoires pour un quiz à choix multiples.");
                                    }
                                } elseif ($quiz_type === 'true_false') {
                                    // True/False options
                                    $option_a = 'Vrai';
                                    $option_b = 'Faux';
                                    $option_c = '';
                                    $option_d = '';
                                    $tf_answer = trim($_POST['tf_answer'] ?? '');
                                    $correct_answer = ($tf_answer === 'true') ? 'a' : 'b';
                                    }
                                
                                // Insert the question using the same structure as add-quiz.php
                                $question_stmt = $pdo->prepare("
                                    INSERT INTO quiz_questions (
                                        quiz_id, question_text, question_type, option_a, option_b, 
                                        option_c, option_d, correct_answer, explanation, order_num
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                
                                $question_result = $question_stmt->execute([
                                    $quiz_id,
                                    $quiz_question,
                                    $quiz_type,
                                    $option_a,
                                    $option_b,
                                    $option_c,
                                    $option_d,
                                    $correct_answer,
                                    $quiz_explanation,
                                    1 // First question
                                ]);
                                
                                if ($question_result) {
                                    $quiz_created = true;
                                } else {
                                    // If question creation failed, clean up the quiz
                                    $cleanup_stmt = $pdo->prepare("DELETE FROM quizzes WHERE id = ?");
                                    $cleanup_stmt->execute([$quiz_id]);
                                    throw new Exception("Erreur lors de la création de la question du quiz.");
                                }
                            } else {
                                // File mode - create a quiz_questions entry that references the uploaded file
                                // This ensures compatibility with the student quiz display logic
                                
                                // Prepare question data based on type for file questions
                                $option_a = '';
                                $option_b = '';
                                $option_c = '';
                                $option_d = '';
                                $correct_answer = '';
                                
                                if ($quiz_type === 'mcq') {
                                    // For file-mode MCQ, set placeholder options
                                    $option_a = 'Option A (voir fichier)';
                                    $option_b = 'Option B (voir fichier)';
                                    $option_c = 'Option C (voir fichier)';
                                    $option_d = 'Option D (voir fichier)';
                                    $correct_answer = 'a'; // Default - teacher will update this later if needed
                                } elseif ($quiz_type === 'true_false') {
                                    // For file-mode True/False
                                    $option_a = 'Vrai';
                                    $option_b = 'Faux';
                                    $option_c = '';
                                    $option_d = '';
                                    $correct_answer = 'a'; // Default - teacher will update this later if needed
                                }
                                
                                // Create the question text that references the uploaded file
                                $file_question_text = "Question basée sur le fichier joint: " . htmlspecialchars($_FILES['quiz_question_file']['name']) . "\n\nFichier: " . $quiz_file_path;
                                
                                // Insert the question using the same structure as text-mode questions
                                $question_stmt = $pdo->prepare("
                                    INSERT INTO quiz_questions (
                                        quiz_id, question_text, question_type, option_a, option_b, 
                                        option_c, option_d, correct_answer, explanation, order_num
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                
                                $question_result = $question_stmt->execute([
                                    $quiz_id,
                                    $file_question_text,
                                    $quiz_type,
                                    $option_a,
                                    $option_b,
                                    $option_c,
                                    $option_d,
                                    $correct_answer,
                                    $quiz_explanation,
                                    1 // First question
                                ]);
                                
                                if ($question_result) {
                                    $quiz_created = true;
                                } else {
                                    // If question creation failed, clean up the quiz
                                    $cleanup_stmt = $pdo->prepare("DELETE FROM quizzes WHERE id = ?");
                                    $cleanup_stmt->execute([$quiz_id]);
                                    throw new Exception("Erreur lors de la création de la question du quiz.");
                                }
                            }
                        }
                    }
                    
                    $success_message = "Leçon créée avec succès! Titre: \"" . htmlspecialchars($title) . "\" dans le module \"" . htmlspecialchars($module['module_name']) . "\"";
                    if ($quiz_created) {
                        $success_message .= " Quiz ajouté avec succès!";
                    }
                    
                    // Clear form data on success
                    $_POST = [];
                    $selected_module_id = null;
                    $selected_subject_id = null;
                } else {
                    throw new Exception("Erreur lors de la création de la leçon.");
                }
                
            } catch (Exception $e) {
                $error_message = $e->getMessage();
                
                // If PDF was uploaded but database insert failed, clean up the file
                if (isset($pdf_path) && $pdf_path) {
                    $full_pdf_path = '../' . $pdf_path;
                    if (file_exists($full_pdf_path)) {
                        unlink($full_pdf_path);
                    }
                }
                
                error_log("Lesson upload error for teacher $teacher_id: " . $e->getMessage());
            }
        }
    }
}

// Check for pre-selected module or subject from URL parameters
if (isset($_GET['module_id']) && is_numeric($_GET['module_id'])) {
    $selected_module_id = (int)$_GET['module_id'];
} elseif (isset($_GET['subject_id']) && is_numeric($_GET['subject_id'])) {
    $selected_subject_id = (int)$_GET['subject_id'];
}

// Fetch modules for subjects assigned to this teacher
try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        // Get modules from subjects assigned to this teacher
        $stmt = $pdo->prepare("
            SELECT 
                m.id,
                m.name as module_name,
                m.subject_id,
                s.name as subject_name,
                g.name as grade_name,
                m.order_num
            FROM modules m
            JOIN subjects s ON m.subject_id = s.id
            JOIN grades g ON s.grade_id = g.id
            JOIN teacher_subjects ts ON s.id = ts.subject_id
            WHERE ts.teacher_id = ?
            ORDER BY g.order_num, s.order_num, m.order_num
        ");
        
        $stmt->execute([$teacher_id]);
        $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If a specific module_id was provided, verify it belongs to this teacher
        if ($selected_module_id) {
            $module_found = false;
            foreach ($modules as $module) {
                if ((int)$module['id'] === $selected_module_id) {
                    $module_found = true;
                    break;
                }
            }
            if (!$module_found) {
                $selected_module_id = null;
                $error_message = "Ce module ne vous est pas assigné ou n'existe pas.";
            }
        }
        
        // If a subject_id was provided, verify it belongs to this teacher
        if ($selected_subject_id && !$selected_module_id) {
            $subject_found = false;
            foreach ($modules as $module) {
                if ((int)$module['subject_id'] === $selected_subject_id) {
                    $subject_found = true;
                    break;
                }
            }
            if (!$subject_found) {
                $selected_subject_id = null;
                $error_message = "Cette matière ne vous est pas assignée ou n'existe pas.";
            }
        }
        
    } else {
        $error_message = "Erreur de connexion à la base de données.";
    }
    
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des modules.";
    error_log("Error fetching modules for lesson upload: " . $e->getMessage());
}

// Include header template
require_once '../includes/header.php';
?>

<main class="container-fluid py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-teacher text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-plus-circle me-3"></i>
                            Ajouter une Nouvelle Leçon
                        </h1>
                        <p class="mb-0 opacity-75">
                            Créez du contenu pédagogique pour vos modules
                        </p>
                        <small class="opacity-50">
                            Professeur: <strong><?php echo htmlspecialchars($teacher_name); ?></strong>
                        </small>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-calendar-alt me-2"></i>
                            <?php echo date('d/m/Y'); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-clock me-2"></i>
                            <?php echo date('H:i'); ?>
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
                        <a href="my-subjects.php" class="text-decoration-none">
                            <i class="fas fa-book me-1"></i>Mes Matières
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-plus-circle me-1"></i>Nouvelle Leçon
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
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (empty($modules)): ?>
        <!-- No Modules Available -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-layer-group fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Aucun module disponible</h4>
                        <p class="text-muted mb-4">
                            Vous devez d'abord avoir des modules assignés pour créer des leçons.<br>
                            Contactez un administrateur ou vérifiez vos affectations de matières.
                        </p>
                        <a href="my-subjects.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour aux matières
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Lesson Upload Form -->
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2 text-primary"></i>
                            Informations de la Leçon
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <form id="lessonForm" method="POST" enctype="multipart/form-data" novalidate>
                            <!-- Module Selection -->
                            <div class="mb-4">
                                <label for="module_id" class="form-label fw-bold">
                                    <i class="fas fa-layer-group me-2 text-primary"></i>
                                    Module <span class="text-danger">*</span>
                                </label>
                                <select class="form-select form-select-lg" id="module_id" name="module_id" required>
                                    <option value="">Choisissez un module...</option>
                                    <?php 
                                    $current_subject = '';
                                    foreach ($modules as $module): 
                                        if ($current_subject !== $module['subject_name']):
                                            if ($current_subject !== '') echo '</optgroup>';
                                            $current_subject = $module['subject_name'];
                                            echo '<optgroup label="' . htmlspecialchars($module['grade_name'] . ' - ' . $module['subject_name']) . '">';
                                        endif;
                                        
                                        // Determine if this option should be selected
                                        $is_selected = '';
                                        $posted_module_id = isset($_POST['module_id']) ? (int)$_POST['module_id'] : null;
                                        $current_module_id = (int)$module['id'];
                                        
                                        if ($posted_module_id && $current_module_id === $posted_module_id) {
                                            // Preserve POST data if form was submitted
                                            $is_selected = ' selected';
                                        } elseif (!$posted_module_id && $selected_module_id && $current_module_id === $selected_module_id) {
                                            // Use URL parameter if no POST data - this is the key fix
                                            $is_selected = ' selected';
                                        } elseif (!$posted_module_id && !$selected_module_id && $selected_subject_id && (int)$module['subject_id'] === $selected_subject_id) {
                                            // If no specific module selected but subject is specified, don't auto-select any module
                                            // This allows user to choose from modules within the subject
                                        }
                                    ?>
                                        <option value="<?php echo $module['id']; ?>"<?php echo $is_selected; ?>>
                                            Module <?php echo $module['order_num']; ?>: <?php echo htmlspecialchars($module['module_name']); ?>
                                        </option>
                                    <?php 
                                    endforeach; 
                                    if ($current_subject !== '') echo '</optgroup>';
                                    ?>
                                </select>
                                <div class="invalid-feedback">
                                    Veuillez sélectionner un module pour cette leçon.
                                </div>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Sélectionnez le module auquel cette leçon appartient
                                    <?php if ($selected_module_id || $selected_subject_id): ?>
                                        <br><span class="text-primary">
                                            <i class="fas fa-lightbulb me-1"></i>
                                            <?php if ($selected_module_id): ?>
                                                Module pré-sélectionné automatiquement
                                            <?php else: ?>
                                                Modules filtrés par matière sélectionnée
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </small>
                            </div>

                            <!-- Lesson Title -->
                            <div class="mb-4">
                                <label for="title" class="form-label fw-bold">
                                    <i class="fas fa-heading me-2 text-success"></i>
                                    Titre de la Leçon <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg" 
                                       id="title" 
                                       name="title" 
                                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                                       placeholder="Ex: Introduction aux équations du premier degré"
                                       maxlength="200"
                                       required>
                                <div class="invalid-feedback">
                                    Veuillez saisir un titre pour cette leçon.
                                </div>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Donnez un titre clair et descriptif à votre leçon (max 200 caractères)
                                </small>
                            </div>

                            <!-- Video URL -->
                            <div class="mb-4">
                                <label for="video_url" class="form-label fw-bold">
                                    <i class="fas fa-video me-2 text-danger"></i>
                                    URL de la Vidéo
                                </label>
                                <input type="url" 
                                       class="form-control form-control-lg" 
                                       id="video_url" 
                                       name="video_url" 
                                       value="<?php echo htmlspecialchars($_POST['video_url'] ?? ''); ?>"
                                       placeholder="https://www.youtube.com/watch?v=..., https://vimeo.com/..., ou https://your-r2-bucket.r2.dev/video.mp4">
                                <div class="invalid-feedback">
                                    Veuillez saisir une URL valide (YouTube, Vimeo, etc.).
                                </div>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Collez le lien de votre vidéo hébergée (YouTube, Vimeo, Cloudflare R2, etc.) - Optionnel
                                </small>
                            </div>

                            <!-- PDF Upload -->
                            <div class="mb-4">
                                <label for="pdf_file" class="form-label fw-bold">
                                    <i class="fas fa-file-pdf me-2 text-warning"></i>
                                    Fichier PDF de Support
                                </label>
                                <input type="file" 
                                       class="form-control form-control-lg" 
                                       id="pdf_file" 
                                       name="pdf_file" 
                                       accept=".pdf"
                                       data-max-size="10485760">
                                <div class="invalid-feedback">
                                    Veuillez sélectionner un fichier PDF valide (max 10MB).
                                </div>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Ajoutez un support PDF pour accompagner votre leçon (max 10MB) - Optionnel
                                </small>
                            </div>

                            <!-- Quiz Section -->
                            <div class="mb-5">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-warning text-dark">
                                        <h5 class="mb-0">
                                            <i class="fas fa-question-circle me-2"></i>
                                            Quiz Optionnel
                                            <small class="text-muted ms-2">(Facultatif)</small>
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <!-- Question Mode Selection -->
                                        <div class="mb-4">
                                            <label class="form-label fw-bold">
                                                <i class="fas fa-cogs me-2 text-warning"></i>
                                                Mode de Question
                                            </label>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-check form-check-custom-quiz">
                                                        <input class="form-check-input" type="radio" name="quiz_question_mode" id="quiz_mode_text" value="text" 
                                                               <?php echo (!isset($_POST['quiz_question_mode']) || $_POST['quiz_question_mode'] === 'text') ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="quiz_mode_text">
                                                            <div class="quiz-mode-option">
                                                                <div class="text-primary mb-2">
                                                                    <i class="fas fa-keyboard fa-2x"></i>
                                                                </div>
                                                                <h6 class="mb-1">Question Texte</h6>
                                                                <small class="text-muted">Écrivez votre question directement</small>
                                                            </div>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-check form-check-custom-quiz">
                                                        <input class="form-check-input" type="radio" name="quiz_question_mode" id="quiz_mode_file" value="file" 
                                                               <?php echo (isset($_POST['quiz_question_mode']) && $_POST['quiz_question_mode'] === 'file') ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="quiz_mode_file">
                                                            <div class="quiz-mode-option">
                                                                <div class="text-success mb-2">
                                                                    <i class="fas fa-file-upload fa-2x"></i>
                                                                </div>
                                                                <h6 class="mb-1">Question en Fichier</h6>
                                                                <small class="text-muted">Téléchargez une image/PDF</small>
                                                            </div>
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Text Question Section -->
                                        <div id="textQuestionSection" class="mb-3">
                                            <label for="quiz_question" class="form-label fw-bold">
                                                <i class="fas fa-question me-2 text-warning"></i>
                                                Question du Quiz
                                            </label>
                                            <textarea class="form-control" 
                                                     id="quiz_question" 
                                                     name="quiz_question" 
                                                     rows="3"
                                                     placeholder="Ex: Quelle est la formule de l'aire d'un cercle?"
                                                     maxlength="500"><?php echo htmlspecialchars($_POST['quiz_question'] ?? ''); ?></textarea>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Posez une question en rapport avec votre leçon (max 500 caractères)
                                            </small>
                                        </div>

                                        <!-- File Question Section -->
                                        <div id="fileQuestionSection" class="mb-3" style="display: none;">
                                            <label for="quiz_question_file" class="form-label fw-bold">
                                                <i class="fas fa-file-upload me-2 text-success"></i>
                                                Fichier Question
                                            </label>
                                            <input type="file" 
                                                   class="form-control form-control-lg" 
                                                   id="quiz_question_file" 
                                                   name="quiz_question_file" 
                                                   accept=".jpg,.jpeg,.png,.pdf,.gif,.bmp,.webp">
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Formats acceptés: JPG, PNG, PDF, GIF, BMP, WebP (max 10MB)
                                            </small>
                                        </div>

                                        <!-- Quiz Type -->
                                        <div class="mb-3">
                                            <label for="quiz_type" class="form-label fw-bold">
                                                <i class="fas fa-list-ul me-2 text-info"></i>
                                                Type de Quiz
                                            </label>
                                            <select class="form-select" id="quiz_type" name="quiz_type">
                                                <option value="">Choisir un type...</option>
                                                <option value="mcq" <?php echo (($_POST['quiz_type'] ?? '') === 'mcq') ? 'selected' : ''; ?>>Choix Multiple (A, B, C, D)</option>
                                                <option value="true_false" <?php echo (($_POST['quiz_type'] ?? '') === 'true_false') ? 'selected' : ''; ?>>Vrai/Faux</option>
                                            </select>
                                        </div>

                                        <!-- MCQ Options -->
                                        <div id="mcq-options" class="quiz-options" style="display: none;">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="option_a" class="form-label">Option A</label>
                                                    <input type="text" class="form-control" id="option_a" name="option_a" 
                                                           value="<?php echo htmlspecialchars($_POST['option_a'] ?? ''); ?>" 
                                                           placeholder="Première option...">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="option_b" class="form-label">Option B</label>
                                                    <input type="text" class="form-control" id="option_b" name="option_b" 
                                                           value="<?php echo htmlspecialchars($_POST['option_b'] ?? ''); ?>" 
                                                           placeholder="Deuxième option...">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="option_c" class="form-label">Option C</label>
                                                    <input type="text" class="form-control" id="option_c" name="option_c" 
                                                           value="<?php echo htmlspecialchars($_POST['option_c'] ?? ''); ?>" 
                                                           placeholder="Troisième option...">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label for="option_d" class="form-label">Option D</label>
                                                    <input type="text" class="form-control" id="option_d" name="option_d" 
                                                           value="<?php echo htmlspecialchars($_POST['option_d'] ?? ''); ?>" 
                                                           placeholder="Quatrième option...">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="correct_answer" class="form-label fw-bold text-success">
                                                    <i class="fas fa-check me-2"></i>Bonne Réponse
                                                </label>
                                                <select class="form-select" id="correct_answer" name="correct_answer">
                                                    <option value="">Sélectionnez la bonne réponse...</option>
                                                    <option value="A" <?php echo (($_POST['correct_answer'] ?? '') === 'A') ? 'selected' : ''; ?>>Option A</option>
                                                    <option value="B" <?php echo (($_POST['correct_answer'] ?? '') === 'B') ? 'selected' : ''; ?>>Option B</option>
                                                    <option value="C" <?php echo (($_POST['correct_answer'] ?? '') === 'C') ? 'selected' : ''; ?>>Option C</option>
                                                    <option value="D" <?php echo (($_POST['correct_answer'] ?? '') === 'D') ? 'selected' : ''; ?>>Option D</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- True/False Options -->
                                        <div id="tf-options" class="quiz-options" style="display: none;">
                                            <div class="mb-3">
                                                <label for="tf_answer" class="form-label fw-bold text-success">
                                                    <i class="fas fa-check me-2"></i>Bonne Réponse
                                                </label>
                                                <select class="form-select" id="tf_answer" name="tf_answer">
                                                    <option value="">Sélectionnez la bonne réponse...</option>
                                                    <option value="true" <?php echo (($_POST['tf_answer'] ?? '') === 'true') ? 'selected' : ''; ?>>Vrai</option>
                                                    <option value="false" <?php echo (($_POST['tf_answer'] ?? '') === 'false') ? 'selected' : ''; ?>>Faux</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Quiz Explanation -->
                                        <div class="mb-3">
                                            <label for="quiz_explanation" class="form-label fw-bold">
                                                <i class="fas fa-lightbulb me-2 text-success"></i>
                                                Explication (Optionnel)
                                            </label>
                                            <textarea class="form-control" 
                                                     id="quiz_explanation" 
                                                     name="quiz_explanation" 
                                                     rows="3"
                                                     placeholder="Expliquez la bonne réponse ou donnez des détails supplémentaires..."
                                                     maxlength="1000"><?php echo htmlspecialchars($_POST['quiz_explanation'] ?? ''); ?></textarea>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Ajoutez une explication pour aider les étudiants à comprendre (max 1000 caractères)
                                            </small>
                                        </div>

                                        <!-- Quiz Tips -->
                                        <div class="alert alert-warning" role="alert">
                                            <div class="row align-items-center">
                                                <div class="col-md-1 text-center">
                                                    <i class="fas fa-lightbulb fa-2x text-warning"></i>
                                                </div>
                                                <div class="col-md-11">
                                                    <h6 class="alert-heading mb-2">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Conseils pour un Quiz Efficace
                                                    </h6>
                                                    <ul class="mb-2 small">
                                                        <li>Le quiz est <strong>optionnel</strong> - laissez vide si vous ne souhaitez pas en créer</li>
                                                        <li>Posez une question claire en rapport avec la leçon</li>
                                                        <li>Pour les choix multiples, remplissez au moins 2 options</li>
                                                        <li>Ajoutez toujours une explication pour aider les étudiants</li>
                                                    </ul>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <i class="fas fa-star me-1"></i>
                                                            <strong>Quiz complexe?</strong> 
                                                            Créez votre leçon d'abord, puis utilisez notre 
                                                            <span class="text-primary">créateur de quiz avancé</span> 
                                                            pour des quiz avec plusieurs questions et formats PDF.
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Requirements Notice -->
                            <div class="alert alert-info" role="alert">
                                <div class="row align-items-center">
                                    <div class="col-md-1 text-center">
                                        <i class="fas fa-lightbulb fa-2x text-info"></i>
                                    </div>
                                    <div class="col-md-11">
                                        <h6 class="alert-heading mb-2">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Conseils pour une Leçon Efficace
                                        </h6>
                                        <ul class="mb-0 small">
                                            <li>Au minimum une <strong>vidéo OU un PDF</strong> est requis</li>
                                            <li>Les vidéos doivent être hébergées sur YouTube, Vimeo ou Cloudflare R2</li>
                                            <li>Les fichiers PDF ne doivent pas dépasser 10MB</li>
                                            <li>Utilisez des titres clairs et descriptifs</li>
                                            <li>Le <strong>quiz est optionnel</strong> - vous pouvez l'ajouter maintenant ou plus tard</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="row mt-5">
                                <div class="col-md-6 mb-3">
                                    <a href="my-subjects.php" class="btn btn-outline-secondary btn-lg w-100">
                                        <i class="fas fa-arrow-left me-2"></i>
                                        Annuler
                                    </a>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <button type="submit" class="btn btn-success btn-lg w-100" id="submitBtn">
                                        <i class="fas fa-plus-circle me-2"></i>
                                        Créer la Leçon
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2"></i>
                            Actions Rapides
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-primary w-100" onclick="location.href='my-subjects.php'">
                                    <i class="fas fa-book me-2"></i>
                                    Mes Matières
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-info w-100" onclick="location.href='my-lessons.php'">
                                    <i class="fas fa-list me-2"></i>
                                    Mes Leçons
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-warning w-100" onclick="location.href='schedule-session.php'">
                                    <i class="fas fa-video me-2"></i>
                                    Programmer Session
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-secondary w-100" onclick="location.href='index.php'">
                                    <i class="fas fa-tachometer-alt me-2"></i>
                                    Tableau de Bord
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
.bg-gradient-teacher {
    background: linear-gradient(135deg, #2c5aa0 0%, #3d6bb3 100%);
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
    border-color: #2c5aa0;
    box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
}

.form-control-lg, .form-select-lg {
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

/* Form validation styling */
.was-validated .form-control:valid,
.was-validated .form-select:valid {
    border-color: #198754;
}

.was-validated .form-control:invalid,
.was-validated .form-select:invalid {
    border-color: #dc3545;
}

/* Alert styling */
.alert {
    border-radius: 10px;
    border: none;
}

.alert-info {
    background: linear-gradient(135deg, #cce7ff 0%, #e1f3ff 100%);
    color: #004085;
}

/* File input styling */
input[type="file"] {
    cursor: pointer;
}

input[type="file"]::-webkit-file-upload-button {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 6px;
    padding: 0.5rem 1rem;
    margin-right: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

input[type="file"]::-webkit-file-upload-button:hover {
    background: #e9ecef;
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
    color: #2c5aa0;
}

.breadcrumb-item.active {
    color: #2c5aa0;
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
    
    .form-control-lg, .form-select-lg {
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

/* Shake animation for validation errors */
@keyframes shake {
    0%, 20%, 50%, 80%, 100% { transform: translateX(0); }
    10% { transform: translateX(-5px); }
    30% { transform: translateX(5px); }
    40% { transform: translateX(-3px); }
    60% { transform: translateX(3px); }
    70% { transform: translateX(-2px); }
    90% { transform: translateX(2px); }
}

/* Enhanced form focus styles */
.form-control:focus,
.form-select:focus {
    outline: none;
    border-color: #2c5aa0;
    box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
}

/* Custom select arrow */
.form-select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
}

/* Form text styling */
.form-text {
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

/* Enhanced card styling */
.card-body {
    background: linear-gradient(135deg, #ffffff 0%, #f8f9ff 100%);
}

/* Quiz section styling */
.quiz-options {
    border-top: 1px solid #dee2e6;
    padding-top: 1rem;
    margin-top: 1rem;
}

.quiz-options .form-control,
.quiz-options .form-select {
    border-color: #ffc107;
}

.quiz-options .form-control:focus,
.quiz-options .form-select:focus {
    border-color: #ffb300;
    box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25);
}

/* Quiz card header */
.card-header.bg-warning {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%) !important;
    border-bottom: 1px solid #f6d55c;
}

/* Quiz option inputs styling */
.quiz-options input[type="text"] {
    background: linear-gradient(135deg, #fffef7 0%, #fff9e6 100%);
}

.quiz-options input[type="text"]:focus {
    background: #ffffff;
}

/* Character counter for quiz fields */
.quiz-options .char-count {
    font-weight: 500;
}

/* Quiz mode selection styling */
.form-check-custom-quiz {
    border: 2px solid #e9ecef;
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s ease;
    cursor: pointer;
    height: 100%;
}

.form-check-custom-quiz:hover {
    border-color: #ffc107;
    background-color: rgba(255, 193, 7, 0.05);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.form-check-custom-quiz .form-check-input:checked ~ .form-check-label .quiz-mode-option {
    color: #ffc107;
}

.form-check-custom-quiz .form-check-input:checked {
    background-color: #ffc107;
    border-color: #ffc107;
}

.form-check-custom-quiz .form-check-input {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 20px;
    height: 20px;
}

.quiz-mode-option {
    text-align: center;
    padding: 10px 0;
}

.quiz-mode-option h6 {
    color: #2c5aa0;
    font-weight: 600;
}

/* File input styling for quiz question file */
input[type="file"]#quiz_question_file {
    padding: 12px;
}

input[type="file"]#quiz_question_file::-webkit-file-upload-button {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    margin-right: 10px;
    cursor: pointer;
    font-weight: 500;
}

input[type="file"]#quiz_question_file::-webkit-file-upload-button:hover {
    background: #1e7e34;
}

/* Quiz alert styling */
.alert-warning {
    background: linear-gradient(135deg, #fff3cd 0%, #fef7e0 100%);
    border: 1px solid #ffc107;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('lessonForm');
    const submitBtn = document.getElementById('submitBtn');
    const pdfInput = document.getElementById('pdf_file');
    const videoInput = document.getElementById('video_url');
    
    // File size validation
    pdfInput.addEventListener('change', function() {
        const maxSize = parseInt(this.dataset.maxSize);
        if (this.files[0] && this.files[0].size > maxSize) {
            this.setCustomValidity('Le fichier ne doit pas dépasser 10MB.');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });
    
    // URL validation for video
    videoInput.addEventListener('blur', function() {
        if (this.value && !this.checkValidity()) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
    
    // Form submission validation and loading state management
    form.addEventListener('submit', function(e) {
        // First, check Bootstrap form validity (required fields like title)
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
            form.classList.add('was-validated');
            
            // Find the first invalid field and scroll to it with better UX
            const firstInvalidField = form.querySelector(':invalid');
            if (firstInvalidField) {
                // Scroll to the field with smooth animation
                firstInvalidField.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
                
                // Focus on the field after scrolling (with a small delay)
                setTimeout(() => {
                    firstInvalidField.focus();
                    
                    // Add a gentle shake animation to draw attention
                    firstInvalidField.style.animation = 'shake 0.5s ease-in-out';
                    setTimeout(() => {
                        firstInvalidField.style.animation = '';
                    }, 500);
                }, 500);
                
                // Show a specific error message based on the field
                let fieldName = 'ce champ';
                const fieldLabel = firstInvalidField.previousElementSibling;
                if (fieldLabel && fieldLabel.tagName === 'LABEL') {
                    fieldName = fieldLabel.textContent.replace('*', '').trim().toLowerCase();
                }
                
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Champ requis:</strong> Veuillez remplir ${fieldName} pour continuer.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                // Remove any existing similar alerts first
                const existingAlert = form.querySelector('.alert-warning');
                if (existingAlert) {
                    existingAlert.remove();
                }
                
                form.insertBefore(alertDiv, form.firstChild);
            }
            
            return false;
        }
        
        const videoUrl = videoInput.value.trim();
        const pdfFile = pdfInput.files[0];
        
        // Check if at least video OR PDF is provided
        if (!videoUrl && !pdfFile) {
            e.preventDefault();
            
            // Show custom validation message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-warning alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Attention:</strong> Vous devez fournir au moins une vidéo OU un fichier PDF pour créer une leçon.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            form.insertBefore(alertDiv, form.firstChild);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            return false;
        }
        
        // Validate quiz file if file mode is selected
        const quizModeFile = document.getElementById('quiz_mode_file');
        const quizQuestionFile = document.getElementById('quiz_question_file');
        const quizType = document.getElementById('quiz_type');
        
        if (quizModeFile && quizModeFile.checked && quizType.value) {
            // If file mode is selected and quiz type is chosen, validate file
            if (!quizQuestionFile.files || quizQuestionFile.files.length === 0) {
                e.preventDefault();
                
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Quiz incomplet:</strong> Vous avez sélectionné le mode fichier pour le quiz mais aucun fichier n'est sélectionné.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                form.insertBefore(alertDiv, form.firstChild);
                alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                return false;
            }
            
            // Validate file size
            const file = quizQuestionFile.files[0];
            if (file && file.size > 10485760) { // 10MB
                e.preventDefault();
                
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Fichier trop volumineux:</strong> Le fichier de question ne doit pas dépasser 10MB.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                form.insertBefore(alertDiv, form.firstChild);
                alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                return false;
            }
        }
        
        // All validations passed - now add loading state
        form.classList.add('was-validated');
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
        
        // Add timeout to remove loading state if form hangs (30 seconds)
        const timeoutId = setTimeout(function() {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
            
            // Show error message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Timeout:</strong> Le traitement de la leçon prend trop de temps. Veuillez réessayer ou vérifier votre connexion.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            form.insertBefore(alertDiv, form.firstChild);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 30000);
        
        // Store timeout ID to clear it if form submits successfully
        form.dataset.timeoutId = timeoutId;
    });
    
    // Character counter for title
    const titleInput = document.getElementById('title');
    
    function addCharacterCounter(input, maxLength) {
        const counterDiv = document.createElement('div');
        counterDiv.className = 'text-end text-muted small mt-1';
        counterDiv.innerHTML = `<span class="char-count">0</span>/${maxLength} caractères`;
        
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
    
    addCharacterCounter(titleInput, 200);
    
    // Quiz functionality
    const quizTypeSelect = document.getElementById('quiz_type');
    const mcqOptions = document.getElementById('mcq-options');
    const tfOptions = document.getElementById('tf-options');
    const quizQuestion = document.getElementById('quiz_question');
    
    // Quiz mode elements
    const quizModeText = document.getElementById('quiz_mode_text');
    const quizModeFile = document.getElementById('quiz_mode_file');
    const textQuestionSection = document.getElementById('textQuestionSection');
    const fileQuestionSection = document.getElementById('fileQuestionSection');
    const quizQuestionFile = document.getElementById('quiz_question_file');
    
    // Quiz mode switching functionality
    function switchQuizMode() {
        if (quizModeText.checked) {
            textQuestionSection.style.display = 'block';
            fileQuestionSection.style.display = 'none';
            // Make file input not required
            if (quizQuestionFile) quizQuestionFile.removeAttribute('required');
        } else if (quizModeFile.checked) {
            textQuestionSection.style.display = 'none';
            fileQuestionSection.style.display = 'block';
            // Make file input not required (it's optional)
            if (quizQuestionFile) quizQuestionFile.removeAttribute('required');
        }
    }
    
    // Event listeners for mode switching
    if (quizModeText) quizModeText.addEventListener('change', switchQuizMode);
    if (quizModeFile) quizModeFile.addEventListener('change', switchQuizMode);
    
    // File validation for quiz question file
    if (quizQuestionFile) {
        quizQuestionFile.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                // Validate file size (10MB)
                if (file.size > 10485760) {
                    alert('Le fichier est trop volumineux. La taille maximale est de 10 MB.');
                    this.value = '';
                    return;
                }
                
                // Show file info
                const fileInfo = `Fichier sélectionné: ${file.name} (${formatFileSize(file.size)})`;
                
                // Remove existing file info
                const existingInfo = document.querySelector('.quiz-file-info');
                if (existingInfo) {
                    existingInfo.remove();
                }
                
                // Add file info
                const infoDiv = document.createElement('div');
                infoDiv.className = 'quiz-file-info mt-2 text-success small';
                infoDiv.innerHTML = `<i class="fas fa-check-circle me-1"></i>${fileInfo}`;
                this.parentNode.appendChild(infoDiv);
            }
        });
    }
    
    // Initialize mode on page load
    switchQuizMode();
    
    // Show/hide quiz options based on type selection
    quizTypeSelect.addEventListener('change', function() {
        const selectedType = this.value;
        
        // Hide all options first
        mcqOptions.style.display = 'none';
        tfOptions.style.display = 'none';
        
        // Show relevant options
        if (selectedType === 'mcq') {
            mcqOptions.style.display = 'block';
        } else if (selectedType === 'true_false') {
            tfOptions.style.display = 'block';
        }
    });
    
    // Initialize quiz options display on page load
    if (quizTypeSelect.value === 'mcq') {
        mcqOptions.style.display = 'block';
    } else if (quizTypeSelect.value === 'true_false') {
        tfOptions.style.display = 'block';
    }
    
    // Quiz validation
    form.addEventListener('submit', function(e) {
        const quizQuestionValue = quizQuestion.value.trim();
        const quizTypeValue = quizTypeSelect.value;
        const quizModeValue = document.querySelector('input[name="quiz_question_mode"]:checked')?.value || 'text';
        const hasQuizFile = quizQuestionFile && quizQuestionFile.files.length > 0;
        
        // Check if there's any quiz content (text or file)
        const hasQuizContent = (quizModeValue === 'text' && quizQuestionValue) || (quizModeValue === 'file' && hasQuizFile);
        
        // If quiz content is provided, validate quiz completion
        if (hasQuizContent && !quizTypeValue) {
            e.preventDefault();
            
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-warning alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Quiz incomplet:</strong> Si vous ajoutez une question, vous devez sélectionner un type de quiz.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            form.insertBefore(alertDiv, form.firstChild);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            return false;
        }
        
        // If quiz type is selected, validate required fields
        if (quizTypeValue && !hasQuizContent) {
            e.preventDefault();
            
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-warning alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Quiz incomplet:</strong> Vous devez ${quizModeValue === 'file' ? 'télécharger un fichier' : 'saisir une question'} pour le quiz.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            form.insertBefore(alertDiv, form.firstChild);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            return false;
        }
        
        // Validate MCQ specific fields
        if (quizTypeValue === 'mcq' && hasQuizContent) {
            const optionA = document.getElementById('option_a').value.trim();
            const optionB = document.getElementById('option_b').value.trim();
            const correctAnswer = document.getElementById('correct_answer').value;
            
            if (!optionA || !optionB) {
                e.preventDefault();
                
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Quiz incomplet:</strong> Vous devez remplir au moins les options A et B pour un quiz à choix multiples.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                form.insertBefore(alertDiv, form.firstChild);
                alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                return false;
            }
            
            if (!correctAnswer) {
                e.preventDefault();
                
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Quiz incomplet:</strong> Vous devez sélectionner la bonne réponse pour le quiz.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                form.insertBefore(alertDiv, form.firstChild);
                alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                return false;
            }
        }
        
        // Validate True/False specific fields
        if (quizTypeValue === 'true_false' && hasQuizContent) {
            const tfAnswer = document.getElementById('tf_answer').value;
            
            if (!tfAnswer) {
                e.preventDefault();
                
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-warning alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Quiz incomplet:</strong> Vous devez sélectionner la bonne réponse (Vrai ou Faux).
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                form.insertBefore(alertDiv, form.firstChild);
                alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                return false;
            }
        }
    });
    
    // Character counters for quiz fields
    const quizQuestionInput = document.getElementById('quiz_question');
    const quizExplanationInput = document.getElementById('quiz_explanation');
    
    addCharacterCounter(quizQuestionInput, 500);
    addCharacterCounter(quizExplanationInput, 1000);
    
    // Clear timeout when page is about to unload (successful submission)
    window.addEventListener('beforeunload', function() {
        const timeoutId = form.dataset.timeoutId;
        if (timeoutId) {
            clearTimeout(parseInt(timeoutId));
        }
    });
    
    // Clear timeout and loading state if user navigates back
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            // Page was restored from cache
            const timeoutId = form.dataset.timeoutId;
            if (timeoutId) {
                clearTimeout(parseInt(timeoutId));
            }
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
        }
    });
});

// Helper function to format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>