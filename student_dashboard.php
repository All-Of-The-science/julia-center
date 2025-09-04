
<?php
/**
 * Student Dashboard
 * Phase 4A: Student Dashboard HTML
 * This is the main landing page for students after they log in.
 */

// Include session initialization for proper session handling
require_once 'session_init.php';

// Include authentication helpers
require_once 'auth.php';

// Redirect user to login page if they are not logged in
requireLogin();

// Include database connection for teacher application check
require_once 'db_connect.php';

// We can add a role check to make sure only students access this page
if (getUserRole() !== 'student') {
    // For now, we can redirect them to the homepage.
    // In the future, we can create a 403 Access Denied page.
    header('Location: index.php');
    exit();
}

// Check if this student has a teacher application
$user_id = getUserId();
$pdo = getDBConnection();
if ($pdo) {
    $stmt = $pdo->prepare("SELECT id, status FROM teacher_applications WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($application) {
        // User has a teacher application, redirect to status page
        header('Location: teacher-application-status.php');
        exit();
    }
}

// Get user details from session for personalization
$username = $_SESSION['username'] ?? 'Student';

// Determine premium status details for the badge
$premiumActive = isPremium();
$premiumStatusText = $premiumActive ? 'Offre Premium' : 'Offre Gratuite';
$premiumBadgeClass = $premiumActive ? 'bg-warning text-dark' : 'bg-secondary';
$premiumExpiryText = '';
if ($premiumActive && !empty($_SESSION['premium_expires_at'])) {
    $expiryTs = strtotime($_SESSION['premium_expires_at']);
    if ($expiryTs) {
        $premiumExpiryText = ' • Expire le : ' . date('Y-m-d', $expiryTs);
    }
}
// Tooltip/label for accessibility and clarity
$premiumAriaLabel = $premiumActive
    ? ($premiumExpiryText ? 'Offre Premium, ' . trim(str_replace('•', '', $premiumExpiryText)) : 'Offre Premium')
    : 'Offre Gratuite, certains contenus nécessitent le Premium';

// Include header
require_once 'includes/header.php';
?>

<style>
    /* Custom styles for the dashboard to match the premium, modern theme */
    .dashboard-header {
        background: linear-gradient(135deg, var(--jc-deep-navy), #2a5298);
        color: white;
        padding: 4rem 1.5rem;
        border-radius: 0.75rem;
        margin-bottom: 2rem;
        text-align: center;
    }

    .dashboard-header h1 {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 2.5rem;
    }

    .dashboard-header p {
        font-size: 1.1rem;
        opacity: 0.9;
    }

    .nav-card {
        background-color: #ffffff;
        border: 1px solid #e0e0e0;
        border-radius: 0.75rem;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .nav-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
    }

    .nav-card .card-body {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 2rem;
    }

    .nav-card .icon {
        font-size: 3rem;
        color: var(--jc-gold);
        margin-bottom: 1rem;
        line-height: 1;
    }

    .nav-card .card-title {
        font-family: 'Playfair Display', serif;
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
        color: var(--jc-deep-navy);
    }

    .nav-card .card-text {
        color: #6c757d;
        flex-grow: 1;
        margin-bottom: 1.5rem;
    }

    .nav-card .btn {
        width: 100%;
        padding: 0.75rem;
        font-weight: bold;
    }
    /* Subscription badge and CTA */
    .plan-badge {
        border-radius: 999px;
        font-weight: 600;
        letter-spacing: .2px;
    }
    .badge-free {
        color: #ffffff;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(2px);
    }
    .badge-premium {
        color: var(--jc-deep-navy);
        background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        border: 1px solid #e6c300;
        box-shadow: 0 6px 18px rgba(255, 215, 0, 0.25);
    }
    .btn-cta-light {
        background: #ffffff;
        color: var(--jc-deep-navy);
        border: 1px solid #e6e9ef;
        border-radius: 999px;
        font-weight: 600;
        padding: 0.4rem 0.9rem;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.08);
        transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease;
    }
    .btn-cta-light:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.12);
        background: #f8fafc;
        color: var(--jc-deep-navy) !important;
        border-color: #e6e9ef;
    }
    .btn-cta-light:focus, .btn-cta-light:active {
        background: #ffffff;
        color: var(--jc-deep-navy) !important;
        border-color: #e6e9ef;
        box-shadow: 0 0 0 0.25rem rgba(255, 215, 0, 0.35);
    }
    .btn-cta-light i {
        color: var(--jc-gold);
        margin-right: .35rem;
    }
</style>

<main class="container my-5">

    <!-- Dashboard Header -->
    <div class="dashboard-header shadow">
        <h1>Bon retour, <?php echo htmlspecialchars($username); ?> !</h1>
        <p>Votre parcours vers l'excellence académique continue ici. Que souhaitez-vous faire aujourd'hui ?</p>
        <div class="mt-3 d-flex gap-2 justify-content-center align-items-center flex-wrap">
            <span class="plan-badge <?php echo $premiumActive ? 'badge-premium' : 'badge-free'; ?> px-3 py-2" aria-label="<?php echo htmlspecialchars($premiumAriaLabel); ?>" title="<?php echo htmlspecialchars($premiumAriaLabel); ?>">
                <?php echo $premiumStatusText; ?><?php echo $premiumExpiryText ? htmlspecialchars($premiumExpiryText) : ''; ?>
            </span>
            <?php if (!$premiumActive): ?>
                <a href="payment-request.php" class="btn btn-cta-light btn-sm" aria-label="Voir nos offres et passer en Premium">
                    <i class="fas fa-crown" aria-hidden="true"></i> Voir nos offres
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Navigation Cards -->
    <div class="row g-4">
        <!-- Card 1: Browse Subjects -->
        <div class="col-md-6 col-lg-6">
            <div class="card nav-card">
                <div class="card-body">
                    <div class="icon"><i class="fas fa-book-open"></i></div>
                    <h5 class="card-title">Parcourir les matières</h5>
                    <p class="card-text">Accédez à vos cours, leçons et exercices pour toutes les matières de votre niveau.</p>
                    <a href="subjects.php" class="btn btn-gold" aria-label="Aller aux matières de votre niveau">Voir les matières</a>
                </div>
            </div>
        </div>

        <!-- Card 2: Live Sessions -->
        <div class="col-md-6 col-lg-6">
            <div class="card nav-card">
                <div class="card-body">
                    <div class="icon"><i class="fas fa-video"></i></div>
                    <h5 class="card-title">Séances en direct</h5>
                    <p class="card-text">Consultez le calendrier des prochains cours en direct et rejoignez vos enseignants.</p>
                    <a href="live-sessions.php" class="btn btn-gold" aria-label="Voir le calendrier des séances en direct">Voir le calendrier</a>
                </div>
            </div>
        </div>

        <!-- Card 3: My Profile -->
        <div class="col-md-6 col-lg-6">
            <div class="card nav-card">
                <div class="card-body">
                    <div class="icon"><i class="fas fa-user-cog"></i></div>
                    <h5 class="card-title">Mon profil</h5>
                    <p class="card-text">Mettez à jour vos informations personnelles, modifiez votre mot de passe et gérez vos paramètres.</p>
                    <a href="settings.php" class="btn btn-outline-dark" aria-label="Gérer les paramètres du profil">Gérer le profil</a>
                </div>
            </div>
        </div>

        <!-- Card 4: Payment & Subscription -->
        <div class="col-md-6 col-lg-6">
            <div class="card nav-card">
                <div class="card-body">
                    <div class="icon"><i class="fas fa-credit-card"></i></div>
                    <h5 class="card-title">Abonnement</h5>
                    <p class="card-text">Gérez votre statut d'abonnement premium ou demandez une mise à niveau pour débloquer toutes les fonctionnalités.</p>
                    <a href="payment-request.php" class="btn btn-outline-dark" aria-label="Gérer votre abonnement">Gérer l'abonnement</a>
                </div>
            </div>
        </div>
    </div>

</main>

<?php
// Include footer
require_once 'includes/footer.php';
?>