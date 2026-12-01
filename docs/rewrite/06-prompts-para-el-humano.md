# 06 · Prompts para el dueño del proyecto

> **Este archivo es para la persona que spawnea agentes, no para los agentes.**
> No lo entregues completo a una sesión; copia **un solo bloque** por spawn.
>
> Cada prompt está diseñado para que un agente haga **una tarea**, verifique,
> documente y devuelva el control. Tú revisas y mergeas.

---

## 1. Cómo usar este archivo

1. Elige la tarea en [`05-tareas/README.md`](05-tareas/README.md) (la primera
   `[ ]` cuyas dependencias estén `[x]`).
2. Copia el **Prompt B** y reemplaza `{{TASK_ID}}`.
3. Spawnea el agente en el repo, en una rama nueva o existente de la fase.
4. Al terminar, lee su respuesta y revisa el diff.
5. Si aprueba: corre los tests en local y mergea.
6. Si no: usa el **Prompt C** con los comentarios concretos.
7. Al cerrar la fase: **Prompt D** (auditoría de gate) antes del merge final.

**Regla:** un agente = una tarea. Nunca pegues dos prompts de tarea juntos.
Nunca dejes que el agente mergee a `develop`.

### Placeholders

| Placeholder | Valor |
|---|---|
| `{{TASK_ID}}` | `F1-T1`, `F4-T6`, … |
| `{{FASE}}` | `1`, `2`, … `7` |
| `{{RAMA}}` | `rewrite/f{{FASE}}-<slug>` |
| `{{FECHA}}` | `2026-12-01` |
| `{{COMENTARIOS}}` | hallazgos de tu revisión |
| `{{UI_BASELINE_REF}}` | `faa05e2` (o `develop`, que ya contiene `784c8d2`) |

> **P0 — Línea base de UI.** El rediseño ya cerró (`completed`, HEAD
> `faa05e2`, 328/328 tests) y está mergeado en `develop` (`784c8d2`). Detalle:
> [`08-linea-base-ui.md`](08-linea-base-ui.md).

### Matriz de uso

| Situación | Prompt |
|---|---|
| Primera sesión del proyecto / validar que entendió | A |
| Ejecutar una tarea normal | B |
| Corregir una tarea tras revisión | C |
| Verificar el gate de una fase (solo lectura) | D |
| Retomar tras interrupción o cambio de agente | E |
| Auditoría final del rewrite | F |
| Actualizar documentación al cerrar fase | G |

---

## 2. Prompt A · Reconocimiento inicial (solo lectura)

Úsalo una vez, al inicio, o cuando cambies de modelo y quieras validar que la
documentación es suficiente.

```text
Actúa como revisor de arquitectura. NO modifiques ningún archivo.

Repo: sistema-gestion-bibliotecaria (Laravel 13 + Blade + PostgreSQL).
Lee, en este orden:
1. docs/rewrite/README.md
2. docs/rewrite/00-contexto-y-fuentes.md
3. docs/rewrite/01-brecha-base-de-datos.md
4. docs/rewrite/02-brecha-clases-casos-de-uso-rbac.md
5. docs/rewrite/03-arquitectura-y-convenciones.md
6. docs/rewrite/04-plan-de-fases.md
7. docs/rewrite/05-tareas/README.md
8. docs/rewrite/normativa/diccionario-de-datos.md
9. docs/rewrite/08-linea-base-ui.md

Después, sin tocar código, responde:
- ¿La línea base de UI está integrada en este checkout? Comprueba el marcador:
  `test -f resources/views/components/institutional-brand.blade.php`,
  `grep -q "institutional:" tailwind.config.js`,
  `grep -q "surface-muted" tailwind.config.js`,
  `grep -q "stone-soft" tailwind.config.js` y la existencia de `status-badge`.
  Si no está, di qué falta.
- ¿La documentación es suficiente para ejecutar F1-T1 sin preguntar nada?
- ¿Qué contradicciones detectas entre los documentos y la normativa?
- ¿Qué decisión de F0-T2 falta o está ambigua?
- ¿Qué archivos del repo real no coinciden con lo que describen los docs?
- Enumera los 5 riesgos principales del plan.

Formato: informe breve, con rutas de archivo y citas de línea cuando aplique.
No propongas cambios de código todavía.
```

**Qué hacer con la respuesta:** si detecta contradicciones, corrígelas en los
docs **antes** de empezar F1. Si dice que falta información, es una señal de
que F0-T2 no está cerrada.

---

## 3. Prompt B · Ejecutar una tarea

El prompt principal. Cambia `{{TASK_ID}}` y `{{FASE}}`.

```text
Eres un agente de implementación en el repo sistema-gestion-bibliotecaria
(Laravel 13, Blade, PostgreSQL en dev, SQLite en tests).

Tu única tarea en esta sesión es {{TASK_ID}} de la fase {{FASE}}.
No hagas nada más. No adelantes tareas. No refactorices de paso.

PASO 0 — LÍNEA BASE DE UI (obligatorio, antes de leer o tocar código)
0.1. Comprueba el marcador técnico:
     test -f resources/views/components/institutional-brand.blade.php
     grep -q "institutional:" tailwind.config.js
     grep -q "surface-muted" tailwind.config.js
     grep -q "stone-soft" tailwind.config.js
     test -f resources/views/components/status-badge.blade.php
     grep -q "BREADCRUMB_MODULES" app/View/Components/AppLayout.php
0.2. Si alguno falla, la UI no está integrada. Mergea el ref acordado en tu
     rama de trabajo (nunca en develop):
       git fetch origin
       git merge --no-ff {{UI_BASELINE_REF}}   # por defecto: faa05e2
0.3. Resuelve conflictos con esta regla:
     - gana la UI nueva en layouts, sidebar, componentes y vistas existentes;
     - gana el rewrite en migraciones, modelos, controladores y rutas;
     - no reviertas tokens, breadcrumbs ni accesibilidad para "resolver".
0.4. Verifica: npm run build && php artisan test --compact.
0.5. Si el merge no es limpio o hay conflictos estructurales, DETENTE y reporta.
     No empieces la tarea.

ANTES DE TOCAR CÓDIGO
1. Lee docs/rewrite/README.md y docs/rewrite/03-arquitectura-y-convenciones.md.
2. Lee docs/rewrite/05-tareas/fase-{{FASE}}-*.md y localiza {{TASK_ID}}.
3. Lee docs/rewrite/05-tareas/README.md y verifica que las dependencias de
   {{TASK_ID}} estén en [x].
4. Lee la normativa que la tarea cite (RF/RN/diccionario).
5. Reclama la tarea en el tablero: cambia [ ] por [~] y agrega "@agente {{FECHA}}".
   Commitea SOLO esa línea con "docs(rewrite): reclamar {{TASK_ID}}".

IMPLEMENTACIÓN
6. Ejecuta exactamente el alcance de la tarea. Si algo del alcance es ambiguo,
   DETENTE y pregunta; no inventes reglas de negocio.
7. Respeta: no préstamo circulante, una lectura = un ejemplar, inspección
   obligatoria en la devolución, solo el Director sanciona, Tailwind v3 y la
   paleta institucional oficial (teal/sage/carbon/stone), sin API REST.
8. Migraciones nuevas y reversibles; nunca edites una migración ya aplicada.

VERIFICACIÓN
9. php -l en cada archivo PHP tocado.
10. php artisan migrate:fresh --seed.
11. php artisan route:list.
12. php artisan test (o el filtro que indique la tarea), sin romper el resto.
13. Si la tarea toca vistas: verificación Playwright y revisión de consola.
14. Si la tarea crea o modifica vistas: confirma que usan tokens y componentes
    de docs/rewrite/08-linea-base-ui.md §5, sin bg-[#...] ni text-gray-*, y que
    las rutas nuevas están en AppLayout::PAGE_TITLES y BREADCRUMB_MODULES (§5.1).

CIERRE
15. Marca [x] en el tablero y agrega el SHA corto.
16. Agrega una fila en docs/rewrite/07-registro-de-progreso.md.
17. Escribe docs/rewrite/informes/{{TASK_ID}}-<slug>.md con: alcance, decisiones,
    archivos (rutas absolutas), verificación con conteos, seeders, deuda
    residual y siguiente tarea habilitada.
18. Commits atómicos en español (feat/refactor/chore/test/docs). Nada de amend,
    force-push ni secretos.

RESPUESTA FINAL (obligatoria)
- Tarea y estado.
- Archivos creados/modificados/eliminados.
- Comandos ejecutados y resultado (números de tests).
- SHA(s) de commit.
- Bloqueos o decisiones pendientes.
- Siguiente tarea habilitada del tablero.

Si no puedes completar la tarea, marca [!], explica el bloqueo y no dejes el
repo a medias sin commit.
```

---

## 4. Prompt C · Corregir tras revisión

```text
Tu tarea es corregir {{TASK_ID}} en la rama {{RAMA}}. NO amplíes el alcance.

Comentarios de la revisión:
{{COMENTARIOS}}

1. Lee el informe de la tarea y el diff de la rama.
2. Corrige únicamente los puntos listados.
3. Vuelve a ejecutar la verificación de la tarea (php -l, migrate, tests,
   Playwright si aplica).
4. Actualiza el informe con una sección "Correcciones de revisión".
5. Commit "fix(<módulo>): atender revisión de {{TASK_ID}}".
6. Responde con: qué cambiaste, qué no, comandos y SHA.

No reabras decisiones de arquitectura. Si un comentario contradice la
normativa, detente y explícalo antes de tocar código.
```

---

## 5. Prompt D · Verificar el gate de una fase (solo lectura)

Úsalo antes de mergear una fase completa.

```text
Actúa como auditor de calidad. NO modifiques archivos ni hagas commits.

Fase a auditar: {{FASE}}.
Lee docs/rewrite/04-plan-de-fases.md (gate G{{FASE}}) y el tablero
docs/rewrite/05-tareas/README.md.

Verifica, con evidencia:
- la línea base de UI está integrada (G-UI en 04 / 08), conserva la paleta
  oficial (teal/sage/carbon/stone), el sidebar de 4 acordeones y los
  breadcrumbs, y no se perdió en los merges de la fase;
- todas las tareas de la fase están [x] y con informe;
- los criterios del gate se cumplen (ejecuta los comandos que hagan falta,
  incluido php artisan test);
- no quedan referencias al modelo viejo dentro del alcance;
- las migraciones son reversibles;
- la documentación (01/02/registro) está actualizada;
- no hay secretos, archivos basura ni cambios fuera de alcance.

Entrega:
1. Veredicto: APROBADO / APROBADO CON OBSERVACIONES / RECHAZADO.
2. Tabla criterio → evidencia → estado.
3. Bloqueantes (si hay) y tareas de corrección sugeridas.
4. Riesgos para la fase siguiente.

No corrijas nada; solo audita.
```

---

## 6. Prompt E · Retomar tras interrupción

```text
La sesión anterior se interrumpió. Reconstruye el estado sin asumir nada.

1. git status, git log --oneline -10, git branch --show-current.
2. Comprueba la línea base de UI (marcador de 08 §4). Si falta, mergea
   {{UI_BASELINE_REF}} antes de continuar; el hilo ya cerró.
3. Lee docs/rewrite/07-registro-de-progreso.md (últimas filas) y el tablero.
4. Identifica la tarea marcada [~] y su informe si existe.
5. Revisa si el trabajo quedó a medias (migraciones sin commit, tests rojos,
   archivos sin stage).
6. Si la tarea está incompleta: termínala respetando el alcance original.
   Si el estado es inconsistente: explica qué encontraste y propone el siguiente
   paso antes de tocar código.
7. Al cerrar, actualiza tablero, registro e informe como en el protocolo.
```

---

## 7. Prompt F · Auditoría final del rewrite

```text
Actúa como auditor final. NO modifiques archivos salvo el informe de auditoría.

Lee docs/rewrite/README.md, 01, 02 y el gate G7.

Ejecuta:
1. php artisan migrate:fresh --seed.
2. php artisan test --compact (conteo completo).
3. El test de alineación de esquema (F7-T6) si existe.
4. Un smoke de rutas GET con los 3 roles.
5. Comparación del esquema real contra docs/rewrite/normativa/diccionario-de-datos.md.
6. Auditoría visual: la línea base de UI sigue integrada (paleta oficial
   teal/sage/carbon/stone, sidebar de 4 acordeones, breadcrumbs); las vistas
   nuevas usan tokens y componentes de 08 §5; no hay bg-[#...] ni text-gray-* en
   módulos nuevos.

Entrega docs/rewrite/informes/auditoria-final.md con:
- tablas/columnas faltantes o sobrantes (y si están aprobadas en el ADR);
- 13/13 RN con su test;
- rutas con 500 o 403 inesperados;
- deuda residual;
- veredicto: listo para producción académica / no listo.

No mergees ni taggees; solo audita y reporta.
```

---

## 8. Prompt G · Actualizar documentación al cerrar fase

```text
Cierra documentalmente la fase {{FASE}}. No cambies código de dominio.

1. Revisa el diff mergeado de la fase.
2. Actualiza docs/rewrite/01-brecha-base-de-datos.md si el esquema cambió.
3. Actualiza docs/rewrite/02-brecha-clases-casos-de-uso-rbac.md si cambió el
   estado de un CU o de una RN.
4. Si la fase agregó vistas nuevas, actualiza docs/rewrite/08-linea-base-ui.md
   (estado de integración y componentes usados por módulo).
5. Actualiza el tablero global y el registro de progreso.
6. Verifica que los enlaces relativos sigan funcionando.
7. Commit "docs(rewrite): cerrar fase {{FASE}}".
8. Reporta qué documentos cambiaron y qué quedó pendiente para la fase siguiente.
```

---

## 9. Checklist del orquestador

### Antes de spawnear

- [ ] La tarea elegida es la primera `[ ]` con dependencias `[x]`.
- [ ] La rama de la fase existe y está al día.
- [ ] La línea base de UI está integrada ([`08 §4`](08-linea-base-ui.md#4-procedimiento-p0))
      y el hilo de rediseño ya cerró (`faa05e2`).
- [ ] No hay cambios sin commitear en el checkout del agente.
- [ ] El prompt tiene el `{{TASK_ID}}` correcto.
- [ ] Sabes qué comando usarás para verificar el resultado.

### Después de que responda

- [ ] Leyó y respetó el alcance (diff acotado).
- [ ] El tablero y el registro están actualizados.
- [ ] El informe existe y tiene verificación con conteos.
- [ ] Corriste los tests en tu máquina (no confíes solo en su palabra).
- [ ] No hay secretos ni archivos generados innecesarios.
- [ ] Si la tarea tocó vistas, usó tokens/componentes de [`08 §5`](08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos)
      y no reintrodujo hex ni grises de Breeze.
- [ ] Decides: mergear, pedir corrección (Prompt C) o reabrir la tarea.

### Al cerrar la fase

- [ ] Prompt D ejecutado y aprobado.
- [ ] Merge `--no-ff` a `develop`.
- [ ] Prompt G para la documentación.
- [ ] Tag de fase (`rewrite-fN`) si corresponde.

---

## 10. Anti-patrones (lo que no debes hacer)

1. **Pegar dos tareas en un prompt.** El agente pierde el foco y el diff se
   vuelve irrevisable.
2. **Dejar que el agente mergee.** El merge es tu decisión, no suya.
3. **Aceptar “tests verdes” sin correrlos.** Los agentes se equivocan.
4. **Pedir “que quede bonito” sin criterio.** Usa el gate, no impresiones.
5. **Cambiar la normativa para que el código pase.** Si el RF cambió, se
   actualiza la copia congelada y se registra.
6. **Spawnear F4 antes de cerrar G2.** Las dependencias existen por algo.
7. **Pedir “arregla todo lo que veas”.** El rewrite se hace por tareas, no por
   inspiración.
8. **Empezar F1 sin mergear P0.** Los nuevos módulos nacerían con el diseño
   viejo y habría que rehacerlos ([`08`](08-linea-base-ui.md)).
