<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import {
    Check,
    Clock3,
    Pencil,
    Scissors,
    Search,
    Trash2,
    UserPlus,
} from 'lucide-vue-next';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import InputText from 'primevue/inputtext';
import { computed, reactive, ref } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppModal from '@/components/ui/AppModal.vue';
import DataTablePagination from '@/components/ui/DataTablePagination.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';

interface Servicio {
    id: number;
    nombre: string;
    activo?: boolean;
}
interface Horario {
    dia_semana: number;
    hora_apertura: string;
    hora_cierre: string;
    inicio_almuerzo?: string | null;
    fin_almuerzo?: string | null;
    intervalo_minutos: number;
}
interface Barbero {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'barbero';
    activo?: boolean;
    servicios: Servicio[];
    horarios_atencion: Horario[];
}

const props = defineProps<{ barberos: Barbero[]; servicios: Servicio[] }>();
const barberos = ref<Barbero[]>(
    props.barberos.map((barbero) => ({ ...barbero })),
);
const toast = useToast();
const { confirm } = useConfirm();
const search = ref('');
const page = ref(1);
const pageSize = ref(10);
const modal = ref<'create' | 'edit' | 'schedule' | 'services' | null>(null);
const selected = ref<Barbero | null>(null);
const saving = ref(false);
const form = reactive({
    name: '',
    email: '',
    password: '',
    servicios_ids: [] as number[],
    photo: null as File | null,
});
const days = [
    'Domingo',
    'Lunes',
    'Martes',
    'Miércoles',
    'Jueves',
    'Viernes',
    'Sábado',
];
const weekOrder = [1, 2, 3, 4, 5, 6, 0]; // la semana se muestra desde el lunes
type Dia = Horario & { active: boolean };
const schedule = ref<Dia[]>([]);

function validateDay(d: Dia): string {
    if (!d.active) return '';
    if (!d.hora_apertura || !d.hora_cierre)
        return 'Completa la apertura y el cierre.';
    if (d.hora_apertura >= d.hora_cierre)
        return 'El cierre debe ser después de la apertura.';
    if (!d.inicio_almuerzo && !d.fin_almuerzo) return '';
    if (!d.inicio_almuerzo || !d.fin_almuerzo)
        return 'Completa el inicio y el fin del almuerzo, o deja ambos vacíos.';
    if (d.inicio_almuerzo >= d.fin_almuerzo)
        return 'El almuerzo debe terminar después de empezar.';
    if (d.inicio_almuerzo < d.hora_apertura || d.fin_almuerzo > d.hora_cierre)
        return 'El almuerzo debe estar dentro del horario de atención.';
    return '';
}
const scheduleErrors = computed(() => schedule.value.map(validateDay));
const hasScheduleErrors = computed(() => scheduleErrors.value.some(Boolean));
const activeDays = computed(() => schedule.value.filter((d) => d.active).length);

function copyToActive(source: Dia) {
    const { dia_semana, active, ...hours } = source;
    schedule.value
        .filter((d) => d.active)
        .forEach((d) => Object.assign(d, hours));
}

const filtered = computed(() => {
    const query = search.value.trim().toLowerCase();
    return barberos.value.filter(
        (barbero) =>
            !query ||
            barbero.name.toLowerCase().includes(query) ||
            barbero.email.toLowerCase().includes(query),
    );
});
const visible = computed(() =>
    filtered.value.slice(
        (page.value - 1) * pageSize.value,
        page.value * pageSize.value,
    ),
);
const lastPage = computed(() =>
    Math.max(1, Math.ceil(filtered.value.length / pageSize.value)),
);
const paginationLinks = computed(() =>
    Array.from({ length: lastPage.value }, (_, index) => ({
        url: `?page=${index + 1}`,
        label: String(index + 1),
        active: index + 1 === page.value,
    })),
);
const debouncedSearch = useDebounceFn(() => {
    page.value = 1;
}, 250);

function initials(name: string) {
    return name
        .split(' ')
        .map((part) => part[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
}
function openCreate() {
    Object.assign(form, {
        name: '',
        email: '',
        password: '',
        servicios_ids: props.servicios.map((servicio) => servicio.id),
        photo: null,
    });
    modal.value = 'create';
}
function openSchedule(barbero: Barbero) {
    selected.value = barbero;
    schedule.value = days.map((_, day) => {
        const existing = barbero.horarios_atencion.find(
            (item) => item.dia_semana === day,
        );
        return existing
            ? {
                  ...existing,
                  hora_apertura: existing.hora_apertura.slice(0, 5),
                  hora_cierre: existing.hora_cierre.slice(0, 5),
                  inicio_almuerzo:
                      existing.inicio_almuerzo?.slice(0, 5) ?? null,
                  fin_almuerzo: existing.fin_almuerzo?.slice(0, 5) ?? null,
                  active: true,
              }
            : {
                  dia_semana: day,
                  hora_apertura: '09:00',
                  hora_cierre: '18:00',
                  inicio_almuerzo: '13:00',
                  fin_almuerzo: '14:00',
                  intervalo_minutos: 60,
                  active: false,
              };
    });
    modal.value = 'schedule';
}
function openServices(barbero: Barbero) {
    selected.value = barbero;
    form.servicios_ids = barbero.servicios.map((service) => service.id);
    modal.value = 'services';
}
function openEdit(barbero: Barbero) {
    selected.value = barbero;
    Object.assign(form, {
        name: barbero.name,
        email: barbero.email,
        password: '',
        servicios_ids: [],
    });
    modal.value = 'edit';
}
function errorMessage(error: unknown) {
    return error instanceof Error
        ? error.message
        : 'No se pudo completar la operación.';
}
async function request(
    url: string,
    body: unknown,
    method: 'POST' | 'PUT' | 'PATCH' = 'POST',
) {
    const isFormData = body instanceof FormData;
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': decodeURIComponent(
                document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
            ),
        },
        body: isFormData ? (body as FormData) : JSON.stringify(body),
    });
    if (!response.ok) {
        const data = (await response.json().catch(() => null)) as {
            message?: string;
        } | null;
        throw new Error(data?.message ?? 'La solicitud fue rechazada.');
    }
    return response.json() as Promise<Record<string, unknown>>;
}
async function createBarbero() {
    saving.value = true;
    try {
        const body = new FormData();
        body.append('name', form.name);
        body.append('email', form.email);
        body.append('password', form.password);
        form.servicios_ids.forEach((id) =>
            body.append('servicios_ids[]', String(id)),
        );
        if (form.photo) body.append('photo', form.photo);
        const data = await request('/admin/barberos', body);
        if (data.barbero) barberos.value.unshift(data.barbero as Barbero);
        toast.success('Barbero creado correctamente.');
        modal.value = null;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
async function updateBarbero() {
    if (!selected.value) return;
    saving.value = true;
    try {
        const body = new FormData();
        body.append('_method', 'PUT');
        body.append('name', form.name);
        body.append('email', form.email);
        if (form.photo) body.append('photo', form.photo);
        const data = await request(
            `/admin/barberos/${selected.value.id}`,
            body,
        );
        Object.assign(selected.value, data.barbero as Barbero);
        toast.success('Datos actualizados correctamente.');
        modal.value = null;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
async function saveSchedule() {
    if (hasScheduleErrors.value) return;
    saving.value = true;
    try {
        const horarios = schedule.value
            .filter((item) => item.active)
            .map(({ active, ...item }) => ({
                ...item,
                inicio_almuerzo: item.inicio_almuerzo || null,
                fin_almuerzo: item.fin_almuerzo || null,
            }));
        await request(`/admin/barberos/${selected.value?.id}/horarios`, {
            horarios,
        });
        if (selected.value) selected.value.horarios_atencion = horarios;
        toast.success('Horarios actualizados correctamente.');
        modal.value = null;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
async function saveServices() {
    saving.value = true;
    try {
        const data = await request(
            `/admin/barberos/${selected.value?.id}/servicios`,
            { servicios_ids: form.servicios_ids },
        );
        if (selected.value && data.servicios)
            selected.value.servicios = data.servicios as Servicio[];
        toast.success('Servicios asociados actualizados.');
        modal.value = null;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
async function deactivate(barbero: Barbero) {
    if (!(await confirm(`Se desactivará a ${barbero.name}.`))) return;
    saving.value = true;
    try {
        const data = await request(
            `/admin/barberos/${barbero.id}/desactivar`,
            {},
            'PATCH',
        );
        Object.assign(barbero, data.barbero as Barbero);
        toast.success('Barbero desactivado correctamente.');
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Head title="Gestión de barberos" />
    <div class="min-h-full bg-secondary-base p-4 text-slate-100 sm:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header
                class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
            >
                <div>
                    <p class="mb-2 text-sm font-medium text-primary-base">
                        Administración
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight">
                        Gestión de barberos
                    </h1>
                    <p class="mt-2 text-slate-400">
                        Administra tu equipo, servicios y jornadas de atención.
                    </p>
                </div>
                <AppButton size="lg" @click="openCreate"
                    ><template #icon><UserPlus class="size-5" /></template>Nuevo
                    barbero</AppButton
                >
            </header>

            <section
                class="overflow-hidden rounded-2xl border border-secondary-border bg-secondary-base shadow-xl"
            >
                <div
                    class="flex flex-col gap-3 border-b border-secondary-border p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="relative w-full max-w-md">
                        <Search
                            class="absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <InputText
                            v-model="search"
                            type="search"
                            placeholder="Buscar por nombre o correo..."
                            class="w-full rounded-lg border border-border bg-card py-2 pr-3 pl-9 text-sm text-foreground outline-none focus:border-primary"
                            @input="debouncedSearch"
                        />
                    </div>
                    <span class="text-sm text-muted-foreground"
                        >{{ filtered.length }} barberos</span
                    >
                </div>
                <DataTable
                    :value="visible"
                    data-key="id"
                    scrollable
                    :pt="{
                        table: { class: 'min-w-[800px] w-full' },
                        thead: { class: 'bg-secondary' },
                        headerRow: {
                            class: 'text-left text-xs uppercase tracking-wider text-muted-foreground',
                        },
                        bodyRow: {
                            class: 'border-t border-border transition-colors hover:bg-secondary/60',
                        },
                    }"
                >
                    <Column
                        header="Barbero"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: barbero }">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex size-10 items-center justify-center rounded-full bg-primary/15 font-semibold text-primary"
                                    >{{ initials(barbero.name) }}</span
                                >
                                <div>
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <p class="font-medium text-foreground">
                                            {{ barbero.name }}
                                        </p>
                                        <AppBadge
                                            v-if="barbero.role === 'admin'"
                                            variant="warning"
                                            >Admin</AppBadge
                                        >
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{ barbero.email }}
                                    </p>
                                </div>
                            </div>
                        </template>
                    </Column>
                    <Column
                        header="Servicios asignados"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: barbero }">
                            <div class="flex max-w-xs flex-wrap gap-1.5">
                                <AppBadge
                                    v-for="servicio in barbero.servicios"
                                    :key="servicio.id"
                                    variant="info"
                                    >{{ servicio.nombre }}</AppBadge
                                >
                                <span
                                    v-if="!barbero.servicios.length"
                                    class="text-muted-foreground"
                                    >Sin asignar</span
                                >
                            </div>
                        </template>
                    </Column>
                    <Column
                        header="Jornada"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: barbero }">
                            <AppBadge
                                :variant="
                                    barbero.horarios_atencion.length
                                        ? 'success'
                                        : 'warning'
                                "
                                >{{
                                    barbero.horarios_atencion.length
                                        ? `${barbero.horarios_atencion.length} días activos`
                                        : 'Sin configurar'
                                }}</AppBadge
                            >
                        </template>
                    </Column>
                    <Column
                        header="Acciones"
                        header-class="text-right"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: barbero }">
                            <div class="flex justify-end gap-1">
                                <Button
                                    title="Configurar horarios"
                                    aria-label="Configurar horarios"
                                    severity="secondary"
                                    class="rounded-md p-2"
                                    @click="openSchedule(barbero)"
                                    ><Clock3 class="size-4"
                                /></Button>
                                <Button
                                    title="Asignar servicios"
                                    aria-label="Asignar servicios"
                                    severity="success"
                                    class="rounded-md p-2"
                                    @click="openServices(barbero)"
                                    ><Scissors class="size-4"
                                /></Button>
                                <Button
                                    title="Editar"
                                    aria-label="Editar"
                                    severity="warn"
                                    class="rounded-md p-2"
                                    @click="openEdit(barbero)"
                                    ><Pencil class="size-4"
                                /></Button>
                                <Button
                                    title="Desactivar"
                                    aria-label="Desactivar"
                                    severity="danger"
                                    class="rounded-md p-2"
                                    @click="deactivate(barbero)"
                                    ><Trash2 class="size-4"
                                /></Button>
                            </div>
                        </template>
                    </Column>
                    <template #empty>
                        <div
                            class="px-6 py-12 text-center text-muted-foreground"
                        >
                            No se encontraron barberos.
                        </div>
                    </template>
                </DataTable>
                <DataTablePagination
                    :current-page="page"
                    :last-page="lastPage"
                    :links="paginationLinks"
                    :page-size="pageSize"
                    :total="filtered.length"
                    @page="page = $event"
                    @update:page-size="
                        pageSize = $event;
                        page = 1;
                    "
                />
            </section>
        </div>
    </div>

    <AppModal
        :open="modal === 'create'"
        title="Registrar barbero"
        @close="modal = null"
    >
        <form class="space-y-4" @submit.prevent="createBarbero">
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="space-y-1 text-sm text-slate-300"
                    >Nombre<input
                        v-model="form.name"
                        required
                        class="field" /></label
                ><label class="space-y-1 text-sm text-slate-300"
                    >Correo<input
                        v-model="form.email"
                        type="email"
                        required
                        class="field"
                /></label>
            </div>
            <label class="block space-y-1 text-sm text-slate-300"
                >Contraseña<input
                    v-model="form.password"
                    type="password"
                    minlength="8"
                    required
                    class="field" /></label
            ><label class="block space-y-1 text-sm text-slate-300"
                >Foto del barbero<input
                    type="file"
                    accept="image/*"
                    class="field"
                    @change="
                        form.photo =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
            /></label>
            <div>
                <p class="mb-2 text-sm text-slate-300">Servicios disponibles</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="servicio in servicios"
                        :key="servicio.id"
                        class="flex items-center gap-2 rounded-lg border border-secondary-border p-3 text-sm"
                        ><input
                            v-model="form.servicios_ids"
                            type="checkbox"
                            :value="servicio.id"
                            class="accent-primary-base"
                        />{{ servicio.nombre }}</label
                    >
                </div>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <AppButton variant="secondary" @click="modal = null"
                    >Cancelar</AppButton
                ><AppButton type="submit" :loading="saving"
                    >Guardar barbero</AppButton
                >
            </div>
        </form>
    </AppModal>
    <AppModal
        :open="modal === 'edit'"
        title="Editar datos del barbero"
        @close="modal = null"
    >
        <form class="space-y-4" @submit.prevent="updateBarbero">
            <label class="block space-y-1 text-sm text-slate-300"
                >Nombre<input v-model="form.name" required class="field"
            /></label>
            <label class="block space-y-1 text-sm text-slate-300"
                >Correo<input
                    v-model="form.email"
                    type="email"
                    required
                    class="field" /></label
            ><label class="block space-y-1 text-sm text-slate-300"
                >Foto del barbero<input
                    type="file"
                    accept="image/*"
                    class="field"
                    @change="
                        form.photo =
                            ($event.target as HTMLInputElement).files?.[0] ??
                            null
                    "
            /></label>
            <div class="flex justify-end gap-3 pt-2">
                <AppButton variant="secondary" @click="modal = null"
                    >Cancelar</AppButton
                ><AppButton type="submit" :loading="saving"
                    >Guardar cambios</AppButton
                >
            </div>
        </form>
    </AppModal>

    <AppModal
        :open="modal === 'schedule'"
        title="Configurar horarios"
        @close="modal = null"
    >
        <form class="space-y-3" @submit.prevent="saveSchedule">
            <p class="text-sm text-slate-400">
                {{ selected?.name }} · Durante el almuerzo no se ofrecen turnos.
            </p>

            <section
                v-for="i in weekOrder"
                :key="i"
                class="rounded-xl border border-secondary-border p-4"
                :class="{ 'bg-secondary-surface/40': schedule[i]?.active }"
            >
                <template v-if="schedule[i]">
                    <label class="flex cursor-pointer items-center justify-between gap-3">
                        <span class="font-semibold">{{ days[i] }}</span>
                        <span class="flex items-center gap-2 text-xs text-slate-400">
                            {{ schedule[i].active ? 'Abierto' : 'Cerrado' }}
                            <input
                                v-model="schedule[i].active"
                                type="checkbox"
                                role="switch"
                                class="peer sr-only"
                            />
                            <span
                                class="relative h-6 w-11 rounded-full bg-slate-600 transition peer-checked:bg-primary-base peer-focus-visible:ring-2 peer-focus-visible:ring-white after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"
                            />
                        </span>
                    </label>

                    <div
                        v-if="schedule[i].active"
                        class="mt-4 space-y-4 border-t border-secondary-border pt-4"
                    >
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-4">
                            <fieldset>
                                <legend class="mb-1.5 text-xs font-medium text-slate-300">Atención</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="text-[11px] text-slate-400">
                                        Apertura
                                        <input v-model="schedule[i].hora_apertura" type="time" class="field mt-1" />
                                    </label>
                                    <label class="text-[11px] text-slate-400">
                                        Cierre
                                        <input v-model="schedule[i].hora_cierre" type="time" class="field mt-1" />
                                    </label>
                                </div>
                            </fieldset>
                            <fieldset>
                                <legend class="mb-1.5 text-xs font-medium text-slate-300">Almuerzo (sin turnos)</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="text-[11px] text-slate-400">
                                        Inicio
                                        <input v-model="schedule[i].inicio_almuerzo" type="time" class="field mt-1" />
                                    </label>
                                    <label class="text-[11px] text-slate-400">
                                        Fin
                                        <input v-model="schedule[i].fin_almuerzo" type="time" class="field mt-1" />
                                    </label>
                                </div>
                            </fieldset>
                        </div>

                        <fieldset>
                            <legend class="text-xs font-medium text-slate-300">Ofrecer horas de inicio cada</legend>
                            <p class="mb-2 text-[11px] text-slate-400">
                                La duración de cada cita depende de los servicios elegidos.
                            </p>
                            <div class="grid grid-cols-4 gap-2">
                                <button
                                    v-for="min in [15, 30, 45, 60]"
                                    :key="min"
                                    type="button"
                                    :aria-pressed="schedule[i].intervalo_minutos === min"
                                    class="rounded-lg border py-2 text-xs font-semibold transition"
                                    :class="
                                        schedule[i].intervalo_minutos === min
                                            ? 'border-primary-base bg-primary-base text-black'
                                            : 'border-secondary-border text-slate-300'
                                    "
                                    @click="schedule[i].intervalo_minutos = min"
                                >
                                    {{ min }} min
                                </button>
                            </div>
                        </fieldset>

                        <p v-if="scheduleErrors[i]" role="alert" class="text-xs text-red-400">
                            {{ scheduleErrors[i] }}
                        </p>

                        <button
                            v-if="activeDays > 1"
                            type="button"
                            class="text-xs font-medium text-primary-base hover:underline disabled:opacity-40"
                            :disabled="Boolean(scheduleErrors[i])"
                            @click="copyToActive(schedule[i])"
                        >
                            Copiar este horario a todos los días abiertos
                        </button>
                    </div>
                </template>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3">
                <span class="text-xs text-slate-400">Días abiertos: {{ activeDays }}</span>
                <div class="flex gap-3">
                    <AppButton variant="secondary" @click="modal = null">Cancelar</AppButton>
                    <AppButton type="submit" :loading="saving" :disabled="hasScheduleErrors">
                        Guardar horarios
                    </AppButton>
                </div>
            </div>
        </form>
    </AppModal>

    <AppModal
        :open="modal === 'services'"
        title="Asignar servicios"
        @close="modal = null"
    >
        <div class="space-y-3">
            <label
                v-for="servicio in servicios"
                :key="servicio.id"
                class="flex items-center gap-3 rounded-lg border border-secondary-border p-3"
                ><input
                    v-model="form.servicios_ids"
                    type="checkbox"
                    :value="servicio.id"
                    class="accent-primary-base" /><span>{{
                    servicio.nombre
                }}</span
                ><Check
                    v-if="form.servicios_ids.includes(servicio.id)"
                    class="ml-auto size-4 text-green-400"
            /></label>
            <div class="flex justify-end gap-3 pt-3">
                <AppButton variant="secondary" @click="modal = null"
                    >Cancelar</AppButton
                ><AppButton :loading="saving" @click="saveServices"
                    >Guardar asignación</AppButton
                >
            </div>
        </div>
    </AppModal>
</template>

<style scoped>
.field {
    width: 100%;
    border: 1px solid var(--color-secondary-border);
    border-radius: 0.5rem;
    background: var(--color-secondary-surface);
    padding: 0.5rem 0.75rem;
    color: white;
    color-scheme: dark;
    min-width: 0;
    outline: none;
}
.field:focus {
    border-color: var(--color-primary-base);
}
</style>