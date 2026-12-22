import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Map as LeafletMap, Marker as LeafletMarker } from 'leaflet';
import type { Ref } from 'vue';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

const DEFAULT_CENTER: [number, number] = [-17.3935, -66.157];

export function useCompanyLocationMap(
    latitude: () => number | null,
    longitude: () => number | null,
    onSelect: (latitude: number | null, longitude: number | null) => void,
): {
    mapContainer: Ref<HTMLDivElement | null>;
    selectLocation: (latitude: number, longitude: number) => void;
    clearLocation: () => void;
} {
    const mapContainer = ref<HTMLDivElement | null>(null);
    let leaflet: typeof import('leaflet') | null = null;
    let map: LeafletMap | null = null;
    let marker: LeafletMarker | null = null;
    let isMounted = true;

    function drawMarker(selectedLatitude: number, selectedLongitude: number) {
        if (!map || !leaflet) {
            return;
        }

        if (!marker) {
            marker = leaflet
                .marker([selectedLatitude, selectedLongitude], {
                    draggable: true,
                    icon: leaflet.icon({
                        iconRetinaUrl: markerIcon2x,
                        iconUrl: markerIcon,
                        shadowUrl: markerShadow,
                        iconSize: [25, 41],
                        iconAnchor: [12, 41],
                        popupAnchor: [1, -34],
                        tooltipAnchor: [16, -28],
                        shadowSize: [41, 41],
                    }),
                })
                .addTo(map);

            marker.on('dragend', () => {
                const position = marker?.getLatLng();

                if (position) {
                    onSelect(position.lat, position.lng);
                }
            });

            return;
        }

        marker.setLatLng([selectedLatitude, selectedLongitude]);
    }

    function selectLocation(
        selectedLatitude: number,
        selectedLongitude: number,
    ): void {
        drawMarker(selectedLatitude, selectedLongitude);
        onSelect(selectedLatitude, selectedLongitude);
    }

    function clearLocation(): void {
        marker?.remove();
        marker = null;
        map?.setView(DEFAULT_CENTER, 13);
        onSelect(null, null);
    }

    onMounted(async () => {
        leaflet = await import('leaflet');

        if (!isMounted || !mapContainer.value) {
            return;
        }

        const selectedLatitude = latitude();
        const selectedLongitude = longitude();
        const hasLocation =
            selectedLatitude !== null && selectedLongitude !== null;

        map = leaflet
            .map(mapContainer.value)
            .setView(
                hasLocation
                    ? [selectedLatitude, selectedLongitude]
                    : DEFAULT_CENTER,
                hasLocation ? 16 : 13,
            );

        leaflet
            .tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution:
                    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            })
            .addTo(map);

        if (hasLocation) {
            drawMarker(selectedLatitude, selectedLongitude);
        }

        map.on('click', (event) => {
            selectLocation(event.latlng.lat, event.latlng.lng);
        });
    });

    watch(
        () => [latitude(), longitude()] as const,
        ([selectedLatitude, selectedLongitude]) => {
            if (selectedLatitude !== null && selectedLongitude !== null) {
                drawMarker(selectedLatitude, selectedLongitude);
            } else if (marker) {
                marker.remove();
                marker = null;
            }
        },
    );

    onBeforeUnmount(() => {
        isMounted = false;
        map?.remove();
        map = null;
        marker = null;
    });

    return { mapContainer, selectLocation, clearLocation };
}
