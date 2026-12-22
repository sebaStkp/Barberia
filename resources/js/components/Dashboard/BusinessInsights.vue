<script setup lang="ts">
import { computed } from 'vue';
import { formatBs, formatTime } from '@/lib/dashboard';

const props = defineProps<{
    metrics: {
        top_services_month: {
            id: number | null;
            name: string;
            appointments_count: number;
            revenue: number;
        }[];
        cancellation_rate_month: number | null;
        no_show_rate_month: number | null;
        demand_month: {
            hours: { hour: string; count: number }[];
            days: { day: string; count: number }[];
        };
        customers_month: { new: number; returning: number };
    };
}>();

const topDays = computed(() =>
    [...props.metrics.demand_month.days]
        .filter((day) => day.count > 0)
        .sort((first, second) => second.count - first.count)
        .slice(0, 3),
);
</script>

<template>
    <div class="grid gap-4 xl:grid-cols-2">
        <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
            <h2 class="font-semibold">Servicios más vendidos</h2>
            <p class="mb-4 mt-1 text-sm text-muted-foreground">
                Ingresos calculados con el precio guardado en cada cita atendida.
            </p>
            <ul v-if="metrics.top_services_month.length" class="divide-y divide-border">
                <li
                    v-for="service in metrics.top_services_month"
                    :key="service.id ?? service.name"
                    class="flex items-center justify-between gap-3 py-3"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ service.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ service.appointments_count }} ventas
                        </p>
                    </div>
                    <span class="whitespace-nowrap font-medium tabular-nums">
                        {{ formatBs(service.revenue) }}
                    </span>
                </li>
            </ul>
            <p v-else class="rounded-xl bg-background p-4 text-sm text-muted-foreground">
                Aún no hay servicios vendidos este mes.
            </p>
        </section>

        <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
            <h2 class="font-semibold">Demanda del mes</h2>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <h3 class="mb-3 text-sm text-muted-foreground">Horas con más citas</h3>
                    <ul v-if="metrics.demand_month.hours.length" class="space-y-2">
                        <li
                            v-for="hour in metrics.demand_month.hours"
                            :key="hour.hour"
                            class="flex justify-between gap-2 text-sm"
                        >
                            <span>{{ formatTime(hour.hour) }}</span>
                            <span class="text-muted-foreground">{{ hour.count }} citas</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">Sin datos todavía.</p>
                </div>
                <div>
                    <h3 class="mb-3 text-sm text-muted-foreground">Días con más citas</h3>
                    <ul v-if="topDays.length" class="space-y-2">
                        <li
                            v-for="day in topDays"
                            :key="day.day"
                            class="flex justify-between gap-2 text-sm"
                        >
                            <span>{{ day.day }}</span>
                            <span class="text-muted-foreground">{{ day.count }} citas</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">Sin datos todavía.</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
            <h2 class="font-semibold">Cancelaciones e inasistencias</h2>
            <p class="mb-4 mt-1 text-sm text-muted-foreground">
                Porcentaje sobre las citas atendidas, canceladas o no asistidas.
            </p>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-background p-4">
                    <p class="text-sm text-muted-foreground">Cancelación</p>
                    <p class="mt-2 text-xl font-semibold">
                        {{ metrics.cancellation_rate_month === null ? '—' : `${metrics.cancellation_rate_month}%` }}
                    </p>
                </div>
                <div class="rounded-xl bg-background p-4">
                    <p class="text-sm text-muted-foreground">Inasistencia</p>
                    <p class="mt-2 text-xl font-semibold">
                        {{ metrics.no_show_rate_month === null ? '—' : `${metrics.no_show_rate_month}%` }}
                    </p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
            <h2 class="font-semibold">Clientes del mes</h2>
            <p class="mb-4 mt-1 text-sm text-muted-foreground">
                Identificados por teléfono y citas atendidas.
            </p>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-background p-4">
                    <p class="text-sm text-muted-foreground">Nuevos</p>
                    <p class="mt-2 text-2xl font-semibold">{{ metrics.customers_month.new }}</p>
                </div>
                <div class="rounded-xl bg-background p-4">
                    <p class="text-sm text-muted-foreground">Recurrentes</p>
                    <p class="mt-2 text-2xl font-semibold">{{ metrics.customers_month.returning }}</p>
                </div>
            </div>
        </section>
    </div>
</template>
