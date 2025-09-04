<?php
/**
 * Exercise Creation Form with PDF Upload
 * Phase 10A: Exercise Creation Form (Updated)
 * This page provides a form for teachers to create new exercises with PDF upload
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

// Include authentication helpers
require_once '../auth.php';

// Require teacher authentication
requireTeacher();

// Get teacher information
$teacher_id = getUserId();
$teacher_name = getUsername();

// Initialize variables
$error_message = '';
$success_message = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_once '../db_connect.php';
        require_once '../includes/upload_helpers.php';
        
        $pdo = getDBConnection();
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }

        // Validate form data
        if (empty(trim($_POST['module_id'])) || !is_numeric($_POST['module_id'])) {
            throw new Exception("Veuillez sélectionner un module valide.");
        }

        if (empty(trim($_POST['title']))) {
            throw new Exception("Le titre de l'exercice est obligatoire.");
        }


        // Check if PDF file was uploaded
        if (!isset($_FILES['exercise_pdf']) || $_FILES['exercise_pdf']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new Exception("Veuillez sélectionner un fichier PDF pour l'exercice.");
        }

        $module_id = (int)$_POST['module_id'];
        $title = trim($_POST['title']);
        // No description or due_date needed with PDF approach

        // Validate that module belongs to this teacher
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
            throw new Exception("Module non trouvé ou non autorisé.");
        }

        // Handle PDF upload
        $upload_dir = __DIR__ . '/../uploads/exercises';
        $upload_result = uploadFile($_FILES['exercise_pdf'], $upload_dir, 'exercise');

        if (!$upload_result['success']) {
            throw new Exception("Erreur lors du téléchargement du PDF: " . $upload_result['message']);
        }

        // Store relative path for database
        $pdf_relative_path = 'uploads/exercises/' . $upload_result['filename'];

        // Start database transaction
        $pdo->beginTransaction();

        try {
            // Insert exercise
            $stmt = $pdo->prepare("
                INSERT INTO exercises (module_id, title, pdf_path, teacher_id) 
                VALUES (?, ?, ?, ?)
            ");
            $result = $stmt->execute([$module_id, $title, $pdf_relative_path, $teacher_id]);

            if (!$result) {
                throw new Exception("Erreur lors de la création de l'exercice.");
            }

            $exercise_id = $pdo->lastInsertId();

            // Commit transaction
            $pdo->commit();

            $success_message = "Exercice \"" . htmlspecialchars($title) . "\" créé avec succès! Le fichier PDF a été téléchargé et l'exercice est maintenant disponible pour vos étudiants.";
            
            // Clear form data on success
            $_POST = [];

            error_log("Exercise created successfully: Exercise ID $exercise_id for module $module_id by teacher $teacher_id");

        } catch (Exception $e) {
            $pdo->rollback();
            
            // Delete uploaded file if database insertion failed
            if (isset($upload_result['path']) && file_exists($upload_result['path'])) {
                unlink($upload_result['path']);
            }
            
            throw $e;
        }

    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Exercise creation error for teacher $teacher_id: " . $e->getMessage());
    }
}

// Get pre-selected module from URL if provided
$preselected_module_id = null;
if (isset($_GET['module_id']) && is_numeric($_GET['module_id'])) {
    $preselected_module_id = (int)$_GET['module_id'];
}

// Get teacher's assigned modules for dropdown
$modules = [];
try {
    if (!isset($pdo)) {
        require_once '../db_connect.php';
        $pdo = getDBConnection();
    }
    
    if ($pdo) {
        // Get modules from subjects assigned to this teacher
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id, m.name as module_name, s.name as subject_name, s.grade_id
            FROM modules m
            JOIN subjects s ON m.subject_id = s.id
            JOIN teacher_subjects ts ON s.id = ts.subject_id
            WHERE ts.teacher_id = ?
            ORDER BY s.name ASC, m.name ASC
        ");
        $stmt->execute([$teacher_id]);
        $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Verify that the pre-selected module belongs to this teacher
        if ($preselected_module_id) {
            $valid_module = false;
            foreach ($modules as $module) {
                if ($module['id'] == $preselected_module_id) {
                    $valid_module = true;
                    break;
                }
            }
            if (!$valid_module) {
                $preselected_module_id = null;
            }
        }
    }
} catch (PDOException $e) {
    if (empty($error_message)) {
        $error_message = "Erreur de connexion à la base de données: " . $e->getMessage();
    }
    error_log("Database error in add-exercise.php: " . $e->getMessage());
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
                            <i class="fas fa-file-pdf me-3"></i>
                            Créer un Nouvel Exercice
                        </h1>
                        <p class="mb-0 opacity-75">
                            Créez un exercice en téléchargeant un fichier PDF
                        </p>
                        <small class="opacity-50">
                            Seuls le titre et le PDF sont nécessaires - tout est dans le fichier
                        </small>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <a href="index.php" class="btn btn-outline-light">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour au Tableau de Bord
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Exercise Creation Form Card -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <i class="fas fa-file-upload me-2 text-primary"></i>
                        Formulaire de Création d'Exercice PDF
                    </h5>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error_message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success_message); ?>
                            <div class="mt-2">
                                <a href="add-exercise.php" class="btn btn-success btn-sm me-2">
                                    <i class="fas fa-plus me-1"></i>Créer un autre exercice
                                </a>
                                <a href="index.php" class="btn btn-outline-success btn-sm">
                                    <i class="fas fa-tachometer-alt me-1"></i>Tableau de bord
                                </a>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($modules)): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Aucun module disponible</strong><br>
                            Vous devez d'abord avoir des matières assignées avec des modules pour créer des exercices. 
                            Contactez l'administrateur si vous pensez que c'est une erreur.
                        </div>
                    <?php else: ?>
                        <form method="POST" action="add-exercise.php" enctype="multipart/form-data" novalidate>
                            <!-- Module Selection -->
                            <div class="mb-4">
                                <label for="module_id" class="form-label">
                                    <i class="fas fa-book me-2 text-primary"></i>
                                    Module <span class="text-danger">*</span>
                                </label>
                                <select class="form-select form-select-lg" id="module_id" name="module_id" required>
                                    <option value="">Sélectionnez un module...</option>
                                    <?php foreach ($modules as $module): ?>
                                        <option value="<?php echo $module['id']; ?>" 
                                                <?php 
                                                $selected = false;
                                                if (isset($_POST['module_id']) && $_POST['module_id'] == $module['id']) {
                                                    $selected = true;
                                                } elseif (!isset($_POST['module_id']) && $preselected_module_id == $module['id']) {
                                                    $selected = true;
                                                }
                                                echo $selected ? 'selected' : ''; 
                                                ?>>
                                            <?php echo htmlspecialchars($module['subject_name'] . ' - ' . $module['module_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">
                                    Veuillez sélectionner un module pour cet exercice.
                                </div>
                                <small class="form-text text-muted">
                                    Choisissez le module dans lequel vous souhaitez ajouter cet exercice
                                </small>
                            </div>

                            <!-- Exercise Title -->
                            <div class="mb-4">
                                <label for="title" class="form-label">
                                    <i class="fas fa-heading me-2 text-primary"></i>
                                    Titre de l'Exercice <span class="text-danger">*</span>
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg" 
                                       id="title" 
                                       name="title" 
                                       value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                                       placeholder="Ex: Exercice sur les fractions simples"
                                       maxlength="200"
                                       required>
                                <div class="invalid-feedback">
                                    Veuillez entrer un titre pour l'exercice (maximum 200 caractères).
                                </div>
                                <small class="form-text text-muted">
                                    Un titre clair et descriptif pour que les étudiants comprennent le sujet
                                </small>
                            </div>

                            <!-- PDF Upload -->
                            <div class="mb-4">
                                <label for="exercise_pdf" class="form-label">
                                    <i class="fas fa-file-pdf me-2 text-danger"></i>
                                    Fichier PDF de l'Exercice <span class="text-danger">*</span>
                                </label>
                                <div class="mb-2">
                                    <input type="file" 
                                           class="form-control form-control-lg" 
                                           id="exercise_pdf" 
                                           name="exercise_pdf" 
                                           accept=".pdf"
                                           required>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner un fichier PDF pour l'exercice.
                                    </div>
                                </div>
                                <div class="alert alert-info border-0" role="alert">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Instructions importantes:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Le fichier doit être au format PDF uniquement</li>
                                        <li>Taille maximale: 10 MB</li>
                                        <li>Le PDF sera affiché directement aux étudiants dans la page</li>
                                        <li>Incluez toutes les instructions dans le PDF</li>
                                        <li>Pas besoin de description séparée - tout est dans le fichier</li>
                                    </ul>
                                </div>
                            </div>


                            <!-- Action Buttons -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-times me-2"></i>
                                    Annuler
                                </a>
                                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                    <i class="fas fa-upload me-2"></i>
                                    Créer l'Exercice
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Side Information -->
        <div class="col-lg-4">
            <!-- Instructions Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-lightbulb me-2 text-warning"></i>
                        Conseils pour un Excellent Exercice PDF
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6 class="text-primary">
                            <i class="fas fa-check me-2"></i>
                            Contenu du PDF
                        </h6>
                        <ul class="list-unstyled ms-3">
                            <li class="mb-2">
                                <i class="fas fa-angle-right text-muted me-2"></i>
                                Instructions claires et détaillées
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-angle-right text-muted me-2"></i>
                                Exemples ou illustrations si nécessaire
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-angle-right text-muted me-2"></i>
                                Critères d'évaluation explicites
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-angle-right text-muted me-2"></i>
                                Format de soumission attendu
                            </li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-success">
                            <i class="fas fa-users me-2"></i>
                            Expérience Étudiant
                        </h6>
                        <p class="small text-muted mb-0">
                            Les étudiants verront le PDF intégré dans la page d'exercice avec la possibilité de le télécharger. 
                            Ils pourront ensuite soumettre leurs travaux et communiquer avec vous via le chat.
                        </p>
                    </div>
                </div>
            </div>

            <!-- PDF Requirements Card -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-file-pdf me-2 text-danger"></i>
                        Exigences Techniques
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="text-danger mb-2">
                                <i class="fas fa-file-pdf fa-2x"></i>
                            </div>
                            <h6 class="text-danger mb-1">Format</h6>
                            <small class="text-muted">PDF uniquement</small>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="text-warning mb-2">
                                <i class="fas fa-weight-hanging fa-2x"></i>
                            </div>
                            <h6 class="text-warning mb-1">Taille Max</h6>
                            <small class="text-muted">10 MB</small>
                        </div>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-shield-alt me-1 text-success"></i>
                            Tous les fichiers sont vérifiés et stockés de manière sécurisée
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
/* Teacher gradient */
.bg-gradient-teacher {
    background: linear-gradient(135deg, #2c5aa0 0%, #3d6bb3 100%);
}

/* Enhanced form styling */
.form-control:focus,
.form-select:focus {
    border-color: #2c5aa0;
    box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
}

/* File input styling */
input[type="file"] {
    padding: 12px;
}

input[type="file"]::-webkit-file-upload-button {
    background: #2c5aa0;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    margin-right: 10px;
    cursor: pointer;
    font-weight: 500;
}

input[type="file"]::-webkit-file-upload-button:hover {
    background: #1e3f73;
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

/* Enhanced button styling */
.btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Card enhancements */
.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid rgba(0,0,0,0.125);
    font-weight: 600;
}

/* Typography enhancements */
.display-6 {
    font-family: 'Playfair Display', serif;
    font-weight: 700;
}

.form-label {
    font-weight: 600;
    color: var(--jc-deep-navy);
}

/* Icon styling */
.fa-2x {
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
        font-size: 1rem;
        padding: 0.75rem 1rem;
    }
}

/* Alert styling */
.alert {
    border: none;
    border-radius: 8px;
}

/* Textarea styling */
textarea.form-control {
    resize: vertical;
    min-height: 80px;
}

/* Custom styling for required fields */
.text-danger {
    font-weight: 600;
}

/* Loading state for submit button */
.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* File preview styling */
.file-preview {
    border: 2px dashed #ddd;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    background-color: #f8f9fa;
}

.file-preview.drag-over {
    border-color: #2c5aa0;
    background-color: rgba(44, 90, 160, 0.05);
}
</style>

<script>
// Form validation and UI enhancements
(function() {
    'use strict';
    window.addEventListener('load', function() {
        // Get the form
        var form = document.querySelector('form[novalidate]');
        if (form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                
                // Add loading state to submit button
                var submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Téléchargement en cours...';
                    submitBtn.disabled = true;
                }
                
                form.classList.add('was-validated');
            }, false);
        }
    }, false);
})();

// File upload enhancements
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('exercise_pdf');
    const submitBtn = document.getElementById('submitBtn');
    
    if (fileInput) {
        // File selection handler
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                // Validate file type
                if (file.type !== 'application/pdf') {
                    alert('Veuillez sélectionner un fichier PDF uniquement.');
                    this.value = '';
                    return;
                }
                
                // Validate file size (10MB = 10 * 1024 * 1024 bytes)
                if (file.size > 10485760) {
                    alert('Le fichier est trop volumineux. La taille maximale est de 10 MB.');
                    this.value = '';
                    return;
                }
                
                // Show file info
                const fileInfo = `Fichier sélectionné: ${file.name} (${formatFileSize(file.size)})`;
                
                // Remove existing file info
                const existingInfo = document.querySelector('.file-info');
                if (existingInfo) {
                    existingInfo.remove();
                }
                
                // Add file info
                const infoDiv = document.createElement('div');
                infoDiv.className = 'file-info mt-2 text-success small';
                infoDiv.innerHTML = `<i class="fas fa-check-circle me-1"></i>${fileInfo}`;
                this.parentNode.appendChild(infoDiv);
            }
        });

        // Drag and drop enhancement
        const dropZone = fileInput.parentNode;
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            dropZone.classList.add('drag-over');
        }

        function unhighlight(e) {
            dropZone.classList.remove('drag-over');
        }

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;

            if (files.length > 0) {
                fileInput.files = files;
                fileInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
    }
    
    // Form fields simplified - no textarea or date fields to handle
});

// Helper function to format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Character count for title
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    if (titleInput) {
        const maxLength = titleInput.getAttribute('maxlength');
        const counter = document.createElement('small');
        counter.className = 'form-text text-muted';
        counter.id = 'title-counter';
        titleInput.parentNode.appendChild(counter);
        
        function updateCounter() {
            const remaining = maxLength - titleInput.value.length;
            counter.textContent = `${titleInput.value.length}/${maxLength} caractères`;
            counter.className = remaining < 20 ? 'form-text text-warning' : 'form-text text-muted';
        }
        
        titleInput.addEventListener('input', updateCounter);
        updateCounter();
    }
});
</script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>