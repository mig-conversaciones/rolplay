/**
 * RolPlay EDU - Core Application
 */

class RolPlayApp {
    constructor() {
        this.components = new Map();
        this.initialized = false;
        this.debug = false;
        this.init();
    }

    init() {
        if (this.initialized) {
            return;
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setup());
        } else {
            this.setup();
        }

        this.initialized = true;
    }

    setup() {
        this.registerComponents();
        this.initComponents();
        this.attachGlobalListeners();
        this.setupGlobalFeatures();
    }

    registerComponents() {
        if (typeof Modal !== 'undefined') {
            this.registerComponent('modal', Modal);
        }

        if (typeof Accordion !== 'undefined') {
            this.registerComponent('accordion', Accordion);
        }

        if (typeof Toast !== 'undefined') {
            this.registerComponent('toast', Toast);
        }
    }

    registerComponent(name, componentClass) {
        this.components.set(name, componentClass);
    }

    initComponents() {
        this.components.forEach((ComponentClass, name) => {
            document.querySelectorAll(`[data-component="${name}"]`).forEach(element => {
                if (element.__component) {
                    return;
                }

                try {
                    element.__component = new ComponentClass(element);
                } catch (error) {
                    console.error(`Error al inicializar ${name}:`, error);
                }
            });
        });
    }

    attachGlobalListeners() {
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                document.dispatchEvent(new CustomEvent('escape', { detail: event }));
            }
        });

        document.addEventListener('click', event => {
            document.dispatchEvent(new CustomEvent('clickoutside', { detail: event.target }));
        });

        document.addEventListener('submit', event => {
            const form = event.target;
            if (!form.hasAttribute('data-loading')) {
                return;
            }

            const submitButton = form.querySelector('[type="submit"]');
            if (submitButton) {
                submitButton.classList.add('loading');
                submitButton.disabled = true;
            }
        });
    }

    setupGlobalFeatures() {
        this.setupCsrfFetch();
        this.setupMobileMenu();
        this.setupSmoothScroll();
        this.setupLazyLoading();
        this.setupAutoDismissAlerts();
        this.setupConfirmHandlers();
        this.exposeUxHelpers();
    }

    setupCsrfFetch() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!csrfToken || typeof window.fetch !== 'function' || window.__rolplayCsrfPatched) {
            return;
        }

        const originalFetch = window.fetch.bind(window);
        window.fetch = (url, options = {}) => {
            const method = (options.method || 'GET').toUpperCase();
            if (method !== 'GET' && method !== 'HEAD') {
                options.headers = Object.assign({}, options.headers, {
                    'X-CSRF-Token': csrfToken
                });
            }
            return originalFetch(url, options);
        };

        window.__rolplayCsrfPatched = true;
    }

    setupMobileMenu() {
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        const closeMobileMenu = document.getElementById('close-mobile-menu');
        const mobileMenuOverlay = document.getElementById('mobile-menu-overlay');

        if (!mobileMenu || !mobileMenuOverlay) {
            return;
        }

        const close = () => {
            mobileMenu.classList.remove('open');
            mobileMenuOverlay.classList.add('hidden');
            document.body.style.overflow = '';
            mobileMenuButton?.setAttribute('aria-expanded', 'false');
        };

        const open = () => {
            mobileMenu.classList.add('open');
            mobileMenuOverlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            mobileMenuButton?.setAttribute('aria-expanded', 'true');
            closeMobileMenu?.focus();
        };

        mobileMenuButton?.addEventListener('click', open);
        closeMobileMenu?.addEventListener('click', close);
        mobileMenuOverlay.addEventListener('click', close);
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', close);
        });
    }

    setupSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (event) {
                const href = this.getAttribute('href');
                if (href !== '#' && document.querySelector(href)) {
                    event.preventDefault();
                    document.querySelector(href).scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });

                    if (history.pushState) {
                        history.pushState(null, null, href);
                    }
                }
            });
        });
    }

    setupLazyLoading() {
        if (!('IntersectionObserver' in window)) {
            return;
        }

        const lazyImages = document.querySelectorAll('[data-lazy-src]');
        const imageObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) {
                    return;
                }

                const image = entry.target;
                image.src = image.dataset.lazySrc;
                image.removeAttribute('data-lazy-src');
                imageObserver.unobserve(image);
            });
        });

        lazyImages.forEach(image => imageObserver.observe(image));
    }

    setupAutoDismissAlerts() {
        document.querySelectorAll('[data-auto-dismiss]').forEach(alert => {
            const delay = parseInt(alert.dataset.autoDismiss, 10) || 5000;

            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100%)';
                setTimeout(() => alert.remove(), 300);
            }, delay);
        });
    }

    exposeUxHelpers() {
        window.showToast = (message, type = 'info', duration = 4000) => this.showToast(message, type, duration);
        window.showConfirm = (message, options = {}) => this.showConfirm(message, options);
    }

    showToast(message, type = 'info', duration = 4000) {
        const region = document.getElementById('app-toast-region');
        if (!region || !message) {
            return;
        }

        const iconMap = {
            success: 'fa-circle-check',
            error: 'fa-circle-xmark',
            warning: 'fa-triangle-exclamation',
            info: 'fa-circle-info'
        };
        const toast = document.createElement('div');
        toast.className = `app-toast is-${type}`;
        toast.setAttribute('role', 'status');
        const icon = document.createElement('i');
        icon.className = `fas ${iconMap[type] || iconMap.info} mt-1`;
        const text = document.createElement('div');
        text.className = 'flex-1 text-sm leading-6';
        text.textContent = String(message);
        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'text-neu-text-light hover:text-neu-text-main';
        closeButton.setAttribute('aria-label', 'Cerrar notificacion');
        closeButton.innerHTML = '<i class="fas fa-xmark"></i>';
        toast.append(icon, text, closeButton);

        const removeToast = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-8px)';
            setTimeout(() => toast.remove(), 180);
        };

        closeButton.addEventListener('click', removeToast);
        region.appendChild(toast);
        window.setTimeout(removeToast, Math.max(1800, duration));
    }

    showConfirm(message, options = {}) {
        const modal = document.getElementById('app-confirm-modal');
        const messageNode = document.getElementById('app-confirm-message');
        const titleNode = document.getElementById('app-confirm-title');
        const acceptButton = document.getElementById('app-confirm-accept');
        const cancelButton = document.getElementById('app-confirm-cancel');

        if (!modal || !messageNode || !acceptButton || !cancelButton) {
            return Promise.resolve(window.confirm(message));
        }

        messageNode.textContent = String(message || 'Esta accion requiere confirmacion.');
        titleNode.textContent = String(options.title || 'Confirmar accion');
        acceptButton.textContent = String(options.acceptText || 'Confirmar');
        cancelButton.textContent = String(options.cancelText || 'Cancelar');
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        acceptButton.focus();

        return new Promise(resolve => {
            const close = (result) => {
                modal.classList.remove('is-open');
                modal.setAttribute('aria-hidden', 'true');
                modal.removeEventListener('click', handleBackdrop);
                document.removeEventListener('keydown', handleKeydown);
                acceptButton.removeEventListener('click', handleAccept);
                cancelButton.removeEventListener('click', handleCancel);
                resolve(result);
            };

            const handleAccept = () => close(true);
            const handleCancel = () => close(false);
            const handleBackdrop = (event) => {
                if (event.target === modal) {
                    close(false);
                }
            };
            const handleKeydown = (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    close(false);
                }
            };

            modal.addEventListener('click', handleBackdrop);
            document.addEventListener('keydown', handleKeydown);
            acceptButton.addEventListener('click', handleAccept);
            cancelButton.addEventListener('click', handleCancel);
        });
    }

    setupConfirmHandlers() {
        document.addEventListener('submit', async event => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            const message = form.dataset.confirmMessage;
            if (!message || form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            const accepted = await this.showConfirm(message, {
                title: form.dataset.confirmTitle || 'Confirmar accion',
                acceptText: form.dataset.confirmAccept || 'Confirmar',
                cancelText: form.dataset.confirmCancel || 'Cancelar'
            });

            if (!accepted) {
                return;
            }

            form.dataset.confirmed = 'true';
            form.submit();
            window.setTimeout(() => {
                delete form.dataset.confirmed;
            }, 0);
        });

        document.addEventListener('click', async event => {
            const trigger = event.target.closest('[data-confirm-message]');
            if (!trigger || trigger.tagName === 'FORM') {
                return;
            }

            const form = trigger.closest('form');
            if (!form || form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            const accepted = await this.showConfirm(trigger.dataset.confirmMessage, {
                title: trigger.dataset.confirmTitle || 'Confirmar accion',
                acceptText: trigger.dataset.confirmAccept || 'Confirmar',
                cancelText: trigger.dataset.confirmCancel || 'Cancelar'
            });

            if (!accepted) {
                return;
            }

            form.dataset.confirmed = 'true';
            form.requestSubmit();
            window.setTimeout(() => {
                delete form.dataset.confirmed;
            }, 0);
        });
    }

    refresh() {
        this.initComponents();
    }

    createComponent(name, element) {
        const ComponentClass = this.components.get(name);
        if (!ComponentClass) {
            console.error(`Componente '${name}' no encontrado`);
            return null;
        }

        if (element.__component) {
            return element.__component;
        }

        try {
            const instance = new ComponentClass(element);
            element.__component = instance;
            return instance;
        } catch (error) {
            console.error(`Error al crear componente '${name}':`, error);
            return null;
        }
    }
}

window.RolPlayApp = new RolPlayApp();

if (typeof module !== 'undefined' && module.exports) {
    module.exports = RolPlayApp;
}
