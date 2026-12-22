<!DOCTYPE html>
@php($empresa = \App\Models\EmpresaConfiguracion::cached())
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-app-name="{{ $empresa['nombre_empresa'] }}"
    style="
        --color-primary-base: {{ $empresa['color_primario'] }};
        --color-primary: {{ $empresa['color_primario'] }};
        --primary: {{ $empresa['color_primario'] }};
        --color-primary-hover: color-mix(in srgb, {{ $empresa['color_primario'] }} 85%, black);
        --color-primary-light: color-mix(in srgb, {{ $empresa['color_primario'] }} 35%, white);
        --color-secondary-base: {{ $empresa['color_secundario'] }};
        --background: {{ $empresa['color_secundario'] }};
        --sidebar-background: {{ $empresa['color_secundario'] }};
        --sidebar: {{ $empresa['color_secundario'] }};
        --color-tertiary-base: {{ $empresa['color_terciario'] }};
        --color-secondary-surface: {{ $empresa['color_terciario'] }};
        --card: {{ $empresa['color_terciario'] }};
        --popover: {{ $empresa['color_terciario'] }};
        --muted: {{ $empresa['color_terciario'] }};
        --secondary: {{ $empresa['color_terciario'] }};
        --color-secondary: {{ $empresa['color_terciario'] }};
        --tertiary: {{ $empresa['color_terciario'] }};
    "
    @class(['dark' => ($appearance ?? 'system') == 'dark'])
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="{{ $empresa['logo_url'] ?? '/icono_barber.png' }}" type="image/png">
        <link rel="apple-touch-icon" href="{{ $empresa['logo_url'] ?? '/icono_barber.png' }}">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ $empresa['nombre_empresa'] }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
