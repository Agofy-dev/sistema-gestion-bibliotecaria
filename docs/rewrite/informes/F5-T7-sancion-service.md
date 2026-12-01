# F5-T7 · `SanctionService`, `SanctionController` y vistas con snapshots

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `34e0e4b`
- **Estado:** completada

## Alcance ejecutado

1. `app/Services/SanctionService.php`:
   - `apply()`: bloquea la incidencia, exige `PENDIENTE` y sin sanción, exige
     regla activa, copia snapshots y permisos, fija `applied_at`, calcula
     `expires_at` solo en suspensión temporal, marca `SANCIONADA` y audita; todo
     en transacción.
   - `close()`: acepta `LEVANTADA|CUMPLIDA`, sella `closed_at` y
     `closed_by_user_id`; el bloqueo definitivo solo admite `LEVANTADA`.
   - `expireOverdue()`: `VIGENTE → CUMPLIDA` para suspensiones vencidas, sin
     sello de cierre.
2. Comando `sanctions:expire` y programación diaria en `routes/console.php`.
3. Rutas `sanctions.index|show|store|close` con
   `manage_incidents_sanctions`.
4. `SanctionController` + `IndexSanctionRequest`, `StoreSanctionRequest`,
   `CloseSanctionRequest`.
5. Vistas `sanctions/{index,show}` con snapshots, permisos restringidos y panel
   de cierre; `PAGE_TITLES`, `BREADCRUMB_MODULES` (`sanctions.` → Circulación ·
   Sanciones) y el enlace «Sanciones» del sidebar apunta al módulo nuevo.
6. El panel «Registrar sanción» de la incidencia queda operativo (ya existe
   `sanctions.store`).

## Decisiones

- `expires_at = applied_at + duration_days` con `Carbon::addDays` sobre la hora
  exacta de aplicación; no se normaliza a medianoche.
- El cierre manual de una suspensión también se permite (`CUMPLIDA`), además del
  vencimiento automático y de `LEVANTADA`; el bloqueo definitivo queda limitado
  a `LEVANTADA` (RF-20).
- `expireOverdue()` acepta un `Carbon` opcional para pruebas deterministas.
- El índice muestra y filtra por el **snapshot** de la medida, no por la regla
  actual, para no reescribir la historia.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/SanctionService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Console/Commands/SanctionsExpire.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Sanctions/SanctionController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Sanctions/{IndexSanctionRequest,StoreSanctionRequest,CloseSanctionRequest}.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/sanctions/{index,show}.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/SanctionControllerTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/SanctionServiceTest.php`
  - 4 capturas en `informes/capturas-f5/`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/console.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
- Eliminados: —

## Verificación

- `php -l`: sin errores.
- `route:list --name=sanctions`: 4 rutas.
- `php artisan sanctions:expire`: «Sanciones vencidas actualizadas: 0.».
- `php artisan schedule:list`: `php artisan sanctions:expire` diario (00:00).
- `SanctionServiceTest` + `SanctionControllerTest`: **20/20**, 68 aserciones.
  - Snapshots y permisos copiados; `expires_at` solo en suspensión.
  - Snapshot inmutable tras cambiar la regla.
  - Una incidencia no se sanciona dos veces (servicio y HTTP 422).
  - Regla inactiva e incidencia no pendiente rechazadas.
  - Cierre `LEVANTADA` y `CUMPLIDA` con sello; bloqueo definitivo solo
    `LEVANTADA`.
  - Vencimiento deja `closed_at` y `closed_by_user_id` nulos; no expira lo no
    vencido.
  - Bibliotecario/Lector → 403.
- Playwright (Chromium): incidencia nueva → panel «Registrar sanción» →
  sanción «Vigente» con snapshot → «Levantar sanción» → «Levantada» →
  `/sanctions` (200). **0 errores de consola.** Capturas en
  `informes/capturas-f5/`.
- Suite completa SQLite: **499 tests, 491 pasan, 8 omitidos, 1 risky**
  (1 529 aserciones).

## Seeders

Sin cambios.

## Deuda residual

- La aplicación efectiva de las restricciones al Lector llega en F5-T8.
- El comando depende del scheduler del servidor (documentado en el cierre).

## Siguiente tarea habilitada

F5-T8 · Aplicar restricciones de sanciones `VIGENTE` en autorización.
