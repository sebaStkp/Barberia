<script setup lang="ts">
import { RotateCcw } from '@lucide/vue';
import { ref, watch } from 'vue';
import { extractLogoColors, type BrandColors } from '@/lib/extractLogoColors';
import { Button } from '@/components/ui/button';
import CompanyImageUploader from '@/components/settings/CompanyImageUploader.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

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

const defaults: BrandColors = {
    primary: '#f59e0b',
    secondary: '#0f1729',
    tertiary: '#253141',
};
const detectionError = ref('');
const hexInputs = ref<BrandColors>({ ...props.colors });

watch(
    () => props.colors,
    (colors) => {
        hexInputs.value = { ...colors };
    },
    { deep: true },
);

function updateColor(key: keyof BrandColors, value: string): void {
    hexInputs.value[key] = value;

    if (/^#[0-9a-f]{6}$/i.test(value)) {
        emit('update:colors', { ...props.colors, [key]: value.toLowerCase() });
    }
}

function resetColors(): void {
    hexInputs.value = { ...defaults };
    emit('update:colors', { ...defaults });
}

async function handleLogoChange(file: File | null): Promise<void> {
    detectionError.value = '';
    emit('update:logo', file);

    if (!file) {
        return;
    }

    try {
        const extracted = await extractLogoColors(file);

        if (extracted) {
            hexInputs.value = { ...extracted };
            emit('update:colors', extracted);
        } else {
            detectionError.value =
                'No se encontraron tres colores utilizables; puedes elegirlos manualmente.';
        }
    } catch (error) {
        detectionError.value =
            error instanceof Error
                ? error.message
                : 'No se pudieron detectar los colores del logo.';
    }
}
</script>

<template>
    <div class="space-y-4">
        <CompanyImageUploader
            field-id="company-logo"
            label="Logo de la empresa"
            :image-url="props.logoUrl"
            :image-alt="`Logo de ${props.name}`"
            :error="props.logoError"
            @update:file="handleLogoChange"
        />
        <p v-if="detectionError" class="text-sm text-muted-foreground">
            {{ detectionError }}
        </p>

        <div class="grid gap-3 sm:grid-cols-3">
            <div
                v-for="(label, key) in {
                    primary: 'Primario',
                    secondary: 'Secundario',
                    tertiary: 'Terciario',
                }"
                :key="key"
                class="space-y-2"
            >
                <Label :for="`color-${key}`">{{ label }}</Label>
                <div class="flex items-center gap-2">
                    <input
                        :id="`color-${key}`"
                        type="color"
                        :value="colors[key]"
                        :aria-label="`Color ${label.toLowerCase()}`"
                        class="size-10 shrink-0 cursor-pointer rounded-md border border-border bg-background p-1"
                        @input="
                            updateColor(
                                key,
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                    <Input
                        :value="hexInputs[key]"
                        :aria-label="`Código hexadecimal ${label.toLowerCase()}`"
                        maxlength="7"
                        autocomplete="off"
                        @input="
                            updateColor(
                                key,
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                </div>
            </div>
        </div>
        <p class="text-xs text-muted-foreground">
            Los códigos hexadecimales deben tener el formato #RRGGBB.
        </p>
        <Button type="button" variant="outline" @click="resetColors">
            <RotateCcw class="size-4" />
            Restaurar colores por defecto
        </Button>
    </div>
</template>
