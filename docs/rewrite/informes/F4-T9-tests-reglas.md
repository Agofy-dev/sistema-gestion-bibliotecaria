# F4-T9 · Tests de RN-02…RN-06

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `850ebc2`

## Alcance ejecutado

`tests/Feature/Circulation/BusinessRulesTest.php` (11 casos) que demuestra,
por regla:

| Regla | Test |
|---|---|
| RN-02 lector | `test_rn02_a_reader_cannot_hold_two_active_readings` (422) |
| RN-02 ejemplar | `test_rn02_a_copy_cannot_be_in_two_active_readings` (422) |
| RN-02 motor | `test_rn02_the_database_also_rejects_a_second_active_reading` |
| RN-03 | `test_rn03_an_active_reading_never_expires_with_time` (2 años después) |
| RN-04 cierre | `test_rn04_finalizing_creates_the_inspection_and_seals_the_reading` |
| RN-04 sin devolución sin inspección | `test_rn04_there_is_no_return_endpoint_without_inspection` |
| RN-05 | `test_rn05_restricted_copies_are_explicitly_flagged_in_inventory` |
| RN-06 | `test_rn06_only_the_director_operates_a_restricted_copy` |
| RN-07 | `test_rn07_restricted_readings_are_audited` |
| RN-04 corrección | `test_rn04_corrections_are_unique_and_belong_to_the_same_reading` |
| Permisos | `test_a_lector_cannot_manage_readings_or_inspections` |

Además se retiraron las últimas lecturas de `transactions` desde la UI de
sanciones: `FineController` ya no carga `transaction` y `fines/show` no muestra
la fila legada. La tabla y las FK permanecen para F5-T9/F7-T2.

## Decisiones tomadas

- Los tests de reglas viven en un archivo único y con nombres `rnXX_` para que
  el gate se verifique por inspección, sin depender de los tests de controller.
- RN-03 se demuestra con viaje en el tiempo (`travel(2)->years()`): no existe
  vencimiento ni cierre por horario.
- La ausencia de endpoint de devolución se prueba con `Route::has()` y con el
  rechazo de una finalización sin `result` (la lectura queda activa).
- RN-07 se incluye aunque el gate pide RN-02…06, porque es una obligación
  declarada en el alcance de la fase.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Circulation/BusinessRulesTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/FineController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/fines/show.blade.php`
- Eliminados: ninguno.

## Verificación

- `php -l`: OK.
- `php artisan test --compact`: **428/428**, 4 skipped esperados, 1259
  aserciones.
- `BusinessRulesTest`: **11/11**, 49 aserciones.

## Seeders

Sin cambios.

## Deuda residual

- `transactions`, `transaction_details`, `loans`, `reservations` y sus modelos
  quedan archivados para F5-T9/F7-T2.

## Siguiente tarea habilitada

Cierre de fase F4 y gate G4.
