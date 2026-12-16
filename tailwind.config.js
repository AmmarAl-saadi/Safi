import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Enums/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                // Exact FaceAttend Hospitality Ocean Blue & Ivory Palette
                ocean: {
                    DEFAULT: '#0b5497',
                    50: '#f0f7ff',
                    100: '#e0effe',
                    200: '#bae0fd',
                    300: '#7cc5fb',
                    400: '#36a5f7',
                    500: '#0c87eb',
                    600: '#0b5497', // Exact FaceAttend Primary
                    700: '#073b6b', // Exact FaceAttend Dark
                    800: '#09365e',
                    900: '#0d2e4f',
                },
                ivory: {
                    base: '#fffef9',
                    alt: '#fbf8ef',
                },
                safi: {
                    50: '#f0f7ff',
                    100: '#e0effe',
                    200: '#bae0fd',
                    300: '#7cc5fb',
                    400: '#36a5f7',
                    500: '#0c87eb',
                    600: '#0b5497',
                    700: '#073b6b',
                    800: '#09365e',
                    900: '#0d2e4f',
                }
            },
            fontFamily: {
                sans: ['Cairo', 'Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
