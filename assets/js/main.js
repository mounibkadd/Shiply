// ===== SHIPLY - MAIN JAVASCRIPT =====

document.addEventListener('DOMContentLoaded', function() {
    // Initialiser les composants
    initPasswordToggle();
    initTooltips();
    initAnimations();
    initFormValidation();
    initRatingSystem();
});

// ===== PASSWORD TOGGLE =====
function initPasswordToggle() {
    const toggleButtons = document.querySelectorAll('#togglePassword');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const passwordInput = this.previousElementSibling;
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });
}

// ===== TOOLTIPS =====
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// ===== ANIMATIONS =====
function initAnimations() {
    // Animation d'apparition des cartes
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
            }
        });
    }, observerOptions);
    
    // Observer les cartes
    document.querySelectorAll('.card, .feature-card, .step-card, .stats-card').forEach(card => {
        observer.observe(card);
    });
}

// ===== FORM VALIDATION =====
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

// ===== RATING SYSTEM =====
function initRatingSystem() {
    const ratingContainers = document.querySelectorAll('.rating-stars');
    
    ratingContainers.forEach(container => {
        const stars = container.querySelectorAll('input[type="radio"]');
        const labels = container.querySelectorAll('label');
        
        stars.forEach((star, index) => {
            star.addEventListener('change', function() {
                // Mettre à jour l'affichage des étoiles
                labels.forEach((label, labelIndex) => {
                    if (labelIndex < index + 1) {
                        label.classList.add('active');
                    } else {
                        label.classList.remove('active');
                    }
                });
            });
            
            // Effet hover
            star.addEventListener('mouseenter', function() {
                labels.forEach((label, labelIndex) => {
                    if (labelIndex < index + 1) {
                        label.style.color = '#ffc107';
                    }
                });
            });
            
            star.addEventListener('mouseleave', function() {
                labels.forEach((label, labelIndex) => {
                    if (labelIndex < index + 1) {
                        label.style.color = '';
                    }
                });
            });
        });
    });
}

// ===== NOTIFICATIONS =====
function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    notification.innerHTML = `
        <i class="fas fa-${getNotificationIcon(type)} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remove après la durée spécifiée
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, duration);
}

function getNotificationIcon(type) {
    const icons = {
        'success': 'check-circle',
        'danger': 'exclamation-triangle',
        'warning': 'exclamation-triangle',
        'info': 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// ===== CONFIRMATION MODALS =====
function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

// ===== LOADING STATES =====
function setLoadingState(button, loading = true) {
    if (loading) {
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Chargement...';
    } else {
        button.disabled = false;
        button.innerHTML = button.getAttribute('data-original-text') || 'Valider';
    }
}

// ===== AJAX HELPERS =====
function makeRequest(url, options = {}) {
    const defaultOptions = {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    return fetch(url, finalOptions)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .catch(error => {
            console.error('Erreur:', error);
            showNotification('Une erreur est survenue', 'danger');
            throw error;
        });
}

// ===== FORM HELPERS =====
function serializeForm(form) {
    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    return data;
}

function resetForm(form) {
    form.reset();
    form.classList.remove('was-validated');
    
    // Réinitialiser les étoiles de notation
    const ratingInputs = form.querySelectorAll('.rating-stars input[type="radio"]');
    ratingInputs.forEach(input => {
        input.checked = false;
    });
    
    const ratingLabels = form.querySelectorAll('.rating-stars label');
    ratingLabels.forEach(label => {
        label.classList.remove('active');
    });
}

// ===== UTILITY FUNCTIONS =====
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'MAD'
    }).format(amount);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ===== SEARCH AND FILTER =====
function initSearch() {
    const searchInputs = document.querySelectorAll('[data-search]');
    
    searchInputs.forEach(input => {
        const searchTarget = input.getAttribute('data-search');
        const targetElements = document.querySelectorAll(searchTarget);
        
        input.addEventListener('input', debounce((e) => {
            const searchTerm = e.target.value.toLowerCase();
            
            targetElements.forEach(element => {
                const text = element.textContent.toLowerCase();
                const shouldShow = text.includes(searchTerm);
                
                element.style.display = shouldShow ? '' : 'none';
            });
        }, 300));
    });
}

// ===== STATS ANIMATION =====
function animateStats() {
    const statsNumbers = document.querySelectorAll('.stats-content h3');
    
    statsNumbers.forEach(stat => {
        const finalValue = parseInt(stat.textContent);
        const duration = 2000;
        const increment = finalValue / (duration / 16);
        let currentValue = 0;
        
        const timer = setInterval(() => {
            currentValue += increment;
            if (currentValue >= finalValue) {
                stat.textContent = finalValue;
                clearInterval(timer);
            } else {
                stat.textContent = Math.floor(currentValue);
            }
        }, 16);
    });
}

// ===== CHART HELPERS =====
function createChart(canvasId, data, options = {}) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    
    const defaultOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    return new Chart(ctx, {
        type: 'doughnut',
        data: data,
        options: finalOptions
    });
}

// ===== EXPORT FUNCTIONS =====
window.Shiply = {
    showNotification,
    confirmAction,
    setLoadingState,
    makeRequest,
    serializeForm,
    resetForm,
    formatCurrency,
    formatDate,
    debounce,
    initSearch,
    animateStats,
    createChart
};

// ===== INITIALIZE ON LOAD =====
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser la recherche si elle existe
    initSearch();
    
    // Animer les statistiques si elles existent
    if (document.querySelector('.stats-content h3')) {
        animateStats();
    }
    
    // Initialiser les tooltips Bootstrap
    initTooltips();
});
