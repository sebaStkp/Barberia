/** @type {import('tailwindcss').Config} */
export default {
    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: 'var(--color-primary-base)',
                    hover: 'var(--color-primary-hover)',
                    light: 'var(--color-primary-light)',
                },
                secondary: {
                    DEFAULT: 'var(--color-secondary-base)',
                    surface: 'var(--color-secondary-surface)',
                    border: 'var(--color-secondary-border)',
                },
                'accent-success': 'var(--color-accent-success)',
                'accent-danger': 'var(--color-accent-danger)',
            },
        },
    },
};
