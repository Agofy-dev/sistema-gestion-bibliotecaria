# F7-T3 · `CHECK` de dominios e integridad referencial

- **Fecha:** 2026-11-30
- **Agente:** OpenCode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f7-cierre`
- **Commit:** `f7c5d76`

## Alcance ejecutado

1. Auditoría de los 11 dominios de `01 §5`:
   - Ya existían 8 desde F3–F5 (donaciones, inspecciones, incidencias, reglas y
     sanciones).
   - Faltaban 3: `roles.name`, `users.status` y
     `book_copies.operational_status`.
2. Migración `2026_12_05_000003_add_domain_checks_and_align_foreign_keys.php`:
   - agrega los 3 `CHECK` faltantes;
   - alinea a `ON DELETE RESTRICT` las FK `book_copies.book_id` (era CASCADE),
     `users.role_id` y `donations.donor_id` (eran NO ACTION).
   - Todo va bajo guarda `pgsql`; `down()` revierte constraints y acciones.
3. Reglas condicionales verificadas (ya existentes): importe/moneda solo en
   donación monetaria, duración y vencimiento solo en suspensión temporal,
   cierre con metadatos y una sanción por incidencia.
4. Tests nuevos:
   - `tests/Feature/Schema/PostgresIntegrityTest.php` (`@group pgsql`):
     22 pruebas de `CHECK`, condicionales, único de incidencia y FK restrict.
   - `tests/Feature/Schema/DomainCatalogTest.php`: réplica en SQLite de los 11
     catálogos de dominio.
   - Validación HTTP de tipo de donación y de gravedad/medida de regla.

**No se tocó:** lógica de servicios, vistas ni datos.

## Decisiones tomadas

- **Solo 3 `CHECK` nuevos**: el resto ya estaba implementado y se revalidó; no
  se duplicaron constraints.
- **FK explícitas**: el diccionario §9 pide RESTRICT para `book_copies.book_id`,
  `users.role_id` y `donations.donor_id`. Se hicieron explícitas para que el
  esquema lo declare y no dependa del NO ACTION por defecto.
- **Borrar una lectura con inspecciones falla** (`23503`): es la acción
  documentada por el diccionario (historia) y así se prueba.
- **SQLite no altera FK ni aplica estos CHECK**: se documenta y se cubre con
  Form Requests + `DomainCatalogTest`; la prueba vinculante es PostgreSQL.

## Evidencia PostgreSQL

`pg_constraint` sobre `ramo_sucre_test` (17.12) muestra 15 constraints:

```
book_copies.book_copies_operational_status_check
donations.donations_amount_check
donations.donations_currency_check
donations.donations_status_check
donations.donations_type_check
incidents.incidents_status_check
inspections.inspections_result_check
roles.roles_name_check
sanction_rules.sanction_rules_duration_check
sanction_rules.sanction_rules_measure_type_check
sanction_rules.sanction_rules_severity_check
sanctions.sanctions_closure_check
sanctions.sanctions_expires_check
sanctions.sanctions_status_check
users.users_status_check
```

Acciones referenciales (`confdeltype` = `r`):

```
readings_book_copy_id_foreign del=r
inspections_reading_id_foreign del=r
book_copies_book_id_foreign del=r
users_role_id_foreign del=r
donations_donor_id_foreign del=r
```

## Archivos

### Creados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_05_000003_add_domain_checks_and_align_foreign_keys.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Schema/PostgresIntegrityTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Schema/DomainCatalogTest.php`

### Modificados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/SanctionRuleControllerTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Donations/DonationControllerTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/01-brecha-base-de-datos.md`

## Verificación

- `php -l`: sin errores.
- `migrate:fresh --seed`: limpio en SQLite local y en `ramo_sucre_test`
  (PostgreSQL 17.12).
- `route:list`: 108 rutas, sin excepciones.
- `php artisan test --compact` (SQLite): **500 tests, 476 pasan, 24 omitidos,
  1 risky, 1711 aserciones**. 0 fallos.
- `php artisan test --filter=PostgresIntegrityTest` (PostgreSQL):
  **22/22, 22 aserciones**.
- `pg_constraint`: 15 `CHECK` y 5 FK restrict verificadas (§Evidencia).
- Violaciones comprobadas con SQLSTATE: `23514` (CHECK), `23505` (único) y
  `23503` (FK).

## Seeders

Sin cambios. `RoleSeeder`, `DonationFactory` y `SanctionRuleSeeder` ya respetan
los dominios.

## Deuda residual

- SQLite no replica `CHECK` ni cambios de FK; queda cubierto por aplicación y
  documentado.
- Se detectaron `StoreRoleRequest` y `StorePermissionRequest` sin ruta que los
  use y con columnas eliminadas (`roles.key`, `permissions.module/action`). Se
  retiran en F7-T4 (limpieza de código muerto).
- FK de auditoría (`donations.registered_by_user_id`,
  `donations.decided_by_user_id`) siguen en NO ACTION/SET NULL; los usuarios se
  borran lógicamente, por lo que no hay pérdida de historia.

## Siguiente tarea habilitada

**F7-T4** · Suite completa y cobertura de las 13 RN.
