# F5-T6 · `SanctionRuleController` y matriz de permisos restringidos

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `d81b45f`
- **Estado:** completada

## Alcance ejecutado

1. Rutas `sanction-rules.index|create|store|edit|update` con
   `check_permission:manage_sanction_rules`. **Sin `destroy`**: la regla se
   desactiva, nunca se borra.
2. `SanctionRuleController` con:
   - índice filtrable por gravedad, medida y estado, con conteo de sanciones;
   - alta transaccional con sincronización de permisos y `activity_log`;
   - edición con historial `old`/`new` (RF-21 §7), incluida la desactivación;
   - lista de permisos limitada a los 5 de nivel Lector.
3. `StoreSanctionRuleRequest` / `UpdateSanctionRuleRequest`:
   - `duration_days` obligatorio solo en `SUSPENSION_TEMPORAL`; en el resto se
     descarta a `null`;
   - `permissions.*` validado con `LectorPermissionRule`.
4. `IndexSanctionRuleRequest` con filtros validados.
5. Vistas `sanction-rules/{index,create,edit}` y parcial `_form` con
   `x-page-header`, `x-panel`, `x-status-badge`, `x-input-label`,
   `x-input-error`; matriz de permisos con checkboxes tokenizados y duración
   condicional con Alpine (`x-show` + `x-bind:required`).
6. `PAGE_TITLES`, `BREADCRUMB_MODULES` (`sanction-rules.` → Circulación ·
   Reglas de sanción) y entrada en el sidebar.

## Decisiones

- **No hay borrado de reglas.** Editar `is_active = false` la retira del
  catálogo aplicable sin perder antecedentes; el `update` es el único camino.
- El controlador fuerza `duration_days = null` fuera de suspensión temporal para
  respetar el `CHECK` de PostgreSQL aunque el formulario envíe un valor.
- La edición de una regla con sanciones se permite (los snapshots protegen el
  antecedente) y queda auditada con valores anteriores y nuevos.
- El filtro «estado» usa `activa|inactiva`; los valores del dominio siguen
  siendo booleanos en la base.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Sanctions/SanctionRuleController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Sanctions/IndexSanctionRuleRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Sanctions/StoreSanctionRuleRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Sanctions/UpdateSanctionRuleRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/sanction-rules/{index,create,edit,_form}.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/SanctionRuleControllerTest.php`
  - 4 capturas en `informes/capturas-f5/`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
- Eliminados: —

## Verificación

- `php -l`: sin errores.
- `route:list`: 5 rutas de reglas; `sanction-rules.destroy` **no existe**.
- `SanctionRuleControllerTest`: 9/9, 43 aserciones.
  - Bibliotecario y Lector → 403.
  - Alta con permiso Lector y suspensión de 30 días → OK.
  - Suspensión sin duración → 422 `duration_days`.
  - Duración en amonestación → se guarda `null`.
  - Permiso de personal → 422 `permissions.0`.
  - Índice, alta y edición renderizan.
  - Desactivar regla con sanción conserva la sanción y la fila.
  - Filtro por gravedad.
- Playwright (Chromium): índice (200), alta (200), Alpine muestra la duración
  solo con `SUSPENSION_TEMPORAL` (falso → verdadero → falso), alta real
  (`…/sanction-rules`, mensaje de éxito), edición y desactivación («Inactiva»).
  **0 errores de consola.** Capturas en `informes/capturas-f5/`.
- Suite completa SQLite: **479 tests, 471 pasan, 8 omitidos, 1 risky**
  (1 461 aserciones).

## Seeders

Sin cambios.

## Deuda residual

- «Regla inactiva no puede usarse para sancionar» se garantiza en
  `SanctionService` (F5-T7) y se prueba en F5-T7/T10.

## Siguiente tarea habilitada

F5-T7 · `SanctionService`, `SanctionController` y vistas con snapshots.
