document.addEventListener('DOMContentLoaded', function() {
    const mobileMenu = document.getElementById('mobile-menu');
    const navLinks = document.getElementById('nav-links');

    if (mobileMenu && navLinks) {
        mobileMenu.addEventListener('click', function() {
            navLinks.classList.toggle('active');
        });
    }

    // Auto-dismiss success alerts after 5 seconds
    const successAlerts = document.querySelectorAll('.alert-success');
    successAlerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.transition = 'opacity 0.5s ease-out';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Add close button to alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        if (!alert.querySelector('.alert-close')) {
            const closeBtn = document.createElement('button');
            closeBtn.className = 'alert-close';
            closeBtn.innerHTML = '×';
            closeBtn.setAttribute('aria-label', 'Close');
            closeBtn.onclick = function() {
                alert.style.transition = 'opacity 0.3s ease-out';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            };
            alert.appendChild(closeBtn);
        }
    });

    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');
            
            // Clear previous errors
            form.querySelectorAll('.has-error').forEach(function(el) {
                el.classList.remove('has-error');
            });
            form.querySelectorAll('.field-error').forEach(function(el) {
                el.remove();
            });

            requiredFields.forEach(function(field) {
                const formGroup = field.closest('.form-group');
                
                // Check if field is empty
                if (!field.value.trim()) {
                    isValid = false;
                    if (formGroup) {
                        formGroup.classList.add('has-error');
                        const errorMsg = document.createElement('span');
                        errorMsg.className = 'field-error';
                        errorMsg.textContent = 'This field is required';
                        formGroup.appendChild(errorMsg);
                    }
                }

                // Email validation
                if (field.type === 'email' && field.value.trim()) {
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailRegex.test(field.value)) {
                        isValid = false;
                        if (formGroup) {
                            formGroup.classList.add('has-error');
                            const errorMsg = document.createElement('span');
                            errorMsg.className = 'field-error';
                            errorMsg.textContent = 'Please enter a valid email address';
                            if (!formGroup.querySelector('.field-error')) {
                                formGroup.appendChild(errorMsg);
                            }
                        }
                    }
                }

                // Password confirmation validation
                if (field.name === 'confirm_password' && field.value.trim()) {
                    const passwordField = form.querySelector('[name="password"]');
                    if (passwordField && passwordField.value !== field.value) {
                        isValid = false;
                        if (formGroup) {
                            formGroup.classList.add('has-error');
                            const errorMsg = document.createElement('span');
                            errorMsg.className = 'field-error';
                            errorMsg.textContent = 'Passwords do not match';
                            if (!formGroup.querySelector('.field-error')) {
                                formGroup.appendChild(errorMsg);
                            }
                        }
                    }
                }

                // Password strength validation
                if (field.type === 'password' && field.name === 'password' && field.value.trim()) {
                    if (field.value.length < 6) {
                        isValid = false;
                        if (formGroup) {
                            formGroup.classList.add('has-error');
                            const errorMsg = document.createElement('span');
                            errorMsg.className = 'field-error';
                            errorMsg.textContent = 'Password must be at least 6 characters long';
                            if (!formGroup.querySelector('.field-error')) {
                                formGroup.appendChild(errorMsg);
                            }
                        }
                    }
                }
            });

            if (!isValid) {
                e.preventDefault();
                
                // Show error notification
                showNotification('Please fix the errors in the form before submitting.', 'error');
                
                // Scroll to first error
                const firstError = form.querySelector('.has-error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });

        // Real-time validation on blur
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(function(input) {
            input.addEventListener('blur', function() {
                validateField(input);
            });
        });
    });
});

// Validate individual field
function validateField(field) {
    const formGroup = field.closest('.form-group');
    if (!formGroup) return;

    // Remove previous errors
    formGroup.classList.remove('has-error');
    const existingError = formGroup.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }

    // Check required fields
    if (field.hasAttribute('required') && !field.value.trim()) {
        formGroup.classList.add('has-error');
        const errorMsg = document.createElement('span');
        errorMsg.className = 'field-error';
        errorMsg.textContent = 'This field is required';
        formGroup.appendChild(errorMsg);
        return false;
    }

    // Email validation
    if (field.type === 'email' && field.value.trim()) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(field.value)) {
            formGroup.classList.add('has-error');
            const errorMsg = document.createElement('span');
            errorMsg.className = 'field-error';
            errorMsg.textContent = 'Please enter a valid email address';
            formGroup.appendChild(errorMsg);
            return false;
        }
    }

    // Password confirmation
    if (field.name === 'confirm_password' && field.value.trim()) {
        const form = field.closest('form');
        const passwordField = form.querySelector('[name="password"]');
        if (passwordField && passwordField.value !== field.value) {
            formGroup.classList.add('has-error');
            const errorMsg = document.createElement('span');
            errorMsg.className = 'field-error';
            errorMsg.textContent = 'Passwords do not match';
            formGroup.appendChild(errorMsg);
            return false;
        }
    }

    return true;
}

// Show notification function
function showNotification(message, type) {
    type = type || 'info';
    const alertClass = 'alert-' + (type === 'error' ? 'danger' : type);
    
    const notification = document.createElement('div');
    notification.className = 'alert ' + alertClass;
    notification.innerHTML = '<span>' + message + '</span>';
    
    // Insert at the top of the card body or container
    const cardBody = document.querySelector('.card-body');
    const container = document.querySelector('.container');
    const target = cardBody || container;
    
    if (target) {
        target.insertBefore(notification, target.firstChild);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            notification.style.transition = 'opacity 0.5s ease-out';
            notification.style.opacity = '0';
            setTimeout(function() {
                notification.remove();
            }, 500);
        }, 5000);
    }
}
