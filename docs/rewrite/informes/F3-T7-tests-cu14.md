# F3-T7 · Tests de CU-14 y permisos

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `812f218`
- **Tipo:** tests de feature y unitarios

## Alcance ejecutado

Se amplió `DonationControllerTest` y `DonationTest` para cubrir el CU-14
completo:

- Bibliotecario registra una donación (estado `RECIBIDA`, autor, donante).
- Director acepta y rechaza; sellos de decisión y `activity_log`.
- Bibliotecario recibe 403 al decidir; Lector recibe 403 en índice, alta,
  creación y detalle.
- Donación monetaria exige importe y moneda; importe positivo; moneda válida.
- Rechazo exige justificación.
- No se decide dos veces (422) y no se sobrescribe la decisión.
- Ejemplar vinculado visible en el detalle y relación Eloquent
  `BookCopy::donation()` / `Donation::bookCopies()`.
- Filtros por estado, tipo y búsqueda por donante/descripción; paginación 15.
- `donor_id` debe existir y no estar soft-deleted.
- Las rutas `donations.edit`, `donations.update` y `donations.destroy` no
  existen.
- Esquema de `donations` y columna `book_copies.donation_id` verificados.

## Cobertura de la tarea

- [x] Bibliotecario registra donación; Director decide.
- [x] Bibliotecario no decide (403); Lector no accede.
- [x] Donación monetaria exige monto y moneda.
- [x] Rechazo exige justificación.
- [x] No se decide dos veces.
- [x] Ejemplar vinculado a donación.
- [x] Búsqueda y filtros.

## Archivos

- Creados: ninguno.
- Modificados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/tests/Feature/Donations/DonationControllerTest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/tests/Unit/Models/DonationTest.php`
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (2 archivos) | Sin errores |
| `php artisan test --filter="DonationControllerTest\|DonationTest"` | **29/29**, 128 aserciones |
| `php artisan test --compact` | **372/372**, 1048 aserciones, 1 risky preexistente |
| `php artisan migrate:fresh --seed` | OK |
| `php artisan route:list` | OK, 110 rutas |

> El test de búsqueda con acentos requirió `urlencode()` en el query string;
> sin él, el cliente de pruebas enviaba `poes�_a` y no encontraba resultados.
> La vista y el scope funcionan con el término percent-encoded.

## Seeders

Ninguno afectado. La cobertura usa factories (`DonationFactory`,
`DonorFactory`, `BookCopyFactory::fromDonation`).

## Deuda residual

- La regla RF-12 de vincular solo donaciones `BIBLIOGRAFICA`/`ACEPTADA` sigue
  pendiente de un formulario de ejemplares que exponga `donation_id` (ver
  F3-T6).
- Playwright visual final de P0 continúa pendiente como deuda global.

## Siguiente tarea habilitada

Gate **G3** y, tras aprobación, `F4-T1` (tabla `readings`).
