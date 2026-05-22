// Main JavaScript - Utility Functions and AJAX Helpers

// ===== Toast Notification System =====
class Toast {
    static show(message, type = 'success', duration = 3000) {
        const toastId = 'toast-' + Date.now();
        const toast = document.createElement('div');
        toast.id = toastId;
        toast.className = `fixed bottom-5 right-5 px-6 py-3 rounded-lg text-white font-medium shadow-lg z-50 flex items-center gap-3 animate-fade-in-up ${
            type === 'success' ? 'bg-green-500' :
            type === 'error' ? 'bg-red-600' :
            type === 'warning' ? 'bg-yellow-500' :
            'bg-blue-500'
        }`;

        const icons = {
            success: '<i class="fas fa-check-circle"></i>',
            error: '<i class="fas fa-exclamation-circle"></i>',
            warning: '<i class="fas fa-exclamation-triangle"></i>',
            info: '<i class="fas fa-info-circle"></i>'
        };

        toast.innerHTML = `${icons[type] || ''} <span>${message}</span>`;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    static success(message) { this.show(message, 'success'); }
    static error(message) { this.show(message, 'error'); }
    static warning(message) { this.show(message, 'warning'); }
    static info(message) { this.show(message, 'info'); }
}

function initFloatingBackButton() {
    const body = document.body;
    if (!body) {
        return;
    }

    const disableBackButton = body.dataset.disableBackButton === 'true';
    if (disableBackButton) {
        return;
    }

    const isHome = /^\/?$/.test(window.location.pathname) || /\/index\.php$/.test(window.location.pathname);
    if (isHome) {
        return;
    }

    if (document.querySelector('.floating-back-btn')) {
        return;
    }

    const hasHistory = window.history.length > 1;
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'floating-back-btn';
    btn.setAttribute('aria-label', 'Go back');
    btn.setAttribute('title', 'Go back');
    btn.innerHTML = '<i class="fas fa-angle-double-left"></i><span>Go Back</span>';

    btn.addEventListener('click', () => {
        if (hasHistory) {
            window.history.back();
            return;
        }

        const base = window.location.origin + '/';
        window.location.href = base;
    });

    body.appendChild(btn);
}

// ===== AJAX Handler =====
class AjaxRequest {
    static async request(url, method = 'GET', data = null, headers = {}) {
        try {
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...headers
                }
            };

            if (data && (method === 'POST' || method === 'PUT' || method === 'PATCH')) {
                options.body = JSON.stringify(data);
            }

            const response = await fetch(url, options);

            if (!response.ok) {
                const error = await response.json().catch(() => ({ message: `HTTP ${response.status}` }));
                throw new Error(error.message || `HTTP ${response.status}`);
            }

            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                return await response.json();
            }
            return await response.text();
        } catch (error) {
            console.error('AJAX Error:', error);
            throw error;
        }
    }

    static get(url, headers) { return this.request(url, 'GET', null, headers); }
    static post(url, data, headers) { return this.request(url, 'POST', data, headers); }
    static put(url, data, headers) { return this.request(url, 'PUT', data, headers); }
    static delete(url, headers) { return this.request(url, 'DELETE', null, headers); }
}

// ===== Modal System =====
class Modal {
    constructor(id) {
        this.id = id;
        this.element = document.getElementById(id);
    }

    show() {
        if (this.element) {
            this.element.classList.add('show');
            this.element.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    hide() {
        if (this.element) {
            this.element.classList.remove('show');
            this.element.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }

    toggle() {
        if (this.element && this.element.classList.contains('show')) {
            this.hide();
        } else {
            this.show();
        }
    }
}

// ===== Form Validation =====
class FormValidator {
    static validate(formElement) {
        const errors = [];
        const inputs = formElement.querySelectorAll('[required]');

        inputs.forEach(input => {
            if (!input.value.trim()) {
                errors.push(`${input.name || input.id} is required`);
            } else if (input.type === 'email' && !this.isValidEmail(input.value)) {
                errors.push(`${input.name || input.id} must be a valid email`);
            } else if (input.type === 'tel' && !this.isValidPhone(input.value)) {
                errors.push(`${input.name || input.id} must be a valid phone number`);
            } else if (input.type === 'number' && isNaN(input.value)) {
                errors.push(`${input.name || input.id} must be a number`);
            }
        });

        return {
            isValid: errors.length === 0,
            errors: errors
        };
    }

    static isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    static isValidPhone(phone) {
        const phoneRegex = /^(\+63|0)?[0-9]{10,}$/;
        return phoneRegex.test(phone.replace(/\D/g, ''));
    }

    static displayErrors(formElement, errors) {
        const errorContainer = formElement.querySelector('.form-errors');
        if (errorContainer) {
            if (errors.length > 0) {
                errorContainer.innerHTML = errors.map(err => `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>${err}</span>
                    </div>
                `).join('');
            } else {
                errorContainer.innerHTML = '';
            }
        }
    }
}

// ===== Sidebar Navigation =====
class Sidebar {
    constructor() {
        this.sidebar = document.querySelector('.sidebar');
        this.toggleBtn = document.getElementById('mobileMenuToggle') || document.getElementById('sidebarToggle');
        this.overlay = document.querySelector('.sidebar-overlay');
        this.init();
    }

    init() {
        if (this.toggleBtn) {
            this.toggleBtn.addEventListener('click', () => this.toggle());
        }

        if (this.overlay) {
            this.overlay.addEventListener('click', () => this.close());
        }

        // Close sidebar when a link is clicked (mobile only)
        const links = this.sidebar?.querySelectorAll('a');
        links?.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 768) {
                    this.close();
                }
            });
        });

        // Handle window resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                this.open();
            } else {
                this.close();
            }
        });

        if (window.innerWidth > 768) {
            this.open();
        } else {
            this.close();
        }
    }

    toggle() {
        if (!this.sidebar) return;
        if (this.sidebar.classList.contains('show')) {
            this.close();
        } else {
            this.open();
        }
    }

    open() {
        if (!this.sidebar) return;
        this.sidebar.classList.add('show');
        this.sidebar.classList.remove('-translate-x-full');
        if (window.innerWidth < 768) {
            this.overlay?.classList.add('show');
        } else {
            this.overlay?.classList.remove('show');
        }
    }

    close() {
        if (!this.sidebar) return;
        this.sidebar.classList.remove('show');
        if (window.innerWidth < 768) {
            this.sidebar.classList.add('-translate-x-full');
        }
        this.overlay?.classList.remove('show');
    }
}

// ===== Search and Filter System =====
class SearchFilter {
    constructor(searchInputSelector, itemsSelector, filterAttributes = []) {
        this.searchInput = document.querySelector(searchInputSelector);
        this.items = document.querySelectorAll(itemsSelector);
        this.filterAttributes = filterAttributes;
        this.init();
    }

    init() {
        if (this.searchInput) {
            this.searchInput.addEventListener('input', (e) => this.search(e.target.value));
        }
    }

    search(query) {
        const lowerQuery = query.toLowerCase();
        this.items.forEach(item => {
            let isVisible = false;

            // Search in text content
            if (item.textContent.toLowerCase().includes(lowerQuery)) {
                isVisible = true;
            }

            // Search in specified attributes
            this.filterAttributes.forEach(attr => {
                if (item.getAttribute(attr)?.toLowerCase().includes(lowerQuery)) {
                    isVisible = true;
                }
            });

            item.style.display = isVisible ? '' : 'none';
        });
    }

    addFilter(filterValue, filterAttribute) {
        this.items.forEach(item => {
            const itemValue = item.getAttribute(filterAttribute);
            item.style.display = itemValue === filterValue ? '' : 'none';
        });
    }
}

// ===== Cart Management =====
class Cart {
    constructor() {
        this.items = this.loadCart();
    }

    loadCart() {
        const saved = localStorage.getItem('cart');
        return saved ? JSON.parse(saved) : [];
    }

    saveCart() {
        localStorage.setItem('cart', JSON.stringify(this.items));
    }

    addItem(product) {
        const existingItem = this.items.find(item => item.id === product.id);

        if (existingItem) {
            existingItem.quantity += product.quantity || 1;
        } else {
            this.items.push({
                id: product.id,
                name: product.name,
                price: product.price,
                quantity: product.quantity || 1,
                image: product.image
            });
        }

        this.saveCart();
        Toast.success(`${product.name} added to cart`);
        this.updateCartCount();
    }

    removeItem(productId) {
        this.items = this.items.filter(item => item.id !== productId);
        this.saveCart();
        Toast.info('Item removed from cart');
        this.updateCartCount();
    }

    updateQuantity(productId, quantity) {
        const item = this.items.find(item => item.id === productId);
        if (item && quantity > 0) {
            item.quantity = quantity;
            this.saveCart();
            this.updateCartCount();
        }
    }

    getTotal() {
        return this.items.reduce((total, item) => total + (item.price * item.quantity), 0);
    }

    getItemCount() {
        return this.items.reduce((count, item) => count + item.quantity, 0);
    }

    clear() {
        this.items = [];
        this.saveCart();
        this.updateCartCount();
    }

    updateCartCount() {
        const cartCount = document.getElementById('cartCount');
        if (cartCount) {
            cartCount.textContent = this.getItemCount();
        }
    }
}

// ===== Utility Functions =====
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2
    }).format(amount);
}

function formatDate(date) {
    return new Intl.DateTimeFormat('en-PH', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    }).format(new Date(date));
}

function formatDateTime(date) {
    return new Intl.DateTimeFormat('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(new Date(date));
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

function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
        if (!inThrottle) {
            func.apply(this, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// ===== Document Ready Initialization =====
document.addEventListener('DOMContentLoaded', () => {
    // Initialize sidebar
    if (document.querySelector('.sidebar')) {
        new Sidebar();
    }

    // Close mobile menu on link click
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', () => {
            mobileMenu?.classList.toggle('hidden');
        });
    }

    // Initialize cart if exists
    if (document.querySelector('[data-cart]')) {
        window.cart = new Cart();
        window.cart.updateCartCount();
    }

    // Contact form submission
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const validation = FormValidator.validate(contactForm);
            if (!validation.isValid) {
                FormValidator.displayErrors(contactForm, validation.errors);
                return;
            }

            try {
                const formData = new FormData(contactForm);
                const data = Object.fromEntries(formData);

                // Simulate API call (replace with actual endpoint)
                Toast.success('Message sent successfully! We will contact you soon.');
                contactForm.reset();
            } catch (error) {
                Toast.error('Failed to send message. Please try again.');
            }
        });
    }

    // Add smooth scroll to anchors
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    initFloatingBackButton();
});

// Export for use in modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { Toast, AjaxRequest, Modal, FormValidator, Sidebar, SearchFilter, Cart };
}
