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
                // Burgundy & Cream master palette (aliased to existing keys to preserve all views)
                ocean: {
                    DEFAULT: '#66001F',
                    50: '#FBEFF2',
                    100: '#F5D9E0',
                    200: '#EAB4C2',
                    300: '#D67B93',
                    400: '#B84262',
                    500: '#9A1B3D',
                    600: '#66001F', // Primary Burgundy
                    700: '#52001A', // Dark Burgundy
                    800: '#450015',
                    900: '#3D0012',
                },
                ivory: {
                    base: '#FEFCEF',
                    alt: '#F8F3E2',
                },
                safi: {
                    50: '#FBEFF2',
                    100: '#F5D9E0',
                    200: '#EAB4C2',
                    300: '#D67B93',
                    400: '#B84262',
                    500: '#9A1B3D',
                    600: '#66001F',
                    700: '#52001A',
                    800: '#450015',
                    900: '#3D0012',
                }
            },
            fontFamily: {
                sans: ['Cairo', 'Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
