# F6-T3 · CU-19 · Información histórica

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f6-reportes`
- **Commit(s):** `bf147e8`

## Alcance ejecutado

1. Rutas `GET /history` (`history.index`) y `POST /history/export`
   (`history.export`) con `check_permission:consult_history` (solo Director).
2. `HistoryService` con seis categorías:
   - `activity`: `activity_log` de Spatie (fuente principal);
   - `readings`: lecturas finalizadas;
   - `inspections`: inspecciones y correcciones;
   - `incidents`: incidencias con su estado;
   - `sanctions`: sanciones aplicadas;
   - `donations`: donaciones decididas.
3. Filtros combinables: categoría, rango de fechas, usuario, tipo de evento
   (solo actividad) y entidad (clase del modelo en actividad; ID del registro en
   dominio).
4. Detalle de cambios anteriores/nuevos para cada evento, con eliminación
   recursiva de claves sensibles (`password`, `*token*`, `secret`,
   `remember_token`, etc.). Nunca se muestran valores secretos.
5. Pantalla de solo lectura con `x-page-header`, `x-panel`, `x-status-badge` y
   `x-empty-state`; sin formularios de edición ni borrado.
6. Exportación PDF/Excel reutilizando `GeneradorReportes` (`tipo=history`),
   con auditoría de la descarga en `activity_log` (`log_name=history`).
7. Entrada **Historial** en Administración, visible con `consult_history`;
   `history.*` registrado en `PAGE_TITLES` y `BREADCRUMB_MODULES`.

## Decisiones tomadas

- **Un solo paginador por categoría:** en lugar de mezclar seis fuentes en una
  consulta SQL, la pantalla permite elegir la categoría y pagina su consulta
  Eloquent. Cada fila se normaliza a `HistoryEntry`, de modo que la vista y la
  exportación comparten la misma representación.
- **`history` es un tipo interno de `GeneradorReportes`:** no aparece en el
  selector de CU-18 (`TIPOS` sigue con los cuatro grupos del RF-18) pero
  reutiliza los mismos formateadores y contratos.
- **Sanitización antes de mostrar/exportar:** se eliminan claves sensibles en
  cualquier nivel del JSON de `properties`. El test `test_sensitive_fields_are_never_shown`
  comprueba que `password`/secretos no llegan al HTML.
- **Validación de filtros:** un rango inválido se rechaza con 302 + errores de
  sesión (convención Blade del proyecto), igual que en F6-T2.
- **Sin edición ni borrado:** no se exponen rutas de escritura para el
  historial; la exportación solo lee y audita.

## Archivos

- **Creados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/History/HistoryEntry.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/History/HistoryService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Reports/HistoryController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Reports/IndexHistoryRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Reports/ExportHistoryRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/history/index.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Reports/HistoryControllerTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f6/historial.png`
- **Modificados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Reports/GeneradorReportes.php`
    (`TIPO_HISTORY`, `HistoryService`)
- **Eliminados:** ninguno.

## Verificación

- `php -l` en los 7 archivos nuevos/tocados: sin errores.
- `php artisan route:list --name=history`: 2 rutas.
- `migrate:fresh --seed`: no aplica; la tarea no crea migraciones.
- `php artisan test --compact`: **508 tests, 499 pasan, 9 omitidos, 1 risky,
  1658 aserciones, 0 fallos**. Historial: 10/10.
- Playwright (Chromium, Director):
  - `/history` muestra `h1=Historial`, 4 eventos de auditoría y el panel de
    filtros;
  - al cambiar a «Lecturas finalizadas» se oculta el evento y aparece
    «Sin registros históricos» (no hay lecturas en la BD de desarrollo);
  - el detalle de cambios se despliega y muestra `Rol`, `Correo`, etc.;
  - descarga real `historial-activity-20261130-084147.pdf` (28 540 bytes);
  - **0 errores de consola**;
  - captura: [`capturas-f6/historial.png`](capturas-f6/historial.png).

## Seeders

No se modificaron seeders.

## Deuda residual

- El filtro «usuario» del historial de actividad usa el causante; para registros
  sin causante (procesos de sistema) aparece «Sistema».
- La exportación del historial puede ser voluminosa si la Dirección no acota el
  rango de fechas; no se impone un límite porque el RF-19 no lo define.

## Siguiente tarea habilitada

F6-T4 · CU-07 · Estado del lector.
