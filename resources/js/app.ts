import { createInertiaApp, router } from '@inertiajs/vue3';
import 'leaflet/dist/leaflet.css';
import PrimeVue from 'primevue/config';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { Barberia } from '@/lib/primevue';

let appName = import.meta.env.VITE_APP_NAME || 'Barber Club';

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
    appName = document.documentElement.dataset.appName || appName;

    router.on('navigate', (event) => {
        const empresa = event.detail.page.props.empresa;
        appName = empresa.nombre_empresa;
        document.documentElement.dataset.appName = empresa.nombre_empresa;
        const titleSeparator = document.title.lastIndexOf(' - ');
        const currentTitle =
            titleSeparator >= 0
                ? document.title.slice(0, titleSeparator)
                : document.title;
        document.title = `${currentTitle} - ${appName}`;

        const favicon =
            document.querySelector<HTMLLinkElement>('link[rel="icon"]');
        const appleIcon = document.querySelector<HTMLLinkElement>(
            'link[rel="apple-touch-icon"]',
        );
        const logoUrl = empresa.logo_url || '/icono_barber.png';

        if (favicon) {
            favicon.href = logoUrl;
        }

        if (appleIcon) {
            appleIcon.href = logoUrl;
        }

        const colors = {
            '--color-primary-base': empresa.color_primario,
            '--color-primary': empresa.color_primario,
            '--primary': empresa.color_primario,
            '--color-primary-hover': `color-mix(in srgb, ${empresa.color_primario} 85%, black)`,
            '--color-primary-light': `color-mix(in srgb, ${empresa.color_primario} 35%, white)`,
            '--color-secondary-base': empresa.color_secundario,
            '--background': empresa.color_secundario,
            '--sidebar-background': empresa.color_secundario,
            '--sidebar': empresa.color_secundario,
            '--color-tertiary-base': empresa.color_terciario,
            '--color-secondary-surface': empresa.color_terciario,
            '--card': empresa.color_terciario,
            '--popover': empresa.color_terciario,
            '--muted': empresa.color_terciario,
            '--secondary': empresa.color_terciario,
            '--color-secondary': empresa.color_terciario,
            '--tertiary': empresa.color_terciario,
        };

        Object.entries(colors).forEach(([property, value]) => {
            document.documentElement.style.setProperty(property, value);
        });
    });

    initializeTheme();
    initializeFlashToast();
}

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
            case name === 'Reservas/Create':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.use(PrimeVue, {
            theme: {
                preset: Barberia,
                options: {
                    darkModeSelector: '.dark',
                },
            },
            locale: {
                dayNames: [
                    'domingo',
                    'lunes',
                    'martes',
                    'miércoles',
                    'jueves',
                    'viernes',
                    'sábado',
                ],
                dayNamesShort: [
                    'dom',
                    'lun',
                    'mar',
                    'mié',
                    'jue',
                    'vie',
                    'sáb',
                ],
                dayNamesMin: ['do', 'lu', 'ma', 'mi', 'ju', 'vi', 'sá'],
                monthNames: [
                    'enero',
                    'febrero',
                    'marzo',
                    'abril',
                    'mayo',
                    'junio',
                    'julio',
                    'agosto',
                    'septiembre',
                    'octubre',
                    'noviembre',
                    'diciembre',
                ],
                monthNamesShort: [
                    'ene',
                    'feb',
                    'mar',
                    'abr',
                    'may',
                    'jun',
                    'jul',
                    'ago',
                    'sep',
                    'oct',
                    'nov',
                    'dic',
                ],
                chooseYear: 'Elegir año',
                chooseMonth: 'Elegir mes',
                chooseDate: 'Elegir fecha',
                prevDecade: 'Década anterior',
                nextDecade: 'Década siguiente',
                prevYear: 'Año anterior',
                nextYear: 'Año siguiente',
                prevMonth: 'Mes anterior',
                nextMonth: 'Mes siguiente',
                prevHour: 'Hora anterior',
                nextHour: 'Hora siguiente',
                prevMinute: 'Minuto anterior',
                nextMinute: 'Minuto siguiente',
                prevSecond: 'Segundo anterior',
                nextSecond: 'Segundo siguiente',
                today: 'Hoy',
                clear: 'Limpiar',
                weekHeader: 'Sem',
                firstDayOfWeek: 1,
                dateFormat: 'dd/mm/yy',
            },
        });
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});
