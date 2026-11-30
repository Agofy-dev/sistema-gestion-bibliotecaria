# F3-T3 · Modelos `Donor` y `Donation`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `a66c0e5`
- **Tipo:** modelos + factory + tests unitarios

## Alcance ejecutado

1. `Donation` con constantes `TYPE_*`, `STATUS_*`, `CURRENCY_*`; catálogos
   etiquetados en español (`types()`, `statuses()`, `currencies()`); helpers
   `isReceived()`, `isAccepted()`, `isRejected()`, `isMonetary()`,
   `canBeDecided()`.
2. Casts `amount => decimal:2`, `received_at => datetime`,
   `decided_at => datetime`.
3. Relaciones `donor()` (con `withTrashed()`), `registeredBy()`, `decidedBy()`
   y `bookCopies()`.
4. Scopes `byStatus`, `byType` y `search` (descripción + nombre del donante).
5. `LogsActivity` con `logOnlyDirty()` sobre los campos de decisión.
6. `Donor::donations()` y scopes `byType`/`search` completados; se conserva
   `transactions()` como relación legada.
7. `DonationFactory` con estados `received`, `accepted`, `rejected` y
   `monetary`; `DonorFactory` con `natural`/`juridica`.
8. Tests unitarios de constantes, casts, relaciones, scopes, factories y soft
   delete del donante.

## Decisiones tomadas

- **Etiquetas en el modelo:** los textos de UI salen de `types()`/`statuses()`
  para que el controlador y las vistas no contengan strings de dominio sueltos.
- **Búsqueda:** `Donation::search()` cubre descripción y nombre del donante con
  `LOWER()` + `LIKE ... ESCAPE`, portable entre PostgreSQL y SQLite.
- **`donor()` con `withTrashed()`:** una donación histórica debe seguir
  mostrando a su donante aunque se haya dado de baja lógicamente.
- **`bookCopies()`:** relación declarada desde ya; la columna
  `book_copies.donation_id` se crea en F3-T6. El test solo verifica el tipo de
  relación, sin consultar la tabla.
- **Sin strings del dominio en el controlador:** queda preparado para F3-T4.

## Archivos

- Creados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Models/Donation.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/database/factories/DonationFactory.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/tests/Unit/Models/DonationTest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/tests/Unit/Models/DonorTest.php`
- Modificados: ninguno en este paso (el modelo `Donor` se completó en F3-T1).
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (4 archivos) | Sin errores |
| `php artisan test --filter="DonationTest\|DonorTest"` | **10/10**, 48 aserciones |
| `php artisan test --compact` | **349/349**, 957 aserciones, 1 risky preexistente |
| `php artisan route:list` | OK |
| `php artisan migrate:fresh --seed` | OK |

## Seeders

- `DonationFactory` nueva; no se ejecuta en seeders de producción.
- No se modificó `DatabaseSeeder`.

## Deuda residual

- `Donation::bookCopies()` quedará operativa al crear
  `book_copies.donation_id` en F3-T6.
- La lógica de registrar/decidir y sus transacciones llega en F3-T4.

## Siguiente tarea habilitada

`F3-T4` · `DonationController`, requests y rutas.
