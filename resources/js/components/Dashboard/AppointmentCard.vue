<script setup lang="ts">
import { ref, watch } from 'vue';
import Tag from 'primevue/tag';
import AppointmentActions from '@/components/Dashboard/AppointmentActions.vue';
import { formatBs, formatTime, statusLabel, statusSeverity } from '@/lib/dashboard';

const props = defineProps<{
    appointment: {
        id: number;
        date: string;
        start_time: string;
        end_time: string;
        status: string;
        total: number;
        client: { name: string; phone: string | null };
        barber?: string | null;
        services: { name: string; price: number }[];
    };
    showActions: boolean;
}>();

const displayedStatus = ref(props.appointment.status);

watch(
    () => props.appointment.status,
    (status) => {
        displayedStatus.value = status;
    },
);
</script>

<template>
    <article class="space-y-3 rounded-xl border border-border bg-background p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-medium">{{ appointment.client.name }}</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ formatTime(appointment.start_time) }}–{{ formatTime(appointment.end_time) }}
                    <span v-if="appointment.barber"> · {{ appointment.barber }}</span>
                </p>
            </div>
            <Tag
                :value="statusLabel(displayedStatus)"
                :severity="statusSeverity(displayedStatus)"
            />
        </div>
        <p class="text-sm text-muted-foreground">
            {{ appointment.services.map((service) => service.name).join(', ') || 'Sin servicios registrados' }}
        </p>
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs text-muted-foreground">Total de la cita</span>
            <span class="font-semibold tabular-nums">{{ formatBs(appointment.total) }}</span>
        </div>
        <AppointmentActions
            v-if="showActions"
            :appointment-id="appointment.id"
            :initial-status="appointment.status"
            @status-change="displayedStatus = $event"
        />
    </article>
</template>
