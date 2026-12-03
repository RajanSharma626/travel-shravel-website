import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
                'libre-baskerville': ['Libre Baskerville', 'serif'],
                script: ['Caveat', 'Dancing Script', 'cursive'],
            },
            colors: {
                brand: {
                    DEFAULT: '#0A4C95',
                    dark: '#08182D',
                    navy: '#0A1C36',
                    light: '#0284C7',
                    tint: '#F0F7FD',
                },
                saffron: {
                    DEFAULT: 'var(--color-saffron)',
                    deep: 'var(--color-saffron-deep)',
                    tint: 'var(--color-saffron-tint)',
                },
                'india-green': {
                    DEFAULT: 'var(--color-india-green)',
                    deep: 'var(--color-green-deep)',
                    tint: 'var(--color-green-tint)',
                },
                navy: {
                    DEFAULT: 'var(--color-ashoka-navy)',
                    deep: 'var(--color-navy-deep)',
                    tint: 'var(--color-navy-tint)',
                },
                primary: '#2563EB',
                secondary: '#10B981',
                darkNavy: '#1E3A8A',
                slateDark: '#0F172A',
            },
        },
    },

    plugins: [forms],
};
