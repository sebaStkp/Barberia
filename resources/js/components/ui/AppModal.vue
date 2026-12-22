<script setup lang="ts">
import { onClickOutside, onKeyStroke } from '@vueuse/core';
import { onUnmounted, ref, watch } from 'vue';

const props = defineProps<{ open: boolean; title?: string }>();
const emit = defineEmits<{ close: [] }>();
const panel = ref<HTMLElement | null>(null);

watch(
    () => props.open,
    (open) => document.body.classList.toggle('overflow-hidden', open),
    { immediate: true },
);
onUnmounted(() => document.body.classList.remove('overflow-hidden'));
onKeyStroke('Escape', () => props.open && emit('close'));
onClickOutside(panel, () => props.open && emit('close'));
</script>

<template>
    <Teleport to="body">
        <Transition name="modal">
            <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-sm">
                <section ref="panel" role="dialog" aria-modal="true" :aria-label="title" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-secondary-border bg-secondary-base text-slate-100 shadow-2xl">
                    <header v-if="$slots.header || title" class="flex items-center justify-between border-b border-secondary-border px-6 py-5">
                        <slot name="header"><h2 class="text-lg font-semibold">{{ title }}</h2></slot>
                        <button aria-label="Cerrar" class="text-2xl text-slate-400 hover:text-white" @click="emit('close')">&times;</button>
                    </header>
                    <div class="p-6"><slot /></div>
                    <footer v-if="$slots.footer" class="flex justify-end gap-3 border-t border-secondary-border px-6 py-4"><slot name="footer" /></footer>
                </section>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-enter-active, .modal-leave-active { transition: opacity 0.2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
</style>
