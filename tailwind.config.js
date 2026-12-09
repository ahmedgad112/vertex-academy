import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const themeColor = (name) => `rgb(var(--vx-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    // `dark:` follows the site's own light/dark switch (data-theme on <html>), not the device setting.
    darkMode: ['selector', 'html[data-theme="dark"]'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            colors: {
                vx: {
                    bg: themeColor('bg'),
                    surface: themeColor('surface'),
                    band: themeColor('band'),
                    elevated: themeColor('elevated'),
                    ink: themeColor('ink'),
                    muted: themeColor('muted'),
                    accent: themeColor('accent'),
                    'accent-hover': themeColor('accent-hover'),
                    'accent-ink': themeColor('accent-ink'),
                    teal: themeColor('teal'),
                    gold: themeColor('gold'),
                    line: themeColor('line'),
                    primary: themeColor('primary'),
                    'primary-hover': themeColor('primary-hover'),
                    'primary-ink': themeColor('primary-ink'),
                    overlay: themeColor('overlay'),
                },
                navy: {
                    DEFAULT: '#0E2B53',
                    deep: '#0A1F3D',
                    soft: '#1A3F6F',
                    muted: '#3D5A7A',
                },
                teal: {
                    DEFAULT: '#2E8982',
                    dark: '#1E5D56',
                    soft: '#76BFA9',
                    mist: '#D8EFEA',
                },
                gold: {
                    DEFAULT: '#C9A227',
                    bright: '#E0BD4A',
                    soft: '#EAD9AE',
                    muted: '#A8841A',
                },
                ivory: {
                    DEFAULT: '#F4F1EC',
                    warm: '#EBE6DC',
                    deep: '#D9D2C5',
                },
            },
            fontFamily: {
                display: ['"Bodoni Moda"', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.serif],
                sans: ['Manrope', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            backgroundImage: {
                'vertex-grid':
                    'linear-gradient(rgb(var(--vx-line) / 0.08) 1px, transparent 1px), linear-gradient(90deg, rgb(var(--vx-line) / 0.08) 1px, transparent 1px)',
            },
            backgroundSize: {
                grid: '48px 48px',
            },
            keyframes: {
                rise: {
                    '0%': { transform: 'translateY(12px)', opacity: '0' },
                    '100%': { transform: 'translateY(0)', opacity: '1' },
                },
            },
            animation: {
                rise: 'rise 0.7s ease-out both',
            },
        },
    },

    plugins: [forms],
};
