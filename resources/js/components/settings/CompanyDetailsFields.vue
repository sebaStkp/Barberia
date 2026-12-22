<script setup lang="ts">
import { Building2 } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import CompanyLocationPicker from '@/components/settings/CompanyLocationPicker.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type CompanyFields = {
    nombre_empresa: string;
    direccion: string;
    latitud: number | null;
    longitud: number | null;
    telefono: string;
    nit: string;
};

const props = defineProps<{
    values: CompanyFields;
    errors: Partial<Record<keyof CompanyFields, string>>;
}>();

const emit = defineEmits<{
    'update:nombre_empresa': [value: string];
    'update:direccion': [value: string];
    'update:latitud': [value: number | null];
    'update:longitud': [value: number | null];
    'update:telefono': [value: string];
    'update:nit': [value: string];
}>();

function asString(value: string | number): string {
    return String(value);
}
</script>

<template>
    <section
        class="space-y-4 rounded-2xl border border-border bg-card p-4 sm:p-6"
    >
        <div class="flex items-center gap-3">
            <Building2 class="size-5 text-primary" />
            <div class="space-y-1">
                <h2 class="text-lg font-semibold">Datos del negocio</h2>
                <p class="text-sm text-muted-foreground">
                    Información de contacto y fiscal que se mostrará en la
                    barbería.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-2 sm:col-span-2">
                <Label for="nombre_empresa">Nombre de la empresa</Label>
                <Input
                    id="nombre_empresa"
                    :model-value="props.values.nombre_empresa"
                    required
                    maxlength="255"
                    autocomplete="organization"
                    @update:model-value="
                        emit('update:nombre_empresa', asString($event))
                    "
                />
                <InputError :message="props.errors.nombre_empresa" />
            </div>
            <CompanyLocationPicker
                class="sm:col-span-2"
                :address="props.values.direccion"
                :latitude="props.values.latitud"
                :longitude="props.values.longitud"
                :errors="{
                    direccion: props.errors.direccion,
                    latitud: props.errors.latitud,
                    longitud: props.errors.longitud,
                }"
                @update:address="emit('update:direccion', $event)"
                @update:latitude="emit('update:latitud', $event)"
                @update:longitude="emit('update:longitud', $event)"
            />
            <div class="space-y-2">
                <Label for="telefono">Teléfono</Label>
                <Input
                    id="telefono"
                    :model-value="props.values.telefono"
                    type="tel"
                    maxlength="40"
                    autocomplete="tel"
                    @update:model-value="
                        emit('update:telefono', asString($event))
                    "
                />
                <InputError :message="props.errors.telefono" />
            </div>
            <div class="space-y-2">
                <Label for="nit">NIT</Label>
                <Input
                    id="nit"
                    :model-value="props.values.nit"
                    maxlength="40"
                    @update:model-value="emit('update:nit', asString($event))"
                />
                <InputError :message="props.errors.nit" />
            </div>
        </div>
    </section>
</template>
