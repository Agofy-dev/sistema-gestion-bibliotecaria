# Fase 5 · Cierre y gate G5

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones` (desde `develop`, sin merge)
- **Base:** `develop` @ `0635fbc`
- **Estado:** **G5 APROBADO CON OBSERVACIONES**

---

## 1. Tareas completadas

| Tarea | Resultado | Commit |
|---|---|---|
| F5-T1 · Crear `incidents` | FK compuesta lectura↔ejemplar, CHECK de estado | `e4cef73` |
| F5-T2 · `sanction_rules` + pivote | CHECK de dominios y duración; `LectorPermissionRule` | `628eb69` |
| F5-T3 · `sanctions` + pivote | `incident_id` UNIQUE, snapshots y CHECK de cierre | `58ec9b0` |
| F5-T4 · Modelos y seeder | `Incident`/`SanctionRule`/`Sanction`, factories y catálogo | `9e3eef7` |
| F5-T5 · Incidencias | Rutas, controlador, vistas y cierre sin sanción | `da199dc` |
| F5-T6 · Reglas | CRUD sin borrado, matriz de 5 permisos, Alpine | `d81b45f` |
| F5-T7 · Sanciones | `SanctionService`, snapshots, comando `sanctions:expire` | `34e0e4b` |
| F5-T8 · Restricciones | `v_active_restrictions`, permisos efectivos, bloqueo de lectura | `26f458c` |
| F5-T9 · Archivar `fines` | `legacy_fines` y retiro del módulo | `20458ba` |
| F5-T10 · Tests RN | 9 casos de aceptación RN-10/RN-11 | `0723ff1` |

Commits de docs (reclamo/cierre) intercalados, sin `--amend` ni force-push.

---

## 2. Gate G5 · criterio por criterio

| # | Criterio | Evidencia | Estado |
|---|---|---|---|
| 1 | 5 tablas nuevas con `CHECK` y PK compuestas | PostgreSQL 17.12: `incidents`, `sanction_rules`, `sanction_rule_permissions`, `sanctions`, `sanction_permissions`. CHECK: `incidents_status_check`, `sanction_rules_{severity,measure_type,duration}_check`, `sanctions_{status,expires,closure}_check`. PK compuestas: `sanction_rule_permissions(sanction_rule_id, permission_id)` y `sanction_permissions(sanction_id, permission_id)`. Además `sanctions_incident_id_unique` y `incidents_reading_copy_foreign` | ✅ |
| 2 | Solo el Director opera incidencias/sanciones/reglas | Rutas con `manage_incidents_sanctions` / `manage_sanction_rules`; tests: Bibliotecario y Lector → 403 en incidencias, sanciones y reglas (F5-T5, T6, T7, T10) | ✅ |
| 3 | RN-10/RN-11 demostradas | `SanctionsBusinessRulesTest` 9/9: exclusividad del Director, incidencia sin sanción `SIN_SANCION`, snapshots inmutables, una sanción por incidencia, cierre y expiración | ✅ |
| 4 | `fines` archivada y módulo retirado | `legacy_fines` existe y `fines` no; `/fines` → **404**; sin modelo/controlador/servicio/requests/resource/factory/vistas/rutas de multas; conservación de conteo 2→2 al hacer rollback/migrate del rename | ✅ |
| 5 | Restricciones vigentes aplicadas en autorización | `User::activeRestrictions()` + `hasPermission` resta restricciones; `ReadingService` bloquea `read_in_room`; vista `v_active_restrictions`; UI marca «RESTRINGIDO por sanción»; al cerrar/vencer se libera | ✅ |
| 6 | Tests verdes | SQLite **480/480** (9 skip pgsql, 1 risky); PostgreSQL 17.12 **480/480**, 1 540 aserciones | ✅ |

---

## 3. Verificación técnica

| Comprobación | Resultado |
|---|---|
| `php -l` sobre todos los PHP del diff `develop..HEAD` | Sin errores |
| `php artisan route:list` | 114 rutas; 9 de `sanctions.*`/`sanction-rules.*` |
| `php artisan migrate:fresh --seed` (SQLite) | OK |
| `php artisan migrate:fresh --seed` (PostgreSQL 17.12) | OK |
| Reversibilidad de migraciones F5 | Rollback/migrate verificado en las 5 migraciones (tablas, vista y rename) |
| `php artisan sanctions:expire` | Ejecuta y reporta conteo |
| `php artisan schedule:list` | `sanctions:expire` diario (00:00) |
| Playwright (Chromium) | Alta de incidencia → cierre sin sanción; alta/edición/desactivación de regla con duración Alpine; aplicar → levantar sanción; lector restringido marcado y deshabilitado; `/fines` 404 y dashboard → `/sanctions`. **0 errores de consola** |
| Suite SQLite | 480 tests · 471 pasan · 9 omitidos (pgsql) · 1 risky · 1 517 aserciones |
| Suite PostgreSQL 17.12 | 480/480 · 1 540 aserciones · 1 risky |

### Evidencia de esquema (PostgreSQL)

```
incidents        → incidents_status_check
sanction_rules   → duration_check, measure_type_check, severity_check
sanctions        → status_check, expires_check, closure_check
pivotes          → PK (sanction_rule_id, permission_id) / (sanction_id, permission_id)
v_active_restrictions → reader_user_id, sanction_id, permission_id, permission_name
```

---

## 4. Observaciones y deuda

1. **Catálogo de reglas provisional.** Las conductas y medidas son las del RF,
   pero la asignación de permisos restringidos por regla es una propuesta
   técnica sujeta a validación institucional (`SanctionRuleSeeder`).
2. **FK legadas de `legacy_fines`.** Sus referencias a `transactions`/`loans` se
   resuelven al archivar esas tablas en F7-T2.
3. **`users.suspended_until` sin uso funcional.** Las restricciones se derivan de
   sanciones vigentes; la columna se limpia en F7.
4. **Scheduler.** `sanctions:expire` requiere que el proceso programado del
   servidor esté activo; en desarrollo basta `php artisan schedule:work`.
5. **RN-04 heredada de F4.** Sigue pendiente de validación institucional la
   excepción de devolución inmediata; no afecta a G5.

---

## 5. Estado de la rama

- Rama `rewrite/f5-sanciones` limpia (`git status` sin cambios salvo el
  directorio de referencia visual del dueño, no versionado).
- **Mergeada en `develop`** con `--no-ff` el 2026-11-30 (`f40f4d7`), autorizado
  por el dueño. Verificación posterior en `develop`: 480 tests (471 pasan,
  9 omitidos, 1 risky), 114 rutas, `legacy_fines` presente y `fines` ausente.
- No se ha publicado en `origin/develop`.
- Siguiente fase habilitada: **F6 — Reportes, historial y lector** (no
  ejecutada).
