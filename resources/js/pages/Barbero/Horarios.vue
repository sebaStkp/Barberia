<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppButton from '@/components/ui/AppButton.vue';

interface Horario {
    dia_semana: number;
    hora_apertura: string;
    hora_cierre: string;
    inicio_almuerzo?: string;
    fin_almuerzo?: string;
    intervalo_minutos: number;
}

const props = defineProps<{ horarios: Horario[] }>();
const days = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
const weekOrder = [1, 2, 3, 4, 5, 6, 0]; // la semana se muestra desde el lunes

const schedule = ref(
    days.map((_, day) => {
        const existing = props.horarios.find((item) => item.dia_semana === day);
        return {
            dia_semana: day,
            activo: Boolean(existing),
            hora_apertura: existing?.hora_apertura?.slice(0, 5) || '09:00',
            hora_cierre: existing?.hora_cierre?.slice(0, 5) || '18:00',
            inicio_almuerzo: existing?.inicio_almuerzo?.slice(0, 5) || '13:00',
            fin_almuerzo: existing?.fin_almuerzo?.slice(0, 5) || '14:00',
            intervalo_minutos: existing?.intervalo_minutos || 60,
        };
    }),
);

type Dia = (typeof schedule.value)[number];

function validate(d: Dia): string {
    if (!d.activo) return '';
    if (!d.hora_apertura || !d.hora_cierre || !d.inicio_almuerzo || !d.fin_almuerzo) return 'Completa todas las horas.';
    if (d.hora_apertura >= d.hora_cierre) return 'El cierre debe ser después de la apertura.';
    if (d.inicio_almuerzo >= d.fin_almuerzo) return 'El almuerzo debe terminar después de empezar.';
    if (d.inicio_almuerzo < d.hora_apertura || d.fin_almuerzo > d.hora_cierre) return 'El almuerzo debe estar dentro del horario de atención.';
    return '';
}

const errors = computed(() => schedule.value.map(validate));
const hasErrors = computed(() => errors.value.some(Boolean));
const activeCount = computed(() => schedule.value.filter((d) => d.activo).length);

const saving = ref(false);
const message = ref<{ ok: boolean; text: string } | null>(null);

watch(schedule, () => (message.value = null), { deep: true });

function copyToActive(source: Dia) {
    const { dia_semana, activo, ...hours } = source;
    schedule.value.filter((d) => d.activo).forEach((d) => Object.assign(d, hours));
}

async function save() {
    if (hasErrors.value) return;
    saving.value = true;
    message.value = null;
    const horarios = schedule.value.filter((item) => item.activo).map(({ activo, ...item }) => item);

    try {
        const response = await fetch('/barbero/horarios', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ horarios }),
        });
        if (response.ok) {
            message.value = { ok: true, text: 'Horario guardado.' };
        } else {
            const data = await response.json().catch(() => ({}));
            message.value = { ok: false, text: data.message ?? data.mensaje ?? 'No se pudo guardar el horario.' };
        }
    } catch {
        message.value = { ok: false, text: 'Error de conexión al guardar.' };
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Head title="Mi horario" />
    <div class="mx-auto w-full max-w-4xl space-y-5 p-4 sm:p-6">
        <div>
            <h1 class="text-2xl font-semibold">Mi horario de atención</h1>
            <p class="text-sm text-muted-foreground">
                Activa los días que trabajas. Durante el almuerzo no se ofrecen turnos.
            </p>
        </div>

        <div class="space-y-3">
            <section
                v-for="i in weekOrder"
                :key="i"
                class="rounded-2xl border p-4 transition"
                :class="schedule[i].activo ? 'border-secondary-border bg-secondary-surface' : 'border-secondary-border/60'"
            >
                <label class="flex cursor-pointer items-center justify-between gap-3">
                    <span class="font-semibold">{{ days[i] }}</span>
                    <span class="flex items-center gap-2 text-xs text-slate-400">
                        {{ schedule[i].activo ? 'Abierto' : 'Cerrado' }}
                        <input v-model="schedule[i].activo" type="checkbox" role="switch" class="peer sr-only" />
                        <span
                            class="relative h-6 w-11 rounded-full bg-slate-600 transition after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:transition peer-checked:bg-primary-base peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-white"
                        />
                    </span>
                </label>

                <div v-if="schedule[i].activo" class="mt-4 space-y-4 border-t border-secondary-border pt-4">
                    <div class="grid gap-4 grid-cols-[repeat(auto-fit,minmax(14rem,1fr))]">
                        <fieldset>
                            <legend class="mb-1.5 text-xs font-medium text-slate-300">Atención</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="text-[11px] text-slate-400">
                                    Apertura
                                    <input v-model="schedule[i].hora_apertura" type="time" class="field" />
                                </label>
                                <label class="text-[11px] text-slate-400">
                                    Cierre
                                    <input v-model="schedule[i].hora_cierre" type="time" class="field" />
                                </label>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="mb-1.5 text-xs font-medium text-slate-300">Almuerzo (sin turnos)</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="text-[11px] text-slate-400">
                                    Inicio
                                    <input v-model="schedule[i].inicio_almuerzo" type="time" class="field" />
                                </label>
                                <label class="text-[11px] text-slate-400">
                                    Fin
                                    <input v-model="schedule[i].fin_almuerzo" type="time" class="field" />
                                </label>
                            </div>
                        </fieldset>
                    </div>

                    <fieldset>
                        <legend class="text-xs font-medium text-slate-300">Ofrecer horas de inicio cada</legend>
                        <p class="mb-2 text-[11px] text-slate-400">La duración de cada cita depende de los servicios elegidos.</p>
                        <div class="grid grid-cols-4 gap-2">
                            <button
                                v-for="min in [15, 30, 45, 60]"
                                :key="min"
                                type="button"
                                :aria-pressed="schedule[i].intervalo_minutos === min"
                                @click="schedule[i].intervalo_minutos = min"
                                class="rounded-xl border py-2 text-xs font-semibold transition"
                                :class="schedule[i].intervalo_minutos === min ? 'border-primary-base bg-primary-base text-black' : 'border-secondary-border text-slate-300'"
                            >
                                {{ min }} min
                            </button>
                        </div>
                    </fieldset>

                    <p v-if="errors[i]" class="text-xs text-accent-danger">{{ errors[i] }}</p>

                    <button
                        v-if="activeCount > 1"
                        type="button"
                        :disabled="Boolean(errors[i])"
                        @click="copyToActive(schedule[i])"
                        class="text-xs font-medium text-primary-base hover:underline disabled:opacity-40"
                    >
                        Copiar este horario a todos los días abiertos
                    </button>
                </div>
            </section>
        </div>

        <div class="sticky bottom-0 space-y-2 border-t border-secondary-border bg-secondary-base py-3">
            <p
                v-if="message"
                role="status"
                class="text-xs"
                :class="message.ok ? 'text-accent-success' : 'text-accent-danger'"
            >
                {{ message.text }}
            </p>
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs text-slate-400">Días abiertos: {{ activeCount }}</span>
                <AppButton :loading="saving" :disabled="hasErrors" @click="save">Guardar horario</AppButton>
            </div>
        </div>
    </div>
</template>

<style scoped>
.field {
    display: block;
    width: 100%;
    min-width: 0;
    margin-top: 0.25rem;
    border: 1px solid var(--color-secondary-border);
    border-radius: 0.75rem;
    background: var(--color-secondary-base);
    padding: 0.6rem 0.75rem;
    color: white;
    color-scheme: dark;
    font-size: 0.875rem;
    outline: none;
}
.field:focus {
    border-color: var(--color-primary-base);
}
</style>