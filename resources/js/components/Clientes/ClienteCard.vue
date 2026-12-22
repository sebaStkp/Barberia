<script setup lang="ts">
import { Pencil } from 'lucide-vue-next';
import AppBadge from '@/components/ui/AppBadge.vue';
import type { Cliente } from '@/types/cliente';
import Button from 'primevue/button';

defineProps<{ cliente: Cliente }>();

const emit = defineEmits<{
    'edit-observation': [cliente: Cliente];
}>();
</script>

<template>
    <article class="space-y-4 p-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/15 font-semibold text-primary"
                    aria-hidden="true"
                >
                    {{ cliente.nombre.trim().slice(0, 1).toUpperCase() }}
                </span>
                <div class="min-w-0 space-y-1">
                    <h2 class="font-medium break-words text-foreground">
                        {{ cliente.nombre }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ cliente.telefono }}
                    </p>
                </div>
            </div>
            <AppBadge variant="primary">
                {{ cliente.citas_count }}
                {{ cliente.citas_count === 1 ? 'cita' : 'citas' }}
            </AppBadge>
        </div>

        <div class="space-y-1">
            <p class="text-xs font-medium tracking-wide text-primary uppercase">
                Observación
            </p>
            <p
                v-if="cliente.observaciones"
                class="rounded-lg border-l-2 border-primary/50 bg-secondary/50 px-3 py-2 text-sm break-words text-foreground"
            >
                {{ cliente.observaciones }}
            </p>
            <p v-else class="text-sm text-muted-foreground italic">
                Sin observación registrada
            </p>
        </div>

        <Button
            type="button"
            label="Editar observación"
            severity="warn"
            size="small"
            outlined
            :aria-label="`Editar observación de ${cliente.nombre}`"
            @click="emit('edit-observation', cliente)"
        >
            <template #icon>
                <Pencil class="size-4" />
            </template>
        </Button>
    </article>
</template>
