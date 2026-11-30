# F7-T2 · Retirar modelos y recursos del legado

- **Fecha:** 2026-11-30
- **Agente:** OpenCode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f7-cierre`
- **Commit:** `d391d9d`

## Alcance ejecutado

1. Se confirmó que `legacy_fines` era la única tabla ya renombrada; sus FK
   apuntaban a `transactions`, `transaction_details`, `loans`, `book_copies` y
   `users`. Se resolvieron eliminando `legacy_fines` primero y los detalles
   antes de `transactions`.
2. Migración `2026_12_05_000002_drop_legacy_circulation_tables.php`:
   - `up()`: elimina `legacy_fines`, `fines`, `legacy_transaction_details`,
     `transaction_details`, `legacy_transactions`, `transactions`,
     `legacy_loans`, `loans`, `legacy_reservations` y `reservations`.
   - `down()`: recrea las cinco tablas vacías con su esquema e índices. No
     recupera datos (D4: datos de desarrollo descartables).
3. Eliminados modelos `Loan`, `Reservation`, `Transaction`,
   `TransactionDetail` y `RolePermission` (este último sin uso).
4. Eliminados `BookResource` y `UserResource` (huérfanos y con columnas ya
   inexistentes).
5. Eliminados los comandos `readings:migrate-legacy` y
   `donations:audit-legacy` junto con sus tests: dependían de tablas retiradas.
6. Limpiadas relaciones legadas: `User::{loans,reservations,transactions}`,
   `Book::{loans,reservations}`, `BookCopy::transactionDetails` y
   `Donor::transactions`.
7. Retirados los alias de permiso `transactions.*` de `User`.
8. Eliminadas factories y tests del legado; `FinesArchivedTest` se actualizó al
   estado final (la tabla archivada ya no existe).

**No se tocó:** circulación vigente (`readings`, `inspections`), sanciones,
catálogo ni vistas.

## Decisiones tomadas

- **Sin exportación previa**: el ADR-0001 D4 declara descartables los datos de
  desarrollo; no hay datos de producción que conservar. Se documenta aquí.
- **Comandos legados eliminados**: una vez sin tablas de origen no pueden
  ejecutarse; conservarlos sería código muerto. Su historia queda en git
  (`MigrateLegacyReadings` de F4-T8, `AuditLegacyDonations` del hardening).
- **`down()` recrea estructura, no datos**: coherente con la política de
  migraciones reversibles.

## Archivos

### Creados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_05_000002_drop_legacy_circulation_tables.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Legacy/LegacyCirculationRemovalTest.php`

### Modificados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/User.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Book.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/BookCopy.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Donor.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/FinesArchivedTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/UserTest.php`

### Eliminados

- `app/Models/{Loan,Reservation,Transaction,TransactionDetail,RolePermission}.php`
- `app/Http/Resources/{BookResource,UserResource}.php`
- `app/Console/Commands/{MigrateLegacyReadings,AuditLegacyDonations}.php`
- `database/factories/{Loan,Reservation,Transaction,TransactionDetail}Factory.php`
- `tests/Feature/Console/{MigrateLegacyReadingsTest,LegacyDonationAuditTest}.php`
- `tests/Unit/Models/TransactionTest.php`
- `tests/Unit/Resources/ResourceTest.php`

## Verificación

- `php -l`: sin errores en los archivos modificados y la migración.
- `route:list`: 108 rutas; sin `loans`, `reservations`, `transactions` ni
  `fines`.
- `migrate:fresh --seed`: limpio en SQLite local.
- `down()`/`up()` de ambas migraciones F7 probados en tinker: recrean y vuelven
  a eliminar las tablas.
- `php artisan test --compact`: **481 tests, 472 pasan, 9 omitidos, 1 risky,
  1691 aserciones**. 0 fallos.
- `composer dump-autoload -o`: sin clases huérfanas.
- `grep -rn "Transaction\|Loan\|Reservation\|Fine" app/ routes/ resources/`:
  sin referencias (la única coincidencia es el nombre del test nuevo).

## Seeders

Sin cambios. Ningún seeder creaba préstamos, reservas, transacciones ni multas.

## Deuda residual

- Los datos históricos de demostración no se conservan (D4).
- La corrida PostgreSQL queda para el cierre de fase.

## Siguiente tarea habilitada

**F7-T3** · `CHECK` de dominios e integridad referencial.
