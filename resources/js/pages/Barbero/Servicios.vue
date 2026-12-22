<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useToast } from '@/composables/useToast';
import { store as saveServices } from '@/routes/barbero/servicios';
interface Servicio { id: number; nombre: string; descripcion?: string; duracion_minutos: number; precio: string }
const props = defineProps<{ servicios: Servicio[]; seleccionados: number[] }>();
const selected = ref([...props.seleccionados]);
const saving = ref(false);
const toast = useToast();

function errorMessage(error: unknown): string {
    return error instanceof Error ? error.message : 'No se pudieron guardar los servicios.';
}

async function save() {
    saving.value = true;
    try {
        const response = await fetch(saveServices.url(), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? ''),
            },
            body: JSON.stringify({ servicios_ids: selected.value }),
        });

        if (!response.ok) {
            const data = await response.json().catch(() => null) as { message?: string; mensaje?: string } | null;
            throw new Error(data?.message ?? data?.mensaje ?? 'No se pudieron guardar los servicios.');
        }

        toast.success('Tus servicios fueron actualizados.');
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <Head title="Mis servicios" />
    <div class="space-y-6 p-6"><div><h1 class="text-2xl font-semibold">Mis servicios</h1><p class="text-muted-foreground">Elige los servicios que realizas. No puedes crear nuevos.</p></div><div class="grid gap-3 md:grid-cols-2"><label v-for="servicio in servicios" :key="servicio.id" class="flex cursor-pointer items-center gap-3 rounded-xl border bg-card p-5"><input v-model="selected" type="checkbox" :value="servicio.id" class="size-4 accent-primary" /><span class="flex-1"><strong>{{ servicio.nombre }}</strong><small class="block text-muted-foreground">{{ servicio.duracion_minutos }} min · Bs {{ servicio.precio }}</small></span><AppBadge v-if="selected.includes(servicio.id)" variant="success">Asignado</AppBadge></label></div><AppButton :loading="saving" @click="save">Guardar asignación</AppButton></div>
</template>
