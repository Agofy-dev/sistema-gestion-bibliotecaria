# F4-T4 · `ReadingService`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `8b996d2`

## Alcance ejecutado

1. `App\Exceptions\BusinessRuleException` con campo asociado para convertir
   reglas de negocio en errores de validación (422).
2. `App\Services\ReadingService`:
   - `register(User $reader, BookCopy $copy, User $registeredBy): Reading`
     valida en el orden documentado: lector activo + `read_in_room`, ejemplar
     `ACTIVO`, sin lectura activa del lector (RN-02), sin lectura activa del
     ejemplar, y Director para ejemplares restringidos (RN-06). Crea dentro de
     una transacción con `lockForUpdate` sobre lector y ejemplar.
   - Auditoría en `activity_log` cuando el ejemplar es restringido (RN-07).
   - Conversión de la colisión de los índices parciales en
     `BusinessRuleException` (carrera entre peticiones).
   - `finalize(Reading, User, array): Reading` delega en `InspectionService`
     (implementación en F4-T5, dependencia explícita de la fase).
3. Constantes `User::STATUS_ACTIVA` / `STATUS_DESHABILITADA`.
4. `ReadingServiceTest` con 9 casos.

## Decisiones tomadas

- Todos los rechazos de datos se modelan como `BusinessRuleException` con el
  campo culpable, para que el controlador los convierta en 422. La restricción
  patrimonial usa `abort(403)` por ser autorización, no validación.
- `read_in_room` se evalúa sobre el rol del lector; en F5-T8 las sanciones
  `VIGENTE` retirarán ese permiso en autorización.
- La delegación a `InspectionService` se resuelve por contenedor dentro de
  `finalize()` para no acoplar la construcción del servicio a una clase que
  pertenece a la tarea siguiente. El test de rollback de la finalización se
  cierra en F4-T5, donde existe la inspección.
- No se crea ningún endpoint ni vista en esta tarea.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Exceptions/BusinessRuleException.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/ReadingService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/ReadingServiceTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/User.php`
- Eliminados: ninguno.

## Verificación

- `php -l`: OK.
- `php artisan test --compact`: **414/414**, 4 skipped esperados, 1179
  aserciones.
- Casos cubiertos: alta válida, RN-02 por lector, RN-02 por ejemplar, lector
  deshabilitado, lector sin `read_in_room`, ejemplar no operativo, 403 del
  Bibliotecario sobre restringido, Director sobre restringido con auditoría y
  lectura ordinaria sin auditoría.

## Seeders

Sin cambios.

## Deuda residual

- `finalize()` queda cableado; su implementación y pruebas llegan en F4-T5.
- Las sanciones vigentes se integran en F5-T8.

## Siguiente tarea habilitada

F4-T5 · `InspectionService`: inspeccionar y corregir (RN-04).
