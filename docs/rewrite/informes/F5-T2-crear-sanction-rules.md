# F5-T2 · Crear `sanction_rules` y `sanction_rule_permissions`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `628eb69`
- **Estado:** completada

## Alcance ejecutado

1. `database/migrations/2026_12_04_000002_create_sanction_rules_table.php`
   - `sanction_rules`: `conduct`, `severity`, `measure_type`, `duration_days`,
     `is_active`, timestamps; índices por severidad, medida y estado.
   - `sanction_rule_permissions`: FK en cascada a `sanction_rules` y
     `permissions`, PK compuesta `(sanction_rule_id, permission_id)`.
   - PostgreSQL: `sanction_rules_severity_check`,
     `sanction_rules_measure_type_check` y `sanction_rules_duration_check`
     (duración obligatoria y > 0 solo para `SUSPENSION_TEMPORAL`, nula en el
     resto).
   - `down()` retira la pivote y luego la tabla (reversible).
2. `Permission::LECTOR_PERMISSIONS` (5 códigos) e `isLectorPermission()`.
3. `app/Rules/LectorPermissionRule.php`: rechaza cualquier permiso que no sea de
   nivel Lector (validación de aplicación que usará F5-T6).

## Decisiones

- La regla de negocio «solo permisos de Lector» vive en el modelo `Permission`
  (lista canónica) y en una `ValidationRule`, no en la pivote: la base no puede
  distinguir el nivel del permiso sin duplicar datos.
- El `CHECK` de duración se aplica solo en PostgreSQL, siguiendo la convención
  §4.5/§4.8 (SQLite valida por FormRequest y tests).
- `duration_days` se modela como `unsignedSmallInteger` (no hay suspensiones de
  más de 65 535 días) y el `CHECK` exige `> 0`.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_04_000002_create_sanction_rules_table.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Rules/LectorPermissionRule.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/SanctionRuleSchemaTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Rules/LectorPermissionRuleTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Permission.php`
- Eliminados: —

## Verificación

- `php -l`: sin errores en la migración, la regla y el modelo.
- `migrate:fresh --seed` (SQLite): OK.
- `migrate:fresh --seed` (PostgreSQL 17.12): OK.
- `\d sanction_rules`: los tres `CHECK` y los índices confirmados.
- `\d sanction_rule_permissions`: PK compuesta y dos FK `ON DELETE CASCADE`
  confirmadas.
- SQLite: 9 tests, 7 pasan y 2 se omiten (los `CHECK` son de PostgreSQL).
- PostgreSQL: 9/9 tests, 26 aserciones.
- Reversibilidad: `migrate:rollback --step=1` elimina ambas tablas y `migrate`
  las reconstruye.

## Seeders

Ninguno (el catálogo llega en F5-T4).

## Deuda residual

- El formulario y las restricciones de selección se implementan en F5-T6.
- La aplicación efectiva de los permisos restringidos llega en F5-T8.

## Siguiente tarea habilitada

F5-T3 · Crear `sanctions` y `sanction_permissions`.
