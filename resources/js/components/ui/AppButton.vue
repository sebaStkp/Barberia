<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';
import type { ButtonHTMLAttributes } from 'vue';

type Variant = 'primary' | 'secondary' | 'danger' | 'ghost';
type Size = 'sm' | 'md' | 'lg';

withDefaults(
    defineProps<{
        variant?: Variant;
        size?: Size;
        loading?: boolean;
        disabled?: boolean;
        type?: ButtonHTMLAttributes['type'];
    }>(),
    { variant: 'primary', size: 'md', loading: false, disabled: false, type: 'button' },
);

defineEmits<{ click: [event: MouseEvent] }>();
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-lg font-medium transition-all duration-200 focus-visible:ring-2 focus-visible:ring-primary-base/60 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50"
        :class="{
            'bg-primary-base px-4 py-2 text-secondary-base hover:bg-primary-hover': variant === 'primary',
            'border border-secondary-border bg-secondary-surface px-4 py-2 text-slate-100 hover:border-primary-base/70 hover:bg-secondary-border': variant === 'secondary',
            'bg-accent-danger px-4 py-2 text-white hover:bg-red-700': variant === 'danger',
            'px-3 py-2 text-slate-300 hover:bg-secondary-surface hover:text-white': variant === 'ghost',
            'text-xs': size === 'sm',
            'text-sm': size === 'md',
            'px-5 py-3 text-base': size === 'lg' && variant !== 'ghost',
        }"
        @click="$emit('click', $event)"
    >
        <LoaderCircle v-if="loading" class="size-4 animate-spin" />
        <slot v-else name="icon" />
        <slot />
    </button>
</template>
