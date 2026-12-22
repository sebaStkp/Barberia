<script setup lang="ts">
import { ref } from 'vue';
import { Search } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type SearchResult = {
    place_id: number;
    display_name: string;
    lat: string;
    lon: string;
};

const emit = defineEmits<{
    selected: [
        location: { address: string; latitude: number; longitude: number },
    ];
}>();

const query = ref('');
const results = ref<SearchResult[]>([]);
const searching = ref(false);
const searchError = ref<string | null>(null);

function isSearchResult(value: unknown): value is SearchResult {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const result = value as Record<string, unknown>;

    return (
        typeof result.place_id === 'number' &&
        typeof result.display_name === 'string' &&
        typeof result.lat === 'string' &&
        typeof result.lon === 'string'
    );
}

async function searchLocation(): Promise<void> {
    const searchTerm = query.value.trim();

    if (!searchTerm) {
        searchError.value = 'Escribe una dirección o lugar para buscar.';
        results.value = [];

        return;
    }

    searching.value = true;
    searchError.value = null;
    results.value = [];

    try {
        const parameters = new URLSearchParams({
            q: searchTerm,
            format: 'jsonv2',
            limit: '5',
            'accept-language': 'es',
        });
        const response = await fetch(
            `https://nominatim.openstreetmap.org/search?${parameters}`,
            {
                headers: {
                    Accept: 'application/json',
                    'Accept-Language': 'es',
                },
            },
        );

        if (!response.ok) {
            throw new Error('El servicio de búsqueda no está disponible.');
        }

        const data: unknown = await response.json();

        if (!Array.isArray(data) || !data.every(isSearchResult)) {
            throw new Error('El servicio devolvió resultados no válidos.');
        }

        results.value = data;

        if (results.value.length === 0) {
            searchError.value = 'No se encontraron ubicaciones.';
        }
    } catch (error) {
        searchError.value =
            error instanceof Error
                ? error.message
                : 'No se pudo buscar la ubicación. Inténtalo nuevamente.';
    } finally {
        searching.value = false;
    }
}

function chooseResult(result: SearchResult): void {
    const latitude = Number(result.lat);
    const longitude = Number(result.lon);

    if (
        !Number.isFinite(latitude) ||
        !Number.isFinite(longitude) ||
        latitude < -90 ||
        latitude > 90 ||
        longitude < -180 ||
        longitude > 180
    ) {
        searchError.value =
            'La ubicación encontrada no tiene coordenadas válidas.';

        return;
    }

    emit('selected', {
        address: result.display_name.slice(0, 255),
        latitude,
        longitude,
    });
    results.value = [];
    query.value = result.display_name;
}
</script>

<template>
    <div class="space-y-2">
        <Label for="location-search">Buscar en OpenStreetMap</Label>
        <div class="flex gap-2">
            <Input
                id="location-search"
                v-model="query"
                type="search"
                placeholder="Ej. Av. Heroínas, Cochabamba"
                :disabled="searching"
                @keydown.enter.prevent="searchLocation"
            />
            <Button
                type="button"
                variant="outline"
                :disabled="searching"
                :aria-label="
                    searching ? 'Buscando ubicación' : 'Buscar ubicación'
                "
                @click="searchLocation"
            >
                <Search class="size-4" />
                {{ searching ? 'Buscando...' : 'Buscar' }}
            </Button>
        </div>
        <p class="text-xs text-muted-foreground">
            La búsqueda se envía al servicio de OpenStreetMap solo cuando
            presionas Buscar.
        </p>

        <ul
            v-if="results.length"
            class="max-h-48 space-y-2 overflow-y-auto rounded-xl border border-border p-2"
            aria-label="Resultados de búsqueda"
        >
            <li v-for="result in results" :key="result.place_id">
                <button
                    type="button"
                    class="w-full rounded-lg px-3 py-2 text-left text-sm text-foreground transition hover:bg-muted"
                    @click="chooseResult(result)"
                >
                    {{ result.display_name }}
                </button>
            </li>
        </ul>

        <p v-if="searchError" class="text-sm text-destructive" role="alert">
            {{ searchError }}
        </p>
    </div>
</template>
