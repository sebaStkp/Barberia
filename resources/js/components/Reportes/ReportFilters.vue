<script setup lang="ts">
import { ref, watch } from 'vue';
import { SlidersHorizontal } from 'lucide-vue-next';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import Select from 'primevue/select';
import type {
    ReportFilterOption,
    ReportFilters as ReportFilterValues,
    ReportPeriod,
} from '@/types/reports';

const props = defineProps<{
    filters: ReportFilterValues;
    barbers: ReportFilterOption[];
    services: ReportFilterOption[];
}>();

const emit = defineEmits<{
    apply: [filters: ReportFilterValues];
}>();

const period = ref<ReportPeriod>(props.filters.period);
const startDate = ref(parseDate(props.filters.start_date));
const endDate = ref(parseDate(props.filters.end_date));
const barberId = ref<number | null>(props.filters.barbero_id);
const serviceId = ref<number | null>(props.filters.servicio_id);
const dateError = ref('');

const periodOptions: { label: string; value: ReportPeriod }[] = [
    { label: 'Hoy', value: 'today' },
    { label: 'Esta semana', value: 'this_week' },
    { label: 'Este mes', value: 'this_month' },
    { label: 'Mes pasado', value: 'last_month' },
    { label: 'Últimos 3 meses', value: 'last_3_months' },
    { label: 'Rango personalizado', value: 'custom' },
];

const barberOptions = [
    { id: null, name: 'Todos los barberos' },
    ...props.barbers,
];
const serviceOptions = [
    { id: null, name: 'Todos los servicios' },
    ...props.services,
];

watch(
    () => props.filters,
    (filters) => {
        period.value = filters.period;
        startDate.value = parseDate(filters.start_date);
        endDate.value = parseDate(filters.end_date);
        barberId.value = filters.barbero_id;
        serviceId.value = filters.servicio_id;
        dateError.value = '';
    },
    { deep: true },
);

function parseDate(value: string): Date | null {
    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return year && month && day ? new Date(year, month - 1, day) : null;
}

function formatLocalDate(value: Date | null): string {
    if (!value) {
        return '';
    }

    const year = value.getFullYear();
    const month = String(value.getMonth() + 1).padStart(2, '0');
    const day = String(value.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function applyFilters(): void {
    if (period.value === 'custom') {
        if (!startDate.value || !endDate.value) {
            dateError.value =
                'Selecciona la fecha de inicio y la fecha de fin.';

            return;
        }

        if (startDate.value > endDate.value) {
            dateError.value =
                'La fecha de inicio debe ser anterior a la fecha de fin.';

            return;
        }
    }

    dateError.value = '';
    emit('apply', {
        period: period.value,
        start_date: formatLocalDate(startDate.value),
        end_date: formatLocalDate(endDate.value),
        barbero_id: barberId.value,
        servicio_id: serviceId.value,
    });
}
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <form
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <label for="report-period" class="text-sm font-medium">
                    Periodo
                </label>
                <Select
                    input-id="report-period"
                    v-model="period"
                    :options="periodOptions"
                    option-label="label"
                    option-value="value"
                    fluid
                    aria-label="Seleccionar periodo del reporte"
                />
            </div>

            <div class="grid gap-2">
                <label for="report-barber" class="text-sm font-medium">
                    Barbero
                </label>
                <Select
                    input-id="report-barber"
                    v-model="barberId"
                    :options="barberOptions"
                    option-label="name"
                    option-value="id"
                    fluid
                    aria-label="Filtrar por barbero"
                />
            </div>

            <div class="grid gap-2">
                <label for="report-service" class="text-sm font-medium">
                    Servicio
                </label>
                <Select
                    input-id="report-service"
                    v-model="serviceId"
                    :options="serviceOptions"
                    option-label="name"
                    option-value="id"
                    fluid
                    aria-label="Filtrar por servicio"
                />
            </div>

            <template v-if="period === 'custom'">
                <div class="grid gap-2">
                    <label for="report-start-date" class="text-sm font-medium">
                        Desde
                    </label>
                    <DatePicker
                        input-id="report-start-date"
                        v-model="startDate"
                        date-format="dd/mm/yy"
                        show-icon
                        show-button-bar
                        :manual-input="false"
                        fluid
                        aria-label="Fecha inicial del rango personalizado"
                        :invalid="Boolean(dateError)"
                    />
                </div>
                <div class="grid gap-2">
                    <label for="report-end-date" class="text-sm font-medium">
                        Hasta
                    </label>
                    <DatePicker
                        input-id="report-end-date"
                        v-model="endDate"
                        date-format="dd/mm/yy"
                        show-icon
                        show-button-bar
                        :manual-input="false"
                        fluid
                        aria-label="Fecha final del rango personalizado"
                        :invalid="Boolean(dateError)"
                    />
                </div>
            </template>

            <div class="flex items-end">
                <Button type="submit" class="w-full">
                    <SlidersHorizontal class="size-4" />
                    Aplicar filtros
                </Button>
            </div>
        </form>

        <p v-if="dateError" class="mt-3 text-sm text-destructive" role="alert">
            {{ dateError }}
        </p>
    </section>
</template>
