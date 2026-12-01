# F4-T5 · `InspectionService`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `fce1123`

## Alcance ejecutado

1. `App\Services\InspectionService`:
   - `inspect(Reading, User, string, ?string): Inspection` valida resultado,
     exige lectura activa, bloquea lecturas restringidas a un Director y crea
     la inspección original + `finalized_at = inspected_at` en una sola
     transacción con `lockForUpdate`.
   - `correct(Inspection, User, string, ?string): Inspection` exige original,
     no corregida, lectura finalizada y misma lectura; crea la corrección sin
     tocar `finalized_at`.
   - Auditoría en `activity_log` para inspección y corrección (RN-07).
2. `ReadingService::finalize()` ahora devuelve la lectura refrescada tras
   delegar en `InspectionService::inspect()`.
3. `InspectionServiceTest` con 11 casos, incluido el rollback de la
   finalización cuando la inspección es inválida.

## Decisiones tomadas

- El resultado del servicio no escribe condición ni disponibilidad: la
  condición se deriva de la última inspección válida (F4-T3).
- La corrección hereda `reading_id` de la original; el motor refuerza la
  pertenencia con la FK compuesta de F4-T2.
- El 403 de ejemplar restringido se aplica tanto a inspección como a
  corrección: el Bibliotecario no "gestiona" lecturas patrimoniales (RN-06).
- La excepción de devolución inmediata del Director (RN-04) queda fuera hasta
  que la institución valide sus criterios (normativa §Decisiones, punto 4).

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/InspectionService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/InspectionServiceTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/ReadingService.php`
- Eliminados: ninguno.

## Verificación

- `php -l`: OK.
- `php artisan test --compact`: **425/425**, 4 skipped esperados, 1204
  aserciones.
- Casos: inspección sella la lectura; segunda inspección rechazada; finalize
  devuelve la lectura cerrada; inspección inválida deja la lectura activa;
  corrección de la misma lectura; corrección única; corrección de corrección
  rechazada; resultado inválido; 403 de Bibliotecario en restringido; Director
  autorizado; auditoría.

## Seeders

Sin cambios.

## Deuda residual

- Sin endpoints todavía: F4-T6 los expone y traduce las excepciones a 422.

## Siguiente tarea habilitada

F4-T6 · `ReadingController`, requests y rutas.
