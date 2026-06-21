/**
 * Enterprise-grade Form Handler
 * Provides consistent form submission with debounce, retry logic, and error handling
 */

class FormHandler {
    constructor(options = {}) {
        this.defaultOptions = {
            debounceMs: options.debounceMs || 500,
            showLoading: options.showLoading !== false,
            loadingText: options.loadingText || 'Processing...',
            successMessage: options.successMessage || null,
            errorMessage: options.errorMessage || 'An error occurred. Please try again.',
            onSuccess: options.onSuccess || null,
            onError: options.onError || null,
            ...options
        };
    }

    /**
     * Initialize form with enterprise-grade handling
     * @param {HTMLFormElement} form - Form element
     * @param {Object} options - Configuration options
     */
    init(form, options = {}) {
        if (!form) return;

        const config = { ...this.defaultOptions, ...options };
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn?.innerHTML || '';

        const debouncedSubmit = window.utils.debounce(async (e) => {
            e.preventDefault();

            if (submitBtn && config.showLoading) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ${config.loadingText}`;
            }

            const formData = new FormData(form);

            try {
                const response = await window.http.upload(form.action, formData);

                if (config.onSuccess) {
                    await config.onSuccess(response, form);
                } else {
                    // Default success handling
                    if (response.redirected) {
                        window.location.href = response.url;
                    } else {
                        window.location.reload();
                    }
                }

                if (config.successMessage && window.toast) {
                    window.toast.success(config.successMessage);
                }

            } catch (error) {
                if (config.onError) {
                    await config.onError(error, form);
                } else {
                    // Error already handled by HTTP client (toast notification shown)
                }

                if (submitBtn && config.showLoading) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
            }
        }, config.debounceMs);

        form.addEventListener('submit', debouncedSubmit);

        // Return cleanup function
        return () => form.removeEventListener('submit', debouncedSubmit);
    }

    /**
     * Initialize all forms with a specific selector
     * @param {string} selector - CSS selector for forms
     * @param {Object} options - Configuration options
     */
    initAll(selector, options = {}) {
        const forms = document.querySelectorAll(selector);
        const cleanups = [];

        forms.forEach(form => {
            const cleanup = this.init(form, options);
            cleanups.push(cleanup);
        });

        // Return function to cleanup all
        return () => cleanups.forEach(cleanup => cleanup?.());
    }

    /**
     * Initialize form with AJAX (for non-file forms)
     * @param {HTMLFormElement} form - Form element
     * @param {Object} options - Configuration options
     */
    initAjax(form, options = {}) {
        if (!form) return;

        const config = { ...this.defaultOptions, ...options };
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn?.innerHTML || '';

        const debouncedSubmit = window.utils.debounce(async (e) => {
            e.preventDefault();

            if (submitBtn && config.showLoading) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ${config.loadingText}`;
            }

            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());

            try {
                const response = await window.http.post(form.action, data);

                if (config.onSuccess) {
                    await config.onSuccess(response, form);
                } else {
                    if (response.redirected) {
                        window.location.href = response.url;
                    } else {
                        window.location.reload();
                    }
                }

                if (config.successMessage && window.toast) {
                    window.toast.success(config.successMessage);
                }

            } catch (error) {
                if (config.onError) {
                    await config.onError(error, form);
                }

                if (submitBtn && config.showLoading) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
            }
        }, config.debounceMs);

        form.addEventListener('submit', debouncedSubmit);

        return () => form.removeEventListener('submit', debouncedSubmit);
    }
}

// Create global instance
window.formHandler = new FormHandler();
