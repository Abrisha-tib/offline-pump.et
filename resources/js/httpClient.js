/**
 * Enterprise-grade HTTP Client with Fetch API
 * Features: interceptors, retry with exponential backoff, rate limit handling
 */

class HttpClient {
    constructor(config = {}) {
        this.baseURL = config.baseURL || '';
        this.defaultHeaders = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...config.headers
        };
        
        // Add CSRF token from meta tag if available
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (csrfToken) {
            this.defaultHeaders['X-CSRF-TOKEN'] = csrfToken;
        }
        
        this.interceptors = {
            request: [],
            response: []
        };
        this.retryConfig = {
            maxRetries: config.maxRetries || 3,
            retryDelay: config.retryDelay || 1000,
            retryableStatuses: config.retryableStatuses || [408, 429, 500, 502, 503, 504],
            ...config.retryConfig
        };
    }

    /**
     * Add request interceptor
     */
    useRequestInterceptor(interceptor) {
        this.interceptors.request.push(interceptor);
    }

    /**
     * Add response interceptor
     */
    useResponseInterceptor(interceptor) {
        this.interceptors.response.push(interceptor);
    }

    /**
     * Apply request interceptors
     */
    async applyRequestInterceptors(config) {
        let modifiedConfig = { ...config };
        for (const interceptor of this.interceptors.request) {
            modifiedConfig = await interceptor(modifiedConfig);
        }
        return modifiedConfig;
    }

    /**
     * Apply response interceptors
     */
    async applyResponseInterceptors(response, config) {
        let modifiedResponse = response;
        for (const interceptor of this.interceptors.response) {
            modifiedResponse = await interceptor(modifiedResponse, config);
        }
        return modifiedResponse;
    }

    /**
     * Calculate delay with exponential backoff
     */
    calculateRetryDelay(attempt) {
        const baseDelay = this.retryConfig.retryDelay;
        const exponentialDelay = baseDelay * Math.pow(2, attempt - 1);
        // Add jitter to prevent thundering herd
        const jitter = Math.random() * 0.3 * exponentialDelay;
        return Math.min(exponentialDelay + jitter, 30000); // Max 30 seconds
    }

    /**
     * Check if request should be retried
     */
    shouldRetry(status, attempt) {
        return (
            attempt < this.retryConfig.maxRetries &&
            this.retryConfig.retryableStatuses.includes(status)
        );
    }

    /**
     * Sleep for specified milliseconds
     */
    sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    /**
     * Build URL with query parameters
     */
    buildURL(url, params) {
        if (!params) return url;
        const queryString = new URLSearchParams(params).toString();
        return queryString ? `${url}?${queryString}` : url;
    }

    /**
     * Core fetch method with retry logic
     */
    async fetch(url, config = {}, attempt = 1) {
        const fullURL = this.baseURL + url;
        const requestConfig = {
            method: config.method || 'GET',
            headers: { ...this.defaultHeaders, ...config.headers },
            body: config.body ? JSON.stringify(config.body) : undefined,
            ...config
        };

        // Apply request interceptors
        const modifiedConfig = await this.applyRequestInterceptors({
            url: fullURL,
            ...requestConfig
        });

        try {
            const response = await fetch(modifiedConfig.url, modifiedConfig);

            // Apply response interceptors
            const modifiedResponse = await this.applyResponseInterceptors(response, modifiedConfig);

            // Handle retry for retryable statuses
            if (this.shouldRetry(response.status, attempt)) {
                const delay = this.calculateRetryDelay(attempt);
                console.log(`Retrying request (attempt ${attempt}/${this.retryConfig.maxRetries}) after ${delay}ms`);
                await this.sleep(delay);
                return this.fetch(url, config, attempt + 1);
            }

            // Handle 429 specifically with user feedback
            if (response.status === 429 && window.toast) {
                const retryAfter = response.headers.get('Retry-After');
                const message = retryAfter 
                    ? `Too many requests. Please wait ${retryAfter} seconds before trying again.`
                    : 'Too many requests. Please wait a moment and try again.';
                window.toast.error(message, 8000);
            }

            return modifiedResponse;

        } catch (error) {
            // Retry on network errors
            if (attempt < this.retryConfig.maxRetries) {
                const delay = this.calculateRetryDelay(attempt);
                console.log(`Retrying network error (attempt ${attempt}/${this.retryConfig.maxRetries}) after ${delay}ms`);
                await this.sleep(delay);
                return this.fetch(url, config, attempt + 1);
            }
            throw error;
        }
    }

    /**
     * HTTP GET
     */
    get(url, params = {}, config = {}) {
        return this.fetch(this.buildURL(url, params), { ...config, method: 'GET' });
    }

    /**
     * HTTP POST
     */
    post(url, data = {}, config = {}) {
        return this.fetch(url, { ...config, method: 'POST', body: data });
    }

    /**
     * HTTP PUT
     */
    put(url, data = {}, config = {}) {
        return this.fetch(url, { ...config, method: 'PUT', body: data });
    }

    /**
     * HTTP PATCH
     */
    patch(url, data = {}, config = {}) {
        return this.fetch(url, { ...config, method: 'PATCH', body: data });
    }

    /**
     * HTTP DELETE
     */
    delete(url, config = {}) {
        return this.fetch(url, { ...config, method: 'DELETE' });
    }

    /**
     * Upload file (multipart/form-data)
     */
    upload(url, formData, config = {}) {
        const uploadConfig = {
            ...config,
            headers: {
                ...config.headers,
                'Content-Type': undefined // Let browser set multipart boundary
            },
            body: formData
        };
        return this.fetch(url, uploadConfig);
    }
}

// Create global instance
window.http = new HttpClient({
    maxRetries: 3,
    retryDelay: 1000
});
