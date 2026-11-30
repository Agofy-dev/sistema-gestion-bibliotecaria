# F3-T6 · FK `book_copies.donation_id` y backfill

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `bac0d2d`
- **Tipo:** migración de datos + modelo + factory

## Alcance ejecutado

1. `book_copies.donation_id` nullable, FK → `donations.id` con
   `ON DELETE SET NULL` e índice.
2. Backfill del legado:
   - Cada `transactions.type = 'donacion'` con `donor_id` genera una
     `donation` `BIBLIOGRAFICA` / `ACEPTADA`, con
     `registered_by_user_id = transactions.user_id`,
     `received_at = transaction_date` y
     `description = "Donación histórica <code>"`.
   - Los `transaction_details.book_copy_id` de esa transacción se enlazan al
     `donation_id` (solo si el ejemplar no tenía vínculo previo).
3. Backfill idempotente: reutiliza la donación histórica si ya existe por
   donante + fecha + descripción.
4. `BookCopy`: `donation_id` en `fillable` y relación `donation()`.
5. `BookCopyFactory::fromDonation()` para pruebas.
6. `DonationController::show()` vuelve a cargar siempre `bookCopies.book`
   (se retira el puente temporal de F3-T5).

## Decisiones tomadas

- **Transacciones sin donante:** no se pueden mapear porque
  `donations.donor_id` es NOT NULL. Sus ejemplares quedan con
  `donation_id = NULL` y se documentan aquí.
- **Metadatos de decisión:** el legado no registra qué Director decidió. La
  donación histórica queda `ACEPTADA` con `decided_by_user_id` y `decided_at`
  nulos; se prefiere no inventar la autoría.
- **Descripción:** `transactions` no tiene columna de observaciones; se deriva
  del código único de la transacción.
- **Idempotencia:** evita duplicar donaciones si se repite `up()` tras un
  `down()`.
- **`down()`:** elimina solo la FK, el índice y la columna. No elimina
  `donations` ni las transacciones originales (cumple el criterio de rollback).

## Archivos

- Creados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/database/migrations/2026_12_02_000003_add_donation_id_to_book_copies.php`
- Modificados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Models/BookCopy.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/database/factories/BookCopyFactory.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Controllers/Donations/DonationController.php`
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (4 archivos) | Sin errores |
| `php artisan migrate:fresh --seed` | OK |
| `php artisan migrate:rollback --step=1` | Columna `donation_id` eliminada |
| `php artisan migrate` | Backfill ejecutado |
| `sqlite3` (verificación) | Ver detalle abajo |
| `php artisan test --compact` | **361/361**, 1004 aserciones, 1 risky preexistente |

### Evidencia del backfill (fixture legado)

Se crearon 3 ejemplares (`LEG-1`, `LEG-2`, `LEG-3`) y dos transacciones
`donacion`:

| Transacción | Donante | Ejemplares | Resultado |
|---|---|---|---|
| `TRX-LEGACY-DON-1` | Donante Legado QA | LEG-1, LEG-2 | Donación #1 `ACEPTADA`; ambos ejemplares enlazados |
| `TRX-LEGACY-DON-2` | `NULL` | LEG-3 | Sin donación; ejemplar sin vínculo |

Conteos tras el `up()`:

- `donations = 1`.
- `LEG-1.donation_id = 1`, `LEG-2.donation_id = 1`, `LEG-3.donation_id = NULL`.
- Rollback + nuevo `up()`: `donations = 1` (sin duplicados) y vínculos
  restaurados.

Filas no mapeadas: **1** transacción de donación sin donante (LEG-3). Se
conserva intacta en `transactions` para revisión manual.

## Seeders

Ninguno afectado. El fixture legado se creó solo en la base local para verificar
el backfill y luego se eliminó con `migrate:fresh --seed`.

## Deuda residual

- La regla RF-12 (“solo donación `BIBLIOGRAFICA` y `ACEPTADA` puede originar
  ejemplares”) aún no tiene un formulario que permita elegir donación al crear
  un ejemplar. Se implementará cuando el catálogo exponga ese campo; el modelo
  ya contiene la relación.
- La trazabilidad visual de ejemplares se cubre en F3-T7.

## Siguiente tarea habilitada

`F3-T7` · Tests de CU-14 y permisos.
