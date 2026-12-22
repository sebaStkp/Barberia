<script setup lang="ts">
import { MapPin, X } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import OpenStreetMapSearch from '@/components/settings/OpenStreetMapSearch.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCompanyLocationMap } from '@/composables/useCompanyLocationMap';

const props = defineProps<{
    address: string;
    latitude: number | null;
    longitude: number | null;
    errors: {
        direccion?: string;
        latitud?: string;
        longitud?: string;
    };
}>();

const emit = defineEmits<{
    'update:address': [value: string];
    'update:latitude': [value: number | null];
    'update:longitude': [value: number | null];
}>();

const { mapContainer, selectLocation, clearLocation } = useCompanyLocationMap(
    () => props.latitude,
    () => props.longitude,
    (latitude, longitude) => {
        emit('update:latitude', latitude);
        emit('update:longitude', longitude);
    },
);

function chooseSearchResult(location: {
    address: string;
    latitude: number;
    longitude: number;
}): void {
    emit('update:address', location.address);
    selectLocation(location.latitude, location.longitude);
}
</script>

<template>
    <section class="space-y-3">
        <div class="space-y-2">
            <Label for="direccion">Dirección o referencia</Label>
            <Input
                id="direccion"
                :model-value="props.address"
                maxlength="255"
                autocomplete="street-address"
                @update:model-value="emit('update:address', String($event))"
            />
            <InputError :message="props.errors.direccion" />
        </div>

        <OpenStreetMapSearch @selected="chooseSearchResult" />

        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="flex items-center gap-2 text-sm text-muted-foreground">
                <MapPin class="size-4 text-primary" />
                Haz clic en el mapa o arrastra el marcador para ajustar el
                punto.
            </p>
            <Button
                v-if="props.latitude !== null && props.longitude !== null"
                type="button"
                variant="ghost"
                size="sm"
                @click="clearLocation"
            >
                <X class="size-4" />
                Quitar marcador
            </Button>
        </div>

        <div
            ref="mapContainer"
            class="h-72 w-full overflow-hidden rounded-xl border border-border sm:h-80"
            role="application"
            aria-label="Mapa para seleccionar la ubicación del negocio"
        />

        <p
            v-if="props.latitude !== null && props.longitude !== null"
            class="text-xs text-muted-foreground tabular-nums"
        >
            Ubicación seleccionada: {{ props.latitude.toFixed(5) }},
            {{ props.longitude.toFixed(5) }}
        </p>
        <InputError :message="props.errors.latitud || props.errors.longitud" />
    </section>
</template>
