/**
 * Trading Operations Platform — Bootstrap
 *
 * Configures Axios for all HTTP requests including:
 * - CSRF token injection
 * - Default headers
 * - Base URL
 * - Response interceptors for global error handling
 */

import axios from 'axios';

// Attach axios to window for global access in Blade templates
window.axios = axios;

// Set default headers for all Axios requests
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['Accept']           = 'application/json';
window.axios.defaults.withCredentials                    = true;

// Inject the Laravel CSRF token from the meta tag into every request
const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
} else {
    console.warn('CSRF token meta tag not found. Authenticated requests may fail.');
}

// =============================================================================
// RESPONSE INTERCEPTORS
// Global handling for common HTTP error scenarios
// =============================================================================
window.axios.interceptors.response.use(
    // Pass successful responses through unchanged
    response => response,

    // Handle error responses globally
    error => {
        if (error.response) {
            switch (error.response.status) {
                case 401:
                    // Unauthenticated — redirect to login
                    if (window.location.pathname !== '/login') {
                        window.location.href = '/login';
                    }
                    break;

                case 403:
                    // Forbidden — user does not have permission
                    console.warn('Access forbidden:', error.response.data?.message || 'Unauthorized action.');
                    break;

                case 419:
                    // CSRF token expired — reload to get fresh token
                    console.warn('CSRF token expired. Reloading page.');
                    window.location.reload();
                    break;

                case 429:
                    // Rate limit exceeded
                    console.warn('Too many requests. Please slow down.');
                    break;

                case 500:
                    // Server error
                    console.error('Server error:', error.response.data?.message || 'An unexpected error occurred.');
                    break;

                default:
                    break;
            }
        } else if (error.request) {
            // Request was made but no response received
            console.error('Network error — no response received from server.');
        }

        return Promise.reject(error);
    }
);