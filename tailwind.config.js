/** @type {import('tailwindcss').Config} */
export default {
    // Scan all Blade views and JS files for class usage
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    // Dark mode via class strategy for manual toggle support
    darkMode: 'class',

    theme: {
        extend: {
            // Trading Platform brand colour palette
            colors: {
                brand: {
                    50:  '#f0f9ff',
                    100: '#e0f2fe',
                    200: '#bae6fd',
                    300: '#7dd3fc',
                    400: '#38bdf8',
                    500: '#0ea5e9',
                    600: '#0284c7',
                    700: '#0369a1',
                    800: '#075985',
                    900: '#0c4a6e',
                    950: '#082f49',
                },
                // Trading specific semantic colours
                profit:  '#10b981',  // Green — winning trades
                loss:    '#ef4444',  // Red   — losing trades
                pending: '#f59e0b',  // Amber — pending/waiting
                neutral: '#6b7280',  // Gray  — neutral states
            },

            // Extended font families for trading data display
            fontFamily: {
                sans:  ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                mono:  ['JetBrains Mono', 'ui-monospace', 'monospace'],
            },

            // Extended animations for live data indicators
            animation: {
                'pulse-slow':    'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                'pulse-fast':    'pulse 0.75s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                'spin-slow':     'spin 3s linear infinite',
                'bounce-subtle': 'bounce 2s infinite',
                'fade-in':       'fadeIn 0.3s ease-in-out',
                'slide-up':      'slideUp 0.3s ease-out',
            },

            keyframes: {
                fadeIn: {
                    '0%':   { opacity: '0' },
                    '100%': { opacity: '1' },
                },
                slideUp: {
                    '0%':   { transform: 'translateY(10px)', opacity: '0' },
                    '100%': { transform: 'translateY(0)',    opacity: '1' },
                },
            },

            // Larger border radius options for card-heavy trading UI
            borderRadius: {
                'xl':  '0.875rem',
                '2xl': '1.25rem',
                '3xl': '1.75rem',
            },

            // Extended box shadows for depth on trading panels
            boxShadow: {
                'trading': '0 4px 24px -2px rgba(0, 0, 0, 0.12), 0 2px 8px -2px rgba(0, 0, 0, 0.08)',
                'card':    '0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.1)',
                'glow-green': '0 0 15px rgba(16, 185, 129, 0.3)',
                'glow-red':   '0 0 15px rgba(239, 68, 68, 0.3)',
            },
        },
    },

    plugins: [],
};