<script setup lang="ts">
import { formatBs, formatDate } from '@/lib/dashboard';
import type { ReportData } from '@/types/reports';

defineProps<{
    clients: ReportData['top_clients'];
}>();
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <header class="mb-4">
            <h2 class="font-semibold">Clientes frecuentes</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Top 10 por visitas atendidas en el periodo filtrado.
            </p>
        </header>

        <template v-if="clients.length">
            <ul class="space-y-3 md:hidden">
                <li
                    v-for="client in clients"
                    :key="client.id"
                    class="rounded-xl bg-background p-4"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium">
                                {{ client.name }}
                            </p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ client.phone }}
                            </p>
                        </div>
                        <span class="shrink-0 font-semibold tabular-nums">
                            {{ formatBs(client.total_spent) }}
                        </span>
                    </div>
                    <div
                        class="mt-3 flex justify-between gap-3 text-xs text-muted-foreground"
                    >
                        <span>{{ client.visits }} visitas</span>
                        <span>Última: {{ formatDate(client.last_visit) }}</span>
                    </div>
                </li>
            </ul>

            <div class="hidden md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border text-muted-foreground">
                        <tr>
                            <th class="py-3 pr-4 font-medium">Cliente</th>
                            <th class="py-3 pr-4 font-medium">Teléfono</th>
                            <th class="py-3 pr-4 text-right font-medium">
                                Visitas
                            </th>
                            <th class="py-3 pr-4 text-right font-medium">
                                Gasto total
                            </th>
                            <th class="py-3 text-right font-medium">
                                Última visita
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="client in clients" :key="client.id">
                            <td class="py-3 pr-4 font-medium">
                                {{ client.name }}
                            </td>
                            <td class="py-3 pr-4 text-muted-foreground">
                                {{ client.phone }}
                            </td>
                            <td class="py-3 pr-4 text-right tabular-nums">
                                {{ client.visits }}
                            </td>
                            <td class="py-3 pr-4 text-right tabular-nums">
                                {{ formatBs(client.total_spent) }}
                            </td>
                            <td class="py-3 text-right">
                                {{ formatDate(client.last_visit) }}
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
            No hay visitas atendidas para mostrar en este periodo.
        </p>
    </section>
</template>
