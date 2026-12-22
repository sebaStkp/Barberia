<script setup lang="ts">
import { ref, watch } from 'vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppModal from '@/components/ui/AppModal.vue';

interface Servicio {
    nombre: string;
    descripcion?: string | null;
    duracion_minutos: number;
    precio: string;
}

interface ServicioFormValues {
    nombre: string;
    descripcion: string;
    duracion_minutos: number;
    precio: number;
    photo: File | null;
}

const props = defineProps<{
    open: boolean;
    editing: boolean;
    servicio: Servicio | null;
    saving: boolean;
}>();
const emit = defineEmits<{
    close: [];
    save: [values: ServicioFormValues];
}>();
const form = ref<ServicioFormValues>({
    nombre: '',
    descripcion: '',
    duracion_minutos: 30,
    precio: 0,
    photo: null,
});

watch(
    () => [props.open, props.servicio] as const,
    ([open, servicio]) => {
        if (!open) return;

        form.value = {
            nombre: servicio?.nombre ?? '',
            descripcion: servicio?.descripcion ?? '',
            duracion_minutos: servicio?.duracion_minutos ?? 30,
            precio: servicio ? Number(servicio.precio) : 0,
            photo: null,
        };
    },
    { immediate: true },
);

function handlePhotoChange(event: Event) {
    const input = event.target as HTMLInputElement;
    form.value.photo = input.files?.[0] ?? null;
}
</script>

<template>
    <AppModal
        :open="open"
        :title="editing ? 'Editar servicio' : 'Nuevo servicio'"
        @close="emit('close')"
    >
        <form class="grid gap-4" @submit.prevent="emit('save', form)">
            <label class="grid gap-1 text-sm text-slate-300">
                Nombre
                <input v-model="form.nombre" required class="field" />
            </label>
            <label class="grid gap-1 text-sm text-slate-300">
                Descripción
                <textarea v-model="form.descripcion" rows="3" class="field" />
            </label>
            <label class="grid gap-1 text-sm text-slate-300">
                Foto del servicio
                <input
                    type="file"
                    accept="image/*"
                    class="field file:mr-3 file:border-0 file:bg-primary-base file:px-3 file:py-1 file:text-secondary-base"
                    @change="handlePhotoChange"
                />
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm text-slate-300">
                    Duración
                    <input
                        v-model.number="form.duracion_minutos"
                        type="number"
                        min="5"
                        max="480"
                        required
                        class="field"
                    />
                </label>
                <label class="grid gap-1 text-sm text-slate-300">
                    Precio (Bs.)
                    <input
                        v-model.number="form.precio"
                        type="number"
                        min="0"
                        step="0.01"
                        required
                        class="field"
                    />
                </label>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <AppButton variant="secondary" @click="emit('close')">
                    Cancelar
                </AppButton>
                <AppButton type="submit" :loading="saving"> Guardar </AppButton>
            </div>
        </form>
    </AppModal>
</template>

<style scoped>
.field {
    width: 100%;
    border: 1px solid var(--color-secondary-border);
    border-radius: 0.5rem;
    background: var(--color-secondary-base);
    padding: 0.5rem 0.75rem;
    color: white;
    outline: none;
}
.field:focus {
    border-color: var(--color-primary-base);
}
</style>
