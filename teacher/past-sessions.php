<?php
/**
 * Past Sessions Viewing Interface
 * Phase 11G: Interface for viewing past sessions with recordings and materials
 */

// CRITICAL FIX: Include session initialization FIRST
require_once '../session_init.php';

require_once '../config.php';
require_once '../auth.php';
require_once '../db_connect.php';

// Require teacher authentication
requireTeacher();

// Get database connection
$db = getDBConnection();
if (!$db) {
    die("Database connection failed");
}

// Initialize search and filter variables
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$subject_filter = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$has_recording = isset($_GET['has_recording']) ? $_GET['has_recording'] : '';

// Build WHERE clause for filtering
$where_conditions = ["ls.teacher_id = ?"];
$params = [$_SESSION['user_id']];

// Add search condition
if (!empty($search_term)) {
    $where_conditions[] = "(ls.title LIKE ? OR ls.description LIKE ?)";
    $search_param = '%' . $search_term . '%';
    $params[] = $search_param;
    $params[] = $search_param;
}

// Add subject filter
if ($subject_filter > 0) {
    $where_conditions[] = "ls.subject_id = ?";
    $params[] = $subject_filter;
}

// Add date range filters
if (!empty($date_from)) {
    $where_conditions[] = "DATE(ls.session_datetime) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(ls.session_datetime) <= ?";
    $params[] = $date_to;
}

// Add recording filter
if ($has_recording === 'yes') {
    $where_conditions[] = "(ls.recording_url IS NOT NULL AND ls.recording_url != '') OR (ls.pdf_path IS NOT NULL AND ls.pdf_path != '')";
} elseif ($has_recording === 'no') {
    $where_conditions[] = "(ls.recording_url IS NULL OR ls.recording_url = '') AND (ls.pdf_path IS NULL OR ls.pdf_path = '')";
}

$where_clause = implode(' AND ', $where_conditions);

// Get past sessions (only sessions that have already occurred)
$sql = "
    SELECT 
        ls.*,
        s.name as subject_name,
        s.grade_id,
        g.name as grade_name
    FROM live_sessions ls
    JOIN subjects s ON ls.subject_id = s.id
    JOIN grades g ON s.grade_id = g.id
    WHERE $where_clause AND ls.session_datetime < NOW()
    ORDER BY ls.session_datetime DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$past_sessions = $stmt->fetchAll();

// Get teacher's subjects for filter dropdown
$subjects_stmt = $db->prepare("
    SELECT DISTINCT s.id, s.name, g.name as grade_name
    FROM subjects s
    JOIN grades g ON s.grade_id = g.id
    JOIN teacher_subjects ts ON s.id = ts.subject_id
    WHERE ts.teacher_id = ?
    ORDER BY s.name
");
$subjects_stmt->execute([$_SESSION['user_id']]);
$subjects = $subjects_stmt->fetchAll();

// Get statistics
$stats_stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_sessions,
        COUNT(CASE WHEN (recording_url IS NOT NULL AND recording_url != '') OR (pdf_path IS NOT NULL AND pdf_path != '') THEN 1 END) as sessions_with_materials,
        COUNT(CASE WHEN recording_url IS NOT NULL AND recording_url != '' THEN 1 END) as sessions_with_recordings,
        COUNT(CASE WHEN pdf_path IS NOT NULL AND pdf_path != '' THEN 1 END) as sessions_with_pdfs
    FROM live_sessions 
    WHERE teacher_id = ? AND session_datetime < NOW()
");
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch();

// Set current page for navigation
$current_page = 'past-sessions';

// Include header template
require_once '../includes/header.php';
?>

<style>
:root {
    --teacher-primary: #2c5aa0;
    --teacher-secondary: #1e3a5f;
    --teacher-accent: #d4af37;
    --teacher-success: #28a745;
    --teacher-info: #17a2b8;
    --teacher-warning: #ffc107;
    --teacher-danger: #dc3545;
    --teacher-light: #f8f9fa;
    --teacher-dark: #343a40;
}

.page-header {
    background: linear-gradient(135deg, var(--teacher-primary) 0%, var(--teacher-secondary) 100%);
    color: white;
    border-radius: 15px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 200px;
    height: 200px;
    background: rgba(212, 175, 55, 0.1);
    border-radius: 50%;
    transform: translate(50%, -50%);
}

.page-title {
    font-size: 2.2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
}

.page-title i {
    margin-right: 1rem;
    opacity: 0.9;
}

.page-subtitle {
    opacity: 0.85;
    font-size: 1.1rem;
    margin-bottom: 0;
}

.stats-summary {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
    padding: 2rem;
    margin-bottom: 2rem;
    border: 1px solid #e9ecef;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.stat-item {
    text-align: center;
    padding: 1.5rem;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
}

.stat-item:hover {
    border-color: var(--teacher-primary);
    transform: translateY(-2px);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--teacher-primary);
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 0.9rem;
    color: #6c757d;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filters-section {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
    padding: 2rem;
    margin-bottom: 2rem;
    border: 1px solid #e9ecef;
}

.filters-title {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
}

.filters-title i {
    color: var(--teacher-primary);
    margin-right: 0.8rem;
}

.filter-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.filter-group label {
    font-weight: 600;
    color: var(--teacher-dark);
    font-size: 0.9rem;
}

.form-select,
.form-control {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 0.6rem 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.form-select:focus,
.form-control:focus {
    border-color: var(--teacher-primary);
    box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
}

.filter-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.btn-filter {
    padding: 0.6rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    border: none;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
}

.btn-primary {
    background: var(--teacher-primary);
    color: white;
}

.btn-primary:hover {
    background: var(--teacher-secondary);
    transform: translateY(-1px);
}

.btn-outline-secondary {
    background: white;
    color: #6c757d;
    border: 2px solid #6c757d;
}

.btn-outline-secondary:hover {
    background: #6c757d;
    color: white;
}

.sessions-container {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.08);
    overflow: hidden;
    border: 1px solid #e9ecef;
    margin-bottom: 2rem;
}

.sessions-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1.5rem 2rem;
    border-bottom: 2px solid var(--teacher-accent);
    position: relative;
}

.sessions-header::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, var(--teacher-accent) 0%, transparent 100%);
}

.sessions-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.3rem;
    display: flex;
    align-items: center;
}

.sessions-title i {
    color: var(--teacher-primary);
    margin-right: 0.8rem;
    font-size: 1.2rem;
}

.sessions-count {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

.sessions-list {
    padding: 2rem;
}

.session-card {
    background: white;
    border: 2px solid #f1f3f4;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.session-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: #6c757d;
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}

.session-card:hover {
    border-color: var(--teacher-primary);
    box-shadow: 0 8px 25px rgba(44, 90, 160, 0.15);
    transform: translateY(-3px);
}

.session-card:hover::before {
    transform: scaleX(1);
}

.session-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1.2rem;
    gap: 1rem;
}

.session-info {
    flex-grow: 1;
}

.session-title {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--teacher-dark);
    margin-bottom: 0.5rem;
}

.session-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1rem;
}

.meta-item {
    display: flex;
    align-items: center;
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

.meta-item i {
    color: var(--teacher-primary);
    margin-right: 0.5rem;
    width: 16px;
    text-align: center;
}

.session-description {
    color: #6c757d;
    font-size: 0.95rem;
    line-height: 1.5;
    margin-bottom: 1.2rem;
}

.session-status {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.2rem;
    flex-wrap: wrap;
}

.status-badge {
    background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
    color: white;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.75rem;
    letter-spacing: 0.3px;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.premium-indicator {
    background: linear-gradient(135deg, var(--teacher-accent) 0%, #b8941f 100%);
    color: white;
    padding: 0.25rem 0.8rem;
    border-radius: 15px;
    font-size: 0.75rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.recording-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.recording-available {
    background: linear-gradient(135deg, var(--teacher-success) 0%, #20c997 100%);
    color: white;
    padding: 0.3rem 0.7rem;
    border-radius: 15px;
    font-size: 0.7rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.recording-missing {
    background: linear-gradient(135deg, var(--teacher-warning) 0%, #ffab00 100%);
    color: white;
    padding: 0.3rem 0.7rem;
    border-radius: 15px;
    font-size: 0.7rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.session-actions {
    display: flex;
    gap: 0.8rem;
    flex-wrap: wrap;
    align-items: center;
}

.btn-session {
    padding: 0.6rem 1.2rem;
    border-radius: 8px;
    border: none;
    font-weight: 600;
    font-size: 0.85rem;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
    cursor: pointer;
    white-space: nowrap;
}

.btn-primary-session {
    background: var(--teacher-primary);
    color: white;
}

.btn-primary-session:hover {
    background: var(--teacher-secondary);
    color: white;
    transform: translateY(-1px);
}

.btn-success-session {
    background: var(--teacher-success);
    color: white;
}

.btn-success-session:hover {
    background: #218838;
    color: white;
    transform: translateY(-1px);
}

.btn-warning-session {
    background: var(--teacher-warning);
    color: white;
}

.btn-warning-session:hover {
    background: #e0a800;
    color: white;
    transform: translateY(-1px);
}

.btn-outline-session {
    background: white;
    color: var(--teacher-primary);
    border: 2px solid var(--teacher-primary);
}

.btn-outline-session:hover {
    background: var(--teacher-primary);
    color: white;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 4rem;
    color: #dee2e6;
    margin-bottom: 1.5rem;
}

.empty-state h3 {
    color: var(--teacher-dark);
    font-weight: 600;
    margin-bottom: 1rem;
}

.empty-state p {
    font-size: 1rem;
    line-height: 1.6;
    margin-bottom: 2rem;
}

.btn-create-session {
    background: var(--teacher-success);
    color: white;
    padding: 0.8rem 2rem;
    border-radius: 25px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
}

.btn-create-session:hover {
    background: #218838;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

@media (max-width: 992px) {
    .page-header {
        padding: 1.5rem;
        text-align: center;
    }
    
    .page-title {
        font-size: 1.8rem;
        justify-content: center;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filter-row {
        grid-template-columns: 1fr;
    }
    
    .filter-actions {
        justify-content: stretch;
    }
    
    .btn-filter {
        flex: 1;
        justify-content: center;
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .sessions-header,
    .sessions-list,
    .filters-section {
        padding: 1.5rem;
    }
    
    .session-card {
        padding: 1.2rem;
    }
    
    .session-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .session-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .session-actions {
        justify-content: flex-start;
        width: 100%;
    }
}

@media (max-width: 576px) {
    .session-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-session {
        justify-content: center;
        width: 100%;
    }
    
    .session-status {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.8rem;
    }
    
    .filter-actions {
        flex-direction: column;
    }
}
</style>

<main class="container-fluid py-4">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h1 class="h2 text-primary mb-2">
                        <i class="bi bi-clock-history me-2"></i>
                        Séances Passées
                    </h1>
                    <p class="text-muted mb-0">Consultez l'historique de vos séances et accédez aux enregistrements</p>
                </div>
                <div class="btn-toolbar">
                    <a href="schedule-session.php" class="btn btn-primary me-2">
                        <i class="bi bi-plus-circle me-1"></i>Nouvelle Séance
                    </a>
                    <a href="my-sessions.php" class="btn btn-outline-secondary">
                        <i class="bi bi-calendar-event me-1"></i>Toutes les Séances
                    </a>
                </div>
            </div>
        </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card border-primary">
                        <div class="card-body text-center">
                            <div class="display-6 text-primary"><?= $stats['total_sessions'] ?></div>
                            <small class="text-muted">Total Past Sessions</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card border-success">
                        <div class="card-body text-center">
                            <div class="display-6 text-success"><?= $stats['sessions_with_materials'] ?></div>
                            <small class="text-muted">With Materials</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card border-info">
                        <div class="card-body text-center">
                            <div class="display-6 text-info"><?= $stats['sessions_with_recordings'] ?></div>
                            <small class="text-muted">With Recordings</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card border-warning">
                        <div class="card-body text-center">
                            <div class="display-6 text-warning"><?= $stats['sessions_with_pdfs'] ?></div>
                            <small class="text-muted">With PDF Materials</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-funnel me-2"></i>
                        Filter & Search Sessions
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="search" class="form-label">
                                    <i class="bi bi-search me-1"></i>Search
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="search" 
                                       name="search" 
                                       placeholder="Search by title or description..."
                                       value="<?= htmlspecialchars($search_term) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="subject" class="form-label">
                                    <i class="bi bi-book me-1"></i>Subject
                                </label>
                                <select class="form-select" id="subject" name="subject">
                                    <option value="">All Subjects</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?= $subject['id'] ?>" 
                                                <?= $subject_filter == $subject['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($subject['name']) ?> (<?= htmlspecialchars($subject['grade_name']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="date_from" class="form-label">
                                    <i class="bi bi-calendar me-1"></i>From Date
                                </label>
                                <input type="date" 
                                       class="form-control" 
                                       id="date_from" 
                                       name="date_from"
                                       value="<?= htmlspecialchars($date_from) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="date_to" class="form-label">
                                    <i class="bi bi-calendar me-1"></i>To Date
                                </label>
                                <input type="date" 
                                       class="form-control" 
                                       id="date_to" 
                                       name="date_to"
                                       value="<?= htmlspecialchars($date_to) ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="has_recording" class="form-label">
                                    <i class="bi bi-camera-video me-1"></i>Has Materials
                                </label>
                                <select class="form-select" id="has_recording" name="has_recording">
                                    <option value="">All Sessions</option>
                                    <option value="yes" <?= $has_recording === 'yes' ? 'selected' : '' ?>>With Materials</option>
                                    <option value="no" <?= $has_recording === 'no' ? 'selected' : '' ?>>Without Materials</option>
                                </select>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="past-sessions.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise me-1"></i>Reset Filters
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i>Apply Filters
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Sessions List -->
            <div class="row">
                <div class="col-12">
                    <?php if (empty($past_sessions)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-calendar-x display-1 text-muted mb-3"></i>
                                <h4 class="text-muted">No Past Sessions Found</h4>
                                <p class="text-muted">
                                    <?php if (!empty($search_term) || $subject_filter > 0 || !empty($date_from) || !empty($date_to) || !empty($has_recording)): ?>
                                        Try adjusting your filters or <a href="past-sessions.php">clear all filters</a>.
                                    <?php else: ?>
                                        You haven't conducted any sessions yet. <a href="schedule-session.php">Schedule your first session</a>.
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($past_sessions as $session): ?>
                            <div class="card mb-3 shadow-sm">
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Session Information -->
                                        <div class="col-md-8">
                                            <div class="d-flex align-items-start mb-2">
                                                <div class="flex-grow-1">
                                                    <h5 class="card-title mb-1">
                                                        <i class="bi bi-play-circle text-primary me-2"></i>
                                                        <?= htmlspecialchars($session['title']) ?>
                                                    </h5>
                                                    <div class="mb-2">
                                                        <span class="badge bg-primary me-2">
                                                            <i class="bi bi-book me-1"></i>
                                                            <?= htmlspecialchars($session['subject_name']) ?>
                                                        </span>
                                                        <span class="badge bg-secondary me-2">
                                                            <i class="bi bi-mortarboard me-1"></i>
                                                            <?= htmlspecialchars($session['grade_name']) ?>
                                                        </span>
                                                        <span class="badge bg-info">
                                                            <i class="bi bi-calendar me-1"></i>
                                                            <?= date('d/m/Y H:i', strtotime($session['session_datetime'])) ?>
                                                        </span>
                                                    </div>
                                                    <?php if (!empty($session['description'])): ?>
                                                        <p class="card-text text-muted small mb-2">
                                                            <?= nl2br(htmlspecialchars(substr($session['description'], 0, 150))) ?>
                                                            <?php if (strlen($session['description']) > 150): ?>...<?php endif; ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Materials Available -->
                                            <div class="d-flex flex-wrap gap-2 mb-2">
                                                <?php if (!empty($session['recording_url'])): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-camera-video me-1"></i>Recording Available
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($session['pdf_path'])): ?>
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="bi bi-file-pdf me-1"></i>PDF Materials
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($session['notes'])): ?>
                                                    <span class="badge bg-info">
                                                        <i class="bi bi-journal-text me-1"></i>Notes Available
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (empty($session['recording_url']) && empty($session['pdf_path'])): ?>
                                                    <span class="badge bg-light text-dark">
                                                        <i class="bi bi-x-circle me-1"></i>No Materials
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Action Buttons -->
                                        <div class="col-md-4 text-end">
                                            <div class="btn-group-vertical d-grid gap-2">
                                                <!-- View Details Button -->
                                                <button class="btn btn-outline-primary btn-sm" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#sessionModal<?= $session['id'] ?>">
                                                    <i class="bi bi-eye me-1"></i>View Details
                                                </button>
                                                
                                                <?php if (!empty($session['recording_url'])): ?>
                                                    <!-- Watch Recording Button -->
                                                    <a href="<?= htmlspecialchars($session['recording_url']) ?>" 
                                                       target="_blank" 
                                                       class="btn btn-success btn-sm">
                                                        <i class="bi bi-play-circle me-1"></i>Watch Recording
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <?php if (!empty($session['pdf_path'])): ?>
                                                    <!-- Download PDF Button -->
                                                    <a href="../uploads/recordings/<?= htmlspecialchars(basename($session['pdf_path'])) ?>" 
                                                       target="_blank" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="bi bi-download me-1"></i>Download PDF
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <!-- Upload Materials Button (if none exist) -->
                                                <?php if (empty($session['recording_url']) && empty($session['pdf_path'])): ?>
                                                    <a href="upload-recording.php?session_id=<?= $session['id'] ?>" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="bi bi-cloud-upload me-1"></i>Add Materials
                                                    </a>
                                                <?php else: ?>
                                                    <!-- Edit Materials Button -->
                                                    <a href="upload-recording.php?session_id=<?= $session['id'] ?>" 
                                                       class="btn btn-outline-secondary btn-sm">
                                                        <i class="bi bi-pencil me-1"></i>Edit Materials
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Session Details Modal -->
                            <div class="modal fade" id="sessionModal<?= $session['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">
                                                <i class="bi bi-info-circle me-2"></i>
                                                <?= htmlspecialchars($session['title']) ?>
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6><i class="bi bi-calendar-event me-2"></i>Session Details</h6>
                                                    <p><strong>Subject:</strong> <?= htmlspecialchars($session['subject_name']) ?></p>
                                                    <p><strong>Grade:</strong> <?= htmlspecialchars($session['grade_name']) ?></p>
                                                    <p><strong>Date & Time:</strong> <?= date('l, d F Y \a\t H:i', strtotime($session['session_datetime'])) ?></p>
                                                    <?php if (!empty($session['meeting_link'])): ?>
                                                        <p><strong>Meeting Link:</strong> 
                                                            <a href="<?= htmlspecialchars($session['meeting_link']) ?>" target="_blank">
                                                                <?= htmlspecialchars($session['meeting_link']) ?>
                                                            </a>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6><i class="bi bi-folder me-2"></i>Available Materials</h6>
                                                    <?php if (!empty($session['recording_url'])): ?>
                                                        <p>
                                                            <i class="bi bi-camera-video text-success me-2"></i>
                                                            <strong>Recording:</strong> 
                                                            <a href="<?= htmlspecialchars($session['recording_url']) ?>" target="_blank" class="btn btn-sm btn-success ms-2">
                                                                <i class="bi bi-play-circle me-1"></i>Watch
                                                            </a>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!empty($session['pdf_path'])): ?>
                                                        <p>
                                                            <i class="bi bi-file-pdf text-warning me-2"></i>
                                                            <strong>PDF Materials:</strong>
                                                            <a href="../uploads/recordings/<?= htmlspecialchars(basename($session['pdf_path'])) ?>" 
                                                               target="_blank" 
                                                               class="btn btn-sm btn-warning ms-2">
                                                                <i class="bi bi-download me-1"></i>Download
                                                            </a>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (empty($session['recording_url']) && empty($session['pdf_path'])): ?>
                                                        <p class="text-muted">
                                                            <i class="bi bi-x-circle me-2"></i>No materials available
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($session['description'])): ?>
                                                <hr>
                                                <h6><i class="bi bi-card-text me-2"></i>Description</h6>
                                                <p><?= nl2br(htmlspecialchars($session['description'])) ?></p>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($session['notes'])): ?>
                                                <hr>
                                                <h6><i class="bi bi-journal-text me-2"></i>Session Notes</h6>
                                                <p><?= nl2br(htmlspecialchars($session['notes'])) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <a href="upload-recording.php?session_id=<?= $session['id'] ?>" class="btn btn-primary">
                                                <i class="bi bi-pencil me-1"></i>Edit Materials
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Results Summary -->
                        <div class="card bg-light border-0 mt-3">
                            <div class="card-body text-center">
                                <small class="text-muted">
                                    Showing <?= count($past_sessions) ?> past session(s)
                                    <?php if (!empty($search_term) || $subject_filter > 0 || !empty($date_from) || !empty($date_to) || !empty($has_recording)): ?>
                                        with applied filters
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
    </div>
</main>

<?php
// Include footer template
require_once '../includes/footer.php';
?>