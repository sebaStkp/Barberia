<script setup lang="ts">
import ReportMetricCard from '@/components/Reportes/ReportMetricCard.vue';
import { formatBs } from '@/lib/dashboard';
import type { ReportData } from '@/types/reports';

defineProps<{
    summary: ReportData['summary'];
}>();

function formatPercent(value: number | null): string {
    return value === null ? '—' : `${value}%`;
}
</script>

<template>
    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <ReportMetricCard
            label="Ingresos atendidos"
            :value="formatBs(summary.revenue.actual)"
            :note="`Proyección confirmada: ${formatBs(summary.revenue.projected)}`"
            :change-percent="summary.revenue.change_percent"
        />
        <ReportMetricCard
            label="Ticket promedio"
            :value="
                summary.average_ticket.value === null
                    ? '—'
                    : formatBs(summary.average_ticket.value)
            "
            note="Por cita completada"
            :change-percent="summary.average_ticket.change_percent"
        />
        <ReportMetricCard
            label="Tasa de asistencia"
            :value="formatPercent(summary.attendance.rate)"
            :note="`Cancelación ${formatPercent(summary.attendance.cancellation_rate)} · No asistió ${formatPercent(summary.attendance.no_show_rate)}`"
            :change-percent="summary.attendance.change_percent"
        />
        <ReportMetricCard
            label="Retención de clientes"
            :value="formatPercent(summary.retention.rate)"
            :note="`${summary.retention.returning_clients} recurrentes · ${summary.retention.new_clients} nuevos`"
            :change-percent="summary.retention.change_percent"
        />
    </section>
</template>
