# F2-T4 · Migración de `book_copies`

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `e5653cd`
- **Tipo:** migración + modelo + factory + adaptación de circulación legada

## Alcance ejecutado

- Nuevas columnas `is_restricted BOOLEAN NOT NULL DEFAULT false` y
  `operational_status VARCHAR(10) NOT NULL DEFAULT 'ACTIVO'`.
- Backfill del estado operativo documentado en la propia migración:
  - `disable = true` → `PERDIDO` (marcador legado de pérdida/baja).
  - `condition` en `perdido`/`extraviado` → `PERDIDO`.
  - resto → `ACTIVO`.
- Retirados `book_case_id`, `cota`, `shelf_level`, `condition`, `status` y
  `disable` (con sus índices y FK).
- Se conservan `barcode` (extensión D2) y `deleted_at` (D1).
- `BookCopy`: constantes `STATUS_ACTIVO|PERDIDO|DE_BAJA`, fillable/casts y
  factory con estados `restricted()`, `lost()`, `retired()`.
- `BookCase` pierde la relación inversa `copies()` (dependía de la columna
  eliminada).

## Adaptación de circulación legada (hasta F4)

Para no romper el módulo de transacciones antes de que F4 lo sustituya:

- `LoanService::availableCopies()` usa `operational_status = ACTIVO` y excluye
  ejemplares con detalle `PRESTADO` en transacciones activas/vencidas.
- `registerTransaction()` ya no escribe `status=false`; la ocupación queda en
  `transaction_details`.
- `processReturn()`: `perdido → PERDIDO`, `dañado → DE_BAJA`, `devuelto` no
  toca el estado operativo.
- `cancelTransaction()` no modifica el ejemplar.
- `StoreTransactionRequest` valida `operational_status = ACTIVO` y ausencia de
  un detalle `PRESTADO` **en una transacción activa/vencida** (no bloquea
  ejemplares de transacciones canceladas o completadas).
- Se retiran los eager loads de `bookCase` que ya no existen.

> Esta adaptación es transitoria y se documenta como deuda para F4-T8, donde la
> circulación legada queda dormida.

## Archivos

- **Creado:** `database/migrations/2026_12_01_000006_align_book_copies_to_er.php`
- **Modificados:** `app/Models/BookCopy.php`, `app/Models/BookCase.php`,
  `database/factories/BookCopyFactory.php`, `app/Services/BookService.php`,
  `app/Services/LoanService.php`,
  `app/Http/Requests/Circulation/StoreTransactionRequest.php`,
  `app/Http/Controllers/Circulation/TransactionController.php`,
  `app/Http/Controllers/PhysicalInventory/BookCopyController.php` y
  `app/Http/Controllers/Catalog/BookController.php` (eager loads).

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` | OK |
| `php artisan migrate:fresh --seed` | OK |
| `migrate:rollback --step=1` + `migrate` | OK |
| Columnas finales | `id, book_id, barcode, timestamps, deleted_at, is_restricted, operational_status` |
| Backfill con 4 filas legadas | `disable=true → PERDIDO`; `condition=perdido → PERDIDO`; `status=false/condition=bueno → ACTIVO`; normal → `ACTIVO` |

## Deuda residual

- [ ] `BookCopyController`, requests y vistas usan aún `cota`, `shelf_level`,
  `condition`, `status`, `book_case_id`; se reescriben en F2-T6.
- [ ] Tests de circulación legada usan `status/disable/condition`; se adaptan en
  F2-T8/F4.
- [ ] `book_copies.donation_id` se agrega en F3-T6.

## Siguiente tarea habilitada

`F2-T5` · Modelos y relaciones del catálogo.
