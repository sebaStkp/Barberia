<script setup lang="ts">
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { update } from '@/actions/App/Http/Controllers/ClienteController';
import { useToast } from '@/composables/useToast';
import type { Cliente } from '@/types/cliente';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';

const props = defineProps<{
    cliente: Cliente | null;
    visible: boolean;
}>();

const emit = defineEmits<{
    'update:visible': [visible: boolean];
}>();

const form = useForm({ observaciones: '' });
const toast = useToast();

watch(
    () => props.cliente,
    (cliente) => {
        form.reset();
        form.clearErrors();
        form.observaciones = cliente?.observaciones ?? '';
    },
    { immediate: true },
);

function submit(): void {
    if (!props.cliente) {
        return;
    }

    form.put(update({ cliente: props.cliente.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('Observación del cliente actualizada.');
            emit('update:visible', false);
        },
    });
}
</script>

<template>
    <Dialog
        :visible="visible"
        modal
        header="Editar observación"
        :style="{ width: 'min(92vw, 36rem)' }"
        @update:visible="emit('update:visible', $event)"
    >
        <form v-if="cliente" class="space-y-4" @submit.prevent="submit">
            <div class="space-y-1">
                <p class="font-medium text-foreground">{{ cliente.nombre }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ cliente.telefono }}
                </p>
            </div>

            <label
                for="cliente-observaciones"
                class="block text-sm font-medium text-foreground"
            >
                Último corte o preferencia
            </label>
            <textarea
                id="cliente-observaciones"
                v-model="form.observaciones"
                rows="5"
                maxlength="2000"
                placeholder="Ej.: último corte solicitado, largo, estilo o preferencia."
                class="w-full resize-y rounded-xl border border-border bg-background px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-primary focus-visible:outline-none"
                :aria-invalid="Boolean(form.errors.observaciones)"
                aria-describedby="cliente-observaciones-help"
            />
            <div class="flex items-start justify-between gap-3">
                <p
                    id="cliente-observaciones-help"
                    class="text-xs text-muted-foreground"
                >
                    Esta nota estará disponible para próximas citas.
                </p>
                <span
                    class="shrink-0 text-xs text-muted-foreground tabular-nums"
                >
                    {{ form.observaciones.length }}/2000
                </span>
            </div>
            <p
                v-if="form.errors.observaciones"
                class="text-sm text-destructive"
                role="alert"
            >
                {{ form.errors.observaciones }}
            </p>

            <div class="flex justify-end gap-2 pt-2">
                <Button
                    type="button"
                    label="Cancelar"
                    severity="secondary"
                    outlined
                    :disabled="form.processing"
                    @click="emit('update:visible', false)"
                />
                <Button
                    type="submit"
                    label="Guardar observación"
                    :loading="form.processing"
                />
            </div>
        </form>
    </Dialog>
</template>
