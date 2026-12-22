<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ClientesTable from '@/components/Clientes/ClientesTable.vue';
import type { ClienteFilters, PaginatedClientes } from '@/types/cliente';

defineProps<{
    clientes: PaginatedClientes;
    filters: ClienteFilters;
    role: string;
}>();
</script>

<template>
    <Head title="Clientes" />
    <div class="min-h-full bg-background p-4 text-foreground sm:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header>
                <p class="mb-2 text-sm font-medium text-primary">
                    Administración
                </p>
                <h1 class="text-2xl font-semibold sm:text-3xl">
                    {{
                        role === 'admin' && filters.scope === 'all'
                            ? 'Clientes del negocio'
                            : 'Mis clientes'
                    }}
                </h1>
                <p class="mt-2 text-muted-foreground">
                    {{
                        role === 'admin' && filters.scope === 'all'
                            ? 'Clientes relacionados con las citas del negocio.'
                            : 'Clientes relacionados con tus citas.'
                    }}
                </p>
            </header>

            <ClientesTable
                :clientes="clientes"
                :filters="filters"
                :role="role"
            />
        </div>
    </div>
</template>
