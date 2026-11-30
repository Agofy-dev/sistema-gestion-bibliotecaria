# F5-T9 · Archivar `fines` y retirar su módulo

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `20458ba`
- **Estado:** completada

## Alcance ejecutado

1. Migración `2026_12_04_000005_rename_fines_to_legacy_fines.php`:
   - renombra `fines` → `legacy_fines` conservando datos, columnas, FK e
     índices; `down()` revierte; guardas de idempotencia.
2. **No se mapean** multas a sanciones: no existe incidencia ni regla asociada
   y el RF elimina el dominio monetario.
3. Eliminados:
   - `app/Models/Fine.php`, `app/Services/FineService.php`,
     `app/Http/Controllers/Circulation/FineController.php`;
   - `IndexFineRequest`, `app/Http/Requests/Fines/{Store,Update}FineRequest`;
   - `app/Http/Resources/FineResource.php`;
   - `database/factories/FineFactory.php`;
   - `resources/views/fines/{index,create,edit,show}.blade.php`;
   - rutas `fines.*` (9);
   - `tests/Feature/Circulation/FineControllerTest.php`,
     `tests/Unit/Services/FineServiceTest.php` y los casos de multa de
     `UserServiceTest` / `ResourceTest`.
4. Ajustes de arrastre:
   - `Loan::fines()` eliminada;
   - `UserService::syncSuspension()` / `recalculateSuspension()` / `farFuture()`
     eliminados (solo servían a `Fine`);
   - alias `fines` retirado de `User` (se conserva `sanctions` en el mapa);
   - `fines.*` retirado de `PAGE_TITLES`/`BREADCRUMB_MODULES`; el sidebar ya
     apuntaba a `sanctions.index`;
   - la tarjeta «Sanciones» del dashboard apunta a `sanctions.index`.
5. Test nuevo `FinesArchivedTest` (6 casos).

## Decisiones

- **Archivar, no migrar.** Las multas legadas no tienen correspondencia
  (importe, pago, condonación) en el modelo de sanciones; inventar un mapeo
  violaría RF-20. Se conservan en `legacy_fines` hasta F7.
- Las FK de `legacy_fines` hacia `transactions`/`loans` se resuelven en F7-T2.
- Se elimina `syncSuspension` porque escribía `users.suspended_until` a partir de
  multas; las restricciones ahora se derivan de sanciones `VIGENTE` (F5-T8). La
  columna `suspended_until` permanece hasta la limpieza de F7.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_04_000005_rename_fines_to_legacy_fines.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/FinesArchivedTest.php`
  - `informes/capturas-f5/dashboard-sanciones.png`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Loan.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/User.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/UserService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/dashboard.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Resources/ResourceTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/UserServiceTest.php`
- Eliminados: los listados en el alcance (modelo, servicio, controlador,
  requests, resource, factory, vistas y tests de multas).

## Verificación

- `php -l`: sin errores en los archivos tocados.
- `migrate:fresh --seed` (SQLite): OK.
- PostgreSQL 17.12 · conservación de datos:
  1. `legacy_fines` con 2 filas insertadas → `count = 2`;
  2. `migrate:rollback --step=1` → `fines` con **2 filas**;
  3. `migrate` → `legacy_fines` con **2 filas**.
- No quedan referencias a `Fine` en `app/`, `routes/`, `resources/`, `tests/`
  ni `database/` (grep vacío).
- `FinesArchivedTest`: 6/6, 25 aserciones.
  - `legacy_fines` existe con las columnas originales; `fines` no existe.
  - `Route::has('fines.*')` falso en las 5 rutas comprobadas; `/fines` → 404.
  - Modelo/controlador/servicio/vistas ausentes.
  - `/sanctions` e `/incidents` siguen respondiendo 200.
  - El dashboard enlaza a `sanctions.index`.
  - `Loan::fines()` ya no existe.
- Playwright (Chromium): `/fines` → **404**; `/dashboard` (200) muestra la
  tarjeta «Sanciones» con `href=/sanctions`; la navegación lleva a la pantalla
  «Sanciones». **0 errores de consola** (se descarta el 404 esperado).
- Suite completa SQLite: **471 tests, 462 pasan, 9 omitidos, 1 risky**
  (1 466 aserciones). La reducción frente a 511 es la retirada de los tests de
  multas.

## Seeders

Sin cambios.

## Deuda residual

- FK de `legacy_fines` hacia `transactions`/`loans` → F7-T2.
- `users.suspended_until` queda sin uso funcional → limpieza F7.

## Siguiente tarea habilitada

F5-T10 · Tests de RN-10 y RN-11.
