# F4-T7 · Vistas de lecturas e inspecciones

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `9700289`

## Alcance ejecutado

1. `readings/index`: filtros por búsqueda libre, lector, obra y estado
   (activas/finalizadas), paginación de 15, insignias de estado y condición,
   estado vacío.
2. `readings/create`: búsqueda server-side de lectores activos (nombre o
   cédula) y ejemplares disponibles (título, ISBN, código de barras), aviso de
   restricción patrimonial y formulario de alta.
3. `readings/show`: datos de la lectura, estado derivado del ejemplar
   (disponible/en uso/no disponible), condición física, cronología de
   inspecciones con original/corrección/válida, formulario de finalización y
   formulario de corrección solo para la inspección válida original.
4. Sidebar: «Circulación → Lecturas» reemplaza «Transacciones»; el acordeón se
   abre en `readings.*`.
5. `AppLayout::PAGE_TITLES` y `BREADCRUMB_MODULES` con las tres rutas de
   lecturas; el dashboard enlaza a lecturas en lugar de transacciones.
6. `ReadingViewsTest` (9 casos) y capturas Playwright del flujo completo.

## Decisiones tomadas

- Los buscadores son formularios GET sin JSON ni API (`reader_search`,
  `copy_search`), con tope de 50 coincidencias por lista.
- El formulario de corrección se oculta cuando la inspección válida ya es una
  corrección (el servicio prohíbe corregir correcciones) y cuando el ejemplar
  es restringido y el usuario no es Director.
- La condición y la disponibilidad se leen de los accesores derivados de
  F4-T3; ninguna vista escribe esos valores.
- Solo se usan tokens institucionales y los componentes `x-page-header`,
  `x-panel`, `x-status-badge`, `x-empty-state`, `x-action-link`,
  `x-input-label`, `x-text-input`, `x-input-error` y `x-alert`.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/readings/index.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/readings/create.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/readings/show.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Circulation/ReadingViewsTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f4/` (6 capturas)
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/dashboard.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/ReadingController.php`
- Eliminados: ninguno.

## Verificación

- `php -l`: OK en el controlador y `AppLayout`.
- `php artisan test --compact`: **448/448**, 4 skipped esperados, 1295
  aserciones.
- `npm run build`: OK (Tailwind v3, sin migración de pipeline).
- Playwright (Chromium, 1440×1000, sesión de bibliotecario):
  1. login OK,
  2. listado `Lecturas en sala` con sidebar «Lecturas» OK,
  3. alta de lectura OK,
  4. finalización con `CON_DAÑOS` OK,
  5. corrección a `BUENAS_CONDICIONES` OK,
  6. listado filtrado por finalizadas con condición corregida OK,
  7. `/book-copies` vuelve a mostrar «Disponible» OK.
  **0 errores de consola/JS**. Capturas:
  [`capturas-f4/01-listado.png`](capturas-f4/01-listado.png) …
  [`capturas-f4/06-listado-finalizadas.png`](capturas-f4/06-listado-finalizadas.png).

## Seeders

Sin cambios. Para la verificación se usaron cuentas temporales de desarrollo
(`auditor.playwright@example.com`, `lector.f4@example.com`), no versionadas.

## Deuda residual

- Las transacciones legadas siguen accesibles por URL hasta F4-T8.
- El enlace de `fines/show` a la transacción se resolverá al archivar el legado
  (F4-T8/F5).

## Siguiente tarea habilitada

F4-T8 · Migrar datos y conmutar la circulación.
