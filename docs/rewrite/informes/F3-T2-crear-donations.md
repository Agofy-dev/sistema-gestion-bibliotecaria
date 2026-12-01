# F3-T2 · Crear `donations`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `0475e71`
- **Tipo:** migración

## Alcance ejecutado

Tabla `donations` con el esquema del diccionario:

- `donor_id` FK → `donors.id` (NOT NULL, sin borrado en cascada).
- `registered_by_user_id` FK → `users.id` (NOT NULL).
- `donation_type VARCHAR(14)` (`BIBLIOGRAFICA`/`ARTICULOS`/`MONETARIA`).
- `received_at TIMESTAMPTZ NOT NULL`, `description TEXT NOT NULL`,
  `observations TEXT NULL`.
- `amount NUMERIC(14,2) NULL`, `currency VARCHAR(10) NULL`
  (`BOLIVARES`/`DOLARES`/`EUROS`).
- `status VARCHAR(10) NOT NULL DEFAULT 'RECIBIDA'`.
- `decided_by_user_id` FK → `users.id` nullable con `ON DELETE SET NULL`,
  `decided_at`, `decision_observations`.
- Índices en `status`, `donation_type` y `received_at`.

En PostgreSQL se agregan cuatro `CHECK`:

1. `donation_type` en el dominio.
2. `status` en `RECIBIDA`/`ACEPTADA`/`RECHAZADA`.
3. `currency` nula o en el dominio.
4. Regla monetaria bidireccional: `MONETARIA` exige `amount > 0` + `currency`;
   los otros tipos exigen ambos campos nulos.

## Decisiones tomadas

- **Sin `deleted_at`:** la donación no se edita ni se elimina; se decide una vez.
  El bloque del diccionario para `donations` tampoco lo incluye. ADR-0001 D1 se
  aplica a entidades con ciclo de vida editable, no a este registro de decisión.
- **`registered_by_user_id` sin `nullOnDelete`:** debe conservarse quién recibió
  la donación. Los usuarios usan soft delete, por lo que la FK no se rompe.
- **Regla monetaria:** el `CHECK` de PostgreSQL es la última barrera; en SQLite
  (tests) la garantía será el Form Request + test de F3-T4/F3-T7, como permite
  la propia tarea.
- **Índices:** added para los filtros de `index` (estado, tipo y fecha).

## Archivos

- Creados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/database/migrations/2026_12_02_000002_create_donations_table.php`
- Modificados: ninguno.
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` | Sin errores |
| `php artisan migrate:fresh --seed` | OK |
| `sqlite3 .schema donations` | Columnas, FKs e índices coinciden con el bloque objetivo |
| `php artisan migrate:rollback --step=1` + `migrate` | OK (reversible) |
| `php artisan route:list` | OK |
| `php artisan test --compact` | **339/339**, 909 aserciones, 1 risky preexistente |

> **Limitación de entorno:** no hay PostgreSQL en el host; los `CHECK` quedan
> escritos con guarda `pgsql` y la suite corre en SQLite `:memory:`. La
> verificación de la regla monetaria en SQLite se hará por HTTP en F3-T7.

## Seeders

Ninguno afectado.

## Deuda residual

- La validación monetaria en SQLite llega con `StoreDonationRequest` (F3-T4) y
  su test (F3-T7).
- El modelo, la factory y las relaciones llegan en F3-T3.

## Siguiente tarea habilitada

`F3-T3` · Modelos `Donor` y `Donation`.
