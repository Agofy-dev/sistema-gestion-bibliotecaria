# P0 · Documentación de la línea base de UI

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `t3/c03391f7`
- **Commit:** `ac4ddde`
- **Tipo:** documentación (no toca código)

## Alcance ejecutado

- Se documentó la **precondición P0**: mergear el rediseño institucional antes
  de F1.
- Se creó [`08-linea-base-ui.md`](../08-linea-base-ui.md) con:
  - origen (`t3/d72d54a3`, worktree del hilo de UI);
  - inventario verificado de tokens, componentes, paginación, WebP y locale;
  - procedimiento de merge y reglas de conflicto;
  - contrato visual por módulo nuevo (F3–F6);
  - checklist de reconciliación cuando el hilo cierre.
- Se actualizaron:
  - `README` (protocolo 0–8, regla 13, P0 en el tablero global);
  - `04` (dependencia P0, gate G-UI, estimación);
  - `03 §6` (banner de P0, tokens/componentes, prohibición de hex sueltos);
  - `05-tareas/README` (precondición y paso 0 del protocolo);
  - `fase-0`, `fase-3`, `fase-4`, `fase-5`, `fase-6` (componentes por vista);
  - `06-prompts` (paso 0 obligatorio en el Prompt B; chequeos en A/D/E/F/G;
    checklist y anti-patrones);
  - `07-registro` (estado actual, incidencia y deuda P0).

## Decisiones tomadas

1. **P0 no es una tarea de las 56.** Es una precondición del dueño; no altera el
   tablero.
2. **Merge en dos niveles:** el dueño mergea la UI a `develop`; cada agente
   sincroniza su rama de fase antes de la primera tarea.
3. **Marcador técnico en lugar de nombre de rama:** un agente verifica la
   presencia de `institutional-brand`, `status-badge` y los tokens en
   `tailwind.config.js`. Así el merge funciona aunque el ref cambie.
4. **Regla de conflicto:** gana la UI en vistas/layouts/componentes; gana el
   rewrite en migraciones/modelos/controladores/rutas.
5. **`{{UI_BASELINE_REF}}`** queda como placeholder con valor por defecto
   `t3/d72d54a3` hasta que el hilo cierre.

## Archivos

- **Creado:**
  `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-c03391f7-953aaeb6f464401f/docs/rewrite/08-linea-base-ui.md`
- **Modificados:**
  - `docs/rewrite/README.md`
  - `docs/rewrite/00-contexto-y-fuentes.md`
  - `docs/rewrite/03-arquitectura-y-convenciones.md`
  - `docs/rewrite/04-plan-de-fases.md`
  - `docs/rewrite/05-tareas/README.md`
  - `docs/rewrite/05-tareas/fase-0-decisiones.md`
  - `docs/rewrite/05-tareas/fase-3-donaciones.md`
  - `docs/rewrite/05-tareas/fase-4-lecturas-e-inspecciones.md`
  - `docs/rewrite/05-tareas/fase-5-incidencias-y-sanciones.md`
  - `docs/rewrite/05-tareas/fase-6-reportes-historial-y-lector.md`
  - `docs/rewrite/06-prompts-para-el-humano.md`
  - `docs/rewrite/07-registro-de-progreso.md`
- **Eliminados:** ninguno.

## Verificación

| Comprobación | Resultado |
|---|---|
| Enlaces relativos | 0 roto |
| Anclas internas | 0 rota |
| Tareas del tablero | 56, sin duplicados |
| Referencias a `08` | 11 documentos |
| `git status` | limpio |
| `php -l` / `migrate` / `test` | no aplica: solo documentación |

## Estado del hilo de UI

- `t3/d72d54a3`, estado `running` al momento de este informe (ronda final de QA).
- Worktree limpio.
- Últimos commits visibles: `c4f4f4e`, `d5f8fe8`, `0133f1e`, `961d34d`.
- **No iniciar F1** hasta que el dueño confirme el cierre y actualice
  `{{UI_BASELINE_REF}}` en `08` y `06`.

## Deuda residual

- [ ] Confirmar el ref final de UI.
- [ ] Cambiar el estado de `08` a “integrada”.
- [ ] Actualizar `03 §6` a la descripción basada en tokens (ya iniciada).
- [ ] Revisar el contrato de UI de cada módulo nuevo con las capturas finales.

## Siguiente paso

1. Esperar el cierre del hilo de UI.
2. Ejecutar P0 (merge) y verificar G-UI.
3. Empezar F0-T1.
