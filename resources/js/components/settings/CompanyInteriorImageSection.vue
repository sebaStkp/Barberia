<script setup lang="ts">
import { ImageUp } from '@lucide/vue';
import CompanyImageUploader from '@/components/settings/CompanyImageUploader.vue';

defineProps<{
    imageUrl: string | null;
    error?: string;
}>();

const emit = defineEmits<{
    'update:image': [file: File | null];
}>();
</script>

<template>
    <section
        class="space-y-4 rounded-2xl border border-border bg-card p-4 sm:p-6"
    >
        <div class="flex items-center gap-3">
            <ImageUp class="size-5 text-primary" />
            <div class="space-y-1">
                <h2 class="text-lg font-semibold">Interior de la barbería</h2>
                <p class="text-sm text-muted-foreground">
                    Esta imagen se mostrará a tus clientes en la página
                    principal.
                </p>
            </div>
        </div>

        <CompanyImageUploader
            field-id="company-interior-image"
            label="Fotografía del interior"
            image-alt="Vista previa del interior de la barbería"
            :image-url="imageUrl"
            :error="error"
            fit="cover"
            @update:file="emit('update:image', $event)"
        />
    </section>
</template>
