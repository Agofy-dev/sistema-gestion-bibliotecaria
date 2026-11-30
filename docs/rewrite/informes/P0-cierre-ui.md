# P0 · Cierre del rediseño de UI y reconciliación documental

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `t3/c03391f7`
- **Tipo:** documentación (no toca código)

## Estado final del hilo de UI

| Campo | Valor |
|---|---|
| Hilo | `completed` (1126 ítems) |
| Rama | `t3/d72d54a3` |
| HEAD | `4100c933d4fadc8d5977d3cc5667f4de7d024633` |
| Worktree | limpio |
| Tests | 328/328, 859 aserciones |
| Build | OK |

## Qué cambió el rediseño (respecto a la documentación previa)

1. **Paleta oficial nueva**: `#295458` (teal), `#A4AD8D` (sage), `#0A0A0A`
   (carbon), `#D9D0C6` (stone) y `#DDD5CD` (stone-soft). Los alias
   `coffee`, `primary`, `muted`, `ink`, `line` y `guest-parchment` cambiaron de
   valor. La paleta sepia anterior quedó obsoleta.
2. **Sidebar de 4 acordeones** (Circulación, Acervo y Catálogo, Infraestructura,
   Administración); Inicio y Perfil son enlaces directos. Antes eran 5 con
   “Principal”.
3. **Breadcrumbs globales en la topbar** de escritorio, resueltos por
   `AppLayout::PAGE_TITLES` y `AppLayout::BREADCRUMB_MODULES`, con `page-header`
   como encabezado y slot `breadcrumb` opcional.
4. **`AGENTS.md` actualizado** en la rama de UI con la paleta y el sidebar
   nuevos.

## Documentación actualizada

- `08-linea-base-ui.md`: estado cerrado, HEAD `4100c93`, inventario de tokens
  oficial, breadcrumbs, procedimiento P0 y checklist.
- `03-arquitectura-y-convenciones.md §6`: paleta oficial, 4 acordeones,
  breadcrumbs, tokens y componentes; prohibición de la paleta sepia.
- `README.md`: regla de paleta, protocolo y P0 cerrada.
- `04-plan-de-fases.md`: P0 y gate G-UI con la paleta y los breadcrumbs.
- `05-tareas/README.md`: precondición P0 actualizada.
- `06-prompts-para-el-humano.md`: paso 0, marcador, regla de paleta y
  verificación de breadcrumbs.
- `00`, `02`, `fase-3`: lenguaje y referencias visuales.
- `fase-3`, `fase-4`, `fase-5`, `fase-6`: registro obligatorio de rutas nuevas
  en `PAGE_TITLES`/`BREADCRUMB_MODULES`.
- `07-registro-de-progreso.md`: estado, incidencia, deuda y decisión D9.
- `adr/0002-paleta-institucional-oficial.md`: decisión cromática aprobada.

## Decisiones tomadas

1. **ADR-0002** eleva la paleta oficial a decisión de arquitectura; la sepia
   queda prohibida.
2. P0 sigue **sin contar** entre las 56 tareas; solo falta el merge.
3. Los módulos nuevos deben registrar sus rutas en los mapas de `AppLayout`
   para heredar título y breadcrumb.
4. No se edita `AGENTS.md` en este worktree antes del merge: la versión nueva
   viene de la rama de UI.

## Verificación

| Comprobación | Resultado |
|---|---|
| Enlaces relativos | 0 roto |
| Anclas internas | 0 rota |
| Tareas del tablero | 56, sin duplicados |
| Referencias a `08` | 11 documentos |
| `git status` | limpio tras el commit |
| `php -l` / `migrate` / `test` | no aplica: solo documentación |

## Pendiente

- [ ] Merge de P0 (`4100c93`) a `develop` y a la rama de fase.
- [ ] Cambiar `08` a **integrada** y anotar el SHA del merge.
- [ ] Playwright visual en el checkout integrado (topbar con miga, 4
      acordeones, paleta oficial, sin hex sueltos).
- [ ] Empezar F0-T1.

## Siguiente paso

Ejecutar P0 (merge) y luego `F0-T1` · Sellar línea base.
