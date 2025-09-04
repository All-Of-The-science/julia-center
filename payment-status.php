<?php
/**
 * Payment Status & History Page - Phase 12D
 * Shows user's payment history and premium status
 */

// Include configuration and authentication
require_once 'config.php';
require_once 'auth.php';
require_once 'db_connect.php';

// Check if user is logged in
requireLogin();

// Get current user info
$user_id = getUserId();
$username = getUsername();

// Get premium status details
$premium_status = getPremiumStatus();
$payment_history = getPaymentHistory($user_id, 20); // Get last 20 payments
$has_pending = hasPendingPaymentRequest($user_id);

// Include header
include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <!-- Premium Status Card -->
        <div class="col-lg-4 mb-4">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-header <?php echo $premium_status['is_premium'] ? 'bg-success' : 'bg-warning'; ?> text-white">
                    <h5 class="card-title mb-0 font-serif">
                        <i class="fas <?php echo $premium_status['is_premium'] ? 'fa-crown' : 'fa-info-circle'; ?> me-2"></i>
                        Statut Premium
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <?php if ($premium_status['is_premium']): ?>
                            <div class="badge bg-success fs-6 px-3 py-2 mb-3">
                                <i class="fas fa-star me-2"></i>Premium Actif
                            </div>
                            <p class="text-success mb-2">
                                <strong>Félicitations !</strong> Votre accès premium est actif.
                            </p>
                            <?php if ($premium_status['expires_at']): ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-calendar-alt me-2"></i>
                                    <?php echo formatPremiumExpiration($premium_status['expires_at']); ?>
                                    <br><small>Jours restants: <?php echo $premium_status['days_remaining']; ?></small>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="badge bg-secondary fs-6 px-3 py-2 mb-3">
                                <i class="fas fa-user me-2"></i>Compte Gratuit
                            </div>
                            <p class="text-muted mb-2">
                                Passez au premium pour accéder à tous les contenus.
                            </p>
                            <a href="payment-request.php" class="btn btn-gold btn-sm">
                                <i class="fas fa-upgrade me-2"></i>Passer au Premium
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($has_pending): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock me-2"></i>
                            <strong>Demande en cours</strong><br>
                            Votre demande de paiement est en cours de traitement.
                        </div>
                    <?php endif; ?>

                    <!-- Premium Benefits -->
                    <div class="mt-3">
                        <h6 class="text-deep-navy mb-2">Avantages Premium:</h6>
                        <ul class="list-unstyled text-sm">
                            <li><i class="fas fa-check text-success me-2"></i>Accès à toutes les matières</li>
                            <li><i class="fas fa-check text-success me-2"></i>Séances live illimitées</li>
                            <li><i class="fas fa-check text-success me-2"></i>Support prioritaire</li>
                            <li><i class="fas fa-check text-success me-2"></i>Téléchargement des PDFs</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-deep-navy text-white">
                    <h5 class="card-title mb-0 font-serif">
                        <i class="fas fa-history me-2"></i>
                        Historique des Paiements
                    </h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($payment_history)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucun historique de paiement</h5>
                            <p class="text-muted">Vos demandes de paiement apparaîtront ici.</p>
                            <a href="payment-request.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Faire une demande
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Montant</th>
                                        <th>Statut</th>
                                        <th>Date de demande</th>
                                        <th>Traité le</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payment_history as $payment): ?>
                                    <tr>
                                        <td>
                                            <span class="font-monospace">#<?php echo $payment['id']; ?></span>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                <?php echo number_format($payment['amount'], 0, ',', ' '); ?> TND
                                            </strong>
                                        </td>
                                        <td>
                                            <?php
                                            $status_classes = [
                                                'pending' => 'bg-warning',
                                                'approved' => 'bg-success',
                                                'rejected' => 'bg-danger'
                                            ];
                                            
                                            $status_texts = [
                                                'pending' => 'En attente',
                                                'approved' => 'Approuvé',
                                                'rejected' => 'Rejeté'
                                            ];
                                            
                                            $status_class = $status_classes[$payment['status']] ?? 'bg-secondary';
                                            $status_text = $status_texts[$payment['status']] ?? 'Inconnu';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y H:i', strtotime($payment['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($payment['processed_at']): ?>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y H:i', strtotime($payment['processed_at'])); ?>
                                                    <?php if ($payment['processed_by_name']): ?>
                                                        <br>par <?php echo htmlspecialchars($payment['processed_by_name']); ?>
                                                    <?php endif; ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info" 
                                                    onclick="showPaymentDetails(<?php echo htmlspecialchars(json_encode($payment)); ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($payment_history)): ?>
                <div class="card-footer bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            Derniers <?php echo count($payment_history); ?> paiements
                        </small>
                        <a href="payment-request.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus me-2"></i>Nouvelle demande
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 bg-light">
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3 mb-3 mb-md-0">
                            <a href="payment-request.php" class="btn btn-outline-primary btn-lg w-100">
                                <i class="fas fa-credit-card d-block mb-2"></i>
                                Demander Premium
                            </a>
                        </div>
                        <div class="col-md-3 mb-3 mb-md-0">
                            <a href="subjects.php" class="btn btn-outline-success btn-lg w-100">
                                <i class="fas fa-book d-block mb-2"></i>
                                Mes Cours
                            </a>
                        </div>
                        <div class="col-md-3 mb-3 mb-md-0">
                            <a href="live-sessions.php" class="btn btn-outline-info btn-lg w-100">
                                <i class="fas fa-video d-block mb-2"></i>
                                Séances Live
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="contact.php" class="btn btn-outline-warning btn-lg w-100">
                                <i class="fas fa-headset d-block mb-2"></i>
                                Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Details Modal -->
<div class="modal fade" id="paymentDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-deep-navy text-white">
                <h5 class="modal-title">
                    <i class="fas fa-receipt me-2"></i>
                    Détails du Paiement
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="paymentDetailsContent">
                <!-- Content will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
function showPaymentDetails(payment) {
    const modal = new bootstrap.Modal(document.getElementById('paymentDetailsModal'));
    const content = document.getElementById('paymentDetailsContent');
    
    const statusBadge = {
        'pending': '<span class="badge bg-warning">En attente</span>',
        'approved': '<span class="badge bg-success">Approuvé</span>',
        'rejected': '<span class="badge bg-danger">Rejeté</span>'
    }[payment.status] || '<span class="badge bg-secondary">Inconnu</span>';
    
    content.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-deep-navy">Informations générales</h6>
                <table class="table table-sm">
                    <tr><td><strong>ID de la demande:</strong></td><td>#${payment.id}</td></tr>
                    <tr><td><strong>Montant:</strong></td><td><strong class="text-success">${parseFloat(payment.amount).toFixed(0)} TND</strong></td></tr>
                    <tr><td><strong>Numéro D17:</strong></td><td class="font-monospace">${payment.phone_number}</td></tr>
                    <tr><td><strong>Statut:</strong></td><td>${statusBadge}</td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="text-deep-navy">Dates et traitement</h6>
                <table class="table table-sm">
                    <tr><td><strong>Demande créée:</strong></td><td>${new Date(payment.created_at).toLocaleString('fr-FR')}</td></tr>
                    ${payment.processed_at ? `<tr><td><strong>Traitée le:</strong></td><td>${new Date(payment.processed_at).toLocaleString('fr-FR')}</td></tr>` : '<tr><td><strong>Traitée le:</strong></td><td class="text-muted">En attente</td></tr>'}
                    ${payment.processed_by_name ? `<tr><td><strong>Traitée par:</strong></td><td>${payment.processed_by_name}</td></tr>` : '<tr><td><strong>Traitée par:</strong></td><td class="text-muted">-</td></tr>'}
                </table>
            </div>
        </div>
        ${payment.notes ? `
            <div class="mt-3">
                <h6 class="text-deep-navy">Notes</h6>
                <div class="bg-light p-3 rounded">
                    <pre class="mb-0" style="white-space: pre-wrap;">${payment.notes}</pre>
                </div>
            </div>
        ` : ''}
        
        ${payment.status === 'approved' ? `
            <div class="alert alert-success mt-3">
                <i class="fas fa-check-circle me-2"></i>
                <strong>Paiement approuvé !</strong> Votre accès premium a été activé pour 30 jours.
            </div>
        ` : ''}
        
        ${payment.status === 'rejected' ? `
            <div class="alert alert-danger mt-3">
                <i class="fas fa-times-circle me-2"></i>
                <strong>Paiement rejeté.</strong> Contactez le support pour plus d'informations.
            </div>
        ` : ''}
    `;
    
    modal.show();
}

// Auto-refresh status every 30 seconds if there are pending payments
<?php if ($has_pending): ?>
setInterval(() => {
    if (document.visibilityState === 'visible') {
        location.reload();
    }
}, 30000);
<?php endif; ?>

// INTELLIGENT NOTIFICATION CONTEXT HANDLING FOR PAYMENTS
document.addEventListener('DOMContentLoaded', function() {
    handlePaymentNotificationContext();
});

function handlePaymentNotificationContext() {
    const urlParams = new URLSearchParams(window.location.search);
    const requestId = urlParams.get('request');
    const shouldHighlight = urlParams.get('highlight') === 'true';
    const result = urlParams.get('result'); // payment_approved or payment_rejected
    const shouldCelebrate = urlParams.get('celebrate') === 'true';
    const showCelebration = urlParams.get('show_celebration') === 'true';
    
    // Check sessionStorage for notification context
    const notificationContext = sessionStorage.getItem('notification_context');
    let context = null;
    
    if (notificationContext) {
        try {
            context = JSON.parse(notificationContext);
            sessionStorage.removeItem('notification_context');
        } catch (e) {
            console.log('Could not parse notification context');
        }
    }
    
    // Handle payment result celebration
    if ((result === 'payment_approved' && shouldCelebrate) || showCelebration) {
        showPaymentSuccessCelebration();
    } else if (result === 'payment_rejected') {
        showPaymentRejectionSupport();
    }
    
    // Highlight specific payment request
    if (requestId && shouldHighlight) {
        highlightPaymentRequest(requestId);
    }
    
    // Add arrival animation for notification-based visits
    if (context && context.fromNotification) {
        addPaymentPageArrivalAnimation();
    }
}

// Show celebration for approved payments
function showPaymentSuccessCelebration() {
    // Create celebration overlay
    const celebration = document.createElement('div');
    celebration.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(40, 167, 69, 0.1);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    `;
    
    celebration.innerHTML = `
        <div class="text-center" style="animation: celebration-bounce 1s ease-out;">
            <div style="font-size: 4rem; color: #28a745; margin-bottom: 1rem;">
                🎉✨💳✨🎉
            </div>
            <h2 style="color: #28a745; font-weight: bold; margin-bottom: 0.5rem;">
                Paiement Approuvé !
            </h2>
            <p style="color: #155724; font-size: 1.2rem;">
                Votre accès premium a été activé avec succès !
            </p>
        </div>
    `;
    
    document.body.appendChild(celebration);
    
    // Remove after 4 seconds
    setTimeout(() => {
        celebration.style.opacity = '0';
        celebration.style.transition = 'opacity 1s ease-out';
        setTimeout(() => celebration.remove(), 1000);
    }, 4000);
    
    // Add confetti effect
    createConfettiEffect();
}

// Show supportive message for rejected payments
function showPaymentRejectionSupport() {
    const support = document.createElement('div');
    support.className = 'alert alert-warning alert-dismissible fade show position-fixed';
    support.style.cssText = `
        top: 80px;
        right: 20px;
        z-index: 1050;
        max-width: 400px;
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        border-radius: 15px;
        border-left: 4px solid #ffc107;
    `;
    
    support.innerHTML = `
        <div class="d-flex align-items-start">
            <i class="fas fa-heart text-warning me-3 mt-1 fs-5"></i>
            <div>
                <strong>Nous sommes là pour vous aider !</strong><br>
                <p class="mb-2">Votre demande n'a pas été approuvée cette fois, mais ne vous inquiétez pas.</p>
                <small class="text-muted">
                    <a href="contact.php" class="text-warning"><strong>Contactez-nous</strong></a> 
                    pour comprendre les prochaines étapes.
                </small>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(support);
    
    // Auto-dismiss after 10 seconds
    setTimeout(() => {
        if (support.parentNode) {
            const bsAlert = new bootstrap.Alert(support);
            bsAlert.close();
        }
    }, 10000);
}

// Highlight specific payment request
function highlightPaymentRequest(requestId) {
    // Find payment row by ID
    const paymentRow = document.querySelector(`tr[data-payment-id="${requestId}"]`);
    if (!paymentRow) {
        // Try to find by content if no data attribute
        const rows = document.querySelectorAll('tbody tr');
        for (let row of rows) {
            if (row.textContent.includes(`#${requestId}`)) {
                highlightElement(row);
                return;
            }
        }
    } else {
        highlightElement(paymentRow);
    }
}

// Generic element highlighting
function highlightElement(element) {
    element.style.background = 'linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1))';
    element.style.border = '2px solid #667eea';
    element.style.borderRadius = '10px';
    element.style.animation = 'gentle-pulse 2s ease-in-out 3';
    
    // Scroll into view
    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
    
    // Remove highlight after 6 seconds
    setTimeout(() => {
        element.style.background = '';
        element.style.border = '';
        element.style.borderRadius = '';
        element.style.animation = '';
    }, 6000);
}

// Add page arrival animation
function addPaymentPageArrivalAnimation() {
    const container = document.querySelector('.container');
    if (container) {
        container.style.opacity = '0';
        container.style.transform = 'translateY(30px)';
        container.style.transition = 'all 0.8s ease-out';
        
        setTimeout(() => {
            container.style.opacity = '1';
            container.style.transform = 'translateY(0)';
        }, 100);
    }
}

// Create confetti effect for celebrations
function createConfettiEffect() {
    const colors = ['#667eea', '#764ba2', '#28a745', '#ffc107', '#17a2b8'];
    
    for (let i = 0; i < 50; i++) {
        setTimeout(() => {
            const confetti = document.createElement('div');
            confetti.style.cssText = `
                position: fixed;
                top: -10px;
                left: ${Math.random() * 100}%;
                width: 10px;
                height: 10px;
                background: ${colors[Math.floor(Math.random() * colors.length)]};
                border-radius: 50%;
                pointer-events: none;
                z-index: 10000;
                animation: confetti-fall 3s ease-out forwards;
            `;
            
            document.body.appendChild(confetti);
            
            setTimeout(() => confetti.remove(), 3000);
        }, i * 50);
    }
}
</script>

<style>
.text-deep-navy {
    color: var(--jc-deep-navy);
}

.card {
    border-radius: 15px;
    overflow: hidden;
}

.badge {
    font-size: 0.75rem;
}

.btn-lg .fas {
    font-size: 1.5rem;
}

@media (max-width: 768px) {
    .container {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .btn-lg {
        padding: 0.5rem 1rem;
    }
    
    .btn-lg .fas {
        font-size: 1.25rem;
    }
}

/* Enhanced UX Animations for Payment Notifications */
@keyframes celebration-bounce {
    0%, 20%, 60%, 100% { transform: translateY(0) scale(1); }
    40% { transform: translateY(-20px) scale(1.1); }
    80% { transform: translateY(-10px) scale(1.05); }
}

@keyframes gentle-pulse {
    0%, 100% { 
        box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.4); 
        transform: scale(1);
    }
    50% { 
        box-shadow: 0 0 0 10px rgba(102, 126, 234, 0); 
        transform: scale(1.02);
    }
}

@keyframes confetti-fall {
    0% {
        transform: translateY(-10px) rotate(0deg);
        opacity: 1;
    }
    100% {
        transform: translateY(100vh) rotate(360deg);
        opacity: 0;
    }
}

/* Enhanced notification arrival animations */
@keyframes payment-arrival {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Smooth transitions for payment elements */
.card, .table-responsive, .btn-lg {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Enhanced hover effects */
.table tbody tr:hover {
    background-color: rgba(102, 126, 234, 0.05) !important;
    transform: scale(1.01);
}

/* Special celebration styles */
.celebration-mode {
    background: linear-gradient(135deg, rgba(40, 167, 69, 0.05), rgba(255, 193, 7, 0.05));
}
</style>

<?php include 'includes/footer.php'; ?>