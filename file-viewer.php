<?php
/**
 * Universal File Viewer
 * Displays files (PDFs, images, documents) in the browser for both students and teachers
 * Supports: PDF, Images (JPG, PNG, GIF), Word docs (via Google Viewer), etc.
 */

// CRITICAL FIX: Include session initialization FIRST
require_once 'session_init.php';

require_once 'auth.php';
require_once 'db_connect.php';

// Require user to be logged in
requireLogin();

$user_role = getUserRole();
$user_id = getUserId();
$error_message = '';
$file_info = [];

// Get file parameters
$file_type = $_GET['type'] ?? '';
$file_id = $_GET['id'] ?? '';
$file_path = $_GET['path'] ?? '';

// Validate parameters
if (empty($file_type) || empty($file_id)) {
    $error_message = "Paramètres de fichier invalides.";
}

// Verify file access permissions and get file information
if (empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if (!$pdo) {
            $error_message = "Erreur de connexion à la base de données.";
        } else {
            switch ($file_type) {
                case 'exercise':
                    // Exercise file - verify student has access to module
                    $stmt = $pdo->prepare("
                        SELECT 
                            e.id,
                            e.title,
                            e.pdf_path,
                            e.module_id,
                            m.name as module_name,
                            s.name as subject_name,
                            s.grade_id,
                            s.premium_required,
                            u.username as teacher_name
                        FROM exercises e
                        JOIN modules m ON e.module_id = m.id
                        JOIN subjects s ON m.subject_id = s.id
                        LEFT JOIN users u ON e.teacher_id = u.id
                        WHERE e.id = ?
                    ");
                    $stmt->execute([$file_id]);
                    $exercise = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$exercise) {
                        $error_message = "Exercice non trouvé.";
                    } elseif ($user_role === 'student' && $exercise['grade_id'] != getUserGrade()) {
                        $error_message = "Vous n'avez pas accès à cet exercice.";
                    } elseif ($user_role === 'student' && $exercise['premium_required'] && !isPremium()) {
                        $error_message = "Cet exercice nécessite un abonnement Premium.";
                    } else {
                        // Handle both old and new path formats
                        $pdf_path = $exercise['pdf_path'];
                        if (strpos($pdf_path, 'uploads/exercises/') === 0) {
                            // Path already includes full directory
                            $file_path = $pdf_path;
                        } else {
                            // Old format, just filename - add directory
                            $file_path = 'uploads/exercises/' . $pdf_path;
                        }
                        
                        $file_info = [
                            'title' => 'Exercice: ' . $exercise['title'],
                            'subtitle' => $exercise['subject_name'] . ' - ' . $exercise['module_name'],
                            'teacher' => $exercise['teacher_name'],
                            'path' => $file_path,
                            'filename' => basename($pdf_path)
                        ];
                    }
                    break;
                    
                case 'submission':
                    // Submission file - verify access (student owns it or teacher can review it)
                    $stmt = $pdo->prepare("
                        SELECT 
                            es.id,
                            es.file_path,
                            es.status,
                            es.submitted_at,
                            e.title as exercise_title,
                            e.module_id,
                            m.name as module_name,
                            s.name as subject_name,
                            s.grade_id,
                            u.username as student_name,
                            ts.teacher_id
                        FROM exercise_submissions es
                        JOIN exercises e ON es.exercise_id = e.id
                        JOIN modules m ON e.module_id = m.id
                        JOIN subjects s ON m.subject_id = s.id
                        JOIN users u ON es.user_id = u.id
                        LEFT JOIN teacher_subjects ts ON s.id = ts.subject_id
                        WHERE es.id = ?
                    ");
                    $stmt->execute([$file_id]);
                    $submission = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$submission) {
                        $error_message = "Soumission non trouvée.";
                    } else {
                        $can_access = false;
                        
                        // Check access permissions
                        if ($user_role === 'student') {
                            // Students can only view their own submissions
                            $stmt = $pdo->prepare("SELECT user_id FROM exercise_submissions WHERE id = ?");
                            $stmt->execute([$file_id]);
                            $owner_id = $stmt->fetchColumn();
                            $can_access = ($owner_id == $user_id);
                        } elseif ($user_role === 'teacher') {
                            // Teachers can view submissions for their subjects
                            $stmt = $pdo->prepare("
                                SELECT COUNT(*) FROM exercise_submissions es
                                JOIN exercises e ON es.exercise_id = e.id
                                JOIN modules m ON e.module_id = m.id
                                JOIN teacher_subjects ts ON m.subject_id = ts.subject_id
                                WHERE es.id = ? AND ts.teacher_id = ?
                            ");
                            $stmt->execute([$file_id, $user_id]);
                            $can_access = $stmt->fetchColumn() > 0;
                        }
                        
                        if (!$can_access) {
                            $error_message = "Vous n'avez pas l'autorisation de voir ce fichier.";
                        } else {
                            // Handle both old and new submission path formats
                            $file_path = $submission['file_path'];
                            if (strpos($file_path, 'submissions/') === 0) {
                                // Path already includes directory
                                $full_path = 'uploads/' . $file_path;
                            } elseif (strpos($file_path, 'uploads/submissions/') === 0) {
                                // Path includes full uploads directory
                                $full_path = $file_path;
                            } else {
                                // Old format, just filename - add directory
                                $full_path = 'uploads/submissions/' . $file_path;
                            }
                            
                            $file_info = [
                                'title' => 'Soumission: ' . $submission['exercise_title'],
                                'subtitle' => $submission['subject_name'] . ' - ' . $submission['module_name'],
                                'student' => $submission['student_name'],
                                'submitted_at' => $submission['submitted_at'],
                                'status' => $submission['status'],
                                'path' => $full_path,
                                'filename' => basename($file_path)
                            ];
                        }
                    }
                    break;
                    
                default:
                    $error_message = "Type de fichier non supporté.";
            }
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la vérification des permissions.";
        error_log("Error in file-viewer.php: " . $e->getMessage());
    }
}

// Check if file exists
if (empty($error_message) && !empty($file_info['path'])) {
    $full_path = __DIR__ . '/' . $file_info['path'];
    if (!file_exists($full_path)) {
        $error_message = "Le fichier demandé n'existe pas.";
    } else {
        // Get file extension and MIME type
        $extension = strtolower(pathinfo($file_info['filename'], PATHINFO_EXTENSION));
        $file_info['extension'] = $extension;
        $file_info['size'] = filesize($full_path);
        
        // Determine file type for display
        if (in_array($extension, ['pdf'])) {
            $file_info['display_type'] = 'pdf';
        } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'])) {
            $file_info['display_type'] = 'image';
        } elseif (in_array($extension, ['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'])) {
            $file_info['display_type'] = 'office';
        } elseif (in_array($extension, ['txt', 'rtf'])) {
            $file_info['display_type'] = 'text';
        } else {
            $file_info['display_type'] = 'download';
        }
    }
}

require_once 'includes/header.php';
?>

<style>
    .file-viewer-container {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 15px;
        padding: 2rem;
        color: white;
        margin-bottom: 2rem;
    }
    
    .file-display-area {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        min-height: 600px;
    }
    
    .file-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 1.5rem;
        border-bottom: 1px solid #dee2e6;
    }
    
    .file-content {
        padding: 0;
        position: relative;
    }
    
    .pdf-viewer {
        width: 100%;
        height: 800px;
        border: none;
    }
    
    .image-viewer {
        text-align: center;
        padding: 2rem;
    }
    
    .image-viewer img {
        max-width: 100%;
        max-height: 700px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .office-viewer {
        text-align: center;
        padding: 3rem;
    }
    
    .download-area {
        text-align: center;
        padding: 4rem 2rem;
        color: #6c757d;
    }
    
    .file-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
        color: #667eea;
    }
    
    .btn-download {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        border: none;
        color: white;
        padding: 0.8rem 2rem;
        border-radius: 25px;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-download:hover {
        background: linear-gradient(135deg, #218838 0%, #1da085 100%);
        color: white;
        transform: translateY(-2px);
    }
    
    .btn-back {
        background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
        border: none;
        color: white;
        padding: 0.6rem 1.5rem;
        border-radius: 20px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    
    .btn-back:hover {
        background: linear-gradient(135deg, #5a6268 0%, #343a40 100%);
        color: white;
        transform: translateY(-1px);
    }
    
    .status-badge {
        font-size: 0.8rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 600;
    }
    
    .status-pending { background: #ffc107; color: #856404; }
    .status-reviewed { background: #17a2b8; color: #0c5460; }
    .status-completed { background: #28a745; color: #155724; }
</style>

<main class="container-fluid py-4">
    <?php if (!empty($error_message)): ?>
        <!-- Error State -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-danger mb-4">
                            <i class="fas fa-exclamation-triangle fa-4x"></i>
                        </div>
                        <h3 class="text-muted mb-3">Erreur d'accès au fichier</h3>
                        <p class="text-muted mb-4"><?php echo htmlspecialchars($error_message); ?></p>
                        <button onclick="history.back()" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Retour
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- File Viewer -->
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="file-viewer-container">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="mb-2">
                                <i class="fas fa-file-alt me-3"></i>
                                <?php echo htmlspecialchars($file_info['title']); ?>
                            </h2>
                            <p class="mb-0 opacity-75">
                                <?php echo htmlspecialchars($file_info['subtitle']); ?>
                            </p>
                            <?php if (isset($file_info['teacher'])): ?>
                                <small class="opacity-50">Enseignant: <?php echo htmlspecialchars($file_info['teacher']); ?></small>
                            <?php endif; ?>
                            <?php if (isset($file_info['student'])): ?>
                                <small class="opacity-50">
                                    Étudiant: <?php echo htmlspecialchars($file_info['student']); ?>
                                    <?php if (isset($file_info['submitted_at'])): ?>
                                        • Soumis le: <?php echo date('d/m/Y à H:i', strtotime($file_info['submitted_at'])); ?>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <?php if (isset($file_info['status'])): ?>
                                <span class="status-badge status-<?php echo $file_info['status']; ?> mb-2 d-block">
                                    <?php
                                    switch($file_info['status']) {
                                        case 'pending': echo 'En attente'; break;
                                        case 'reviewed': echo 'Révisé'; break;
                                        case 'completed': echo 'Terminé'; break;
                                        default: echo 'Soumis';
                                    }
                                    ?>
                                </span>
                            <?php endif; ?>
                            <div class="d-flex gap-2 justify-content-md-end">
                                <?php if ($file_type === 'exercise' && $user_role === 'student'): ?>
                                    <a href="submit-exercise.php?exercise_id=<?php echo $file_id; ?>" class="btn btn-download">
                                        <i class="fas fa-upload me-2"></i>Soumettre
                                    </a>
                                <?php endif; ?>
                                <button onclick="history.back()" class="btn btn-back">
                                    <i class="fas fa-arrow-left me-2"></i>Retour
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- File Display -->
                <div class="file-display-area">
                    <div class="file-header">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-1 text-dark">
                                    <i class="fas fa-file me-2 text-primary"></i>
                                    <?php echo htmlspecialchars($file_info['filename']); ?>
                                </h5>
                                <small class="text-muted">
                                    Taille: <?php echo number_format($file_info['size'] / 1024, 1); ?> KB • 
                                    Type: <?php echo strtoupper($file_info['extension']); ?>
                                </small>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <a href="<?php echo $file_info['path']; ?>" 
                                   download="<?php echo $file_info['filename']; ?>" 
                                   class="btn btn-download btn-sm">
                                    <i class="fas fa-download me-2"></i>Télécharger
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="file-content">
                        <?php if ($file_info['display_type'] === 'pdf'): ?>
                            <iframe src="<?php echo $file_info['path']; ?>#toolbar=1&navpanes=0&scrollbar=1" 
                                    class="pdf-viewer"
                                    title="PDF Viewer">
                                <p>Votre navigateur ne supporte pas l'affichage des PDF. 
                                   <a href="<?php echo $file_info['path']; ?>">Cliquez ici pour télécharger le fichier</a>.</p>
                            </iframe>
                            
                        <?php elseif ($file_info['display_type'] === 'image'): ?>
                            <div class="image-viewer">
                                <img src="<?php echo $file_info['path']; ?>" 
                                     alt="<?php echo htmlspecialchars($file_info['filename']); ?>"
                                     loading="lazy">
                            </div>
                            
                        <?php elseif ($file_info['display_type'] === 'office'): ?>
                            <div class="office-viewer">
                                <div class="file-icon">
                                    <i class="fas fa-file-word text-primary"></i>
                                </div>
                                <h4 class="text-muted mb-3">Document Office</h4>
                                <p class="text-muted mb-4">
                                    Ce fichier peut être ouvert avec Microsoft Office ou Google Docs.
                                </p>
                                <div class="d-flex gap-3 justify-content-center flex-wrap">
                                    <a href="https://view.officeapps.live.com/op/embed.aspx?src=<?php echo urlencode(($_SERVER['HTTPS'] ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/' . ltrim($file_info['path'], '/')); ?>" 
                                       target="_blank" 
                                       class="btn btn-primary">
                                        <i class="fas fa-external-link-alt me-2"></i>Ouvrir avec Office Online
                                    </a>
                                    <a href="<?php echo $file_info['path']; ?>" 
                                       download="<?php echo $file_info['filename']; ?>" 
                                       class="btn btn-download">
                                        <i class="fas fa-download me-2"></i>Télécharger
                                    </a>
                                </div>
                            </div>
                            
                        <?php else: ?>
                            <div class="download-area">
                                <div class="file-icon">
                                    <i class="fas fa-file"></i>
                                </div>
                                <h4 class="mb-3">Fichier à télécharger</h4>
                                <p class="mb-4">
                                    Ce type de fichier ne peut pas être affiché dans le navigateur.
                                </p>
                                <a href="<?php echo $file_info['path']; ?>" 
                                   download="<?php echo $file_info['filename']; ?>" 
                                   class="btn btn-download btn-lg">
                                    <i class="fas fa-download me-2"></i>Télécharger le fichier
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once 'includes/footer.php'; ?>