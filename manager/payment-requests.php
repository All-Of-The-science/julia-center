<?php
/**
 * Manager Payment Requests Interface - Phase 12C
 * Manager interface for processing payment requests
 */

// CRITICAL FIX: Include session initialization FIRST (like student_dashboard.php does)
require_once '../session_init.php';

// Include configuration and authentication
require_once '../config.php';
require_once '../auth.php';
require_once '../db_connect.php';

// Include notification system
require_once '../notifications.php';

// Check if user is logged in and is admin/manager
requireLogin();
$user_role = getUserRole();
if ($user_role !== 'manager' && $user_role !== 'admin') {
    header('Location: ../dashboard.php');
    exit;
}

// Get current admin info
$admin_id = getUserId();
$admin_username = getUsername();

// Initialize variables
$success_message = '';
$error_message = '';
$filter_status = $_GET['status'] ?? 'all';
$search_query = $_GET['search'] ?? '';

// Process approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $db = getDBConnection();
    
    if ($db === null) {
        $error_message = "Erreur de connexion à la base de données.";
    } else {
        $request_id = intval($_POST['request_id'] ?? 0);
        $action = $_POST['action'];
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        if ($request_id > 0 && in_array($action, ['approve', 'reject'])) {
            try {
                $db->beginTransaction();
                
                // Get request details with lock to prevent race conditions
                $stmt = $db->prepare("
                    SELECT pr.*, u.username, u.email, u.premium_status, u.premium_expires_at
                    FROM payment_requests pr 
                    JOIN users u ON pr.user_id = u.id 
                    WHERE pr.id = ? AND pr.status = 'pending'
                    FOR UPDATE
                ");
                $stmt->execute([$request_id]);
                $request = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$request) {
                    throw new Exception("Demande de paiement introuvable ou déjà traitée.");
                }
                
                // Log the action for debugging
                if (isDevelopment()) {
                    error_log("Processing payment request #{$request_id} for user {$request['username']} (ID: {$request['user_id']}) - Action: {$action}");
                    error_log("Current user premium status: " . $request['premium_status']);
                }
                
                $new_status = ($action === 'approve') ? 'approved' : 'rejected';
                
                // Update payment request first
                $stmt = $db->prepare("
                    UPDATE payment_requests 
                    SET status = ?, processed_by = ?, processed_at = NOW(), notes = CONCAT(COALESCE(notes, ''), '\n\n--- Admin Notes ---\n', ?)
                    WHERE id = ? AND status = 'pending'
                ");
                $update_result = $stmt->execute([$new_status, $admin_id, $admin_notes, $request_id]);
                
                if (!$update_result || $stmt->rowCount() === 0) {
                    throw new Exception("Échec de la mise à jour de la demande de paiement - elle pourrait avoir été déjà traitée.");
                }
                
                // If approved, activate premium status
                if ($action === 'approve') {
                    // Set premium expiration to 30/06/2026
                    $premium_expires = '2026-06-30 23:59:59';
                    
                    // Update user premium status with verification
                    $stmt = $db->prepare("
                        UPDATE users 
                        SET premium_status = 'active', premium_expires_at = ? 
                        WHERE id = ?
                    ");
                    $user_update_result = $stmt->execute([$premium_expires, $request['user_id']]);
                    
                    if (!$user_update_result) {
                        throw new Exception("Échec de l'activation du statut premium pour l'utilisateur.");
                    }
                    
                    if ($stmt->rowCount() === 0) {
                        throw new Exception("Aucune mise à jour du statut premium - utilisateur introuvable (ID: {$request['user_id']}).");
                    }
                    
                    // Verify the update was successful
                    $stmt = $db->prepare("
                        SELECT premium_status, premium_expires_at 
                        FROM users 
                        WHERE id = ?
                    ");
                    $stmt->execute([$request['user_id']]);
                    $updated_user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$updated_user || $updated_user['premium_status'] !== 'active') {
                        throw new Exception("Vérification échouée - le statut premium n'a pas été correctement activé. Statut actuel: " . ($updated_user['premium_status'] ?? 'NULL'));
                    }
                    
                    if (isDevelopment()) {
                        error_log("Premium status successfully updated for user {$request['user_id']}: {$updated_user['premium_status']} expires at {$updated_user['premium_expires_at']}");
                    }
                    
                    // Notify user of approval
                    notifyPaymentApproved($request['user_id'], $request_id, $request['amount']);
                } else {
                    // Notify user of rejection
                    notifyPaymentRejected($request['user_id'], $request_id, $request['amount'], $admin_notes);
                }
                
                $db->commit();
                
                $success_message = sprintf(
                    "Demande de %s %s avec succès. L'utilisateur a été notifié.%s",
                    $request['username'],
                    ($action === 'approve') ? 'approuvée' : 'rejetée',
                    ($action === 'approve') ? " Le statut premium est maintenant actif." : ""
                );
                
                if (isDevelopment()) {
                    error_log("Payment request #{$request_id} processed successfully");
                }
                
            } catch (Exception $e) {
                $db->rollback();
                $detailed_error = "Erreur lors du traitement de la demande #${request_id}: " . $e->getMessage();
                
                if (isDevelopment()) {
                    error_log("Payment processing error: " . $detailed_error);
                    $error_message = $detailed_error;
                } else {
                    error_log("Payment processing error (production): " . $detailed_error);
                    $error_message = "Une erreur est survenue lors du traitement de la demande. L'équipe technique a été notifiée.";
                }
            }
        } else {
            $error_message = "Paramètres invalides pour l'action (ID: {$request_id}, Action: {$action}).";
            if (isDevelopment()) {
                error_log("Invalid parameters for payment processing: ID={$request_id}, Action={$action}");
            }
        }
    }
}

// Get payment requests with filtering
$db = getDBConnection();
$payment_requests = [];

if ($db !== null) {
    try {
        $where_conditions = [];
        $params = [];
        
        // Status filter
        if ($filter_status !== 'all') {
            $where_conditions[] = "pr.status = ?";
            $params[] = $filter_status;
        }
        
        // Search filter
        if (!empty($search_query)) {
            $where_conditions[] = "(u.username LIKE ? OR u.email LIKE ? OR pr.phone_number LIKE ?)";
            $search_param = '%' . $search_query . '%';
            $params = array_merge($params, [$search_param, $search_param, $search_param]);
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        $stmt = $db->prepare("
            SELECT 
                pr.*,
                u.username,
                u.email,
                u.premium_status,
                u.premium_expires_at,
                processor.username as processed_by_name
            FROM payment_requests pr
            JOIN users u ON pr.user_id = u.id
            LEFT JOIN users processor ON pr.processed_by = processor.id
            {$where_clause}
            ORDER BY 
                CASE pr.status 
                    WHEN 'pending' THEN 1 
                    WHEN 'approved' THEN 2 
                    WHEN 'rejected' THEN 3 
                END,
                pr.created_at DESC
        ");
        
        $stmt->execute($params);
        $payment_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error fetching payment requests: " . $e->getMessage());
        }
        $error_message = "Erreur lors du chargement des demandes de paiement.";
    }
}

// Get statistics
$stats = [
    'total' => 0,
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'today' => 0
];

if ($db !== null) {
    try {
        // Total counts by status
        $stmt = $db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today
            FROM payment_requests
        ");
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        if (isDevelopment()) {
            error_log("Error fetching stats: " . $e->getMessage());
        }
    }
}

// Include header
include '../includes/header.php';
?>

<div class="container-fluid my-4">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="font-serif text-deep-navy mb-1">
                        <i class="fas fa-credit-card me-3"></i>
                        Gestion des Paiements
                    </h2>
                    <p class="text-muted mb-0">Interface de traitement des demandes de paiement premium</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-2"></i>Actualiser
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (!empty($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-list fa-2x me-3"></i>
                    <div>
                        <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                        <p class="mb-0">Total des demandes</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-clock fa-2x me-3"></i>
                    <div>
                        <h3 class="mb-0"><?php echo $stats['pending']; ?></h3>
                        <p class="mb-0">En attente</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-check-circle fa-2x me-3"></i>
                    <div>
                        <h3 class="mb-0"><?php echo $stats['approved']; ?></h3>
                        <p class="mb-0">Approuvées</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-danger text-white h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="fas fa-times-circle fa-2x me-3"></i>
                    <div>
                        <h3 class="mb-0"><?php echo $stats['rejected']; ?></h3>
                        <p class="mb-0">Rejetées</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="status" class="form-label">Filtrer par statut</label>
                    <select class="form-select" id="status" name="status">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Tous les statuts</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>En attente</option>
                        <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approuvées</option>
                        <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejetées</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="search" class="form-label">Rechercher</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Nom d'utilisateur, email, ou numéro de téléphone..."
                           value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Filtrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment Requests Table -->
    <div class="card">
        <div class="card-header bg-deep-navy text-white">
            <h5 class="card-title mb-0 font-serif">
                <i class="fas fa-table me-2"></i>
                Demandes de paiement
                <?php if (!empty($search_query) || $filter_status !== 'all'): ?>
                    <small class="ms-2">(<?php echo count($payment_requests); ?> résultat<?php echo count($payment_requests) > 1 ? 's' : ''; ?>)</small>
                <?php endif; ?>
                <?php if (isset($_GET['highlight']) && is_numeric($_GET['highlight'])): ?>
                    <span class="badge bg-warning ms-2">
                        <i class="fas fa-search me-1"></i>
                        Demande #<?php echo (int)$_GET['highlight']; ?>
                    </span>
                <?php endif; ?>
            </h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($payment_requests)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">Aucune demande de paiement trouvée</h5>
                <p class="text-muted">
                    <?php if (!empty($search_query) || $filter_status !== 'all'): ?>
                        Essayez de modifier vos critères de recherche.
                    <?php else: ?>
                        Les nouvelles demandes de paiement apparaîtront ici.
                    <?php endif; ?>
                </p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>ID</th>
                            <th>Utilisateur</th>
                            <th>Téléphone</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Date de demande</th>
                            <th>Traité par</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $highlight_id = isset($_GET['highlight']) ? (int)$_GET['highlight'] : null;
                        foreach ($payment_requests as $request): 
                            $is_highlighted = ($highlight_id && $request['id'] == $highlight_id);
                        ?>
                        <tr <?php echo $is_highlighted ? 'class="table-warning" id="highlighted-row"' : ''; ?>>
                            <td>
                                <span class="font-monospace">#<?php echo $request['id']; ?></span>
                                <?php if ($is_highlighted): ?>
                                    <i class="fas fa-search text-warning ms-1" title="Demande mise en évidence"></i>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div>
                                        <strong><?php echo htmlspecialchars($request['username']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($request['email']); ?></small>
                                        <?php if ($request['premium_status'] === 'active'): ?>
                                            <br><span class="badge bg-success">Premium actif</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="font-monospace"><?php echo htmlspecialchars($request['phone_number']); ?></span>
                            </td>
                            <td>
                                <strong class="text-success"><?php echo number_format($request['amount'], 0, ',', ' '); ?> TND</strong>
                            </td>
                            <td>
                                <?php
                                $status_class = [
                                    'pending' => 'bg-warning',
                                    'approved' => 'bg-success',
                                    'rejected' => 'bg-danger'
                                ][$request['status']] ?? 'bg-secondary';
                                
                                $status_text = [
                                    'pending' => 'En attente',
                                    'approved' => 'Approuvée',
                                    'rejected' => 'Rejetée'
                                ][$request['status']] ?? 'Inconnu';
                                ?>
                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </td>
                            <td>
                                <span class="text-muted"><?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?></span>
                            </td>
                            <td>
                                <?php if ($request['processed_by_name']): ?>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($request['processed_by_name']); ?>
                                        <br><?php echo date('d/m/Y H:i', strtotime($request['processed_at'])); ?>
                                    </small>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($request['status'] === 'pending'): ?>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-success" onclick="showActionModal(<?php echo $request['id']; ?>, 'approve', '<?php echo htmlspecialchars($request['username']); ?>')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="showActionModal(<?php echo $request['id']; ?>, 'reject', '<?php echo htmlspecialchars($request['username']); ?>')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-info" onclick="showDetailsModal(<?php echo htmlspecialchars(json_encode($request)); ?>)">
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
    </div>
</div>

<!-- Action Modal (Approve/Reject) -->
<div class="modal fade" id="actionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="actionForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="request_id" id="actionRequestId">
                    <input type="hidden" name="action" id="actionType">
                    
                    <div class="alert" id="actionAlert"></div>
                    
                    <div class="mb-3">
                        <label for="admin_notes" class="form-label">Notes administratives</label>
                        <textarea class="form-control" id="admin_notes" name="admin_notes" rows="3" 
                                  placeholder="Ajoutez des notes sur cette décision (optionnel)..."></textarea>
                        <div class="form-text">Ces notes seront ajoutées au dossier et visible par l'utilisateur.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn" id="actionSubmitBtn"></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-deep-navy text-white">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle me-2"></i>
                    Détails de la demande
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailsContent">
                <!-- Content will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
// Show action modal (approve/reject)
function showActionModal(requestId, action, username) {
    const modal = new bootstrap.Modal(document.getElementById('actionModal'));
    const title = document.getElementById('actionModalTitle');
    const alert = document.getElementById('actionAlert');
    const submitBtn = document.getElementById('actionSubmitBtn');
    
    document.getElementById('actionRequestId').value = requestId;
    document.getElementById('actionType').value = action;
    document.getElementById('admin_notes').value = '';
    
    if (action === 'approve') {
        title.textContent = `Approuver le paiement de ${username}`;
        alert.className = 'alert alert-success';
        alert.innerHTML = '<i class="fas fa-check-circle me-2"></i>Cette action activera le statut premium de l\'utilisateur pour 30 jours.';
        submitBtn.className = 'btn btn-success';
        submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Approuver';
    } else {
        title.textContent = `Rejeter le paiement de ${username}`;
        alert.className = 'alert alert-warning';
        alert.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Cette action rejettera définitivement la demande de paiement.';
        submitBtn.className = 'btn btn-danger';
        submitBtn.innerHTML = '<i class="fas fa-times me-2"></i>Rejeter';
    }
    
    modal.show();
}

// Show details modal
function showDetailsModal(request) {
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    const content = document.getElementById('detailsContent');
    
    const statusBadge = {
        'pending': '<span class="badge bg-warning">En attente</span>',
        'approved': '<span class="badge bg-success">Approuvée</span>',
        'rejected': '<span class="badge bg-danger">Rejetée</span>'
    }[request.status] || '<span class="badge bg-secondary">Inconnu</span>';
    
    const premiumStatus = request.premium_status === 'active' 
        ? '<span class="badge bg-success">Actif</span>' 
        : '<span class="badge bg-secondary">Inactif</span>';
    
    content.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-deep-navy">Informations utilisateur</h6>
                <table class="table table-sm">
                    <tr><td><strong>ID:</strong></td><td>#${request.id}</td></tr>
                    <tr><td><strong>Nom d'utilisateur:</strong></td><td>${request.username}</td></tr>
                    <tr><td><strong>Email:</strong></td><td>${request.email}</td></tr>
                    <tr><td><strong>Statut premium:</strong></td><td>${premiumStatus}</td></tr>
                    ${request.premium_expires_at ? `<tr><td><strong>Expire le:</strong></td><td>${new Date(request.premium_expires_at).toLocaleDateString('fr-FR')}</td></tr>` : ''}
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="text-deep-navy">Détails du paiement</h6>
                <table class="table table-sm">
                    <tr><td><strong>Téléphone:</strong></td><td class="font-monospace">${request.phone_number}</td></tr>
                    <tr><td><strong>Montant:</strong></td><td><strong class="text-success">${parseFloat(request.amount).toFixed(0)} TND</strong></td></tr>
                    <tr><td><strong>Statut:</strong></td><td>${statusBadge}</td></tr>
                    <tr><td><strong>Date de demande:</strong></td><td>${new Date(request.created_at).toLocaleString('fr-FR')}</td></tr>
                    ${request.processed_by_name ? `<tr><td><strong>Traité par:</strong></td><td>${request.processed_by_name}</td></tr>` : ''}
                    ${request.processed_at ? `<tr><td><strong>Traité le:</strong></td><td>${new Date(request.processed_at).toLocaleString('fr-FR')}</td></tr>` : ''}
                </table>
            </div>
        </div>
        ${request.notes ? `
            <div class="mt-3">
                <h6 class="text-deep-navy">Notes</h6>
                <div class="bg-light p-3 rounded">
                    <pre class="mb-0" style="white-space: pre-wrap;">${request.notes}</pre>
                </div>
            </div>
        ` : ''}
    `;
    
    modal.show();
}

// Auto-refresh pending requests every 30 seconds
if (window.location.search.includes('status=pending') || window.location.search === '') {
    setInterval(() => {
        if (document.visibilityState === 'visible') {
            const currentUrl = new URL(window.location);
            if (!currentUrl.searchParams.has('no-refresh')) {
                location.reload();
            }
        }
    }, 30000);
}

// Scroll to highlighted row if present
document.addEventListener('DOMContentLoaded', function() {
    const highlightedRow = document.getElementById('highlighted-row');
    if (highlightedRow) {
        // Wait a bit for the page to fully render
        setTimeout(() => {
            highlightedRow.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
            
            // Add a pulse animation to draw attention
            highlightedRow.style.animation = 'pulse 1s ease-in-out 3 alternate';
        }, 500);
    }
});

// Add pulse animation keyframes
const style = document.createElement('style');
style.textContent = `
    @keyframes pulse {
        from { background-color: var(--bs-warning); }
        to { background-color: rgba(var(--bs-warning-rgb), 0.3); }
    }
    
    .table-warning {
        background-color: rgba(var(--bs-warning-rgb), 0.5) !important;
        border: 2px solid var(--bs-warning) !important;
    }
    
    .notification-sound {
        display: none;
    }
`;
document.head.appendChild(style);

// Enhanced notification sound and visual feedback
function showNotificationToast(title, message, type = 'info') {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <strong>${title}</strong><br>${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    // Add to page
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(toastContainer);
    }
    
    toastContainer.appendChild(toast);
    
    // Show toast
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove from DOM after it's hidden
    toast.addEventListener('hidden.bs.toast', () => {
        toast.remove();
    });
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

.table th {
    border-top: none;
    font-weight: 600;
    color: var(--jc-deep-navy);
}

.badge {
    font-size: 0.75rem;
}

.btn-group .btn {
    border-radius: 4px !important;
}

.btn-group .btn:not(:last-child) {
    margin-right: 2px;
}

@media (max-width: 768px) {
    .container-fluid {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .table-responsive {
        font-size: 0.875rem;
    }
    
    .btn-group {
        flex-direction: column;
    }
    
    .btn-group .btn:not(:last-child) {
        margin-right: 0;
        margin-bottom: 2px;
    }
}
</style>

<?php include '../includes/footer.php'; ?>