<script setup lang="ts">
import { formatBs } from '@/lib/dashboard';
import type { ReportData } from '@/types/reports';

defineProps<{
    barbers: ReportData['barbers'];
}>();

function formatRate(value: number | null): string {
    return value === null ? '—' : `${value}%`;
}
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <header class="mb-4">
            <h2 class="font-semibold">Rendimiento por barbero</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Solo citas atendidas generan ingresos en este análisis.
            </p>
        </header>

        <template v-if="barbers.length">
            <ul class="space-y-3 md:hidden">
                <li
                    v-for="barber in barbers"
                    :key="barber.id"
                    class="rounded-xl bg-background p-4"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ barber.name }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ barber.completed }} atendidas
                            </p>
                        </div>
                        <span class="font-medium tabular-nums">
                            {{ formatBs(barber.revenue) }}
                        </span>
                    </div>
                    <div
                        class="mt-3 grid grid-cols-2 gap-3 text-xs text-muted-foreground"
                    >
                        <p>
                            Ticket:
                            {{
                                barber.average_ticket === null
                                    ? '—'
                                    : formatBs(barber.average_ticket)
                            }}
                        </p>
                        <p class="text-right">
                            Cancelación:
                            {{ formatRate(barber.cancellation_rate) }}
                        </p>
                    </div>
                </li>
            </ul>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border text-muted-foreground">
                        <tr>
                            <th class="py-3 pr-4 font-medium">Barbero</th>
                            <th class="py-3 pr-4 text-right font-medium">
                                Atendidas
                            </th>
                            <th class="py-3 pr-4 text-right font-medium">
                                Ingresos
                            </th>
                            <th class="py-3 pr-4 text-right font-medium">
                                Ticket promedio
                            </th>
                            <th class="py-3 text-right font-medium">
                                Cancelación
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="barber in barbers" :key="barber.id">
                            <td class="py-3 pr-4 font-medium">
                                {{ barber.name }}
                            </td>
                            <td class="py-3 pr-4 text-right tabular-nums">
                                {{ barber.completed }}
                            </td>
                            <td class="py-3 pr-4 text-right tabular-nums">
                                {{ formatBs(barber.revenue) }}
                            </td>
                            <td class="py-3 pr-4 text-right tabular-nums">
                                {{
                                    barber.average_ticket === null
                                        ? '—'
                                        : formatBs(barber.average_ticket)
                                }}
                            </td>
                            <td class="py-3 text-right tabular-nums">
                                {{ formatRate(barber.cancellation_rate) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <p
            v-else
            class="rounded-xl bg-background p-4 text-sm text-muted-foreground"
        >
            No hay barberos activos para mostrar.
        </p>
    </section>
</template>
