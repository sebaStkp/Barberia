<script setup lang="ts">
import { Eye, Pencil, Trash2 } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppModal from '@/components/ui/AppModal.vue';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Tag from 'primevue/tag';
import { ref } from 'vue';

interface Servicio {
    id: number;
    nombre: string;
    descripcion?: string | null;
    duracion_minutos: number;
    precio: string;
    activo: boolean;
    barberos_count: number;
    photo_path?: string | null;
}

const props = defineProps<{ servicios: Servicio[] }>();
const emit = defineEmits<{
    edit: [servicio: Servicio];
    deactivate: [servicio: Servicio];
}>();
const imageService = ref<Servicio | null>(null);

function photoUrl(servicio: Servicio): string {
    return `/storage/${servicio.photo_path}`;
}
</script>

<template>
    <section
        class="overflow-hidden rounded-2xl border border-border bg-card shadow-xl"
    >
        <DataTable
            :value="props.servicios"
            data-key="id"
            :pt="{
                table: { class: 'w-full' },
                thead: { class: 'bg-background' },
                headerRow: {
                    class: 'text-left text-xs uppercase tracking-wider text-muted-foreground',
                },
                bodyRow: {
                    class: 'border-t border-border transition-colors hover:bg-background/70',
                },
            }"
            class="hidden md:block"
        >
            <Column
                header="Servicio"
                :pt="{
                    headerCell: { class: 'px-5 py-4' },
                    bodyCell: { class: 'px-5 py-4 text-sm' },
                }"
            >
                <template #body="{ data: servicio }">
                    <p class="font-medium text-foreground">
                        {{ servicio.nombre }}
                    </p>
                    <p class="mt-1 line-clamp-2 text-xs text-muted-foreground">
                        {{ servicio.descripcion || 'Sin descripción' }}
                    </p>
                </template>
            </Column>
            <Column
                header="Duración"
                :pt="{
                    headerCell: { class: 'px-4 py-4' },
                    bodyCell: { class: 'px-4 py-4 text-sm' },
                }"
            >
                <template #body="{ data: servicio }">
                    <span class="whitespace-nowrap text-muted-foreground">
                        {{ servicio.duracion_minutos }} min
                    </span>
                </template>
            </Column>
            <Column
                header="Precio"
                :pt="{
                    headerCell: { class: 'px-4 py-4' },
                    bodyCell: { class: 'px-4 py-4 text-sm' },
                }"
            >
                <template #body="{ data: servicio }">
                    <span class="font-medium whitespace-nowrap text-primary">
                        Bs {{ servicio.precio }}
                    </span>
                </template>
            </Column>
            <Column
                header="Barberos"
                :pt="{
                    headerCell: { class: 'px-4 py-4' },
                    bodyCell: { class: 'px-4 py-4 text-sm' },
                }"
            >
                <template #body="{ data: servicio }">
                    <span class="whitespace-nowrap text-muted-foreground">
                        {{ servicio.barberos_count }}
                        {{
                            servicio.barberos_count === 1
                                ? 'barbero'
                                : 'barberos'
                        }}
                    </span>
                </template>
            </Column>
            <Column
                header="Estado"
                :pt="{
                    headerCell: { class: 'px-4 py-4' },
                    bodyCell: { class: 'px-4 py-4 text-sm' },
                }"
            >
                <template #body="{ data: servicio }">
                    <Tag
                        :value="servicio.activo ? 'Activo' : 'Inactivo'"
                        :severity="servicio.activo ? 'success' : 'secondary'"
                    />
                </template>
            </Column>
            <Column
                header="Acciones"
                header-class="text-right"
                :pt="{
                    headerCell: { class: 'px-4 py-4' },
                    bodyCell: { class: 'px-4 py-4 text-sm' },
                }"
            >
                <template #body="{ data: servicio }">
                    <div class="flex justify-end gap-1">
                        <Button
                            type="button"
                            severity="secondary"
                            :aria-label="`Ver imagen de ${servicio.nombre}`"
                            :title="`Ver imagen de ${servicio.nombre}`"
                            class="rounded-md p-2"
                            @click="imageService = servicio"
                        >
                            <Eye class="size-4" />
                        </Button>
                        <Button
                            type="button"
                            severity="warn"
                            :aria-label="`Editar ${servicio.nombre}`"
                            title="Editar"
                            class="rounded-md p-2"
                            @click="emit('edit', servicio)"
                        >
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            v-if="servicio.activo"
                            type="button"
                            severity="danger"
                            :aria-label="`Desactivar ${servicio.nombre}`"
                            title="Desactivar"
                            class="rounded-md p-2"
                            @click="emit('deactivate', servicio)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </template>
            </Column>
            <template #empty>
                <div class="px-6 py-12 text-center text-muted-foreground">
                    Aún no hay servicios registrados.
                </div>
            </template>
        </DataTable>

        <div
            v-if="props.servicios.length"
            class="divide-y divide-border md:hidden"
        >
            <article
                v-for="servicio in props.servicios"
                :key="servicio.id"
                class="space-y-4 p-4"
                :class="{ 'opacity-60': !servicio.activo }"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-foreground">
                            {{ servicio.nombre }}
                        </h2>
                        <p
                            class="mt-1 line-clamp-2 text-sm text-muted-foreground"
                        >
                            {{ servicio.descripcion || 'Sin descripción' }}
                        </p>
                    </div>
                    <Tag
                        :value="servicio.activo ? 'Activo' : 'Inactivo'"
                        :severity="servicio.activo ? 'success' : 'secondary'"
                    />
                </div>
                <div
                    class="flex flex-wrap gap-x-4 gap-y-2 text-sm text-muted-foreground"
                >
                    <span class="whitespace-nowrap">
                        {{ servicio.duracion_minutos }} min
                    </span>
                    <span class="font-medium whitespace-nowrap text-primary">
                        Bs {{ servicio.precio }}
                    </span>
                    <span class="whitespace-nowrap">
                        {{ servicio.barberos_count }}
                        {{
                            servicio.barberos_count === 1
                                ? 'barbero'
                                : 'barberos'
                        }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        severity="secondary"
                        :aria-label="`Ver imagen de ${servicio.nombre}`"
                        :title="`Ver imagen de ${servicio.nombre}`"
                        class="rounded-md p-2"
                        @click="imageService = servicio"
                    >
                        <Eye class="size-4" />
                    </Button>
                    <AppButton
                        variant="primary"
                        size="sm"
                        @click="emit('edit', servicio)"
                    >
                        <template #icon><Pencil class="size-4" /></template>
                        Editar
                    </AppButton>
                    <AppButton
                        v-if="servicio.activo"
                        variant="danger"
                        size="sm"
                        @click="emit('deactivate', servicio)"
                    >
                        <template #icon><Trash2 class="size-4" /></template>
                        Desactivar
                    </AppButton>
                </div>
            </article>
        </div>

        <p
            v-if="!props.servicios.length"
            class="px-6 py-12 text-center text-muted-foreground md:hidden"
        >
            Aún no hay servicios registrados.
        </p>
    </section>

    <AppModal
        :open="imageService !== null"
        :title="
            imageService
                ? `Imagen de ${imageService.nombre}`
                : 'Imagen del servicio'
        "
        @close="imageService = null"
    >
        <img
            v-if="imageService?.photo_path"
            :src="photoUrl(imageService)"
            :alt="`Imagen de ${imageService.nombre}`"
            class="mx-auto max-h-[70vh] max-w-full rounded-lg object-contain"
            loading="lazy"
        />
        <p
            v-else-if="imageService"
            class="py-8 text-center text-muted-foreground"
        >
            Sin imagen
        </p>
    </AppModal>
</template>
