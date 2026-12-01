# F4-T8 · Migración de datos y conmutación de la circulación

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `fc5ef0b`

## Alcance ejecutado

1. Comando `readings:migrate-legacy` (idempotente, `--dry-run`, `--report`):
   - cada `transaction_details` de una transacción `prestamo` genera una
     lectura (`reader_user_id` y `registered_by_user_id` = `transactions.user_id`,
     `started_at` = `transaction_date`);
   - `devuelto` → lectura finalizada + inspección `BUENAS_CONDICIONES`;
   - `dañado` → inspección `CON_DAÑOS`;
   - `perdido` → inspección `CON_DAÑOS` + `book_copies.operational_status = PERDIDO`;
   - transacción abierta con varios detalles: la primera lectura queda activa y
     el resto se cierra administrativamente con inspección
     `BUENAS_CONDICIONES` (RN-02 solo admite una activa por lector);
   - si ya existe una lectura activa del lector, la legada se cierra igualmente;
   - las transacciones no `prestamo` y los estados desconocidos se reportan.
2. `FineService` extraído de `LoanService` con la lógica de sanciones intacta;
   `FineController` usa el nuevo servicio.
3. Retirados: `TransactionController`, `LoanService`, los tres Form Requests de
   transacciones, `TransactionResource`, vistas `transactions/*`, rutas
   `transactions.*`, títulos/breadcrumbs y sus tests.
4. `fines/show` muestra el código de la transacción sin enlace moribundo.
5. `tests/Feature/Console/MigrateLegacyReadingsTest.php` (8 casos) y
   `tests/Unit/Services/FineServiceTest.php` (4 casos).

## Decisiones tomadas

- **Se conservan** `transactions`, `transaction_details`, `Transaction`,
  `TransactionDetail`, `loan_id`/FK de `fines` y sus modelos: `fines` aún
  depende de ellos y se archivan en F5-T9/F7-T2.
- La idempotencia se apoya en la terna lector + ejemplar + `started_at`, sin
  agregar columnas fuera del diccionario.
- Las lecturas múltiples de una misma transacción abierta se cierran con
  inspección `BUENAS_CONDICIONES` y observación de cierre administrativo:
  es una decisión de migración, no una regla de negocio nueva.
- `LoanService` no podía borrarse sin mover las sanciones; `FineService`
  reproduce los métodos sin cambios de comportamiento.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Console/Commands/MigrateLegacyReadings.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/FineService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Console/MigrateLegacyReadingsTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/FineServiceTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/FineController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/fines/show.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Resources/ResourceTest.php`
- Eliminados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/TransactionController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/LoanService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Circulation/{IndexTransactionRequest,StoreTransactionRequest,ReturnTransactionRequest}.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Resources/TransactionResource.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/transactions/{index,create,show}.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Circulation/TransactionControllerTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/LoanServiceTest.php`

## Verificación

- `php -l`: OK en comando, servicio, controlador y tests.
- `php artisan route:list`: **109 rutas**, sin `transactions.*`; `/transactions`
  devuelve **404** y `/readings` redirige a login (302).
- `php artisan test --compact` (SQLite): **417/417**, 4 skipped esperados, 1210
  aserciones.
- PostgreSQL 17.12 (Clementine, `ramo_sucre_test`) con fixture legado
  `TRX-F4-LEGACY` (devuelto/dañado/perdido) + `TRX-F4-DONACION`:
  - 3 lecturas finalizadas, 3 inspecciones (2 `CON_DAÑOS`, 1
    `BUENAS_CONDICIONES`), 1 ejemplar `PERDIDO`, 1 fila no mapeada;
  - segunda ejecución: 0 creadas, 3 omitidas (idempotencia);
  - reporte CSV con la transacción de donación.
- `fines`: `FineControllerTest` y `FineServiceTest` verdes; `fines/show` ya no
  enlaza a una ruta eliminada.

## Seeders

Sin cambios.

## Deuda residual

- `transactions`, `transaction_details` y `loans` quedan dormidos hasta
  F5-T9/F7-T2, tal como autoriza el gate.
- `User::hasPermission` conserva alias de permisos legados (`transactions.*`)
  solo como compatibilidad de códigos; se retiran en F7.

## Siguiente tarea habilitada

F4-T9 · Tests de reglas RN-02…RN-06.
