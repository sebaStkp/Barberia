import type { Directive } from 'vue';
import type { Auth } from '@/types/auth';

type Empresa = {
    nombre_empresa: string;
    direccion: string | null;
    google_maps_url: string | null;
    latitud: number | null;
    longitud: number | null;
    telefono: string | null;
    nit: string | null;
    logo_path: string | null;
    logo_url: string | null;
    imagen_interior_path: string | null;
    imagen_interior_url: string | null;
    color_primario: string;
    color_secundario: string;
    color_terciario: string;
};

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            empresa: Empresa;
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
