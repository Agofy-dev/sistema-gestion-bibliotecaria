# F5-T1 · Crear `incidents`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `e4cef73`
- **Estado:** completada

## Alcance ejecutado

Migración `database/migrations/2026_12_04_000001_create_incidents_table.php`:

- Columnas del diccionario §5.1: `reader_user_id`, `registered_by_user_id`,
  `occurred_at`, `description`, `observations`, `reading_id`, `book_copy_id`,
  `status`, timestamps.
- 3 FK simples (`users` ×2, `readings`, `book_copies`) con `RESTRICT`.
- FK compuesta `(reading_id, book_copy_id)` → `readings (id, book_copy_id)`,
  nombre explícito `incidents_reading_copy_foreign`.
- `CHECK incidents_status_check` (`PENDIENTE`, `SANCIONADA`, `SIN_SANCION`)
  solo en PostgreSQL.
- Índices `(reader_user_id, occurred_at)` y `status`.
- `down()` elimina la tabla (reversible).

## Decisiones

- `status` se crea con `default 'PENDIENTE'` para que el alta no dependa de que
  la aplicación envíe el valor; el diccionario lo marca NOT NULL sin default,
  pero el efecto es equivalente y evita nulos accidentales.
- La lectura y el ejemplar quedan `NULL`; la coherencia se exige únicamente
  cuando ambos vienen informados (FK MATCH SIMPLE de PostgreSQL).
- El `CHECK` de dominio se guarda por driver: PostgreSQL lo aplica en el motor,
  SQLite lo valida por FormRequest y tests (convención §4.5/§4.8).

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_04_000001_create_incidents_table.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/IncidentSchemaTest.php`
- Modificados: —
- Eliminados: —

## Verificación

- `php -l`: sin errores.
- `migrate:fresh --seed` (SQLite local): OK.
- `migrate:fresh --seed --force` (PostgreSQL 17.12, `ramo_sucre_test`): OK.
- `\d incidents`: columnas, `incidents_status_check`, `incidents_reading_copy_foreign`
  y las 5 FK confirmadas.
- Prueba SQL directa:
  - incidencia sin lectura/ejemplar → inserta (id 1);
  - lectura 1 sobre ejemplar 1 + incidencia con ejemplar 3 → **FK violada**
    (`incidents_reading_copy_foreign`);
  - par coherente (1, 1) → inserta.
- Reversibilidad: `migrate:rollback --step=1` retira la tabla y `migrate`
  la vuelve a crear.
- `php artisan test tests/Unit/Models/IncidentSchemaTest.php`: 4 tests,
  20 aserciones, 4/4.

## Seeders

Ninguno.

## Deuda residual

- El catálogo de conductas y reglas llega en F5-T4; las restricciones efectivas
  en F5-T8.

## Siguiente tarea habilitada

F5-T2 · Crear `sanction_rules` y su pivote.
