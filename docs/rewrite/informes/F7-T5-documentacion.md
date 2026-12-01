# F7-T5 · Regenerar diagramas y actualizar documentación

- **Fecha:** 2026-11-30
- **Agente:** OpenCode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f7-cierre`
- **Commits:** `172bc18` (esquema), `1960793` (documentación)

## Alcance ejecutado

1. **Esquema final volcado** desde PostgreSQL 17.12:
   - `docs/rewrite/informes/schema-final.sql` (1.807 líneas, 30 tablas de
     `public` = 21 de dominio + 9 de framework, 3 vistas, 16 `CHECK`).
2. **Reconciliación esquema ↔ diccionario:**
   - Se creó la vista faltante `v_valid_inspections`
     (`2026_12_06_000001_create_v_valid_inspections_view.php`).
   - Se retiró `users.suspended_until`
     (`2026_12_06_000002_drop_suspended_until_from_users.php`), transitoria
     hasta F5 y ausente del diccionario.
   - Se limpiaron sus referencias en `User` (log, fillable, cast) y
     `HistoryService`.
3. **Documentación actualizada:**
   - `01-brecha-base-de-datos.md`: §0 estado final (21/21 tablas, 3/3 vistas,
     11/11 `CHECK`, 0 brechas), resumen y tablas retiradas.
   - `02-brecha-clases-casos-de-uso-rbac.md`: §0 estado final, 21/21 CU +
     CU-A01, clases de reporte y RBAC resueltos.
   - `README.md`: F7 6/6, 56/56 tareas.
   - `07-registro-de-progreso.md`: fila de cierre.
4. **Diagramas:** el `.drawio` fuente del ER/BD ya declara las tres vistas y
   las extensiones no dibujadas; el código se alineó al diagrama, no al revés.
   No fue necesario reexportar PNG. Las diferencias aprobadas (D1 `deleted_at`,
   D2 `barcode`/`imagen_portada`) quedan documentadas en el ADR-0001 y en §0 de
   `01`.
5. **Tag `rewrite-v1`:** se creará al cerrar F7-T6, porque G7 incluye la
   auditoría automática y el tag debe apuntar al commit con el gate completo.

**No se tocó:** lógica de negocio, RBAC, paleta ni vistas.

## Decisiones tomadas

- **La vista faltante se implementó, no se eliminó del diccionario:** es
  normativa y el diagrama ya la declara; el código era el que estaba incompleto.
- **`suspended_until` se elimina:** F1 la conservó “hasta que F5 retire el
  módulo de multas”; F5 ya lo hizo y la sanción vigente vive en `sanctions` +
  `v_active_restrictions`.
- **No se reescriben los diagnósticos históricos:** `01` y `02` conservan el
  diagnóstico inicial y anteponen el estado final, para no perder trazabilidad.

## Archivos

### Creados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_06_000001_create_v_valid_inspections_view.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/database/migrations/2026_12_06_000002_drop_suspended_until_from_users.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Schema/ValidInspectionsViewTest.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/schema-final.sql`

### Modificados

- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/User.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/History/HistoryService.php`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/01-brecha-base-de-datos.md`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/02-brecha-clases-casos-de-uso-rbac.md`
- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/README.md`

## Verificación

- `php -l`: sin errores.
- `migrate:fresh --seed`: limpio en SQLite, `ramo_sucre` y `ramo_sucre_test`.
- Vistas en PostgreSQL: `v_active_restrictions`, `v_book_copy_status`,
  `v_valid_inspections` (3/3).
- `ValidInspectionsViewTest` (PostgreSQL): **2/2, 6 aserciones**; la vista
  oculta la inspección corregida y expone las columnas.
- `php artisan test --compact` (SQLite):
  **511 tests, 478 pasan, 33 omitidos, 0 risky, 1871 aserciones**.
- `schema-final.sql`: sin `suspended_until`; contiene las 3 vistas y los
  `CHECK` de F7-T3.

## Seeders

Sin cambios.

## Deuda residual

- Tag `rewrite-v1` pendiente hasta cerrar G7 (F7-T6).
- El esquema SQLite no incluye las 3 vistas; sigue cubierto por scopes
  Eloquent y tests con guarda de driver.

## Siguiente tarea habilitada

**F7-T6** · Auditoría final esquema ↔ diccionario.
