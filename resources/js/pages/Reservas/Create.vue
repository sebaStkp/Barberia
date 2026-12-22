<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Calendar as CalendarIcon,
    Check,
    Clock,
    Scissors,
    Sparkles,
    UserRound,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import AppButton from '@/components/ui/AppButton.vue';
import Checkbox from '@/components/ui/checkbox/Checkbox.vue';
import PhotoCoverflow, {
    type PhotoCoverflowItem,
} from '@/components/ui/PhotoCoverflow.vue';
import DatePicker from 'primevue/datepicker';
import { agendar, disponibilidad } from '@/routes/reservas';

interface Barbero {
    id: number;
    name: string;
    photo_path?: string | null;
    servicios: Servicio[];
}
interface Servicio {
    id: number;
    nombre: string;
    descripcion?: string;
    duracion_minutos: number;
    precio: string;
    photo_path?: string | null;
}
interface Horario {
    hora: string;
    disponible: boolean;
}

const props = defineProps<{ barberos: Barbero[] }>();
const empresa = usePage().props.empresa;

function toLocalISODate(d: Date): string {
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function addMonths(date: Date, months: number): Date {
    const result = new Date(date);
    const originalDay = result.getDate();

    result.setDate(1);
    result.setMonth(result.getMonth() + months);
    result.setDate(
        Math.min(
            originalDay,
            new Date(result.getFullYear(), result.getMonth() + 1, 0).getDate(),
        ),
    );

    return result;
}

const todayDate = new Date();
todayDate.setHours(0, 0, 0, 0);

const today = toLocalISODate(todayDate);
const maxBookingDate = addMonths(todayDate, 3);

const selectedBarbero = ref<Barbero | null>(null);
const selectedServices = ref<number[]>([]);
const date = ref(today);
const calendarDate = computed<Date | null>({
    get() {
        const [year, month, day] = date.value.split('-').map(Number);

        return new Date(year, month - 1, day);
    },
    set(value) {
        if (value) {
            date.value = toLocalISODate(value);
        }
    },
});
const slots = ref<Horario[]>([]);
const selectedHour = ref('');
const form = ref({
    nombre_cliente: '',
    telefono_cliente: '',
    observaciones: '',
    whatsapp_opt_in: false,
});

const loadingHours = ref(false);
const submitting = ref(false);
const booked = ref(false);
const error = ref('');

const barberoSlide = ref(0);
const servicioSlide = ref(0);

const serviciosSection = ref<HTMLElement | null>(null);
const agendaSection = ref<HTMLElement | null>(null);
const datosSection = ref<HTMLElement | null>(null);

const upcomingDays = computed(() => {
    const days = [];
    const base = new Date();
    const dayNames = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    const monthNames = [
        'Ene',
        'Feb',
        'Mar',
        'Abr',
        'May',
        'Jun',
        'Jul',
        'Ago',
        'Sep',
        'Oct',
        'Nov',
        'Dic',
    ];

    for (let i = 0; i < 14; i++) {
        const d = new Date(base);
        d.setDate(base.getDate() + i);
        const iso = toLocalISODate(d);

        days.push({
            iso,
            dayName:
                i === 0 ? 'Hoy' : i === 1 ? 'Mañana' : dayNames[d.getDay()],
            dayNumber: d.getDate(),
            monthName: monthNames[d.getMonth()],
        });
    }
    return days;
});

const formattedDate = computed(() => {
    if (!date.value) return '';
    const [y, m, d] = date.value.split('-').map(Number);
    const dateObj = new Date(y, m - 1, d);
    return new Intl.DateTimeFormat('es-BO', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }).format(dateObj);
});

const selectedServiceItems = computed(() =>
    (selectedBarbero.value?.servicios ?? []).filter((s) =>
        selectedServices.value.includes(s.id),
    ),
);

const total = computed(() =>
    selectedServiceItems.value.reduce((sum, s) => sum + Number(s.precio), 0),
);

const duration = computed(() =>
    selectedServiceItems.value.reduce((sum, s) => sum + s.duracion_minutos, 0),
);

const canSubmit = computed(() =>
    Boolean(
        selectedBarbero.value &&
        selectedServices.value.length &&
        selectedHour.value &&
        form.value.nombre_cliente.trim() &&
        form.value.telefono_cliente.trim(),
    ),
);

const barberoItems = computed<PhotoCoverflowItem[]>(() =>
    props.barberos.map((barbero) => ({
        id: barbero.id,
        title: barbero.name,
        subtitle: 'Barbero profesional',
        meta: 'Disponible',
        photo_path: barbero.photo_path,
    })),
);

const servicioItems = computed<PhotoCoverflowItem[]>(() =>
    (selectedBarbero.value?.servicios ?? []).map((servicio) => ({
        id: servicio.id,
        title: servicio.nombre,
        subtitle: servicio.descripcion || 'Servicio de barbería',
        meta: `${servicio.duracion_minutos} min`,
        price: `${Number(servicio.precio).toFixed(0)} Bs`,
        photo_path: servicio.photo_path,
    })),
);

function chooseBarberoItem(item: PhotoCoverflowItem) {
    const barbero = props.barberos.find((b) => b.id === item.id);
    if (barbero) {
        const isFirst = !selectedBarbero.value;
        if (selectedBarbero.value?.id !== barbero.id) {
            selectedServices.value = [];
            selectedHour.value = '';
            slots.value = [];
            servicioSlide.value = 0;
            error.value = '';
        }
        selectedBarbero.value = barbero;
        if (isFirst) {
            nextTick(() => {
                serviciosSection.value?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                });
            });
        }
    }
}

function selectService(id: number) {
    const isFirstSelection = selectedServices.value.length === 0;
    selectedServices.value = [id];

    if (isFirstSelection) {
        nextTick(() => {
            requestAnimationFrame(() => {
                agendaSection.value?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start',
                });
            });
        });
    }
}

function goToAgenda() {
    agendaSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function selectHour(hour: string) {
    selectedHour.value = hour;
    nextTick(() => {
        datosSection.value?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });
    });
}

async function loadHours() {
    if (
        !selectedBarbero.value ||
        !selectedServices.value.length ||
        !date.value
    ) {
        slots.value = [];
        return;
    }

    loadingHours.value = true;
    selectedHour.value = '';
    error.value = '';

    try {
        const response = await fetch(disponibilidad.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN':
                    document.querySelector<HTMLMetaElement>(
                        'meta[name="csrf-token"]',
                    )?.content ?? '',
            },
            body: JSON.stringify({
                barbero_id: selectedBarbero.value.id,
                fecha: date.value,
                servicios_ids: selectedServices.value,
            }),
        });
        const data = await response.json();
        if (!response.ok) {
            error.value =
                data.message ??
                data.mensaje ??
                'No se pudo consultar la disponibilidad.';
            return;
        }
        slots.value = data.horarios ?? [];
    } catch {
        error.value = 'Error de conexión al consultar horarios.';
    } finally {
        loadingHours.value = false;
    }
}

watch(
    [selectedBarbero, selectedServices, date],
    () => {
        if (selectedBarbero.value && selectedServices.value.length > 0) {
            loadHours();
        }
    },
    { deep: true },
);

async function book() {
    if (!canSubmit.value || !selectedBarbero.value) return;
    submitting.value = true;
    error.value = '';

    try {
        const response = await fetch(agendar.url(), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN':
                    document.querySelector<HTMLMetaElement>(
                        'meta[name="csrf-token"]',
                    )?.content ?? '',
            },
            body: JSON.stringify({
                ...form.value,
                barbero_id: selectedBarbero.value.id,
                fecha_cita: date.value,
                hora_inicio: selectedHour.value,
                servicios_ids: selectedServices.value,
            }),
        });

        if (response.ok) {
            booked.value = true;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            const data = await response.json();
            error.value =
                data.message ??
                data.mensaje ??
                'No se pudo completar la reserva.';
        }
    } catch {
        error.value = 'Error de red al confirmar la cita.';
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Head title="Reservar cita" />
    <div
        class="min-h-screen w-full overflow-x-hidden bg-secondary-base pb-32 text-white lg:pb-16"
    >
        <!-- Header compacto para móvil -->
        <header
            class="sticky top-0 z-30 border-b border-secondary-border bg-secondary-base/90 px-4 py-3.5 backdrop-blur-md sm:px-6"
        >
            <div class="mx-auto flex max-w-6xl items-center justify-between">
                <Link
                    href="/"
                    class="flex items-center gap-3 text-lg font-bold tracking-[0.08em] text-primary-base sm:text-xl"
                >
                    <img
                        v-if="empresa.logo_url"
                        :src="empresa.logo_url"
                        :alt="`Logo de ${empresa.nombre_empresa}`"
                        class="size-8 rounded-md object-contain"
                    />
                    {{ empresa.nombre_empresa }}
                </Link>
                <span
                    class="text-[10px] tracking-widest text-slate-400 uppercase sm:text-xs"
                >
                    Reserva tu experiencia
                </span>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
            <!-- Pantalla de Confirmación Exitosa -->
            <div
                v-if="booked"
                class="mx-auto my-8 max-w-md rounded-3xl border border-accent-success/30 bg-secondary-surface p-6 text-center shadow-2xl sm:p-8"
            >
                <div
                    class="mx-auto flex size-14 items-center justify-center rounded-full bg-accent-success/15 text-accent-success sm:size-16"
                >
                    <Check class="size-7 sm:size-8" />
                </div>
                <h1 class="mt-4 text-xl font-bold sm:text-2xl">
                    ¡Reserva Confirmada!
                </h1>
                <p class="mt-2 text-sm text-slate-300 capitalize sm:text-base">
                    {{ formattedDate }} a las
                    <span class="font-semibold text-primary-base">{{
                        selectedHour
                    }}</span>
                </p>
                <p class="mt-1 text-xs text-slate-400 sm:text-sm">
                    Barbero: {{ selectedBarbero?.name }} · Total:
                    {{ total.toFixed(2) }} Bs
                </p>
                <Link
                    href="/"
                    class="mt-6 inline-flex w-full items-center justify-center rounded-xl bg-primary-base px-6 py-3 text-sm font-semibold text-black transition hover:bg-primary-hover sm:w-auto"
                >
                    Volver al inicio
                </Link>
            </div>

            <!-- Flujo Continuo Responsivo -->
            <div v-else class="mx-auto max-w-4xl">
                <div class="w-full min-w-0 space-y-10 sm:space-y-12">
                    <!-- PASO 1: Barbero -->
                    <section class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span
                                    class="text-[11px] font-bold tracking-widest text-primary-base uppercase"
                                    >Paso 01</span
                                >
                                <h2 class="text-xl font-semibold sm:text-2xl">
                                    Elige tu barbero
                                </h2>
                            </div>
                            <span
                                v-if="selectedBarbero"
                                class="inline-flex shrink-0 items-center gap-1 rounded-full bg-primary-base/15 px-2.5 py-1 text-xs font-medium text-primary-base"
                            >
                                <Check class="size-3.5" />
                                {{ selectedBarbero.name }}
                            </span>
                        </div>

                        <PhotoCoverflow
                            v-model="barberoSlide"
                            :items="barberoItems"
                            :selected-ids="
                                selectedBarbero ? [selectedBarbero.id] : []
                            "
                            @select="chooseBarberoItem"
                        />
                    </section>

                    <!-- PASO 2: Servicios -->
                    <section
                        ref="serviciosSection"
                        class="space-y-3 border-t border-secondary-border pt-6 transition-opacity duration-300"
                        :class="{
                            'pointer-events-none opacity-40': !selectedBarbero,
                        }"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span
                                    class="text-[11px] font-bold tracking-widest text-primary-base uppercase"
                                    >Paso 02</span
                                >
                                <h2 class="text-xl font-semibold sm:text-2xl">
                                    ¿Qué te haremos hoy?
                                </h2>
                                <p class="text-xs text-slate-400">
                                    Selecciona un solo servicio para continuar
                                </p>
                            </div>
                            <button
                                v-if="selectedServices.length"
                                type="button"
                                @click="goToAgenda"
                                class="shrink-0 rounded-full bg-primary-base px-3 py-1.5 text-xs font-bold text-black"
                            >
                                Elegir hora ↓
                            </button>
                        </div>

                        <PhotoCoverflow
                            v-model="servicioSlide"
                            :items="servicioItems"
                            :selected-ids="selectedServices"
                            selectable
                            @select="selectService($event.id)"
                        />
                    </section>

                    <!-- PASO 3: Día y Hora -->
                    <section
                        v-if="selectedServices.length"
                        ref="agendaSection"
                        class="space-y-5 border-t border-secondary-border pt-6 transition-opacity duration-300"
                    >
                        <div class="flex items-end justify-between gap-2">
                            <div>
                                <span
                                    class="text-[11px] font-bold tracking-widest text-primary-base uppercase"
                                    >Paso 03</span
                                >
                                <h2 class="text-xl font-semibold sm:text-2xl">
                                    Elige día y hora
                                </h2>
                                <p
                                    class="mt-0.5 text-xs text-primary-base capitalize sm:text-sm"
                                >
                                    {{ formattedDate }}
                                </p>
                            </div>

                            <DatePicker
                                v-model="calendarDate"
                                :min-date="todayDate"
                                :max-date="maxBookingDate"
                                :manual-input="false"
                                date-format="dd/mm/yy"
                                show-icon
                                icon-display="button"
                                input-class="sr-only"
                                class="inline-flex"
                                aria-label="Fecha para la cita"
                            >
                                <template #dropdownbutton="{ toggleCallback }">
                                    <button
                                        type="button"
                                        aria-label="Abrir calendario"
                                        aria-haspopup="dialog"
                                        class="flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-secondary-border bg-secondary-surface px-3 py-2 text-xs text-slate-300"
                                        @click="toggleCallback"
                                    >
                                        <CalendarIcon
                                            class="size-3.5 text-primary-base"
                                        />
                                        <span>Calendario</span>
                                    </button>
                                </template>
                            </DatePicker>
                        </div>

                        <!-- Tira de días deslizable con el pulgar -->
                        <div
                            class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0"
                        >
                            <button
                                v-for="d in upcomingDays"
                                :key="d.iso"
                                type="button"
                                @click="date = d.iso"
                                class="flex min-w-[4.2rem] shrink-0 flex-col items-center justify-center rounded-2xl border px-2 py-2.5 transition sm:min-w-[4.6rem]"
                                :class="
                                    date === d.iso
                                        ? 'border-primary-base bg-primary-base font-bold text-black shadow-md shadow-primary-base/20'
                                        : 'border-secondary-border bg-secondary-surface text-slate-300'
                                "
                            >
                                <span
                                    class="text-[10px] tracking-wider uppercase opacity-80"
                                >
                                    {{ d.dayName }}
                                </span>
                                <span class="my-0.5 text-lg font-extrabold">
                                    {{ d.dayNumber }}
                                </span>
                                <span class="text-[10px] opacity-75">
                                    {{ d.monthName }}
                                </span>
                            </button>
                        </div>

                        <!-- Horas disponibles -->
                        <div class="space-y-3">
                            <h3
                                class="flex items-center gap-1.5 text-xs font-semibold tracking-wider text-slate-400 uppercase"
                            >
                                <Clock class="size-3.5 text-primary-base" />
                                Horarios
                            </h3>
                            <p class="text-xs text-slate-400">
                                Los turnos ocupados aparecen deshabilitados.
                            </p>

                            <p
                                v-if="error && !selectedHour"
                                class="rounded-xl bg-accent-danger/10 p-3 text-xs text-accent-danger"
                            >
                                {{ error }}
                            </p>

                            <div
                                v-if="loadingHours"
                                class="grid animate-pulse grid-cols-3 gap-2.5 sm:grid-cols-5"
                            >
                                <div
                                    v-for="n in 6"
                                    :key="n"
                                    class="h-11 rounded-xl border border-secondary-border bg-secondary-surface"
                                />
                            </div>

                            <div
                                v-else-if="slots.length"
                                class="grid grid-cols-3 gap-2.5 sm:grid-cols-5"
                            >
                                <button
                                    v-for="slot in slots"
                                    :key="slot.hora"
                                    type="button"
                                    :disabled="!slot.disponible"
                                    :aria-label="`${slot.hora}, ${slot.disponible ? 'disponible' : 'no disponible'}`"
                                    :title="
                                        slot.disponible
                                            ? undefined
                                            : 'No disponible'
                                    "
                                    @click="selectHour(slot.hora)"
                                    class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl border py-2 text-sm font-semibold transition"
                                    :class="
                                        !slot.disponible
                                            ? 'cursor-not-allowed border-secondary-border bg-secondary-base/50 text-slate-500'
                                            : selectedHour === slot.hora
                                              ? 'border-primary-base bg-primary-base text-black shadow-md shadow-primary-base/20 active:scale-95'
                                              : 'border-secondary-border bg-secondary-surface text-slate-200 active:scale-95'
                                    "
                                >
                                    <span>{{ slot.hora }}</span>
                                    <span
                                        v-if="!slot.disponible"
                                        class="text-[10px] font-medium"
                                    >
                                        No disponible
                                    </span>
                                </button>
                            </div>

                            <div
                                v-else
                                class="rounded-2xl border border-secondary-border bg-secondary-surface/50 p-5 text-center text-xs text-slate-400 sm:text-sm"
                            >
                                No quedan turnos libres para este día. Toca otra
                                fecha arriba.
                            </div>
                        </div>
                    </section>

                    <!-- PASO 4: Datos del Cliente -->
                    <section
                        ref="datosSection"
                        v-if="selectedHour"
                        class="space-y-4 border-t border-secondary-border pt-6"
                    >
                        <div>
                            <span
                                class="text-[11px] font-bold tracking-widest text-primary-base uppercase"
                                >Paso 04</span
                            >
                            <h2 class="text-xl font-semibold sm:text-2xl">
                                Tus datos de contacto
                            </h2>
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <label
                                class="grid gap-1.5 text-xs font-medium text-slate-300"
                            >
                                Nombre completo *
                                <input
                                    v-model="form.nombre_cliente"
                                    placeholder="Tu nombre y apellido"
                                    required
                                    class="field"
                                />
                            </label>

                            <label
                                class="grid gap-1.5 text-xs font-medium text-slate-300"
                            >
                                Celular / WhatsApp *
                                <input
                                    v-model="form.telefono_cliente"
                                    type="tel"
                                    placeholder="Ej. 70012345"
                                    required
                                    class="field"
                                />
                                <span
                                    class="text-[11px] font-normal text-slate-400"
                                >
                                    Para Bolivia puedes ingresar tu celular de 8
                                    dígitos.
                                </span>
                            </label>
                        </div>

                        <!-- <div
                            class="flex items-start gap-3 rounded-xl border border-secondary-border bg-secondary-surface p-3"
                        >
                            <Checkbox
                                id="whatsapp-opt-in"
                                v-model="form.whatsapp_opt_in"
                                class="mt-0.5"
                            />
                            <label
                                for="whatsapp-opt-in"
                                class="cursor-pointer text-xs leading-relaxed text-slate-300"
                            >
                                Acepto recibir por WhatsApp un recordatorio de
                                esta cita. Este consentimiento es opcional.
                            </label>
                        </div> -->

                        <p
                            v-if="error"
                            class="rounded-xl bg-accent-danger/10 p-3 text-xs text-accent-danger"
                        >
                            {{ error }}
                        </p>

                        <!-- Resumen y confirmación (solo PC) -->
                        <div
                            class="hidden space-y-5 rounded-3xl border border-secondary-border bg-secondary-surface p-6 lg:block"
                        >
                            <div
                                class="flex items-center justify-between border-b border-secondary-border pb-4"
                            >
                                <h3
                                    class="flex items-center gap-2 text-lg font-semibold"
                                >
                                    <Sparkles
                                        class="size-4 text-primary-base"
                                    />
                                    Resumen de tu reserva
                                </h3>
                                <span class="font-mono text-xs text-slate-400"
                                    >~{{ duration }} min</span
                                >
                            </div>

                            <div class="grid grid-cols-3 gap-6 text-sm">
                                <div>
                                    <p
                                        class="flex items-center gap-2 text-xs text-slate-400"
                                    >
                                        <UserRound
                                            class="size-4 text-primary-base"
                                        />
                                        Profesional
                                    </p>
                                    <p class="mt-2 font-medium">
                                        {{ selectedBarbero?.name }}
                                    </p>
                                </div>

                                <div>
                                    <p
                                        class="flex items-center gap-2 text-xs text-slate-400"
                                    >
                                        <Scissors
                                            class="size-4 text-primary-base"
                                        />
                                        Servicios
                                    </p>
                                    <ul class="mt-2 space-y-1">
                                        <li
                                            v-for="s in selectedServiceItems"
                                            :key="s.id"
                                            class="flex justify-between gap-3"
                                        >
                                            <span>{{ s.nombre }}</span>
                                            <span
                                                class="shrink-0 font-mono text-primary-base"
                                            >
                                                {{
                                                    Number(s.precio).toFixed(0)
                                                }}
                                                Bs
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                <div>
                                    <p
                                        class="flex items-center gap-2 text-xs text-slate-400"
                                    >
                                        <CalendarIcon
                                            class="size-4 text-primary-base"
                                        />
                                        Fecha y hora
                                    </p>
                                    <p
                                        class="mt-2 font-medium first-letter:uppercase"
                                    >
                                        {{ formattedDate }}
                                    </p>
                                    <p class="font-bold text-primary-base">
                                        A las {{ selectedHour }} hrs
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex items-center justify-between gap-6 border-t border-secondary-border pt-5"
                            >
                                <div>
                                    <p class="text-xs text-slate-400">
                                        Total estimado
                                    </p>
                                    <p
                                        class="font-mono text-2xl font-bold text-primary-base"
                                    >
                                        {{ total.toFixed(2) }} Bs
                                    </p>
                                </div>

                                <div class="flex flex-col items-end gap-2">
                                    <AppButton
                                        class="justify-center px-10 py-3.5"
                                        :loading="submitting"
                                        :disabled="!canSubmit"
                                        @click="book"
                                    >
                                        Confirmar Reserva
                                        <Check class="size-4" />
                                    </AppButton>
                                    <p
                                        v-if="!canSubmit"
                                        class="text-xs text-slate-400"
                                    >
                                        Completa tu nombre y celular para
                                        confirmar.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>

        <!-- Barra Flotante Inferior Exclusiva para Celular -->
        <div
            v-if="!booked && (selectedBarbero || selectedServices.length)"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-secondary-border bg-secondary-surface/95 px-4 py-3 shadow-2xl backdrop-blur-lg lg:hidden"
        >
            <div
                class="mx-auto flex max-w-lg items-center justify-between gap-3"
            >
                <div class="min-w-0">
                    <p class="truncate text-[11px] text-slate-400">
                        {{ selectedBarbero?.name ?? 'Elige barbero' }}
                        <span v-if="selectedHour">
                            · {{ selectedHour }} hrs</span
                        >
                    </p>
                    <p class="font-mono text-base font-bold text-primary-base">
                        {{ total.toFixed(2) }} Bs
                        <span
                            v-if="duration"
                            class="text-xs font-normal text-slate-400"
                        >
                            ({{ duration }}m)
                        </span>
                    </p>
                </div>

                <AppButton
                    v-if="selectedHour"
                    class="shrink-0 px-5 py-2.5 text-xs font-bold"
                    :loading="submitting"
                    :disabled="!canSubmit"
                    @click="book"
                >
                    Confirmar <Check class="size-4" />
                </AppButton>
                <button
                    v-else-if="selectedServices.length"
                    type="button"
                    @click="goToAgenda"
                    class="shrink-0 rounded-xl bg-primary-base px-4 py-2.5 text-xs font-bold text-black"
                >
                    Elegir Hora ↓
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.field {
    width: 100%;
    border: 1px solid var(--color-secondary-border);
    border-radius: 0.75rem;
    background: var(--color-secondary-surface);
    padding: 0.75rem 1rem;
    color: white;
    font-size: 0.875rem;
    outline: none;
}
.field:focus {
    border-color: var(--color-primary-base);
}
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
