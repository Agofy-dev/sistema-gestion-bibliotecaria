# F4-T1 · Crear `readings`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `0eec210`

## Alcance ejecutado

1. Migración `2026_12_03_000001_create_readings_table.php` con:
   - `reader_user_id`, `book_copy_id`, `registered_by_user_id` (FK RESTRICT),
   - `started_at` y `finalized_at` con zona horaria (sin default: los fija el
     servicio),
   - `UNIQUE (id, book_copy_id)` para la FK compuesta futura de `incidents`.
2. Índices únicos parciales `readings_active_reader` y `readings_active_copy`
   con `WHERE finalized_at IS NULL`, más un índice sobre `finalized_at` para
   listar activas/finalizadas.
3. Test de esquema `tests/Unit/Models/ReadingSchemaTest.php` (6 casos) que
   inserta directamente en la BD: las colisiones RN-02 fallan en el motor.

## Decisiones tomadas

- La sentencia `CREATE UNIQUE INDEX ... WHERE` es portable PostgreSQL/SQLite;
  no hizo falta bifurcar por driver.
- No se agregaron `code`, `reading_desk`, `due_date` ni `return_date`; el test
  los declara prohibidos.
- Las FK usan `RESTRICT`, alineado con el diccionario (historia de lectura no
  se borra en cascada).

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_03_000001_create_readings_table.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/ReadingSchemaTest.php`
- Modificados: ninguno.
- Eliminados: ninguno.

## Verificación

- `php -l`: OK en migración y test.
- `php artisan migrate:fresh --seed` (SQLite local): OK.
- `php artisan migrate:fresh --seed` (PostgreSQL 17.12, Clementine
  `ramo_sucre_test`): OK.
- `php artisan route:list`: 110 rutas, sin excepciones.
- `php artisan test --compact`: **388/388**, 1106 aserciones.
- PostgreSQL `\d readings`: columnas, tres FK RESTRICT, índices
  `readings_active_reader` / `readings_active_copy` parciales y
  `readings_id_book_copy_unique` confirmados.
- Pruebas SQL directas en PostgreSQL: segundo registro activo del mismo lector
  → `23505 readings_active_reader`; del mismo ejemplar → `23505
  readings_active_copy`; lecturas finalizadas repetidas → OK.

## Seeders

Sin cambios.

## Deuda residual

- El modelo y los scopes llegan en F4-T3.
- La verificación Playwright no aplica: no hay vistas en esta tarea.

## Siguiente tarea habilitada

F4-T2 · Crear `inspections` con corrección única y FK compuesta.
