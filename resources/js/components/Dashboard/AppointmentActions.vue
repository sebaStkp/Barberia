<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import { cambiarEstado } from '@/actions/App/Http/Controllers/CitaController';
import { useToast } from '@/composables/useToast';
import { statusLabel } from '@/lib/dashboard';

const props = defineProps<{
    appointmentId: number;
    initialStatus: string;
}>();

const emit = defineEmits<{
    statusChange: [status: string];
}>();

const status = ref(props.initialStatus);
const loading = ref(false);
const toast = useToast();
const isActionable = computed(
    () => loading.value || status.value === 'confirmada',
);

watch(
    () => props.initialStatus,
    (updatedStatus) => {
        status.value = updatedStatus;
    },
);

async function updateStatus(nextStatus: string): Promise<void> {
    const previousStatus = status.value;
    status.value = nextStatus;
    emit('statusChange', nextStatus);
    loading.value = true;

    try {
        const response = await fetch(cambiarEstado.url(props.appointmentId), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': decodeURIComponent(
                    document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
                ),
            },
            body: JSON.stringify({ estado: nextStatus }),
        });
        const result = (await response.json().catch(() => null)) as {
            error?: string;
            message?: string;
        } | null;

        if (!response.ok) {
            throw new Error(
                result?.error ??
                    result?.message ??
                    'No se pudo actualizar el estado de la cita.',
            );
        }

        toast.success(
            `Cita marcada como ${statusLabel(nextStatus).toLowerCase()}.`,
        );
        router.reload({ only: ['dashboardMetrics'] });
    } catch (error) {
        status.value = previousStatus;
        emit('statusChange', previousStatus);
        toast.error(
            error instanceof Error
                ? error.message
                : 'No se pudo actualizar el estado de la cita.',
        );
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div v-if="isActionable" class="flex flex-wrap gap-2">
        <Button
            label="Atendida"
            size="small"
            severity="success"
            :loading="loading && status === 'completada'"
            :disabled="loading"
            @click="updateStatus('completada')"
        />
        <Button
            label="Cancelar"
            size="small"
            severity="warn"
            :loading="loading && status === 'cancelada'"
            :disabled="loading"
            @click="updateStatus('cancelada')"
        />
        <Button
            label="No asistió"
            size="small"
            severity="secondary"
            :loading="loading && status === 'no_asistio'"
            :disabled="loading"
            @click="updateStatus('no_asistio')"
        />
    </div>
</template>
