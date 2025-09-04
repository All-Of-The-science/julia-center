<?php
/**
 * Payment Request Form - Phase 12B
 * D17 Payment Request Processing and Form HTML
 */

// Include configuration and authentication
require_once 'config.php';
require_once 'auth.php';
require_once 'db_connect.php';

// Include notification system  
require_once 'notifications.php';

// Check if user is logged in
requireLogin();

// Get current user info
$user_id = getUserId();
$username = getUsername();
$is_premium = isPremium();

// Initialize variables for form and messages
$success_message = '';
$error_message = '';
$form_data = [
    'phone_number' => '',
    'notes' => ''
];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get database connection
    $db = getDBConnection();
    
    if ($db === null) {
        $error_message = "Erreur de connexion à la base de données. Veuillez réessayer.";
    } else {
        // Validate and sanitize input
        $phone_number = trim($_POST['phone_number'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $amount = intval($_POST['amount'] ?? 50);
        $terms_accepted = isset($_POST['terms']);
        
        // Store form data for redisplay in case of errors
        $form_data = [
            'phone_number' => $phone_number,
            'notes' => $notes
        ];
        
        // Validation
        $validation_errors = [];
        
        // Validate phone number
        if (empty($phone_number)) {
            $validation_errors[] = "Le numéro de téléphone est requis.";
        } elseif (!preg_match('/^[0-9]{8}$/', $phone_number)) {
            $validation_errors[] = "Le numéro de téléphone doit contenir exactement 8 chiffres.";
        } elseif (!in_array($phone_number[0], ['2', '3', '4', '5', '7', '9'])) {
            $validation_errors[] = "Le numéro de téléphone ne correspond pas aux préfixes tunisiens valides.";
        }
        
        // Validate amount
        if ($amount < 50 || $amount > 500) {
            $validation_errors[] = "Le montant doit être entre 50 et 500 TND.";
        }
        
        // Validate notes length
        if (strlen($notes) > 500) {
            $validation_errors[] = "Les notes ne peuvent pas dépasser 500 caractères.";
        }
        
        // Validate terms acceptance
        if (!$terms_accepted) {
            $validation_errors[] = "Vous devez accepter les conditions d'utilisation.";
        }
        
        // Check for existing pending request
        if (empty($validation_errors)) {
            try {
                $stmt = $db->prepare("SELECT COUNT(*) FROM payment_requests WHERE user_id = ? AND status = 'pending'");
                $stmt->execute([$user_id]);
                $pending_count = $stmt->fetchColumn();
                
                if ($pending_count > 0) {
                    $validation_errors[] = "Vous avez déjà une demande de paiement en attente. Veuillez attendre le traitement de votre demande précédente.";
                }
            } catch (PDOException $e) {
                if (isDevelopment()) {
                    error_log("Error checking pending requests: " . $e->getMessage());
                }
                $validation_errors[] = "Erreur lors de la vérification des demandes existantes.";
            }
        }
        
        // If validation passes, insert into database
        if (empty($validation_errors)) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO payment_requests (user_id, phone_number, amount, status, notes, created_at) 
                    VALUES (?, ?, ?, 'pending', ?, NOW())
                ");
                
                $result = $stmt->execute([$user_id, $phone_number, $amount, $notes]);
                
                if ($result) {
                    $payment_request_id = $db->lastInsertId();
                    $success_message = "Votre demande de paiement a été envoyée avec succès ! Elle sera traitée dans les 24 heures ouvrables.";
                    
                    // Notify all managers of the new payment request
                    notifyManagersOfNewPaymentRequest($payment_request_id, $user_id, $username, $amount);
                    
                    // Clear form data on success
                    $form_data = [
                        'phone_number' => '',
                        'notes' => ''
                    ];
                } else {
                    $error_message = "Erreur lors de l'enregistrement de votre demande. Veuillez réessayer.";
                }
                
            } catch (PDOException $e) {
                if (isDevelopment()) {
                    error_log("Error inserting payment request: " . $e->getMessage());
                    $error_message = "Erreur de base de données: " . $e->getMessage();
                } else {
                    $error_message = "Une erreur est survenue lors de l'enregistrement. Veuillez réessayer.";
                }
            }
        } else {
            // Join validation errors
            $error_message = "Erreurs de validation:<br>• " . implode("<br>• ", $validation_errors);
        }
    }
}

// Include header
include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-deep-navy text-white">
                    <h4 class="card-title mb-0 font-serif">
                        <i class="fas fa-credit-card me-3"></i>
                        Demande de paiement Premium
                    </h4>
                </div>
                <div class="card-body p-4">
                    
                    <!-- Success Message -->
                    <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Error Message -->
                    <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Current Status Display -->
                    <div class="alert <?php echo $is_premium ? 'alert-success' : 'alert-info'; ?> mb-4">
                        <div class="d-flex align-items-center">
                            <i class="fas <?php echo $is_premium ? 'fa-crown' : 'fa-info-circle'; ?> me-3 fs-5"></i>
                            <div>
                                <strong>Statut actuel :</strong> 
                                <?php if ($is_premium): ?>
                                    <span class="text-success">Compte Premium Actif</span>
                                    <br><small class="text-muted">Votre accès premium est déjà activé.</small>
                                <?php else: ?>
                                    <span class="text-primary">Compte Gratuit</span>
                                    <br><small class="text-muted">Passez au premium pour accéder à tous les contenus.</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Premium Benefits Info -->
                    <?php if (!$is_premium): ?>
                    <div class="mb-4">
                        <h5 class="font-serif text-deep-navy mb-3">Avantages Premium</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                    <div>
                                        <strong>Accès complet</strong>
                                        <br><small class="text-muted">Toutes les matières et modules</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <i class="fas fa-video text-success me-3 mt-1"></i>
                                    <div>
                                        <strong>Séances en direct</strong>
                                        <br><small class="text-muted">Participation aux cours live</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <i class="fas fa-download text-success me-3 mt-1"></i>
                                    <div>
                                        <strong>Téléchargements PDF</strong>
                                        <br><small class="text-muted">Cours et exercices hors ligne</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-start">
                                    <i class="fas fa-comments text-success me-3 mt-1"></i>
                                    <div>
                                        <strong>Support personnalisé</strong>
                                        <br><small class="text-muted">Chat avec les professeurs</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Payment Information -->
                    <div class="bg-light p-4 rounded mb-4">
                        <h5 class="font-serif text-deep-navy mb-3">
                            <i class="fas fa-info-circle me-2"></i>
                            Informations de paiement
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-tag text-warning me-3"></i>
                                    <div>
                                        <strong>Prix mensuel :</strong><br>
                                        <span class="h5 text-success mb-0">50 TND</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-calendar-alt text-info me-3"></i>
                                    <div>
                                        <strong>Durée :</strong><br>
                                        <span class="text-muted">30 jours d'accès premium</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-mobile-alt me-2"></i>
                            <strong>Paiement via D17 :</strong> Envoyez 50 TND au numéro D17 que nous vous communiquerons, puis remplissez le formulaire ci-dessous.
                        </div>
                    </div>

                    <!-- Payment Request Form -->
                    <form id="paymentRequestForm" method="POST" action="payment-request.php" novalidate>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">
                                    <i class="fas fa-user me-2"></i>Nom d'utilisateur
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($username); ?>" readonly>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label">
                                    <i class="fas fa-coins me-2"></i>Montant
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="amount" name="amount" 
                                           value="50" min="50" max="500" readonly>
                                    <span class="input-group-text">TND</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="phone_number" class="form-label">
                                <i class="fas fa-mobile-alt me-2"></i>
                                Numéro de téléphone D17 <span class="text-danger">*</span>
                            </label>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                                   placeholder="Ex: 12345678" 
                                   pattern="^[0-9]{8}$"
                                   maxlength="8"
                                   value="<?php echo htmlspecialchars($form_data['phone_number']); ?>"
                                   required>
                            <div class="form-text">
                                <i class="fas fa-info-circle me-1"></i>
                                Entrez votre numéro de téléphone à 8 chiffres (sans +216)
                            </div>
                            <div class="invalid-feedback">
                                Veuillez entrer un numéro de téléphone tunisien valide (8 chiffres).
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label">
                                <i class="fas fa-sticky-note me-2"></i>
                                Notes complémentaires (optionnel)
                            </label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      maxlength="500" 
                                      placeholder="Informations additionnelles sur votre paiement..."><?php echo htmlspecialchars($form_data['notes']); ?></textarea>
                            <div class="form-text">
                                <span id="notesCount"><?php echo strlen($form_data['notes']); ?></span>/500 caractères
                            </div>
                        </div>

                        <!-- Payment Instructions -->
                        <div class="alert alert-primary mb-4">
                            <h6 class="alert-heading">
                                <i class="fas fa-list-ol me-2"></i>
                                Instructions de paiement D17
                            </h6>
                            <ol class="mb-0">
                                <li>Composez <strong>*147#</strong> sur votre téléphone</li>
                                <li>Sélectionnez l'option de transfert d'argent</li>
                                <li>Entrez le numéro de destination : <strong>XX XXX XXX</strong></li>
                                <li>Confirmez le montant : <strong>50 TND</strong></li>
                                <li>Complétez la transaction</li>
                                <li>Remplissez ce formulaire avec votre numéro</li>
                            </ol>
                        </div>

                        <!-- Terms and Conditions -->
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                                <label class="form-check-label" for="terms">
                                    J'accepte les <a href="#" class="text-decoration-none" data-bs-toggle="modal" data-bs-target="#termsModal">conditions d'utilisation</a> et confirme avoir effectué le paiement D17 <span class="text-danger">*</span>
                                </label>
                                <div class="invalid-feedback">
                                    Vous devez accepter les conditions d'utilisation.
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-gold btn-lg">
                                <i class="fas fa-paper-plane me-2"></i>
                                Envoyer la demande de paiement
                            </button>
                        </div>

                        <!-- Help Text -->
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                Votre demande sera traitée dans les 24 heures ouvrables.
                            </small>
                        </div>
                    </form>

                    <!-- Alternative Contact -->
                    <div class="text-center mt-4 pt-4 border-top">
                        <p class="text-muted mb-2">Besoin d'aide avec votre paiement ?</p>
                        <a href="contact.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-headset me-2"></i>
                            Contacter le support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Terms and Conditions Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-deep-navy text-white">
                <h5 class="modal-title font-serif" id="termsModalLabel">Conditions d'utilisation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6>1. Conditions de paiement</h6>
                <p>Le paiement premium donne accès à tous les contenus et services premium pour une durée de 30 jours à compter de la validation du paiement.</p>
                
                <h6>2. Remboursement</h6>
                <p>Les paiements ne sont pas remboursables une fois l'accès premium activé, sauf en cas d'erreur technique de notre part.</p>
                
                <h6>3. Renouvellement</h6>
                <p>L'abonnement premium n'est pas automatiquement renouvelé. Vous devez effectuer un nouveau paiement avant l'expiration.</p>
                
                <h6>4. Utilisation du service</h6>
                <p>L'accès premium est personnel et ne peut être partagé avec d'autres utilisateurs.</p>
                
                <h6>5. Support technique</h6>
                <p>En cas de problème technique, contactez notre équipe support dans les 48 heures.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('paymentRequestForm');
    const phoneInput = document.getElementById('phone_number');
    const notesInput = document.getElementById('notes');
    const notesCount = document.getElementById('notesCount');
    
    // Phone number validation
    phoneInput.addEventListener('input', function() {
        const value = this.value.replace(/\D/g, ''); // Remove non-digits
        this.value = value.substring(0, 8); // Limit to 8 digits
        
        // Update validation state
        if (value.length === 8) {
            this.classList.remove('is-invalid');
            this.classList.add('is-valid');
        } else {
            this.classList.remove('is-valid');
            if (value.length > 0) {
                this.classList.add('is-invalid');
            }
        }
    });
    
    // Phone number pattern validation
    phoneInput.addEventListener('blur', function() {
        const pattern = /^[0-9]{8}$/;
        if (this.value && !pattern.test(this.value)) {
            this.classList.add('is-invalid');
            this.classList.remove('is-valid');
        }
    });
    
    // Notes character counter
    notesInput.addEventListener('input', function() {
        const count = this.value.length;
        notesCount.textContent = count;
        
        if (count > 450) {
            notesCount.className = 'text-warning';
        } else if (count > 500) {
            notesCount.className = 'text-danger';
        } else {
            notesCount.className = 'text-muted';
        }
    });
    
    // Form submission validation
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Reset all validation states
        const inputs = form.querySelectorAll('.form-control, .form-check-input');
        inputs.forEach(input => {
            input.classList.remove('is-invalid');
        });
        
        let isValid = true;
        
        // Validate phone number
        const phoneValue = phoneInput.value.trim();
        const phonePattern = /^[0-9]{8}$/;
        
        if (!phoneValue) {
            phoneInput.classList.add('is-invalid');
            isValid = false;
        } else if (!phonePattern.test(phoneValue)) {
            phoneInput.classList.add('is-invalid');
            isValid = false;
        } else {
            phoneInput.classList.add('is-valid');
        }
        
        // Validate terms checkbox
        const termsCheckbox = document.getElementById('terms');
        if (!termsCheckbox.checked) {
            termsCheckbox.classList.add('is-invalid');
            isValid = false;
        }
        
        // If validation passes, show confirmation
        if (isValid) {
            showConfirmationModal();
        } else {
            // Scroll to first invalid field
            const firstInvalid = form.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
            }
        }
    });
    
    // Show confirmation modal before final submission
    function showConfirmationModal() {
        const phoneValue = phoneInput.value;
        const notesValue = notesInput.value;
        
        const confirmationHTML = `
            <div class="modal fade" id="confirmationModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Confirmer la demande
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p><strong>Confirmez-vous les informations suivantes ?</strong></p>
                            <ul class="list-unstyled">
                                <li><i class="fas fa-user me-2"></i><strong>Utilisateur :</strong> ${document.getElementById('username').value}</li>
                                <li><i class="fas fa-coins me-2"></i><strong>Montant :</strong> 50 TND</li>
                                <li><i class="fas fa-mobile-alt me-2"></i><strong>Numéro D17 :</strong> ${phoneValue}</li>
                                ${notesValue ? `<li><i class="fas fa-sticky-note me-2"></i><strong>Notes :</strong> ${notesValue}</li>` : ''}
                            </ul>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                Assurez-vous d'avoir effectué le paiement D17 avant de confirmer.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="button" class="btn btn-success" onclick="submitPaymentRequest()">
                                <i class="fas fa-check me-2"></i>Confirmer la demande
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remove existing modal if any
        const existingModal = document.getElementById('confirmationModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // Add modal to DOM and show
        document.body.insertAdjacentHTML('beforeend', confirmationHTML);
        const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
        modal.show();
    }
    
    // Final form submission
    window.submitPaymentRequest = function() {
        const modal = bootstrap.Modal.getInstance(document.getElementById('confirmationModal'));
        modal.hide();
        
        // Show loading state
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalHTML = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Envoi en cours...';
        submitBtn.disabled = true;
        
        // Actually submit the form
        form.submit();
    };
});

// Auto-format phone number display
function formatPhoneDisplay(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length >= 4) {
        value = value.substring(0, 4) + ' ' + value.substring(4, 8);
    }
    return value;
}

// Validate Tunisian phone number
function isValidTunisianPhone(phone) {
    // Remove all non-digits
    const cleaned = phone.replace(/\D/g, '');
    
    // Must be exactly 8 digits
    if (cleaned.length !== 8) return false;
    
    // Common Tunisian mobile prefixes: 2, 3, 4, 5, 7, 9
    const firstDigit = cleaned.charAt(0);
    const validPrefixes = ['2', '3', '4', '5', '7', '9'];
    
    return validPrefixes.includes(firstDigit);
}
</script>

<style>
.text-deep-navy {
    color: var(--jc-deep-navy);
}

.form-control:focus {
    border-color: var(--jc-gold);
    box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
}

.form-control.is-valid {
    border-color: #198754;
}

.form-control.is-valid:focus {
    border-color: #198754;
    box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
}

.card {
    border-radius: 15px;
    overflow: hidden;
}

.card-header {
    border-bottom: 3px solid var(--jc-gold);
}

.alert {
    border-radius: 10px;
}

.btn-gold:focus {
    box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.5);
}

@media (max-width: 768px) {
    .container {
        padding-left: 15px;
        padding-right: 15px;
    }
    
    .card-body {
        padding: 1.5rem !important;
    }
}
</style>

<?php include 'includes/footer.php'; ?>