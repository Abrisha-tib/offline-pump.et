/**
 * Enterprise-grade Toast Notification System
 * Provides accessible, reusable toast notifications with proper ARIA support
 */

class ToastSystem {
    constructor() {
        this.container = null;
        this.toasts = [];
        this.toastId = 0;
        this.init();
    }

    init() {
        // Create toast container if it doesn't exist
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            this.container.setAttribute('role', 'region');
            this.container.setAttribute('aria-live', 'polite');
            this.container.setAttribute('aria-label', 'Notifications');
            Object.assign(this.container.style, {
                position: 'fixed',
                top: '20px',
                right: '20px',
                zIndex: '9999',
                display: 'flex',
                flexDirection: 'column',
                gap: '10px',
                pointerEvents: 'none'
            });
            document.body.appendChild(this.container);
        }
    }

    /**
     * Show a toast notification
     * @param {Object} options - Toast configuration
     * @param {string} options.message - Toast message
     * @param {string} options.type - 'success' | 'error' | 'warning' | 'info'
     * @param {number} options.duration - Duration in milliseconds (default: 5000)
     * @param {boolean} options.dismissible - Whether toast can be dismissed (default: true)
     */
    show({ message, type = 'info', duration = 5000, dismissible = true }) {
        const toast = this.createToast(message, type, dismissible);
        this.container.appendChild(toast);
        this.toasts.push({ element: toast, id: this.toastId++ });

        // Animate in
        requestAnimationFrame(() => {
            toast.style.transform = 'translateX(0)';
            toast.style.opacity = '1';
        });

        // Auto-dismiss after duration
        if (duration > 0) {
            setTimeout(() => this.dismiss(toast), duration);
        }

        return toast;
    }

    createToast(message, type, dismissible) {
        const toast = document.createElement('div');
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.dataset.toastId = this.toastId;

        const colors = {
            success: { bg: '#dcfce7', border: '#bbf7d0', text: '#166534', icon: 'bi-check-circle-fill' },
            error: { bg: '#fee2e2', border: '#fecaca', text: '#991b1b', icon: 'bi-exclamation-triangle-fill' },
            warning: { bg: '#fef3c7', border: '#fde68a', text: '#92400e', icon: 'bi-exclamation-circle-fill' },
            info: { bg: '#dbeafe', border: '#bfdbfe', text: '#1e40af', icon: 'bi-info-circle-fill' }
        };

        const color = colors[type] || colors.info;

        Object.assign(toast.style, {
            display: 'flex',
            alignItems: 'center',
            gap: '12px',
            padding: '16px 20px',
            background: color.bg,
            border: `1px solid ${color.border}`,
            borderRadius: '8px',
            color: color.text,
            fontSize: '14px',
            fontWeight: '500',
            boxShadow: '0 4px 12px rgba(0, 0, 0, 0.15)',
            transform: 'translateX(400px)',
            opacity: '0',
            transition: 'transform 0.3s ease, opacity 0.3s ease',
            pointerEvents: 'auto',
            maxWidth: '400px',
            minWidth: '300px'
        });

        const icon = document.createElement('i');
        icon.className = `bi ${color.icon}`;
        icon.style.fontSize = '20px';
        icon.setAttribute('aria-hidden', 'true');

        const text = document.createElement('span');
        text.textContent = message;
        text.style.flex = '1';

        toast.appendChild(icon);
        toast.appendChild(text);

        if (dismissible) {
            const closeBtn = document.createElement('button');
            closeBtn.innerHTML = '&times;';
            closeBtn.setAttribute('aria-label', 'Close notification');
            Object.assign(closeBtn.style, {
                background: 'none',
                border: 'none',
                color: color.text,
                fontSize: '24px',
                cursor: 'pointer',
                padding: '0',
                lineHeight: '1',
                opacity: '0.7',
                transition: 'opacity 0.2s'
            });
            closeBtn.addEventListener('mouseenter', () => closeBtn.style.opacity = '1');
            closeBtn.addEventListener('mouseleave', () => closeBtn.style.opacity = '0.7');
            closeBtn.addEventListener('click', () => this.dismiss(toast));
            toast.appendChild(closeBtn);
        }

        return toast;
    }

    dismiss(toast) {
        toast.style.transform = 'translateX(400px)';
        toast.style.opacity = '0';
        
        setTimeout(() => {
            const index = this.toasts.findIndex(t => t.element === toast);
            if (index > -1) {
                this.toasts.splice(index, 1);
            }
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }

    // Convenience methods
    success(message, duration = 5000) {
        return this.show({ message, type: 'success', duration });
    }

    error(message, duration = 5000) {
        return this.show({ message, type: 'error', duration });
    }

    warning(message, duration = 5000) {
        return this.show({ message, type: 'warning', duration });
    }

    info(message, duration = 5000) {
        return this.show({ message, type: 'info', duration });
    }

    clear() {
        this.toasts.forEach(t => this.dismiss(t.element));
    }
}

// Create global instance
window.toast = new ToastSystem();
