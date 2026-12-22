<script setup lang="ts">
import { computed } from 'vue';
import { formatBs, formatMonth } from '@/lib/dashboard';

const props = defineProps<{
    months: { month: string; income: number }[];
}>();

const maximumIncome = computed(() =>
    Math.max(...props.months.map((month) => month.income), 0),
);

function barWidth(income: number): string {
    return `${maximumIncome.value > 0 ? Math.max((income / maximumIncome.value) * 100, 2) : 0}%`;
}
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <div class="mb-5">
            <h2 class="font-semibold">Ingresos de los últimos 6 meses</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Solo se incluyen citas atendidas.
            </p>
        </div>
        <div
            v-if="maximumIncome > 0"
            role="img"
            aria-label="Gráfico de ingresos de los últimos seis meses"
            class="space-y-3"
        >
            <div
                v-for="month in months"
                :key="month.month"
                class="grid grid-cols-[2.5rem_1fr_auto] items-center gap-3 text-sm"
            >
                <span class="text-muted-foreground">{{ formatMonth(month.month) }}</span>
                <div class="h-3 overflow-hidden rounded-full bg-background">
                    <div
                        class="h-full rounded-full bg-primary"
                        :style="{ width: barWidth(month.income) }"
                    />
                </div>
                <span class="min-w-20 text-right tabular-nums">
                    {{ formatBs(month.income) }}
                </span>
            </div>
        </div>
        <p v-else class="rounded-xl bg-background p-4 text-sm text-muted-foreground">
            Todavía no hay ingresos atendidos para mostrar.
        </p>
    </section>
</template>
