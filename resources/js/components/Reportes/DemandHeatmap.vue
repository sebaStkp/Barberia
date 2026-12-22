<script setup lang="ts">
import { CalendarClock } from 'lucide-vue-next';
import type { ReportData } from '@/types/reports';

const props = defineProps<{
    demand: ReportData['demand'];
}>();

function cellClass(count: number): string {
    if (count === 0 || props.demand.max_count === 0) {
        return 'bg-background text-muted-foreground';
    }

    const intensity = count / props.demand.max_count;

    if (intensity <= 0.25) return 'bg-primary/15 text-foreground';
    if (intensity <= 0.5) return 'bg-primary/35 text-foreground';
    if (intensity <= 0.75) return 'bg-primary/65 text-primary-foreground';

    return 'bg-primary text-primary-foreground';
}
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <header class="mb-4">
            <h2 class="font-semibold">Mapa de demanda</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Citas reservadas por día de la semana y hora de inicio.
            </p>
        </header>

        <div
            v-if="demand.rows.length"
            class="grid grid-cols-[3.25rem_repeat(7,minmax(0,1fr))] gap-1.5 sm:gap-2"
            role="table"
            aria-label="Mapa de demanda por día y hora"
        >
            <span role="columnheader" aria-label="Hora" />
            <span
                v-for="day in demand.days"
                :key="day"
                role="columnheader"
                class="pb-1 text-center text-xs text-muted-foreground"
            >
                {{ day }}
            </span>

            <template v-for="row in demand.rows" :key="row.hour">
                <span
                    role="rowheader"
                    class="flex items-center text-xs text-muted-foreground tabular-nums"
                >
                    {{ row.hour }}
                </span>
                <span
                    v-for="(count, dayIndex) in row.counts"
                    :key="`${row.hour}-${dayIndex}`"
                    role="cell"
                    class="flex aspect-square items-center justify-center rounded-md text-xs tabular-nums"
                    :class="cellClass(count)"
                    :aria-label="`${demand.days[dayIndex]}, ${row.hour}: ${count} citas`"
                    :title="`${demand.days[dayIndex]} ${row.hour}: ${count} citas`"
                >
                    {{ count || '' }}
                </span>
            </template>
        </div>
        <div
            v-else
            class="flex items-center gap-3 rounded-xl bg-background p-4 text-sm text-muted-foreground"
        >
            <CalendarClock class="size-5 shrink-0" />
            Aún no hay citas reservadas en este periodo.
        </div>

        <div
            v-if="demand.rows.length"
            class="mt-4 flex items-center justify-between gap-3 text-xs text-muted-foreground"
        >
            <span>{{ demand.total }} citas en el periodo</span>
            <span
                class="flex items-center gap-1.5"
                aria-label="Escala de demanda"
            >
                Menos
                <i class="size-3 rounded-sm bg-background" />
                <i class="size-3 rounded-sm bg-primary/15" />
                <i class="size-3 rounded-sm bg-primary/35" />
                <i class="size-3 rounded-sm bg-primary/65" />
                <i class="size-3 rounded-sm bg-primary" />
                Más
            </span>
        </div>
    </section>
</template>
