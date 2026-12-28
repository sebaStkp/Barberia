<script setup lang="ts">
import { Head, router, usePoll } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import { Search } from "lucide-vue-next";
import Button from "primevue/button";
import Column from "primevue/column";
import DataTable from "primevue/datatable";
import DatePicker from "primevue/datepicker";
import InputText from "primevue/inputtext";
import Select from "primevue/select";
import Tag from "primevue/tag";
import AppointmentReminderButton from "@/components/Citas/AppointmentReminderButton.vue";
import AdminScopeToggle from "@/components/ui/AdminScopeToggle.vue";
import DataTablePagination from "@/components/ui/DataTablePagination.vue";
import { useToast } from "@/composables/useToast";
import { index } from "@/actions/App/Http/Controllers/CitaController";

import IconField from "primevue/iconfield";
import InputIcon from "primevue/inputicon";

interface Cita {
    id: number;
    fecha_cita: string;
    hora_inicio: string;
    hora_fin: string;
    estado: string;
    precio_total: string;
    cliente?: {
        nombre: string;
        telefono: string;
        whatsapp_phone: string | null;
    };
    barbero?: { name: string };
    detalles?: { servicio?: { nombre: string } }[];
}

const props = defineProps<{
    citas: { data: Cita[] };
    role: string;
    scope: "all" | "mine";
    fecha?: string;
}>();
usePoll(60000, { only: ["citas"] }, { keepAlive: true });
const toast = useToast();
const loading = ref<number | null>(null);
const search = ref("");
const dateFilter = ref<Date | null>(
    props.fecha ? parseLocalDate(props.fecha) : null,
);
const page = ref(1);
const pageSize = ref(10);
const statusOptions = [
    { label: "Confirmada", value: "confirmada" },
    { label: "Completada", value: "completada" },
    { label: "Cancelada", value: "cancelada" },
    { label: "No asistió", value: "no_asistio" },
];

const filtered = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.citas.data.filter((cita) => {
        if (!query) return true;

        const services = cita.detalles
            ?.map((detalle) => detalle.servicio?.nombre)
            .join(" ")
            .toLowerCase();

        return [
            cita.cliente?.nombre,
            cita.cliente?.telefono,
            cita.barbero?.name,
            services,
            statusLabel(cita.estado),
        ]
            .filter(Boolean)
            .some((value) => value?.toLowerCase().includes(query));
    });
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
const scopeActionLabel = computed(() =>
    props.scope === "all" ? "Ver mis citas" : "Ver todas las citas",
);

function parseLocalDate(value: string): Date | null {
    const [year, month, day] = value.slice(0, 10).split("-").map(Number);

    return year && month && day ? new Date(year, month - 1, day) : null;
}

function formatLocalDate(value: Date | null): string | undefined {
    if (!value) return undefined;

    const year = value.getFullYear();
    const month = String(value.getMonth() + 1).padStart(2, "0");
    const day = String(value.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
}

function updateSearch() {
    page.value = 1;
}

function updateDateFilter() {
    page.value = 1;
    router.get(
        index.url(),
        {
            fecha: formatLocalDate(dateFilter.value),
            scope: props.scope,
        },
        {
            only: ["citas", "scope", "fecha"],
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function toggleScope() {
    const scope = props.scope === "all" ? "mine" : "all";
    page.value = 1;

    router.get(
        index.url(),
        { fecha: formatLocalDate(dateFilter.value), scope },
        {
            only: ["citas", "scope", "fecha"],
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onError: () =>
                toast.error("No se pudo cambiar el filtro de citas."),
        },
    );
}

function clearDateFilter() {
    dateFilter.value = null;
    updateDateFilter();
}

function statusSeverity(estado: string) {
    if (estado === "completada") return "success";
    if (estado === "cancelada" || estado === "no_asistio") return "warn";
    return estado === "confirmada" ? "info" : "secondary";
}

function statusLabel(estado: string) {
    return (
        statusOptions.find((option) => option.value === estado)?.label ?? estado
    );
}

function serviceNames(cita: Cita): string[] {
    return (
        cita.detalles
            ?.map((detail) => detail.servicio?.nombre)
            .filter((name): name is string => Boolean(name)) ?? []
    );
}

function services(cita: Cita): string {
    return serviceNames(cita).join(", ") || "Sin servicios";
}

function errorMessage(error: unknown) {
    return error instanceof Error
        ? error.message
        : "No se pudo actualizar la cita.";
}

async function updateStatus(cita: Cita, estado: string) {
    const previousStatus = cita.estado;
    loading.value = cita.id;

    try {
        const response = await fetch(`/barbero/citas/${cita.id}/estado`, {
            method: "PATCH",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-XSRF-TOKEN": decodeURIComponent(
                    document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? "",
                ),
            },
            body: JSON.stringify({ estado }),
        });

        if (!response.ok) {
            const data = (await response.json().catch(() => null)) as {
                message?: string;
            } | null;
            throw new Error(data?.message ?? "La solicitud fue rechazada.");
        }

        cita.estado = estado;
        toast.success("Estado de la cita actualizado.");
    } catch (error) {
        cita.estado = previousStatus;
        toast.error(errorMessage(error));
    } finally {
        loading.value = null;
    }
}

function formatFechaCita(fechaRaw: string): string {
    if (!fechaRaw) return "";
    // Extrae solo YYYY-MM-DD por si viene con T00:00:00.000000Z
    const cleanDate = fechaRaw.slice(0, 10);
    const [year, month, day] = cleanDate.split("-").map(Number);
    const dateObj = new Date(year, month - 1, day);

    const hoy = new Date();
    const manana = new Date();
    manana.setDate(hoy.getDate() + 1);

    const esMismoDia = (a: Date, b: Date) =>
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate();

    const fechaCorta = new Intl.DateTimeFormat("es-BO", {
        day: "numeric",
        month: "short",
    }).format(dateObj);

    if (esMismoDia(dateObj, hoy)) return `Hoy, ${fechaCorta}`;
    if (esMismoDia(dateObj, manana)) return `Mañana, ${fechaCorta}`;

    return new Intl.DateTimeFormat("es-BO", {
        weekday: "short",
        day: "numeric",
        month: "short",
        year:
            dateObj.getFullYear() !== hoy.getFullYear() ? "numeric" : undefined,
    }).format(dateObj);
}

function formatHora(horaRaw: string): string {
    if (!horaRaw) return "";
    // Corta los segundos: "14:30:00" -> "14:30"
    return horaRaw.slice(0, 5);
}


const logCita = (cita:Cita) => {
    console.log(cita)
}

</script>

<template>
    <Head title="Citas" />
    <div class="min-h-full bg-background p-4 text-foreground sm:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header>
                <p class="mb-2 text-sm font-medium text-primary-base">Agenda</p>
                <h1 class="text-3xl font-semibold tracking-tight">
                    {{
                        role === "admin" && props.scope === "all"
                            ? "Gestión de citas"
                            : "Mis citas"
                    }}
                </h1>
                <p class="mt-2 text-muted-foreground">
                    Consulta horarios, clientes y servicios reservados.
                </p>
            </header>

            <section
                class="overflow-hidden rounded-2xl border border-secondary-border bg-secondary-base shadow-xl"
            >
                <div
                    class="flex flex-col gap-3 border-b border-secondary-border p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex w-full flex-col gap-3 sm:flex-row">
                        <IconField class="w-full max-w-md">
                            <InputIcon>
                                <Search class="size-4 text-muted-foreground" />
                            </InputIcon>
                            <InputText
                                v-model="search"
                                type="search"
                                placeholder="Buscar por cliente, barbero o estado..."
                                class="w-full"
                                @input="updateSearch"
                            />
                        </IconField>
                        <label
                            class="flex items-center gap-2 text-sm text-muted-foreground"
                        >
                            <span class="whitespace-nowrap">Día</span>
                            <DatePicker
                                v-model="dateFilter"
                                date-format="dd/mm/yy"
                                show-button-bar
                                input-class="rounded-lg border-border bg-card text-foreground"
                                class="w-44"
                                @update:model-value="updateDateFilter"
                            />
                            <Button
                                v-if="dateFilter"
                                type="button"
                                label="Ver todos"
                                class="text-xs whitespace-nowrap text-primary-base hover:text-primary-hover"
                                @click="clearDateFilter"
                            />
                        </label>
                        <AdminScopeToggle
                            v-if="role === 'admin'"
                            :label="scopeActionLabel"
                            @toggle="toggleScope"
                        />
                    </div>
                    <span class="text-sm text-muted-foreground">
                        {{ filtered.length }}
                        {{ filtered.length === 1 ? "cita" : "citas" }}
                    </span>
                </div>

                <DataTable
                    :value="visible"
                    data-key="id"
                    scrollable
                    :pt="{
                        table: { class: 'min-w-[980px] w-full' },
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
                        header="Cliente"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: cita }">
                            <p class="font-medium text-foreground">
                                {{ cita.cliente?.nombre || "Sin cliente" }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ cita.cliente?.telefono }}
                            </p>
                        </template>
                    </Column>
                    <Column
                        header="Fecha y hora"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: cita }">
                            <p class="font-medium text-foreground capitalize">
                                {{ formatFechaCita(cita.fecha_cita) }}
                            </p>
                            <p
                                class="mt-0.5 inline-flex items-center gap-1.5 font-mono text-xs text-primary"
                            >
                                {{ formatHora(cita.hora_inicio) }} –
                                {{ formatHora(cita.hora_fin) }} hrs
                            </p>
                        </template>
                    </Column>
                    <Column
                        header="Servicios"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: cita }">
                            <span class="text-muted-foreground">{{
                                services(cita)
                            }}</span>
                        </template>
                    </Column>

                    <Column
                        v-if="role === 'admin'"
                        header="Barbero"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: cita }">
                            <span class="text-gray-200">{{
                                cita.barbero?.name || 'barbero'
                            }}</span>
                        </template>
                    </Column>

                    <Column
                        header="Estado"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: cita }">
                            <Select
                                :model-value="cita.estado"
                                :options="statusOptions"
                                option-label="label"
                                option-value="value"
                                :disabled="loading === cita.id"
                                class="w-44"
                                @update:model-value="updateStatus(cita, $event)"
                            >
                                <template #value="{ value }">
                                    <Tag
                                        :value="statusLabel(value)"
                                        :severity="statusSeverity(value)"
                                    />
                                </template>
                                <template #option="{ option }">
                                    <Tag
                                        :value="option.label"
                                        :severity="statusSeverity(option.value)"
                                    />
                                </template>
                            </Select>
                        </template>
                    </Column>
                    <Column
                        header="Recordatorio"
                        :pt="{
                            headerCell: { class: 'px-6 py-4' },
                            bodyCell: { class: 'px-6 py-4 text-sm' },
                        }"
                    >
                        <template #body="{ data: cita }">
                            <AppointmentReminderButton
                                :client-name="cita.cliente?.nombre || 'cliente'"
                                :whatsapp-phone="
                                    cita.cliente?.whatsapp_phone ?? null
                                "
                                :status="cita.estado"
                                :appointment-date="cita.fecha_cita"
                                :appointment-time="cita.hora_inicio"
                                :services="serviceNames(cita)"
                            />
                        </template>
                    </Column>
                    <template #empty>
                        <div
                            class="px-6 py-12 text-center text-muted-foreground"
                        >
                            No se encontraron citas.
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
</template>
