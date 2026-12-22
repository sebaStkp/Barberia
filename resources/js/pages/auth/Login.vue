<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Lock, LogIn, Mail } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Bienvenido de vuelta',
        description: 'Ingresa a tu cuenta para reservar tu próximo corte',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
const empresa = usePage().props.empresa;
</script>

<template>
    <Head title="Iniciar sesión" />

    <div class="relative">
        <!-- Marca -->
        <div class="mb-8 flex flex-col items-center gap-3 text-center">
            <div
                class="flex size-14 items-center justify-center rounded-2xl bg-primary shadow-lg ring-1 shadow-primary/30 ring-primary/40"
            >
                <img
                    :src="empresa.logo_url || '/icono_barber.png'"
                    :alt="
                        empresa.logo_url
                            ? `Logo de ${empresa.nombre_empresa}`
                            : ''
                    "
                    class="size-10 object-contain"
                />
            </div>
            <div class="flex items-center gap-2">
                <span
                    class="h-px w-8 bg-gradient-to-r from-transparent to-primary/60"
                />
                <span
                    class="text-xs font-semibold tracking-[0.3em] text-primary uppercase"
                >
                    {{ empresa.nombre_empresa }}
                </span>
                <span
                    class="h-px w-8 bg-gradient-to-l from-transparent to-primary/60"
                />
            </div>
        </div>

        <!-- Mensaje de estado -->
        <div
            v-if="status"
            class="mb-6 rounded-lg border border-accent-success/30 bg-accent-success/10 px-4 py-3 text-center text-sm font-medium text-accent-success"
        >
            {{ status }}
        </div>

        <!-- Passkey -->
        <PasskeyVerify />

        <div class="my-6 flex items-center gap-3">
            <span class="h-px flex-1 bg-border" />
            <span
                class="text-xs tracking-wider text-muted-foreground uppercase"
            >
                o con tu correo
            </span>
            <span class="h-px flex-1 bg-border" />
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-5">
                <!-- Email -->
                <div class="grid gap-2">
                    <Label for="email" class="text-sm font-medium">
                        Correo electrónico
                    </Label>
                    <div class="group relative">
                        <Mail
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground transition-colors group-focus-within:text-primary"
                        />
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            v-focus
                            :tabindex="1"
                            autocomplete="email"
                            placeholder="tu@correo.com"
                            class="h-11 rounded-xl pl-10 transition-shadow focus-visible:border-primary focus-visible:ring-primary/30"
                        />
                    </div>
                    <InputError :message="errors.email" />
                </div>

                <!-- Contraseña -->
                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password" class="text-sm font-medium">
                            Contraseña
                        </Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-xs font-medium text-primary no-underline hover:text-primary-hover hover:underline"
                            :tabindex="5"
                        >
                            ¿Olvidaste tu contraseña?
                        </TextLink>
                    </div>
                    <div class="group relative">
                        <Lock
                            class="pointer-events-none absolute top-1/2 left-3 z-10 size-4 -translate-y-1/2 text-muted-foreground transition-colors group-focus-within:text-primary"
                        />
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="h-11 rounded-xl pl-10 transition-shadow focus-visible:border-primary focus-visible:ring-primary/30"
                        />
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <!-- Recordarme -->
                <Label
                    for="remember"
                    class="flex w-fit cursor-pointer items-center gap-3 text-sm font-normal text-muted-foreground select-none"
                >
                    <Checkbox
                        id="remember"
                        name="remember"
                        :tabindex="3"
                        class="data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground"
                    />
                    <span>Mantener sesión iniciada</span>
                </Label>

                <!-- Botón -->
                <Button
                    type="submit"
                    class="group mt-2 h-11 w-full rounded-xl bg-primary font-semibold text-primary-foreground shadow-md shadow-primary/25 transition-all hover:bg-primary-hover hover:shadow-primary/20 active:scale-[0.10] disabled:opacity-70"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    <LogIn
                        v-else
                        class="size-4 transition-transform group-hover:translate-x-0.5"
                    />
                    {{ processing ? 'Ingresando...' : 'Iniciar sesión' }}
                </Button>
            </div>

            <!-- Registro -->
            <div
                class="rounded-xl border border-dashed border-border bg-muted/40 px-4 py-3 text-center text-sm text-muted-foreground"
            >
                ¿Primera vez con nosotros?
                <TextLink
                    :href="register()"
                    :tabindex="6"
                    class="font-semibold text-primary no-underline hover:text-primary-hover hover:underline"
                >
                    Crea tu cuenta
                </TextLink>
            </div>
        </Form>
    </div>
</template>
