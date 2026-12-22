<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import {
    store,
    update,
    destroy,
} from '@/actions/App/Http/Controllers/ServicioController';
import AppButton from '@/components/ui/AppButton.vue';
import ServicioFormModal from '@/components/Servicios/ServicioFormModal.vue';
import ServiciosTable from '@/components/Servicios/ServiciosTable.vue';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';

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

interface ServicioFormValues {
    nombre: string;
    descripcion: string;
    duracion_minutos: number;
    precio: number;
    photo: File | null;
}

const props = defineProps<{ servicios: Servicio[] }>();
const servicios = ref<Servicio[]>(
    props.servicios.map((servicio) => ({ ...servicio })),
);
const toast = useToast();
const { confirm } = useConfirm();
const modal = ref<'create' | 'edit' | null>(null);
const saving = ref(false);
const editing = ref<Servicio | null>(null);

function openCreate() {
    editing.value = null;
    modal.value = 'create';
}

function openEdit(servicio: Servicio) {
    editing.value = servicio;
    modal.value = 'edit';
}

function errorMessage(error: unknown): string {
    return error instanceof Error
        ? error.message
        : 'No se pudo guardar el servicio.';
}

async function save(values: ServicioFormValues) {
    saving.value = true;
    try {
        const isEditing = modal.value === 'edit' && editing.value;
        const body = new FormData();
        body.append('nombre', values.nombre);
        body.append('descripcion', values.descripcion);
        body.append('duracion_minutos', String(values.duracion_minutos));
        body.append('precio', String(values.precio));
        if (values.photo) body.append('photo', values.photo);
        if (isEditing) body.append('_method', 'PUT');
        const response = await fetch(
            isEditing && editing.value
                ? update.url(editing.value.id)
                : store.url(),
            {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': decodeURIComponent(
                        document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
                    ),
                },
                body,
            },
        );

        if (!response.ok) {
            const data = (await response.json().catch(() => null)) as {
                message?: string;
            } | null;
            throw new Error(
                data?.message ??
                    `No se pudo guardar el servicio (${response.status}).`,
            );
        }

        const { servicio } = (await response.json()) as {
            servicio: Servicio;
        };
        if (isEditing && editing.value) {
            Object.assign(editing.value, servicio);
        } else {
            servicios.value.push(servicio);
        }
        toast.success(isEditing ? 'Servicio actualizado.' : 'Servicio creado.');
        modal.value = null;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}

async function deactivate(servicio: Servicio) {
    if (!(await confirm(`Se desactivará "${servicio.nombre}".`))) return;

    try {
        const response = await fetch(destroy.url(servicio.id), {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': decodeURIComponent(
                    document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
                ),
            },
        });
        if (!response.ok) {
            throw new Error('No se pudo desactivar el servicio.');
        }

        servicio.activo = false;
        toast.success('Servicio desactivado.');
    } catch (error) {
        toast.error(
            error instanceof Error
                ? error.message
                : 'No se pudo desactivar el servicio.',
        );
    }
}
</script>

<template>
    <Head title="Servicios" />
    <div class="min-h-full bg-background p-4 text-foreground sm:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header
                class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <p class="mb-2 text-sm font-medium text-primary">
                        Administración
                    </p>
                    <h1 class="text-2xl font-semibold sm:text-3xl">
                        Catálogo de servicios
                    </h1>
                    <p class="mt-2 text-muted-foreground">
                        El administrador puede crear, editar y desactivar
                        servicios.
                    </p>
                </div>
                <AppButton @click="openCreate">
                    <template #icon><Plus class="size-4" /></template>
                    Nuevo servicio
                </AppButton>
            </header>

            <ServiciosTable
                :servicios="servicios"
                @edit="openEdit"
                @deactivate="deactivate"
            />
        </div>
    </div>

    <ServicioFormModal
        :open="modal !== null"
        :editing="modal === 'edit'"
        :servicio="editing"
        :saving="saving"
        @close="modal = null"
        @save="save"
    />
</template>
