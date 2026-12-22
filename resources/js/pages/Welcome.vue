<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    Clock3,
    ExternalLink,
    MapPin,
    Scissors,
    Star,
} from '@lucide/vue';
import PhotoCoverflow, {
    type PhotoCoverflowItem,
} from '@/components/ui/PhotoCoverflow.vue';
import { computed } from 'vue';

interface Barbero {
    id: number;
    name: string;
    photo_path?: string | null;
}
interface Servicio {
    id: number;
    nombre: string;
    descripcion?: string;
    duracion_minutos: number;
    precio: string;
    photo_path?: string | null;
}

const page = usePage();
const empresa = page.props.empresa;
const googleMapsUrl = computed(() => {
    if (empresa.latitud !== null && empresa.longitud !== null) {
        const coordinates = encodeURIComponent(
            `${empresa.latitud},${empresa.longitud}`,
        );

        return `https://www.google.com/maps/search/?api=1&query=${coordinates}`;
    }

    return (
        empresa.google_maps_url ||
        (empresa.direccion
            ? `https://maps.google.com/?q=${encodeURIComponent(empresa.direccion)}`
            : null)
    );
});
const props = defineProps<{ barberos: Barbero[]; servicios: Servicio[] }>();
const barberoItems = props.barberos.map((barbero): PhotoCoverflowItem => ({
    id: barbero.id,
    title: barbero.name,
    subtitle: 'Barbero profesional',
    meta: 'Disponible para reservas',
    photo_path: barbero.photo_path,
}));
const servicioItems = props.servicios.map((servicio): PhotoCoverflowItem => ({
    id: servicio.id,
    title: servicio.nombre,
    subtitle: servicio.descripcion,
    meta: `${servicio.duracion_minutos} minutos`,
    price: servicio.precio,
    photo_path: servicio.photo_path,
}));
</script>

<template>
    <Head title="Inicio" />
    <div class="min-h-screen bg-secondary-base text-white">
        <nav
            class="absolute inset-x-0 top-0 z-10 flex items-center justify-between px-6 py-5 lg:px-12"
        >
            <Link
                href="/"
                class="flex items-center gap-3 text-xl font-bold tracking-[0.08em] text-primary-base"
            >
                <img
                    v-if="empresa.logo_url"
                    :src="empresa.logo_url"
                    :alt="`Logo de ${empresa.nombre_empresa}`"
                    class="size-9 rounded-lg object-contain"
                />
                <span>{{ empresa.nombre_empresa }}</span>
            </Link>
            <Link
                href="/reservas/nueva"
                class="rounded-full bg-primary-base px-5 py-2.5 text-sm font-semibold text-secondary-base transition hover:bg-primary-hover"
                >Reservar cita</Link
            >
        </nav>
        <section
            class="relative isolate flex min-h-[680px] items-center overflow-hidden px-6 py-32 lg:px-20"
        >
            <div
                class="absolute inset-0 -z-10"
                :style="{
                    backgroundImage:
                        'radial-gradient(circle at 75% 35%, color-mix(in srgb, var(--color-primary-base) 22%, transparent), transparent 35%), linear-gradient(115deg, var(--color-secondary-base), var(--color-secondary-surface))',
                }"
            />
            <div class="mx-auto w-full max-w-7xl">
                <p
                    class="mb-5 text-sm font-semibold tracking-[0.3em] text-primary-base uppercase"
                >
                    Barbería clásica · experiencia moderna
                </p>
                <h1
                    class="max-w-3xl text-5xl leading-tight font-bold tracking-tight sm:text-7xl"
                >
                    Tu mejor versión<br /><span class="text-primary-base"
                        >empieza aquí.</span
                    >
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-slate-300">
                    Cortes precisos, barba impecable y un espacio diseñado para
                    que desconectes.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <Link
                        href="/reservas/nueva"
                        class="inline-flex items-center gap-2 rounded-full bg-primary-base px-6 py-3 font-semibold text-secondary-base hover:bg-primary-hover"
                        >Agendar cita <ArrowRight class="size-4" /></Link
                    ><a
                        href="#servicios"
                        class="rounded-full border border-secondary-border px-6 py-3 font-medium text-slate-200 hover:border-primary-base"
                        >Ver servicios</a
                    >
                </div>
                <div class="mt-12 flex flex-wrap gap-6 text-sm text-slate-300">
                    <span class="flex items-center gap-2"
                        ><Star
                            class="size-4 fill-primary-base text-primary-base"
                        />4.9 experiencia de clientes</span
                    ><span class="flex items-center gap-2"
                        ><Clock3 class="size-4 text-primary-base" />Lun - Dom ·
                        9:00 - 20:00</span
                    >
                </div>
            </div>
        </section>
        <section class="mx-auto max-w-7xl px-6 py-20 lg:px-12">
            <div class="grid gap-12 lg:grid-cols-[1fr_1.2fr] lg:items-center">
                <div>
                    <p
                        class="text-sm tracking-[0.25em] text-primary-base uppercase"
                    >
                        Nuestra esencia
                    </p>
                    <h2 class="mt-3 text-3xl font-semibold">
                        Más que un corte, un ritual.
                    </h2>
                    <p class="mt-5 leading-8 text-slate-400">
                        Combinamos la tradición del oficio con atención al
                        detalle, productos de calidad y un ambiente relajado.
                    </p>
                    <div class="mt-8 grid grid-cols-3 gap-3 text-center">
                        <div
                            class="rounded-xl border border-secondary-border bg-secondary-surface p-4"
                        >
                            <Scissors
                                class="mx-auto mb-2 text-primary-base"
                            /><strong class="block text-xl">10+</strong
                            ><span class="text-xs text-slate-400"
                                >años de oficio</span
                            >
                        </div>
                        <div
                            class="rounded-xl border border-secondary-border bg-secondary-surface p-4"
                        >
                            <Star
                                class="mx-auto mb-2 text-primary-base"
                            /><strong class="block text-xl">4.9</strong
                            ><span class="text-xs text-slate-400"
                                >valoración</span
                            >
                        </div>
                        <div
                            class="rounded-xl border border-secondary-border bg-secondary-surface p-4"
                        >
                            <CalendarDays
                                class="mx-auto mb-2 text-primary-base"
                            /><strong class="block text-xl">100%</strong
                            ><span class="text-xs text-slate-400"
                                >dedicación</span
                            >
                        </div>
                    </div>
                </div>
                <div
                    class="relative min-h-[360px] overflow-hidden rounded-3xl border border-secondary-border bg-secondary-surface"
                >
                    <img
                        :src="
                            empresa.imagen_interior_url ||
                            '/images/barberia-hero.jpg'
                        "
                        :alt="`Interior de ${empresa.nombre_empresa}`"
                        loading="lazy"
                        class="h-full min-h-[360px] w-full object-cover opacity-80"
                    />
                </div>
            </div>
        </section>
        <section
            id="servicios"
            class="bg-secondary-surface/60 px-6 py-20 lg:px-12"
        >
            <div class="mx-auto max-w-7xl">
                <div class="mb-8">
                    <p
                        class="text-sm tracking-[0.25em] text-primary-base uppercase"
                    >
                        Menú de servicios
                    </p>
                    <h2 class="mt-3 text-3xl font-semibold">
                        Hecho a tu medida.
                    </h2>
                </div>
                <PhotoCoverflow :items="servicioItems" />
            </div>
        </section>
        <section class="mx-auto max-w-7xl px-6 py-20 lg:px-12">
            <div class="mb-8">
                <p
                    class="text-sm tracking-[0.25em] text-primary-base uppercase"
                >
                    Nuestro equipo
                </p>
                <h2 class="mt-3 text-3xl font-semibold">
                    Manos expertas, estilo propio.
                </h2>
            </div>
            <PhotoCoverflow :items="barberoItems" />
        </section>

        <footer
            class="border-t border-secondary-border bg-secondary-base text-white"
        >
            <div class="mx-auto max-w-7xl px-6 py-12 lg:px-12">
                <!-- Banner superior para agendar -->
                <div
                    class="mb-10 flex flex-col items-start justify-between gap-6 rounded-3xl border border-secondary-border bg-secondary-surface p-6 sm:flex-row sm:items-center sm:p-8"
                >
                    <div class="space-y-1">
                        <p
                            class="text-xs font-bold tracking-widest text-primary-base uppercase"
                        >
                            ¿Listo para tu próximo corte?
                        </p>
                        <h2 class="text-xl font-bold sm:text-2xl">
                            Reserva tu turno en menos de 1 minuto
                        </h2>
                    </div>
                    <Link
                        href="/reservas/nueva"
                        class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-primary-base px-7 py-3.5 text-sm font-bold text-black shadow-lg shadow-primary-base/20 transition hover:bg-primary-hover active:scale-95 sm:w-auto"
                    >
                        <Scissors class="size-4" />
                        Registrar cita
                    </Link>
                </div>

                <!-- Contenido en 2 columnas: Marca/Redes y Ubicación -->
                <div class="grid items-start gap-8 md:grid-cols-2">
                    <!-- 1. Marca y Redes (Instagram, TikTok, WhatsApp) -->
                    <div class="space-y-4">
                        <Link
                            href="/"
                            class="inline-flex items-center gap-3 text-2xl font-bold tracking-[0.08em] text-primary-base"
                        >
                            <img
                                v-if="empresa.logo_url"
                                :src="empresa.logo_url"
                                :alt="`Logo de ${empresa.nombre_empresa}`"
                                class="size-10 rounded-lg object-contain"
                            />
                            {{ empresa.nombre_empresa }}
                        </Link>
                        <p
                            class="max-w-md text-sm leading-relaxed text-slate-400"
                        >
                            Tu espacio para verte y sentirte mejor. Estilo
                            clásico y cortes modernos.
                        </p>
                        <div
                            class="flex flex-wrap gap-4 pt-1 text-sm text-slate-300"
                        >
                            <a
                                v-if="empresa.telefono"
                                :href="`tel:${empresa.telefono}`"
                                class="hover:text-primary-base"
                            >
                                {{ empresa.telefono }}
                            </a>
                            <span v-if="empresa.nit"
                                >NIT: {{ empresa.nit }}</span
                            >
                        </div>
                    </div>

                    <!-- 2. Ubicación con Link directo a Google Maps -->
                    <div
                        class="w-full space-y-3 md:max-w-sm md:justify-self-end"
                    >
                        <h3
                            class="text-xs font-bold tracking-wider text-slate-300 uppercase"
                        >
                            Encuéntranos
                        </h3>
                        <a
                            v-if="googleMapsUrl"
                            :href="googleMapsUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group flex items-start gap-3.5 rounded-2xl border border-secondary-border bg-secondary-surface/60 p-4 transition hover:border-primary-base"
                        >
                            <MapPin
                                class="mt-0.5 size-5 shrink-0 text-primary-base"
                            />
                            <div class="space-y-1">
                                <p
                                    class="text-sm font-medium text-slate-200 group-hover:text-white"
                                >
                                    {{
                                        empresa.direccion ||
                                        'Ver ubicación de la empresa'
                                    }}
                                </p>
                                <span
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-primary-base"
                                >
                                    Ver ubicación en el mapa
                                    <ExternalLink class="size-3" />
                                </span>
                            </div>
                        </a>
                        <p v-else class="text-sm text-slate-400">
                            La dirección de la empresa aún no está configurada.
                        </p>
                    </div>
                </div>

                <!-- Copyright simple -->
                <div
                    class="mt-10 border-t border-secondary-border pt-6 text-center text-xs text-slate-500"
                >
                    © {{ new Date().getFullYear() }}
                    {{ empresa.nombre_empresa }} Todos los derechos reservados.
                </div>
            </div>
        </footer>
    </div>
</template>
