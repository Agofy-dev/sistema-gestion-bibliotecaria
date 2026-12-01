# F4-T2 · Crear `inspections`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `3e0eeb4`

## Alcance ejecutado

1. Migración `2026_12_03_000002_create_inspections_table.php`:
   - `reading_id`, `inspected_by_user_id` (FK RESTRICT),
   - `inspected_at` con zona horaria,
   - `result` `VARCHAR(20)` con `CHECK` en PostgreSQL,
   - `observations` `TEXT` opcional,
   - `corrects_inspection_id` UNIQUE (una corrección por original),
   - `UNIQUE (id, reading_id)` y FK compuesta
     `(corrects_inspection_id, reading_id) → inspections (id, reading_id)`.
2. Test de esquema `tests/Unit/Models/InspectionSchemaTest.php` (5 casos).

## Decisiones tomadas

- El `CHECK` de `result` se crea con `DB::statement` solo en PostgreSQL, según
  §4.8 de la arquitectura; en SQLite queda cubierto por el Form Request y el
  test se marca `skipped` con motivo explícito.
- `corrects_inspection_id` se declara `unsignedBigInteger` y la integridad la
  aporta la FK compuesta, no una FK simple: así el motor impide corregir una
  inspección de otra lectura.
- La corrección se modela como una inspección nueva que apunta a la original;
  la "válida" es la que ninguna otra corrige (se resolverá en F4-T3).

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_03_000002_create_inspections_table.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/InspectionSchemaTest.php`
- Modificados: ninguno.
- Eliminados: ninguno.

## Verificación

- `php -l`: OK.
- `php artisan migrate:fresh --seed` (SQLite): OK.
- `php artisan migrate:fresh --seed` (PostgreSQL 17.12): OK.
- `php artisan test --compact`: **392/392** (1 skipped esperado), 1120
  aserciones.
- Suite del archivo en PostgreSQL: **5/5**, 15 aserciones (incluye el CHECK).
- `\d inspections` en PostgreSQL confirma: `inspections_result_check`,
  `inspections_corrects_unique`, `inspections_id_reading_unique` y la FK
  compuesta autorreferente.

## Seeders

Sin cambios.

## Deuda residual

- Los modelos, scopes y la vista derivada llegan en F4-T3.

## Siguiente tarea habilitada

F4-T3 · Modelos `Reading`/`Inspection` y vista `v_book_copy_status`.
