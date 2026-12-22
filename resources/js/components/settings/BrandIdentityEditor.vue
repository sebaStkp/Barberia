<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import LogoPaletteControls from '@/components/settings/LogoPaletteControls.vue';
import BrandIdentityPreview from '@/components/settings/BrandIdentityPreview.vue';
import type { BrandColors } from '@/lib/extractLogoColors';

const props = defineProps<{
    logoUrl: string | null;
    name: string;
    colors: BrandColors;
    logoError?: string;
}>();

const emit = defineEmits<{
    'update:logo': [file: File | null];
    'update:colors': [colors: BrandColors];
}>();

const previewUrl = ref<string | null>(null);

function updateLogo(file: File | null): void {
    emit('update:logo', file);

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = file ? URL.createObjectURL(file) : null;
}

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <section
        class="space-y-4 rounded-2xl border border-border bg-card p-4 sm:p-6"
    >
        <div class="space-y-1">
            <h2 class="text-lg font-semibold">Identidad de marca</h2>
            <p class="text-sm text-muted-foreground">
                Sube el logo y ajusta los colores que se usan en toda la
                aplicación.
            </p>
        </div>

        <div class="space-y-6">
            <LogoPaletteControls
                :logo-url="previewUrl || props.logoUrl"
                :name="name"
                :colors="colors"
                :logo-error="logoError"
                @update:logo="updateLogo"
                @update:colors="emit('update:colors', $event)"
            />
            <BrandIdentityPreview
                :logo-url="previewUrl || props.logoUrl"
                :name="name"
                :colors="colors"
            />
        </div>
    </section>
</template>
