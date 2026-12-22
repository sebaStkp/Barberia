<script setup lang="ts">
import { computed } from 'vue';
import { ArrowDownRight, ArrowUpRight, Minus } from 'lucide-vue-next';

const props = defineProps<{
    label: string;
    value: string;
    note: string;
    changePercent: number | null;
    positiveIsGood?: boolean;
}>();

const isFavorable = computed(() => {
    if (props.changePercent === null || props.changePercent === 0) {
        return true;
    }

    return props.positiveIsGood === false
        ? props.changePercent < 0
        : props.changePercent > 0;
});

const changeIcon = computed(() => {
    if (props.changePercent === null || props.changePercent === 0) {
        return Minus;
    }

    return props.changePercent > 0 ? ArrowUpRight : ArrowDownRight;
});
</script>

<template>
    <article class="rounded-2xl border border-border bg-card p-4 sm:p-5">
        <p class="text-sm text-muted-foreground">{{ label }}</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ value }}</p>
        <p class="mt-1 text-xs text-muted-foreground">{{ note }}</p>
        <div
            v-if="changePercent !== null"
            class="mt-4 flex items-center gap-1 text-sm font-medium"
            :class="isFavorable ? 'text-accent-success' : 'text-destructive'"
        >
            <component :is="changeIcon" class="size-4" />
            <span>{{ Math.abs(changePercent) }}%</span>
            <span class="font-normal text-muted-foreground">
                vs. periodo anterior
            </span>
        </div>
        <p v-else class="mt-4 text-xs text-muted-foreground">
            Sin base de comparación
        </p>
    </article>
</template>
