# 04 · Plan de fases

> Orden de ejecución, dependencias, entregables y **gates** (puertas de calidad)
> entre fases. El detalle de cada tarea está en [`05-tareas/`](05-tareas/README.md).

---

## 1. Principios

1. **Una fase a la vez.** No se abre F3 hasta cerrar el gate de F2.
2. **Cada fase deja `develop` verde.** Si la fase no pasa su gate, no se mergea.
3. **Cada tarea es autónoma** y produce un commit + informe.
4. **Primero se agrega, después se migra, al final se elimina.** Nunca al revés.
5. **El legado se conserva archivado** (`legacy_*`) hasta F7, salvo que F0-T2
   autorice borrado directo.
6. **La UI se integra primero (P0).** El rediseño institucional se mergea antes
   de F1; si no, las vistas nuevas nacen con el diseño viejo
   ([`08`](08-linea-base-ui.md)).

## 2. Dependencias

```text
P0 (UI institucional) ─┐
F0 (decisiones) ───────┴─> F1 (identidad + RBAC)
      ├─> F2 (catálogo)
      │    ├─> F3 (donaciones) ──┐
      │    └─> F4 (lecturas) <───┘
      │         └─> F5 (incidencias + sanciones)
      │              └─> F6 (reportes + historial + lector)
      │                   └─> F7 (limpieza + cierre)
      └─────────────────────────┘
```

### 2.1 P0 — Línea base de UI (precondición, no fase)

- **Qué:** mergear la rama del rediseño institucional (`faa05e2`) a `develop`
  y a la rama de cada fase.
- **Quién:** el dueño mergea a `develop`; cada agente sincroniza su rama antes
  de la primera tarea (paso 0 del prompt B).
- **Estado:** hilo `completed`, worktree limpio, 328/328 tests; merge
  `784c8d2` en `develop`.
- **Detalle:** [`08-linea-base-ui.md`](08-linea-base-ui.md).
- **Si falta:** F1 no empieza. No hay excepción.

- F3 necesita `users` (F1) y `book_copies` (F2); la FK `donation_id` se agrega
  al final de F3 (F3-T6).
- F4 necesita `book_copies` (F2) y permisos nuevos (F1).
- F5 necesita `readings` (F4) e `inspections` (F4).
- F6 necesita datos de F4/F5 para reportar.
- F7 no empieza hasta que F6 esté mergeada.

## 3. Resumen de fases

> Antes de F1 se cumple **G-UI**: la línea base de UI ya está integrada
> ([`08`](08-linea-base-ui.md)). Sin eso, F1 no empieza.

| Fase | Objetivo | Tareas | Entregable | Gate | Esfuerzo |
|---|---|---|---|---|---|
| **F0** | Decisiones y línea base | 3 | ADR + tag `legacy-lending` + artefactos versionados | G0 | 0,5–1 j |
| **F1** | Identidad, 3 roles, 19 permisos | 7 | RBAC nuevo operativo | G1 | 3–4 j |
| **F2** | Catálogo alineado al ER | 8 | 21 tablas con columnas del diccionario + vista de disponibilidad | G2 | 4–5 j |
| **F3** | Donantes y donaciones | 7 | CU-14 completo | G3 | 3–4 j |
| **F4** | Lecturas e inspecciones | 9 | RN-01…RN-07 demostradas | G4 | 6–8 j |
| **F5** | Incidencias y sanciones | 10 | RN-10/RN-11 demostradas | G5 | 6–8 j |
| **F6** | Reportes, historial y lector | 6 | CU-04/05/07/18/19 operables | G6 | 4–5 j |
| **F7** | Limpieza y cierre | 6 | Auditoría sin diferencias | G7 | 3–4 j |

**Total: 56 tareas, 30–40 jornadas-equivalentes.** P0 añade 0,5–1 jornada de
merge y revisión visual. Con agentes, el calendario depende de la revisión
humana: 4–6 semanas si se revisa a diario.

## 4. Gates de calidad

### G-UI — Línea base de UI (antes de F1)
- [x] El hilo de rediseño está `completed`, con HEAD `faa05e2`.
- [x] Worktree de UI limpio y 328/328 tests.
- [x] `develop` contiene `784c8d2` (merge de `faa05e2`).
- [x] Existen `institutional-brand`, `page-header`, `panel`, `status-badge`,
      `empty-state` y `action-link`.
- [x] `tailwind.config.js` define `institutional`, `sage`, `carbon`, `stone`,
      `surface-muted`, `stone-soft` y los aliases.
- [x] El sidebar tiene **4 acordeones** (sin “Principal”).
- [x] `AppLayout` resuelve `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- [x] `npm run build` OK y `php artisan test` 328/328 tras el merge.
- [x] [`08`](08-linea-base-ui.md) actualizado a “integrada”.
- [ ] Playwright visual final sobre los neutrales definitivos.

### G0 — Línea base
- [x] Tag `legacy-lending` creado en `b2eb273` (push pendiente de autorización).
- [x] Snapshot del esquema actual guardado en `docs/rewrite/informes/schema-legacy.sql`.
- [x] Suite actual ejecutada y registrada: 328/328.
- [x] ADR-0001 con D1–D8 aprobado por el dueño.
- [x] Diagramas y normativa versionados en `docs/`.

### G1 — RBAC
- [x] 3 roles (`lector`, `bibliotecario`, `director`) y 19 permisos sembrados.
- [x] `grep -rn "check_permission:[a-z_]*," routes/` sin resultados.
- [x] `lector` tiene los 5 permisos de consulta/lectura.
- [x] `bibliotecario` no tiene `manage_users` ni `manage_incidents_sanctions`.
- [x] `director` tiene los 19.
- [x] Login rechaza cuentas `DESHABILITADA`.
- [x] Tests de RBAC verdes (320/320, 840 aserciones).

### G2 — Catálogo
- [x] `books`, `authors`, `book_categories`, `book_collections`, `book_copies`,
      pivotes: columnas exactas del diccionario (excepciones D1/D2 documentadas;
      `donation_id` llega en F3-T6).
- [x] `books` sin `stock`/`estado`; `book_copies` sin ubicación. `barcode` se
      conserva por ADR-0001 D2.
- [x] `book_book_collection` existe y `books.book_collection_id` fue eliminada.
- [x] La disponibilidad derivada se calcula con `BookCopy::available()`.
- [x] CRUD de catálogo y ejemplares verde (Playwright).
- [x] Tests de catálogo verdes (336/336 en la suite, 897 aserciones).

### G3 — Donaciones
- [x] `donors` con `donor_type/phone/email`.
- [x] `donations` con flujo `RECIBIDA → ACEPTADA/RECHAZADA`.
- [x] `register_donations` (bibliotecario) y `decide_donations` (director).
- [x] `book_copies.donation_id` con FK y backfill.
- [x] CU-14 demostrado de punta a punta.
- [x] Tests verdes (372/372, 1048 aserciones).

> **Estado:** G3 **aprobado** el 2026-11-30 tras la verificación en
> PostgreSQL 17.12 (Clementine). Evidencia en
> [`informes/fase-3-cierre.md`](informes/fase-3-cierre.md) y
> [`informes/F3-verificacion-postgresql.md`](informes/F3-verificacion-postgresql.md).

### G4 — Lecturas e inspecciones
- [x] `transactions`, `transaction_details`, `loans` y `reservations` **sin uso**
      por la aplicación (se archivan en F5-T9/F7-T2).
- [x] `readings` con índices únicos parciales (lector y ejemplar).
- [x] `inspections` con corrección única y FK compuesta.
- [x] Vista `v_book_copy_status` creada y usada por las pantallas de ejemplar.
- [x] Una segunda lectura activa del mismo lector devuelve error.
- [x] Finalizar una lectura sin inspección es imposible.
- [x] Bibliotecario no puede operar ejemplar restringido (403).
- [x] Tests RN-02/03/04/05/06 verdes.

> **Estado:** G4 **aprobado con observaciones** el 2026-11-30. Evidencia en
> [`informes/fase-4-cierre.md`](informes/fase-4-cierre.md). Observaciones: la
> excepción de devolución inmediata (RN-04) sigue pendiente de validación
> institucional y las tablas legadas quedan dormidas hasta F5-T9/F7-T2.

### G5 — Incidencias y sanciones
- [x] `incidents`, `sanction_rules`, `sanctions` y pivotes creados.
- [x] Solo el Director registra incidencias/sanciones.
- [x] Incidencia sin sanción queda `SIN_SANCION`.
- [x] Sanción guarda snapshots y cierra con `closed_at`/`closed_by_user_id`.
- [x] Permisos restringidos por sanción vigente se aplican al Lector.
- [x] `fines` archivada como `legacy_fines` (o migrada).
- [x] Tests RN-10/RN-11 verdes.

> **Estado:** G5 **aprobado con observaciones** el 2026-11-30. Evidencia en
> [`informes/fase-5-cierre.md`](informes/fase-5-cierre.md). Observaciones: el
> catálogo inicial de reglas es técnico y requiere validación institucional; las
> FK de `legacy_fines` hacia `transactions`/`loans` se resuelven en F7-T2.

### G6 — Reportes, historial y lector
- [x] `GeneradorReportes` + `FormateadorPdf` + `FormateadorExcel`.
- [x] Reportes solo para Director (`manage_reports`).
- [x] Historial consultable (CU-19) con `consult_history`.
- [x] Perfil del Lector con estado, sanciones y lecturas (CU-07).
- [x] Lector ve catálogo y disponibilidad (CU-04/05).
- [x] Verificación Playwright de las 5 pantallas nuevas.

> **Estado:** G6 **aprobado con observaciones** el 2026-11-30. Evidencia en
> [`informes/fase-6-cierre.md`](informes/fase-6-cierre.md). Observaciones: la
> validación de formularios Blade usa 302 + errores de sesión en lugar de 422;
> los datos de demostración de Playwright no están versionados.

### G7 — Cierre
- [ ] Comparación automática esquema ↔ diccionario sin diferencias no
      justificadas.
- [ ] Modelos y controladores del legado eliminados.
- [ ] `CHECK` de los 11 dominios activos.
- [ ] Suite completa verde (> 250 tests nuevos/actualizados).
- [ ] Diagramas regenerados y docs actualizadas.
- [ ] `git log` reconstruye el rewrite por fases.

## 5. Estrategia de datos

Decisión en **F0-T2**:

| Opción | Cuándo | Consecuencia |
|---|---|---|
| **A. `migrate:fresh --seed`** (recomendada en desarrollo) | No hay datos que conservar | Camino corto; las migraciones igual deben ser correctas para producción |
| **B. Migración con backfill** | Hay datos reales | Cada fase incluye script de migración y verificación de conteos |
| **C. Híbrido** | Datos de catálogo sí, circulación no | Conservar `books/authors/...`; descartar `transactions/fines` |

Aunque se elija A, **no se borran columnas con datos sin backfill** en las
migraciones: producción puede tener datos.

## 6. Protocolo de merge

1. El agente entrega rama `rewrite/fN-...` con commits atómicos.
2. El dueño revisa:
   - `git diff develop...rama`,
   - informe de la tarea,
   - tablero actualizado,
   - tests en local.
3. Si pasa: merge `--no-ff` a `develop` con mensaje
   `merge: cerrar fase N — <objetivo>`.
4. Tag opcional por fase: `rewrite-fN`.
5. Si no pasa: comentarios al agente (nueva sesión) y se corrige en la misma
   rama.

## 7. Rollback

- Cada fase tiene tag; volver atrás = `git revert` del merge + `migrate:rollback`.
- Las tablas retiradas se archivan (`legacy_*`) hasta F7, de modo que un rollback
  no pierda información.
- Los cambios de RBAC son los más delicados: si el nuevo catálogo falla, el
  seeder anterior queda en el historial de git y se puede restaurar.

## 8. Qué NO entra en el plan

- Despliegue, CI/CD, backups, monitoreo (RNF-01/02).
- Diagramas de secuencia.
- Rediseño visual.
- API pública o aplicación móvil.
- Optimización de rendimiento más allá de índices básicos.

## 9. Calendario sugerido (referencia)

| Semana | Foco | Revisión humana |
|---|---|---|
| 1 | F0 + F1 | ADR, diff de RBAC, pruebas de login |
| 2 | F2 | Esquema vs diccionario, CRUD de catálogo |
| 3 | F3 + inicio F4 | Flujo de donación, diseño de `readings` |
| 4 | F4 | Reglas RN-02/04/06, migración de datos |
| 5 | F5 | Reglas RN-10/11, snapshots |
| 6 | F6 + F7 | Reportes, auditoría final, merge a `develop` |
