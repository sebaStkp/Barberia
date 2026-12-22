<script setup lang="ts">
import { ImageUp } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

const props = withDefaults(
    defineProps<{
        fieldId: string;
        label: string;
        imageUrl: string | null;
        imageAlt: string;
        error?: string;
        fit?: 'contain' | 'cover';
    }>(),
    {
        fit: 'contain',
    },
);

const emit = defineEmits<{
    'update:file': [file: File | null];
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const isDragging = ref(false);
const validationError = ref('');
const previewUrl = ref<string | null>(null);
const displayImage = computed(() => previewUrl.value || props.imageUrl);
const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
const maximumSize = 2 * 1024 * 1024;

function revokePreview(): void {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
}

function selectFile(file: File): void {
    if (!allowedTypes.includes(file.type)) {
        validationError.value = 'Selecciona una imagen PNG, JPG o WebP.';
        revokePreview();
        emit('update:file', null);

        return;
    }

    if (file.size > maximumSize) {
        validationError.value = 'La imagen no puede superar los 2 MB.';
        revokePreview();
        emit('update:file', null);

        return;
    }

    validationError.value = '';
    revokePreview();
    previewUrl.value = URL.createObjectURL(file);
    emit('update:file', file);
}

function handleFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (file) {
        selectFile(file);
    }

    input.value = '';
}

function handleDrop(event: DragEvent): void {
    isDragging.value = false;

    const file = event.dataTransfer?.files[0];

    if (file) {
        selectFile(file);
    }
}

onBeforeUnmount(revokePreview);
</script>

<template>
    <div class="space-y-2">
        <Label :for="props.fieldId">{{ props.label }}</Label>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div
                class="flex shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-background"
                :class="
                    props.fit === 'cover'
                        ? 'aspect-video w-full sm:max-w-xs'
                        : 'size-24'
                "
                aria-live="polite"
            >
                <img
                    v-if="displayImage"
                    :src="displayImage"
                    :alt="props.imageAlt"
                    class="size-full"
                    :class="
                        props.fit === 'cover'
                            ? 'object-cover'
                            : 'object-contain p-2'
                    "
                />
                <ImageUp v-else class="size-8 text-muted-foreground" />
            </div>

            <div
                class="flex min-h-32 flex-1 flex-col items-center justify-center gap-2 rounded-xl border border-dashed p-4 text-center transition-colors"
                :class="
                    isDragging
                        ? 'border-primary bg-primary/5'
                        : 'border-border bg-background'
                "
                role="region"
                :aria-label="`Zona para cargar ${props.label.toLowerCase()}`"
                @dragenter.prevent="isDragging = true"
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="handleDrop"
            >
                <p class="text-sm text-muted-foreground">
                    Arrastra una imagen aquí o selecciona un archivo.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    @click="fileInput?.click()"
                >
                    <ImageUp class="size-4" />
                    Seleccionar imagen
                </Button>
                <p class="text-xs text-muted-foreground">
                    PNG, JPG o WebP · máximo 2 MB
                </p>
                <input
                    :id="props.fieldId"
                    ref="fileInput"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="sr-only"
                    tabindex="-1"
                    @change="handleFileChange"
                />
            </div>
        </div>

        <p
            v-if="validationError || props.error"
            class="text-sm text-destructive"
            role="alert"
        >
            {{ validationError || props.error }}
        </p>
    </div>
</template>
