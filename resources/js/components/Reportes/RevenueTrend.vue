<script setup lang="ts">
import { computed } from 'vue';
import { formatBs, formatDate } from '@/lib/dashboard';
import type { ReportTrendPoint } from '@/types/reports';

const props = defineProps<{
    grouping: 'daily' | 'weekly';
    points: ReportTrendPoint[];
}>();

const chart = {
    width: 820,
    height: 270,
    left: 36,
    right: 18,
    top: 20,
    bottom: 42,
};

const baseline = chart.height - chart.bottom;
const chartHeight = baseline - chart.top;
const maximumIncome = computed(() =>
    Math.max(
        ...props.points.flatMap((point) => [
            point.actual_income,
            point.projected_income,
        ]),
        0,
    ),
);
const maximumAppointments = computed(() =>
    Math.max(...props.points.map((point) => point.appointments), 0),
);
const hasAppointments = computed(() =>
    props.points.some((point) => point.appointments > 0),
);

const plottedPoints = computed(() => {
    const spacing =
        props.points.length > 1
            ? (chart.width - chart.left - chart.right) /
              (props.points.length - 1)
            : 0;

    return props.points.map((point, index) => {
        const x =
            props.points.length > 1
                ? chart.left + spacing * index
                : chart.width / 2;
        const incomeScale = maximumIncome.value || 1;
        const appointmentsScale = maximumAppointments.value || 1;

        return {
            ...point,
            x,
            actualY:
                baseline - (point.actual_income / incomeScale) * chartHeight,
            projectedY:
                baseline - (point.projected_income / incomeScale) * chartHeight,
            appointmentsY:
                baseline -
                (point.appointments / appointmentsScale) * chartHeight,
            barWidth: Math.min(20, spacing * 0.3 || 20),
        };
    });
});

const appointmentLine = computed(() =>
    plottedPoints.value
        .map((point) => `${point.x},${point.appointmentsY}`)
        .join(' '),
);

const labelIndexes = computed(() => {
    const length = plottedPoints.value.length;

    if (length <= 6) {
        return plottedPoints.value.map((_, index) => index);
    }

    return Array.from({ length: 6 }, (_, index) =>
        Math.round((index * (length - 1)) / 5),
    );
});
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <header class="mb-4">
            <h2 class="font-semibold">Evolución de ingresos y citas</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Ingresos atendidos y proyección confirmada ·
                {{ grouping === 'weekly' ? 'vista semanal' : 'vista diaria' }}
            </p>
        </header>

        <div
            v-if="hasAppointments"
            class="min-w-0"
            role="img"
            aria-label="Gráfico de ingresos atendidos, proyección confirmada y cantidad de citas"
        >
            <div class="mb-3 flex flex-wrap gap-x-4 gap-y-2 text-xs">
                <span class="inline-flex items-center gap-2">
                    <span class="size-3 rounded-sm bg-primary" />
                    Atendidas
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="size-3 rounded-sm bg-primary/35" />
                    Confirmadas
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="size-2 rounded-full bg-accent-success" />
                    Citas
                </span>
            </div>

            <svg
                class="h-auto w-full overflow-visible"
                :viewBox="`0 0 ${chart.width} ${chart.height}`"
                preserveAspectRatio="none"
            >
                <line
                    v-for="ratio in [0, 0.5, 1]"
                    :key="ratio"
                    :x1="chart.left"
                    :x2="chart.width - chart.right"
                    :y1="chart.top + chartHeight * ratio"
                    :y2="chart.top + chartHeight * ratio"
                    class="stroke-border"
                    stroke-dasharray="4 5"
                />
                <g v-for="point in plottedPoints" :key="point.date">
                    <rect
                        :x="point.x - point.barWidth"
                        :y="point.actualY"
                        :width="point.barWidth - 1"
                        :height="Math.max(0, baseline - point.actualY)"
                        class="fill-primary"
                        rx="2"
                    >
                        <title>
                            {{ formatDate(point.date) }} · Atendidas:
                            {{ formatBs(point.actual_income) }}
                        </title>
                    </rect>
                    <rect
                        :x="point.x + 1"
                        :y="point.projectedY"
                        :width="point.barWidth - 1"
                        :height="Math.max(0, baseline - point.projectedY)"
                        class="fill-primary/35"
                        rx="2"
                    >
                        <title>
                            {{ formatDate(point.date) }} · Confirmadas:
                            {{ formatBs(point.projected_income) }}
                        </title>
                    </rect>
                </g>
                <polyline
                    :points="appointmentLine"
                    class="fill-none stroke-accent-success"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
                <circle
                    v-for="point in plottedPoints"
                    :key="`${point.date}-appointments`"
                    :cx="point.x"
                    :cy="point.appointmentsY"
                    r="3.5"
                    class="fill-accent-success"
                >
                    <title>
                        {{ formatDate(point.date) }} · {{ point.appointments }}
                        citas
                    </title>
                </circle>
                <text
                    v-for="index in labelIndexes"
                    :key="`${plottedPoints[index]?.date}-label`"
                    :x="plottedPoints[index]?.x"
                    :y="chart.height - 12"
                    text-anchor="middle"
                    class="fill-muted-foreground"
                    font-size="11"
                >
                    {{ formatDate(plottedPoints[index]?.date ?? '') }}
                </text>
            </svg>
        </div>

        <p
            v-else
            class="rounded-xl bg-background p-4 text-sm text-muted-foreground"
        >
            No hay citas para mostrar en este periodo.
        </p>
    </section>
</template>
