<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarClock } from 'lucide-vue-next';
import AppointmentList from '@/components/Dashboard/AppointmentList.vue';
import BusinessInsights from '@/components/Dashboard/BusinessInsights.vue';
import IncomeTrend from '@/components/Dashboard/IncomeTrend.vue';
import MetricCard from '@/components/Dashboard/MetricCard.vue';
import UpcomingAppointment from '@/components/Dashboard/UpcomingAppointment.vue';
import { horarios } from '@/routes/barbero';
import type { DashboardMetrics } from '@/types/dashboard';
import { formatBs } from '@/lib/dashboard';

withDefaults(
    defineProps<{
        metrics: DashboardMetrics;
        title?: string;
        description?: string;
    }>(),
    {
        title: 'Mi actividad',
        description: 'Tus ingresos, agenda y clientes.',
    },
);
</script>

<template>
    <div class="space-y-6">
        <header
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <p class="text-sm text-primary">Panel del barbero</p>
                <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">
                    {{ title }}
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <Link
                :href="horarios()"
                class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
            >
                <CalendarClock class="size-4" />
                Editar mi horario
            </Link>
        </header>

        <section>
            <h2 class="mb-3 text-lg font-semibold">Ingresos atendidos</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <MetricCard
                    label="Hoy"
                    :value="formatBs(metrics.income_periods.today.current)"
                    :change-percent="
                        metrics.income_periods.today.change_percent
                    "
                />
                <MetricCard
                    label="Esta semana"
                    :value="formatBs(metrics.income_periods.week.current)"
                    :change-percent="metrics.income_periods.week.change_percent"
                />
                <MetricCard
                    label="Este mes"
                    :value="formatBs(metrics.income_periods.month.current)"
                    :change-percent="
                        metrics.income_periods.month.change_percent
                    "
                />
            </div>
        </section>

        <section>
            <h2 class="mb-3 text-lg font-semibold">Ingreso estimado</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <MetricCard
                    label="Hoy"
                    :value="formatBs(metrics.estimated_income_periods.today)"
                    note="Citas confirmadas"
                />
                <MetricCard
                    label="Esta semana"
                    :value="formatBs(metrics.estimated_income_periods.week)"
                    note="Citas confirmadas"
                />
                <MetricCard
                    label="Este mes"
                    :value="formatBs(metrics.estimated_income_periods.month)"
                    note="Citas confirmadas"
                />
            </div>
        </section>

        <section>
            <h2 class="mb-3 text-lg font-semibold">Resumen del mes</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <MetricCard
                    label="Atendidas"
                    :value="String(metrics.appointment_counts_month.completed)"
                />
                <MetricCard
                    label="Confirmadas"
                    :value="String(metrics.appointment_counts_month.confirmed)"
                />
                <MetricCard
                    label="Canceladas"
                    :value="String(metrics.appointment_counts_month.cancelled)"
                />
                <MetricCard
                    label="No asistió"
                    :value="String(metrics.appointment_counts_month.no_show)"
                />
                <MetricCard
                    label="Ticket promedio"
                    :value="
                        metrics.average_ticket_month === null
                            ? '—'
                            : formatBs(metrics.average_ticket_month)
                    "
                    note="Solo citas atendidas"
                />
            </div>
        </section>

        <UpcomingAppointment :appointment="metrics.upcoming_appointment" />
        <AppointmentList
            :appointments="metrics.appointments_today"
            :show-actions="true"
        />
        <IncomeTrend :months="metrics.income_last_six_months" />
        <BusinessInsights :metrics="metrics" />
    </div>
</template>
