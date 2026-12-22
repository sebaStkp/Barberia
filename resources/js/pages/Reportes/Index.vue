<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Printer, Sheet } from 'lucide-vue-next';
import BarberPerformance from '@/components/Reportes/BarberPerformance.vue';
import DemandHeatmap from '@/components/Reportes/DemandHeatmap.vue';
import FrequentClients from '@/components/Reportes/FrequentClients.vue';
import ReportFilters from '@/components/Reportes/ReportFilters.vue';
import ReportSummary from '@/components/Reportes/ReportSummary.vue';
import RevenueTrend from '@/components/Reportes/RevenueTrend.vue';
import ServicePerformance from '@/components/Reportes/ServicePerformance.vue';
import { csv, index as reportIndex, print } from '@/routes/admin/reportes';
import type {
    ReportData,
    ReportFilterOption,
    ReportFilters as ReportFilterValues,
} from '@/types/reports';

const props = defineProps<{
    report: ReportData;
    barbers: ReportFilterOption[];
    services: ReportFilterOption[];
}>();

function applyFilters(filters: ReportFilterValues): void {
    router.get(
        reportIndex({
            query: {
                period: filters.period,
                start_date:
                    filters.period === 'custom'
                        ? filters.start_date
                        : undefined,
                end_date:
                    filters.period === 'custom' ? filters.end_date : undefined,
                barbero_id: filters.barbero_id ?? undefined,
                servicio_id: filters.servicio_id ?? undefined,
            },
        }).url,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

function exportQuery() {
    return {
        query: {
            period: props.report.filters.period,
            start_date:
                props.report.filters.period === 'custom'
                    ? props.report.filters.start_date
                    : undefined,
            end_date:
                props.report.filters.period === 'custom'
                    ? props.report.filters.end_date
                    : undefined,
            barbero_id: props.report.filters.barbero_id ?? undefined,
            servicio_id: props.report.filters.servicio_id ?? undefined,
        },
    };
}
</script>

<template>
    <Head title="Reportes" />

    <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
        <header
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <p class="text-sm font-medium text-primary">Administración</p>
                <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">
                    Reportes
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{ report.period_label }} ·
                    {{ report.filters.start_date }} a
                    {{ report.filters.end_date }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    :href="csv(exportQuery()).url"
                    class="inline-flex items-center gap-2 rounded-lg border border-border px-4 py-2 text-sm font-medium hover:bg-card"
                >
                    <Sheet class="size-4" />
                    Descargar CSV / Excel
                </a>
                <a
                    :href="print(exportQuery()).url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
                >
                    <Printer class="size-4" />
                    Imprimir / Guardar PDF
                </a>
            </div>
        </header>

        <p
            class="rounded-xl border border-border bg-card px-4 py-3 text-sm text-muted-foreground"
        >
            Los ingresos atendidos se calculan con citas completadas
        </p>

        <ReportFilters
            :filters="report.filters"
            :barbers="barbers"
            :services="services"
            @apply="applyFilters"
        />

        <ReportSummary :summary="report.summary" />

        <RevenueTrend
            :grouping="report.trend.grouping"
            :points="report.trend.points"
        />

        <div class="grid gap-4 xl:grid-cols-2">
            <ServicePerformance :services="report.services" />
            <BarberPerformance :barbers="report.barbers" />
        </div>

        <DemandHeatmap :demand="report.demand" />

        <FrequentClients :clients="report.top_clients" />
    </main>
</template>
