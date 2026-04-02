/**
 * CouponHub - Main JavaScript File
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initCouponReveal();
    initFavorites();
    initNewsletter();
    initSearchSuggestions();
    initFlashMessages();
    initFormValidation();
});

/**
 * Coupon Code Reveal Functionality
 */
function initCouponReveal() {
    const revealButtons = document.querySelectorAll('.btn-reveal');
    
    revealButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const couponCard = this.closest('.coupon-card');
            const codeText = couponCard.querySelector('.code-text');
            const codeValue = codeText.textContent;
            
            // Copy to clipboard
            navigator.clipboard.writeText(codeValue).then(() => {
                // Show success message
                const originalText = this.textContent;
                this.textContent = 'Copied!';
                this.classList.add('btn-success');
                
                setTimeout(() => {
                    this.textContent = originalText;
                    this.classList.remove('btn-success');
                }, 2000);
                
                // Track click
                trackCouponClick(couponCard.dataset.couponId);
                
                // Open affiliate link in new tab
                const affiliateUrl = couponCard.dataset.affiliateUrl;
                if (affiliateUrl) {
                    setTimeout(() => {
                        window.open(affiliateUrl, '_blank');
                    }, 500);
                }
            }).catch(err => {
                console.error('Failed to copy: ', err);
            });
        });
    });
}

/**
 * Track coupon click
 */
function trackCouponClick(couponId) {
    if (!couponId) return;
    
    fetch('/api/v1/track/click/' + couponId, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
        },
    }).catch(err => console.error('Tracking error:', err));
}

/**
 * Favorites Toggle
 */
function initFavorites() {
    const favoriteButtons = document.querySelectorAll('.favorite-btn');
    
    favoriteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const couponId = this.dataset.couponId;
            const dealId = this.dataset.dealId;
            
            toggleFavorite(couponId, dealId, this);
        });
    });
}

/**
 * Toggle favorite status
 */
function toggleFavorite(couponId, dealId, button) {
    const formData = new FormData();
    formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
    
    if (couponId) formData.append('coupon_id', couponId);
    if (dealId) formData.append('deal_id', dealId);
    
    fetch('/favorite/toggle', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            button.classList.toggle('active');
            button.textContent = data.is_favorite ? '❤️' : '🤍';
            showFlash('success', data.message);
        } else {
            showFlash('error', data.error || 'Action failed');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showFlash('error', 'An error occurred');
    });
}

/**
 * Newsletter Subscription
 */
function initNewsletter() {
    const newsletterForm = document.getElementById('newsletter-form');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const emailInput = this.querySelector('input[type="email"]');
            const submitBtn = this.querySelector('button[type="submit"]');
            const email = emailInput.value;
            
            if (!validateEmail(email)) {
                showFlash('error', 'Please enter a valid email address');
                return;
            }
            
            const formData = new FormData();
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            formData.append('email', email);
            
            submitBtn.disabled = true;
            submitBtn.textContent = 'Subscribing...';
            
            fetch('/newsletter/subscribe', {
                method: 'POST',
                body: formData,
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showFlash('success', data.message);
                    emailInput.value = '';
                } else {
                    showFlash('error', data.error || 'Subscription failed');
                }
            })
            .catch(err => {
                console.error('Error:', err);
                showFlash('error', 'Subscription failed');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Subscribe';
            });
        });
    }
}

/**
 * Search Suggestions
 */
function initSearchSuggestions() {
    const searchInput = document.querySelector('.search-bar input');
    
    if (searchInput) {
        let debounceTimer;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();
            
            if (query.length < 2) {
                hideSuggestions();
                return;
            }
            
            debounceTimer = setTimeout(() => {
                fetchSuggestions(query);
            }, 300);
        });
        
        // Hide suggestions on click outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-bar')) {
                hideSuggestions();
            }
        });
    }
}

/**
 * Fetch search suggestions
 */
function fetchSuggestions(query) {
    fetch('/search/suggestions?q=' + encodeURIComponent(query))
    .then(response => response.json())
    .then(data => {
        displaySuggestions(data.suggestions || []);
    })
    .catch(err => console.error('Error:', err));
}

/**
 * Display search suggestions
 */
function displaySuggestions(suggestions) {
    let suggestionsBox = document.querySelector('.search-suggestions');
    
    if (!suggestionsBox) {
        suggestionsBox = document.createElement('div');
        suggestionsBox.className = 'search-suggestions';
        document.querySelector('.search-bar').appendChild(suggestionsBox);
    }
    
    if (suggestions.length === 0) {
        hideSuggestions();
        return;
    }
    
    suggestionsBox.innerHTML = suggestions.map(item => `
        <a href="${item.url}" class="suggestion-item">
            <span class="suggestion-icon">${item.type === 'store' ? '🏪' : '🎫'}</span>
            <span class="suggestion-text">${escapeHtml(item.title)}</span>
        </a>
    `).join('');
    
    suggestionsBox.style.display = 'block';
}

/**
 * Hide suggestions
 */
function hideSuggestions() {
    const suggestionsBox = document.querySelector('.search-suggestions');
    if (suggestionsBox) {
        suggestionsBox.style.display = 'none';
    }
}

/**
 * Flash Messages
 */
function initFlashMessages() {
    const flashMessages = document.querySelectorAll('.alert');
    
    flashMessages.forEach(flash => {
        // Auto-hide after 5 seconds
        setTimeout(() => {
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-20px)';
            setTimeout(() => flash.remove(), 300);
        }, 5000);
        
        // Click to close
        flash.style.cursor = 'pointer';
        flash.addEventListener('click', function() {
            this.remove();
        });
    });
}

/**
 * Show flash message
 */
function showFlash(type, message) {
    const flashContainer = document.querySelector('.flash-container') || createFlashContainer();
    
    const flash = document.createElement('div');
    flash.className = `alert alert-${type}`;
    flash.textContent = message;
    flash.style.cssText = 'animation: slideIn 0.3s ease; cursor: pointer;';
    
    flashContainer.appendChild(flash);
    
    // Auto-remove
    setTimeout(() => {
        flash.style.opacity = '0';
        setTimeout(() => flash.remove(), 300);
    }, 5000);
    
    // Click to remove
    flash.addEventListener('click', () => flash.remove());
}

/**
 * Create flash container if not exists
 */
function createFlashContainer() {
    const container = document.createElement('div');
    container.className = 'flash-container';
    container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
    document.body.appendChild(container);
    return container;
}

/**
 * Form Validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
        });
    });
}

/**
 * Validate entire form
 */
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    return isValid;
}

/**
 * Validate single field
 */
function validateField(field) {
    const value = field.value.trim();
    const errorElement = field.parentElement.querySelector('.form-error');
    
    // Remove existing error
    if (errorElement) {
        errorElement.remove();
    }
    field.classList.remove('error');
    
    // Check required
    if (field.hasAttribute('required') && !value) {
        showError(field, 'This field is required');
        return false;
    }
    
    // Check email
    if (field.type === 'email' && value && !validateEmail(value)) {
        showError(field, 'Please enter a valid email address');
        return false;
    }
    
    // Check minlength
    if (field.minLength > 0 && value.length < field.minLength) {
        showError(field, `Minimum ${field.minLength} characters required`);
        return false;
    }
    
    return true;
}

/**
 * Show field error
 */
function showError(field, message) {
    field.classList.add('error');
    
    const errorElement = document.createElement('div');
    errorElement.className = 'form-error';
    errorElement.textContent = message;
    
    field.parentElement.appendChild(errorElement);
}

/**
 * Email validation
 */
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

/**
 * Escape HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Smooth scroll to element
 */
function smoothScroll(selector) {
    const element = document.querySelector(selector);
    if (element) {
        element.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

/**
 * Lazy load images
 */
function initLazyLoad() {
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                observer.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// Initialize lazy load
if ('IntersectionObserver' in window) {
    initLazyLoad();
}

/**
 * Format countdown timer
 */
function initCountdowns() {
    const countdowns = document.querySelectorAll('.countdown');
    
    countdowns.forEach(countdown => {
        const endDate = new Date(countdown.dataset.endDate).getTime();
        
        const updateCountdown = () => {
            const now = new Date().getTime();
            const distance = endDate - now;
            
            if (distance < 0) {
                countdown.textContent = 'Expired';
                return;
            }
            
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            countdown.textContent = `${days}d ${hours}h ${minutes}m ${seconds}s`;
        };
        
        updateCountdown();
        setInterval(updateCountdown, 1000);
    });
}

initCountdowns();

// Add CSS for animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    .search-suggestions {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        margin-top: 5px;
        max-height: 300px;
        overflow-y: auto;
        z-index: 100;
    }
    
    .suggestion-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 15px;
        color: #374151;
        transition: background 0.2s;
    }
    
    .suggestion-item:hover {
        background: #f3f4f6;
    }
    
    .suggestion-icon {
        font-size: 18px;
    }
    
    .suggestion-text {
        flex: 1;
    }
    
    input.error, textarea.error, select.error {
        border-color: #ef4444 !important;
    }
`;
document.head.appendChild(style);
