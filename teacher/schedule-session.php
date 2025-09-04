<?php
/**
 * Schedule Live Session Form
 * Phase 11B: Live Session Processing
 * Allows teachers to schedule live sessions for their assigned subjects
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

require_once '../auth.php';
require_once '../db_connect.php';

// Require teacher authentication
requireTeacher();

$teacher_id = getUserId();
$teacher_name = getUsername();
$page_title = 'Programmer une Session Live';

// Handle POST request for session scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Set JSON response header
    header('Content-Type: application/json');
    
    // Initialize response
    $response = [
        'success' => false,
        'message' => ''
    ];
    
    try {
        // Get and validate form data
        $subject_id = isset($_POST['subject_id']) ? intval($_POST['subject_id']) : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : null;
        $session_date = isset($_POST['session_date']) ? $_POST['session_date'] : '';
        $session_time = isset($_POST['session_time']) ? $_POST['session_time'] : '';
        $meeting_link = isset($_POST['meeting_link']) ? trim($_POST['meeting_link']) : null;
        
        // Validation
        $errors = [];
        
        // Validate required fields
        if (empty($subject_id)) {
            $errors[] = "Veuillez sélectionner une matière.";
        }
        
        if (empty($title)) {
            $errors[] = "Le titre de la session est requis.";
        } elseif (strlen($title) > 200) {
            $errors[] = "Le titre ne doit pas dépasser 200 caractères.";
        }
        
        if (empty($session_date)) {
            $errors[] = "La date de la session est requise.";
        }
        
        if (empty($session_time)) {
            $errors[] = "L'heure de la session est requise.";
        }
        
        // Validate meeting link format if provided
        if (!empty($meeting_link)) {
            if (!filter_var($meeting_link, FILTER_VALIDATE_URL)) {
                $errors[] = "Le lien de la réunion n'est pas valide.";
            }
            if (strlen($meeting_link) > 500) {
                $errors[] = "Le lien de la réunion est trop long.";
            }
        }
        
        // If there are validation errors, return them
        if (!empty($errors)) {
            $response['message'] = implode(' ', $errors);
            echo json_encode($response);
            exit;
        }
        
        // Combine date and time into datetime
        $session_datetime = $session_date . ' ' . $session_time . ':00';
        
        // Validate datetime is in the future (at least 1 hour from now)
        $session_timestamp = strtotime($session_datetime);
        $min_timestamp = time() + 3600; // 1 hour from now
        
        if ($session_timestamp < $min_timestamp) {
            $response['message'] = "La session doit être programmée au moins 1 heure à l'avance.";
            echo json_encode($response);
            exit;
        }
        
        // Get database connection
        $pdo = getDBConnection();
        
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données.");
        }
        
        // Verify that the teacher is assigned to this subject
        $verify_stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM teacher_subjects 
            WHERE teacher_id = ? AND subject_id = ?
        ");
        $verify_stmt->execute([$teacher_id, $subject_id]);
        $verify_result = $verify_stmt->fetch();
        
        if ($verify_result['count'] == 0) {
            $response['message'] = "Vous n'êtes pas autorisé à programmer des sessions pour cette matière.";
            echo json_encode($response);
            exit;
        }
        
        // Check for scheduling conflicts (optional - same teacher at same time)
        $conflict_stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM live_sessions 
            WHERE teacher_id = ? 
            AND session_datetime = ?
        ");
        $conflict_stmt->execute([$teacher_id, $session_datetime]);
        $conflict_result = $conflict_stmt->fetch();
        
        if ($conflict_result['count'] > 0) {
            $response['message'] = "Vous avez déjà une session programmée à cette date et heure.";
            echo json_encode($response);
            exit;
        }
        
        // Insert the live session
        $insert_stmt = $pdo->prepare("
            INSERT INTO live_sessions (
                subject_id, 
                teacher_id, 
                title, 
                description, 
                session_datetime, 
                meeting_link
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $insert_success = $insert_stmt->execute([
            $subject_id,
            $teacher_id,
            $title,
            $description,
            $session_datetime,
            $meeting_link
        ]);
        
        if ($insert_success) {
            $session_id = $pdo->lastInsertId();
            
            // Get subject and grade info for the success message
            $info_stmt = $pdo->prepare("
                SELECT s.name as subject_name, g.name as grade_name
                FROM subjects s
                JOIN grades g ON s.grade_id = g.id
                WHERE s.id = ?
            ");
            $info_stmt->execute([$subject_id]);
            $info = $info_stmt->fetch();
            
            $response['success'] = true;
            $response['message'] = "Session programmée avec succès pour {$info['subject_name']} ({$info['grade_name']}) le " . 
                                  date('d/m/Y à H:i', $session_timestamp) . ".";
            $response['session_id'] = $session_id;
        } else {
            throw new Exception("Erreur lors de l'enregistrement de la session.");
        }
        
    } catch (PDOException $e) {
        error_log("Database Error in schedule-session.php: " . $e->getMessage());
        $response['message'] = "Erreur de base de données. Veuillez réessayer.";
    } catch (Exception $e) {
        error_log("Error in schedule-session.php: " . $e->getMessage());
        $response['message'] = $e->getMessage();
    }
    
    // Send JSON response
    echo json_encode($response);
    exit;
}

// GET request - display the form
// Get teacher's assigned subjects
$assigned_subjects = [];
try {
    $pdo = getDBConnection();
    if ($pdo) {
        $stmt = $pdo->prepare("
            SELECT s.id, s.name, g.name as grade_name
            FROM subjects s
            JOIN teacher_subjects ts ON s.id = ts.subject_id
            JOIN grades g ON s.grade_id = g.id
            WHERE ts.teacher_id = ?
            ORDER BY g.name ASC, s.name ASC
        ");
        $stmt->execute([$teacher_id]);
        $assigned_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    error_log("Schedule Session Error: " . $e->getMessage());
}

// Include header template
require_once '../includes/header.php';
?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <!-- Form Header -->
                <div class="form-header">
                    <h1 class="h3 mb-2">
                        <i class="fas fa-video me-2"></i>
                        Programmer une Session Live
                    </h1>
                    <p class="mb-0 opacity-90">Créez une session en direct pour vos étudiants</p>
                </div>
                
                <?php if (empty($assigned_subjects)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Aucune matière assignée</strong><br>
                        Vous devez avoir des matières assignées pour programmer des sessions. Contactez l'administrateur pour plus d'informations.
                    </div>
                <?php else: ?>
                    <!-- Session Form -->
                    <div class="session-form">
                        <form id="scheduleSessionForm" method="POST" novalidate>
                            <!-- Subject Selection -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <select class="form-select" id="subject_id" name="subject_id" required>
                                            <option value="" disabled selected>Choisir une matière...</option>
                                            <?php foreach ($assigned_subjects as $subject): ?>
                                                <option value="<?php echo $subject['id']; ?>">
                                                    <?php echo htmlspecialchars($subject['name']); ?> - <?php echo htmlspecialchars($subject['grade_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label for="subject_id">Matière <span class="required-asterisk">*</span></label>
                                    </div>
                                    <div class="invalid-feedback">
                                        Veuillez sélectionner une matière.
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Title -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="title" name="title" 
                                               placeholder="Titre de la session" required maxlength="200">
                                        <label for="title">Titre de la session <span class="required-asterisk">*</span></label>
                                    </div>
                                    <div class="invalid-feedback">
                                        Veuillez saisir un titre pour la session.
                                    </div>
                                    <div class="form-text">
                                        <i class="fas fa-lightbulb me-1"></i>
                                        Exemple: "Révision Chapitre 5 - Les Équations"
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Description -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <textarea class="form-control" id="description" name="description" 
                                                  placeholder="Description détaillée..." style="height: 120px"></textarea>
                                        <label for="description">Description (optionnelle)</label>
                                    </div>
                                    <div class="form-text">
                                        Décrivez les sujets qui seront abordés pendant cette session
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Date and Time -->
                            <div class="datetime-row">
                                <h6 class="fw-bold mb-3 text-primary">
                                    <i class="fas fa-calendar-alt me-2"></i>
                                    Planification
                                </h6>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <div class="form-floating">
                                            <input type="date" class="form-control" id="session_date" name="session_date" 
                                                   required min="<?php echo date('Y-m-d'); ?>">
                                            <label for="session_date">Date <span class="required-asterisk">*</span></label>
                                        </div>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner une date valide.
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <div class="form-floating">
                                            <input type="time" class="form-control" id="session_time" name="session_time" required>
                                            <label for="session_time">Heure <span class="required-asterisk">*</span></label>
                                        </div>
                                        <div class="invalid-feedback">
                                            Veuillez sélectionner une heure.
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-info border-0 mb-0">
                                    <i class="fas fa-clock me-2"></i>
                                    <small>La session doit être programmée au moins 1 heure à l'avance</small>
                                </div>
                            </div>
                            
                            <!-- Meeting Link -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="form-floating">
                                        <input type="url" class="form-control" id="meeting_link" name="meeting_link" 
                                               placeholder="https://meet.google.com/xxx-xxxx-xxx">
                                        <label for="meeting_link">Lien de la réunion (optionnel)</label>
                                    </div>
                                    <div class="invalid-feedback">
                                        Veuillez saisir un lien valide (ex: https://meet.google.com/xxx).
                                    </div>
                                    <div class="form-text">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Zoom, Google Meet, Teams, etc. Vous pouvez l'ajouter plus tard si nécessaire.
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Form Actions -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <a href="index.php" class="btn-cancel">
                                            <i class="fas fa-times me-2"></i>Annuler
                                        </a>
                                        
                                        <button type="submit" class="btn btn-primary btn-schedule" id="submitBtn">
                                            <i class="fas fa-calendar-plus me-2"></i>
                                            <span id="submitText">Programmer la Session</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Success/Error Modal -->
    <div class="modal fade" id="resultModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title" id="modalTitle"></h5>
                </div>
                <div class="modal-body text-center py-4">
                    <div id="modalIcon" class="mb-3"></div>
                    <p id="modalMessage" class="mb-0"></p>
                </div>
                <div class="modal-footer border-0 justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                    <button type="button" class="btn btn-primary" id="modalActionBtn" style="display: none;">
                        Voir mes sessions
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('scheduleSessionForm');
            const submitBtn = document.getElementById('submitBtn');
            const submitText = document.getElementById('submitText');
            const resultModal = new bootstrap.Modal(document.getElementById('resultModal'));
            
            // Set default datetime values
            const now = new Date();
            const tomorrow = new Date(now.getTime() + 24 * 60 * 60 * 1000);
            const defaultTime = new Date(now.getTime() + 2 * 60 * 60 * 1000); // 2 hours from now
            
            document.getElementById('session_date').value = tomorrow.toISOString().split('T')[0];
            document.getElementById('session_time').value = defaultTime.toTimeString().slice(0,5);
            
            // Form validation and submission
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                // Validate form
                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    return;
                }
                
                // Additional datetime validation
                const selectedDate = document.getElementById('session_date').value;
                const selectedTime = document.getElementById('session_time').value;
                const selectedDateTime = new Date(selectedDate + 'T' + selectedTime);
                const minDateTime = new Date(Date.now() + 60 * 60 * 1000); // 1 hour from now
                
                if (selectedDateTime < minDateTime) {
                    showModal('Erreur', 'La session doit être programmée au moins 1 heure à l\'avance.', 'error');
                    return;
                }
                
                // Disable submit button and show loading
                submitBtn.disabled = true;
                submitText.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Programmation...';
                
                try {
                    const formData = new FormData(form);
                    
                    const response = await fetch('schedule-session.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        showModal('Session Programmée!', result.message, 'success');
                        form.reset();
                        form.classList.remove('was-validated');
                        
                        // Reset default values
                        document.getElementById('session_date').value = tomorrow.toISOString().split('T')[0];
                        document.getElementById('session_time').value = defaultTime.toTimeString().slice(0,5);
                    } else {
                        showModal('Erreur', result.message || 'Une erreur est survenue.', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showModal('Erreur', 'Une erreur de connexion est survenue.', 'error');
                }
                
                // Re-enable submit button
                submitBtn.disabled = false;
                submitText.innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Programmer la Session';
            });
            
            // Show modal with result
            function showModal(title, message, type) {
                document.getElementById('modalTitle').textContent = title;
                document.getElementById('modalMessage').textContent = message;
                
                const modalIcon = document.getElementById('modalIcon');
                const actionBtn = document.getElementById('modalActionBtn');
                
                if (type === 'success') {
                    modalIcon.innerHTML = '<i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>';
                    actionBtn.style.display = 'inline-block';
                    actionBtn.onclick = () => window.location.href = 'my-sessions.php';
                } else {
                    modalIcon.innerHTML = '<i class="fas fa-exclamation-circle text-danger" style="font-size: 3rem;"></i>';
                    actionBtn.style.display = 'none';
                }
                
                resultModal.show();
            }
            
            // Real-time validation feedback
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (form.classList.contains('was-validated')) {
                        this.checkValidity();
                    }
                });
                
                input.addEventListener('input', function() {
                    if (this.classList.contains('is-invalid')) {
                        this.classList.remove('is-invalid');
                        if (this.checkValidity()) {
                            this.classList.add('is-valid');
                        }
                    }
                });
            });
        });
    </script>

<?php
// Include footer template
require_once '../includes/footer.php';
?>