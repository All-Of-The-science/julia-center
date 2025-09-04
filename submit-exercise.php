<?php
/**
 * Exercise Submission Form
 * Phase 10B: Exercise Processing - Student Submission Interface
 * This page allows students to submit their exercise solutions
 */

// CRITICAL FIX: Include session initialization FIRST
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/upload_helpers.php';
require_once 'notifications.php';

// Require user to be logged in
requireLogin();

// Ensure only students can access this page
if (getUserRole() !== 'student') {
    header('Location: index.php');
    exit();
}

// Get user information
$user_id = getUserId();
$username = getUsername();
$user_grade = getUserGrade();
$is_premium = isPremium();

// Initialize variables
$exercise = null;
$existing_submission = null;
$error_message = '';
$success_message = '';
$exercise_id = null;

// Get exercise ID from URL
if (!isset($_GET['exercise_id']) || !is_numeric($_GET['exercise_id'])) {
    $error_message = "ID d'exercice invalide.";
} else {
    $exercise_id = (int)$_GET['exercise_id'];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $exercise_id) {
    try {
        $pdo = getDBConnection();
        
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données");
        }
        
        // Validate file upload
        if (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Veuillez sélectionner un fichier à soumettre.");
        }
        
        // Define upload directory
        $upload_dir = __DIR__ . '/uploads/submissions';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Upload the file
        $upload_result = uploadFile($_FILES['submission_file'], $upload_dir, 'submission');
        
        if (!$upload_result['success']) {
            throw new Exception($upload_result['message']);
        }
        
        $filename = $upload_result['filename'];
        $file_path = 'submissions/' . $filename; // Store relative path
        
        // Begin transaction
        $pdo->beginTransaction();
        
        try {
            // Check if submission already exists for this exercise
            $stmt = $pdo->prepare("SELECT id, file_path FROM exercise_submissions WHERE exercise_id = ? AND user_id = ?");
            $stmt->execute([$exercise_id, $user_id]);
            $existing_submission = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing_submission) {
                // Update existing submission
                $stmt = $pdo->prepare("
                    UPDATE exercise_submissions 
                    SET file_path = ?, status = 'pending', submitted_at = CURRENT_TIMESTAMP 
                    WHERE id = ?
                ");
                $stmt->execute([$file_path, $existing_submission['id']]);
                
                // Delete old file if it exists
                $old_file_path = __DIR__ . '/uploads/' . $existing_submission['file_path'];
                if (file_exists($old_file_path)) {
                    unlink($old_file_path);
                }
                
                $success_message = "Votre soumission a été mise à jour avec succès!";
            } else {
                // Insert new submission
                $stmt = $pdo->prepare("
                    INSERT INTO exercise_submissions (exercise_id, user_id, file_path, status) 
                    VALUES (?, ?, ?, 'pending')
                ");
                $stmt->execute([$exercise_id, $user_id, $file_path]);
                
                $success_message = "Votre exercice a été soumis avec succès!";
            }
            
            // Commit transaction
            $pdo->commit();
            
            // Create notification for teacher about new/updated submission
            try {
                // Get exercise and teacher details
                $stmt = $pdo->prepare("
                    SELECT e.id as exercise_id, e.title, e.teacher_id
                    FROM exercises e
                    WHERE e.id = ?
                ");
                $stmt->execute([$exercise_id]);
                $exercise_details = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($exercise_details && $exercise_details['teacher_id']) {
                    if ($existing_submission) {
                        // Updated submission notification
                        $title = "Soumission mise à jour - " . $exercise_details['title'];
                        $message = "Un étudiant a mis à jour sa soumission pour cet exercice.";
                    } else {
                        // New submission notification  
                        $title = "Nouvelle soumission - " . $exercise_details['title'];
                        $message = "Un étudiant a soumis un exercice pour correction.";
                    }
                    
                    // Get the submission ID for the notification
                    if ($existing_submission) {
                        $submission_id_for_notification = $existing_submission['id'];
                    } else {
                        $submission_id_for_notification = $pdo->lastInsertId();
                    }
                    
                    createNotification(
                        $exercise_details['teacher_id'],
                        'exercise_message', // Using exercise_message type for submission notifications
                        $title,
                        $message,
                        $submission_id_for_notification
                    );
                }
            } catch (Exception $e) {
                error_log("Submission notification error: " . $e->getMessage());
                // Don't fail the submission if notification creation fails
            }
            
        } catch (Exception $e) {
            // Rollback transaction and delete uploaded file
            $pdo->rollback();
            if (isset($upload_result['path']) && file_exists($upload_result['path'])) {
                unlink($upload_result['path']);
            }
            throw $e;
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Exercise submission error: " . $e->getMessage());
    }
}

// Fetch exercise details
if ($exercise_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get exercise information and verify access
            $stmt = $pdo->prepare("
                SELECT 
                    e.id,
                    e.title,
                    e.pdf_path,
                    e.created_at,
                    e.module_id,
                    m.name as module_name,
                    s.id as subject_id,
                    s.name as subject_name,
                    s.premium_required,
                    s.grade_id,
                    g.name as grade_name,
                    u.username as teacher_name
                FROM exercises e
                JOIN modules m ON e.module_id = m.id
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                LEFT JOIN users u ON e.teacher_id = u.id
                WHERE e.id = ? AND s.grade_id = ?
            ");
            
            $stmt->execute([$exercise_id, $user_grade]);
            $exercise = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$exercise) {
                $error_message = "Exercice non trouvé ou vous n'avez pas accès à cet exercice.";
            } elseif ($exercise['premium_required'] && !$is_premium) {
                $error_message = "Cet exercice nécessite un abonnement Premium.";
            } else {
                // Check for existing submission
                $stmt = $pdo->prepare("
                    SELECT id, file_path, status, submitted_at 
                    FROM exercise_submissions 
                    WHERE exercise_id = ? AND user_id = ?
                ");
                $stmt->execute([$exercise_id, $user_id]);
                $existing_submission = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des données.";
        error_log("Error fetching exercise for submission: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<style>
    .bg-gradient-submit {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    }
    
    .submission-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
    }
    
    .drag-drop-area {
        border: 2px dashed #dee2e6;
        border-radius: 12px;
        padding: 3rem 2rem;
        text-align: center;
        background: #f8f9fa;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    .drag-drop-area:hover {
        border-color: #11998e;
        background: #e8f5f0;
    }
    
    .drag-drop-area.dragover {
        border-color: #11998e;
        background: #e8f5f0;
        transform: scale(1.02);
    }
    
    .drag-drop-area input[type="file"] {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }
    
    .file-selected {
        background: linear-gradient(135deg, #e8f5f0 0%, #d4edda 100%);
        border-color: #28a745;
    }
    
    .btn-submit-exercise {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border: none;
        color: white;
        font-weight: 600;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .btn-submit-exercise:hover {
        background: linear-gradient(135deg, #0d8377 0%, #2dd865 100%);
        color: white;
        transform: translateY(-1px);
    }
    
    .exercise-preview {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .submission-status {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .status-pending {
        background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
        border: 1px solid #ffeaa7;
        color: #856404;
    }
    
    .status-reviewed {
        background: linear-gradient(135deg, #d1ecf1 0%, #a8dadc 100%);
        border: 1px solid #bee5eb;
        color: #0c5460;
    }
    
    .status-completed {
        background: linear-gradient(135deg, #d4edda 0%, #95e1a3 100%);
        border: 1px solid #c3e6cb;
        color: #155724;
    }
    
    .file-type-category {
        border-radius: 8px;
        transition: all 0.3s ease;
        border: 1px solid transparent;
    }
    
    .file-type-category:hover {
        background: rgba(0,123,255,0.05);
        border-color: rgba(0,123,255,0.2);
        transform: translateY(-1px);
    }
    
    .upload-limits {
        background: rgba(0,123,255,0.05);
        border-radius: 6px;
        padding: 0.5rem;
        margin-top: 1rem;
    }
</style>

<main class="container py-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-submit text-white rounded-3 p-4 shadow-sm">
                <h1 class="display-6 mb-2">
                    <i class="fas fa-upload me-3"></i>
                    Soumettre un Exercice
                </h1>
                <p class="mb-0 opacity-75">
                    Téléchargez votre travail pour cet exercice
                </p>
            </div>
        </div>
    </div>

    <!-- Breadcrumb Navigation -->
    <?php if ($exercise): ?>
        <div class="row mb-3">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="student_dashboard.php" class="text-decoration-none">
                                <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="subjects.php" class="text-decoration-none">
                                <i class="fas fa-book me-1"></i>Matières
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="subject-details.php?id=<?php echo $exercise['subject_id']; ?>" class="text-decoration-none">
                                <i class="fas fa-book-open me-1"></i><?php echo htmlspecialchars($exercise['subject_name']); ?>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="exercises.php?module_id=<?php echo $exercise['module_id']; ?>" class="text-decoration-none">
                                <i class="fas fa-clipboard-list me-1"></i>Exercices
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            <i class="fas fa-upload me-1"></i>Soumettre
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    <?php endif; ?>

    <!-- Error/Success Messages -->
    <?php if (!empty($error_message)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    <div class="mt-2">
                        <a href="exercises.php?module_id=<?php echo $exercise['module_id']; ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>
                            Retour aux exercices
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($exercise): ?>
        <!-- Exercise Preview -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card submission-card">
                    <div class="card-header exercise-preview">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h4 class="mb-1 fw-bold">
                                    <i class="fas fa-file-pdf text-danger me-2"></i>
                                    <?php echo htmlspecialchars($exercise['title']); ?>
                                </h4>
                                <div class="text-muted">
                                    <small>
                                        <i class="fas fa-book me-1"></i>
                                        <?php echo htmlspecialchars($exercise['subject_name'] . ' - ' . $exercise['module_name']); ?>
                                        <span class="ms-3">
                                            <i class="fas fa-user me-1"></i>
                                            Par: <?php echo htmlspecialchars($exercise['teacher_name'] ?: 'Enseignant'); ?>
                                        </span>
                                        <span class="ms-3">
                                            <i class="fas fa-calendar me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($exercise['created_at'])); ?>
                                        </span>
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <div class="d-flex gap-2 justify-content-md-end align-items-center flex-wrap">
                                    <?php if ($exercise['pdf_path']): ?>
                                        <?php
                                        // Handle both old and new path formats for file existence check
                                        $pdf_path = $exercise['pdf_path'];
                                        if (strpos($pdf_path, 'uploads/exercises/') === 0) {
                                            $check_path = __DIR__ . '/' . $pdf_path;
                                        } else {
                                            $check_path = __DIR__ . '/uploads/exercises/' . $pdf_path;
                                        }
                                        ?>
                                        <?php if (file_exists($check_path)): ?>
                                            <a href="file-viewer.php?type=exercise&id=<?php echo $exercise['id']; ?>" 
                                               target="_blank" 
                                               class="btn btn-primary">
                                                <i class="fas fa-eye me-2"></i>
                                                Consulter l'énoncé
                                            </a>
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Lisez l'énoncé avant de soumettre
                                            </small>
                                        <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled>
                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                Énoncé manquant
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Aucun énoncé disponible
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Existing Submission Status -->
                    <?php if ($existing_submission): ?>
                        <div class="card-body">
                            <?php
                            $status_class = '';
                            $status_text = '';
                            $status_icon = '';
                            
                            switch ($existing_submission['status']) {
                                case 'pending':
                                    $status_class = 'status-pending';
                                    $status_text = 'En attente de correction';
                                    $status_icon = 'fas fa-clock';
                                    break;
                                case 'reviewed':
                                    $status_class = 'status-reviewed';
                                    $status_text = 'Exercice corrigé';
                                    $status_icon = 'fas fa-eye';
                                    break;
                                case 'completed':
                                    $status_class = 'status-completed';
                                    $status_text = 'Exercice terminé';
                                    $status_icon = 'fas fa-check';
                                    break;
                            }
                            ?>
                            <div class="submission-status <?php echo $status_class; ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h6 class="mb-1">
                                            <i class="<?php echo $status_icon; ?> me-2"></i>
                                            <?php echo $status_text; ?>
                                        </h6>
                                        <small>
                                            Soumis le: <?php echo date('d/m/Y à H:i', strtotime($existing_submission['submitted_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="col-md-4 text-md-end">
                                        <div class="d-flex gap-2 justify-content-md-end">
                                            <?php if ($existing_submission['file_path'] && file_exists(__DIR__ . '/uploads/' . $existing_submission['file_path'])): ?>
                                                <a href="uploads/<?php echo htmlspecialchars($existing_submission['file_path']); ?>" 
                                                   target="_blank" 
                                                   class="btn btn-outline-secondary btn-sm">
                                                    <i class="fas fa-download me-1"></i>
                                                    Voir ma soumission
                                                </a>
                                            <?php endif; ?>
                                            <a href="exercise-chat.php?submission_id=<?php echo $existing_submission['id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-comments me-1"></i>
                                                Discussion
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <h5 class="mt-3 mb-3">
                                <i class="fas fa-redo me-2"></i>
                                Soumettre une nouvelle version
                            </h5>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Submission Form -->
        <div class="row">
            <div class="col-12">
                <div class="card submission-card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data" id="submissionForm">
                            <div class="mb-4">
                                <label for="submission_file" class="form-label fw-bold">
                                    <i class="fas fa-file me-2"></i>
                                    Sélectionner votre fichier de soumission
                                </label>
                                <div class="drag-drop-area" id="dragDropArea">
                                    <input type="file" 
                                           name="submission_file" 
                                           id="submission_file" 
                                           accept=".pdf,.doc,.docx,.txt,.rtf,.jpg,.jpeg,.png,.gif,.bmp,.webp,.svg" 
                                           required>
                                    <div id="dragDropContent">
                                        <div class="mb-3">
                                            <i class="fas fa-cloud-upload-alt display-4 text-primary"></i>
                                        </div>
                                        <h4 class="text-dark mb-2">
                                            <i class="fas fa-mouse-pointer me-2"></i>
                                            Glissez et déposez votre fichier ici
                                        </h4>
                                        <p class="text-muted mb-3">ou cliquez pour sélectionner un fichier</p>
                                        
                                        <!-- File Type Categories -->
                                        <div class="row text-center mb-3">
                                            <div class="col-md-4 mb-2">
                                                <div class="file-type-category p-2">
                                                    <i class="fas fa-file-pdf fa-2x text-danger mb-1"></i>
                                                    <div><small class="fw-bold text-dark">Documents</small></div>
                                                    <small class="text-muted">PDF, DOC, DOCX, TXT, RTF</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <div class="file-type-category p-2">
                                                    <i class="fas fa-image fa-2x text-success mb-1"></i>
                                                    <div><small class="fw-bold text-dark">Images</small></div>
                                                    <small class="text-muted">JPG, PNG, GIF, SVG, BMP</small>
                                                </div>
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <div class="file-type-category p-2">
                                                    <i class="fas fa-photo-video fa-2x text-info mb-1"></i>
                                                    <div><small class="fw-bold text-dark">Formats Web</small></div>
                                                    <small class="text-muted">WebP, SVG</small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="upload-limits text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1 text-primary"></i>
                                                Taille maximale: <strong>10 MB</strong> • 
                                                Tous formats acceptés
                                            </small>
                                        </div>
                                    </div>
                                    <div id="fileSelectedContent" style="display: none;">
                                        <div class="mb-3">
                                            <i class="fas fa-file-check display-4 text-success"></i>
                                        </div>
                                        <h5 class="text-success mb-2" id="selectedFileName">Fichier sélectionné</h5>
                                        <p class="text-muted mb-0" id="selectedFileSize"></p>
                                        <small class="text-muted">Cliquez pour changer de fichier</small>
                                    </div>
                                </div>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Assurez-vous que votre fichier contient toutes les réponses demandées.
                                </div>
                            </div>

                            <div class="text-center">
                                <button type="submit" class="btn btn-submit-exercise btn-lg" id="submitBtn">
                                    <i class="fas fa-upload me-2"></i>
                                    <?php echo $existing_submission ? 'Mettre à jour la soumission' : 'Soumettre l\'exercice'; ?>
                                </button>
                                <div class="mt-3">
                                    <a href="exercises.php?module_id=<?php echo $exercise['module_id']; ?>" 
                                       class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-1"></i>
                                        Annuler
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- No Exercise Found -->
        <div class="row">
            <div class="col-12">
                <div class="card submission-card">
                    <div class="card-body text-center py-5">
                        <div class="mb-4">
                            <div class="display-1 text-muted">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                        <h3 class="text-muted mb-3">Exercice non trouvé</h3>
                        <p class="text-muted mb-4">
                            L'exercice demandé n'existe pas ou vous n'y avez pas accès.
                        </p>
                        <a href="subjects.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour aux matières
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dragDropArea = document.getElementById('dragDropArea');
    const fileInput = document.getElementById('submission_file');
    const dragDropContent = document.getElementById('dragDropContent');
    const fileSelectedContent = document.getElementById('fileSelectedContent');
    const selectedFileName = document.getElementById('selectedFileName');
    const selectedFileSize = document.getElementById('selectedFileSize');
    const submitBtn = document.getElementById('submitBtn');
    
    // Prevent default drag behaviors
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dragDropArea.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false);
    });
    
    // Highlight drop area when item is dragged over it
    ['dragenter', 'dragover'].forEach(eventName => {
        dragDropArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dragDropArea.addEventListener(eventName, unhighlight, false);
    });
    
    // Handle dropped files
    dragDropArea.addEventListener('drop', handleDrop, false);
    
    // Handle file input change
    fileInput.addEventListener('change', function(e) {
        handleFiles(e.target.files);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    function highlight() {
        dragDropArea.classList.add('dragover');
    }
    
    function unhighlight() {
        dragDropArea.classList.remove('dragover');
    }
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        fileInput.files = files;
        handleFiles(files);
    }
    
    function handleFiles(files) {
        if (files.length > 0) {
            const file = files[0];
            
            // Validate file size
            const maxSize = <?php echo MAX_FILE_SIZE; ?>;
            if (file.size > maxSize) {
                alert('Fichier trop volumineux. Taille maximum: ' + (maxSize / 1048576) + 'MB');
                return;
            }
            
            // Validate file type
            const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/jpg', 'image/png'];
            if (!allowedTypes.includes(file.type)) {
                alert('Type de fichier non autorisé. Formats acceptés: PDF, Word, Images (JPG, PNG)');
                return;
            }
            
            // Show selected file
            selectedFileName.textContent = file.name;
            selectedFileSize.textContent = formatFileSize(file.size);
            
            dragDropArea.classList.add('file-selected');
            dragDropContent.style.display = 'none';
            fileSelectedContent.style.display = 'block';
            
            submitBtn.disabled = false;
        }
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Form submission
    document.getElementById('submissionForm').addEventListener('submit', function(e) {
        if (!fileInput.files || fileInput.files.length === 0) {
            e.preventDefault();
            alert('Veuillez sélectionner un fichier à soumettre.');
            return;
        }
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Soumission en cours...';
        submitBtn.disabled = true;
    });
});
</script>

<?php
// Include footer
require_once 'includes/footer.php';
?>