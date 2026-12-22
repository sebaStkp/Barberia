<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { MessageCircle } from 'lucide-vue-next';
import Button from 'primevue/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';

const props = defineProps<{
    clientName: string;
    whatsappPhone: string | null;
    status: string;
    appointmentDate: string;
    appointmentTime: string;
    services: string[];
}>();
const empresa = usePage().props.empresa;

const canSend = computed(
    () =>
        props.status === 'confirmada' &&
        props.whatsappPhone !== null,
);

const unavailableTooltip = computed(() => {
    if (props.status !== 'confirmada') {
        return 'Solo se pueden enviar recordatorios a citas confirmadas';
    }

    return 'El teléfono no es válido para WhatsApp';
});

const whatsappUrl = computed(() => {
    if (!canSend.value || props.whatsappPhone === null) {
        return null;
    }

    const [year, month, day] = props.appointmentDate
        .slice(0, 10)
        .split('-')
        .map(Number);
    const date = new Intl.DateTimeFormat('es-BO', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(year, month - 1, day));
    const serviceText =
        props.services.length > 0
            ? ` Servicios: ${props.services.join(', ')}.`
            : '';
    const message = `Hola ${props.clientName}, te recordamos tu cita en ${empresa.nombre_empresa} para el ${date} a las ${props.appointmentTime.slice(0, 5)}.${serviceText} ¡Te esperamos!`;

    return `https://wa.me/${props.whatsappPhone}?text=${encodeURIComponent(message)}`;
});
</script>

<template>
    <div class="flex h-9 w-28 items-center justify-center">
        <Button
            v-if="whatsappUrl"
            as="a"
            :href="whatsappUrl"
            target="_blank"
            rel="noopener noreferrer"
            label="Recordar"
            severity="success"
            outlined
            rounded
            size="small"
            :aria-label="`Enviar recordatorio por WhatsApp a ${clientName}`"
        >
            <template #icon>
                <MessageCircle class="size-4" />
            </template>
        </Button>
        <TooltipProvider v-else :delay-duration="0">
            <Tooltip>
                <TooltipTrigger as-child>
                    <span
                        tabindex="0"
                        :aria-label="unavailableTooltip"
                        class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    >
                        —
                    </span>
                </TooltipTrigger>
                <TooltipContent>
                    <p>{{ unavailableTooltip }}</p>
                </TooltipContent>
            </Tooltip>
        </TooltipProvider>
    </div>
</template>
