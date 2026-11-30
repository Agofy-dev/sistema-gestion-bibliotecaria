# 05 · Tablero de tareas

> **Este es el TODO canónico.** Los agentes lo leen y lo actualizan en cada
> sesión. El detalle de cada tarea vive en el archivo de su fase.
>
> ⚠️ **Antes de reclamar la primera tarea:** completar **P0** (merge de la línea
> base de UI) según [`../08-linea-base-ui.md`](../08-linea-base-ui.md). Sin P0
> no se empieza F1.

---

## 0. Precondición P0

- [x] El hilo de rediseño institucional está `completed` (HEAD `faa05e2`).
- [x] Worktree de UI limpio y 328/328 tests.
- [x] `develop` (o la rama de fase) contiene `faa05e2` / `784c8d2`.
- [x] Marcador verificado: `institutional-brand`, `page-header`, `panel`,
      `status-badge`, `empty-state`, `action-link`, tokens `institutional`,
      `surface-muted` y `stone-soft` en `tailwind.config.js`.
- [x] `AppLayout` resuelve `PAGE_TITLES` y `BREADCRUMB_MODULES`; sidebar de 4
      acordeones.
- [x] `npm run build` OK y `php artisan test` 328/328 tras el merge.
- [x] Playwright visual final sobre los neutrales definitivos (2026-11-30: 361/361, 0 fallos).

Detalle: [`../08-linea-base-ui.md`](../08-linea-base-ui.md).

---

## 1. Estado global

| Fase | Tareas | Hechas |
|---|---|---|
| F0 | 3 | 3 |
| F1 | 7 | 7 |
| F2 | 8 | 8 |
| F3 | 7 | 7 |
| F4 | 9 | 9 |
| F5 | 10 | 10 |
| F6 | 6 | 6 |
| F7 | 6 | 6 |
| **Total** | **56** | **56** |

Última actualización: 2026-11-30 (F7 cerrada; G7 aprobado con observaciones; tag `rewrite-v1`).

> Verificación PostgreSQL obligatoria antes de cerrar tareas con BD:
> [`../09-postgres-de-verificacion.md`](../09-postgres-de-verificacion.md).

---

## 2. Protocolo de reclamo

0. Verificar P0 ([`§0`](#0-precondición-p0)). Si la UI no está integrada,
   mergear `{{UI_BASELINE_REF}}` en la rama de fase y detenerse si hay
   conflictos estructurales.
1. Elegir la **primera tarea `[ ]` cuyas dependencias estén `[x]`**.
2. Cambiar la línea a:
   `- [~] **F1-T1** · … — deps: F0-T2 · @agente 2026-11-30`
3. Commit `docs(rewrite): reclamar F1-T1` (solo esa línea).
4. Implementar. **Un agente = una tarea.** No tomar la siguiente.
5. Al terminar:
   - marcar `[x]` y anotar el SHA corto,
   - agregar fila en [`07-registro-de-progreso.md`](../07-registro-de-progreso.md),
   - escribir `docs/rewrite/informes/F1-T1-<slug>.md`,
   - commit `docs(rewrite): cerrar F1-T1`.
6. Si se bloquea: `[!]` + motivo + pregunta en el registro. No improvisar.

Estados: `[ ]` pendiente · `[~]` en curso · `[x]` hecha · `[!]` bloqueada.

---

## 3. Fase 0 — Decisiones y línea base (3)

Detalle: [fase-0-decisiones.md](fase-0-decisiones.md)

- [x] **F0-T1** · Sellar línea base: tag `legacy-lending`, snapshot de esquema, suite registrada — deps: — · `b2eb273`
- [x] **F0-T2** · ADR de alcance: soft deletes, extensiones (`barcode`, `telefono`, `imagen_portada`), naming, estrategia de datos — deps: F0-T1 · `ADR-0001 aprobado`
- [x] **F0-T3** · Versionar diagramas, normativa y diccionario en `docs/` — deps: — · *(hecho en el corpus inicial, 2026-11-29)*

## 4. Fase 1 — Identidad y RBAC (7)

Detalle: [fase-1-identidad-rbac.md](fase-1-identidad-rbac.md)

- [x] **F1-T1** · Migración de `users` al esquema objetivo — deps: F0-T2 · `4d6e43a`
- [x] **F1-T2** · Migración de `roles` y `permissions` (19 códigos) — deps: F0-T2 · `853c241`
- [x] **F1-T3** · Migración de `role_permissions` con PK compuesta — deps: F1-T2 · `853c241`
- [x] **F1-T4** · Seeders: 3 roles + 19 permisos + matriz — deps: F1-T2, F1-T3 · `853c241`
- [x] **F1-T5** · Adaptar middleware, rutas, `User` y sidebar a los 19 permisos — deps: F1-T4 · `853c241`
- [x] **F1-T6** · CRUD de usuarios/roles/permisos y vistas al nuevo modelo — deps: F1-T1, F1-T5 · `853c241`
- [x] **F1-T7** · Bloqueo de cuentas `DESHABILITADA` en login + tests — deps: F1-T1, F1-T6 · `44ba322`

## 5. Fase 2 — Catálogo (8)

Detalle: [fase-2-catalogo.md](fase-2-catalogo.md)

- [x] **F2-T1** · Migración de `books` al esquema objetivo — deps: G1 · `9d2cb46`
- [x] **F2-T2** · Migración de `authors`, `book_categories`, `book_collections` y pivotes — deps: G1 · `56d3771`
- [x] **F2-T3** · Crear `book_book_collection`, backfill y retirar `books.book_collection_id` — deps: F2-T1, F2-T2 · `06ad531`
- [x] **F2-T4** · Migración de `book_copies` (restricción, estado operativo, sin ubicación) — deps: F2-T1 · `e5653cd`
- [x] **F2-T5** · Modelos y relaciones del catálogo — deps: F2-T1…F2-T4 · `b931ab6`
- [x] **F2-T6** · Controladores, Form Requests y vistas del catálogo — deps: F2-T5 · `f65d887`
- [x] **F2-T7** · Disponibilidad derivada en Eloquent (la vista se crea en F4-T3) — deps: F2-T4, F2-T5 · `4ef09e7`
- [x] **F2-T8** · Tests de catálogo y disponibilidad — deps: F2-T6, F2-T7 · `23ed214`

## 6. Fase 3 — Donaciones (7)

Detalle: [fase-3-donaciones.md](fase-3-donaciones.md)

- [x] **F3-T1** · Migración de `donors` — deps: G2 · `1002532`
- [x] **F3-T2** · Crear `donations` — deps: F3-T1 · `0475e71`
- [x] **F3-T3** · Modelos `Donor` y `Donation` — deps: F3-T1, F3-T2 · `a66c0e5`
- [x] **F3-T4** · `DonationController`, requests y rutas — deps: F3-T3, F1-T5 · `bd9d4be`
- [x] **F3-T5** · Vistas de donaciones y entrada en sidebar — deps: F3-T4 · `8bc3fc7`
- [x] **F3-T6** · FK `book_copies.donation_id` y backfill desde `transactions` — deps: F3-T2, F2-T4 · `bac0d2d`
- [x] **F3-T7** · Tests de CU-14 y permisos — deps: F3-T5, F3-T6 · `812f218`

### Hardening pre-F4 (fuera de las 56 tareas)

Detalle: [../informes/hardening-pre-f4.md](../informes/hardening-pre-f4.md)

- [x] **RF-12** · Vincular ejemplares solo a donaciones bibliográficas aceptadas — `a9de26d`
- [x] **Auditoría de legado** · `donations:audit-legacy` + exportación CSV — `2fe7402`
- [x] **P0 visual** · 361 comprobaciones Playwright, 0 fallos; hex y títulos alineados — `c4acd35`

## 7. Fase 4 — Lecturas e inspecciones (9)

Detalle: [fase-4-lecturas-e-inspecciones.md](fase-4-lecturas-e-inspecciones.md)

- [x] **F4-T1** · Crear `readings` con índices únicos parciales — deps: G2, F1-T5 · `0eec210`
- [x] **F4-T2** · Crear `inspections` con corrección única y FK compuesta — deps: F4-T1 · `3e0eeb4`
- [x] **F4-T3** · Modelos `Reading`/`Inspection` y vista `v_book_copy_status` — deps: F4-T1, F4-T2 · `4624d5e`
- [x] **F4-T4** · `ReadingService`: registrar y finalizar (RN-02/03/05/06) — deps: F4-T3 · `8b996d2`
- [x] **F4-T5** · `InspectionService`: inspeccionar y corregir (RN-04) — deps: F4-T3, F4-T4 · `fce1123`
- [x] **F4-T6** · `ReadingController`, requests y rutas — deps: F4-T4, F4-T5 · `9724dbc`
- [x] **F4-T7** · Vistas de lecturas e inspecciones — deps: F4-T6 · `9700289`
- [x] **F4-T8** · Migrar datos de `transactions` a `readings` y conmutar la circulación (legacy dormido) — deps: F4-T6, F4-T7 · `fc5ef0b`
- [x] **F4-T9** · Tests de RN-02/03/04/05/06 — deps: F4-T7, F4-T8 · `850ebc2`

## 8. Fase 5 — Incidencias y sanciones (10)

Detalle: [fase-5-incidencias-y-sanciones.md](fase-5-incidencias-y-sanciones.md)

- [x] **F5-T1** · Crear `incidents` — deps: G4 · `e4cef73`
- [x] **F5-T2** · Crear `sanction_rules` y `sanction_rule_permissions` — deps: G4 · `628eb69`
- [x] **F5-T3** · Crear `sanctions` y `sanction_permissions` — deps: F5-T1, F5-T2 · `58ec9b0`
- [x] **F5-T4** · Modelos de sanciones y `SanctionRuleSeeder` — deps: F5-T1…F5-T3 · `9e3eef7`
- [x] **F5-T5** · `IncidentController` y vistas (solo Director) — deps: F5-T4, F1-T5 · `da199dc`
- [x] **F5-T6** · `SanctionRuleController` y matriz de permisos restringidos — deps: F5-T4, F5-T5 · `d81b45f`
- [x] **F5-T7** · `SanctionService`, `SanctionController` y vistas con snapshots — deps: F5-T4, F5-T6 · `34e0e4b`
- [x] **F5-T8** · Aplicar restricciones de sanciones `VIGENTE` en autorización — deps: F5-T7 · `26f458c`
- [x] **F5-T9** · Migrar `fines` a `sanctions` o archivar `legacy_fines` — deps: F5-T7 · `20458ba`
- [x] **F5-T10** · Tests de RN-10/RN-11 — deps: F5-T8, F5-T9 · `0723ff1`

## 9. Fase 6 — Reportes, historial y lector (6)

Detalle: [fase-6-reportes-historial-y-lector.md](fase-6-reportes-historial-y-lector.md)

- [x] **F6-T1** · Contratos `GeneradorReportes` / `FormateadorReporte` + PDF/Excel — deps: G5 · `4f55166`
- [x] **F6-T2** · `ReportController`, rutas y vistas — deps: F6-T1 · `fe0e415`
- [x] **F6-T3** · CU-19: historial consultable sobre `activity_log` — deps: G5 · `bf147e8`
- [x] **F6-T4** · CU-07: estado del lector en el perfil — deps: G5 · `894d880`
- [x] **F6-T5** · CU-04/05: catálogo y disponibilidad para el Lector — deps: F2-T7, F1-T5 · `674641f`
- [x] **F6-T6** · Tests y verificación Playwright de las pantallas nuevas — deps: F6-T2…F6-T5 · `d5010ca`

## 10. Fase 7 — Limpieza y cierre (6)

Detalle: [fase-7-limpieza-y-cierre.md](fase-7-limpieza-y-cierre.md)

- [x] **F7-T1** · Retirar `locations` y `book_cases` (modelos, rutas, vistas, permisos) — deps: G6 · `0c371bb`
- [x] **F7-T2** · Retirar modelos y recursos del legado — deps: G6 · `d391d9d`
- [x] **F7-T3** · `CHECK` de dominios e integridad referencial — deps: F7-T1, F7-T2 · `f7c5d76`
- [x] **F7-T4** · Suite completa y cobertura de las 13 RN — deps: F7-T3 · `e5bbb18`
- [x] **F7-T5** · Regenerar diagramas y actualizar documentación — deps: F7-T4 · `172bc18`
- [x] **F7-T6** · Auditoría final esquema ↔ diccionario — deps: F7-T5 · `e5a7689`

---

## 11. Plantilla de tarea (para los archivos de fase)

```markdown
### F1-T1 · Título de la tarea

- **Estado:** [ ]
- **Depende de:** F0-T2
- **Rama:** rewrite/f1-rbac
- **Objetivo:** una frase verificable.
- **Alcance:**
  - qué se crea / modifica / elimina;
  - qué **no** se toca.
- **Archivos:**
  - `database/migrations/...`
  - `app/Models/...`
- **Criterios de aceptación:**
  - [ ] comando/resultado verificable;
  - [ ] test que debe pasar.
- **Riesgos / notas:**
  - decisión pendiente, dependencia técnica, migración de datos.
```

## 12. Reglas del tablero

- Un agente **no** toma dos tareas en la misma sesión.
- Un agente **no** marca `[x]` sin informe y commit.
- El dueño puede reabrir una tarea (`[x] → [ ]`) si el gate de fase falla.
- Las tareas nuevas se agregan al final de su fase con ID correlativo; no se
  renumeran las existentes.
