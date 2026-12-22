<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Select from 'primevue/select';
import BusinessDashboardContent from '@/components/Dashboard/BusinessDashboardContent.vue';
import PersonalDashboardContent from '@/components/Dashboard/PersonalDashboardContent.vue';
import { dashboard } from '@/routes';
import type { DashboardMetrics } from '@/types/dashboard';

const props = defineProps<{
    dashboardMetrics: DashboardMetrics;
    dashboardTab: 'barberia' | 'activity';
    selectedBarberId: number | null;
    barberoOptions: { id: number; name: string }[];
}>();

const selectedBarberId = ref<number | null>(props.selectedBarberId);
const filterLoading = ref(false);
const barberFilterOptions = [
    { id: null, name: 'Todo el equipo' },
    ...props.barberoOptions,
];

watch(
    () => props.selectedBarberId,
    (barberId) => {
        selectedBarberId.value = barberId;
    },
);

function updateBarberFilter(value: unknown): void {
    selectedBarberId.value = typeof value === 'number' ? value : null;
    router.get(
        dashboard({
            query: {
                tab: 'barberia',
                barbero_id: selectedBarberId.value ?? undefined,
            },
        }).url,
        {},
        {
            preserveScroll: true,
            replace: true,
            onStart: () => (filterLoading.value = true),
            onFinish: () => (filterLoading.value = false),
        },
    );
}
</script>

<template>
    <Head title="Panel administrativo" />
    <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
        <nav
            aria-label="Secciones del dashboard"
            class="flex gap-2 border-b border-border"
        >
            <Link
                :href="dashboard({ query: { tab: 'barberia' } }).url"
                class="border-b-2 px-4 py-3 text-sm font-medium"
                :class="
                    dashboardTab === 'barberia'
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground'
                "
                :aria-current="dashboardTab === 'barberia' ? 'page' : undefined"
            >
                Barbería
            </Link>
            <Link
                :href="dashboard({ query: { tab: 'activity' } }).url"
                class="border-b-2 px-4 py-3 text-sm font-medium"
                :class="
                    dashboardTab === 'activity'
                        ? 'border-primary text-primary'
                        : 'border-transparent text-muted-foreground'
                "
                :aria-current="dashboardTab === 'activity' ? 'page' : undefined"
            >
                Mi actividad
            </Link>
        </nav>

        <section v-if="dashboardTab === 'barberia'" class="space-y-6">
            <div class="flex flex-col gap-2 sm:max-w-xs">
                <label for="barber-filter" class="text-sm font-medium">
                    Citas de hoy por barbero
                </label>
                <Select
                    input-id="barber-filter"
                    :model-value="selectedBarberId"
                    :options="barberFilterOptions"
                    option-label="name"
                    option-value="id"
                    :loading="filterLoading"
                    aria-label="Filtrar las citas de hoy por barbero"
                    @update:model-value="updateBarberFilter"
                />
            </div>
            <BusinessDashboardContent :metrics="dashboardMetrics" />
        </section>

        <PersonalDashboardContent
            v-else
            :metrics="dashboardMetrics"
            title="Mi actividad"
            description="Tus ingresos atendidos, citas y clientes."
        />
    </main>
</template>
