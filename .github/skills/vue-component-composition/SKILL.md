---
name: vue-component-composition
description: Reglas de modularización y composición de componentes Vue 3. Usar siempre al crear o editar páginas en resources/js/Pages/ o componentes en resources/js/Components/ para evitar archivos monolíticos y dividir la UI en componentes hijos reutilizables.
---

# Modularización y Composición de Componentes Vue

Evita a toda costa páginas o componentes monolíticos con cientos de líneas de código. Divide siempre la interfaz en piezas pequeñas, claras y reutilizables siguiendo estas reglas:

## 1. Regla de Separación (Páginas vs. Componentes Hijos)
- **Páginas (`resources/js/Pages/...`):** Actúan únicamente como contenedores orquestadores. Reciben las props de Inertia, manejan el estado de alto nivel y ensamblan componentes hijos. Nunca deben contener formularios extensos, tablas complejas ni modales completos escritos directamente en su `<template>`.
- **Componentes de dominio (`resources/js/Components/<Modulo>/...`):** Extrae cada bloque visual con responsabilidad propia a su propio archivo `.vue` (ej. `ServiceFormModal.vue`, `BarberCard.vue`, `TimeSlotPicker.vue`, `AppointmentSummary.vue`).
- **Componentes base reutilizables (`resources/js/Components/UI/...`):** Si un patrón visual se repite en dos o más módulos (ej. encabezados de sección, tarjetas de métricas, estados vacíos, confirmaciones de borrado), extráelo como componente genérico.

## 2. Cuándo crear un componente hijo nuevo (Obligatorio)
Crea e importa un componente hijo separado siempre que se cumpla alguna de estas condiciones:
1. Un archivo `.vue` supera aproximadamente las **120–150 líneas** de código.
2. Existe un **modal o drawer** (crear, editar, ver detalle, confirmar).
3. Existe un **formulario** con múltiples campos y validaciones.
4. Existe una **tarjeta o ítem de lista/grid** que se renderiza dentro de un `v-for`.
5. Existe una **sección independiente** dentro de una página (ej. filtros de búsqueda, selector de fechas, resumen de pago).

## 3. Comunicación limpia entre Padre e Hijo
- **Props hacia abajo:** Define las props de forma explícita y tipada con `defineProps<{ ... }>()` (o validaciones de tipo claras). Nunca mutes una prop directamente dentro del hijo.
- **Eventos hacia arriba:** Usa `defineEmits<{ ... }>()` (o `defineModel()` para inputs/modales bidireccionales) para comunicar acciones al componente padre (`@saved`, `@closed`, `@selected`).
- **Importación directa:** Importa los componentes hijos explícitamente en `<script setup>` desde `@/Components/...` usando nombres descriptivos en PascalCase.