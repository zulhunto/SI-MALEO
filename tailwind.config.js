import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                emerald: {
                    50: '#f3fbee',
                    100: '#e2f6d5',
                    200: '#c5edab',
                    300: '#a2e576',
                    400: '#6ec72d',
                    500: '#499a13',
                    600: '#3a7c0e',
                    700: '#2d600b',
                    800: '#224909',
                    900: '#1a3608',
                    950: '#0f2103',
                },
                orange: {
                    50: '#fef6f0',
                    100: '#fde8d8',
                    200: '#facba8',
                    300: '#f8ab72',
                    400: '#f78836',
                    500: '#ef6905',
                    600: '#c85804',
                    700: '#a04603',
                    800: '#7f3905',
                    900: '#652f06',
                    950: '#351803',
                },
                amber: {
                    50: '#fefbeb',
                    100: '#fef6cd',
                    200: '#fcea92',
                    300: '#fde04e',
                    400: '#ffd91f',
                    500: '#ffd400',
                    600: '#d6b200',
                    700: '#a88c00',
                    800: '#816c03',
                    900: '#615105',
                    950: '#372e01',
                },
                yellow: {
                    50: '#fefbeb',
                    100: '#fef6cd',
                    200: '#fcea92',
                    300: '#fde04e',
                    400: '#ffd91f',
                    500: '#ffd400',
                    600: '#d6b200',
                    700: '#a88c00',
                    800: '#816c03',
                    900: '#615105',
                    950: '#372e01',
                },
            },
        },
    },

    plugins: [forms],
};
