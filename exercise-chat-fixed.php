<?php
/**
 * Exercise Chat Interface - FIXED VERSION
 * Phase 10G: Complete and working chat system
 */

// CRITICAL FIX: Include session initialization FIRST
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'notifications.php';

// Require user to be logged in
requireLogin();

// Get user information
$user_id = getUserId();
$username = getUsername();
$user_role = getUserRole();

// Initialize variables
$submission = null;
$messages = [];
$error_message = '';
$success_message = '';
$submission_id = null;

// Get submission ID from URL or POST data
$submission_id = null;
if (isset($_POST['submission_id']) && is_numeric($_POST['submission_id'])) {
    $submission_id = (int)$_POST['submission_id'];
} elseif (isset($_GET['submission_id']) && is_numeric($_GET['submission_id'])) {
    $submission_id = (int)$_GET['submission_id'];
}

if (!$submission_id) {
    $error_message = "ID de soumission invalide.";
}

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $submission_id) {
    try {
        $pdo = getDBConnection();
        
        if (!$pdo) {
            throw new Exception("Erreur de connexion à la base de données");
        }
        
        // Verify user has access to this submission
        $access_check = false;
        if ($user_role === 'student') {
            $stmt = $pdo->prepare("SELECT id FROM exercise_submissions WHERE id = ? AND user_id = ?");
            $stmt->execute([$submission_id, $user_id]);
            $access_check = $stmt->fetch();
        } elseif ($user_role === 'teacher') {
            $stmt = $pdo->prepare("
                SELECT es.id 
                FROM exercise_submissions es
                JOIN exercises e ON es.exercise_id = e.id
                WHERE es.id = ? AND e.teacher_id = ?
            ");
            $stmt->execute([$submission_id, $user_id]);
            $access_check = $stmt->fetch();
        }
        
        if (!$access_check) {
            throw new Exception("Vous n'avez pas accès à cette discussion.");
        }
        
        // Get message type
        $message_type = isset($_POST['message_type']) ? $_POST['message_type'] : 'text';
        $message_text = isset($_POST['message_text']) ? trim($_POST['message_text']) : '';
        $file_path = null;
        $meeting_datetime = null;
        $meeting_link = null;
        
        // Handle different message types
        switch ($message_type) {
            case 'text':
                if (empty($message_text)) {
                    throw new Exception("Le message ne peut pas être vide.");
                }
                break;
                
            case 'file':
                if (isset($_FILES['message_file']) && $_FILES['message_file']['error'] === UPLOAD_ERR_OK) {
                    // Handle file upload
                    $upload_dir = 'uploads/messages/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/jpg', 'image/png'];
                    $file_type = $_FILES['message_file']['type'];
                    $file_size = $_FILES['message_file']['size'];
                    $max_size = 10 * 1024 * 1024; // 10MB
                    
                    if (!in_array($file_type, $allowed_types)) {
                        throw new Exception("Type de fichier non autorisé. Seuls PDF, DOC, DOCX, JPG et PNG sont acceptés.");
                    }
                    
                    if ($file_size > $max_size) {
                        throw new Exception("Le fichier est trop volumineux. Taille maximale: 10MB.");
                    }
                    
                    // Generate unique filename
                    $file_extension = pathinfo($_FILES['message_file']['name'], PATHINFO_EXTENSION);
                    $file_name = 'message_' . date('Ymd_His') . '_' . uniqid() . '.' . $file_extension;
                    $file_path = $upload_dir . $file_name;
                    
                    if (!move_uploaded_file($_FILES['message_file']['tmp_name'], $file_path)) {
                        throw new Exception("Erreur lors du téléchargement du fichier.");
                    }
                    
                    // Use filename as message text if no message provided
                    if (empty($message_text)) {
                        $message_text = "Fichier joint: " . $_FILES['message_file']['name'];
                    }
                } else {
                    $file_error = isset($_FILES['message_file']) ? $_FILES['message_file']['error'] : 'No file data';
                    error_log("File upload error: " . print_r($_FILES, true));
                    throw new Exception("Aucun fichier sélectionné ou erreur lors du téléchargement. Erreur: " . $file_error);
                }
                break;
                
            case 'meeting_scheduled':
                $meeting_datetime = isset($_POST['meeting_datetime']) ? $_POST['meeting_datetime'] : null;
                if (!$meeting_datetime) {
                    throw new Exception("Date et heure de la réunion requises.");
                }
                // Generate meeting link (simplified - in production you'd integrate with Zoom/Teams/etc.)
                $meeting_link = "https://meet.julia-center.com/room/" . uniqid();
                if (empty($message_text)) {
                    $message_text = "Réunion programmée pour le " . date('d/m/Y à H:i', strtotime($meeting_datetime));
                }
                break;
                
            case 'meeting_instant':
                $meeting_datetime = date('Y-m-d H:i:s');
                // Generate meeting link (simplified - in production you'd integrate with Zoom/Teams/etc.)
                $meeting_link = "https://meet.julia-center.com/room/" . uniqid();
                if (empty($message_text)) {
                    $message_text = "Réunion immédiate démarrée";
                }
                break;
                
            default:
                throw new Exception("Type de message non valide.");
        }
        
        // Insert message into database
        $stmt = $pdo->prepare("
            INSERT INTO exercise_messages (submission_id, sender_id, message_type, message_text, file_path, meeting_datetime, meeting_link) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $result = $stmt->execute([
            $submission_id, 
            $user_id, 
            $message_type, 
            $message_text, 
            $file_path, 
            $meeting_datetime, 
            $meeting_link
        ]);
        
        if ($result) {
            // Get exercise and submission details for notifications
            $stmt = $pdo->prepare("
                SELECT 
                    es.user_id as student_id,
                    e.id as exercise_id,
                    e.title as exercise_title,
                    e.teacher_id
                FROM exercise_submissions es
                JOIN exercises e ON es.exercise_id = e.id
                WHERE es.id = ?
            ");
            $stmt->execute([$submission_id]);
            $submission_details = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($submission_details) {
                // Create notification for the recipient
                if ($user_role === 'student') {
                    // Student sent message to teacher
                    $receiver_id = $submission_details['teacher_id'];
                } elseif ($user_role === 'teacher') {
                    // Teacher sent message to student
                    $receiver_id = $submission_details['student_id'];
                }
                
                if (isset($receiver_id)) {
                    // Create appropriate notification based on message type
                    if (in_array($message_type, ['meeting_scheduled', 'meeting_instant'])) {
                        // Create meeting notification
                        $meeting_type = $message_type === 'meeting_instant' ? 'instant' : 'scheduled';
                        createExerciseMeetingNotification(
                            $receiver_id,
                            $user_id,
                            $submission_details['exercise_title'],
                            $meeting_type,
                            $meeting_datetime,
                            $submission_id
                        );
                    } else {
                        // Create message notification
                        createExerciseMessageNotification(
                            $receiver_id,
                            $user_id,
                            $submission_details['exercise_id'],
                            $submission_details['exercise_title'],
                            $submission_id
                        );
                    }
                }
            }
            
            $success_message = "Message envoyé avec succès!";
            // Redirect to avoid resubmission
            header("Location: exercise-chat-fixed.php?submission_id=$submission_id&sent=1");
            exit();
        } else {
            throw new Exception("Échec de l'envoi du message.");
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        error_log("Exercise chat message error: " . $e->getMessage());
    }
}

// Check for success message from redirect
if (isset($_GET['sent'])) {
    $success_message = "Message envoyé avec succès!";
}

// Fetch submission and exercise details
if ($submission_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Build query based on user role - simplified version
            if ($user_role === 'student') {
                $stmt = $pdo->prepare("
                    SELECT 
                        es.id as submission_id,
                        es.file_path,
                        es.status,
                        es.submitted_at,
                        es.user_id as student_id,
                        e.id as exercise_id,
                        e.title as exercise_title,
                        e.pdf_path as exercise_pdf,
                        e.teacher_id,
                        student.username as student_name,
                        student.email as student_email,
                        teacher.username as teacher_name,
                        teacher.email as teacher_email
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    JOIN users student ON es.user_id = student.id
                    JOIN users teacher ON e.teacher_id = teacher.id
                    WHERE es.id = ? AND es.user_id = ?
                ");
                $stmt->execute([$submission_id, $user_id]);
                
            } elseif ($user_role === 'teacher') {
                $stmt = $pdo->prepare("
                    SELECT 
                        es.id as submission_id,
                        es.file_path,
                        es.status,
                        es.submitted_at,
                        es.user_id as student_id,
                        e.id as exercise_id,
                        e.title as exercise_title,
                        e.pdf_path as exercise_pdf,
                        e.teacher_id,
                        student.username as student_name,
                        student.email as student_email,
                        teacher.username as teacher_name,
                        teacher.email as teacher_email
                    FROM exercise_submissions es
                    JOIN exercises e ON es.exercise_id = e.id
                    JOIN users student ON es.user_id = student.id
                    JOIN users teacher ON e.teacher_id = teacher.id
                    WHERE es.id = ? AND e.teacher_id = ?
                ");
                $stmt->execute([$submission_id, $user_id]);
            }
            
            $submission = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$submission) {
                $error_message = "Soumission non trouvée ou accès non autorisé.";
            } else {
                // Get ALL messages for this submission with complete data
                $stmt = $pdo->prepare("
                    SELECT 
                        em.id,
                        em.message_type,
                        em.message_text,
                        em.file_path,
                        em.meeting_datetime,
                        em.meeting_link,
                        em.created_at,
                        em.sender_id,
                        u.username as sender_name
                    FROM exercise_messages em
                    JOIN users u ON em.sender_id = u.id
                    WHERE em.submission_id = ?
                    ORDER BY em.created_at ASC
                ");
                $stmt->execute([$submission_id]);
                $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des données.";
        error_log("Error fetching exercise chat: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<style>
    .bg-gradient-chat {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .chat-card {
        border-radius: 16px;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        overflow: hidden;
    }
    
    .chat-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        padding: 1.5rem;
        border-bottom: 1px solid #e9ecef;
    }
    
    .exercise-info-card {
        background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
    }
    
    .chat-container {
        height: 500px;
        overflow-y: auto;
        padding: 0;
        background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 100%);
        position: relative;
    }
    
    .messages-area {
        padding: 1.5rem;
        min-height: 100%;
    }
    
    .message-bubble {
        max-width: 75%;
        margin-bottom: 1.25rem;
        position: relative;
        animation: messageSlide 0.3s ease-out;
    }
    
    .message-bubble.own {
        margin-left: auto;
        margin-right: 0;
    }
    
    .message-bubble.other {
        margin-right: auto;
        margin-left: 0;
    }
    
    .message-content-wrapper {
        background: white;
        border-radius: 16px;
        padding: 1rem 1.25rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        border: 1px solid rgba(0, 0, 0, 0.04);
        position: relative;
    }
    
    .message-bubble.own .message-content-wrapper {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.25);
    }
    
    .message-header {
        font-size: 0.75rem;
        font-weight: 600;
        opacity: 0.7;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .message-bubble.own .message-header {
        color: rgba(255, 255, 255, 0.8);
    }
    
    .message-text {
        line-height: 1.5;
        margin: 0;
    }
    
    .message-time {
        font-size: 0.7rem;
        opacity: 0.5;
        margin-top: 0.5rem;
        text-align: right;
    }
    
    .message-bubble.other .message-time {
        text-align: left;
    }
    
    .message-bubble.own .message-time {
        color: rgba(255, 255, 255, 0.7);
    }
    
    .message-form-container {
        background: white;
        border-top: 1px solid #e9ecef;
        padding: 1.5rem;
    }
    
    .message-input-wrapper {
        position: relative;
        background: #f8f9fa;
        border-radius: 24px;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
    }
    
    .message-input-wrapper:focus-within {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        background: white;
    }
    
    .message-input {
        border: none;
        background: transparent;
        resize: none;
        padding: 1rem 1.25rem;
        font-size: 0.95rem;
        line-height: 1.4;
        border-radius: 24px;
    }
    
    .message-input:focus {
        outline: none;
        box-shadow: none;
    }
    
    .send-button {
        position: absolute;
        right: 0.5rem;
        bottom: 0.5rem;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        border-radius: 20px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
    }
    
    .send-button:hover {
        background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        color: white;
    }
    
    .send-button:disabled {
        opacity: 0.6;
        transform: none;
        cursor: not-allowed;
    }
    
    /* Teacher Response Options */
    .response-options {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }
    
    .response-option {
        background: white;
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 0.75rem 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        color: #6c757d;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 500;
    }
    
    .response-option:hover {
        border-color: #667eea;
        color: #667eea;
        background: rgba(102, 126, 234, 0.05);
        text-decoration: none;
    }
    
    .response-option.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-color: #667eea;
    }
    
    .response-option.active:hover {
        background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        color: white;
    }
    
    .response-option i {
        font-size: 1rem;
    }
    
    /* File upload area */
    .file-upload-area {
        border: 2px dashed #dee2e6;
        border-radius: 12px;
        padding: 2rem;
        text-align: center;
        background: #fafbfc;
        transition: all 0.3s ease;
        display: none;
        margin-bottom: 1rem;
    }
    
    .file-upload-area.dragover {
        border-color: #667eea;
        background: rgba(102, 126, 234, 0.05);
    }
    
    .file-upload-area.show {
        display: block;
    }
    
    .file-upload-icon {
        font-size: 2rem;
        color: #6c757d;
        margin-bottom: 1rem;
    }
    
    .file-upload-text {
        margin-bottom: 1rem;
    }
    
    .file-upload-input {
        display: none;
    }
    
    .file-upload-button {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 0.5rem 1.5rem;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .file-upload-button:hover {
        background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
    }
    
    .selected-file {
        background: #e7f3ff;
        border: 1px solid #b3d9ff;
        border-radius: 8px;
        padding: 0.75rem;
        margin-top: 1rem;
        display: none;
    }
    
    .selected-file.show {
        display: block;
    }
    
    /* Meeting options */
    .meeting-options {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        display: none;
    }
    
    .meeting-options.show {
        display: block;
    }
    
    .meeting-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .meeting-btn {
        flex: 1;
        padding: 0.75rem;
        border: 2px solid #e9ecef;
        background: white;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: center;
    }
    
    .meeting-btn:hover {
        border-color: #667eea;
        background: rgba(102, 126, 234, 0.05);
    }
    
    .meeting-btn.primary {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border-color: #28a745;
    }
    
    .meeting-btn.primary:hover {
        background: linear-gradient(135deg, #238643 0%, #1ea085 100%);
    }
    
    .meeting-btn.secondary {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
        color: white;
        border-color: #007bff;
    }
    
    .meeting-btn.secondary:hover {
        background: linear-gradient(135deg, #0066cc 0%, #004799 100%);
    }
    
    /* Message types display */
    .message-file {
        background: #e7f3ff;
        border: 1px solid #b3d9ff;
        border-radius: 8px;
        padding: 0.75rem;
        margin-top: 0.5rem;
    }
    
    .message-file a {
        color: #0066cc;
        text-decoration: none;
        font-weight: 500;
    }
    
    .message-file a:hover {
        text-decoration: underline;
    }
    
    .message-meeting {
        background: #f0f8ff;
        border: 1px solid #b3d4fc;
        border-radius: 8px;
        padding: 1rem;
        margin-top: 0.5rem;
    }
    
    .meeting-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.5rem;
    }
    
    .meeting-join-btn {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        border: none;
        padding: 0.4rem 1rem;
        border-radius: 6px;
        font-size: 0.8rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .meeting-join-btn:hover {
        background: linear-gradient(135deg, #238643 0%, #1ea085 100%);
    }
    
    /* Status indicators */
    .connection-status {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        z-index: 1050;
        backdrop-filter: blur(10px);
        transition: all 0.3s ease;
    }
    
    .connection-status.online {
        background: rgba(40, 167, 69, 0.9);
        color: white;
    }
    
    .connection-status.offline {
        background: rgba(220, 53, 69, 0.9);
        color: white;
    }
    
    .new-message-indicator {
        position: fixed;
        top: 70px;
        right: 20px;
        background: rgba(0, 123, 255, 0.95);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.8rem;
        display: none;
        z-index: 1050;
        backdrop-filter: blur(10px);
        animation: slideInRight 0.3s ease;
    }
    
    .typing-indicator {
        position: absolute;
        bottom: 1rem;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(102, 126, 234, 0.1);
        color: #667eea;
        padding: 0.4rem 1rem;
        border-radius: 20px;
        font-size: 0.75rem;
        display: none;
        backdrop-filter: blur(5px);
    }
    
    .refresh-button {
        background: transparent;
        border: 1px solid #e9ecef;
        color: #6c757d;
        border-radius: 8px;
        padding: 0.4rem 0.8rem;
        font-size: 0.8rem;
        transition: all 0.3s ease;
    }
    
    .refresh-button:hover {
        background: #f8f9fa;
        border-color: #667eea;
        color: #667eea;
    }
    
    /* Empty state */
    .empty-chat {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
        color: #6c757d;
        text-align: center;
        padding: 2rem;
    }
    
    .empty-chat-icon {
        font-size: 3rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }
    
    /* Animations */
    @keyframes messageSlide {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes slideInRight {
        from { opacity: 0; transform: translateX(100%); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    @keyframes newMessageGlow {
        0% { box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06); }
        50% { box-shadow: 0 4px 20px rgba(102, 126, 234, 0.3); }
        100% { box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06); }
    }
    
    .message-bubble.new-message .message-content-wrapper {
        animation: newMessageGlow 2s ease-in-out;
    }
    
    /* Image display in messages */
    .message-image {
        margin-top: 0.75rem;
    }
    
    .shared-image {
        max-width: 100%;
        max-height: 300px;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    .shared-image:hover {
        transform: scale(1.02);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }
    
    /* Image modal */
    .image-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        z-index: 9999;
        display: none;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }
    
    .image-modal img {
        max-width: 90%;
        max-height: 90%;
        border-radius: 12px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
    }
    
    .message-bubble.own.new-message .message-content-wrapper {
        animation: newMessageGlow 2s ease-in-out;
        box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
    }
    
    /* Responsive design */
    @media (max-width: 768px) {
        .chat-container {
            height: 400px;
        }
        
        .message-bubble {
            max-width: 90%;
        }
        
        .messages-area {
            padding: 1rem;
        }
        
        .message-form-container {
            padding: 1rem;
        }
    }
    
    /* Scrollbar styling */
    .chat-container::-webkit-scrollbar {
        width: 6px;
    }
    
    .chat-container::-webkit-scrollbar-track {
        background: transparent;
    }
    
    .chat-container::-webkit-scrollbar-thumb {
        background: rgba(102, 126, 234, 0.2);
        border-radius: 3px;
    }
    
    .chat-container::-webkit-scrollbar-thumb:hover {
        background: rgba(102, 126, 234, 0.4);
    }
</style>
<main class="container-fluid py-4">
    <!-- Status indicators -->
    <div class="new-message-indicator" id="newMessageIndicator">
        <i class="fas fa-bell me-1"></i> Nouveau message reçu!
    </div>
    
    <div class="connection-status online" id="connectionStatus">
        <i class="fas fa-circle me-1"></i> En ligne
    </div>

    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="bg-gradient-chat text-white rounded-3 p-4 shadow-sm">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-6 mb-2">
                            <i class="fas fa-comments me-3"></i>
                            Discussion - Exercice
                        </h1>
                        <p class="mb-0 opacity-75">
                            Communication en temps réel entre étudiant et enseignant
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="text-white-50">
                            <i class="fas fa-user me-2"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </div>
                        <div class="text-white-50">
                            <i class="fas fa-user-tag me-2"></i>
                            <?php echo ucfirst($user_role); ?>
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
                        <a href="<?php echo $user_role === 'student' ? 'student_dashboard.php' : 'teacher/index.php'; ?>" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <?php if ($user_role === 'student'): ?>
                        <li class="breadcrumb-item">
                            <a href="subjects.php" class="text-decoration-none">
                                <i class="fas fa-book me-1"></i>Matières
                            </a>
                        </li>
                        <?php if ($submission): ?>
                            <li class="breadcrumb-item">
                                <a href="exercises.php?module_id=<?php echo $submission['exercise_id']; ?>" class="text-decoration-none">
                                    <i class="fas fa-clipboard-list me-1"></i>Exercices
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li class="breadcrumb-item">
                            <a href="teacher/submissions.php" class="text-decoration-none">
                                <i class="fas fa-clipboard-check me-1"></i>Soumissions
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-comments me-1"></i>Discussion
                    </li>
                </ol>
            </nav>
        </div>
    </div>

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
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($submission): ?>
        <!-- Exercise Information Card -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="exercise-info-card">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4 class="mb-2 fw-bold text-dark">
                                <i class="fas fa-file-alt me-2 text-primary"></i>
                                <?php echo htmlspecialchars($submission['exercise_title']); ?>
                            </h4>
                            <div class="d-flex flex-wrap gap-4 text-muted">
                                <span>
                                    <i class="fas fa-user-graduate me-1"></i>
                                    <strong>Étudiant:</strong> <?php echo htmlspecialchars($submission['student_name']); ?>
                                </span>
                                <span>
                                    <i class="fas fa-chalkboard-teacher me-1"></i>
                                    <strong>Enseignant:</strong> <?php echo htmlspecialchars($submission['teacher_name']); ?>
                                </span>
                                <span>
                                    <i class="fas fa-calendar me-1"></i>
                                    <strong>Soumis le:</strong> <?php echo date('d/m/Y à H:i', strtotime($submission['submitted_at'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <button class="btn refresh-button" id="manualRefreshBtn" onclick="manualRefresh()">
                                <i class="fas fa-sync-alt me-1"></i> Actualiser
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chat Interface -->
        <div class="row">
            <div class="col-12">
                <div class="card chat-card">
                    <div class="chat-header">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-1 fw-bold text-dark">
                                    <i class="fas fa-comments me-2 text-primary"></i>
                                    Discussion en temps réel
                                </h5>
                                <small class="text-muted">
                                    <span id="messageCount"><?php echo count($messages); ?></span> message(s) • Mise à jour automatique
                                </small>
                            </div>
                            <div class="text-muted">
                                <i class="fas fa-circle text-success me-1" style="font-size: 0.6rem;"></i>
                                <small>En ligne</small>
                            </div>
                        </div>
                    </div>

                    <div class="chat-container" id="chatContainer">
                        <div class="messages-area">
                            <?php if (empty($messages)): ?>
                                <div class="empty-chat" id="noMessagesText">
                                    <div class="empty-chat-icon">
                                        <i class="fas fa-comments"></i>
                                    </div>
                                    <h5>Aucun message pour le moment</h5>
                                    <p>Démarrez la conversation en envoyant votre premier message.</p>
                                </div>
                            <?php else: ?>
                                <div id="messagesContainer">
                                    <?php foreach ($messages as $message): ?>
                                        <div class="message-bubble <?php echo $message['sender_id'] == $user_id ? 'own' : 'other'; ?>" data-message-id="<?php echo $message['id']; ?>">
                                            <div class="message-content-wrapper">
                                                <?php if ($message['sender_id'] != $user_id): ?>
                                                    <div class="message-header">
                                                        <?php echo htmlspecialchars($message['sender_name']); ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty(trim($message['message_text']))): ?>
                                                    <div class="message-text">
                                                        <?php echo nl2br(htmlspecialchars($message['message_text'])); ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($message['message_type'] === 'file' && $message['file_path']): ?>
                                                    <?php 
                                                        $file_ext = strtolower(pathinfo($message['file_path'], PATHINFO_EXTENSION));
                                                        $image_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                                                        $is_image = in_array($file_ext, $image_extensions);
                                                    ?>
                                                    
                                                    <?php if ($is_image): ?>
                                                        <div class="message-image">
                                                            <img src="<?php echo htmlspecialchars($message['file_path']); ?>" 
                                                                 alt="Image partagée" 
                                                                 class="shared-image" 
                                                                 loading="lazy"
                                                                 onclick="openImageModal('<?php echo htmlspecialchars($message['file_path']); ?>')">
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="message-file">
                                                            <i class="fas fa-paperclip me-2"></i>
                                                            <a href="<?php echo htmlspecialchars($message['file_path']); ?>" target="_blank" download>
                                                                <?php echo htmlspecialchars(basename($message['file_path'])); ?>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                <?php if (in_array($message['message_type'], ['meeting_scheduled', 'meeting_instant']) && $message['meeting_link']): ?>
                                                    <div class="message-meeting">
                                                        <div class="meeting-info">
                                                            <div>
                                                                <strong>
                                                                    <?php if ($message['message_type'] === 'meeting_instant'): ?>
                                                                        <i class="fas fa-video me-1"></i> Réunion immédiate
                                                                    <?php else: ?>
                                                                        <i class="fas fa-calendar me-1"></i> Réunion programmée
                                                                    <?php endif; ?>
                                                                </strong>
                                                                <?php if ($message['meeting_datetime']): ?>
                                                                    <br><small class="text-muted">
                                                                        <?php echo date('d/m/Y à H:i', strtotime($message['meeting_datetime'])); ?>
                                                                    </small>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div>
                                                                <a href="<?php echo htmlspecialchars($message['meeting_link']); ?>" 
                                                                   target="_blank" 
                                                                   class="meeting-join-btn">
                                                                    <i class="fas fa-external-link-alt me-1"></i>
                                                                    Rejoindre
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <div class="message-time">
                                                    <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="typing-indicator" id="typingIndicator">
                            <i class="fas fa-ellipsis-h fa-pulse me-1"></i> Chargement des nouveaux messages...
                        </div>
                    </div>

                    <div class="message-form-container">
                        <?php if ($user_role === 'teacher'): ?>
                            <!-- Teacher Response Options -->
                            <div class="response-options">
                                <div class="response-option active" data-type="text">
                                    <i class="fas fa-comment"></i>
                                    <span>Message texte</span>
                                </div>
                                <div class="response-option" data-type="file">
                                    <i class="fas fa-paperclip"></i>
                                    <span>Joindre fichier</span>
                                </div>
                                <div class="response-option" data-type="meeting">
                                    <i class="fas fa-video"></i>
                                    <span>Planifier réunion</span>
                                </div>
                            </div>

                            <!-- File Upload Area (hidden by default) -->
                            <div class="file-upload-area" id="fileUploadArea">
                                <div class="file-upload-icon">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <div class="file-upload-text">
                                    <strong>Glissez-déposez un fichier ici</strong><br>
                                    <small>ou cliquez pour sélectionner (PDF, DOC, DOCX, JPG, PNG - max 10MB)</small>
                                </div>
                                <button type="button" class="file-upload-button" onclick="document.getElementById('messageFileInput').click()">
                                    Sélectionner un fichier
                                </button>
                                <div class="selected-file" id="selectedFile">
                                    <i class="fas fa-file me-2"></i>
                                    <span class="file-name"></span>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="clearSelectedFile()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Meeting Options (hidden by default) -->
                            <div class="meeting-options" id="meetingOptions">
                                <h6><i class="fas fa-video me-2"></i>Options de réunion</h6>
                                <p class="text-muted mb-3">Choisissez comment vous souhaitez organiser la réunion avec l'étudiant.</p>
                                
                                <div class="meeting-buttons">
                                    <div class="meeting-btn primary" onclick="startInstantMeeting()">
                                        <i class="fas fa-video mb-2"></i>
                                        <div><strong>Réunion immédiate</strong></div>
                                        <small>Démarrer maintenant</small>
                                    </div>
                                    <div class="meeting-btn secondary" onclick="scheduleMeeting()">
                                        <i class="fas fa-calendar-plus mb-2"></i>
                                        <div><strong>Planifier réunion</strong></div>
                                        <small>Choisir date/heure</small>
                                    </div>
                                </div>
                                
                                <!-- Scheduling form (hidden by default) -->
                                <div class="mt-3" id="scheduleForm" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label">Date</label>
                                            <input type="date" class="form-control" id="meetingDate" min="<?php echo date('Y-m-d'); ?>" />
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Heure</label>
                                            <input type="time" class="form-control" id="meetingTime" />
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-primary btn-sm" onclick="confirmScheduledMeeting()">
                                            <i class="fas fa-check me-1"></i> Confirmer
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm ms-2" onclick="cancelScheduling()">
                                            Annuler
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Message Form -->
                        <form method="POST" id="messageForm" enctype="multipart/form-data">
                            <input type="hidden" name="submission_id" value="<?php echo $submission_id; ?>" />
                            <input type="hidden" name="message_type" id="messageType" value="text" />
                            <input type="hidden" name="meeting_datetime" id="meetingDatetime" />
                            <input type="hidden" name="meeting_link" id="meetingLink" />
                            <input type="file" name="message_file" id="messageFileInput" class="file-upload-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" />
                            
                            <div class="message-input-wrapper">
                                <textarea name="message_text" 
                                          id="message_text" 
                                          class="form-control message-input" 
                                          rows="2"
                                          placeholder="<?php echo $user_role === 'teacher' ? 'Rédigez votre réponse... (Entrée pour envoyer, Maj+Entrée pour nouvelle ligne)' : 'Tapez votre message... (Entrée pour envoyer, Maj+Entrée pour nouvelle ligne)'; ?>"
                                          required></textarea>
                                <button type="submit" class="send-button" id="sendButton">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="row">
            <div class="col-12">
                <div class="card chat-card">
                    <div class="card-body text-center py-5">
                        <div class="mb-4">
                            <div class="display-1 text-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                        <h3 class="text-muted mb-3">Discussion non trouvée</h3>
                        <p class="text-muted">
                            La discussion demandée n'existe pas ou vous n'y avez pas accès.
                        </p>
                        <a href="<?php echo $user_role === 'student' ? 'student_dashboard.php' : 'teacher/index.php'; ?>" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Retour au tableau de bord
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let lastMessageId = <?php echo !empty($messages) ? max(array_column($messages, 'id')) : 0; ?>;
        let messageCount = <?php echo count($messages); ?>;
        let pollingInterval;
        let isPolling = false;
        let isUserTyping = false;
        let connectionRetries = 0;
        let maxRetries = 3;
        
        // Auto-scroll to bottom with smooth animation
        function scrollToBottom(smooth = true) {
            const chatContainer = document.getElementById('chatContainer');
            if (chatContainer) {
                chatContainer.scrollTo({
                    top: chatContainer.scrollHeight,
                    behavior: smooth ? 'smooth' : 'auto'
                });
            }
        }
        
        // Update connection status
        function updateConnectionStatus(isOnline) {
            const statusEl = document.getElementById('connectionStatus');
            if (isOnline) {
                statusEl.className = 'connection-status online';
                statusEl.innerHTML = '<i class="fas fa-circle me-1"></i> En ligne';
                connectionRetries = 0;
            } else {
                statusEl.className = 'connection-status offline';
                statusEl.innerHTML = '<i class="fas fa-exclamation-circle me-1"></i> Hors ligne';
            }
        }
        
        // Show/hide indicators
        function showIndicator(indicatorId, duration = 3000) {
            const indicator = document.getElementById(indicatorId);
            if (indicator) {
                indicator.style.display = 'block';
                if (duration > 0) {
                    setTimeout(() => {
                        indicator.style.display = 'none';
                    }, duration);
                }
            }
        }
        
        function hideIndicator(indicatorId) {
            const indicator = document.getElementById(indicatorId);
            if (indicator) {
                indicator.style.display = 'none';
            }
        }
        
        // Add new message to chat
        function addMessageToChat(message) {
            const messagesContainer = document.getElementById('messagesContainer');
            const noMessagesText = document.getElementById('noMessagesText');
            
            // Hide "no messages" text if it exists
            if (noMessagesText) {
                noMessagesText.style.display = 'none';
            }
            
            // Create messages container if it doesn't exist
            if (!messagesContainer) {
                const newContainer = document.createElement('div');
                newContainer.id = 'messagesContainer';
                document.querySelector('.messages-area').appendChild(newContainer);
            }
            
            // Create message HTML with support for different types
            let messageContentExtra = '';
            
            // Add file attachment if present
            if (message.message_type === 'file' && message.file_path) {
                const fileName = message.file_path.split('/').pop();
                const fileExt = fileName.split('.').pop().toLowerCase();
                const imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
                const isImage = imageExtensions.includes(fileExt);
                
                if (isImage) {
                    messageContentExtra += `
                        <div class="message-image">
                            <img src="${escapeHtml(message.file_path)}" 
                                 alt="Image partagée" 
                                 class="shared-image" 
                                 loading="lazy"
                                 onclick="openImageModal('${escapeHtml(message.file_path)}')">
                        </div>
                    `;
                } else {
                    messageContentExtra += `
                        <div class="message-file">
                            <i class="fas fa-paperclip me-2"></i>
                            <a href="${escapeHtml(message.file_path)}" target="_blank" download>
                                ${escapeHtml(fileName)}
                            </a>
                        </div>
                    `;
                }
            }
            
            // Add meeting info if present
            if ((message.message_type === 'meeting_scheduled' || message.message_type === 'meeting_instant') && message.meeting_link) {
                const meetingIcon = message.message_type === 'meeting_instant' ? 'fas fa-video' : 'fas fa-calendar';
                const meetingText = message.message_type === 'meeting_instant' ? 'Réunion immédiate' : 'Réunion programmée';
                let meetingDateTime = '';
                
                if (message.meeting_datetime) {
                    const meetingDate = new Date(message.meeting_datetime);
                    meetingDateTime = `<br><small class="text-muted">${meetingDate.toLocaleDateString('fr-FR')} à ${meetingDate.toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'})}</small>`;
                }
                
                messageContentExtra += `
                    <div class="message-meeting">
                        <div class="meeting-info">
                            <div>
                                <strong><i class="${meetingIcon} me-1"></i> ${meetingText}</strong>
                                ${meetingDateTime}
                            </div>
                            <div>
                                <a href="${escapeHtml(message.meeting_link)}" target="_blank" class="meeting-join-btn">
                                    <i class="fas fa-external-link-alt me-1"></i> Rejoindre
                                </a>
                            </div>
                        </div>
                    </div>
                `;
            }
            
            const messageHtml = `
                <div class="message-bubble ${message.is_own ? 'own' : 'other'} new-message" data-message-id="${message.id}">
                    <div class="message-content-wrapper">
                        ${!message.is_own ? `<div class="message-header">${escapeHtml(message.sender_name)}</div>` : ''}
                        ${message.message_text && message.message_text.trim() ? 
                            `<div class="message-text">${escapeHtml(message.message_text).replace(/\n/g, '<br>')}</div>` : 
                            ''
                        }
                        ${messageContentExtra}
                        <div class="message-time">${new Date(message.created_at).toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'})}</div>
                    </div>
                </div>
            `;
            
            // Add to container
            const container = document.getElementById('messagesContainer') || document.querySelector('.messages-area');
            container.insertAdjacentHTML('beforeend', messageHtml);
            
            // Update message count
            messageCount++;
            document.getElementById('messageCount').textContent = messageCount;
            
            // Show new message indicator if not own message
            if (!message.is_own) {
                showIndicator('newMessageIndicator', 5000);
            }
            
            // Don't auto-scroll to bottom - keep current position for modern UX
            // scrollToBottom(true);
            
            // Remove new-message animation after delay
            setTimeout(() => {
                const messageEl = document.querySelector(`[data-message-id="${message.id}"]`);
                if (messageEl) {
                    messageEl.classList.remove('new-message');
                }
            }, 2000);
        }
        
        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Check for new messages via AJAX
        async function checkForNewMessages() {
            if (isPolling) return;
            
            try {
                isPolling = true;
                showIndicator('typingIndicator', 0);
                
                const response = await fetch(`ajax-get-messages.php?submission_id=<?php echo $submission_id; ?>&last_message_id=${lastMessageId}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success && data.messages && data.messages.length > 0) {
                    // Add new messages to chat
                    data.messages.forEach(message => {
                        addMessageToChat(message);
                        lastMessageId = Math.max(lastMessageId, message.id);
                    });
                }
                
                updateConnectionStatus(true);
                
            } catch (error) {
                console.error('Error checking for new messages:', error);
                connectionRetries++;
                
                if (connectionRetries >= maxRetries) {
                    updateConnectionStatus(false);
                    clearInterval(pollingInterval);
                    // Retry after 30 seconds
                    setTimeout(startPolling, 30000);
                }
            } finally {
                isPolling = false;
                hideIndicator('typingIndicator');
            }
        }
        
        // Start polling for new messages
        function startPolling() {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
            
            // Poll every 2 seconds when user is active, every 5 seconds when idle
            const pollInterval = document.hasFocus() && !isUserTyping ? 2000 : 5000;
            
            pollingInterval = setInterval(() => {
                if (!document.hidden && !isUserTyping) {
                    checkForNewMessages();
                }
            }, pollInterval);
            
            updateConnectionStatus(true);
        }
        
        // Manual refresh function
        function manualRefresh() {
            const btn = document.getElementById('manualRefreshBtn');
            const originalHtml = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Actualisation...';
            btn.disabled = true;
            
            checkForNewMessages().finally(() => {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            });
        }
        
        // Form submission handling
        document.getElementById('messageForm').addEventListener('submit', function(e) {
            const sendButton = document.getElementById('sendButton');
            const messageText = document.getElementById('message_text').value.trim();
            const fileInput = document.getElementById('messageFileInput');
            const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
            
            // Require either text or file
            if (!messageText && !hasFile) {
                e.preventDefault();
                alert('Veuillez saisir un message ou sélectionner un fichier.');
                return;
            }
            
            // Show loading state
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi...';
            sendButton.disabled = true;
            
            // Stop polling temporarily
            clearInterval(pollingInterval);
            
            // Restart polling after form submission (page will reload)
            setTimeout(() => {
                startPolling();
            }, 1000);
        });
        
        // Track typing state and handle Enter key
        let typingTimeout;
        const messageInput = document.getElementById('message_text');
        
        messageInput.addEventListener('input', function() {
            isUserTyping = true;
            clearTimeout(typingTimeout);
            
            typingTimeout = setTimeout(() => {
                isUserTyping = false;
            }, 1000);
        });
        
        // Handle Enter key to send message (Shift+Enter for new line)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                
                // Get form elements
                const sendButton = document.getElementById('sendButton');
                const messageText = messageInput.value.trim();
                const fileInput = document.getElementById('messageFileInput');
                const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
                
                // Check if send button is enabled and we have content to send
                if (!sendButton.disabled && (messageText || hasFile)) {
                    // Directly click the send button to trigger all the same logic
                    sendButton.click();
                } else if (!messageText && !hasFile) {
                    // Show validation message if no content
                    alert('Veuillez saisir un message ou sélectionner un fichier.');
                }
            }
        });
        
        // Mark exercise message notifications as read when viewing chat
        function markChatNotificationsAsRead() {
            const submissionId = <?php echo json_encode($submission_id); ?>;
            if (submissionId) {
                fetch('<?php echo dirname($_SERVER['PHP_SELF']) === '/' ? '' : dirname($_SERVER['PHP_SELF']); ?>/ajax-mark-chat-notifications-read.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `submission_id=${submissionId}`
                }).catch(error => {
                    console.error('Error marking chat notifications as read:', error);
                });
            }
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Only scroll to bottom on initial load if there are messages
            const messagesContainer = document.getElementById('messagesContainer');
            if (messagesContainer && messagesContainer.children.length > 0) {
                scrollToBottom(false);
            }
            
            // Mark chat-related notifications as read when user views the chat
            markChatNotificationsAsRead();
            
            startPolling();
            
            // Focus on message input
            const messageInput = document.getElementById('message_text');
            if (messageInput) {
                messageInput.focus();
            }
        });
        
        // Handle page visibility changes
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(pollingInterval);
            } else {
                startPolling();
                // Check immediately when page becomes visible
                setTimeout(checkForNewMessages, 500);
            }
        });
        
        // Handle window focus/blur for optimized polling
        window.addEventListener('focus', function() {
            startPolling();
            setTimeout(checkForNewMessages, 200);
        });
        
        window.addEventListener('blur', function() {
            // Keep polling but less frequently when window loses focus
            startPolling();
        });
        
        // Handle online/offline events
        window.addEventListener('online', function() {
            updateConnectionStatus(true);
            startPolling();
            setTimeout(checkForNewMessages, 500);
        });
        
        window.addEventListener('offline', function() {
            updateConnectionStatus(false);
            clearInterval(pollingInterval);
        });
        
        // Teacher response options functions
        document.addEventListener('DOMContentLoaded', function() {
            // Response option switcher
            document.querySelectorAll('.response-option').forEach(option => {
                option.addEventListener('click', function() {
                    const type = this.dataset.type;
                    
                    // Update active state
                    document.querySelectorAll('.response-option').forEach(opt => opt.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update message type
                    document.getElementById('messageType').value = type;
                    
                    // Show/hide relevant sections
                    document.getElementById('fileUploadArea').classList.toggle('show', type === 'file');
                    document.getElementById('meetingOptions').classList.toggle('show', type === 'meeting');
                    
                    // Update placeholder text
                    const messageInput = document.getElementById('message_text');
                    if (type === 'file') {
                        messageInput.placeholder = 'Message optionnel avec le fichier... (Entrée pour envoyer)';
                        messageInput.required = false;
                    } else if (type === 'meeting') {
                        messageInput.placeholder = 'Message optionnel avec l\'invitation... (Entrée pour envoyer)';
                        messageInput.required = false;
                    } else {
                        messageInput.placeholder = '<?php echo $user_role === 'teacher' ? 'Rédigez votre réponse... (Entrée pour envoyer, Maj+Entrée pour nouvelle ligne)' : 'Tapez votre message... (Entrée pour envoyer, Maj+Entrée pour nouvelle ligne)'; ?>';
                        messageInput.required = true;
                    }
                });
            });
            
            // File upload handling
            const fileInput = document.getElementById('messageFileInput');
            const fileUploadArea = document.getElementById('fileUploadArea');
            const selectedFile = document.getElementById('selectedFile');
            
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    if (this.files.length > 0) {
                        const file = this.files[0];
                        selectedFile.querySelector('.file-name').textContent = file.name;
                        selectedFile.classList.add('show');
                    }
                });
                
                // Drag and drop functionality
                fileUploadArea.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    this.classList.add('dragover');
                });
                
                fileUploadArea.addEventListener('dragleave', function(e) {
                    e.preventDefault();
                    this.classList.remove('dragover');
                });
                
                fileUploadArea.addEventListener('drop', function(e) {
                    e.preventDefault();
                    this.classList.remove('dragover');
                    
                    const files = e.dataTransfer.files;
                    if (files.length > 0) {
                        // Create a new DataTransfer to set files on the input
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(files[0]);
                        fileInput.files = dataTransfer.files;
                        
                        const file = files[0];
                        selectedFile.querySelector('.file-name').textContent = file.name;
                        selectedFile.classList.add('show');
                    }
                });
            }
        });
        
        // Clear selected file
        function clearSelectedFile() {
            document.getElementById('messageFileInput').value = '';
            document.getElementById('selectedFile').classList.remove('show');
        }
        
        // Start instant meeting
        function startInstantMeeting() {
            document.getElementById('messageType').value = 'meeting_instant';
            document.getElementById('meetingDatetime').value = new Date().toISOString().slice(0, 19).replace('T', ' ');
            
            // Auto-submit the form
            const messageInput = document.getElementById('message_text');
            if (!messageInput.value.trim()) {
                messageInput.value = 'Réunion immédiate démarrée - Cliquez pour rejoindre !';
            }
            document.getElementById('messageForm').submit();
        }
        
        // Show scheduling form
        function scheduleMeeting() {
            document.getElementById('scheduleForm').style.display = 'block';
            
            // Set minimum date to today
            const today = new Date();
            document.getElementById('meetingDate').value = today.toISOString().split('T')[0];
            
            // Set default time to 1 hour from now
            const oneHourFromNow = new Date(today.getTime() + 60 * 60 * 1000);
            document.getElementById('meetingTime').value = oneHourFromNow.toTimeString().slice(0, 5);
        }
        
        // Confirm scheduled meeting
        function confirmScheduledMeeting() {
            const date = document.getElementById('meetingDate').value;
            const time = document.getElementById('meetingTime').value;
            
            if (!date || !time) {
                alert('Veuillez sélectionner une date et une heure.');
                return;
            }
            
            const datetime = date + ' ' + time + ':00';
            document.getElementById('messageType').value = 'meeting_scheduled';
            document.getElementById('meetingDatetime').value = datetime;
            
            // Auto-submit the form
            const messageInput = document.getElementById('message_text');
            if (!messageInput.value.trim()) {
                const formattedDate = new Date(datetime).toLocaleDateString('fr-FR');
                const formattedTime = new Date(datetime).toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'});
                messageInput.value = `Réunion programmée pour le ${formattedDate} à ${formattedTime}`;
            }
            document.getElementById('messageForm').submit();
        }
        
        // Cancel scheduling
        function cancelScheduling() {
            document.getElementById('scheduleForm').style.display = 'none';
        }
        
        // Update form submission to handle file uploads
        document.getElementById('messageForm').addEventListener('submit', function(e) {
            const messageType = document.getElementById('messageType').value;
            const fileInput = document.getElementById('messageFileInput');
            
            // Validate file selection for file uploads
            if (messageType === 'file' && (!fileInput || !fileInput.files.length)) {
                e.preventDefault();
                alert('Veuillez sélectionner un fichier à envoyer.');
                return;
            }
            
            // Show loading state
            const sendButton = document.getElementById('sendButton');
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            sendButton.disabled = true;
            
            // Stop polling temporarily
            clearInterval(pollingInterval);
            
            // Form will submit normally with all data including file
        });
        
        // Open image in modal
        function openImageModal(imageSrc) {
            const modal = document.getElementById('imageModal') || createImageModal();
            const modalImg = modal.querySelector('img');
            modalImg.src = imageSrc;
            modal.style.display = 'flex';
        }
        
        // Create image modal if it doesn't exist
        function createImageModal() {
            const modal = document.createElement('div');
            modal.id = 'imageModal';
            modal.className = 'image-modal';
            modal.innerHTML = `<img src="" alt="Image agrandie">`;
            modal.onclick = function() {
                modal.style.display = 'none';
            };
            document.body.appendChild(modal);
            return modal;
        }
        
        // Initialize image modal when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createImageModal();
        });
    </script>

<?php
// Include footer
require_once 'includes/footer.php';
?>