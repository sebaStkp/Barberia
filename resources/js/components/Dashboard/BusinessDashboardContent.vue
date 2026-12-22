<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Scissors, UsersRound } from 'lucide-vue-next';
import AppointmentList from '@/components/Dashboard/AppointmentList.vue';
import BarberRanking from '@/components/Dashboard/BarberRanking.vue';
import BusinessInsights from '@/components/Dashboard/BusinessInsights.vue';
import DashboardAlerts from '@/components/Dashboard/DashboardAlerts.vue';
import IncomeTrend from '@/components/Dashboard/IncomeTrend.vue';
import MetricCard from '@/components/Dashboard/MetricCard.vue';
import { index as barbersIndex } from '@/routes/admin/barberos';
import { index as servicesIndex } from '@/routes/admin/servicios';
import type { DashboardMetrics } from '@/types/dashboard';
import { formatBs } from '@/lib/dashboard';

defineProps<{
    metrics: DashboardMetrics;
}>();
</script>

<template>
    <div class="space-y-6">
        <header
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
        >
            <div>
                <p class="text-sm text-primary">Administración</p>
                <h1 class="mt-1 text-2xl font-semibold sm:text-3xl">
                    Resumen de la barbería
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    Ingresos y actividad de todo el equipo.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link
                    :href="barbersIndex()"
                    class="inline-flex items-center gap-2 rounded-lg border border-border px-4 py-2 text-sm font-medium hover:bg-background"
                >
                    <UsersRound class="size-4" />
                    Gestionar barberos
                </Link>
                <Link
                    :href="servicesIndex()"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover"
                >
                    <Scissors class="size-4" />
                    Gestionar servicios
                </Link>
            </div>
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

        <IncomeTrend :months="metrics.income_last_six_months" />
        <BarberRanking :barbers="metrics.barber_ranking ?? []" />
        <AppointmentList
            :appointments="metrics.appointments_today"
            :show-actions="true"
        />
        <BusinessInsights :metrics="metrics" />
        <DashboardAlerts
            :alerts="
                metrics.alerts ?? { without_schedule: [], without_services: [] }
            "
        />
    </div>
</template>
