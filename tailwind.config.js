/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {
            colors: {
                'primary-dark': '#0B1E3D',
                'primary-blue': '#1E65B5',
                'accent-blue': '#34B2E4',
                'accent-green': '#2E9B4A',
            },
            fontFamily: {
                sinhala: ['Noto Sans Sinhala', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
