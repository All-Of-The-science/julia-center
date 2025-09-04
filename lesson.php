<?php
/**
 * Single Lesson Display - Enhanced YouTube-style Layout
 * Displays individual lesson with improved video player and navigation
 */

require_once 'config.php';
require_once 'auth.php';
require_once 'db_connect.php';

// Require user authentication
requireAuth();

// Get lesson ID from URL
$lesson_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get database connection
$db = getDBConnection();
if (!$db) {
    die("Database connection failed");
}

// Get user information
$user_role = getUserRole();
$user_grade = getUserGradeId();
$is_premium = isPremium();

// Initialize variables
$lesson = null;
$module_lessons = [];
$error_message = '';
$can_access = false;
$current_lesson = null;

// Helper function to extract video ID from YouTube/Vimeo URLs or detect R2 URLs
function getLessonVideoId($url, $type = 'youtube') {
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

// Helper function to detect if URL is a Cloudflare R2 or direct video URL
function isR2OrDirectVideo($url) {
    if (empty($url)) return false;
    
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) return false;
    
    $host = strtolower($host);
    
    // Check for R2 domains
    if (strpos($host, '.r2.cloudflarestorage.com') !== false ||
        strpos($host, 'r2.dev') !== false) {
        return true;
    }
    
    // Check for direct video file extensions
    if (preg_match('/\.(mp4|webm|ogg|avi|mov)$/i', $url)) {
        return true;
    }
    
    return false;
}

// Fetch lesson details
if ($lesson_id) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get lesson with module and subject information
            $stmt = $pdo->prepare("
                SELECT 
                    l.id,
                    l.title,
                    l.video_url,
                    l.pdf_path,
                    l.order_num,
                    l.created_at,
                    l.teacher_id,
                    m.id as module_id,
                    m.name as module_name,
                    s.id as subject_id,
                    s.name as subject_name,
                    g.id as grade_id,
                    g.name as grade_name,
                    u.username as teacher_name,
                    q.id as quiz_id,
                    q.title as quiz_title
                FROM lessons l
                JOIN modules m ON l.module_id = m.id
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                JOIN users u ON l.teacher_id = u.id
                LEFT JOIN quizzes q ON l.id = q.lesson_id
                WHERE l.id = ?
            ");
            
            $stmt->execute([$lesson_id]);
            $lesson = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($lesson) {
                // Check access permissions
                if ($user_role === 'manager' || $user_role === 'teacher') {
                    // Managers and teachers can access all lessons
                    $can_access = true;
                } else {
                    // Students can only access lessons from their grade level
                    $user_grade = getUserGrade();
                    if ($user_grade && $lesson['grade_id'] == $user_grade) {
                        $can_access = true;
                    }
                }
                
                // If access is granted, get navigation lessons for sidebar
                if ($can_access) {
                    // Get all lessons in the module for sidebar navigation
                    $stmt = $pdo->prepare("
                        SELECT l.id, l.title, l.order_num, l.video_url, l.pdf_path,
                               q.id as quiz_id, q.title as quiz_title
                        FROM lessons l 
                        LEFT JOIN quizzes q ON l.id = q.lesson_id
                        WHERE l.module_id = ?
                        ORDER BY l.order_num ASC, l.id ASC
                    ");
                    $stmt->execute([$lesson['module_id']]);
                    $module_lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    $current_lesson = $lesson;
                }
            } else {
                $error_message = "Leçon non trouvée.";
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération de la leçon.";
        error_log("Error fetching lesson: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<main class="container-fluid py-3">
    <!-- Breadcrumb Navigation -->
    <div class="row mb-3">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?php echo $user_role === 'student' ? 'student_dashboard.php' : ($user_role === 'teacher' ? 'teacher/index.php' : 'manager/index.php'); ?>" class="text-decoration-none">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="subjects.php" class="text-decoration-none">
                            <i class="fas fa-book me-1"></i>Matières
                        </a>
                    </li>
                    <?php if ($lesson): ?>
                        <li class="breadcrumb-item">
                            <a href="subject-details.php?id=<?php echo $lesson['subject_id']; ?>" class="text-decoration-none">
                                <i class="fas fa-book-open me-1"></i><?php echo htmlspecialchars($lesson['subject_name']); ?>
                            </a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="lessons.php?module_id=<?php echo $lesson['module_id']; ?>" class="text-decoration-none">
                                <i class="fas fa-list-alt me-1"></i><?php echo htmlspecialchars($lesson['module_name']); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-play-circle me-1"></i>Leçon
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

    <?php if (!$lesson || !$can_access): ?>
        <!-- Access Denied or Lesson Not Found -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <div class="text-muted mb-4">
                            <i class="fas fa-lock fa-4x opacity-50"></i>
                        </div>
                        <h4 class="text-muted mb-3">
                            <?php echo !$lesson ? 'Leçon non trouvée' : 'Accès non autorisé'; ?>
                        </h4>
                        <p class="text-muted mb-4">
                            <?php if (!$lesson): ?>
                                La leçon demandée n'existe pas.
                            <?php else: ?>
                                Cette leçon n'est pas disponible pour votre niveau d'étude.
                            <?php endif; ?>
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <a href="subjects.php" class="btn btn-primary btn-lg w-100 mb-3">
                                    <i class="fas fa-book me-2"></i>
                                    Voir les matières
                                </a>
                                <a href="<?php echo $user_role === 'student' ? 'student_dashboard.php' : ($user_role === 'teacher' ? 'teacher/index.php' : 'manager/index.php'); ?>" class="btn btn-outline-secondary w-100">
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
        <!-- YouTube-Style Lesson Layout -->
        <div class="video-layout">
            <!-- Video Player Section (70%) -->
            <div class="video-player-section">
                <!-- Current Lesson Title -->
                <div class="mb-3">
                    <h3 class="h4 mb-1"><?php echo htmlspecialchars($current_lesson['title']); ?></h3>
                    <div class="text-muted d-flex align-items-center flex-wrap">
                        <span class="me-3">
                            <i class="fas fa-book me-1"></i>
                            <?php echo htmlspecialchars($lesson['module_name']); ?>
                        </span>
                        <span class="me-3">
                            <i class="fas fa-user me-1"></i>
                            Professeur: <?php echo htmlspecialchars($lesson['teacher_name']); ?>
                        </span>
                        <span>
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo date('d/m/Y', strtotime($lesson['created_at'])); ?>
                        </span>
                    </div>
                </div>

                <!-- Video Player -->
                <?php if ($current_lesson['video_url']): ?>
                    <div class="video-wrapper mb-4">
                        <?php
                        $youtube_id = getLessonVideoId($current_lesson['video_url']);
                        $vimeo_id = getLessonVideoId($current_lesson['video_url'], 'vimeo');
                        $is_r2_or_direct = isR2OrDirectVideo($current_lesson['video_url']);
                        ?>
                        <?php if ($youtube_id): ?>
                            <iframe src="https://www.youtube.com/embed/<?php echo htmlspecialchars($youtube_id); ?>" 
                                    title="<?php echo htmlspecialchars($current_lesson['title']); ?>" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                                    allowfullscreen>
                            </iframe>
                        <?php elseif ($vimeo_id): ?>
                            <iframe src="https://player.vimeo.com/video/<?php echo htmlspecialchars($vimeo_id); ?>" 
                                    title="<?php echo htmlspecialchars($current_lesson['title']); ?>" 
                                    frameborder="0" 
                                    allow="autoplay; fullscreen; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                        <?php elseif ($is_r2_or_direct): ?>
                            <div class="r2-video-container">
                                <video class="r2-video-player" 
                                       preload="metadata" 
                                       controlslist="nodownload"
                                       data-lesson-title="<?php echo htmlspecialchars($current_lesson['title']); ?>"
                                       playsinline>
                                    <source src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" type="video/mp4">
                                    <source src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" type="video/webm">
                                    <source src="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" type="video/ogg">
                                </video>
                                
                                <!-- Custom Video Controls Overlay -->
                                <div class="video-controls-overlay" id="videoControlsOverlay">
                                    <div class="play-pause-btn" id="playPauseBtn">
                                        <i class="fas fa-play"></i>
                                    </div>
                                    
                                    <div class="video-info-overlay">
                                        <h4 class="video-title"><?php echo htmlspecialchars($current_lesson['title']); ?></h4>
                                        <p class="video-teacher">Par <?php echo htmlspecialchars($lesson['teacher_name']); ?></p>
                                    </div>
                                    
                                    <div class="loading-spinner" id="loadingSpinner">
                                        <div class="spinner-border text-light" role="status">
                                            <span class="visually-hidden">Chargement...</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Video Progress Bar -->
                                <div class="video-progress-container" id="videoProgressContainer">
                                    <div class="video-progress-bar" id="videoProgressBar"></div>
                                </div>
                                
                                <!-- Custom Controls Bar -->
                                <div class="custom-video-controls" id="customVideoControls">
                                    <div class="controls-left">
                                        <button class="control-btn play-pause" id="playPauseBtnControl">
                                            <i class="fas fa-play"></i>
                                        </button>
                                        <div class="volume-control">
                                            <button class="control-btn volume-btn" id="volumeBtn">
                                                <i class="fas fa-volume-up"></i>
                                            </button>
                                            <input type="range" class="volume-slider" id="volumeSlider" min="0" max="1" step="0.1" value="1">
                                        </div>
                                        <div class="time-display" id="timeDisplay">
                                            <span id="currentTime">0:00</span> / <span id="duration">0:00</span>
                                        </div>
                                    </div>
                                    <div class="controls-right">
                                        <button class="control-btn settings-btn" id="settingsBtn">
                                            <i class="fas fa-cog"></i>
                                        </button>
                                        <button class="control-btn fullscreen-btn" id="fullscreenBtn">
                                            <i class="fas fa-expand"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Settings Menu -->
                                <div class="video-settings-menu" id="videoSettingsMenu">
                                    <div class="settings-option">
                                        <label>Qualité:</label>
                                        <select class="quality-selector" id="qualitySelector">
                                            <option value="auto">Auto</option>
                                            <option value="1080p">1080p</option>
                                            <option value="720p">720p</option>
                                            <option value="480p">480p</option>
                                        </select>
                                    </div>
                                    <div class="settings-option">
                                        <label>Vitesse:</label>
                                        <select class="speed-selector" id="speedSelector">
                                            <option value="0.5">0.5x</option>
                                            <option value="0.75">0.75x</option>
                                            <option value="1" selected>Normal</option>
                                            <option value="1.25">1.25x</option>
                                            <option value="1.5">1.5x</option>
                                            <option value="2">2x</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="no-video-placeholder">
                                <i class="fas fa-video fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">Format vidéo non supporté</p>
                                <a href="<?php echo htmlspecialchars($current_lesson['video_url']); ?>" 
                                   target="_blank" 
                                   class="btn btn-outline-primary btn-sm mt-2">
                                    <i class="fas fa-external-link-alt me-1"></i>
                                    Voir la vidéo
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="video-wrapper mb-4">
                        <div class="no-video-placeholder">
                            <i class="fas fa-video fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">Aucune vidéo disponible pour cette leçon</p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Lesson Resources and Actions -->
                <div class="row g-3">
                    <?php if ($current_lesson['pdf_path']): ?>
                    <div class="col-md-6">
                        <div class="resource-card">
                            <div class="resource-icon">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                            <div class="resource-content">
                                <h6 class="mb-1">Document PDF</h6>
                                <p class="text-muted mb-2 small">Supports de cours à télécharger</p>
                                <a href="<?php echo htmlspecialchars($current_lesson['pdf_path']); ?>" 
                                   class="btn btn-warning btn-sm"
                                   target="_blank" download>
                                    <i class="fas fa-download me-1"></i>
                                    Télécharger
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($current_lesson['quiz_id']): ?>
                    <div class="col-md-6">
                        <div class="resource-card">
                            <div class="resource-icon">
                                <i class="fas fa-question-circle"></i>
                            </div>
                            <div class="resource-content">
                                <h6 class="mb-1">Quiz</h6>
                                <p class="text-muted mb-2 small"><?php echo htmlspecialchars($current_lesson['quiz_title']); ?></p>
                                <a href="take-quiz.php?quiz_id=<?php echo htmlspecialchars($current_lesson['quiz_id']); ?>" 
                                   class="btn btn-success btn-sm">
                                    <i class="fas fa-play me-1"></i>
                                    Commencer
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Lesson List Section (30%) -->
            <div class="lesson-list-section">
                <div class="lesson-list-header">
                    <h5 class="mb-0">
                        <i class="fas fa-list-alt me-2"></i>
                        Leçons - <?php echo htmlspecialchars($lesson['module_name']); ?>
                    </h5>
                    <small class="text-muted d-block mt-1">
                        <?php echo count($module_lessons); ?> leçon<?php echo count($module_lessons) > 1 ? 's' : ''; ?> disponible<?php echo count($module_lessons) > 1 ? 's' : ''; ?>
                    </small>
                </div>
                
                <div class="lesson-list">
                    <?php if (!empty($module_lessons)): ?>
                        <?php foreach ($module_lessons as $index => $module_lesson): ?>
                            <div class="lesson-item <?php echo ($module_lesson['id'] == $lesson_id) ? 'active' : ''; ?>" 
                                 onclick="loadLesson(<?php echo $module_lesson['id']; ?>)">
                                <div class="lesson-thumbnail">
                                    <?php 
                                    $video_id = getLessonVideoId($module_lesson['video_url']);
                                    $is_r2_video = isR2OrDirectVideo($module_lesson['video_url']);
                                    if ($video_id): 
                                    ?>
                                        <img src="https://img.youtube.com/vi/<?php echo htmlspecialchars($video_id); ?>/mqdefault.jpg" 
                                             alt="Aperçu de la leçon" 
                                             class="lesson-thumb-img">
                                        <div class="play-overlay">
                                            <i class="fas fa-play"></i>
                                        </div>
                                    <?php elseif ($is_r2_video): ?>
                                        <div class="lesson-thumb-placeholder r2-video-thumb">
                                            <i class="fas fa-play-circle"></i>
                                        </div>
                                        <div class="play-overlay">
                                            <i class="fas fa-play"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="lesson-thumb-placeholder">
                                            <i class="fas fa-video"></i>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($module_lesson['id'] == $lesson_id): ?>
                                        <div class="current-indicator">
                                            <i class="fas fa-play-circle"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="lesson-info">
                                    <div class="lesson-number"><?php echo $module_lesson['order_num']; ?></div>
                                    <h6 class="lesson-title"><?php echo htmlspecialchars($module_lesson['title']); ?></h6>
                                    
                                    <div class="lesson-meta">
                                        <?php if ($module_lesson['pdf_path']): ?>
                                            <span class="badge bg-warning me-1" title="PDF disponible">
                                                <i class="fas fa-file-pdf"></i>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($module_lesson['quiz_id']): ?>
                                            <span class="badge bg-success me-1" title="Quiz disponible">
                                                <i class="fas fa-question-circle"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-lessons">
                            <i class="fas fa-info-circle"></i>
                            <p>Aucune leçon disponible dans ce module</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="lesson-list-footer">
                    <a href="lessons.php?module_id=<?php echo $lesson['module_id']; ?>" class="btn btn-outline-primary btn-sm w-100 mb-2">
                        <i class="fas fa-list-alt me-2"></i>
                        Vue liste complète
                    </a>
                    <a href="subject-details.php?id=<?php echo $lesson['subject_id']; ?>" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="fas fa-book-open me-2"></i>
                        Retour au sujet
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<style>
/* YouTube-Style Lesson Layout */
.video-layout {
    display: flex;
    gap: 20px;
    min-height: 80vh;
}

/* R2/Direct Video Player Styling - YouTube-like Experience */
.r2-video-container {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: #000;
    border-radius: 12px;
    overflow: hidden;
    cursor: pointer;
}

.r2-video-player {
    width: 100%;
    height: 100%;
    object-fit: contain;
    background: #000;
}

.r2-video-player::-webkit-media-controls {
    display: none !important;
}

.r2-video-player::-webkit-media-controls-enclosure {
    display: none !important;
}

/* Video Controls Overlay */
.video-controls-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.3);
    transition: all 0.3s ease;
    opacity: 1;
    z-index: 10;
}

.video-controls-overlay.playing {
    opacity: 0;
}

.video-controls-overlay:hover {
    opacity: 1;
}

.play-pause-btn {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    font-size: 2rem;
    color: #333;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
}

.play-pause-btn:hover {
    background: white;
    transform: scale(1.1);
}

.video-info-overlay {
    position: absolute;
    bottom: 60px;
    left: 20px;
    color: white;
    z-index: 11;
}

.video-title {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 5px;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7);
}

.video-teacher {
    font-size: 0.9rem;
    opacity: 0.9;
    margin: 0;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.7);
}

.loading-spinner {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 12;
    display: none;
}

/* Custom Video Controls */
.custom-video-controls {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    height: 50px;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 15px;
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 15;
}

.r2-video-container:hover .custom-video-controls {
    opacity: 1;
}

.controls-left, .controls-right {
    display: flex;
    align-items: center;
    gap: 10px;
}

.control-btn {
    background: none;
    border: none;
    color: white;
    font-size: 1.1rem;
    cursor: pointer;
    padding: 5px;
    border-radius: 3px;
    transition: all 0.2s ease;
}

.control-btn:hover {
    background: rgba(255, 255, 255, 0.2);
}

.volume-control {
    display: flex;
    align-items: center;
    gap: 8px;
}

.volume-slider {
    width: 60px;
    height: 4px;
    background: rgba(255, 255, 255, 0.3);
    outline: none;
    border-radius: 2px;
}

.volume-slider::-webkit-slider-thumb {
    appearance: none;
    width: 12px;
    height: 12px;
    background: white;
    border-radius: 50%;
    cursor: pointer;
}

.time-display {
    color: white;
    font-size: 0.9rem;
    font-family: monospace;
}

/* Video Progress Bar */
.video-progress-container {
    position: absolute;
    bottom: 50px;
    left: 0;
    width: 100%;
    height: 6px;
    background: rgba(255, 255, 255, 0.3);
    cursor: pointer;
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 14;
}

.r2-video-container:hover .video-progress-container {
    opacity: 1;
}

.video-progress-bar {
    height: 100%;
    background: #ff0000;
    width: 0%;
    transition: width 0.1s ease;
    border-radius: 0 3px 3px 0;
}

/* Settings Menu */
.video-settings-menu {
    position: absolute;
    bottom: 60px;
    right: 15px;
    background: rgba(0, 0, 0, 0.9);
    border-radius: 8px;
    padding: 15px;
    min-width: 150px;
    display: none;
    z-index: 20;
}

.video-settings-menu.show {
    display: block;
}

.settings-option {
    margin-bottom: 10px;
    color: white;
    font-size: 0.9rem;
}

.settings-option label {
    display: block;
    margin-bottom: 5px;
}

.quality-selector, .speed-selector {
    width: 100%;
    padding: 5px;
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 4px;
    font-size: 0.9rem;
}

.quality-selector option, .speed-selector option {
    background: #333;
    color: white;
}

.r2-video-thumb {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .play-pause-btn {
        width: 60px;
        height: 60px;
        font-size: 1.5rem;
    }
    
    .video-title {
        font-size: 1rem;
    }
    
    .video-teacher {
        font-size: 0.8rem;
    }
    
    .custom-video-controls {
        height: 45px;
        padding: 0 10px;
    }
    
    .volume-slider {
        width: 40px;
    }
    
    .time-display {
        font-size: 0.8rem;
    }
}

.video-player-section {
    flex: 0 0 70%;
}

.lesson-list-section {
    flex: 0 0 30%;
    background: #f8f9fa;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    overflow: hidden;
    height: fit-content;
    max-height: 80vh;
    display: flex;
    flex-direction: column;
}

/* Video Player Styling */
.video-wrapper {
    position: relative;
    width: 100%;
    height: 0;
    padding-bottom: 56.25%; /* 16:9 aspect ratio */
    background: #000;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.video-wrapper iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border: none;
}

.no-video-placeholder {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

/* Resource Cards */
.resource-card {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.resource-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.resource-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.resource-content {
    flex: 1;
}

.resource-content h6 {
    margin: 0;
    color: #2c3e50;
    font-weight: 600;
}

/* Lesson List Styling */
.lesson-list-header {
    padding: 20px;
    background: white;
    border-bottom: 1px solid #e9ecef;
}

.lesson-list {
    flex: 1;
    overflow-y: auto;
    padding: 8px;
}

.lesson-list-footer {
    padding: 15px;
    background: white;
    border-top: 1px solid #e9ecef;
}

.lesson-item {
    display: flex;
    padding: 12px;
    margin-bottom: 8px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    background: white;
    border: 1px solid #e9ecef;
}

.lesson-item:hover {
    background: #f8f9fa;
    transform: translateX(4px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.lesson-item.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
}

.lesson-item.active .lesson-title {
    color: white;
}

.lesson-thumbnail {
    position: relative;
    width: 100px;
    height: 56px;
    border-radius: 6px;
    overflow: hidden;
    flex-shrink: 0;
    margin-right: 12px;
    background: #000;
}

.lesson-thumb-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.lesson-thumb-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #6c757d;
    color: white;
    font-size: 1.2rem;
}

.play-overlay {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: rgba(0, 0, 0, 0.7);
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
}

.current-indicator {
    position: absolute;
    top: 4px;
    right: 4px;
    background: #dc3545;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
}

.lesson-info {
    flex: 1;
    min-width: 0;
}

.lesson-number {
    display: inline-block;
    background: #e9ecef;
    color: #495057;
    border-radius: 4px;
    padding: 2px 6px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-bottom: 4px;
}

.lesson-item.active .lesson-number {
    background: rgba(255, 255, 255, 0.2);
    color: white;
}

.lesson-title {
    font-size: 0.9rem;
    font-weight: 600;
    margin: 0 0 8px 0;
    color: #2c3e50;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.lesson-meta {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}

.lesson-meta .badge {
    font-size: 0.65rem;
    padding: 2px 6px;
}

.no-lessons {
    text-align: center;
    padding: 40px 20px;
    color: #6c757d;
}

.no-lessons i {
    font-size: 2rem;
    margin-bottom: 10px;
    opacity: 0.5;
}

/* Buttons */
.btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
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
    color: #667eea;
}

.breadcrumb-item.active {
    color: #667eea;
    font-weight: 500;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .video-layout {
        flex-direction: column;
    }
    
    .video-player-section {
        flex: none;
    }
    
    .lesson-list-section {
        flex: none;
        max-height: 400px;
    }
}

@media (max-width: 768px) {
    .container-fluid {
        padding-left: 10px;
        padding-right: 10px;
    }
    
    .video-layout {
        gap: 15px;
    }
    
    .lesson-thumbnail {
        width: 80px;
        height: 45px;
    }
    
    .lesson-title {
        font-size: 0.85rem;
    }
    
    .resource-card {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .resource-icon {
        width: 40px;
        height: 40px;
        font-size: 1.2rem;
    }
}

@media (max-width: 576px) {
    .lesson-item {
        padding: 8px;
    }
    
    .lesson-thumbnail {
        width: 60px;
        height: 34px;
        margin-right: 8px;
    }
    
    .lesson-title {
        font-size: 0.8rem;
    }
    
    .lesson-list-header {
        padding: 15px;
    }
    
    .lesson-list-footer {
        padding: 10px;
    }
}
</style>

<script>
function loadLesson(lessonId) {
    window.location.href = 'lesson.php?id=' + lessonId;
}

// R2 Video Player Functionality
document.addEventListener('DOMContentLoaded', function() {
    const videoContainer = document.querySelector('.r2-video-container');
    const video = document.querySelector('.r2-video-player');
    const controlsOverlay = document.getElementById('videoControlsOverlay');
    const playPauseBtn = document.getElementById('playPauseBtn');
    const playPauseBtnControl = document.getElementById('playPauseBtnControl');
    const progressContainer = document.getElementById('videoProgressContainer');
    const progressBar = document.getElementById('videoProgressBar');
    const volumeBtn = document.getElementById('volumeBtn');
    const volumeSlider = document.getElementById('volumeSlider');
    const timeDisplay = document.getElementById('timeDisplay');
    const currentTimeSpan = document.getElementById('currentTime');
    const durationSpan = document.getElementById('duration');
    const settingsBtn = document.getElementById('settingsBtn');
    const settingsMenu = document.getElementById('videoSettingsMenu');
    const speedSelector = document.getElementById('speedSelector');
    const fullscreenBtn = document.getElementById('fullscreenBtn');
    const loadingSpinner = document.getElementById('loadingSpinner');
    
    if (!video || !videoContainer) return;
    
    let isPlaying = false;
    let controlsTimeout;
    
    // Initialize video player
    function initializePlayer() {
        video.load();
        updatePlayPauseIcon();
        
        // Show loading spinner
        loadingSpinner.style.display = 'block';
    }
    
    // Update play/pause icon
    function updatePlayPauseIcon() {
        const icon = isPlaying ? 'fas fa-pause' : 'fas fa-play';
        if (playPauseBtn) {
            playPauseBtn.querySelector('i').className = icon;
        }
        if (playPauseBtnControl) {
            playPauseBtnControl.querySelector('i').className = icon;
        }
    }
    
    // Format time display
    function formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const secs = Math.floor(seconds % 60);
        return `${minutes}:${secs.toString().padStart(2, '0')}`;
    }
    
    // Play/Pause functionality
    function togglePlayPause() {
        if (video.paused) {
            video.play();
        } else {
            video.pause();
        }
    }
    
    // Update progress bar
    function updateProgress() {
        if (video.duration) {
            const progressPercent = (video.currentTime / video.duration) * 100;
            progressBar.style.width = progressPercent + '%';
            
            if (currentTimeSpan) {
                currentTimeSpan.textContent = formatTime(video.currentTime);
            }
        }
    }
    
    // Seek video
    function seekVideo(e) {
        if (video.duration) {
            const rect = progressContainer.getBoundingClientRect();
            const pos = (e.clientX - rect.left) / rect.width;
            video.currentTime = pos * video.duration;
        }
    }
    
    // Show/hide controls
    function showControls() {
        if (controlsTimeout) {
            clearTimeout(controlsTimeout);
        }
        videoContainer.classList.add('show-controls');
        
        controlsTimeout = setTimeout(() => {
            if (isPlaying) {
                videoContainer.classList.remove('show-controls');
            }
        }, 3000);
    }
    
    // Event listeners
    if (playPauseBtn) {
        playPauseBtn.addEventListener('click', togglePlayPause);
    }
    
    if (playPauseBtnControl) {
        playPauseBtnControl.addEventListener('click', togglePlayPause);
    }
    
    // Video click to play/pause
    video.addEventListener('click', togglePlayPause);
    
    // Video events
    video.addEventListener('loadstart', () => {
        loadingSpinner.style.display = 'block';
    });
    
    video.addEventListener('canplay', () => {
        loadingSpinner.style.display = 'none';
        if (durationSpan) {
            durationSpan.textContent = formatTime(video.duration);
        }
    });
    
    video.addEventListener('play', () => {
        isPlaying = true;
        updatePlayPauseIcon();
        controlsOverlay.classList.add('playing');
        showControls();
    });
    
    video.addEventListener('pause', () => {
        isPlaying = false;
        updatePlayPauseIcon();
        controlsOverlay.classList.remove('playing');
        videoContainer.classList.add('show-controls');
    });
    
    video.addEventListener('timeupdate', updateProgress);
    
    video.addEventListener('ended', () => {
        isPlaying = false;
        updatePlayPauseIcon();
        controlsOverlay.classList.remove('playing');
        videoContainer.classList.add('show-controls');
    });
    
    // Progress bar click
    if (progressContainer) {
        progressContainer.addEventListener('click', seekVideo);
    }
    
    // Volume control
    if (volumeSlider) {
        volumeSlider.addEventListener('input', (e) => {
            video.volume = e.target.value;
            updateVolumeIcon();
        });
    }
    
    if (volumeBtn) {
        volumeBtn.addEventListener('click', () => {
            video.muted = !video.muted;
            updateVolumeIcon();
        });
    }
    
    function updateVolumeIcon() {
        if (volumeBtn) {
            const icon = video.muted || video.volume === 0 ? 'fas fa-volume-mute' : 
                        video.volume < 0.5 ? 'fas fa-volume-down' : 'fas fa-volume-up';
            volumeBtn.querySelector('i').className = icon;
        }
    }
    
    // Settings menu
    if (settingsBtn) {
        settingsBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            settingsMenu.classList.toggle('show');
        });
    }
    
    // Close settings when clicking outside
    document.addEventListener('click', () => {
        if (settingsMenu) {
            settingsMenu.classList.remove('show');
        }
    });
    
    // Speed control
    if (speedSelector) {
        speedSelector.addEventListener('change', (e) => {
            video.playbackRate = parseFloat(e.target.value);
        });
    }
    
    // Fullscreen
    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', () => {
            if (videoContainer.requestFullscreen) {
                videoContainer.requestFullscreen();
            } else if (videoContainer.webkitRequestFullscreen) {
                videoContainer.webkitRequestFullscreen();
            } else if (videoContainer.msRequestFullscreen) {
                videoContainer.msRequestFullscreen();
            }
        });
    }
    
    // Mouse movement to show controls
    videoContainer.addEventListener('mousemove', showControls);
    videoContainer.addEventListener('mouseleave', () => {
        if (isPlaying && controlsTimeout) {
            clearTimeout(controlsTimeout);
            controlsTimeout = setTimeout(() => {
                videoContainer.classList.remove('show-controls');
            }, 1000);
        }
    });
    
    // Keyboard controls
    document.addEventListener('keydown', (e) => {
        if (e.target.tagName.toLowerCase() !== 'input' && e.target.tagName.toLowerCase() !== 'textarea') {
            switch(e.code) {
                case 'Space':
                    e.preventDefault();
                    togglePlayPause();
                    break;
                case 'ArrowLeft':
                    e.preventDefault();
                    video.currentTime = Math.max(0, video.currentTime - 10);
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    video.currentTime = Math.min(video.duration, video.currentTime + 10);
                    break;
                case 'ArrowUp':
                    e.preventDefault();
                    video.volume = Math.min(1, video.volume + 0.1);
                    if (volumeSlider) volumeSlider.value = video.volume;
                    updateVolumeIcon();
                    break;
                case 'ArrowDown':
                    e.preventDefault();
                    video.volume = Math.max(0, video.volume - 0.1);
                    if (volumeSlider) volumeSlider.value = video.volume;
                    updateVolumeIcon();
                    break;
                case 'KeyM':
                    e.preventDefault();
                    video.muted = !video.muted;
                    updateVolumeIcon();
                    break;
                case 'KeyF':
                    e.preventDefault();
                    if (fullscreenBtn) fullscreenBtn.click();
                    break;
            }
        }
    });
    
    // Initialize the player
    initializePlayer();
});
</script>

<?php
// Include footer template
require_once 'includes/footer.php';
?>
