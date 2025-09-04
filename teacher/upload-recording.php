<?php
/**
 * Teacher Recording Upload Form
 * Phase 11E: Create interface for teachers to upload session recordings
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

require_once '../config.php';
require_once '../auth.php';
require_once '../db_connect.php';

// Require teacher authentication
requireTeacher();

// Get session ID from URL
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

if ($session_id <= 0) {
    header('Location: my-sessions.php');
    exit;
}

// Get database connection
$db = getDBConnection();
if (!$db) {
    die("Database connection failed");
}

// Verify session belongs to this teacher and exists
$stmt = $db->prepare("
    SELECT ls.*, s.name as subject_name, s.grade_id 
    FROM live_sessions ls 
    JOIN subjects s ON ls.subject_id = s.id 
    WHERE ls.id = ? AND ls.teacher_id = ?
");
$stmt->execute([$session_id, $_SESSION['user_id']]);
$session = $stmt->fetch();

if (!$session) {
    header('Location: my-sessions.php');
    exit;
}

// Initialize messages
$success_message = '';
$error_message = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_recording'])) {
    $recording_url = trim($_POST['recording_url'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $pdf_path = null;
    
    // Validate at least one input is provided
    if (empty($recording_url) && empty($_FILES['session_pdf']['name'])) {
        $error_message = 'Please provide either a recording URL or upload a PDF file.';
    } else {
        // Validate recording URL if provided
        if (!empty($recording_url)) {
            if (!filter_var($recording_url, FILTER_VALIDATE_URL)) {
                $error_message = 'Please provide a valid recording URL.';
            }
        }
        
        // Handle PDF upload if provided
        if (empty($error_message) && !empty($_FILES['session_pdf']['name'])) {
            $upload_dir = '../uploads/recordings/';
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file = $_FILES['session_pdf'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            // Validate file
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error_message = 'File upload failed. Please try again.';
            } elseif ($file_extension !== 'pdf') {
                $error_message = 'Only PDF files are allowed.';
            } elseif ($file['size'] > 10485760) { // 10MB
                $error_message = 'File size must be less than 10MB.';
            } else {
                // Generate unique filename
                $filename = 'session_' . $session_id . '_' . time() . '.pdf';
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $pdf_path = $filename;
                } else {
                    $error_message = 'Failed to upload file. Please check permissions.';
                }
            }
        }
        
        // Update database if no errors
        if (empty($error_message)) {
            try {
                $update_sql = "UPDATE live_sessions SET ";
                $params = [];
                $updates = [];
                
                if (!empty($recording_url)) {
                    $updates[] = "recording_url = ?";
                    $params[] = $recording_url;
                }
                
                if (!empty($pdf_path)) {
                    $updates[] = "pdf_path = ?";
                    $params[] = $pdf_path;
                }
                
                if (!empty($notes)) {
                    $updates[] = "notes = ?";
                    $params[] = $notes;
                }
                
                $update_sql .= implode(', ', $updates) . " WHERE id = ? AND teacher_id = ?";
                $params[] = $session_id;
                $params[] = $_SESSION['user_id'];
                
                $stmt = $db->prepare($update_sql);
                $stmt->execute($params);
                
                $success_message = 'Recording uploaded successfully!';
                
                // Refresh session data
                $stmt = $db->prepare("
                    SELECT ls.*, s.name as subject_name, s.grade_id 
                    FROM live_sessions ls 
                    JOIN subjects s ON ls.subject_id = s.id 
                    WHERE ls.id = ? AND ls.teacher_id = ?
                ");
                $stmt->execute([$session_id, $_SESSION['user_id']]);
                $session = $stmt->fetch();
                
            } catch (PDOException $e) {
                $error_message = 'Database error. Please try again.';
                if (isDevelopment()) {
                    $error_message .= ' Error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Set current page for navigation
$current_page = 'my-sessions';

// Include header
require_once '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse bg-gradient-teacher">
            <?php require_once '../includes/teacher_navbar.php'; ?>
        </nav>

        <!-- Main Content -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2 text-primary">
                    <i class="bi bi-camera-video-fill me-2"></i>
                    Upload Recording
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="my-sessions.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Back to Sessions
                    </a>
                </div>
            </div>

            <!-- Session Information -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <div class="card border-primary">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="bi bi-info-circle me-2"></i>
                                Session Details
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Title:</strong> <?= htmlspecialchars($session['title']) ?></p>
                                    <p><strong>Subject:</strong> <?= htmlspecialchars($session['subject_name']) ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Date:</strong> <?= date('d/m/Y H:i', strtotime($session['session_datetime'])) ?></p>
                                    <p><strong>Current Status:</strong> 
                                        <?php if (!empty($session['recording_url']) || !empty($session['pdf_path'])): ?>
                                            <span class="badge bg-success">Recording Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">No Recording</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <?php if (!empty($session['description'])): ?>
                                <p><strong>Description:</strong><br>
                                <?= nl2br(htmlspecialchars($session['description'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            <div class="row">
                <div class="col-md-10">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="bi bi-cloud-upload me-2"></i>
                                Upload Session Recording
                            </h5>
                        </div>
                        <div class="card-body">
                            <!-- Success/Error Messages -->
                            <?php if (!empty($success_message)): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle me-2"></i>
                                    <?= htmlspecialchars($success_message) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($error_message)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    <?= htmlspecialchars($error_message) ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <!-- Recording URL Section -->
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label for="recording_url" class="form-label">
                                                <i class="bi bi-link-45deg me-1"></i>
                                                Recording URL
                                            </label>
                                            <input type="url" 
                                                   class="form-control" 
                                                   id="recording_url" 
                                                   name="recording_url" 
                                                   placeholder="https://youtube.com/watch?v=... or https://vimeo.com/..."
                                                   value="<?= htmlspecialchars($session['recording_url'] ?? '') ?>">
                                            <div class="form-text">
                                                <small>
                                                    <i class="bi bi-info-circle me-1"></i>
                                                    Paste the URL of your recording from YouTube, Vimeo, or other video platform
                                                </small>
                                            </div>
                                        </div>

                                        <!-- Supported Platforms Info -->
                                        <div class="alert alert-info">
                                            <h6><i class="bi bi-check-circle me-1"></i> Supported Platforms:</h6>
                                            <ul class="mb-0 small">
                                                <li><strong>YouTube:</strong> youtube.com, youtu.be</li>
                                                <li><strong>Vimeo:</strong> vimeo.com</li>
                                                <li><strong>Other:</strong> Any direct video URL</li>
                                            </ul>
                                        </div>
                                    </div>

                                    <!-- PDF Upload Section -->
                                    <div class="col-md-6">
                                        <div class="mb-4">
                                            <label for="session_pdf" class="form-label">
                                                <i class="bi bi-file-pdf me-1"></i>
                                                Session Materials (PDF)
                                            </label>
                                            <input type="file" 
                                                   class="form-control" 
                                                   id="session_pdf" 
                                                   name="session_pdf" 
                                                   accept=".pdf">
                                            <div class="form-text">
                                                <small>
                                                    <i class="bi bi-info-circle me-1"></i>
                                                    Upload PDF materials used during the session (optional)
                                                </small>
                                            </div>
                                        </div>

                                        <?php if (!empty($session['pdf_path'])): ?>
                                            <div class="alert alert-success">
                                                <h6><i class="bi bi-file-pdf me-1"></i> Current PDF:</h6>
                                                <p class="mb-2 small">
                                                    <strong><?= htmlspecialchars(basename($session['pdf_path'])) ?></strong>
                                                </p>
                                                <a href="../uploads/recordings/<?= htmlspecialchars(basename($session['pdf_path'])) ?>" 
                                                   class="btn btn-sm btn-outline-primary" 
                                                   target="_blank">
                                                    <i class="bi bi-download me-1"></i>View Current PDF
                                                </a>
                                                <div class="form-text mt-2">
                                                    <small>Upload a new file to replace the current one</small>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <!-- File Requirements -->
                                        <div class="alert alert-light border">
                                            <h6><i class="bi bi-exclamation-triangle me-1"></i> File Requirements:</h6>
                                            <ul class="mb-0 small">
                                                <li>Format: PDF only</li>
                                                <li>Max size: 10MB</li>
                                                <li>Recommended: Course materials, slides, notes</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Additional Notes -->
                                <div class="row">
                                    <div class="col-12">
                                        <div class="mb-4">
                                            <label for="notes" class="form-label">
                                                <i class="bi bi-journal-text me-1"></i>
                                                Additional Notes (Optional)
                                            </label>
                                            <textarea class="form-control" 
                                                      id="notes" 
                                                      name="notes" 
                                                      rows="3" 
                                                      placeholder="Add any notes about this recording..."></textarea>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="d-flex justify-content-between">
                                    <a href="my-sessions.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle me-1"></i>Cancel
                                    </a>
                                    <button type="submit" name="upload_recording" class="btn btn-primary">
                                        <i class="bi bi-cloud-upload me-1"></i>Save Recording
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Help Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card bg-light border-0">
                        <div class="card-body">
                            <h6><i class="bi bi-question-circle me-2"></i>Need Help?</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="small mb-2"><strong>Recording Tips:</strong></p>
                                    <ul class="small mb-0">
                                        <li>Make sure your video is public or unlisted</li>
                                        <li>Test the URL before saving</li>
                                        <li>Include session materials in the PDF</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <p class="small mb-2"><strong>Common Issues:</strong></p>
                                    <ul class="small mb-0">
                                        <li>Private videos won't be accessible to students</li>
                                        <li>Large PDF files may take time to upload</li>
                                        <li>Only PDF format is supported for materials</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php
// Include footer
require_once '../includes/footer.php';
?>