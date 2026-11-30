# F7-T1 · Retirar `locations` y `book_cases`

- **Fecha:** 2026-11-30
- **Agente:** OpenCode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f7-cierre`
- **Commit:** `0c371bb`

## Alcance ejecutado

1. Verificado que `book_copies.book_case_id` se eliminó en F2-T4 y que ninguna
   tabla vigente referencia `book_cases` ni `locations`.
2. Migración `2026_12_05_000001_drop_locations_and_book_cases_tables.php`:
   - `up()`: `DROP TABLE book_cases` y luego `DROP TABLE locations`.
   - `down()`: recrea ambas tablas con el esquema vigente antes del retiro
     (incluye `locations.disable` y el único `location_id + code`).
3. Eliminados modelos, controladores, Form Requests, vistas, factories y tests
   del módulo de infraestructura.
4. Retiradas las rutas `locations.*` y `book-cases.*`.
5. Retirado el acordeón **Infraestructura** del sidebar (quedan 3 acordeones:
   Circulación, Acervo y Catálogo, Administración).
6. Retiradas las entradas de `PAGE_TITLES`, `BREADCRUMB_MODULES`, dashboard y
   los alias de permiso de `User`.
7. Test nuevo de regresión: tablas ausentes, rutas ausentes, 404 y sidebar sin
   Infraestructura.

**No se tocó:** `book_copies`, catálogo, circulación ni la paleta.

## Decisiones tomadas

- El borrado de tablas se hace en una migración nueva y reversible; no se
  editó ninguna migración aplicada.
- Las vistas y controladores se eliminan junto con las rutas porque ya no
  tenían consumidores desde F2.
- Los alias de permiso `locations`/`book_cases` se retiran de `User`; el permiso
  operativo `manage_book_copies` se conserva para ejemplares.

## Archivos

### Creados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_05_000001_drop_locations_and_book_cases_tables.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Legacy/PhysicalLocationRemovalTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f7/f7-t1-sidebar.png`

### Modificados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/User.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/dashboard.blade.php`

### Eliminados

- `app/Models/BookCase.php`, `app/Models/Location.php`
- `app/Http/Controllers/PhysicalInventory/BookCaseController.php`
- `app/Http/Controllers/PhysicalInventory/LocationController.php`
- `app/Http/Requests/PhysicalInventory/{Index,Store,Update}{BookCase,Location}Request.php`
- `database/factories/{BookCase,Location}Factory.php`
- `resources/views/book-cases/*` (4 archivos)
- `resources/views/locations/*` (4 archivos)
- `tests/Feature/BookCaseControllerTest.php`, `tests/Feature/LocationControllerTest.php`

## Verificación

- `php -l`: sin errores en rutas, `User`, `AppLayout`, migración y sidebar.
- `route:list`: 108 rutas; sin `locations.*` ni `book-cases.*`.
- `migrate:fresh --seed`: limpio en SQLite local (PostgreSQL: ver cierre de
  fase).
- `php artisan test --compact`: **502 tests, 493 pasan, 9 omitidos, 1 risky,
  1742 aserciones**. 0 fallos.
- `PhysicalLocationRemovalTest`: 4/4.
- Playwright (headless, sesión Director):
  - `/dashboard` → 200, 3 acordeones, sin “Infraestructura”, “Ubicaciones” ni
    “Estantes”.
  - `/locations` → 404; `/book-cases` → 404.
  - Captura: `docs/rewrite/informes/capturas-f7/f7-t1-sidebar.png`.

## Seeders

Sin cambios. `DatabaseSeeder` no sembraba ubicaciones ni estantes.

## Deuda residual

- La corrida PostgreSQL de la fase se hará al cerrar F7-T3/F7-T4, cuando el
  esquema quede definitivo.
- El modelo de datos del diccionario ya no incluye ubicación física; no hay
  contradicción pendiente.

## Siguiente tarea habilitada

**F7-T2** · Retirar modelos y recursos del legado (`legacy_*`, `Loan`,
`Reservation`, `Transaction`, `TransactionDetail`, `RolePermission`).
