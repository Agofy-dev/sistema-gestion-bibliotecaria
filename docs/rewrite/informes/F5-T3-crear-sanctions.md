# F5-T3 · Crear `sanctions` y `sanction_permissions`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `58ec9b0`
- **Estado:** completada

## Alcance ejecutado

`database/migrations/2026_12_04_000003_create_sanctions_table.php`:

- `sanctions` con `incident_id` **UNIQUE** (una sanción por incidencia), FK a
  `incidents`, `sanction_rules` y `users` (decisor y cierre) con `RESTRICT`.
- Snapshots `conduct_snapshot`, `severity_snapshot`, `measure_snapshot`,
  `duration_days_snapshot`.
- `applied_at`, `status` (`VIGENTE` por defecto), `expires_at`, `closed_at`,
  `closed_by_user_id`.
- PostgreSQL:
  - `sanctions_status_check`;
  - `sanctions_expires_check` (`expires_at` solo en `SUSPENSION_TEMPORAL`);
  - `sanctions_closure_check` (cierre manual con sello; la suspensión vencida
    puede quedar `CUMPLIDA` sin `closed_at`).
- `sanction_permissions` con PK compuesta y FK en cascada.
- `down()` retira pivote y tabla (reversible).

## Decisiones

- El `CHECK` de cierre usa tres ramas: `VIGENTE`; suspensión temporal sin
  sello (vencimiento automático); cierre manual con `closed_at` y
  `closed_by_user_id`. Así la expiración automática de F5-T7 no viola la
  restricción.
- `status` tiene default `VIGENTE` para que el alta sea consistente aun si la
  aplicación omite el campo; el servicio lo fija explícitamente.
- Los `CHECK` se aplican solo en PostgreSQL; SQLite los valida por servicio y
  tests (convención §4.5/§4.8).

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_04_000003_create_sanctions_table.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/SanctionSchemaTest.php`
- Modificados: —
- Eliminados: —

## Verificación

- `php -l`: sin errores.
- `migrate:fresh --seed` (SQLite): OK.
- `migrate:fresh --seed` (PostgreSQL 17.12): OK.
- `\d sanctions`: `sanctions_incident_id_unique` y los tres `CHECK`
  (`sanctions_closure_check`, `sanctions_expires_check`,
  `sanctions_status_check`) confirmados.
- Segunda sanción para la misma incidencia → `QueryException` (SQLite y
  PostgreSQL).
- SQLite: 7 tests, 5 pasan y 2 omitidos (CHECK de PostgreSQL).
- PostgreSQL: 7/7 tests, 28 aserciones.
- Reversibilidad: rollback retira ambas tablas y `migrate` las reconstruye.

## Seeders

Ninguno.

## Deuda residual

- La lógica de snapshots y permisos se implementa en F5-T7.

## Siguiente tarea habilitada

F5-T4 · Modelos y `SanctionRuleSeeder`.
