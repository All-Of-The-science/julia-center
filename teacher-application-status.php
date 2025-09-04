<?php
// Include session initialization
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';

// Include database connection
require_once 'db_connect.php';

// Check if user is logged in
if (!isLoggedIn()) {
    // Store the intended destination for after login
    $_SESSION['redirect_after_login'] = 'teacher-application-status.php';
    header('Location: login.php');
    exit();
}

// Get current user ID
$user_id = getUserId();

// CRITICAL FIX: Refresh user role from database to catch role changes after approval
refreshUserRole();

// Initialize variables
$application = null;
$subjects = [];
$error_message = '';

// Fetch teacher application details
try {
    $pdo = getDBConnection();
    if ($pdo) {
        // Check if user has a teacher application
        $stmt = $pdo->prepare("
            SELECT ta.id, ta.user_id, ta.status, ta.experience, ta.motivation, 
                   ta.reviewed_by, ta.reviewed_at, ta.created_at,
                   u.username, u.email
            FROM teacher_applications ta
            JOIN users u ON ta.user_id = u.id
            WHERE ta.user_id = ?
        ");
        $stmt->execute([$user_id]);
        
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$application) {
            // No application found
            // Check user role - if they're a student without an application, redirect to student dashboard
            // If they're a teacher, redirect to teacher dashboard
            $role = getUserRole();
            if ($role === 'teacher') {
                header('Location: teacher/index.php');
                exit();
            } else if ($role === 'student') {
                header('Location: student_dashboard.php');
                exit();
            } else {
                header('Location: index.php');
                exit();
            }
        }
        
        // If application is approved, check if user role has been updated
        // Note: We no longer automatically redirect approved teachers so they can see the approval message
        
        // Fetch subjects for this application
        $stmt = $pdo->prepare("
            SELECT s.name, g.name as grade_name
            FROM teacher_application_subjects tas
            JOIN subjects s ON tas.subject_id = s.id
            JOIN grades g ON s.grade_id = g.id
            WHERE tas.application_id = ?
            ORDER BY g.order_num, s.order_num
        ");
        $stmt->execute([$application['id']]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        $error_message = "Impossible de se connecter à la base de données.";
    }
} catch (PDOException $e) {
    $error_message = "Une erreur s'est produite lors du chargement de votre candidature.";
    if (isDevelopment()) {
        error_log("Error fetching teacher application: " . $e->getMessage());
    }
}


// Determine status display
$status_class = '';
$status_icon = '';
$status_text = '';
$status_message = '';

if ($application) {
    switch($application['status']) {
        case 'pending':
            $status_class = 'warning';
            $status_icon = 'bi-hourglass-split';
            $status_text = 'En attente';
            $status_message = 'Votre candidature est en cours d\'examen par notre équipe. Nous vous contacterons dans les plus brefs délais.';
            break;
        case 'accepted':
        case 'approved':
            $status_class = 'success';
            $status_icon = 'bi-check-circle-fill';
            $status_text = 'Acceptée';
            $status_message = 'Félicitations ! Votre candidature a été acceptée. Vous êtes maintenant enseignant chez Julia Center et pouvez accéder à votre tableau de bord.';
            break;
        case 'refused':
        case 'rejected':
            $status_class = 'danger';
            $status_icon = 'bi-x-circle-fill';
            $status_text = 'Refusée';
            $status_message = 'Nous sommes désolés, mais votre candidature a été refusée. Vous pouvez soumettre une nouvelle candidature ultérieurement après avoir amélioré votre profil.';
            break;
        default:
            $status_class = 'secondary';
            $status_icon = 'bi-question-circle';
            $status_text = 'Statut en cours de traitement';
            $status_message = 'Le statut de votre candidature est en cours de mise à jour. Veuillez rafraîchir la page dans quelques instants.';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statut de Candidature - Julia Center</title>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .status-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .status-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 800px;
            width: 100%;
        }
        
        .card-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            text-align: center;
            padding: 40px 30px;
            position: relative;
        }
        
        .card-header h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 700;
        }
        
        .card-header p {
            margin: 15px 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .card-body {
            padding: 50px 40px;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 600;
            margin: 20px 0;
        }
        
        .status-badge.status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-badge.status-approved {
            background: #d4edda;
            color: #155724;
        }
        
        .status-badge.status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-main {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .status-icon-main {
            font-size: 5rem;
            margin-bottom: 20px;
        }
        
        .status-icon-main.text-warning {
            color: #ffc107 !important;
        }
        
        .status-icon-main.text-success {
            color: #28a745 !important;
        }
        
        .status-icon-main.text-danger {
            color: #dc3545 !important;
        }
        
        .info-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin: 30px 0;
            border-left: 4px solid #1e3c72;
        }
        
        .info-section h5 {
            color: #1e3c72;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .info-item {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
            width: 150px;
            flex-shrink: 0;
        }
        
        .info-value {
            color: #212529;
            flex-grow: 1;
        }
        
        .subjects-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .subject-tag {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .btn-logout, .btn-home, .btn-teacher {
            border: none;
            border-radius: 12px;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            margin: 10px;
        }
        
        .btn-logout {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color: #1e3c72;
        }
        
        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3);
            color: #1e3c72;
        }
        
        .btn-home {
            background: #6c757d;
            color: white;
        }
        
        .btn-home:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(108, 117, 125, 0.3);
        }
        
        .btn-teacher {
            background: linear-gradient(135deg, #28a745 0%, #34ce57 100%);
            color: white;
        }
        
        .btn-teacher:hover {
            background: linear-gradient(135deg, #218838 0%, #28a745 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(40, 167, 69, 0.3);
        }
        
        .next-steps {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            border-radius: 12px;
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #1e3c72;
        }
        
        .next-steps h6 {
            color: #1e3c72;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .next-steps ul {
            margin: 0;
            padding-left: 20px;
            color: #495057;
        }
        
        .next-steps li {
            margin-bottom: 8px;
        }
        
        @media (max-width: 768px) {
            .status-card {
                margin: 20px 10px;
            }
            
            .card-body {
                padding: 30px 25px;
            }
            
            .info-item {
                flex-direction: column;
            }
            
            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="status-container">
        <div class="status-card">
            <div class="card-header">
                <h1><i class="bi bi-mortarboard-fill"></i></h1>
                <h2>Statut de Candidature</h2>
                <p>Suivi de votre candidature enseignant</p>
            </div>
            
            <div class="card-body">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($application): ?>
                    <!-- Status Display -->
                    <div class="status-main">
                        <div class="status-icon-main text-<?php echo $status_class; ?>">
                            <i class="bi <?php echo $status_icon; ?>"></i>
                        </div>
                        <div class="status-badge status-<?php echo $application['status']; ?>">
                            <i class="bi <?php echo $status_icon; ?>"></i>
                            <?php echo $status_text; ?>
                        </div>
                        <p class="mt-3 text-muted"><?php echo $status_message; ?></p>
                    </div>
                    
                    <!-- Application Information -->
                    <div class="info-section">
                        <h5><i class="bi bi-info-circle"></i> Informations de candidature</h5>
                        
                        <div class="info-item">
                            <span class="info-label">Candidat :</span>
                            <span class="info-value"><?php echo htmlspecialchars($application['username']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Email :</span>
                            <span class="info-value"><?php echo htmlspecialchars($application['email']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Date de soumission :</span>
                            <span class="info-value"><?php echo date('d/m/Y à H:i', strtotime($application['created_at'])); ?></span>
                        </div>
                        
                        <?php if ($application['reviewed_at']): ?>
                        <div class="info-item">
                            <span class="info-label">Date d'examen :</span>
                            <span class="info-value"><?php echo date('d/m/Y à H:i', strtotime($application['reviewed_at'])); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-item">
                            <span class="info-label">Matières demandées :</span>
                            <span class="info-value">
                                <div class="subjects-list">
                                    <?php foreach ($subjects as $subject): ?>
                                        <span class="subject-tag">
                                            <?php echo htmlspecialchars($subject['name']) . ' (' . htmlspecialchars($subject['grade_name']) . ')'; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Next Steps based on status -->
                    <?php if ($application['status'] === 'pending'): ?>
                        <div class="next-steps">
                            <h6><i class="bi bi-arrow-right-circle"></i> Prochaines étapes</h6>
                            <ul>
                                <li>Notre équipe examine actuellement votre candidature</li>
                                <li>Le processus d'examen prend généralement 2-3 jours ouvrables</li>
                                <li>Vous recevrez une notification par email dès qu'une décision sera prise</li>
                                <li>Consultez régulièrement cette page pour les mises à jour</li>
                            </ul>
                        </div>
                    <?php elseif ($application['status'] === 'accepted' || $application['status'] === 'approved'): ?>
                        <div class="next-steps">
                            <h6><i class="bi bi-check-circle"></i> Félicitations ! Votre candidature a été approuvée</h6>
                            <ul>
                                <li>Votre compte a été activé en tant qu'enseignant</li>
                                <li>Vous avez maintenant accès à l'interface enseignant</li>
                                <li>Cliquez sur le bouton ci-dessous pour accéder à votre tableau de bord enseignant</li>
                                <li>Des ressources pédagogiques sont maintenant à votre disposition</li>
                            </ul>
                        </div>
                    <?php elseif ($application['status'] === 'refused' || $application['status'] === 'rejected'): ?>
                        <div class="next-steps">
                            <h6><i class="bi bi-info-circle"></i> Options disponibles</h6>
                            <ul>
                                <li>Vous pouvez améliorer votre profil et soumettre une nouvelle candidature dans 30 jours</li>
                                <li>Considérez d'acquérir plus d'expérience dans les domaines demandés</li>
                                <li>Contactez-nous pour obtenir des conseils sur votre candidature</li>
                                <li>Explorez d'autres opportunités au sein de Julia Center</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Action Buttons -->
                    <div class="text-center">
                        <?php if ($application['status'] === 'accepted' || $application['status'] === 'approved'): ?>
                        <a href="teacher/index.php" class="btn btn-teacher">
                            <i class="bi bi-person-workspace"></i> Accéder au Tableau de Bord Enseignant
                        </a>
                        <?php endif; ?>
                        <a href="logout.php" class="btn btn-logout">
                            <i class="bi bi-box-arrow-right"></i> Se déconnecter
                        </a>
                        <?php if ($application['status'] === 'refused' || $application['status'] === 'rejected'): ?>
                        <a href="index.php" class="btn btn-home">
                            <i class="bi bi-house-door"></i> Retour à l'accueil
                        </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Auto-refresh for pending status -->
    <?php if ($application && $application['status'] === 'pending'): ?>
    <script>
        // Refresh page every 5 minutes to check for status updates
        setTimeout(function() {
            location.reload();
        }, 300000); // 5 minutes in milliseconds
    </script>
    <?php endif; ?>
</body>
</html>