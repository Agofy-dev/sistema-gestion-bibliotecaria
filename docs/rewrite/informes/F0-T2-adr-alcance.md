# F0-T2 · ADR de alcance

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `t3/c03391f7`
- **ADR:** `docs/rewrite/adr/0001-alcance-del-rewrite.md` (aprobado)
- **Tipo:** decisión de alcance

## Decisiones aprobadas por el dueño

| ID | Decisión |
|---|---|
| D1 | **Conservar** `deleted_at` como extensión documentada |
| D2 | **Mantener** `book_copies.barcode` y `books.imagen_portada`; **eliminar** `users.telefono` |
| D3 | Naming inglés `snake_case` en BD/clases; español en UI |
| D4 | **`migrate:fresh` en desarrollo**; datos actuales descartables |
| D5 | Donaciones/Lecturas/Sanciones en Circulación; Reportes/Historial en Administración |
| D6 | `manage_books` cubre autores; `manage_categories` cubre colecciones |
| D7 | Roles fijos: sin create/delete; solo edición y permisos |
| D8 | Verificación de correo opcional; no bloquea login |

## Consecuencias inmediatas

- F1-T1 elimina `users.telefono` y renombra las columnas de nombre/cédula.
- F2-T4 conserva `barcode` como extensión (lista blanca de F7-T6).
- F2-T1 conserva `imagen_portada` como extensión de UI.
- Las migraciones siguen siendo reversibles; el backfill se documenta aunque en
  desarrollo se use `migrate:fresh`.

## Archivos

- **Modificados:**
  - `docs/rewrite/adr/0001-alcance-del-rewrite.md`
  - `docs/rewrite/04-plan-de-fases.md` (G0)
  - `docs/rewrite/README.md`
  - `docs/rewrite/05-tareas/README.md`
  - `docs/rewrite/07-registro-de-progreso.md`
- **Creados:**
  - `docs/rewrite/informes/F0-T2-adr-alcance.md`

## Verificación

| Comprobación | Resultado |
|---|---|
| ADR con las 8 decisiones | Aprobado |
| G0 | Cerrado |
| Enlaces/anclas | 0 roto |
| Tareas cerradas | 3/56 |

## Siguiente tarea habilitada

`F1-T1` · Migración de `users` al esquema objetivo.
