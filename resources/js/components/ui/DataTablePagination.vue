<script setup lang="ts">
import { ChevronLeft, ChevronRight } from "lucide-vue-next";
import Button from "primevue/button";
import Select from "primevue/select";

interface Link {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    links?: Link[];
    currentPage?: number;
    lastPage?: number;
    pageSize: number;
    total?: number;
}>();
const emit = defineEmits<{ page: [number]; "update:pageSize": [number] }>();
const pageSizeOptions = [10, 15, 25, 50];

function go(page: number) {
    if (
        page >= 1 &&
        page <= (props.lastPage ?? 1) &&
        page !== props.currentPage
    )
        emit("page", page);
}
</script>

<template>
    <div
        class="flex flex-col gap-3 border-t border-border px-4 py-4 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
    >
        <span>{{ total ?? 0 }} registros</span>
        <div class="flex items-center gap-2">
            <label for="page-size">Filas</label>
            <Select
                id="page-size"
                :model-value="pageSize"
                :options="pageSizeOptions"
                class="rounded-md border border-border bg-card px-2 py-1 text-foreground"
                @update:model-value="emit('update:pageSize', $event)"
            />
            <Button
    v-if="links?.length"
    :disabled="(currentPage ?? 1) <= 1 || !links[0]?.url"
    aria-label="Página anterior"
    class="rounded-md p-2 text-muted-foreground hover:bg-secondary disabled:opacity-40"
    @click="go((currentPage ?? 1) - 1)"
>
    <ChevronLeft class="size-4" />
</Button>
            
            <Button
    v-if="links?.length"
    :disabled="(currentPage ?? 1) >= (lastPage ?? 1) || !links[links.length - 1]?.url"
    aria-label="Página siguiente"
    class="rounded-md p-2 text-muted-foreground hover:bg-secondary disabled:opacity-40"
    @click="go((currentPage ?? 1) + 1)"
>
    <ChevronRight class="size-4" />
</Button>
        </div>
    </div>
</template>
