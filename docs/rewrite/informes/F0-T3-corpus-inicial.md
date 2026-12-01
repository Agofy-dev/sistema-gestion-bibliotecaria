# F0-T3 · Corpus documental y versionado de artefactos

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `t3/c03391f7`
- **Commit(s):** `6ac1604`, `6e322f4`

## Alcance ejecutado

- Se movió la carpeta `docs/diagramas-CU-Clases-ER-DB-png` desde el checkout
  principal (`/Users/alpha/work/sistema-gestion-bibliotecaria`) a este worktree,
  con los 5 PNG y el ZIP del entregable.
- Se congelaron RF v1.5.4, RN v0.3, RNF v0.6 y una versión normalizada del
  diccionario de datos v1.1.
- Se copiaron las fuentes editables `.drawio`/`.xml` de los 5 diagramas.
- Se redactó el corpus `docs/rewrite/` (25 documentos Markdown):
  - README con catálogo, índice, protocolo y tablero global;
  - diagnóstico de brecha de base de datos, clases, CU, RBAC y reglas;
  - convenciones de arquitectura, naming, migraciones, UI y tests;
  - plan de 8 fases con gates y estimaciones;
  - tablero de **56 tareas** + 8 archivos de fase con criterios de aceptación;
  - prompts para el dueño (no para los agentes);
  - registro append-only, ADR de alcance y formato de informes.

**No se tocó** código de la aplicación, migraciones, rutas, vistas ni tests.

## Decisiones tomadas

1. **Idioma del corpus:** español, por coherencia con `AGENTS.md`, el dominio y
   la normativa. Los nombres técnicos van en inglés cuando el diccionario lo
   exige.
2. **Ubicación de informes:** `AGENTS.md` pide `/home/angel-ocque/Downloads/`,
   que no existe en macOS. Se versionan en `docs/rewrite/informes/` y se dejó
   constancia de la desviación en `03` y en el registro.
3. **Diagramas:** se versionan en el repo para que cualquier agente los vea sin
   depender de rutas externas.
4. **Corrección de alcance:** la vista `v_book_copy_status` se trasladó de
   F2-T7 a F4-T3 porque depende de `readings`/`inspections`.
5. **Sin ADR aprobado todavía:** `adr/0001` queda como propuesto; F0-T2 lo
   firma.

## Archivos

**Creados**

- `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-c03391f7-953aaeb6f464401f/docs/diagramas-CU-Clases-ER-DB-png/` (5 PNG + ZIP)
- `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-c03391f7-953aaeb6f464401f/docs/rewrite/README.md`
- `docs/rewrite/00-contexto-y-fuentes.md`
- `docs/rewrite/01-brecha-base-de-datos.md`
- `docs/rewrite/02-brecha-clases-casos-de-uso-rbac.md`
- `docs/rewrite/03-arquitectura-y-convenciones.md`
- `docs/rewrite/04-plan-de-fases.md`
- `docs/rewrite/05-tareas/README.md` + 8 archivos de fase
- `docs/rewrite/06-prompts-para-el-humano.md`
- `docs/rewrite/07-registro-de-progreso.md`
- `docs/rewrite/adr/README.md`, `docs/rewrite/adr/0001-alcance-del-rewrite.md`
- `docs/rewrite/informes/README.md`
- `docs/rewrite/normativa/README.md`, `RF.md`, `RN.md`, `RNF.md`, `diccionario-de-datos.md`
- `docs/rewrite/normativa/fuente-diagramas/` (5 fuentes)

**Modificados**

- Ninguno del código.

**Eliminados**

- `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/diagramas-CU-Clases-ER-DB-png/` (movido a este worktree; el original sigue en `~/jesusu/`).

## Verificación

| Comando | Resultado |
|---|---|
| Recuento de tareas del tablero | 56 líneas, 56 IDs únicos |
| Tareas detalladas en fases | 56 |
| Enlaces relativos | 0 roto (script de resolución de rutas) |
| `git status` | limpio tras los commits |
| `php -l` / `migrate` / `test` | no aplica: no se modificó código |

## Seeders

Ninguno.

## Deuda residual

- `adr/0001` pendiente de aprobación (F0-T2).
- El tag `legacy-lending` no se creó (F0-T1).
- La suite base no se ejecutó (F0-T1).

## Siguiente tarea habilitada

`F0-T1` · Sellar línea base (tag, snapshot de esquema, suite registrada).
