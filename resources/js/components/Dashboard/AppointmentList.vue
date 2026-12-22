<script setup lang="ts">
import { CalendarDays } from 'lucide-vue-next';
import AppointmentCard from '@/components/Dashboard/AppointmentCard.vue';

defineProps<{
    appointments: {
        id: number;
        date: string;
        start_time: string;
        end_time: string;
        status: string;
        total: number;
        client: { name: string; phone: string | null };
        barber?: string | null;
        services: { name: string; price: number }[];
    }[];
    showActions: boolean;
}>();
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <div class="mb-5 flex items-center gap-3">
            <CalendarDays class="size-5 text-primary" />
            <div>
                <h2 class="font-semibold">Citas de hoy</h2>
                <p class="text-sm text-muted-foreground">
                    Hora, cliente, servicios, total y estado.
                </p>
            </div>
        </div>
        <div v-if="appointments.length" class="grid gap-3 lg:grid-cols-2">
            <AppointmentCard
                v-for="appointment in appointments"
                :key="appointment.id"
                :appointment="appointment"
                :show-actions="showActions"
            />
        </div>
        <div v-else class="rounded-xl bg-background p-6 text-center">
            <p class="text-sm text-muted-foreground">No hay citas para hoy.</p>
        </div>
    </section>
</template>
