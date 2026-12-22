<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import BrandIdentityEditor from '@/components/settings/BrandIdentityEditor.vue';
import CompanyDetailsFields from '@/components/settings/CompanyDetailsFields.vue';
import CompanyInteriorImageSection from '@/components/settings/CompanyInteriorImageSection.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { edit, update } from '@/routes/admin/empresa';

type Empresa = {
    nombre_empresa: string;
    direccion: string | null;
    latitud: number | null;
    longitud: number | null;
    telefono: string | null;
    nit: string | null;
    logo_path: string | null;
    logo_url: string | null;
    imagen_interior_path: string | null;
    imagen_interior_url: string | null;
    color_primario: string;
    color_secundario: string;
    color_terciario: string;
};

const props = defineProps<{ empresa: Empresa }>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Configuración de empresa',
                href: edit(),
            },
        ],
    },
});

const form = useForm({
    nombre_empresa: props.empresa.nombre_empresa,
    direccion: props.empresa.direccion ?? '',
    latitud: props.empresa.latitud,
    longitud: props.empresa.longitud,
    telefono: props.empresa.telefono ?? '',
    nit: props.empresa.nit ?? '',
    logo: null as File | null,
    imagen_interior: null as File | null,
    color_primario: props.empresa.color_primario,
    color_secundario: props.empresa.color_secundario,
    color_terciario: props.empresa.color_terciario,
});

function submit(): void {
    form.patch(update.url(), { forceFormData: true });
}
</script>

<template>
    <Head title="Configuración de empresa" />

    <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
        <Heading
            variant="small"
            title="Configuración de Empresa"
            description="Personaliza los datos del negocio y su identidad de marca."
        />

        <form class="space-y-6" @submit.prevent="submit">
            <CompanyDetailsFields
                :values="form"
                :errors="form.errors"
                @update:nombre_empresa="form.nombre_empresa = $event"
                @update:direccion="form.direccion = $event"
                @update:latitud="form.latitud = $event"
                @update:longitud="form.longitud = $event"
                @update:telefono="form.telefono = $event"
                @update:nit="form.nit = $event"
            />

            <CompanyInteriorImageSection
                :image-url="props.empresa.imagen_interior_url"
                :error="form.errors.imagen_interior"
                @update:image="form.imagen_interior = $event"
            />

            <BrandIdentityEditor
                :logo-url="props.empresa.logo_url"
                :name="form.nombre_empresa"
                :colors="{
                    primary: form.color_primario,
                    secondary: form.color_secundario,
                    tertiary: form.color_terciario,
                }"
                :logo-error="form.errors.logo"
                @update:logo="form.logo = $event"
                @update:colors="
                    (colors) => {
                        form.color_primario = colors.primary;
                        form.color_secundario = colors.secondary;
                        form.color_terciario = colors.tertiary;
                    }
                "
            />
            <InputError :message="form.errors.color_primario" />
            <InputError :message="form.errors.color_secundario" />
            <InputError :message="form.errors.color_terciario" />

            <div class="flex justify-end">
                <Button type="submit" :disabled="form.processing">
                    {{
                        form.processing
                            ? 'Guardando...'
                            : 'Guardar configuración'
                    }}
                </Button>
            </div>
        </form>
    </div>
</template>
