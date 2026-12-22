<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Search } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ClienteCard from '@/components/Clientes/ClienteCard.vue';
import ClienteObservacionDialog from '@/components/Clientes/ClienteObservacionDialog.vue';
import ClientesDesktopTable from '@/components/Clientes/ClientesDesktopTable.vue';
import AdminScopeToggle from '@/components/ui/AdminScopeToggle.vue';
import DataTablePagination from '@/components/ui/DataTablePagination.vue';
import { index } from '@/actions/App/Http/Controllers/ClienteController';
import { useToast } from '@/composables/useToast';
import type {
    Cliente,
    ClienteFilters,
    PaginatedClientes,
} from '@/types/cliente';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';

const props = defineProps<{
    clientes: PaginatedClientes;
    filters: ClienteFilters;
    role: string;
}>();
const selectedCliente = ref<Cliente | null>(null);
const isObservationDialogOpen = ref(false);
const search = ref(props.filters.buscar);
const pageSize = ref(props.filters.per_page);
const toast = useToast();
const emptyMessage = computed(() =>
    search.value.trim()
        ? 'No se encontraron clientes con esa búsqueda.'
        : 'Aún no hay clientes relacionados.',
);
const scopeActionLabel = computed(() =>
    props.filters.scope === 'all'
        ? 'Ver mis clientes'
        : 'Ver todos los clientes',
);

watch(
    () => props.filters.buscar,
    (value) => {
        search.value = value;
    },
);

watch(
    () => props.filters.per_page,
    (value) => {
        pageSize.value = value;
    },
);

function visitClients(
    page: number,
    replace = false,
    scope: ClienteFilters['scope'] = props.filters.scope,
): void {
    const query: {
        buscar?: string;
        per_page: number;
        page?: number;
        scope: ClienteFilters['scope'];
    } = {
        per_page: pageSize.value,
        scope,
    };
    const term = search.value.trim();

    if (term) {
        query.buscar = term;
    }

    if (page > 1) {
        query.page = page;
    }

    router.get(index.url(), query, {
        only: ['clientes', 'filters'],
        preserveScroll: true,
        preserveState: true,
        replace,
        onError: () =>
            toast.error('No se pudo actualizar la lista de clientes.'),
    });
}

const debouncedSearch = useDebounceFn(() => visitClients(1, true), 350);

function toggleScope(): void {
    const scope = props.filters.scope === 'all' ? 'mine' : 'all';

    visitClients(1, true, scope);
}

function updatePageSize(size: number): void {
    pageSize.value = size;
    visitClients(1, true);
}

function editObservation(cliente: Cliente): void {
    selectedCliente.value = cliente;
    isObservationDialogOpen.value = true;
}

function updateDialogVisibility(visible: boolean): void {
    isObservationDialogOpen.value = visible;

    if (!visible) {
        selectedCliente.value = null;
    }
}
</script>

<template>
    <section
        class="overflow-hidden rounded-2xl border border-t-2 shadow-xl"
    >
        <div
            class="flex flex-col gap-3 border-b border-border p-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <IconField class="w-full sm:max-w-md">
                <InputIcon>
                    <Search class="size-4 text-muted-foreground" />
                </InputIcon>
                <InputText
                    v-model="search"
                    type="search"
                    maxlength="100"
                    fluid
                    placeholder="Buscar por nombre o teléfono..."
                    aria-label="Buscar clientes por nombre o teléfono"
                    @input="debouncedSearch"
                />
            </IconField>
            <AdminScopeToggle
                v-if="props.role === 'admin'"
                :label="scopeActionLabel"
                @toggle="toggleScope"
            />
            <span class="text-sm text-muted-foreground">
                {{ props.clientes.total }}
                {{ props.clientes.total === 1 ? 'cliente' : 'clientes' }}
            </span>
        </div>

        <ClientesDesktopTable
            :clientes="props.clientes.data"
            :empty-message="emptyMessage"
            @edit-observation="editObservation"
        />

        <div
            v-if="props.clientes.data.length"
            class="divide-y divide-border md:hidden"
        >
            <ClienteCard
                v-for="cliente in props.clientes.data"
                :key="cliente.id"
                :cliente="cliente"
                @edit-observation="editObservation"
            />
        </div>

        <p v-else class="px-6 py-12 text-center text-muted-foreground">
            {{ emptyMessage }}
        </p>

        <DataTablePagination
            :current-page="props.clientes.current_page"
            :last-page="props.clientes.last_page"
            :links="props.clientes.links"
            :page-size="pageSize"
            :total="props.clientes.total"
            @page="visitClients"
            @update:page-size="updatePageSize"
        />

        <ClienteObservacionDialog
            :cliente="selectedCliente"
            :visible="isObservationDialogOpen"
            @update:visible="updateDialogVisibility"
        />
    </section>
</template>
