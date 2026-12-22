<script setup lang="ts">
type Variant = 'primary' | 'success' | 'warning' | 'info' | 'neutral';

withDefaults(defineProps<{ variant?: Variant }>(), { variant: 'neutral' });
</script>

<template>
    <span
        class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
        :class="{
            'border-primary/30 bg-primary/10 text-primary':
                variant === 'primary' || variant === 'warning',
            'border-accent-success/30 bg-accent-success/10 text-accent-success': variant === 'success',
            'border-secondary/30 bg-secondary/60 text-secondary-foreground': variant === 'info',
            'border-border bg-secondary text-muted-foreground': variant === 'neutral',
        }"
    >
        <slot />
    </span>
</template>
