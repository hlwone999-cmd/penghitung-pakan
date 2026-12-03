import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Instrument Sans Variable"', 'Instrument Sans', ...defaultTheme.fontFamily.sans],
                display: ['Anton', 'Impact', ...defaultTheme.fontFamily.sans],
                brand: ['"Archivo Black"', 'Anton', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                ink: { 950: '#0b161e', 900: '#12212c', 800: '#1c2f3c', 700: '#2b4352', 600: '#3e5867', 500: '#5d717d', 400: '#7d8f99', 300: '#a5b3ba', 200: '#c9d1d5', 100: '#e4e9eb' },
                sun: { 50: '#fdf8e6', 100: '#fbefc4', 200: '#f8e08a', 300: '#f6d465', 400: '#f2c230', 500: '#e0ad14', 600: '#b98a06' },
                leaf: { 50: '#eef7f0', 100: '#dcefe2', 200: '#b5dcc0', 300: '#86c99a', 400: '#5cb878', 500: '#2f9550', 600: '#22803f', 700: '#1b6b34', 800: '#14522a' },
                paper: '#f1f3ef',
                clay: { 400: '#d39b48', 500: '#c18631', 600: '#a26e22' },
                sea: { 300: '#9cc3e2', 400: '#79acd6', 600: '#2a6699', 700: '#1f5582' },
            },
        },
    },

    plugins: [forms],
};
