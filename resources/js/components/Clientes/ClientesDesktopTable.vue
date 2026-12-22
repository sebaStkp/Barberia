<script setup lang="ts">
import { Pencil } from 'lucide-vue-next';
import AppBadge from '@/components/ui/AppBadge.vue';
import type { Cliente } from '@/types/cliente';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';

defineProps<{
    clientes: Cliente[];
    emptyMessage: string;
}>();

const emit = defineEmits<{
    'edit-observation': [cliente: Cliente];
}>();
</script>

<template>
    <DataTable
        :value="clientes"
        data-key="id"
        class="hidden md:block"
        :pt="{
            table: { class: 'w-full table-fixed' },
            thead: { class: 'bg-secondary/70' },
            headerRow: {
                class: 'text-left text-xs uppercase tracking-wider text-muted-foreground',
            },
            bodyRow: {
                class: 'border-t border-border transition-colors hover:bg-secondary/40',
            },
        }"
    >
        <Column
            header="Cliente"
            :style="{ width: '24%' }"
            :pt="{
                headerCell: { class: 'px-3 py-4 sm:px-5' },
                bodyCell: { class: 'px-3 py-4 text-sm sm:px-5' },
            }"
        >
            <template #body="{ data: cliente }">
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/15 text-sm font-semibold text-primary"
                        aria-hidden="true"
                    >
                        {{ cliente.nombre.trim().slice(0, 1).toUpperCase() }}
                    </span>
                    <p class="font-medium break-words text-foreground">
                        {{ cliente.nombre }}
                    </p>
                </div>
            </template>
        </Column>
        <Column
            header="Teléfono"
            :style="{ width: '18%' }"
            :pt="{
                headerCell: { class: 'px-3 py-4 sm:px-5' },
                bodyCell: { class: 'px-3 py-4 text-sm sm:px-5' },
            }"
        >
            <template #body="{ data: cliente }">
                <span class="whitespace-nowrap text-muted-foreground">
                    {{ cliente.telefono }}
                </span>
            </template>
        </Column>
        <Column
            header="Citas"
            :style="{ width: '12%' }"
            :pt="{
                headerCell: { class: 'px-3 py-4 sm:px-5' },
                bodyCell: { class: 'px-3 py-4 text-sm sm:px-5' },
            }"
        >
            <template #body="{ data: cliente }">
                <AppBadge variant="primary">
                    {{ cliente.citas_count }}
                    {{ cliente.citas_count === 1 ? 'cita' : 'citas' }}
                </AppBadge>
            </template>
        </Column>
        <Column
            header="Observación"
            :style="{ width: '32%' }"
            :pt="{
                headerCell: { class: 'px-3 py-4 sm:px-5' },
                bodyCell: { class: 'px-3 py-4 text-sm sm:px-5' },
            }"
        >
            <template #body="{ data: cliente }">
                <span
                    v-if="cliente.observaciones"
                    class="line-clamp-2 block rounded-lg border-l-2 border-primary/50 bg-secondary/50 px-3 py-2 break-words text-foreground"
                    :title="cliente.observaciones"
                >
                    {{ cliente.observaciones }}
                </span>
                <span v-else class="text-muted-foreground italic">
                    Sin observación registrada
                </span>
            </template>
        </Column>
        <Column
            header="Acciones"
            :style="{ width: '14%' }"
            :pt="{
                headerCell: { class: 'px-3 py-4 sm:px-5' },
                bodyCell: { class: 'px-3 py-4 text-sm sm:px-5' },
            }"
        >
            <template #body="{ data: cliente }">
                <Button
                    type="button"
                    label="Editar"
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
            </template>
        </Column>
        <template #empty>
            <div class="px-6 py-12 text-center text-muted-foreground">
                {{ emptyMessage }}
            </div>
        </template>
    </DataTable>
</template>
