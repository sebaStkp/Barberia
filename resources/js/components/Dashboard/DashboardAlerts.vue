<script setup lang="ts">
defineProps<{
    alerts: {
        without_schedule: { id: number; name: string }[];
        without_services: { id: number; name: string }[];
    };
}>();
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <h2 class="font-semibold">Alertas de configuración</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <h3 class="mb-2 text-sm text-muted-foreground">Sin horario</h3>
                <ul v-if="alerts.without_schedule.length" class="space-y-2 text-sm">
                    <li v-for="barber in alerts.without_schedule" :key="barber.id">
                        {{ barber.name }}
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    Todos tienen horario configurado.
                </p>
            </div>
            <div>
                <h3 class="mb-2 text-sm text-muted-foreground">Sin servicios activos</h3>
                <ul v-if="alerts.without_services.length" class="space-y-2 text-sm">
                    <li v-for="barber in alerts.without_services" :key="barber.id">
                        {{ barber.name }}
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    Todos tienen servicios asignados.
                </p>
            </div>
        </div>
    </section>
</template>
