<script setup lang="ts">
import Button from 'primevue/button';

defineProps<{
    label: string;
}>();

const emit = defineEmits<{
    toggle: [];
}>();
</script>

<template>
    <Button
        type="button"
        severity="secondary"
        outlined
        size="small"
        :label="label"
        :aria-label="label"
        class="whitespace-nowrap"
        @click="emit('toggle')"
    />
</template>
