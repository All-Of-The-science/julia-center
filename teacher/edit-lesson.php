<?php
/**
 * Lesson Edit Form
 * Phase 8E: Lesson Edit Form
 * This page provides the form interface for teachers to edit existing lessons
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require teacher authentication
requireTeacher();

// Include database connection
require_once '../db_connect.php';

// Include upload helpers
require_once '../includes/upload_helpers.php';

// Get teacher information
$teacher_id = getUserId();
$teacher_name = getUsername();

// Initialize variables
$lesson = null;
$modules = [];
$error_message = '';
$success_message = '';
$lesson_id = null;

// Get lesson ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $error_message = "ID de leçon invalide.";
} else {
    $lesson_id = (int)$_GET['id'];
}

// Fetch the lesson to edit
if ($lesson_id) {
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
                    g.name as grade_name
                FROM lessons l
                JOIN modules m ON l.module_id = m.id
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                JOIN teacher_subjects ts ON s.id = ts.subject_id
                WHERE l.id = ? AND l.teacher_id = ? AND ts.teacher_id = ?
            ");
            
            $stmt->execute([$lesson_id, $teacher_id, $teacher_id]);
            $lesson = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$lesson) {
                $error_message = "Leçon non trouvée ou vous n'avez pas l'autorisation de la modifier.";
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération de la leçon.";
        error_log("Error fetching lesson for editing: " . $e->getMessage());
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lesson) {
    // Validate form data
    if (!isset($_POST['module_id']) || !is_numeric($_POST['module_id'])) {
        $error_message = "Veuillez sélectionner un module valide.";
    } elseif (empty(trim($_POST['title']))) {
        $error_message = "Le titre de la leçon est requis.";
    } else {
        // Get form data
        $new_module_id = (int)$_POST['module_id'];
        $new_title = trim($_POST['title']);
        $new_video_url = !empty(trim($_POST['video_url'])) ? trim($_POST['video_url']) : null;
        
        // Check if at least video OR PDF is provided (considering existing PDF)
        $has_video = !empty($new_video_url);
        $has_new_pdf = isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE;
        $has_existing_pdf = !empty($lesson['pdf_path']);
        
        if (!$has_video && !$has_new_pdf && !$has_existing_pdf) {
            $error_message = "Vous devez fournir au moins une vidéo OU un fichier PDF pour cette leçon.";
        } else {
            try {
                $pdo = getDBConnection();
                
                if (!$pdo) {
                    throw new Exception("Erreur de connexion à la base de données.");
                }
                
                // Verify the new module belongs to this teacher (if module changed)
                if ($new_module_id !== $lesson['module_id']) {
                    $stmt = $pdo->prepare("
                        SELECT m.id, m.name as module_name, s.name as subject_name
                        FROM modules m
                        JOIN subjects s ON m.subject_id = s.id
                        JOIN teacher_subjects ts ON s.id = ts.subject_id
                        WHERE m.id = ? AND ts.teacher_id = ?
                    ");
                    $stmt->execute([$new_module_id, $teacher_id]);
                    $new_module = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$new_module) {
                        throw new Exception("Le module sélectionné ne vous est pas assigné.");
                    }
                }
                
                // Handle PDF file upload if provided
                $new_pdf_path = $lesson['pdf_path']; // Keep existing by default
                if ($has_new_pdf) {
                    $upload_dir = '../uploads/lessons';
                    
                    // Check if upload directory exists and is writable
                    $permission_check = checkUploadPermissions($upload_dir);
                    if (!$permission_check['writable']) {
                        throw new Exception("Erreur de configuration du système de fichiers: " . $permission_check['message']);
                    }
                    
                    // Upload the new PDF file
                    $upload_result = uploadFile($_FILES['pdf_file'], $upload_dir, 'lesson');
                    
                    if (!$upload_result['success']) {
                        throw new Exception("Erreur lors de l'upload du PDF: " . $upload_result['message']);
                    }
                    
                    $new_pdf_path = 'uploads/lessons/' . $upload_result['filename'];
                    
                    // Delete old PDF file if it exists
                    if ($lesson['pdf_path']) {
                        $old_pdf_path = '../' . $lesson['pdf_path'];
                        if (file_exists($old_pdf_path)) {
                            unlink($old_pdf_path);
                        }
                    }
                }
                
                // Validate video URL format if provided
                if ($has_video) {
                    // Basic URL validation
                    if (!filter_var($new_video_url, FILTER_VALIDATE_URL)) {
                        throw new Exception("L'URL de la vidéo n'est pas valide.");
                    }
                    
                    // Check if it's a supported video platform (YouTube, Vimeo, Cloudflare R2)
                    $supported_platforms = ['youtube.com', 'youtu.be', 'vimeo.com'];
                    $url_host = parse_url($new_video_url, PHP_URL_HOST);
                    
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
                            preg_match('/\.(mp4|webm|ogg|avi|mov)$/i', $new_video_url)) {
                            $is_supported = true;
                        }
                    }
                    
                    if (!$is_supported) {
                        throw new Exception("Seules les vidéos YouTube, Vimeo et Cloudflare R2 sont supportées.");
                    }
                }
                
                // Update the lesson in database
                $stmt = $pdo->prepare("
                    UPDATE lessons 
                    SET module_id = ?, title = ?, video_url = ?, pdf_path = ?
                    WHERE id = ? AND teacher_id = ?
                ");
                
                $result = $stmt->execute([
                    $new_module_id,
                    $new_title,
                    $new_video_url,
                    $new_pdf_path,
                    $lesson_id,
                    $teacher_id
                ]);
                
                if ($result) {
                    $success_message = "Leçon modifiée avec succès! Titre: \"" . htmlspecialchars($new_title) . "\".";
                    
                    // Update lesson data for display
                    $lesson['title'] = $new_title;
                    $lesson['video_url'] = $new_video_url;
                    $lesson['pdf_path'] = $new_pdf_path;
                    $lesson['module_id'] = $new_module_id;
                    
                    // Clear form POST data
                    $_POST = [];
                } else {
                    throw new Exception("Erreur lors de la modification de la leçon.");
                }
                
            } catch (Exception $e) {
                $error_message = $e->getMessage();
                
                // If new PDF was uploaded but database update failed, clean up the file
                if (isset($new_pdf_path) && $new_pdf_path !== $lesson['pdf_path']) {
                    $cleanup_path = '../' . $new_pdf_path;
                    if (file_exists($cleanup_path)) {
                        unlink($cleanup_path);
                    }
                }
                
                error_log("Lesson edit error for teacher $teacher_id: " . $e->getMessage());
            }
        }
    }
}

// Fetch modules for subjects assigned to this teacher (for the dropdown)
if ($lesson) {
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
            
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des modules.";
        error_log("Error fetching modules for lesson editing: " . $e->getMessage());
    }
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
                            <i class="fas fa-edit me-3"></i>
                            Modifier la Leçon
                        </h1>
                        <p class="mb-0 opacity-75">
                            Modifiez le contenu pédagogique de votre leçon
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
                        <a href="my-lessons.php" class="text-decoration-none">
                            <i class="fas fa-list-alt me-1"></i>Mes Leçons
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-edit me-1"></i>Modifier Leçon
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

    <?php if (!$lesson): ?>
        <!-- Lesson Not Found -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-exclamation-triangle fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">Leçon non trouvée</h4>
                        <p class="text-muted mb-4">
                            La leçon demandée n'existe pas ou vous n'avez pas l'autorisation de la modifier.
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
        <!-- Current Lesson Info -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-info-circle me-2 text-primary"></i>
                            Leçon Actuelle
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h6 class="text-primary mb-2">
                                    <?php echo htmlspecialchars($lesson['grade_name'] . ' - ' . $lesson['subject_name']); ?>
                                </h6>
                                <h5 class="mb-2"><?php echo htmlspecialchars($lesson['title']); ?></h5>
                                <small class="text-muted">
                                    Module: <?php echo htmlspecialchars($lesson['module_name']); ?> | 
                                    Créée le: <?php echo date('d/m/Y H:i', strtotime($lesson['created_at'])); ?>
                                </small>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                                    <?php if ($lesson['video_url']): ?>
                                        <span class="badge bg-danger">
                                            <i class="fas fa-video me-1"></i>Vidéo
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($lesson['pdf_path']): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-file-pdf me-1"></i>PDF
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lesson Edit Form -->
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2 text-primary"></i>
                            Modifier les Informations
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
                                        $posted_module_id = $_POST['module_id'] ?? $lesson['module_id'];
                                        
                                        if ($module['id'] == $posted_module_id) {
                                            $is_selected = ' selected';
                                        }
                                    ?>
                                        <option value="<?php echo htmlspecialchars($module['id']); ?>"<?php echo $is_selected; ?>>
                                            Module <?php echo htmlspecialchars($module['order_num']); ?>: <?php echo htmlspecialchars($module['module_name']); ?>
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
                                       value="<?php echo htmlspecialchars($_POST['title'] ?? $lesson['title']); ?>"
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
                                       value="<?php echo htmlspecialchars($_POST['video_url'] ?? $lesson['video_url'] ?? ''); ?>"
                                       placeholder="https://www.youtube.com/watch?v=..., https://vimeo.com/..., ou https://your-r2-bucket.r2.dev/video.mp4">
                                <div class="invalid-feedback">
                                    Veuillez saisir une URL valide (YouTube, Vimeo, Cloudflare R2, etc.).
                                </div>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Collez le lien de votre vidéo hébergée (YouTube, Vimeo, etc.) - Optionnel
                                </small>
                            </div>

                            <!-- PDF Upload -->
                            <div class="mb-4">
                                <label for="pdf_file" class="form-label fw-bold">
                                    <i class="fas fa-file-pdf me-2 text-warning"></i>
                                    Fichier PDF de Support
                                </label>
                                <?php if ($lesson['pdf_path']): ?>
                                    <div class="alert alert-info mb-2">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Fichier actuel:</strong> 
                                        <a href="../<?php echo htmlspecialchars($lesson['pdf_path']); ?>" 
                                           target="_blank" class="alert-link">
                                            Voir le PDF actuel
                                        </a>
                                        <br><small>Sélectionnez un nouveau fichier pour le remplacer, ou laissez vide pour conserver l'actuel.</small>
                                    </div>
                                <?php endif; ?>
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
                                    <?php if ($lesson['pdf_path']): ?>
                                        Sélectionnez un nouveau PDF pour remplacer l'actuel (max 10MB) - Optionnel
                                    <?php else: ?>
                                        Ajoutez un support PDF pour accompagner votre leçon (max 10MB) - Optionnel
                                    <?php endif; ?>
                                </small>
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
                                            <li>Les vidéos doivent être hébergées sur YouTube ou Vimeo</li>
                                            <li>Les fichiers PDF ne doivent pas dépasser 10MB</li>
                                            <li>Utilisez des titres clairs et descriptifs</li>
                                        </ul>
                                    </div>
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
                                    <button type="button" class="btn btn-outline-info btn-lg w-100" 
                                            onclick="resetForm()">
                                        <i class="fas fa-undo me-2"></i>
                                        Réinitialiser
                                    </button>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <button type="submit" class="btn btn-success btn-lg w-100" id="submitBtn">
                                        <i class="fas fa-save me-2"></i>
                                        Sauvegarder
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
                                <button class="btn btn-outline-primary w-100" onclick="location.href='my-lessons.php'">
                                    <i class="fas fa-list-alt me-2"></i>
                                    Mes Leçons
                                </button>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button class="btn btn-outline-success w-100" onclick="location.href='add-lesson.php'">
                                    <i class="fas fa-plus me-2"></i>
                                    Nouvelle Leçon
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
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('lessonForm');
    const submitBtn = document.getElementById('submitBtn');
    const pdfInput = document.getElementById('pdf_file');
    const videoInput = document.getElementById('video_url');
    const titleInput = document.getElementById('title');
    
    // Store original values for reset functionality
    const originalValues = {
        module_id: document.getElementById('module_id').value,
        title: titleInput.value,
        video_url: videoInput.value
    };
    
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
    
    // Form submission validation
    form.addEventListener('submit', function(e) {
        const videoUrl = videoInput.value.trim();
        const pdfFile = pdfInput.files[0];
        const hasExistingPdf = <?php echo $lesson && $lesson['pdf_path'] ? 'true' : 'false'; ?>;
        
        // Check if at least video OR PDF is provided (considering existing PDF)
        if (!videoUrl && !pdfFile && !hasExistingPdf) {
            e.preventDefault();
            
            // Show custom validation message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-warning alert-dismissible fade show';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Attention:</strong> Vous devez fournir au moins une vidéo OU un fichier PDF pour cette leçon.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            form.insertBefore(alertDiv, form.firstChild);
            alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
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
    
    // Character counter for title
    function addCharacterCounter(input, maxLength) {
        const counterDiv = document.createElement('div');
        counterDiv.className = 'text-end text-muted small mt-1';
        counterDiv.innerHTML = `<span class="char-count">${input.value.length}</span>/${maxLength} caractères`;
        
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
});

// Reset form function
function resetForm() {
    if (confirm('Êtes-vous sûr de vouloir réinitialiser le formulaire ? Toutes les modifications non sauvegardées seront perdues.')) {
        // Reset to original values
        document.getElementById('module_id').value = <?php echo json_encode($lesson['module_id'] ?? ''); ?>;
        document.getElementById('title').value = <?php echo json_encode($lesson['title'] ?? ''); ?>;
        document.getElementById('video_url').value = <?php echo json_encode($lesson['video_url'] ?? ''); ?>;
        document.getElementById('pdf_file').value = '';
        
        // Clear validation states
        document.getElementById('lessonForm').classList.remove('was-validated');
        const invalidElements = document.querySelectorAll('.is-invalid');
        invalidElements.forEach(el => el.classList.remove('is-invalid'));
        
        // Update character counter
        const titleInput = document.getElementById('title');
        const counter = titleInput.parentNode.querySelector('.char-count');
        if (counter) {
            counter.textContent = titleInput.value.length;
            counter.parentNode.classList.remove('text-warning');
        }
    }
}
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>
