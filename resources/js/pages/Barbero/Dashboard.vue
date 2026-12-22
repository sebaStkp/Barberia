<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PersonalDashboardContent from '@/components/Dashboard/PersonalDashboardContent.vue';
import type { DashboardMetrics } from '@/types/dashboard';

defineProps<{
    dashboardMetrics: DashboardMetrics;
}>();
</script>

<template>
    <Head title="Mi actividad" />
    <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
        <PersonalDashboardContent
            :metrics="dashboardMetrics"
            title="Mi actividad"
            description="Tus ingresos atendidos, citas y clientes."
        />
    </main>
</template>
