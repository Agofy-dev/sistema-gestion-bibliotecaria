# 07 · Registro de progreso

> **Bitácora append-only.** Cada tarea cerrada agrega una fila al final.
> No se editan filas anteriores; si hay una corrección, se agrega una fila nueva
> que la referencia.

---

## 1. Estado actual

| Campo | Valor |
|---|---|
| Fecha | 2026-12-09 |
| Fase en curso | Frentes 3–7 de `~/plan.md` cerrados; fase F (suite completa + PostgreSQL) abierta |
| Rama activa | `feature/frentes-3-7` |
| Última tarea cerrada | 7C2 (panel de filtros compartido) |
| Tareas cerradas | 56 / 56 del rewrite + frentes 3–7 |
| Tag de referencia | `legacy-lending` → `b2eb273`; cierre `rewrite-v1`; refactor `es-v1` |
| Suite de tests | 702 SQLite (662 pasan, 40 omitidos `@group pgsql`, 0 fallos) · 30/30 E2E |
| Próxima tarea habilitada | Fase F: re-verificar PostgreSQL 17.12 y cerrar documentación |

Actualizar esta tabla **solo** al cerrar una tarea o fase.

---

## 2. Bitácora de tareas

| Fecha | Tarea | Resultado | Agente | Commit | Notas |
|---|---|---|---|---|---|
| 2026-11-29 | — | Corpus documental creado | dueño | `docs(rewrite): corpus inicial` | 25 documentos Markdown + fuentes; diagramas movidos a `docs/diagramas-CU-Clases-ER-DB-png/`; normativa congelada |
| 2026-11-29 | F0-T3 | Artefactos versionados | dueño | `docs(rewrite): corpus inicial` | 5 PNG + ZIP + RF v1.5.4 + RN v0.3 + RNF v0.6 + fuentes drawio |
| 2026-11-29 | — | Precondición P0 documentada | dueño | `docs(rewrite): documentar P0 y merge de UI` | 08 + prompts + gates; el hilo de UI sigue `running` |
| 2026-11-29 | — | P0 cerrada y docs reconciliadas | dueño | `docs(rewrite): reconciliar paleta oficial y P0` | UI `4100c93`; paleta teal/sage/carbon/stone; sidebar 4 acordeones; breadcrumbs |
| 2026-11-29 | P0 | UI integrada en `develop` | dueño | `784c8d2` | Merge de `faa05e2`; neutrales finales `sage #d0cfca`, `parchment/stone-soft #faf7ef`, `surface-muted #ede9dc`; 328/328 tests |
| 2026-11-29 | F0-T1 | Línea base sellada | dueño | `b2eb273` | Tag `legacy-lending`; `schema-legacy.sql` (SQLite, 438 líneas); 328/328 tests |
| 2026-11-29 | F0-T2 | ADR de alcance aprobado | dueño | `ADR-0001` | D1 conservar soft deletes; D2 barcode+portada, sin teléfono; D4 migrate:fresh |
| 2026-11-29 | F1-T1 | `users` alineado al ER | agente | `4d6e43a` | 5 renombres; status textual; sin teléfono; role_id NOT NULL; 328/328 tests |
| 2026-11-29 | F1-T2…T6 | RBAC alineado al RF | agente | `853c241` | 3 roles, 19 permisos, pivote compuesta, middleware de un código, roles/permisos en lectura/edición |
| 2026-11-29 | F1-T7 | Login de cuentas deshabilitadas | agente | `44ba322` | status ACTIVA obligatorio; 320/320 tests |
| 2026-11-29 | F2-T1 | `books` alineado al ER | agente | `9d2cb46` | renames, 7 columnas nuevas, ISBN 13 nullable, sin stock/estado; 9 tests de modelo |
| 2026-11-29 | F2-T2 | Referencias y pivotes alineados | agente | `56d3771` | sin code/status/disable; description; pivotes con PK compuesta; 13 tests |
| 2026-11-29 | F2-T3 | Colecciones N:M | agente | `06ad531` | pivote + backfill verificado; columna retirada; 14 tests |
| 2026-11-29 | F2-T4 | `book_copies` alineado al ER | agente | `e5653cd` | is_restricted + operational_status; backfill verificado; circulación legada adaptada |
| 2026-11-29 | F2-T5 | Modelos y relaciones consolidados | agente | `b931ab6` | constantes y casts; `CatalogSeeder` solo local/testing; 32 tests de modelos |
| 2026-11-29 | F2-T6 | Controladores, requests y vistas del catálogo | agente | `f65d887` | formularios y filtros al ER; Playwright 17 rutas OK; suite pendiente en T8 |
| 2026-11-29 | F2-T7 | Disponibilidad derivada | agente | `4ef09e7` | scope `available()` + accessor; vista F4-T3 pendiente; 4 tests |
| 2026-11-29 | F2-T8 | Tests de catálogo | agente | `23ed214` | 116 tests de catálogo; suite 336/336, 897 aserciones |
| 2026-11-29 | F2 | Fase cerrada / G2 | agente | `fase-2-cierre.md` | G2 APROBADO CON OBSERVACIONES: `barcode` D2, `donation_id` F3-T6, vista F4-T3 |
| 2026-11-30 | F3-T1 | Completada | agente | `1002532` | `donor_type`/`phone`/`email`; retirados `status`/`disable`; CHECK pgsql; 339/339 tests |
| 2026-11-30 | F3-T2 | Completada | agente | `0475e71` | Tabla `donations` con FKs, 4 CHECK pgsql y regla monetaria; 339/339 tests |
| 2026-11-30 | F3-T3 | Completada | agente | `a66c0e5` | `Donation` con constantes/casts/scopes, relaciones y factories; 349/349 tests |
| 2026-11-30 | F3-T4 | Completada | agente | `bd9d4be` | 5 rutas CU-14, permisos separados, `DonationService` y 12 tests; 361/361 |
| 2026-11-30 | F3-T5 | Completada | agente | `8bc3fc7` | Vistas CU-14, sidebar Circulación, títulos/breadcrumbs; Playwright 17/17; 361/361 |
| 2026-11-30 | F3-T6 | Completada | agente | `bac0d2d` | FK `book_copies.donation_id`, backfill idempotente y relación `donation()`; 1 fila sin mapear |
| 2026-11-30 | F3-T7 | Completada | agente | `812f218` | 29 tests de CU-14, filtros, permisos y vínculo; suite 372/372, 1048 aserciones |
| 2026-11-30 | F3 | Fase cerrada / G3 | agente | `fase-3-cierre.md` | G3 APROBADO CON OBSERVACIONES: PostgreSQL no disponible en el host, regla RF-12 pendiente de UI |
| 2026-11-30 | G3 | PostgreSQL verificado / gate aprobado | agente | `f4e20e0` | 17.12 en Clementine; migraciones, 10/10 constraints, backfill y suite 372/372; fixes de portabilidad F1/circulación |
| 2026-11-30 | H1 | RF-12: ejemplares ↔ donaciones aceptadas | agente | `a9de26d` | selector en create/edit, `Rule::exists` restringido, procedencia en ficha; 6 tests nuevos |
| 2026-11-30 | H2 | Auditoría de donaciones del legado | agente | `2fe7402` | comando `donations:audit-legacy`, export CSV y `--fail-on-findings`; 4 tests |
| 2026-11-30 | H3 | Playwright visual final P0 | agente | `c4acd35` | 361 comprobaciones, 0 fallos; 4 hex tokenizados; 3 títulos alineados; capturas versionadas |
| 2026-11-30 | F4-T1 | Completada | agente | `0eec210` | `readings` con 3 FK RESTRICT, UNIQUE (id, book_copy_id) e índices parciales; verificado en SQLite y PostgreSQL; 388/388 |
| 2026-11-30 | F4-T2 | Completada | agente | `3e0eeb4` | `inspections` con CHECK pgsql, corrección única y FK compuesta por lectura; 392/392 (1 skip esperado) |
| 2026-11-30 | F4-T3 | Completada | agente | `4624d5e` | Modelos, scopes, condición física derivada y vista `v_book_copy_status`; SQLite 405/405 (4 skip) y PostgreSQL 409/409 |
| 2026-11-30 | F4-T4 | Completada | agente | `8b996d2` | `ReadingService::register` con RN-02/05/06, locks, auditoría RN-07 y 9 tests; `finalize` cableado a T5 |
| 2026-11-30 | F4-T5 | Completada | agente | `fce1123` | `inspect` sella la lectura, `correct` única y de la misma lectura; auditoría y 11 tests; 425/425 |
| 2026-11-30 | F4-T6 | Completada | agente | `9724dbc` | 6 rutas con permisos de un argumento, controladores, 4 requests y 14 tests; 439/439 |
| 2026-11-30 | F4-T7 | Completada | agente | `9700289` | Vistas lecturas, sidebar/breadcrumbs, dashboard; Playwright crear→finalizar→corregir sin errores; 448/448 |
| 2026-11-30 | F4-T8 | Completada | agente | `fc5ef0b` | Comando idempotente de migración, `FineService`, legado retirado; PostgreSQL 3 lecturas/3 inspecciones y 404 en /transactions |
| 2026-11-30 | F4-T9 | Completada | agente | `850ebc2` | 11 tests RN-02…RN-07; retirada la última lectura de transacciones en sanciones; 428/428 |
| 2026-11-30 | F4 | Fase cerrada / G4 | agente | `fase-4-cierre.md` | G4 APROBADO CON OBSERVACIONES: PostgreSQL 17.12 432/432, vista y constraints verificados, Playwright sin errores; deuda RN-04 (devolución inmediata) y archivo legado F5/F7 |
| 2026-11-30 | G4 | Revalidación PostgreSQL sobre HEAD `695653e` | agente | `09-postgres-de-verificacion.md` | 52 migraciones en `ramo_sucre` y `ramo_sucre_test`; suite 432/432 (1274 aserciones); 5/5 constraints directos; guía de conexión documentada para futuras sesiones |
| 2026-11-30 | F5-T1 | Completada | agente | `e4cef73` | `incidents` con 5 FK (incl. compuesta lectura↔ejemplar), CHECK `status` pgsql e índices; verificado en PostgreSQL 17.12; 4 tests de esquema |
| 2026-11-30 | F5-T2 | Completada | agente | `628eb69` | `sanction_rules` + pivote con PK compuesta y cascada; 3 CHECK pgsql (dominios y duración condicional); `LectorPermissionRule` y 9 tests |
| 2026-11-30 | F5-T3 | Completada | agente | `58ec9b0` | `sanctions` con `incident_id` UNIQUE, snapshots, 3 CHECK pgsql (estado, `expires_at`, cierre con excepción de vencimiento) y pivote; 7 tests |
| 2026-11-30 | F5-T4 | Completada | agente | `9e3eef7` | `Incident`/`SanctionRule`/`Sanction` con constantes, scopes y relaciones; 3 factories con estados; `SanctionRuleSeeder` idempotente (5 reglas, 7 restricciones); 7 tests |
| 2026-11-30 | F5-T5 | Completada | agente | `da199dc` | 5 rutas de incidencias con `manage_incidents_sanctions`; alta/consulta/cierre sin sanción; coherencia lectura↔ejemplar↔lector; Playwright alta→cierre OK; 11 tests |
| 2026-11-30 | F5-T6 | Completada | agente | `d81b45f` | 5 rutas de reglas con `manage_sanction_rules` sin `destroy`; solo 5 permisos Lector; duración Alpine condicional; desactivación con historial de actividad; Playwright 6 pasos; 9 tests |
| 2026-11-30 | F5-T7 | Completada | agente | `34e0e4b` | `SanctionService` apply/close/expire, 4 rutas, comando `sanctions:expire` diario y vistas con snapshots; Playwright aplicar→levantar; 20 tests |
| 2026-11-30 | F5-T8 | Completada | agente | `26f458c` | Vista `v_active_restrictions`, `User::activeRestrictions/effectivePermissions`, `hasPermission` resta restricciones y `ReadingService` bloquea con mensaje específico; UI marca RESTRINGIDO; 12 tests |
| 2026-11-30 | F5-T9 | Completada | agente | `20458ba` | Rename a `legacy_fines` con conteo conservado (2→2 en PostgreSQL); retirados modelo, controlador, requests, resource, servicio, factory, vistas, rutas y tests; dashboard apunta a `sanctions.index`; `/fines` 404 |
| 2026-11-30 | F5-T10 | Completada | agente | `0723ff1` | 9 casos de aceptación RN-10/RN-11 por HTTP y servicio; suite 480/480 en SQLite y PostgreSQL |
| 2026-11-30 | F5 | Fase cerrada / G5 | agente | `fase-5-cierre.md` | G5 APROBADO CON OBSERVACIONES: 5 tablas + 5 CHECK + PK compuestas, Director exclusivo, RN-10/11 verdes, `fines` archivada y restricciones efectivas; deuda: catálogo provisional y FK legadas F7-T2 |
| 2026-11-30 | F5 | Mergeada en `develop` | dueño | `f40f4d7` | `--no-ff` de `rewrite/f5-sanciones` (31 commits); verificado en `develop`: 480 tests (471 pasan, 9 skip, 1 risky), 114 rutas, `legacy_fines` presente y `fines` ausente |
| 2026-11-30 | F6-T1 | Completada | agente | `4f55166` | `GeneradorReportes` + `FormateadorPdf`/`FormateadorExcel`; 4 tipos y filtros; `dompdf/dompdf` y `phpspreadsheet`; 8 tests; suite 488 (479 pasan, 9 skip) |
| 2026-11-30 | F6-T2 | Completada | agente | `fe0e415` | 2 rutas `manage_reports`; `ExportReportRequest`; vista con filtros Alpine; auditoría de exportación; Playwright PDF 33 KB sin errores; 10 tests; suite 498 |
| 2026-11-30 | F6-T3 | Completada | agente | `bf147e8` | 6 categorías históricas, filtros y detalle saneado; export PDF/Excel vía `GeneradorReportes`; 10 tests; Playwright 28 KB sin errores; suite 508 |
| 2026-11-30 | F6-T4 | Completada | agente | `894d880` | `/my-status` aislado por `auth()->id()`, componente reutilizable y ficha del personal; sanciones, restricciones y lecturas; 9 tests; Playwright sin errores; suite 517 |
| 2026-11-30 | F6-T5 | Completada | agente | `674641f` | Catálogo y ficha de solo lectura, búsqueda y disponibilidad derivada sin N+1; restringido «solo con el Director»; 9 tests; Playwright sin errores; suite 526 |
| 2026-11-30 | F6-T6 | Completada | agente | `d5010ca` | Matriz 4 tipos × 2 formatos, historial Excel y Playwright de 6 pantallas; suite 528/528 SQLite y PostgreSQL 17.12 |
| 2026-11-30 | F7-T1 | Completada | agente | `0c371bb` | Retiradas `locations`/`book_cases` con migración reversible, rutas, vistas, tests y acordeón; 3 acordeones y 404 verificados con Playwright; suite 502 |
| 2026-11-30 | F7-T2 | Completada | agente | `d391d9d` | Retiradas 5 tablas legadas con migración reversible, modelos, resources, comandos y tests; relaciones limpias; suite 481 |
| 2026-11-30 | F7-T3 | Completada | agente | `f7c5d76` | 11/11 dominios con CHECK, 5 FK restrict y condicionales; 22/22 tests PostgreSQL; catálogo SQLite y validación HTTP |
| 2026-11-30 | F7-T4 | Completada | agente | `e5bbb18` | 13/13 RN con test; smoke 52 rutas × 3 roles; 509/509 en PostgreSQL y SQLite sin risky; código muerto retirado |
| 2026-11-30 | F7-T5 | Completada | agente | `172bc18` | `schema-final.sql` con 21 tablas y 3 vistas; `v_valid_inspections` y retiro de `suspended_until`; 01/02/README al estado final |
| 2026-11-30 | F7-T6 | Completada | agente | `e5a7689` | `SchemaAlignmentTest` 9/9 PostgreSQL; UNIQUE de categorías/colecciones; auditoría final sin diferencias; G7 aprobado con observaciones |
| 2026-11-30 | F7 | Mergeada en `develop` | dueño | `c8ed0f1` | `--no-ff` de `rewrite/f7-cierre` (31 commits, incluye E2E, terminología y toolkit de video); verificado en `develop`: 520 tests SQLite (485 pasan, 35 skip), 108 rutas, E2E 26/26, tag `rewrite-v1` |
| 2026-11-30 | F6 | Fase cerrada / G6 | agente | `fase-6-cierre.md` | G6 APROBADO CON OBSERVACIONES: reportes, historial, mi estado y catálogo operativos; deuda: validación 302 vs 422 y datos de demo temporales |
| 2026-11-30 | F6 | Mergeada en `develop` | dueño | `de7d104` | `--no-ff` de `rewrite/f6-reportes` (21 commits); verificado en `develop`: 528 tests (519 pasan, 9 skip, 1 risky), 122 rutas, suite SQLite y PostgreSQL 17.12 verde |
| 2026-12-09 | Frentes 3–7 | Completados | agente | `66d54df` | Plan `~/plan.md` en `feature/frentes-3-7`: brechas del Frente 3, solicitudes CU-22, límite 3/horario/pausa/reserva CU-23, renglones de donación CU-24, welcome/avatar/tarjeta de cuenta/validaciones/filtros. Suite 702 (662 pasan, 40 omitidos `@group pgsql`), E2E 30/30. Detalle en `docs/plan-frentes/PROGRESO.md` |

### Cómo agregar una fila

```markdown
| 2026-12-01 | F1-T1 | Completada | agente-x | `a1b2c3d` | 5 columnas renombradas; 42 tests verdes |
```

Si la tarea se bloquea:

```markdown
| 2026-12-01 | F1-T1 | Bloqueada | agente-x | `a1b2c3d` | Falta decisión D1 (soft deletes); pregunta en curso |
```

---

## 3. Decisiones (ADR)

| ID | Decisión | Estado | Documento |
|---|---|---|---|
| D1 | Soft deletes | Aprobada | `adr/0001-alcance-del-rewrite.md` |
| D2 | Extensiones (`barcode`, `telefono`, `imagen_portada`) | Aprobada | ídem |
| D3 | Naming inglés | Aprobada | ídem |
| D4 | Estrategia de datos | Aprobada | ídem |
| D5 | Sidebar de Donaciones/Reportes | Aprobada | ídem |
| D6 | Cobertura de `manage_books`/`manage_categories` | Aprobada | ídem |
| D7 | Roles fijos (sin CRUD de roles) | Aprobada | ídem |
| D8 | Verificación de correo | Aprobada | ídem |
| D9 | Paleta institucional oficial (teal/sage/carbon/stone) | Aprobada (neutrales ajustados por 0003) | `adr/0002-paleta-institucional-oficial.md` |
| D10 | Neutrales definitivos (sage `#d0cfca`, parchment/stone-soft `#faf7ef`, surface-muted `#ede9dc`) | Aprobada | `adr/0003-neutrales-definitivos.md` |

---

## 4. Incidencias y bloqueos

| Fecha | Tarea | Descripción | Estado |
|---|---|---|---|
| 2026-11-29 | — | `docs/diagramas-CU-Clases-ER-DB-png` no existía en el worktree; se movió desde el checkout principal | Resuelto |
| 2026-11-29 | — | La ruta de informes de `AGENTS.md` (`/home/angel-ocque/Downloads/`) no existe en este host; se versionan en `docs/rewrite/informes/` | Resuelto con desviación documentada |
| 2026-11-29 | P0 | El rediseño institucional de UI está cerrado en `t3/d72d54a3` (HEAD `faa05e2`, 328/328 tests) e integrado en `develop` (`784c8d2`) | Resuelto |

---

## 5. Deuda aceptada

| Fecha | Deuda | Motivo | Revisar en |
|---|---|---|---|
| 2026-11-29 | El diagrama de clases v4.7 no incluye `Transaction`/`Fine` (legacy) | Se retiran en F4/F5 | F7-T5 |
| 2026-11-29 | `v_book_copy_status` se crea en F4-T3, no en F2-T7 | Depende de `readings`/`inspections` | F4-T3 |
| 2026-11-29 | La matriz de 19 permisos es una interpretación del RF | El RF no enumera la matriz completa | F0-T2 |
| 2026-11-29 | El catálogo inicial de reglas de sanción es técnico | RN-10 lo deja pendiente de validación institucional | F5-T4 |

---

## 6. Plantilla de cierre de tarea

Al terminar, el agente agrega **una fila** y actualiza el estado actual:

```markdown
| {{FECHA}} | {{TASK_ID}} | Completada | {{AGENTE}} | `{{SHA}}` | {{RESUMEN_EN_UNA_LINEA}} |
```

Y en el informe (`docs/rewrite/informes/{{TASK_ID}}-<slug>.md`):

```markdown
# {{TASK_ID}} · {{TÍTULO}}

- **Fecha:** {{FECHA}}
- **Agente:** {{AGENTE}}
- **Rama:** {{RAMA}}
- **Commit(s):** {{SHA}}

## Alcance ejecutado
## Decisiones tomadas
## Archivos
- Creados:
- Modificados:
- Eliminados:

## Verificación
- `php -l`:
- `route:list`:
- `migrate:fresh --seed`:
- `php artisan test`: X tests, Y assertions
- Playwright:

## Seeders
## Deuda residual
## Siguiente tarea habilitada
```

---

## 7. Reglas

1. Append-only: no se borran filas.
2. Una fila por tarea, no por commit.
3. El SHA es el del commit que cierra la tarea (el de código, no el de docs).
4. Si una tarea se reabre, se agrega una fila nueva con `Reabierta` y el motivo.
5. Este archivo se commitea junto con el cierre (`docs(rewrite): cerrar <ID>`).
