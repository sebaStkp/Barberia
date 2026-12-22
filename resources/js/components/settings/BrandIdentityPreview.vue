<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
import type { BrandColors } from '@/lib/extractLogoColors';

defineProps<{
    logoUrl: string | null;
    name: string;
    colors: BrandColors;
}>();
</script>

<template>
    <div class="space-y-3">
        <p class="text-sm font-medium">Vista previa</p>
        <div
            class="space-y-4 rounded-2xl border border-border p-4"
            :style="{ backgroundColor: colors.secondary }"
        >
            <div class="flex items-center gap-3">
                <img
                    v-if="logoUrl"
                    :src="logoUrl"
                    :alt="`Logo de ${name}`"
                    class="size-10 rounded-lg bg-card object-contain p-1"
                />
                <div
                    v-else
                    class="flex size-10 items-center justify-center rounded-lg font-bold"
                    :style="{
                        backgroundColor: colors.primary,
                        color: colors.secondary,
                    }"
                >
                    {{ name.slice(0, 1).toUpperCase() }}
                </div>
                <span class="truncate font-semibold text-foreground">{{
                    name
                }}</span>
            </div>
            <div
                class="rounded-xl p-4"
                :style="{ backgroundColor: colors.tertiary }"
            >
                <p class="text-sm text-muted-foreground">
                    Así se verá tu identidad en el panel.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <span
                        class="rounded-lg px-4 py-2 text-sm font-semibold"
                        :style="{
                            backgroundColor: colors.primary,
                            color: colors.secondary,
                        }"
                        >Acción principal</span
                    >
                    <span
                        class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-medium"
                        :style="{
                            backgroundColor: `${colors.primary}22`,
                            color: colors.primary,
                        }"
                    >
                        <Sparkles class="size-3" />
                        Marca
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
