# F3-T5 · Vistas de donaciones y entrada en sidebar

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `8bc3fc7`
- **Tipo:** vistas + navegación + títulos/breadcrumbs

## Alcance ejecutado

1. `donations/index`: filtros por texto (donante/descripción), estado y tipo;
   paginación de 15; badges de estado (`RECIBIDA` warning, `ACEPTADA` success,
   `RECHAZADA` danger); importe formateado solo para monetarias.
2. `donations/create`: formulario con donante, tipo, fecha, descripción y
   observaciones; bloque de importe/moneda condicionado con Alpine
   (`x-model` + `x-show` + `x-cloak`), sin JS adicional.
3. `donations/show`: datos completos, panel de decisión exclusivo del Director
   con justificación obligatoria al rechazar, resultado de la decisión y
   ejemplares vinculados.
4. Sidebar: entrada **Donaciones** dentro de **Circulación** según ADR-0001 D5,
   con gate `register_donations`; el acordeón abre también en `donations.*`.
5. `AppLayout`: títulos y breadcrumbs de las tres rutas nuevas.
   - `donations.index` → `Gestión de donaciones`
   - `donations.create` → `Registrar donación`
   - `donations.show` → `Detalle de la donación`
   - Sección: `Circulación › Donaciones`.

Todas las vistas usan `x-page-header`, `x-panel`, `x-status-badge`,
`x-empty-state` y `x-action-link`, con tokens institucionales; sin hex sueltos.

## Decisiones tomadas

- **Bloque monetario con Alpine:** se oculta para `BIBLIOGRAFICA`/`ARTICULOS` y
  se marca `required` solo en `MONETARIA`. El servidor revalida siempre.
- **Badges:** estado de donación con `x-status-badge`; el tipo monetario usa
  variante `info` para distinguirlo.
- **Puente F3-T5 → F3-T6:** `DonationController::show()` carga `bookCopies`
  solo si existe `book_copies.donation_id` (aún no creada en T5). La vista
  muestra un estado vacío mientras tanto y funcionará sin cambios al aplicar
  T6. Se documenta como deuda de secuencia, no como lógica de negocio.
- **Sin acciones de edición/eliminación:** solo “Ver” y la decisión del
  Director, coherente con CU-14.
- **Texto del `h1`:** coincide literalmente con `PAGE_TITLES` (§5.1 del
  contrato de UI).

## Archivos

- Creados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donations/index.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donations/create.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donations/show.blade.php`
- Modificados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/layouts/sidebar.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/View/Components/AppLayout.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Controllers/Donations/DonationController.php`
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (controlador + AppLayout) | Sin errores |
| `npm run build` | OK (Vite 8, Tailwind v3) |
| `php artisan route:list` | OK, 110 rutas |
| `php artisan test --compact` | **361/361**, 1004 aserciones, 1 risky preexistente |
| Playwright (Chromium, director + bibliotecario) | **17/17 comprobaciones**, 0 errores de consola |

Playwright verificó:

- Crear donante desde `/donors/create`.
- Sidebar con **Donaciones** visible para Director y Bibliotecario.
- `h1` de índice, creación y detalle coincide con `PAGE_TITLES`.
- Bloque monetario oculto en `BIBLIOGRAFICA` y visible al elegir `MONETARIA`.
- Registrar donación → estado `Recibida`.
- Director ve formulario de decisión; justificación obligatoria al rechazar.
- Rechazo registrado y visible con su justificación.
- Bibliotecario **no** ve el formulario de decisión y sí el aviso de pendiente.
- Índice sin overflow horizontal a 390 px.

Capturas: `f3-t5-create.png`, `f3-t5-decide.png`, `f3-t5-index-mobile.png`
(fuera del repo, en el directorio temporal de la sesión).

## Seeders

Ninguno afectado. Para la prueba manual se crearon usuarios de QA en la base
local (`playwright@…` y `playwright-bib@…`), fuera de seeders y del repositorio.

## Deuda residual

- El listado de ejemplares vinculados queda vacío hasta F3-T6 (columna
  `book_copies.donation_id`). La vista ya está preparada.
- Los filtros y permisos tendrán cobertura automatizada en F3-T7.
- Playwright visual final de P0 sigue pendiente (deuda global, no de F3).

## Siguiente tarea habilitada

`F3-T6` · FK `book_copies.donation_id` y backfill.
