<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue';
import { usePage } from '@inertiajs/vue3';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
const page = usePage();
const empresa = computed(() => page.props.empresa);
</script>

<template>
    <img
        :src="empresa.logo_url || '/icono_barber.png'"
        :alt="empresa.logo_url ? `Logo de ${empresa.nombre_empresa}` : ''"
        :class="className"
        v-bind="$attrs"
    />
</template>
