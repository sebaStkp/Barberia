import { definePreset } from '@primeuix/themes';
import Aura from '@primeuix/themes/aura';

const primary = {
    50: 'var(--primary)',
    100: 'var(--primary)',
    200: 'var(--primary)',
    300: 'var(--primary)',
    400: 'var(--primary)',
    500: 'var(--primary)',
    600: 'var(--color-primary-hover)',
    700: 'var(--color-primary-hover)',
    800: 'var(--color-primary-hover)',
    900: 'var(--color-primary-hover)',
    950: 'var(--color-primary-hover)',
};

const darkSurface = {
    0: 'var(--foreground)',
    50: 'var(--foreground)',
    100: 'var(--muted-foreground)',
    200: 'var(--muted-foreground)',
    300: 'var(--muted-foreground)',
    400: 'var(--muted-foreground)',
    500: 'var(--border)',
    600: 'var(--border)',
    700: 'var(--border)',
    800: 'var(--card)',
    900: 'var(--background)',
    950: 'var(--background)',
};

export const Barberia = definePreset(Aura, {
    semantic: {
        primary,
        colorScheme: {
            dark: {
                surface: darkSurface,
            },
        },
    },
});
