# F7-T4 · Suite completa y cobertura de las 13 RN

- **Fecha:** 2026-11-30
- **Agente:** OpenCode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f7-cierre`
- **Commits:** `8ca937e`, `e5bbb18`

## Alcance ejecutado

1. Suite completa en SQLite `:memory:` y en PostgreSQL 17.12
   (`ramo_sucre_test`).
2. `migrate:fresh --seed` en `ramo_sucre` y `ramo_sucre_test`.
3. Matriz de cobertura RN-01…RN-13 en
   [`cobertura-rn.md`](cobertura-rn.md): 13/13 con al menos un test.
4. Smoke de 52 rutas GET principales × 3 roles (156 peticiones) verificando
   que ninguna devuelve 5xx (`tests/Feature/SmokeRoutesTest.php`).
5. `php -l` sobre `app/`, `database/`, `routes/`, `config/` y `tests/`.
6. Revisión de `TODO`/`FIXME`/código comentado: sin hallazgos; se retiró el
   único import comentado de Breeze (`tests/Feature/ExampleTest.php`).
7. Limpieza de código muerto detectada en F7-T3:
   - `StoreRoleRequest`, `StorePermissionRequest`, `UpdatePermissionRequest`
     (sin rutas y con columnas eliminadas);
   - `RoleFactory` (generaba nombres fuera del dominio fijo).
8. Tests ajustados para respetar `roles.name` (`visitante`/`role_*` ya no son
   válidos): `ReadingServiceTest` y `UserServiceTest`.
9. Eliminado el test “risky” `ActivityLogTest::test_password_change_is_never_logged`
   agregando la aserción de conteo.

## Decisiones tomadas

- **RN-09 necesitaba test propio:** se agregó uno que registra una lectura a las
  03:15 y comprueba que el sistema no evalúa horario de atención.
- **El smoke es un test, no un script suelto:** corre en la suite y en CI con
  `php artisan test --filter=SmokeRoutesTest`, sin depender de sesiones curl.
- **Pint no es gate del proyecto:** `composer.json` no lo ejecuta. `pint --test`
  reporta deuda de estilo preexistente en todo el repo; se formatearon solo los
  archivos nuevos de F7. No se reformateó el resto para no mezclar dominios.
- **Riesgo eliminado, no silenciado:** el test sin aserciones se corrigió.

## Archivos

### Creados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/SmokeRoutesTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/cobertura-rn.md`

### Modificados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Circulation/BusinessRulesTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/ActivityLogTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/ReadingServiceTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/UserServiceTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/ExampleTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Schema/DomainCatalogTest.php`

### Eliminados

- `app/Http/Requests/{StoreRoleRequest,StorePermissionRequest,UpdatePermissionRequest}.php`
- `database/factories/RoleFactory.php`

## Verificación

- `php -l` (todos los PHP de `app database routes config tests`): sin errores.
- `route:list`: 108 rutas, sin excepciones.
- `migrate:fresh --seed`:
  - `ramo_sucre` (PostgreSQL 17.12): limpio.
  - `ramo_sucre_test` (PostgreSQL 17.12): limpio.
- `php artisan test --compact` (SQLite):
  **509 tests, 478 pasan, 31 omitidos, 0 risky, 1871 aserciones**.
- `php artisan test --compact` (PostgreSQL 17.12):
  **509 tests, 509 pasan, 0 omitidos, 0 risky, 1916 aserciones**
  (857 s). Incluye los 22 tests de integridad y los `@group pgsql`.
- Smoke: **156/156 peticiones < 500**.
- `vendor/bin/pint --test`: falla por deuda preexistente; archivos nuevos de F7
  formateados.

### Esquema observado en PostgreSQL

- 21 tablas de dominio (las 30 de `public` incluyen 9 tablas de framework).
- 2 de las 3 vistas del diccionario: `v_book_copy_status` y
  `v_active_restrictions`. **Falta `v_valid_inspections`**; se creará en F7-T5
  al reconciliar el esquema final (el diccionario la exige y el diagrama la
  declara).

## Seeders

Sin cambios. Se ejecutaron `RoleSeeder`, `PermissionSeeder`, `RolePermissionSeeder`,
`UserSeeder`, `SanctionRuleSeeder` y `CatalogSeeder` en ambas bases.

## Deuda residual

- `v_valid_inspections` ausente: se resuelve en F7-T5 con migración nueva y se
  valida en F7-T6.
- Deuda de estilo general (Pint) preexistente; no es gate del proyecto.
- Los tests `@group pgsql` y de vistas siguen omitidos en SQLite por diseño.

## Siguiente tarea habilitada

**F7-T5** · Regenerar diagramas y actualizar documentación.
