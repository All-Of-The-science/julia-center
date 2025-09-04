<?php
/**
 * Student Interface for Viewing Recorded Sessions
 * YouTube-style layout with video player and session navigation
 */

require_once 'session_init.php';
require_once 'auth.php';

// Require student authentication
requireAuth();

// Get subject ID and session ID from URL parameters
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

// Get database connection (PDO connection from config.php)
$db = $pdo;
if (!$db) {
    if (function_exists('getDBConnection')) {
        $db = getDBConnection();
        if (!$db) {
            die("Database connection failed: Unable to establish connection");
        }
    } else {
        die("Database connection failed: PDO not available and connection function not found");
    }
}

// Get user's grade for filtering
$user_grade = getUserGradeId();

// Get subjects for current user's grade
$subjects_stmt = $db->prepare("
    SELECT id, name 
    FROM subjects 
    WHERE grade_id = ? 
    ORDER BY order_num ASC, name ASC
");
$subjects_stmt->execute([$user_grade]);
$subjects = $subjects_stmt->fetchAll();

// Initialize variables
$current_subject = null;
$recorded_sessions = [];
$current_session = null;

// If subject_id is provided, verify it belongs to user's grade
if ($subject_id > 0) {
    $subject_check = $db->prepare("
        SELECT id, name 
        FROM subjects 
        WHERE id = ? AND grade_id = ?
    ");
    $subject_check->execute([$subject_id, $user_grade]);
    $current_subject = $subject_check->fetch();
    
    if ($current_subject) {
        // Get recorded sessions for this subject
        $sessions_stmt = $db->prepare("
            SELECT 
                ls.id,
                ls.title,
                ls.description,
                ls.session_datetime,
                ls.recording_url,
                ls.pdf_path,
                ls.notes,
                s.name as subject_name,
                u.username as teacher_name
            FROM live_sessions ls
            JOIN subjects s ON ls.subject_id = s.id
            JOIN users u ON ls.teacher_id = u.id
            WHERE ls.subject_id = ? 
              AND ls.session_datetime < NOW()
              AND (ls.recording_url IS NOT NULL AND ls.recording_url != '' 
                   OR ls.pdf_path IS NOT NULL AND ls.pdf_path != '')
            ORDER BY ls.session_datetime DESC
        ");
        $sessions_stmt->execute([$subject_id]);
        $recorded_sessions = $sessions_stmt->fetchAll();
        
        // Get current session or default to first session
        if ($session_id > 0) {
            foreach ($recorded_sessions as $session) {
                if ($session['id'] == $session_id) {
                    $current_session = $session;
                    break;
                }
            }
        }
        
        // If no specific session selected or invalid session, use first available
        if (!$current_session && !empty($recorded_sessions)) {
            $current_session = $recorded_sessions[0];
        }
    } else {
        $subject_id = 0; // Reset if invalid
    }
}

// Helper function to extract video ID from URL
function getVideoId($url, $type = 'youtube') {
    if ($type === 'youtube') {
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url, $matches)) {
            return $matches[1];
        }
    } elseif ($type === 'vimeo') {
        if (preg_match('/vimeo\.com\/(\d+)/', $url, $matches)) {
            return $matches[1];
        }
    }
    return null;
}

// Set current page for navigation
$current_page = 'recorded-sessions';

// Include header
require_once 'includes/header.php';
?>

<?php if ($subject_id == 0): ?>
    <!-- Subject Selection Page -->
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h2 text-primary">
                        <i class="fas fa-video me-2"></i>
                        Sessions Enregistrées
                    </h1>
                    <div class="btn-toolbar">
                        <a href="student_dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Retour au Tableau de Bord
                        </a>
                    </div>
                </div>

                <!-- Subject Selection Grid -->
                <div class="card border-0 shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-book me-2"></i>
                            Choisissez une Matière
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if (empty($subjects)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                <h4 class="text-muted">Aucune matière disponible</h4>
                                <p class="text-muted">Il n'y a aucune matière disponible pour votre niveau.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($subjects as $subject): ?>
                                    <div class="col-md-6 col-lg-4 col-xl-3 mb-4">
                                        <div class="subject-card h-100" onclick="location.href='?subject_id=<?= $subject['id'] ?>'">
                                            <div class="card-body text-center p-4">
                                                <div class="subject-icon mb-3">
                                                    <i class="fas fa-play-circle fa-3x text-primary"></i>
                                                </div>
                                                <h5 class="card-title mb-3"><?= htmlspecialchars($subject['name']) ?></h5>
                                                <div class="btn btn-primary btn-sm w-100">
                                                    <i class="fas fa-video me-1"></i>
                                                    Voir les Sessions
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- YouTube-style Video Player Layout -->
    <div class="video-page-container">
        <!-- Top Navigation Bar -->
        <div class="video-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item">
                                    <a href="recorded-sessions.php" class="text-decoration-none">
                                        <i class="fas fa-video me-1"></i>Sessions Enregistrées
                                    </a>
                                </li>
                                <li class="breadcrumb-item active">
                                    <?= htmlspecialchars($current_subject['name']) ?>
                                </li>
                            </ol>
                        </nav>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="recorded-sessions.php" class="btn btn-outline-secondary btn-sm me-2">
                            <i class="fas fa-arrow-left me-1"></i>Changer de Matière
                        </a>
                        <a href="student_dashboard.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-home me-1"></i>Accueil
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($recorded_sessions)): ?>
            <!-- No Sessions Available -->
            <div class="container-fluid mt-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="text-center py-5">
                            <i class="fas fa-video-slash fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">Aucune Session Enregistrée</h3>
                            <p class="text-muted mb-4">
                                Il n'y a pas encore de sessions enregistrées pour 
                                <strong><?= htmlspecialchars($current_subject['name']) ?></strong>.
                            </p>
                            <a href="recorded-sessions.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-1"></i>Choisir une Autre Matière
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- YouTube-style Layout -->
            <div class="video-layout">
                <!-- Main Video Player (Left Side - 70%) -->
                <div class="video-player-section">
                    <div class="video-container">
                        <?php if ($current_session): ?>
                            <div class="video-wrapper" id="videoWrapper">
                                <?php if (!empty($current_session['recording_url'])): ?>
                                    <?php
                                    $recording_url = $current_session['recording_url'];
                                    $youtube_id = getVideoId($recording_url, 'youtube');
                                    $vimeo_id = getVideoId($recording_url, 'vimeo');
                                    ?>
                                    
                                    <?php if ($youtube_id): ?>
                                        <iframe 
                                            id="videoPlayer"
                                            src="https://www.youtube.com/embed/<?= htmlspecialchars($youtube_id) ?>?autoplay=0&rel=0&modestbranding=1" 
                                            frameborder="0" 
                                            allowfullscreen>
                                        </iframe>
                                    <?php elseif ($vimeo_id): ?>
                                        <iframe 
                                            id="videoPlayer"
                                            src="https://player.vimeo.com/video/<?= htmlspecialchars($vimeo_id) ?>?autoplay=0" 
                                            frameborder="0" 
                                            allowfullscreen>
                                        </iframe>
                                    <?php else: ?>
                                        <div class="video-placeholder">
                                            <i class="fas fa-external-link-alt fa-3x mb-3"></i>
                                            <h5>Lien Externe</h5>
                                            <p class="mb-3">Cette session utilise un lien externe</p>
                                            <a href="<?= htmlspecialchars($recording_url) ?>" 
                                               target="_blank" 
                                               class="btn btn-primary">
                                                <i class="fas fa-play me-1"></i>Ouvrir la Vidéo
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="video-placeholder">
                                        <i class="fas fa-file-pdf fa-3x mb-3"></i>
                                        <h5>Matériels Seulement</h5>
                                        <p class="mb-3">Cette session ne contient que des matériels PDF</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Video Info -->
                            <div class="video-info mt-3">
                                <h2 class="video-title" id="videoTitle">
                                    <?= htmlspecialchars($current_session['title']) ?>
                                </h2>
                                <div class="video-meta">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="video-details">
                                            <span class="teacher-name">
                                                <i class="fas fa-chalkboard-teacher me-1"></i>
                                                <?= htmlspecialchars($current_session['teacher_name']) ?>
                                            </span>
                                            <span class="session-date ms-3">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?= date('d/m/Y H:i', strtotime($current_session['session_datetime'])) ?>
                                            </span>
                                        </div>
                                        <div class="video-actions">
                                            <?php if (!empty($current_session['pdf_path'])): ?>
                                                <a href="uploads/recordings/<?= htmlspecialchars(basename($current_session['pdf_path'])) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-file-pdf me-1"></i>Matériels PDF
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Description -->
                                <?php if (!empty($current_session['description']) || !empty($current_session['notes'])): ?>
                                    <div class="video-description mt-3">
                                        <div class="description-content" id="descriptionContent">
                                            <?php if (!empty($current_session['description'])): ?>
                                                <p><strong>Description:</strong></p>
                                                <p><?= nl2br(htmlspecialchars($current_session['description'])) ?></p>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($current_session['notes'])): ?>
                                                <p><strong>Notes de l'enseignant:</strong></p>
                                                <p><?= nl2br(htmlspecialchars($current_session['notes'])) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Session List (Right Side - 30%) -->
                <div class="session-list-section">
                    <div class="session-list-header">
                        <h4>
                            <i class="fas fa-list me-2"></i>
                            Sessions (<?= count($recorded_sessions) ?>)
                        </h4>
                        <small class="text-muted"><?= htmlspecialchars($current_subject['name']) ?></small>
                    </div>
                    
                    <div class="session-list">
                        <?php foreach ($recorded_sessions as $index => $session): ?>
                            <div class="session-item <?= ($current_session && $session['id'] == $current_session['id']) ? 'active' : '' ?>" 
                                 onclick="loadSession(<?= $session['id'] ?>)">
                                <div class="session-thumbnail">
                                    <?php if (!empty($session['recording_url'])): ?>
                                        <?php
                                        $thumb_youtube_id = getVideoId($session['recording_url'], 'youtube');
                                        if ($thumb_youtube_id): ?>
                                            <img src="https://img.youtube.com/vi/<?= htmlspecialchars($thumb_youtube_id) ?>/mqdefault.jpg" 
                                                 alt="Thumbnail" class="img-fluid">
                                        <?php else: ?>
                                            <div class="video-thumb-placeholder">
                                                <i class="fas fa-video"></i>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="video-thumb-placeholder">
                                            <i class="fas fa-file-pdf"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($current_session && $session['id'] == $current_session['id']): ?>
                                        <div class="play-indicator">
                                            <i class="fas fa-play"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="session-details">
                                    <h6 class="session-title"><?= htmlspecialchars($session['title']) ?></h6>
                                    <div class="session-meta">
                                        <small><?= htmlspecialchars($session['teacher_name']) ?></small>
                                        <small><?= date('d/m/Y', strtotime($session['session_datetime'])) ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<style>
/* YouTube-style Layout Styles */
.video-page-container {
    min-height: calc(100vh - 80px);
    background: #f9f9f9;
}

.video-header {
    background: white;
    border-bottom: 1px solid #e3e3e3;
    padding: 1rem 0;
    margin-bottom: 0;
}

.breadcrumb {
    background: none;
    padding: 0;
    margin: 0;
    font-size: 0.9rem;
}

.breadcrumb-item a {
    color: #606060;
    text-decoration: none;
}

.breadcrumb-item a:hover {
    color: #1976d2;
}

.breadcrumb-item.active {
    color: #1976d2;
    font-weight: 500;
}

/* Subject Selection Styles */
.subject-card {
    background: white;
    border: 1px solid #e3e3e3;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    height: 100%;
}

.subject-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    border-color: #1976d2;
}

.subject-icon {
    opacity: 0.8;
    transition: all 0.3s ease;
}

.subject-card:hover .subject-icon {
    opacity: 1;
    transform: scale(1.1);
}

/* Video Layout */
.video-layout {
    display: flex;
    gap: 20px;
    padding: 20px;
    max-width: 1400px;
    margin: 0 auto;
}

.video-player-section {
    flex: 70%;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.video-container {
    padding: 0;
}

.video-wrapper {
    position: relative;
    width: 100%;
    padding-bottom: 56.25%; /* 16:9 aspect ratio */
    background: #000;
}

.video-wrapper iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.video-placeholder {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    color: white;
}

.video-info {
    padding: 20px;
}

.video-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: #212121;
    margin-bottom: 0.5rem;
}

.video-meta {
    color: #606060;
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.video-details span {
    margin-right: 1rem;
}

.video-description {
    background: #f9f9f9;
    border-radius: 8px;
    padding: 15px;
    margin-top: 15px;
}

.description-content {
    line-height: 1.6;
}

/* Session List Section */
.session-list-section {
    flex: 30%;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    max-height: calc(100vh - 150px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.session-list-header {
    padding: 20px;
    border-bottom: 1px solid #e3e3e3;
    background: #f8f9fa;
    flex-shrink: 0;
}

.session-list-header h4 {
    margin: 0 0 5px 0;
    color: #212121;
    font-size: 1.1rem;
}

.session-list {
    flex: 1;
    overflow-y: auto;
    padding: 10px;
}

.session-item {
    display: flex;
    padding: 12px;
    cursor: pointer;
    border-radius: 8px;
    margin-bottom: 8px;
    transition: all 0.2s ease;
    position: relative;
}

.session-item:hover {
    background: #f0f0f0;
}

.session-item.active {
    background: #e3f2fd;
    border-left: 4px solid #1976d2;
}

.session-thumbnail {
    width: 120px;
    height: 68px;
    margin-right: 12px;
    position: relative;
    border-radius: 6px;
    overflow: hidden;
    background: #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.session-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.video-thumb-placeholder {
    color: #999;
    font-size: 1.5rem;
}

.play-indicator {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0,0,0,0.8);
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
}

.session-details {
    flex: 1;
    min-width: 0;
}

.session-title {
    font-size: 0.9rem;
    font-weight: 600;
    color: #212121;
    margin-bottom: 6px;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.session-meta {
    font-size: 0.8rem;
    color: #606060;
}

.session-meta small {
    display: block;
    line-height: 1.4;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .video-layout {
        flex-direction: column;
        padding: 15px;
    }
    
    .video-player-section,
    .session-list-section {
        flex: none;
    }
    
    .session-list-section {
        max-height: 400px;
    }
}

@media (max-width: 768px) {
    .video-header .container-fluid .row {
        flex-direction: column;
        text-align: left;
    }
    
    .video-header .col-md-6:last-child {
        text-align: left;
        margin-top: 10px;
    }
    
    .video-layout {
        padding: 10px;
    }
    
    .video-meta .d-flex {
        flex-direction: column;
        align-items: flex-start !important;
    }
    
    .video-actions {
        margin-top: 10px;
    }
    
    .session-thumbnail {
        width: 80px;
        height: 45px;
    }
    
    .session-title {
        font-size: 0.85rem;
    }
}

/* Scrollbar Styling */
.session-list::-webkit-scrollbar {
    width: 8px;
}

.session-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.session-list::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

.session-list::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}
</style>

<script>
// JavaScript for video switching functionality
function loadSession(sessionId) {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('session_id', sessionId);
    window.location.href = currentUrl.toString();
}

// Auto-update URL when video changes (for better UX)
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scrolling for better navigation
    const sessionItems = document.querySelectorAll('.session-item');
    sessionItems.forEach(item => {
        item.addEventListener('click', function() {
            // Add loading state
            this.style.opacity = '0.7';
        });
    });
    
    // Auto-scroll to active session in list
    const activeSession = document.querySelector('.session-item.active');
    if (activeSession) {
        activeSession.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
});
</script>

<?php
// Include footer
require_once 'includes/footer.php';
?>