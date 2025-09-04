<?php
/**
 * Student Module Lessons Display
 * This page shows lessons for a specific module for students
 * Student Flow: subjects.php → subject-details.php → module-lessons.php → lesson.php
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';
require_once 'db_connect.php';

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
$module = null;
$lessons = [];
$error_message = '';
$success_message = '';
$module_id = null;
$lesson_id = null;
$can_access_module = false;
$current_lesson = null;

// Helper function to extract video ID from YouTube/Vimeo URLs
function getModuleLessonVideoId($url, $type = 'youtube') {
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
function isModuleR2OrDirectVideo($url) {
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

// Get module ID and lesson ID from URL
if (!isset($_GET['module_id']) || !is_numeric($_GET['module_id'])) {
    $error_message = "ID de module invalide.";
} else {
    $module_id = (int)$_GET['module_id'];
    $lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;
}

// Fetch module details and verify access
if ($module_id && empty($error_message)) {
    try {
        $pdo = getDBConnection();
        
        if ($pdo) {
            // Get module information and verify it belongs to student's grade
            $stmt = $pdo->prepare("
                SELECT 
                    m.id,
                    m.name as module_name,
                    m.description as module_description,
                    m.order_num,
                    m.created_at,
                    s.id as subject_id,
                    s.name as subject_name,
                    s.description as subject_description,
                    s.premium_required,
                    g.id as grade_id,
                    g.name as grade_name,
                    u.username as teacher_name
                FROM modules m
                JOIN subjects s ON m.subject_id = s.id
                JOIN grades g ON s.grade_id = g.id
                LEFT JOIN users u ON m.created_by = u.id
                WHERE m.id = ? AND s.grade_id = ?
            ");
            
            $stmt->execute([$module_id, $user_grade]);
            $module = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$module) {
                $error_message = "Module non trouvé ou vous n'avez pas accès à ce module.";
            } else {
                // Check if student can access this module (premium control)
                if ($module['premium_required'] && !$is_premium) {
                    $can_access_module = false;
                    $error_message = "Ce module nécessite un abonnement Premium pour y accéder.";
                } else {
                    $can_access_module = true;
                    
                    // Fetch lessons for this module
                    $stmt = $pdo->prepare("
                        SELECT 
                            l.id,
                            l.title,
                            l.video_url,
                            l.pdf_path,
                            l.order_num,
                            l.created_at,
                            l.teacher_id,
                            u.username as lesson_teacher_name,
                            q.id as quiz_id,
                            q.title as quiz_title,
                            qa.id as quiz_attempt_id,
                            qa.score as quiz_score,
                            qa.total_questions,
                            qa.completed_at as quiz_completed_at
                        FROM lessons l
                        LEFT JOIN users u ON l.teacher_id = u.id
                        LEFT JOIN quizzes q ON l.id = q.lesson_id
                        LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id AND qa.user_id = ?
                        WHERE l.module_id = ?
                        ORDER BY l.order_num ASC, l.created_at ASC
                    ");
                    
                    $stmt->execute([$user_id, $module_id]);
                    $lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Get current lesson or default to first lesson
                    if ($lesson_id > 0) {
                        foreach ($lessons as $lesson) {
                            if ($lesson['id'] == $lesson_id) {
                                $current_lesson = $lesson;
                                break;
                            }
                        }
                    }
                    
                    // If no specific lesson selected or invalid lesson, use first available
                    if (!$current_lesson && !empty($lessons)) {
                        $current_lesson = $lessons[0];
                    }
                }
            }
        } else {
            $error_message = "Erreur de connexion à la base de données.";
        }
        
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des données.";
        error_log("Error fetching module lessons for student: " . $e->getMessage());
    }
}

// Include header template
require_once 'includes/header.php';
?>

<?php if ($module_id == 0): ?>
    <!-- Module Selection Page -->
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h2 text-primary">
                        <i class="fas fa-list-alt me-2"></i>
                        Leçons du Module
                    </h1>
                    <div class="btn-toolbar">
                        <a href="subjects.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Retour aux Matières
                        </a>
                    </div>
                </div>
                
                <div class="card border-0">
                    <div class="card-body text-center py-5" style="background-color: #fff; border: 1px solid var(--julia-border-color); border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07); padding: 24px;">
                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                        <h4 class="text-muted">Module non spécifié</h4>
                        <p class="text-muted">Veuillez sélectionner un module pour voir les leçons.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- YouTube-style Module Lessons Layout -->
    <div class="video-page-container">
        <!-- Top Navigation Bar -->
        <div class="video-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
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
                                <?php if ($module): ?>
                                    <li class="breadcrumb-item">
                                        <a href="subject-details.php?id=<?php echo $module['subject_id']; ?>" class="text-decoration-none">
                                            <i class="fas fa-book-open me-1"></i><?php echo htmlspecialchars($module['subject_name']); ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li class="breadcrumb-item active">
                                    <?= htmlspecialchars($module ? $module['module_name'] : 'Module') ?>
                                </li>
                            </ol>
                        </nav>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="subject-details.php?id=<?php echo $module['subject_id']; ?>" class="btn btn-outline-secondary btn-sm me-2">
                            <i class="fas fa-arrow-left me-1"></i>Retour aux Modules
                        </a>
                        <?php if ($module && $can_access_module): ?>
                            <a href="exercises.php?module_id=<?php echo $module_id; ?>" class="btn btn-outline-success btn-sm me-2" title="Accéder aux exercices de ce module">
                                <i class="fas fa-clipboard-list me-1"></i>Exercices
                            </a>
                        <?php endif; ?>
                        <a href="student_dashboard.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-home me-1"></i>Tableau de Bord
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$module || !$can_access_module): ?>
            <!-- Module Not Accessible -->
            <div class="container-fluid mt-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="text-center py-5">
                            <?php if ($module && $module['premium_required'] && !$is_premium): ?>
                                <i class="fas fa-crown fa-4x text-warning mb-4"></i>
                                <h3 class="text-muted mb-3">Abonnement Premium Requis</h3>
                                <p class="text-muted mb-4">
                                    Ce module nécessite un abonnement Premium pour accéder au contenu.
                                </p>
                                <a href="payment-request.php" class="btn btn-warning me-2">
                                    <i class="fas fa-crown me-1"></i>Passer au Premium
                                </a>
                            <?php else: ?>
                                <i class="fas fa-exclamation-triangle fa-4x text-muted mb-4"></i>
                                <h3 class="text-muted mb-3">Module Non Trouvé</h3>
                                <p class="text-muted mb-4">
                                    Le module demandé n'existe pas ou vous n'avez pas accès.
                                </p>
                            <?php endif; ?>
                            <a href="subjects.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-1"></i>Retour aux Matières
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
        <?php elseif (empty($lessons)): ?>
            <!-- No Lessons Available -->
            <div class="container-fluid mt-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="text-center py-5">
                            <i class="fas fa-play-circle fa-4x text-muted mb-4"></i>
                            <h3 class="text-muted mb-3">Aucune Leçon Disponible</h3>
                            <p class="text-muted mb-4">
                                Ce module ne contient pas encore de leçons pour 
                                <strong><?= htmlspecialchars($module['module_name']) ?></strong>.
                            </p>
                            <a href="subject-details.php?id=<?php echo $module['subject_id']; ?>" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-1"></i>Retour aux Modules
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
                        <?php if ($current_lesson): ?>
                            <div class="video-wrapper" id="videoWrapper">
                                <?php if (!empty($current_lesson['video_url'])): ?>
                                    <?php
                                    $lesson_url = $current_lesson['video_url'];
                                    $youtube_id = getModuleLessonVideoId($lesson_url, 'youtube');
                                    $vimeo_id = getModuleLessonVideoId($lesson_url, 'vimeo');
                                    $is_r2_or_direct = isModuleR2OrDirectVideo($lesson_url);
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
                                    <?php elseif ($is_r2_or_direct): ?>
                                        <div class="r2-video-container">
                                            <video class="r2-video-player" 
                                                   preload="metadata" 
                                                   controlslist="nodownload"
                                                   data-lesson-title="<?php echo htmlspecialchars($current_lesson['title']); ?>"
                                                   playsinline>
                                                <source src="<?php echo htmlspecialchars($lesson_url); ?>" type="video/mp4">
                                                <source src="<?php echo htmlspecialchars($lesson_url); ?>" type="video/webm">
                                                <source src="<?php echo htmlspecialchars($lesson_url); ?>" type="video/ogg">
                                            </video>
                                            
                                            <!-- Custom Video Controls Overlay -->
                                            <div class="video-controls-overlay" id="moduleVideoControlsOverlay">
                                                <div class="play-pause-btn" id="modulePlayPauseBtn">
                                                    <i class="fas fa-play"></i>
                                                </div>
                                                
                                                <div class="video-info-overlay">
                                                    <h4 class="video-title"><?php echo htmlspecialchars($current_lesson['title']); ?></h4>
                                                    <p class="video-teacher">Par <?php echo htmlspecialchars($current_lesson['lesson_teacher_name'] ?: 'Enseignant'); ?></p>
                                                </div>
                                                
                                                <div class="loading-spinner" id="moduleLoadingSpinner">
                                                    <div class="spinner-border text-light" role="status">
                                                        <span class="visually-hidden">Chargement...</span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Video Progress Bar -->
                                            <div class="video-progress-container" id="moduleVideoProgressContainer">
                                                <div class="video-progress-bar" id="moduleVideoProgressBar"></div>
                                            </div>
                                            
                                            <!-- Custom Controls Bar -->
                                            <div class="custom-video-controls" id="moduleCustomVideoControls">
                                                <div class="controls-left">
                                                    <button class="control-btn play-pause" id="modulePlayPauseBtnControl">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                    <div class="volume-control">
                                                        <button class="control-btn volume-btn" id="moduleVolumeBtn">
                                                            <i class="fas fa-volume-up"></i>
                                                        </button>
                                                        <input type="range" class="volume-slider" id="moduleVolumeSlider" min="0" max="1" step="0.1" value="1">
                                                    </div>
                                                    <div class="time-display" id="moduleTimeDisplay">
                                                        <span id="moduleCurrentTime">0:00</span> / <span id="moduleDuration">0:00</span>
                                                    </div>
                                                </div>
                                                <div class="controls-right">
                                                    <button class="control-btn settings-btn" id="moduleSettingsBtn">
                                                        <i class="fas fa-cog"></i>
                                                    </button>
                                                    <button class="control-btn fullscreen-btn" id="moduleFullscreenBtn">
                                                        <i class="fas fa-expand"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <!-- Settings Menu -->
                                            <div class="video-settings-menu" id="moduleVideoSettingsMenu">
                                                <div class="settings-option">
                                                    <label>Qualité:</label>
                                                    <select class="quality-selector" id="moduleQualitySelector">
                                                        <option value="auto">Auto</option>
                                                        <option value="1080p">1080p</option>
                                                        <option value="720p">720p</option>
                                                        <option value="480p">480p</option>
                                                    </select>
                                                </div>
                                                <div class="settings-option">
                                                    <label>Vitesse:</label>
                                                    <select class="speed-selector" id="moduleSpeedSelector">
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
                                        <div class="video-placeholder">
                                            <i class="fas fa-external-link-alt fa-3x mb-3"></i>
                                            <h5>Lien Externe</h5>
                                            <p class="mb-3">Cette leçon utilise un lien externe</p>
                                            <a href="<?= htmlspecialchars($lesson_url) ?>" 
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
                                        <p class="mb-3">Cette leçon ne contient que des matériels PDF</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Video Info -->
                            <div class="video-info mt-3">
                                <h2 class="video-title" id="videoTitle">
                                    <?= htmlspecialchars($current_lesson['title']) ?>
                                </h2>
                                <div class="video-meta">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="video-details">
                                            <span class="teacher-name">
                                                <i class="fas fa-chalkboard-teacher me-1"></i>
                                                <?= htmlspecialchars($current_lesson['lesson_teacher_name'] ?: 'Enseignant') ?>
                                            </span>
                                            <span class="lesson-date ms-3">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?= date('d/m/Y', strtotime($current_lesson['created_at'])) ?>
                                            </span>
                                        </div>
                                        <div class="video-actions">
                                            <?php if (!empty($current_lesson['pdf_path'])): ?>
                                                <a href="<?= htmlspecialchars($current_lesson['pdf_path']) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-outline-warning btn-sm me-2">
                                                    <i class="fas fa-file-pdf me-1"></i>PDF
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($current_lesson['quiz_id']): ?>
                                                <a href="take-quiz.php?quiz_id=<?php echo $current_lesson['quiz_id']; ?>" 
                                                   class="btn btn-outline-success btn-sm me-2">
                                                    <i class="fas fa-question-circle me-1"></i>Quiz
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($module && $can_access_module): ?>
                                                <a href="exercises.php?module_id=<?php echo $module_id; ?>" 
                                                   class="btn btn-success btn-sm module-exercises-btn"
                                                   title="Voir tous les exercices de ce module">
                                                    <i class="fas fa-clipboard-list me-1"></i>Exercices du Module
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Quiz Status -->
                                <?php if ($current_lesson['quiz_id'] && $current_lesson['quiz_attempt_id']): ?>
                                    <div class="quiz-status mt-3">
                                        <div class="alert alert-success py-2">
                                            <i class="fas fa-trophy me-2"></i>
                                            <strong>Quiz terminé:</strong> 
                                            <?php echo $current_lesson['quiz_score']; ?>/<?php echo $current_lesson['total_questions']; ?>
                                            (<?php echo round(($current_lesson['quiz_score'] / $current_lesson['total_questions']) * 100); ?>%)
                                            - <?php echo date('d/m/Y H:i', strtotime($current_lesson['quiz_completed_at'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Lesson List (Right Side - 30%) -->
                <div class="session-list-section">
                    <div class="session-list-header">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h4 class="mb-0">
                                <i class="fas fa-list me-2"></i>
                                Leçons (<?= count($lessons) ?>)
                            </h4>
                            <?php if ($module && $can_access_module): ?>
                                <a href="exercises.php?module_id=<?php echo $module_id; ?>" 
                                   class="btn btn-success btn-sm exercises-quick-access"
                                   title="Accéder aux exercices de ce module">
                                    <i class="fas fa-clipboard-list me-1"></i>
                                    Exercices
                                </a>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted"><?= htmlspecialchars($module['module_name']) ?></small>
                    </div>
                    
                    <div class="session-list">
                        <?php foreach ($lessons as $index => $lesson): ?>
                            <div class="session-item <?= ($current_lesson && $lesson['id'] == $current_lesson['id']) ? 'active' : '' ?>" 
                                 onclick="loadLesson(<?= $lesson['id'] ?>)">
                                <div class="session-thumbnail">
                                    <?php if (!empty($lesson['video_url'])): ?>
                                        <?php
                                        $thumb_youtube_id = getModuleLessonVideoId($lesson['video_url'], 'youtube');
                                        $is_r2_video = isModuleR2OrDirectVideo($lesson['video_url']);
                                        if ($thumb_youtube_id): ?>
                                            <img src="https://img.youtube.com/vi/<?= htmlspecialchars($thumb_youtube_id) ?>/mqdefault.jpg" 
                                                 alt="Aperçu" class="img-fluid">
                                        <?php elseif ($is_r2_video): ?>
                                            <div class="video-thumb-placeholder r2-video-thumb">
                                                <i class="fas fa-play-circle"></i>
                                            </div>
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
                                    
                                    <?php if ($current_lesson && $lesson['id'] == $current_lesson['id']): ?>
                                        <div class="play-indicator">
                                            <i class="fas fa-play"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="session-details">
                                    <div class="lesson-order-badge"><?= $lesson['order_num'] ?: ($index + 1) ?></div>
                                    <h6 class="session-title"><?= htmlspecialchars($lesson['title']) ?></h6>
                                    <div class="session-meta">
                                        <small><?= htmlspecialchars($lesson['lesson_teacher_name'] ?: 'Enseignant') ?></small>
                                        <div class="lesson-resources mt-1">
                                            <?php if (!empty($lesson['video_url'])): ?>
                                                <span class="badge bg-danger me-1"><i class="fas fa-video"></i></span>
                                            <?php endif; ?>
                                            <?php if (!empty($lesson['pdf_path'])): ?>
                                                <span class="badge bg-warning me-1"><i class="fas fa-file-pdf"></i></span>
                                            <?php endif; ?>
                                            <?php if ($lesson['quiz_id']): ?>
                                                <span class="badge bg-success me-1"><i class="fas fa-question-circle"></i></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($lesson['quiz_id'] && $lesson['quiz_attempt_id']): ?>
                                            <div class="text-success mt-1">
                                                <i class="fas fa-check-circle me-1"></i>
                                                <small>Terminé</small>
                                            </div>
                                        <?php endif; ?>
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
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    overflow: hidden;
    transition: all 0.3s ease;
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
    padding: 24px;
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

.quiz-status {
    background: #f9f9f9;
    border-radius: 8px;
    padding: 15px;
    margin-top: 15px;
}

/* Session List Section */
.session-list-section {
    flex: 30%;
    background-color: #fff;
    border: 1px solid var(--julia-border-color);
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    transition: all 0.3s ease;
    max-height: calc(100vh - 150px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.session-list-header {
    padding: 24px;
    border-bottom: 1px solid var(--julia-border-color);
    background-color: var(--julia-background-grey);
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
    padding: 16px;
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
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #999;
    font-size: 1.5rem;
    border-radius: 6px;
    background: #f8f9fa;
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
    position: relative;
}

.lesson-order-badge {
    position: absolute;
    top: -5px;
    right: 0;
    background: #1976d2;
    color: white;
    border-radius: 12px;
    padding: 2px 8px;
    font-size: 0.7rem;
    font-weight: 600;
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
    padding-right: 25px;
}

.session-meta {
    font-size: 0.8rem;
    color: #606060;
}

.session-meta small {
    display: block;
    line-height: 1.4;
}

.lesson-resources {
    margin-top: 4px;
}

.lesson-resources .badge {
    font-size: 0.6rem;
    padding: 2px 4px;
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

/* Exercises Quick Access Button */
.exercises-quick-access {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
    color: white;
    font-weight: 600;
    border-radius: 20px;
    padding: 0.4rem 0.8rem;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}

.exercises-quick-access:hover {
    background: linear-gradient(135deg, #1e7e34 0%, #1c9c7a 100%);
    color: white;
    transform: translateY(-1px) scale(1.02);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
    text-decoration: none;
}

.exercises-quick-access i {
    margin-right: 0.3rem;
}

/* Module Exercises Button */
.module-exercises-btn {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
    color: white;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
}

.module-exercises-btn:hover {
    background: linear-gradient(135deg, #1e7e34 0%, #1c9c7a 100%);
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
    text-decoration: none;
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
    
    .lesson-order-badge {
        position: static;
        display: inline-block;
        margin-bottom: 5px;
    }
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
    font-size: 2rem;
    border-radius: 6px;
}

.r2-video-thumb i {
    filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
}

/* R2 Video Responsive adjustments */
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
// JavaScript for lesson switching functionality
function loadLesson(lessonId) {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('lesson_id', lessonId);
    window.location.href = currentUrl.toString();
}

// R2 Video Player Functionality for Module Lessons
document.addEventListener('DOMContentLoaded', function() {
    const videoContainer = document.querySelector('.r2-video-container');
    const video = document.querySelector('.r2-video-player');
    const controlsOverlay = document.getElementById('moduleVideoControlsOverlay');
    const playPauseBtn = document.getElementById('modulePlayPauseBtn');
    const playPauseBtnControl = document.getElementById('modulePlayPauseBtnControl');
    const progressContainer = document.getElementById('moduleVideoProgressContainer');
    const progressBar = document.getElementById('moduleVideoProgressBar');
    const volumeBtn = document.getElementById('moduleVolumeBtn');
    const volumeSlider = document.getElementById('moduleVolumeSlider');
    const timeDisplay = document.getElementById('moduleTimeDisplay');
    const currentTimeSpan = document.getElementById('moduleCurrentTime');
    const durationSpan = document.getElementById('moduleDuration');
    const settingsBtn = document.getElementById('moduleSettingsBtn');
    const settingsMenu = document.getElementById('moduleVideoSettingsMenu');
    const speedSelector = document.getElementById('moduleSpeedSelector');
    const fullscreenBtn = document.getElementById('moduleFullscreenBtn');
    const loadingSpinner = document.getElementById('moduleLoadingSpinner');
    
    if (!video || !videoContainer) {
        // If no R2 video, just add lesson switching functionality
        addLessonSwitchingFunctionality();
        return;
    }
    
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
    
    // Add lesson switching functionality
    addLessonSwitchingFunctionality();
});

// Lesson switching functionality (works for all video types)
function addLessonSwitchingFunctionality() {
    // Add smooth scrolling for better navigation
    const lessonItems = document.querySelectorAll('.session-item');
    lessonItems.forEach(item => {
        item.addEventListener('click', function() {
            // Add loading state
            this.style.opacity = '0.7';
        });
    });
    
    // Auto-scroll to active lesson in list
    const activeLesson = document.querySelector('.session-item.active');
    if (activeLesson) {
        activeLesson.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}
</script>

<?php
// Include footer template
require_once 'includes/footer.php';
?>

