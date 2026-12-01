# F4-T3 · Modelos `Reading`/`Inspection` y vista `v_book_copy_status`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `4624d5e`

## Alcance ejecutado

1. `App\Models\Reading`: fillable, casts de `started_at`/`finalized_at`,
   relaciones `reader()`, `registeredBy()`, `bookCopy()`, `inspections()`,
   scopes `active()`/`finalized()`, `isActive()` y `validInspection()`.
2. `App\Models\Inspection`: constantes `RESULT_BUENAS_CONDICIONES` /
   `RESULT_CON_DANOS`, catálogo de etiquetas, relaciones `reading()`,
   `inspectedBy()`, `corrects()`, `correction()`, scopes `valid()`/`originals()`,
   `isCorrection()`/`isValid()`.
3. Migración `2026_12_03_000003_create_v_book_copy_status_view.php`: vista
   PostgreSQL con `physical_condition`, `has_active_reading` e `is_available`.
4. `BookCopy`: relación `readings()`, `hasActiveReading()` real, condición
   física derivada de la última inspección válida, `isAvailable()` y
   `scopeAvailable()` (vista en PostgreSQL, equivalente SQLite con
   subconsultas).
5. `BookService::assertCopyAvailable()` ahora bloquea por lectura activa en
   sala, no por el préstamo legado.
6. Factories `ReadingFactory` (estados `finalized`, `forReader`, `forCopy`) e
   `InspectionFactory` (`withDamage`, `correcting`).
7. Tests: `ReadingTest`, `InspectionTest`, ampliación de
   `BookCopyAvailabilityTest` y `BookCopyStatusViewTest` (`@group pgsql`).

## Decisiones tomadas

- La vista se crea solo con `pgsql`; SQLite reproduce la semántica con
  subconsultas en el scope, tal como exige §4.6.
- `BookCopy::physical_condition` consulta la última inspección **válida**
  (no corregida) ordenada por `inspected_at` e `id`; el valor se memoiza por
  instancia para no repetir consultas en una misma vista.
- La disponibilidad se deriva, nunca se escribe en `book_copies`.
- Los tests de `BookCopyControllerTest` y `BookServiceTest` que simulaban un
  préstamo legado se actualizaron a una lectura activa: desde esta tarea la
  fuente de verdad es `readings`.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Reading.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Inspection.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/factories/ReadingFactory.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/factories/InspectionFactory.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_03_000003_create_v_book_copy_status_view.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/ReadingTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/InspectionTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/BookCopyStatusViewTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/BookCopy.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/BookService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/BookCopyAvailabilityTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/BookServiceTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/PhysicalInventory/BookCopyControllerTest.php`
- Eliminados: ninguno.

## Verificación

- `php -l`: OK en los 6 archivos PHP nuevos/tocados.
- `php artisan test --compact` (SQLite): **405/405**, 4 skipped esperados, 1163
  aserciones.
- `php artisan test --compact` (PostgreSQL 17.12): **409/409**, 1178
  aserciones, 0 skipped (la vista y el CHECK se ejecutan).
- `php artisan migrate:fresh --seed` en PostgreSQL: OK.
- Las pantallas de ejemplar (`book-copies.index`, `book-copies.show`) ya
  consumían `$copy->is_available`; ahora reflejan lectura activa y condición
  física derivadas.
- Playwright: no aplica todavía (las vistas de lecturas llegan en F4-T7).

## Seeders

Sin cambios.

## Deuda residual

- La finalización con inspección obligatoria se implementa en F4-T4/T5.

## Siguiente tarea habilitada

F4-T4 · `ReadingService`: registrar y finalizar (RN-02/03/05/06).
