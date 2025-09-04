/**
 * Julia Center Form Validation Library
 * Phase 14E: Form Validation Enhancement
 * 
 * Provides consistent form validation across the Julia Center platform
 * with Bootstrap 5 styling and enhanced UX features.
 */

class JuliaCenterFormValidator {
    constructor(formId, options = {}) {
        this.form = document.getElementById(formId);
        this.options = {
            showSuccessIcons: true,
            enableShakeAnimation: true,
            enableLoadingStates: true,
            focusFirstError: true,
            ...options
        };
        
        if (this.form) {
            this.init();
        }
    }
    
    init() {
        // Add custom CSS
        this.addCustomCSS();
        
        // Set up form submission handler
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
    }
    
    // Show field error with Bootstrap styling
    showFieldError(field, message) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        
        let errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.classList.add('invalid-feedback');
            field.parentNode.appendChild(errorDiv);
        }
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
    }
    
    // Show field success with Bootstrap styling
    showFieldSuccess(field) {
        if (this.options.showSuccessIcons) {
            field.classList.add('is-valid');
        }
        field.classList.remove('is-invalid');
        
        const errorDiv = field.parentNode.querySelector('.invalid-feedback');
        if (errorDiv) {
            errorDiv.style.display = 'none';
        }
    }
    
    // Clear all validation states
    clearValidationStates(fields) {
        fields.forEach(field => {
            field.classList.remove('is-valid', 'is-invalid');
        });
        
        const errorDivs = this.form.querySelectorAll('.invalid-feedback');
        errorDivs.forEach(div => div.style.display = 'none');
    }
    
    // Validate email format
    validateEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // Validate username format (letters, numbers, underscores only)
    validateUsername(username) {
        const usernameRegex = /^[a-zA-Z0-9_]+$/;
        return usernameRegex.test(username);
    }
    
    // Validate name format (letters, spaces, apostrophes, hyphens)
    validateName(name) {
        const nameRegex = /^[a-zA-ZÀ-ÿ\s'-]+$/;
        return nameRegex.test(name);
    }
    
    // Validate password strength
    validatePassword(password) {
        return {
            hasMinLength: password.length >= 8,
            hasUpperCase: /[A-Z]/.test(password),
            hasLowerCase: /[a-z]/.test(password),
            hasNumber: /\d/.test(password),
            isValid: password.length >= 8 && /[A-Z]/.test(password) && /[a-z]/.test(password) && /\d/.test(password)
        };
    }
    
    // Add shake animation to form
    shakeForm() {
        if (this.options.enableShakeAnimation) {
            this.form.style.animation = 'jc-shake 0.5s ease-in-out';
            setTimeout(() => {
                this.form.style.animation = '';
            }, 500);
        }
    }
    
    // Set loading state on submit button
    setLoadingState(button, loadingText = 'Traitement...') {
        if (this.options.enableLoadingStates && button) {
            const originalText = button.innerHTML;
            button.innerHTML = `<i class="fas fa-spinner fa-spin me-2"></i>${loadingText}`;
            button.disabled = true;
            
            // Return function to reset button
            return () => {
                button.innerHTML = originalText;
                button.disabled = false;
            };
        }
        return () => {}; // No-op function if loading states disabled
    }
    
    // Focus on first invalid field
    focusFirstError() {
        if (this.options.focusFirstError) {
            const firstInvalid = this.form.querySelector('.is-invalid');
            if (firstInvalid) {
                firstInvalid.focus();
            }
        }
    }
    
    // Handle form submission
    handleSubmit(e) {
        e.preventDefault();
        
        // This method should be overridden by specific form implementations
        console.warn('handleSubmit method should be overridden');
    }
    
    // Add character counter to a field
    addCharacterCounter(field, maxLength) {
        field.addEventListener('input', () => {
            const remaining = maxLength - field.value.length;
            
            let counterDiv = field.parentNode.querySelector('.character-counter');
            if (!counterDiv) {
                counterDiv = document.createElement('div');
                counterDiv.classList.add('character-counter', 'form-text');
                field.parentNode.appendChild(counterDiv);
            }
            
            counterDiv.textContent = `${remaining} caractères restants`;
            
            if (remaining < 50) {
                counterDiv.style.color = '#dc3545';
            } else if (remaining < 100) {
                counterDiv.style.color = '#ffc107';
            } else {
                counterDiv.style.color = '#6c757d';
            }
        });
    }
    
    // Add real-time validation to a field
    addRealTimeValidation(field, validator) {
        field.addEventListener('blur', () => {
            if (field.value.trim()) {
                if (validator(field.value.trim())) {
                    this.showFieldSuccess(field);
                }
            }
        });
    }
    
    // Show success message
    showSuccessMessage(message, container = this.form) {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-success alert-dismissible fade show';
        alertDiv.innerHTML = `
            <i class="fas fa-check-circle me-2"></i>
            <strong>Succès!</strong> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        container.insertBefore(alertDiv, container.firstChild);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
        
        // Scroll to message
        alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        return alertDiv;
    }
    
    // Show error message
    showErrorMessage(message, container = this.form) {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-danger alert-dismissible fade show';
        alertDiv.innerHTML = `
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Erreur!</strong> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        
        container.insertBefore(alertDiv, container.firstChild);
        
        // Auto-remove after 7 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 7000);
        
        // Scroll to message
        alertDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        return alertDiv;
    }
    
    // Add custom CSS for animations and styling
    addCustomCSS() {
        if (document.getElementById('jc-form-validation-css')) {
            return; // CSS already added
        }
        
        const style = document.createElement('style');
        style.id = 'jc-form-validation-css';
        style.textContent = `
            /* Julia Center Form Validation CSS */
            @keyframes jc-shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
            
            .invalid-feedback {
                font-size: 0.875rem;
                margin-top: 0.25rem;
            }
            
            .character-counter {
                font-size: 0.875rem;
                margin-top: 0.25rem;
                text-align: right;
                transition: color 0.3s ease;
            }
            
            .form-control:focus {
                border-color: #667eea;
                box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            }
            
            .form-control.is-valid {
                border-color: #28a745;
                background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2328a745' d='m2.3 6.73.53.53c.1.1.26.1.36 0L8.26 2.2c.1-.1.1-.26 0-.36L7.93 1.5c-.1-.1-.26-.1-.36 0L3.2 5.87 1.93 4.6c-.1-.1-.26-.1-.36 0L1.24 4.93c-.1.1-.1.26 0 .36l1.06 1.44Z'/%3e%3c/svg%3e");
                background-repeat: no-repeat;
                background-position: right calc(.375em + .1875rem) center;
                background-size: calc(.75em + .375rem) calc(.75em + .375rem);
            }
            
            .form-control.is-valid:focus {
                border-color: #28a745;
                box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            }
            
            .form-control.is-invalid:focus {
                border-color: #dc3545;
                box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
            }
            
            .form-select.is-valid {
                border-color: #28a745;
                background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e"), url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2328a745' d='m2.3 6.73.53.53c.1.1.26.1.36 0L8.26 2.2c.1-.1.1-.26 0-.36L7.93 1.5c-.1-.1-.26-.1-.36 0L3.2 5.87 1.93 4.6c-.1-.1-.26-.1-.36 0L1.24 4.93c-.1.1-.1.26 0 .36l1.06 1.44Z'/%3e%3c/svg%3e");
                background-position: right .75rem center, center right 2.25rem;
                background-size: 16px 12px, calc(.75em + .375rem) calc(.75em + .375rem);
            }
        `;
        document.head.appendChild(style);
    }
}

// Export for use in other scripts
window.JuliaCenterFormValidator = JuliaCenterFormValidator;