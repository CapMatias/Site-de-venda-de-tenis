import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            // Tokens live in resources/css/app.css; Tailwind only references them.
            colors: {
                brand: {
                    DEFAULT: 'var(--brand)',
                    hover: 'var(--brand-hover)',
                    contrast: 'var(--brand-contrast)',
                },
                accent: 'var(--accent)',
                bg: 'var(--bg)',
                surface: 'var(--surface)',
                line: 'var(--border)',
                ink: {
                    DEFAULT: 'var(--text)',
                    muted: 'var(--text-muted)',
                },
                success: 'var(--success)',
                warning: 'var(--warning)',
                danger: 'var(--danger)',
                whatsapp: 'var(--whatsapp)',
                overlay: 'var(--overlay)',
            },
            borderColor: {
                DEFAULT: 'var(--border)',
            },
            borderRadius: {
                sm: 'var(--radius-sm)',
                DEFAULT: 'var(--radius)',
                lg: 'var(--radius-lg)',
            },
            boxShadow: {
                card: 'var(--shadow-card)',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Sora', 'Inter', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
