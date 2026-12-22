---
name: ui-design-system
description: Sistema de diseño UI/UX del proyecto (PrimeVue estilizado con preset propio + Lucide + Tailwind v4 + tokens de app.css). Usar siempre al crear o modificar vistas, páginas Vue, tablas, formularios, modales o componentes visuales en resources/js/.
---

# Sistema de diseño UI/UX

La interfaz es oscura (pizarra + ámbar). Antes de escribir una vista, abre `resources/js/pages/Citas.vue`
como referencia de patrón: filtros arriba, tabla en escritorio, tarjetas en móvil, estado con etiquetas.

## 1. Stack (verificar antes de escribir)
- **PrimeVue en modo ESTILIZADO** con el preset `Barberia` (`resources/js/lib/primevue.ts`).
  NUNCA `unstyled: true` global ni `unstyled` en componentes sueltos: sin tema, Select/DatePicker/Paginator salen rotos.
- Componentes UI: `DataTable`, `Column`, `Select`, `DatePicker`, `InputText`, `IconField`, `InputIcon`, `Button`,
  `Tag`, `Dialog`, `Paginator`, `Toast`, `Skeleton`. Prohibido `<input type="date">`, `<select>` nativos.
- Iconos: un único paquete de Lucide (el que esté en package.json; hoy `lucide-vue-next`). Sin `pi pi-*`.
- Siempre que un `InputText` de PrimeVue lleve un icono de Lucide dentro (por ejemplo, un buscador), envolver ambos con
  `IconField` e `InputIcon`. No usar un `div` con posición absoluta ni padding manual para colocar el icono.
  ```vue
  <IconField class="w-full">
      <InputIcon>
          <Search class="size-4" />
      </InputIcon>
      <InputText v-model="search" fluid placeholder="Buscar..." />
  </IconField>
  ```
- Tailwind v4 solo para layout, espaciado y tipografía. `<style>` únicamente si una utilidad no alcanza (3D, máscaras).

## 2. Colores
Prohibido hexadecimales y colores de paleta (`amber-500`, `slate-900`, `bg-white`) en componentes Vue.
Usar SOLO estos tokens (existen en app.css; si necesitas otro, agrégalo ahí primero):

| Uso | Clases |
|---|---|
| Fondo de página | `bg-background` `text-foreground` |
| Tarjetas / paneles | `bg-card` `border-border` |
| Texto secundario | `text-muted-foreground` |
| Acción principal / acento | `bg-primary` `text-primary` `text-primary-foreground` `hover:bg-primary-hover` |
| Peligro | `text-destructive` `bg-destructive` |

No mezclar con la familia `*-base` / `secondary-*` (legado): una sola familia por vista.
Los colores de estado de PrimeVue se eligen con `severity` (success, info, warn, danger, secondary), nunca con clases.
Para cambiar el aspecto de PrimeVue se edita el preset, no se pisa con clases en cada vista.
Las acciones con icono no deben usar todas el mismo color primario: elige el color según su intención usando los
tokens registrados o `severity` de PrimeVue (por ejemplo, secondary para una acción neutral, success para asignar,
warn para editar con acento naranja y danger para desactivar o eliminar). En `AppButton`, usa `variant="primary"` para
mantener el mismo acento naranja en las acciones de edición. Reserva primary para la acción principal y no inventes colores.

## 3. Anatomía de página
- Contenedor `mx-auto max-w-7xl space-y-6 p-4 sm:p-8`.
- Cabecera: etiqueta (`text-sm text-primary`) + título (`text-2xl sm:text-3xl font-semibold`) + descripción atenuada.
- Panel: `rounded-2xl border border-border bg-card`; filtros arriba con `border-b`, paginador abajo con `border-t`.
- Espaciado solo de la escala 2/3/4/6/8. Un único elemento primario por vista.

## 4. Tablas (DataTable)
- Los estilos de celda se pasan por `pt.column` o en cada `Column` (`:pt`), NUNCA `headerCell`/`bodyCell` en el `pt` raíz del DataTable: se ignoran.
- Fecha y hora en UNA columna: fecha en normal, horario debajo atenuado con `tabular-nums`. Sin monoespaciada ni acento en texto pequeño.
- Estado = un solo `Select` que muestra una `Tag` con severidad (no una columna "Estado" y otra "Actualizar").
- Valores vacíos ("Sin asignar") en cursiva atenuada.
- Contadores y etiquetas cortas con `whitespace-nowrap`; selects con ancho fijo (`w-44`) o `fluid`.
- Móvil (<768px): lista de tarjetas (`md:hidden`), tabla `hidden md:block`. Prohibido `min-w-[980px]` con scroll horizontal.
- Paginación: `Paginator` con `v-model:first` / `v-model:rows`, compartido entre tabla y tarjetas.

## 5. Filtros y formularios
- Búsqueda: `IconField` + `InputIcon` + `InputText fluid`. Placeholders cortos (caben en 375px).
- Fechas: `DatePicker` (formato `dd/mm/yy`, `show-button-bar`). Convertir a texto con fecha LOCAL (`getFullYear/getMonth/getDate`), nunca `toISOString()`.
- Etiqueta visible o `aria-label` en todo control. `fluid` en formularios.

## 6. Feedback
- `:loading` en botones al guardar; `Toast` al crear/editar/cancelar; estado vacío con icono + texto; `Skeleton` al cargar.
- Cambios de estado: actualización optimista y reversión con Toast de error si falla.

## 7. Verificación obligatoria antes de terminar
Abrir la vista a 375px y a 1280px y comprobar: nada toca el borde del contenedor, nada se parte en dos líneas
sin querer (contadores, chevrons de Select), no hay scroll horizontal, los desplegables se leen sobre fondo oscuro.