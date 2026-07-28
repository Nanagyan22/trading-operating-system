/**
 * Trading Operations Platform — Main JavaScript Entry Point
 *
 * Initialises:
 * - AlpineJS (reactive UI components)
 * - Chart.js (trading charts and analytics)
 * - Axios (HTTP requests with CSRF protection)
 * - Global Alpine stores and components
 * - Platform utilities
 */

import './bootstrap.js';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

// =============================================================================
// CHART.JS GLOBAL DEFAULTS
// Configure Chart.js for dark trading dashboard aesthetic
// =============================================================================
Chart.defaults.color            = '#9ca3af';   // Gray-400 — default text
Chart.defaults.borderColor      = '#1f2937';   // Gray-800 — grid lines
Chart.defaults.backgroundColor  = 'transparent';
Chart.defaults.font.family      = 'Inter, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size        = 12;
Chart.defaults.plugins.legend.labels.color  = '#d1d5db';  // Gray-300
Chart.defaults.plugins.tooltip.backgroundColor = '#111827'; // Gray-900
Chart.defaults.plugins.tooltip.borderColor     = '#374151'; // Gray-700
Chart.defaults.plugins.tooltip.borderWidth     = 1;
Chart.defaults.plugins.tooltip.padding         = 10;
Chart.defaults.plugins.tooltip.cornerRadius    = 8;
Chart.defaults.plugins.tooltip.titleColor      = '#f9fafb'; // Gray-50
Chart.defaults.plugins.tooltip.bodyColor       = '#d1d5db'; // Gray-300

// Make Chart.js globally available for inline Blade component usage
window.Chart = Chart;

// =============================================================================
// ALPINE.JS GLOBAL STORES
// Shared reactive state accessible across all components
// =============================================================================

/**
 * Notification Store
 * Manages in-page flash notifications
 */
Alpine.store('notifications', {
    items: [],

    /**
     * Add a new notification
     * @param {string} type    — success | error | warning | info
     * @param {string} message — The message to display
     * @param {number} duration — Auto-dismiss duration in milliseconds
     */
    add(type, message, duration = 5000) {
        const id = Date.now();
        this.items.push({ id, type, message });

        if (duration > 0) {
            setTimeout(() => this.remove(id), duration);
        }
    },

    remove(id) {
        this.items = this.items.filter(item => item.id !== id);
    },

    success(message, duration = 5000) {
        this.add('success', message, duration);
    },

    error(message, duration = 7000) {
        this.add('error', message, duration);
    },

    warning(message, duration = 6000) {
        this.add('warning', message, duration);
    },

    info(message, duration = 5000) {
        this.add('info', message, duration);
    },
});

/**
 * UI Store
 * Manages global UI state (sidebar, theme, loading)
 */
Alpine.store('ui', {
    sidebarOpen:  true,
    sidebarMini:  false,
    darkMode:     true,
    loading:      false,
    currentPage:  '',

    toggleSidebar() {
        this.sidebarOpen = !this.sidebarOpen;
    },

    toggleSidebarMini() {
        this.sidebarMini = !this.sidebarMini;
    },

    setLoading(state) {
        this.loading = state;
    },
});

/**
 * Platform Store
 * Holds live platform status data refreshed via polling
 */
Alpine.store('platform', {
    botStatus:       'unknown',
    telegramStatus:  'unknown',
    browserStatus:   'unknown',
    currentBalance:  0,
    todayProfit:     0,
    lastUpdated:     null,

    updateStatus(data) {
        this.botStatus      = data.bot_status      ?? 'unknown';
        this.telegramStatus = data.telegram_status ?? 'unknown';
        this.browserStatus  = data.browser_status  ?? 'unknown';
        this.currentBalance = data.current_balance ?? 0;
        this.todayProfit    = data.today_profit    ?? 0;
        this.lastUpdated    = new Date();
    },
});

// =============================================================================
// ALPINE.JS GLOBAL COMPONENTS
// Reusable component definitions registered globally
// =============================================================================

/**
 * Chart Component Factory
 * Creates a Chart.js instance inside an Alpine component
 * Usage: x-data="chartComponent({ type: 'line', data: {...}, options: {...} })"
 */
window.chartComponent = function(config) {
    return {
        chart: null,
        init() {
            const canvas = this.$el.querySelector('canvas') || this.$el;
            if (canvas && canvas.tagName === 'CANVAS') {
                this.chart = new Chart(canvas, {
                    type:    config.type    || 'line',
                    data:    config.data    || { labels: [], datasets: [] },
                    options: config.options || {},
                });
            }
        },
        destroy() {
            if (this.chart) {
                this.chart.destroy();
                this.chart = null;
            }
        },
        updateData(newData) {
            if (this.chart) {
                this.chart.data = newData;
                this.chart.update('active');
            }
        },
    };
};

/**
 * Health Check Component
 * Polls the health endpoint and updates status indicators
 */
window.healthCheckComponent = function() {
    return {
        statuses: {
            database: 'checking',
            redis:    'checking',
            queue:    'checking',
            storage:  'checking',
            php:      'checking',
        },
        lastChecked: null,
        polling:     null,

        init() {
            this.check();
            // Auto-refresh every 30 seconds
            this.polling = setInterval(() => this.check(), 30000);
        },

        destroy() {
            if (this.polling) {
                clearInterval(this.polling);
            }
        },

        async check() {
            try {
                const response = await window.axios.get('/health/json');
                const data = response.data;

                this.statuses.database = data.checks.database ? 'healthy' : 'error';
                this.statuses.redis    = data.checks.redis    ? 'healthy' : 'error';
                this.statuses.queue    = data.checks.queue    ? 'healthy' : 'error';
                this.statuses.storage  = data.checks.storage  ? 'healthy' : 'error';
                this.statuses.php      = data.checks.php      ? 'healthy' : 'error';
                this.lastChecked       = new Date().toLocaleTimeString();
            } catch (error) {
                Object.keys(this.statuses).forEach(key => {
                    this.statuses[key] = 'error';
                });
                console.error('Health check failed:', error);
            }
        },

        statusClass(status) {
            const classes = {
                checking: 'text-amber-400',
                healthy:  'text-emerald-400',
                error:    'text-red-400',
                unknown:  'text-gray-400',
            };
            return classes[status] || classes.unknown;
        },

        statusDotClass(status) {
            const classes = {
                checking: 'bg-amber-500 animate-pulse',
                healthy:  'bg-emerald-500',
                error:    'bg-red-500 animate-pulse',
                unknown:  'bg-gray-500',
            };
            return classes[status] || classes.unknown;
        },

        statusText(status) {
            const texts = {
                checking: 'Checking...',
                healthy:  'Operational',
                error:    'Error',
                unknown:  'Unknown',
            };
            return texts[status] || texts.unknown;
        },
    };
};

/**
 * Countdown Timer Component
 * Displays a live countdown (useful for trade expiry timers)
 */
window.countdownComponent = function(seconds) {
    return {
        remaining: seconds,
        interval:  null,

        init() {
            this.interval = setInterval(() => {
                if (this.remaining > 0) {
                    this.remaining--;
                } else {
                    clearInterval(this.interval);
                    this.$dispatch('countdown-ended');
                }
            }, 1000);
        },

        destroy() {
            if (this.interval) {
                clearInterval(this.interval);
            }
        },

        get formatted() {
            const m = Math.floor(this.remaining / 60).toString().padStart(2, '0');
            const s = (this.remaining % 60).toString().padStart(2, '0');
            return `${m}:${s}`;
        },
    };
};

/**
 * Copy to Clipboard Component
 */
window.clipboardComponent = function(text) {
    return {
        copied: false,
        copy() {
            navigator.clipboard.writeText(text).then(() => {
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            });
        },
    };
};

// =============================================================================
// GLOBAL UTILITY FUNCTIONS
// Available on window object for use in Blade templates and inline scripts
// =============================================================================

/**
 * Format a number as currency
 * @param {number} amount
 * @param {string} currency — ISO currency code
 * @param {string} locale
 * @returns {string}
 */
window.formatCurrency = function(amount, currency = 'USD', locale = 'en-US') {
    return new Intl.NumberFormat(locale, {
        style:                 'currency',
        currency:              currency,
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(amount);
};

/**
 * Format a number as percentage
 * @param {number} value
 * @param {number} decimals
 * @returns {string}
 */
window.formatPercentage = function(value, decimals = 2) {
    return `${value >= 0 ? '+' : ''}${value.toFixed(decimals)}%`;
};

/**
 * Format a timestamp as relative time (e.g., "2 minutes ago")
 * @param {string|Date} timestamp
 * @returns {string}
 */
window.timeAgo = function(timestamp) {
    const date  = new Date(timestamp);
    const now   = new Date();
    const diff  = Math.floor((now - date) / 1000);

    if (diff < 60)   return `${diff}s ago`;
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    return `${Math.floor(diff / 86400)}d ago`;
};

/**
 * Debounce function for search inputs and live filters
 * @param {Function} fn
 * @param {number} delay
 * @returns {Function}
 */
window.debounce = function(fn, delay = 300) {
    let timer;
    return function(...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
};

// =============================================================================
// INITIALISE ALPINE.JS
// Must be called after all stores and components are registered
// =============================================================================
window.Alpine = Alpine;
Alpine.start();