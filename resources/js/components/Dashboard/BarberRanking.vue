<script setup lang="ts">
import { formatBs } from '@/lib/dashboard';

defineProps<{
    barbers: {
        id: number;
        name: string;
        income: number;
        completed_appointments: number;
        average_ticket: number | null;
    }[];
}>();
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <div class="mb-4">
            <h2 class="font-semibold">Rendimiento de barberos</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Citas atendidas e ingresos del mes.
            </p>
        </div>
        <ol v-if="barbers.length" class="space-y-3">
            <li
                v-for="(barber, index) in barbers"
                :key="barber.id"
                class="grid grid-cols-[2rem_1fr_auto] items-center gap-3 rounded-xl bg-background p-3"
            >
                <span class="text-sm text-primary">{{ index + 1 }}</span>
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ barber.name }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ barber.completed_appointments }} atendidas ·
                        Ticket {{ barber.average_ticket === null ? '—' : formatBs(barber.average_ticket) }}
                    </p>
                </div>
                <span class="whitespace-nowrap text-sm font-semibold tabular-nums">
                    {{ formatBs(barber.income) }}
                </span>
            </li>
        </ol>
        <p v-else class="text-sm text-muted-foreground">No hay barberos activos.</p>
    </section>
</template>
