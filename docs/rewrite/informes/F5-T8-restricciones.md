# F5-T8 · Aplicar restricciones de sanciones `VIGENTE` en autorización

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `26f458c`
- **Estado:** completada

## Alcance ejecutado

1. Migración `2026_12_04_000004_create_v_active_restrictions_view.php`:
   - vista PostgreSQL `v_active_restrictions` con
     `reader_user_id`, `sanction_id`, `permission_id`, `permission_name`;
   - solo sanciones `VIGENTE`; `down()` la elimina; no-op en SQLite.
2. `User`:
   - `activeRestrictions(): array` — equivalente Eloquent, memoizado por
     request;
   - `hasActiveRestriction(string): bool`;
   - `effectivePermissions(): array` — permisos del rol menos restricciones;
   - `hasPermission()` ahora resta las restricciones vigentes al resolver el
     código.
3. `ReadingService::register()` exige `read_in_room` efectivo y emite un
   mensaje específico cuando la causa es una sanción.
4. `ReadingController::create()` calcula en una sola consulta los lectores
   restringidos y la vista los marca **RESTRINGIDO por sanción** con la opción
   deshabilitada y aviso.

## Decisiones

- La restricción se aplica en **tiempo de autorización**, no escribiendo en
  `users` (03 §5.3): al cerrar/vencer la sanción el permiso vuelve solo.
- `activeRestrictions()` se memoiza en la instancia del usuario; una misma
  petición no repite la consulta en menús, tablas y servicios.
- La UI deshabilita la opción del lector restringido, pero el servidor revalida
  siempre (la opción deshabilitada no es defensa de seguridad).

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_04_000004_create_v_active_restrictions_view.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/ActiveRestrictionsTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/ActiveRestrictionsViewTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/ReadingRestrictionTest.php`
  - `informes/capturas-f5/readings-restricted-reader.png`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/User.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/ReadingService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/ReadingController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/readings/create.blade.php`
- Eliminados: —

## Verificación

- `php -l`: sin errores.
- PostgreSQL 17.12: `migrate:fresh --seed` OK; la vista expone las 4 columnas
  esperadas.
- Rollback retira la vista (`information_schema.views` = 0) y `migrate` la
  recrea.
- SQLite: 12 tests → 11 pasan, 1 omitido (vista pgsql).
- PostgreSQL: 12/12, 31 aserciones.
- Casos cubiertos:
  - sanción vigente quita `read_in_room` y `hasPermission` devuelve `false`;
  - `LEVANTADA`, `CUMPLIDA` y vencimiento restauran el permiso;
  - la restricción no afecta a otros lectores;
  - restricción de `consult_availability` no bloquea lectura;
  - alta de lectura bloqueada con 422 y mensaje específico;
  - vista SQL devuelve la fila y la retira al levantar la sanción.
- Playwright (Chromium): `/readings/create` (200) muestra el aviso «Los
  lectores marcados como RESTRINGIDO…» y la opción del lector sancionado queda
  `disabled` con el texto «RESTRINGIDO por sanción». **0 errores de consola.**
- Suite completa SQLite: **511 tests, 502 pasan, 9 omitidos, 1 risky**
  (1 556 aserciones).

## Seeders

Sin cambios.

## Deuda residual

- El Lector verá su estado en CU-07 (F6-T4); esta tarea solo aplica la
  restricción efectiva.

## Siguiente tarea habilitada

F5-T9 · Archivar `fines` como `legacy_fines` y retirar su módulo.
