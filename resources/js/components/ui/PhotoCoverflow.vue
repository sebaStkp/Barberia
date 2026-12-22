<script setup lang="ts">
import { Check, ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

export interface PhotoCoverflowItem {
    id: number;
    title: string;
    subtitle?: string;
    meta?: string;
    price?: string;
    photo_path?: string | null;
}

const props = withDefaults(defineProps<{
    items: PhotoCoverflowItem[];
    selectedIds?: number[];
    selectable?: boolean;
}>(), {
    selectedIds: () => [],
    selectable: false,
});

const emit = defineEmits<{
    select: [item: PhotoCoverflowItem];
}>();

const activeIndex = defineModel<number>({ default: 0 });
const total = computed(() => props.items.length);

/** Cuántas tarjetas se ven a cada lado de la activa. */
const VISIBLE = 2;
const OPACITY = [1, 0.78, 0.42];
const SHADE = [0, 0.38, 0.62];

/** Convierte una distancia en la posición más corta sobre el círculo: [-total/2, total/2]. */
function wrap(value: number) {
    const n = total.value;
    if (!n) return 0;
    let r = ((value % n) + n) % n;
    if (r > n / 2) r -= n;
    return r;
}

// Índice anterior, para saber qué tarjetas "dan la vuelta" y no animarlas atravesando el centro.
const previousIndex = ref(activeIndex.value);
watch(activeIndex, (_, old) => {
    previousIndex.value = old;
});

function move(direction: number) {
    if (!total.value) return;
    activeIndex.value = (activeIndex.value + direction + total.value) % total.value;
}

function cardStyle(index: number) {
    const offset = wrap(index - activeIndex.value);
    const abs = Math.abs(offset);
    const visible = abs <= VISIBLE;

    // Al avanzar `jump` posiciones, cada tarjeta debería pasar de `before` a `before - jump`.
    // Si en realidad quedó en otro sitio, dio la vuelta al cilindro: se recoloca sin animar
    // el giro (así no cruza por delante de la tarjeta activa).
    const jump = wrap(activeIndex.value - previousIndex.value);
    const before = wrap(index - previousIndex.value);
    const wrapped = before - jump !== offset;

    return {
        '--offset': offset,
        '--opacity': visible ? OPACITY[abs] : 0,
        '--shade': visible ? SHADE[abs] : 1,
        zIndex: 10 - abs,
        pointerEvents: visible ? 'auto' : 'none',
        transitionProperty: wrapped ? 'opacity, box-shadow' : undefined,
    } as Record<string, string | number | undefined>;
}

function select(index: number) {
    if (swiped) {
        swiped = false;
        return;
    }
    activeIndex.value = index;
    emit('select', props.items[index]);
}

// Gestos: deslizar con el dedo o el mouse
let startX = 0;
let swiped = false;
function onPointerDown(event: PointerEvent) {
    startX = event.clientX;
    swiped = false;
}
function onPointerUp(event: PointerEvent) {
    const dx = event.clientX - startX;
    if (Math.abs(dx) > 45) {
        swiped = true;
        move(dx < 0 ? 1 : -1);
        // El "click" posterior al arrastre ya no debe seleccionar nada.
        window.setTimeout(() => (swiped = false), 0);
    }
}

const counter = computed(() => `${String(activeIndex.value + 1).padStart(2, '0')} / ${String(total.value).padStart(2, '0')}`);
</script>

<template>
    <div v-if="items.length" class="coverflow relative mx-auto w-full max-w-6xl" role="region" aria-roledescription="carrusel">
        <div
            class="coverflow-stage relative touch-pan-y select-none outline-none"
            tabindex="0"
            @keydown.left.prevent="move(-1)"
            @keydown.right.prevent="move(1)"
            @pointerdown="onPointerDown"
            @pointerup="onPointerUp"
        >
            <div class="coverflow-glow" aria-hidden="true" />

            <!-- En móvil se desliza con el dedo; las flechas solo aparecen desde sm -->
            <button type="button" aria-label="Anterior" class="absolute left-6 top-1/2 z-40 -mt-6 hidden rounded-full border border-white/15 bg-secondary-base/80 p-3 text-white shadow-xl backdrop-blur transition hover:border-primary-base hover:text-primary-base sm:block" @click="move(-1)">
                <ChevronLeft class="size-5" />
            </button>
            <button type="button" aria-label="Siguiente" class="absolute right-6 top-1/2 z-40 -mt-6 hidden rounded-full border border-white/15 bg-secondary-base/80 p-3 text-white shadow-xl backdrop-blur transition hover:border-primary-base hover:text-primary-base sm:block" @click="move(1)">
                <ChevronRight class="size-5" />
            </button>

            <div class="coverflow-ring">
                <button
                    v-for="(item, index) in items"
                    :key="item.id"
                    type="button"
                    class="coverflow-card flex flex-col overflow-hidden rounded-[1.75rem] border border-white/10 bg-secondary-surface text-left"
                    :class="{ 'is-active': activeIndex === index, 'is-selected': selectable && selectedIds.includes(item.id) }"
                    :style="cardStyle(index)"
                    :aria-label="item.title"
                    :aria-current="activeIndex === index ? 'true' : undefined"
                    @click="select(index)"
                >
                    <img
                        v-if="item.photo_path"
                        :src="`/storage/${item.photo_path}`"
                        :alt="item.title"
                        loading="lazy"
                        draggable="false"
                        class="coverflow-photo absolute inset-0 h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="absolute inset-0 bg-[radial-gradient(circle_at_50%_25%,rgba(245,158,11,0.32),transparent_55%),var(--color-secondary-surface)]"
                    >
                        <!-- La inicial vive en la mitad superior para no chocar con el texto -->
                        <span class="absolute inset-x-0 top-0 flex h-[46%] items-center justify-center text-7xl font-semibold text-primary-base sm:text-8xl">{{ item.title.slice(0, 1) }}</span>
                    </div>

                    <div class="coverflow-fade absolute inset-0" aria-hidden="true" />
                    <div class="coverflow-shade absolute inset-0 bg-secondary-base" aria-hidden="true" />

                    <span v-if="selectable && selectedIds.includes(item.id)" class="absolute right-4 top-4 z-10 inline-flex items-center gap-1 rounded-full bg-primary-base px-3 py-1 text-xs font-semibold text-secondary-base">
                        <Check class="size-3" />Seleccionado
                    </span>

                    <div class="relative z-10 mt-auto p-5 sm:p-6">
                        <p v-if="item.subtitle" class="mb-2 line-clamp-3 text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-primary-light">{{ item.subtitle }}</p>
                        <h3 class="text-xl font-semibold leading-tight text-white sm:text-2xl">{{ item.title }}</h3>
                        <div v-if="item.meta || item.price" class="mt-3 flex items-center justify-between gap-2 border-t border-white/15 pt-3 text-sm text-slate-200">
                            <span>{{ item.meta }}</span>
                            <span v-if="item.price" class="text-base font-semibold text-primary-base">Bs {{ item.price }}</span>
                        </div>
                    </div>
                </button>
            </div>
        </div>

        <div class="mt-3 flex flex-col items-center gap-3">
            <div class="flex flex-wrap justify-center gap-1.5">
                <button v-for="(_, index) in items" :key="index" type="button" :aria-label="`Ir a tarjeta ${index + 1}`" class="h-1.5 rounded-full transition-all" :class="activeIndex === index ? 'w-8 bg-primary-base' : 'w-1.5 bg-secondary-border hover:bg-slate-500'" @click="activeIndex = index" />
            </div>
            <p class="text-xs uppercase tracking-[0.24em] text-slate-500" aria-live="polite">{{ counter }}</p>
        </div>
    </div>
</template>

<style scoped>
.coverflow {
    --w: min(56vw, 230px);
    --h: calc(var(--w) * 1.62);
    --step: 24deg;
    --radius: calc(var(--w) * 2.45);
    --edge: 5%;
}

@media (min-width: 640px) {
    .coverflow {
        --w: 290px;
        --step: 27deg;
        --edge: 9%;
    }
}

/* El escenario aporta la perspectiva; el anillo guarda las tarjetas en 3D. */
.coverflow-stage {
    height: calc(var(--h) + 90px);
    perspective: 1700px;
    overflow: hidden;
    -webkit-mask-image: linear-gradient(to right, transparent, #000 var(--edge), #000 calc(100% - var(--edge)), transparent);
    mask-image: linear-gradient(to right, transparent, #000 var(--edge), #000 calc(100% - var(--edge)), transparent);
}

.coverflow-ring {
    position: absolute;
    inset: 0;
    transform-style: preserve-3d;
    /* Atrasa el cilindro para que la tarjeta activa quede a escala real. */
    transform: translateZ(calc(var(--radius) * -1));
}

/* Resplandor ámbar bajo las tarjetas */
.coverflow-glow {
    position: absolute;
    left: 50%;
    bottom: 22px;
    width: calc(var(--w) * 1.7);
    height: 46px;
    margin-left: calc(var(--w) * -0.85);
    background: radial-gradient(ellipse at center, rgba(245, 158, 11, 0.28), transparent 70%);
    filter: blur(12px);
}

/*
 * Cada tarjeta se centra con margin (NO con translate): así no choca con las utilidades
 * `translate` de Tailwind v4, que son una propiedad aparte de `transform` y se suman.
 */
.coverflow-card {
    position: absolute;
    left: 50%;
    top: 50%;
    width: var(--w);
    height: var(--h);
    margin-left: calc(var(--w) / -2);
    margin-top: calc(var(--h) / -2);
    transform: rotateY(calc(var(--offset) * var(--step))) translateZ(var(--radius));
    opacity: var(--opacity);
    backface-visibility: hidden;
    box-shadow: 0 25px 50px -25px rgba(0, 0, 0, 0.75);
    transition: transform 700ms cubic-bezier(0.22, 1, 0.36, 1), opacity 500ms ease, box-shadow 500ms ease;
    cursor: pointer;
}

.coverflow-card.is-active {
    cursor: default;
    box-shadow: 0 35px 70px -25px rgba(0, 0, 0, 0.85), 0 0 0 1px rgba(245, 158, 11, 0.55), 0 0 60px -12px rgba(245, 158, 11, 0.3);
}

.coverflow-card.is-selected {
    box-shadow: 0 0 0 2px var(--color-primary-base), 0 25px 50px -25px rgba(0, 0, 0, 0.75);
}

.coverflow-card:focus-visible {
    outline: 2px solid var(--color-primary-base);
    outline-offset: 3px;
}

.coverflow-fade {
    background: linear-gradient(to top, rgba(15, 23, 42, 0.96) 0%, rgba(15, 23, 42, 0.72) 30%, rgba(15, 23, 42, 0) 62%);
}

.coverflow-shade {
    opacity: var(--shade);
    transition: opacity 500ms ease;
    pointer-events: none;
}

.coverflow-photo {
    object-position: center 22%;
}

@media (prefers-reduced-motion: reduce) {
    .coverflow-card,
    .coverflow-shade {
        transition-duration: 1ms;
    }
}
</style>