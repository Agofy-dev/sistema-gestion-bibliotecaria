# F5-T5 · `IncidentController` y vistas (solo Director)

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `da199dc`
- **Estado:** completada

## Alcance ejecutado

1. Rutas `incidents.index|create|store|show` + `incidents.dismiss` (PATCH),
   todas con `check_permission:manage_incidents_sanctions`. No existe
   `destroy`: las incidencias no se eliminan.
2. `IncidentController`:
   - índice con filtros de estado y búsqueda de lector (nombre/cédula);
   - alta en transacción con `registered_by_user_id` = Director autenticado;
   - detalle con lectura, ejemplar y sanción (si existe);
   - `dismiss()` cambia a `SIN_SANCION` solo si está `PENDIENTE` y sin sanción.
3. `StoreIncidentRequest`: lector con rol Lector y cuenta activa, fecha no
   futura, descripción obligatoria, lectura/ejemplar opcionales y coherencia
   lectura↔ejemplar↔lector.
4. `IndexIncidentRequest`: filtros validados.
5. Vistas `incidents/{index,create,show}.blade.php` con `x-page-header`,
   `x-panel`, `x-status-badge`, `x-empty-state`, `x-action-link`,
   `x-input-label`, `x-input-error`.
6. `PAGE_TITLES` y `BREADCRUMB_MODULES` (`incidents.` → Circulación ·
   Incidencias); entrada «Incidencias» en el acordeón Circulación del sidebar.
7. `activity_log`: alta y cierre sin sanción.

## Decisiones

- **Cerrar sin sanción** es una ruta PATCH explícita (`incidents.dismiss`) en
  lugar de un `update` genérico: la incidencia no es editable después del alta.
- El panel «Registrar sanción» del detalle se renderiza solo cuando existe la
  ruta `sanctions.store` (F5-T7). En esta tarea queda inerte para no referenciar
  una ruta inexistente; la prueba de vida llega en F5-T5 y el formulario real en
  F5-T7.
- Se exige **rol Lector** al involucrado (RF-20: «una incidencia corresponde a
  un único Lector»); un miembro del personal no puede ser sujeto de incidencia.
- La coherencia lectura↔lector se valida además de la FK compuesta, porque el
  diccionario solo garantiza el par lectura↔ejemplar.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Sanctions/IncidentController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Sanctions/IndexIncidentRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Sanctions/StoreIncidentRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/incidents/index.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/incidents/create.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/incidents/show.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/IncidentControllerTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f5/` (4 capturas)
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
- Eliminados: —

## Verificación

- `php -l`: sin errores en controlador, requests, layout y test.
- `php artisan route:list --name=incidents`: 5 rutas registradas.
- `IncidentControllerTest`: 11/11, 49 aserciones.
  - Bibliotecario y Lector → 403 en índice, alta y store.
  - Director registra; estado `PENDIENTE`; `registered_by_user_id` correcto.
  - Cerrar sin sanción → `SIN_SANCION` y 0 filas en `sanctions`.
  - Incidencia ya sancionada no se cierra.
  - Par lectura/ejemplar incoherente → 422 `book_copy_id`.
  - Lectura de otro lector → 422 `reading_id`.
  - Lector sin rol Lector → 422.
  - Fecha futura → 422.
  - Incidencia sin lectura ni ejemplar → aceptada.
- Playwright (Chromium, 1440×1000) contra `http://127.0.0.1:8000`:
  login → `/incidents` (200, h1 «Incidencias») → `/incidents/create` (200,
  h1 «Registrar incidencia») → alta → `/incidents/1` («Pendiente») → «Cerrar
  sin sanción» → «Sin sanción». **0 errores de consola**. Capturas en
  `informes/capturas-f5/`.
- Suite completa SQLite: **470 tests, 462 pasan, 8 omitidos, 1 risky**
  (1 418 aserciones).

## Seeders

Sin cambios.

## Deuda residual

- El formulario de sanción se activa en F5-T7.
- Las restricciones efectivas llegan en F5-T8.

## Siguiente tarea habilitada

F5-T6 · `SanctionRuleController` y matriz de permisos restringidos.
