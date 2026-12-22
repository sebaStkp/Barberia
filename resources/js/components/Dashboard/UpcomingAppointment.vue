<script setup lang="ts">
import { MessageCircle, Scissors } from 'lucide-vue-next';
import Button from 'primevue/button';
import Tag from 'primevue/tag';
import { formatBs, formatDate, formatTime, statusLabel, statusSeverity } from '@/lib/dashboard';

defineProps<{
    appointment: {
        id: number;
        date: string;
        start_time: string;
        end_time: string;
        status: string;
        total: number;
        client: { name: string; phone: string | null; whatsapp_phone: string | null };
        services: { name: string; price: number }[];
    } | null;
}>();
</script>

<template>
    <section class="rounded-2xl border border-primary/40 bg-card p-4 sm:p-6">
        <div class="mb-4 flex items-center gap-2 text-primary">
            <Scissors class="size-5" />
            <p class="text-sm font-medium">Próxima cita</p>
        </div>
        <div v-if="appointment" class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
            <div class="space-y-2">
                <h2 class="text-xl font-semibold">{{ appointment.client.name }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ formatDate(appointment.date) }} ·
                    {{ formatTime(appointment.start_time) }}–{{ formatTime(appointment.end_time) }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ appointment.services.map((service) => service.name).join(', ') || 'Sin servicios registrados' }}
                    · {{ formatBs(appointment.total) }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <Tag
                    :value="statusLabel(appointment.status)"
                    :severity="statusSeverity(appointment.status)"
                />
                <a
                    v-if="appointment.client.whatsapp_phone"
                    :href="`https://wa.me/${appointment.client.whatsapp_phone}`"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex"
                >
                    <Button label="WhatsApp" severity="success">
                        <template #icon><MessageCircle class="size-4" /></template>
                    </Button>
                </a>
                <span v-else class="text-xs text-muted-foreground">
                    Sin teléfono válido para WhatsApp
                </span>
            </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">
            No tienes próximas citas confirmadas.
        </p>
    </section>
</template>
