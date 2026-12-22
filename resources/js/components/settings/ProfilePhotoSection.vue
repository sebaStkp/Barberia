<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from 'vue';
import { Upload } from 'lucide-vue-next';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    name: string;
    avatar?: string | null;
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);
const initials = computed(() =>
    props.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join(''),
);

function handleFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        previewUrl.value = null;
        return;
    }

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = URL.createObjectURL(file);
}

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <div class="grid gap-4 rounded-2xl border border-border bg-card p-4 sm:grid-cols-[auto_1fr] sm:items-center">
        <Avatar class="size-24 rounded-full border border-border">
            <AvatarImage
                v-if="previewUrl || props.avatar"
                :src="previewUrl || props.avatar!"
                :alt="props.name"
            />
            <AvatarFallback class="bg-muted text-xl font-semibold text-muted-foreground">
                {{ initials }}
            </AvatarFallback>
        </Avatar>

        <div class="space-y-3">
            <div class="space-y-1">
                <Label for="photo">Foto de perfil</Label>
                <p class="text-sm text-muted-foreground">
                    JPG, PNG o WebP. Tamaño máximo: 2 MB.
                </p>
            </div>

            <input
                id="photo"
                ref="fileInput"
                type="file"
                name="photo"
                accept="image/jpeg,image/png,image/webp"
                class="hidden"
                @change="handleFileChange"
            />

            <Button type="button" variant="outline" @click="fileInput?.click()">
                <Upload class="size-4" />
                {{ props.avatar || previewUrl ? 'Cambiar foto' : 'Subir foto' }}
            </Button>
        </div>
    </div>
</template>
