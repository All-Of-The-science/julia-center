<?php
/**
 * Module Lessons Navigation - YouTube-style Layout
 * YouTube-style layout with lesson player and lesson navigation
 */

require_once 'config.php';
require_once 'auth.php';
require_once 'db_connect.php';

// Require user authentication
requireAuth();

// Get module ID and lesson ID from URL parameters
$module_id = isset($_GET['module_id']) ? (int)$_GET['module_id'] : 0;
$lesson_id = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

// Get database connection
$db = getDBConnection();
if (!$db) {
    die("Database connection failed");
}

// Get user information
$user_grade = getUserGradeId();
$is_premium = isPremium();

// Initialize variables
$module = null;
$lessons = [];
$current_lesson = null;
$error_message = '';
$can_access = false;

// Get module information and verify access
if ($module_id > 0) {
    $module_check = $db->prepare("
        SELECT 
            m.id,
            m.name as module_name,
            m.description,
            m.order_num,
            s.id as subject_id,
            s.name as subject_name,
            s.premium_required,
            g.id as grade_id,
            g.name as grade_name
        FROM modules m
        JOIN subjects s ON m.subject_id = s.id
        JOIN grades g ON s.grade_id = g.id
        WHERE m.id = ? AND g.id = ?
    ");
    $module_check->execute([$module_id, $user_grade]);
    $module = $module_check->fetch();
    
    if ($module) {
        // Check premium access if required
        if ($module['premium_required'] && !$is_premium) {
            $can_access = false;
            $error_message = "Ce module nécessite un abonnement Premium pour y accéder.";
        } else {
            $can_access = true;
            
            // Get lessons for this module
            $lessons_stmt = $db->prepare("
                SELECT 
                    l.id,
                    l.title,
                    l.video_url,
                    l.pdf_path,
                    l.order_num,
                    l.created_at,
                    u.username as teacher_name,
                    q.id as quiz_id,
                    q.title as quiz_title
                FROM lessons l
                LEFT JOIN users u ON l.teacher_id = u.id
                LEFT JOIN quizzes q ON l.id = q.lesson_id
                WHERE l.module_id = ?
                ORDER BY l.order_num ASC, l.id ASC
            ");
            $lessons_stmt->execute([$module_id]);
            $lessons = $lessons_stmt->fetchAll();
            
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
    } else {
        $module_id = 0; // Reset if invalid
        $error_message = "Module non trouvé ou non accessible.";
    }
}

// Helper function to extract video ID from URL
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

// Set current page for navigation
$current_page = 'lessons';

// Include header
require_once 'includes/header.php';
?>

<?php if ($module_id == 0): ?>
    <!-- Module Selection Required -->
    <div class="container-fluid mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="text-center py-5">
                    <i class="fas fa-exclamation-triangle fa-4x text-warning mb-4"></i>
                    <h3 class="text-muted mb-3">Module Non Spécifié</h3>
                    <p class="text-muted mb-4">Veuillez sélectionner un module pour voir les leçons.</p>
                    <a href="subjects.php" class="btn btn-primary">
                        <i class="fas fa-book me-1"></i>Retour aux Matières
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- YouTube-style Lesson Player Layout -->
    <div class="lesson-page-container">
        <!-- Top Navigation Bar -->
        <div class="lesson-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item">
                                    <a href="subjects.php" class="text-decoration-none">
                                        <i class="fas fa-book me-1"></i>Matières
                                    </a>
                                </li>
                                <?php if ($module): ?>
                                    <li class="breadcrumb-item">
                                        <a href="subject-details.php?id=<?= $module['subject_id'] ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($module['subject_name']) ?>
                                        </a>
                                    </li>
                                    <li class="breadcrumb-item active">
                                        <?= htmlspecialchars($module['module_name']) ?>
                                    </li>
                                <?php endif; ?>
                            </ol>
                        </nav>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="subject-details.php?id=<?= $module['subject_id'] ?>" class="btn btn-outline-secondary btn-sm me-2">
                            <i class="fas fa-arrow-left me-1"></i>Retour aux Modules
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-home me-1"></i>Accueil
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$can_access): ?>
            <!-- Access Denied -->
            <div class="container-fluid mt-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="text-center py-5">
                            <?php if ($module['premium_required'] && !$is_premium): ?>
                                <i class="fas fa-crown fa-4x text-warning mb-4"></i>
                                <h3 class="text-muted mb-3">Abonnement Premium Requis</h3>
                                <p class="text-muted mb-4">
                                    Ce module <strong><?= htmlspecialchars($module['module_name']) ?></strong> nécessite un abonnement Premium.
                                </p>
                                <a href="payment-request.php" class="btn btn-warning me-2">
                                    <i class="fas fa-crown me-1"></i>Passer au Premium
                                </a>
                            <?php else: ?>
                                <i class="fas fa-lock fa-4x text-muted mb-4"></i>
                                <h3 class="text-muted mb-3">Accès Non Autorisé</h3>
                                <p class="text-muted mb-4"><?= htmlspecialchars($error_message) ?></p>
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
                                Le module <strong><?= htmlspecialchars($module['module_name']) ?></strong> ne contient pas encore de leçons.
                            </p>
                            <a href="subject-details.php?id=<?= $module['subject_id'] ?>" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-1"></i>Retour aux Modules
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- YouTube-style Layout -->
            <div class="lesson-layout">
                <!-- Main Lesson Player (Left Side - 70%) -->
                <div class="lesson-player-section">
                    <div class="lesson-container">
                        <?php if ($current_lesson): ?>
                            <div class="lesson-wrapper" id="lessonWrapper">
                                <?php if (!empty($current_lesson['video_url'])): ?>
                                    <?php
                                    $video_url = $current_lesson['video_url'];
                                    $youtube_id = getLessonVideoId($video_url, 'youtube');
                                    $vimeo_id = getLessonVideoId($video_url, 'vimeo');
                                    $is_r2_or_direct = isR2OrDirectVideo($video_url);
                                    ?>
                                    
                                    <?php if ($youtube_id): ?>
                                        <iframe 
                                            id="lessonPlayer"
                                            src="https://www.youtube.com/embed/<?= htmlspecialchars($youtube_id) ?>?autoplay=0&rel=0&modestbranding=1" 
                                            frameborder="0" 
                                            allowfullscreen>
                                        </iframe>
                                    <?php elseif ($vimeo_id): ?>
                                        <iframe 
                                            id="lessonPlayer"
                                            src="https://player.vimeo.com/video/<?= htmlspecialchars($vimeo_id) ?>?autoplay=0" 
                                            frameborder="0" 
                                            allowfullscreen>
                                        </iframe>
                                    <?php elseif ($is_r2_or_direct): ?>
                                        <video id="lessonPlayer" 
                                               controls 
                                               preload="metadata" 
                                               class="r2-video-player"
                                               poster="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='56' viewBox='0 0 100 56'%3E%3Crect width='100' height='56' fill='%23000'/%3E%3Cpath d='M40 20L60 32L40 44V20Z' fill='%23fff'/%3E%3C/svg%3E">
                                            <source src="<?= htmlspecialchars($video_url) ?>" type="video/mp4">
                                            <source src="<?= htmlspecialchars($video_url) ?>" type="video/webm">
                                            <source src="<?= htmlspecialchars($video_url) ?>" type="video/ogg">
                                            <p>Votre navigateur ne supporte pas la lecture vidéo HTML5. 
                                               <a href="<?= htmlspecialchars($video_url) ?>" target="_blank">
                                                   Télécharger la vidéo
                                               </a>
                                            </p>
                                        </video>
                                    <?php else: ?>
                                        <div class="lesson-placeholder">
                                            <i class="fas fa-external-link-alt fa-3x mb-3"></i>
                                            <h5>Lien Externe</h5>
                                            <p class="mb-3">Cette leçon utilise un lien externe</p>
                                            <a href="<?= htmlspecialchars($video_url) ?>" 
                                               target="_blank" 
                                               class="btn btn-primary">
                                                <i class="fas fa-play me-1"></i>Ouvrir la Vidéo
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="lesson-placeholder">
                                        <i class="fas fa-file-pdf fa-3x mb-3"></i>
                                        <h5>Matériels Seulement</h5>
                                        <p class="mb-3">Cette leçon ne contient que des matériels PDF</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Lesson Info -->
                            <div class="lesson-info mt-3">
                                <h2 class="lesson-title" id="lessonTitle">
                                    <?= htmlspecialchars($current_lesson['title']) ?>
                                </h2>
                                <div class="lesson-meta">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                                        <div class="lesson-details">
                                            <span class="teacher-name">
                                                <i class="fas fa-chalkboard-teacher me-1"></i>
                                                <?= htmlspecialchars($current_lesson['teacher_name']) ?>
                                            </span>
                                            <span class="lesson-date ms-3">
                                                <i class="fas fa-calendar me-1"></i>
                                                <?= date('d/m/Y', strtotime($current_lesson['created_at'])) ?>
                                            </span>
                                            <span class="lesson-order ms-3">
                                                <i class="fas fa-list-ol me-1"></i>
                                                Leçon <?= $current_lesson['order_num'] ?>
                                            </span>
                                        </div>
                                        <div class="lesson-actions">
                                            <?php if (!empty($current_lesson['pdf_path'])): ?>
                                                <a href="<?= htmlspecialchars($current_lesson['pdf_path']) ?>" 
                                                   target="_blank" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-file-pdf me-1"></i>Matériels PDF
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($current_lesson['quiz_id']): ?>
                                                <a href="take-quiz.php?quiz_id=<?= $current_lesson['quiz_id'] ?>" 
                                                   class="btn btn-outline-success btn-sm">
                                                    <i class="fas fa-question-circle me-1"></i>Quiz
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Module Description -->
                                <?php if (!empty($module['description'])): ?>
                                    <div class="lesson-description mt-3">
                                        <div class="description-content" id="descriptionContent">
                                            <p><strong>À propos de ce module:</strong></p>
                                            <p><?= nl2br(htmlspecialchars($module['description'])) ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Lesson List (Right Side - 30%) -->
                <div class="lesson-list-section">
                    <div class="lesson-list-header">
                        <h4>
                            <i class="fas fa-list me-2"></i>
                            Leçons (<?= count($lessons) ?>)
                        </h4>
                        <small class="text-muted"><?= htmlspecialchars($module['module_name']) ?></small>
                    </div>
                    
                    <div class="lesson-list">
                        <?php foreach ($lessons as $index => $lesson): ?>
                            <div class="lesson-item <?= ($current_lesson && $lesson['id'] == $current_lesson['id']) ? 'active' : '' ?>" 
                                 onclick="loadLesson(<?= $lesson['id'] ?>)">
                                <div class="lesson-thumbnail">
                                    <?php if (!empty($lesson['video_url'])): ?>
                                        <?php
                                        $thumb_youtube_id = getLessonVideoId($lesson['video_url'], 'youtube');
                                        $thumb_is_r2 = isR2OrDirectVideo($lesson['video_url']);
                                        if ($thumb_youtube_id): ?>
                                            <img src="https://img.youtube.com/vi/<?= htmlspecialchars($thumb_youtube_id) ?>/mqdefault.jpg" 
                                                 alt="Thumbnail" class="img-fluid">
                                        <?php elseif ($thumb_is_r2): ?>
                                            <div class="video-thumb-placeholder r2-video-thumb">
                                                <i class="fas fa-play-circle"></i>
                                            </div>
                                        <?php else: ?>
                                            <div class="video-thumb-placeholder">
                                                <i class="fas fa-play"></i>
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
                                
                                <div class="lesson-details">
                                    <h6 class="lesson-title-item"><?= htmlspecialchars($lesson['title']) ?></h6>
                                    <div class="lesson-meta">
                                        <small><?= htmlspecialchars($lesson['teacher_name']) ?></small>
                                        <div class="content-badges mt-1">
                                            <?php if (!empty($lesson['video_url'])): ?>
                                                <span class="mini-badge bg-danger">Vidéo</span>
                                            <?php endif; ?>
                                            <?php if (!empty($lesson['pdf_path'])): ?>
                                                <span class="mini-badge bg-warning">PDF</span>
                                            <?php endif; ?>
                                            <?php if ($lesson['quiz_id']): ?>
                                                <span class="mini-badge bg-success">Quiz</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="lesson-order">
                                    <?= $lesson['order_num'] ?>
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
.lesson-page-container {
    min-height: calc(100vh - 80px);
    background: #f9f9f9;
}

.lesson-header {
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

/* Lesson Layout */
.lesson-layout {
    display: flex;
    gap: 20px;
    padding: 20px;
    max-width: 1400px;
    margin: 0 auto;
}

.lesson-player-section {
    flex: 70%;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.lesson-container {
    padding: 0;
}

.lesson-wrapper {
    position: relative;
    width: 100%;
    padding-bottom: 56.25%; /* 16:9 aspect ratio */
    background: #000;
}

.lesson-wrapper iframe,
.lesson-wrapper .r2-video-player {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.r2-video-player {
    background: #000;
    border-radius: 0;
}

.lesson-placeholder {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    color: white;
}

.lesson-info {
    padding: 20px;
}

.lesson-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: #212121;
    margin-bottom: 0.5rem;
}

.lesson-meta {
    color: #606060;
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.lesson-details span {
    margin-right: 1rem;
}

.lesson-description {
    background: #f9f9f9;
    border-radius: 8px;
    padding: 15px;
    margin-top: 15px;
}

.description-content {
    line-height: 1.6;
}

/* Lesson List Section */
.lesson-list-section {
    flex: 30%;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    max-height: calc(100vh - 150px);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.lesson-list-header {
    padding: 20px;
    border-bottom: 1px solid #e3e3e3;
    background: #f8f9fa;
    flex-shrink: 0;
}

.lesson-list-header h4 {
    margin: 0 0 5px 0;
    color: #212121;
    font-size: 1.1rem;
}

.lesson-list {
    flex: 1;
    overflow-y: auto;
    padding: 10px;
}

.lesson-item {
    display: flex;
    padding: 12px;
    cursor: pointer;
    border-radius: 8px;
    margin-bottom: 8px;
    transition: all 0.2s ease;
    position: relative;
}

.lesson-item:hover {
    background: #f0f0f0;
}

.lesson-item.active {
    background: #e3f2fd;
    border-left: 4px solid #1976d2;
}

.lesson-thumbnail {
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

.lesson-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.video-thumb-placeholder {
    color: #999;
    font-size: 1.5rem;
}

.r2-video-thumb {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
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

.lesson-details {
    flex: 1;
    min-width: 0;
}

.lesson-title-item {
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

.lesson-meta {
    font-size: 0.8rem;
    color: #606060;
}

.lesson-meta small {
    display: block;
    line-height: 1.4;
}

.content-badges {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}

.mini-badge {
    font-size: 0.6rem;
    padding: 2px 4px;
    border-radius: 3px;
    color: white;
    font-weight: 500;
}

.lesson-order {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(0,0,0,0.7);
    color: white;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: bold;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .lesson-layout {
        flex-direction: column;
        padding: 15px;
    }
    
    .lesson-player-section,
    .lesson-list-section {
        flex: none;
    }
    
    .lesson-list-section {
        max-height: 400px;
    }
}

@media (max-width: 768px) {
    .lesson-header .container-fluid .row {
        flex-direction: column;
        text-align: left;
    }
    
    .lesson-header .col-md-6:last-child {
        text-align: left;
        margin-top: 10px;
    }
    
    .lesson-layout {
        padding: 10px;
    }
    
    .lesson-meta .d-flex {
        flex-direction: column;
        align-items: flex-start !important;
    }
    
    .lesson-actions {
        margin-top: 10px;
    }
    
    .lesson-thumbnail {
        width: 80px;
        height: 45px;
    }
    
    .lesson-title-item {
        font-size: 0.85rem;
    }
}

/* Scrollbar Styling */
.lesson-list::-webkit-scrollbar {
    width: 8px;
}

.lesson-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.lesson-list::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

.lesson-list::-webkit-scrollbar-thumb:hover {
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

// Auto-update URL when lesson changes (for better UX)
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth scrolling for better navigation
    const lessonItems = document.querySelectorAll('.lesson-item');
    lessonItems.forEach(item => {
        item.addEventListener('click', function() {
            // Add loading state
            this.style.opacity = '0.7';
        });
    });
    
    // Auto-scroll to active lesson in list
    const activeLesson = document.querySelector('.lesson-item.active');
    if (activeLesson) {
        activeLesson.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
});
</script>

<?php
// Include footer template
require_once 'includes/footer.php';
?>