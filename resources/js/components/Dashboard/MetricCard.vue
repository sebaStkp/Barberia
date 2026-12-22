<script setup lang="ts">
defineProps<{
    label: string;
    value: string;
    note?: string;
    changePercent?: number | null;
}>();
</script>

<template>
    <article class="rounded-2xl border border-border bg-card p-4 sm:p-5">
        <p class="text-sm text-muted-foreground">{{ label }}</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums">{{ value }}</p>
        <p
            v-if="changePercent !== undefined"
            class="mt-2 text-xs"
            :class="
                changePercent === null
                    ? 'text-muted-foreground'
                    : changePercent >= 0
                      ? 'text-primary'
                      : 'text-destructive'
            "
        >
            {{
                changePercent === null
                    ? 'Sin periodo anterior comparable'
                    : `${changePercent > 0 ? '+' : ''}${changePercent}% vs. periodo anterior`
            }}
        </p>
        <p v-else-if="note" class="mt-2 text-xs text-muted-foreground">
            {{ note }}
        </p>
    </article>
</template>
