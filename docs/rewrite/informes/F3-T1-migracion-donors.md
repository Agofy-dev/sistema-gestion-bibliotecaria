# F3-T1 · Migración de `donors`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `1002532`
- **Tipo:** migración + modelo + controlador + vistas

## Alcance ejecutado

1. `donors` alineada al diccionario: `donor_type VARCHAR(16) NOT NULL`
   (`PERSONA_NATURAL`/`PERSONA_JURIDICA`), `phone VARCHAR(30) NULL`,
   `email VARCHAR(255) NULL`, `name VARCHAR(200)`.
2. Backfill implícito de filas existentes como `PERSONA_NATURAL` mediante el
   default temporal; el default se retira en PostgreSQL después del backfill.
3. Retirados `status` y `disable`. Se conserva `deleted_at` según ADR-0001 D1.
4. `CHECK donors_donor_type_check` en PostgreSQL; en SQLite la validación queda
   en el Form Request (los tests corren en `:memory:`).
5. `Donor` con constantes, scopes `search`/`byType`, `donations()` y la relación
   legada `transactions()`.
6. `DonorController`, `Index/Store/UpdateDonorRequest`, factory y las cuatro
   vistas de donantes actualizadas (tipo, teléfono y correo; sin estado).

## Decisiones tomadas

- **Default temporal de `donor_type`:** solo para backfill. En PostgreSQL se
  elimina con `ALTER COLUMN ... DROP DEFAULT`; SQLite mantiene el default porque
  no soporta retirarlo sin reconstruir la tabla y los tests lo toleran.
- **Longitud de `name`:** se ajusta de 255 a 200 para coincidir con el
  diccionario; el `down()` la restaura.
- **Búsqueda:** por nombre, teléfono y correo, con `LOWER()` + `LIKE ... ESCAPE`
  para comportamiento idéntico en PostgreSQL y SQLite.
- **Filtro por tipo:** añadido al índice para que CU-14 pueda listar personas
  naturales y jurídicas por separado.

## Archivos

- Creados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/database/migrations/2026_12_02_000001_align_donors_to_er.php`
- Modificados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Models/Donor.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Controllers/PhysicalInventory/DonorController.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Requests/PhysicalInventory/IndexDonorRequest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Requests/PhysicalInventory/StoreDonorRequest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Requests/PhysicalInventory/UpdateDonorRequest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/database/factories/DonorFactory.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donors/index.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donors/create.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donors/edit.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/resources/views/donors/show.blade.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/tests/Feature/DonorControllerTest.php`
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (11 archivos PHP tocados) | Sin errores |
| `php artisan migrate:fresh --seed` | OK (SQLite local; no hay binarios PostgreSQL en el host) |
| `php artisan migrate:rollback --step=1` + `php artisan migrate` | OK (up/down/up reversible) |
| `sqlite3 .schema donors` | `id, name, timestamps, deleted_at, donor_type, phone, email`; sin `status`/`disable` |
| `php artisan route:list` | OK, 105 rutas |
| `php artisan test --compact` | **339/339**, 909 aserciones, 1 risky preexistente |
| Playwright (Chromium) | `/donors` y `/donors/create` renderizan; 4 campos; sin overflow móvil; 0 errores de consola |

> **Desviación de entorno:** el `.env` de este checkout apunta a SQLite y el host
> no tiene `psql`/`postgres`. El `CHECK` de PostgreSQL queda implementado y
> probado por código, pero la verificación local se hizo sobre SQLite. La suite
> usa SQLite `:memory:` de todos modos, tal como define `phpunit.xml`.

## Seeders

- `CatalogSeeder` no crea donantes; no requiere cambios.
- `DonorFactory` ya no genera `status`/`disable`; agrega estados `juridica()` y
  `natural()`.

## Deuda residual

- El `CHECK` de `donor_type` solo se aplica en PostgreSQL; en SQLite queda
  cubierto por Form Request + test.
- `Donor::donations()` apunta a `Donation`, que se crea en F3-T2.
- La ficha del donante aún no lista sus donaciones; se enlaza en F3-T5.

## Siguiente tarea habilitada

`F3-T2` · Crear `donations` (deuda: F3-T1 cerrada).
