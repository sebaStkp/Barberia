<script setup lang="ts">
import { formatBs } from '@/lib/dashboard';
import type { ReportData } from '@/types/reports';

defineProps<{
    services: ReportData['services'];
}>();
</script>

<template>
    <section class="rounded-2xl border border-border bg-card p-4 sm:p-6">
        <header class="mb-4">
            <h2 class="font-semibold">Rendimiento por servicio</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Ranking de visitas atendidas y participación en ingresos.
            </p>
        </header>

        <div v-if="services.length" class="space-y-4">
            <article
                v-for="(service, index) in services"
                :key="service.id ?? service.name"
                class="space-y-2"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-background text-xs font-semibold text-muted-foreground"
                        >
                            {{ index + 1 }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-medium">
                                {{ service.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ service.visits }}
                                {{
                                    service.visits === 1 ? 'visita' : 'visitas'
                                }}
                                atendidas
                            </p>
                        </div>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="font-medium tabular-nums">
                            {{ formatBs(service.revenue) }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ service.revenue_percent }}%
                        </p>
                    </div>
                </div>
                <div
                    class="ml-10 h-2 overflow-hidden rounded-full bg-background"
                    role="progressbar"
                    :aria-label="`${service.name}: ${service.revenue_percent}% de los ingresos`"
                    :aria-valuenow="service.revenue_percent"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div
                        class="h-full rounded-full bg-primary"
                        :style="{
                            width: `${Math.min(service.revenue_percent, 100)}%`,
                        }"
                    />
                </div>
            </article>
        </div>
        <p
            v-else
            class="rounded-xl bg-background p-4 text-sm text-muted-foreground"
        >
            No hay servicios atendidos en este periodo.
        </p>
    </section>
</template>
