import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** Brand tokens from the prototype (prototype/index.html). */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                cream: { DEFAULT: '#FAF6F0', 100: '#F4EADC', 200: '#EFE4D6', 300: '#E8DCCB', 400: '#DCCBB6' },
                espresso: { DEFAULT: '#2A1C15', 700: '#4A342A', 600: '#5A4538', 500: '#6B5649' },
                coral: { DEFAULT: '#C4533E', dark: '#A8412E', light: '#D9654F', soft: '#F4B7A3' },
                peach: { DEFAULT: '#F6D9C9', light: '#FDF0E8' },
            },
            fontFamily: {
                sans: ['Jost', ...defaultTheme.fontFamily.sans],
                serif: ['"Cormorant Garamond"', 'Georgia', ...defaultTheme.fontFamily.serif],
                script: ['"Pinyon Script"', 'cursive'],
            },
        },
    },

    // 'class' strategy so the forms plugin never overrides the prototype's own .in/.sel/.ta styles
    plugins: [forms({ strategy: 'class' })],
};
