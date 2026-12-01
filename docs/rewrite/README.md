# Rewrite del Sistema de Gestión Bibliotecaria — carpeta para agentes

> **Audiencia:** agentes de IA (y humanos) que van a ejecutar la convergencia del
> código actual hacia los diagramas y la normativa vigente del sistema.
> **Estado:** rewrite F0–F7 completo (`c8ed0f1`) y refactor a español F0–F9
> aplicado; tag **`es-v1`**. Guard de idioma en 0, 520 tests verdes, 26/26 E2E
> y PostgreSQL 17.12 verificado (2026-12-01)
> ([ADR-0004](adr/0004-idioma-espanol.md)).
> **Fecha de este corpus:** 29 de noviembre de 2026 (actualizado 2026-12-01).
> **Dueño del proyecto:** persona que spawnea los agentes. Este README es el
> punto de entrada obligatorio de cada sesión.

---

## 1. Qué es esto

El repositorio implementa hoy una **biblioteca de lectura exclusivamente en
sala**: lecturas, inspecciones, incidencias, reglas de sanción, sanciones,
donaciones, reportes e historial; sin préstamo circulante. Los artefactos
vigentes son el diagrama de casos de uso, el diagrama de clases v4.7, el ER
conceptual v1.2, el ER lógico v1.0.1, el diagrama de BD v1.2 y el RF v1.5.4.

El rewrite F0–F7 se completó con nombres en inglés por ADR-0001 D3. El
[ADR-0004](adr/0004-idioma-espanol.md) deroga esa decisión: el dominio se
traduce al español por fases, con línea base nueva de base de datos y sin
preservar datos. El plan de ejecución vive en
[`docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md`](../refactor-espanol/PLAN-REFACTOR-ESPANOL.md).
El diagrama vigente en español está en
[`docs/refactor-espanol/DIAGRAMA-BD-ES.md`](../refactor-espanol/DIAGRAMA-BD-ES.md).

Esta carpeta contiene:

1. el diagnóstico de la brecha (qué falta, qué sobra, qué cambia),
2. el plan de migración en 8 fases,
3. un tablero de **56 tareas atómicas** que los agentes ejecutan de a una,
4. las convenciones de código y de calidad que cada tarea debe respetar,
5. los **prompts que el dueño del proyecto pega al spawnear** cada agente,
6. un registro de progreso append-only,
7. copia congelada de la normativa y del diccionario de datos.

La regla de oro: **una tarea por agente, una rama por fase, un commit atómico por
tarea, un informe por tarea.**

---

## 2. Cómo lo usa un agente (protocolo de 9 pasos, 0–8)

0. **Sincronizar la línea base de UI (P0).** El rediseño institucional ya está
   cerrado (`faa05e2`) e integrado en `develop` (`784c8d2`). Antes de elegir
   tarea, verificar el marcador ([`08-linea-base-ui.md`](08-linea-base-ui.md));
   si falta, mergear `{{UI_BASELINE_REF}}` y resolver conflictos con la regla
   “gana UI en vistas, gana rewrite en dominio”.
1. Leer este README completo.
2. Leer [`03-arquitectura-y-convenciones.md`](03-arquitectura-y-convenciones.md)
   y la fase que corresponda en [`05-tareas/`](05-tareas/README.md).
3. Abrir el tablero [`05-tareas/README.md`](05-tareas/README.md) y elegir **la
   primera tarea desmarcada cuyas dependencias estén `[x]`**.
4. Reclamarla: cambiar `- [ ]` por `- [~]` + `@agente AAAA-MM-DD` y commitear
   solo ese cambio con `docs(rewrite): reclamar <ID>`.
5. Implementar **únicamente esa tarea**. No adelantar tareas de la fase
   siguiente, no refactorizar de paso, no tocar archivos fuera del alcance.
6. Verificar con los comandos que la tarea exige (`php -l`, `route:list`,
   `migrate`, `test`, Playwright si aplica).
7. Marcar `[x]`, agregar la fila en
   [`07-registro-de-progreso.md`](07-registro-de-progreso.md), escribir el
   informe técnico y commitear.
8. Responder al dueño con: tarea, archivos, comandos, resultado, SHA y **cuál es
   la siguiente tarea habilitada**.

Si una tarea está mal especificada o encuentra una contradicción en la
normativa: **detenerse**, marcar `[!]`, documentar la duda en el registro y
preguntar. No inventar reglas de negocio.

---

## 3. Catálogo de documentos

| Documento | Contenido | Cuándo leerlo |
|---|---|---|
| [00-contexto-y-fuentes.md](00-contexto-y-fuentes.md) | Dominio, fuentes de verdad, veredicto, glosario ES→EN, alcance | Siempre, después de este README |
| [01-brecha-base-de-datos.md](01-brecha-base-de-datos.md) | Comparación tabla por tabla (21 tablas + 3 vistas), esquema actual real | Antes de cualquier migración |
| [02-brecha-clases-casos-de-uso-rbac.md](02-brecha-clases-casos-de-uso-rbac.md) | Brecha de clases UML, 21 CU, actores, 19 permisos y reglas RN | Antes de F1, F4, F5 y F6 |
| [03-arquitectura-y-convenciones.md](03-arquitectura-y-convenciones.md) | Stack, patrones, naming, política de migraciones, UI, tests, commits | Siempre, antes de escribir código |
| [04-plan-de-fases.md](04-plan-de-fases.md) | Dependencias, entregables, gates y estimaciones por fase | Al inicio de cada fase |
| [05-tareas/README.md](05-tareas/README.md) | **Tablero canónico de las 56 tareas** y protocolo de reclamo | En cada sesión |
| [05-tareas/fase-0…7](05-tareas/) | Detalle, archivos y criterios de aceptación por tarea | Al ejecutar la fase |
| [06-prompts-para-el-humano.md](06-prompts-para-el-humano.md) | Prompts copiables para spawnear agentes y revisores | **Solo el dueño del proyecto** |
| [07-registro-de-progreso.md](07-registro-de-progreso.md) | Bitácora append-only de tareas, commits e incidencias | Al cerrar cada tarea |
| [08-linea-base-ui.md](08-linea-base-ui.md) | **P0:** paleta oficial, sidebar de 4 acordeones, breadcrumbs, tokens y componentes para módulos nuevos | **Antes de F1 y de cualquier vista nueva** |
| [09-postgres-de-verificacion.md](09-postgres-de-verificacion.md) | Instancia PostgreSQL 17.12 del tailnet: conexión, migraciones, constraints y suite | **Antes de cerrar toda tarea o fase con BD** |
| [adr/](adr/README.md) | Decisiones de alcance y desviaciones aprobadas | Antes de F1 y ante cualquier cambio de alcance |
| [informes/](informes/README.md) | Formato y archivo de los informes de ejecución | Al cerrar cada tarea |
| [normativa/README.md](normativa/README.md) | Procedencia y versiones de RF, RN, RNF y diccionario | Cuando haya dudas de negocio |
| [normativa/RF.md](normativa/RF.md) | Requisitos funcionales v1.5.4 (copia congelada) | Antes de implementar un CU |
| [normativa/RN.md](normativa/RN.md) | Reglas de negocio v0.3 | Antes de implementar reglas |
| [normativa/RNF.md](normativa/RNF.md) | Requisitos no funcionales v0.6 | Antes de F6 y F7 |
| [normativa/diccionario-de-datos.md](normativa/diccionario-de-datos.md) | Diccionario normalizado de las 21 tablas y sus dominios | **Referencia obligatoria de F1–F5** |
| [normativa/fuente-diagramas/](normativa/fuente-diagramas/) | Fuentes editables (.drawio/.xml) de los 5 diagramas | Solo si hay que corregir un diagrama |

Diagramas en PNG (versionados en este repo):
[casos de uso](../diagramas-CU-Clases-ER-DB-png/Diagrama%20De%20Casos%20De%20Usos.drawio.png) ·
[clases v4.7](../diagramas-CU-Clases-ER-DB-png/diagrama%20de%20clases%20v4.7.drawio.png) ·
[ER conceptual v1.2](../diagramas-CU-Clases-ER-DB-png/Diagrama_ER_Modelo_Conceptual_v1_2.drawio.png) ·
[ER lógico v1.0.1](../diagramas-CU-Clases-ER-DB-png/ER_Modelo_Logico_v1_0_1.drawio.png) ·
[BD v1.2](../diagramas-CU-Clases-ER-DB-png/DIAGRAMA_BASE_DE_DATOS_CASA_RAMOS_SUCRE_v1_2.drawio.png).

---

## 4. Tablero global

Marcar aquí **solo al cerrar la fase completa**; el detalle vive en
[`05-tareas/README.md`](05-tareas/README.md).

**P0 (merge de la UI institucional)** se completa antes de F1 y no se cuenta
entre las 56 tareas: la UI está integrada (`faa05e2` → `784c8d2`).
Ver [`08`](08-linea-base-ui.md).

| Fase | Objetivo | Tareas | Hechas | Gate de salida |
|---|---|---|---|---|
| 0 | Decisiones y línea base | 3 | 3 | ADR firmado + tag `legacy-lending` |
| 1 | Identidad, roles y 19 permisos | 7 | 7 | RBAC nuevo verde y sin referencias al viejo |
| 2 | Catálogo alineado al ER | 8 | 8 | Tablas de catálogo con las columnas del diccionario |
| 3 | Donantes y donaciones | 7 | 7 | CU-14 operable de punta a punta |
| 4 | Lecturas e inspecciones | 9 | 9 | RN-01…RN-06 demostradas con tests |
| 5 | Incidencias y sanciones | 10 | 10 | RN-10/RN-11 demostradas con tests |
| 6 | Reportes, historial y lector | 6 | 6 | CU-04/05/07/18/19 operables |
| 7 | Limpieza y cierre | 6 | 6 | Auditoría contra diccionario sin diferencias |

**Total: 56 tareas, 56 completadas.** El esquema final coincide con el
diccionario salvo las extensiones D1/D2 del ADR-0001; la evidencia está en
[`informes/schema-final.sql`](informes/schema-final.sql) y
[`informes/auditoria-final.md`](informes/auditoria-final.md). El cierre está
etiquetado como **`rewrite-v1`**.

---

## 5. Reglas no negociables

1. **La normativa manda.** Si el código y `normativa/` discrepan, gana
   `normativa/`. Si la normativa es ambigua, se pregunta; no se decide solo.
2. **No hay préstamo circulante.** Cualquier `due_date`, `reservation` o
   `loan` que se agregue es un error de diseño (RN-01).
3. **Una lectura = un ejemplar = un lector.** No se modelan lecturas
   multi-ejemplar (RN-02, ER conceptual).
4. **Toda devolución genera inspección.** No existe devolución sin inspección
   (RN-04).
5. **Solo el Director** registra incidencias, sanciones y administra reglas
   (RN-10, RN-11).
6. **No editar migraciones ya aplicadas.** Toda evolución es una migración
   nueva y aditiva; los `down()` deben ser reversibles.
7. **PostgreSQL en desarrollo, SQLite `:memory:` en tests.** Vistas, índices
   parciales y `CHECK` deben tener guarda por driver o test específico. La
   verificación real se hace en la instancia del tailnet descrita en
   [`09-postgres-de-verificacion.md`](09-postgres-de-verificacion.md).
8. **Tailwind v3 por PostCSS.** No migrar a v4, no tocar `@tailwindcss/vite`,
   no cambiar el pipeline.
9. **Paleta institucional oficial intacta** (teal `#295458`, sage `#d0cfca`,
   carbon `#0A0A0A`, stone `#D9D0C6`, surface-muted `#ede9dc`). Ver `03 §6`.
10. **Sin API REST ni SPA.** Blade MVC, formularios y redirects.
11. **Soft deletes:** decisión en F0-T2. Hasta entonces, no agregar ni quitar
    `deleted_at`.
12. **Un agente no mergea a `develop`.** Entrega rama + commits; el dueño
    revisa y mergea.
13. **La línea base de UI se integra antes de F1.** Sin el rediseño
    institucional ([`08`](08-linea-base-ui.md)) no se escribe ninguna vista
    nueva; los módulos de F3–F6 usan sus tokens y componentes.

---

## 6. Definición de hecho (resumen)

Una tarea está hecha cuando:

- [ ] el código compila (`php -l` en cada archivo tocado) y `route:list` no
      falla;
- [ ] `php artisan migrate:fresh --seed` corre limpio en PostgreSQL;
- [ ] `php artisan test` pasa completo (o el subconjunto indicado, sin romper
      el resto);
- [ ] los criterios de aceptación de la tarea están todos verdes;
- [ ] no quedan referencias al modelo viejo dentro del alcance;
- [ ] la documentación afectada (`01`, `02`, tablero, registro) está
      actualizada;
- [ ] existe informe técnico y commit convencional en español;
- [ ] el agente reportó la siguiente tarea habilitada.

El detalle está en
[03-arquitectura-y-convenciones.md §9](03-arquitectura-y-convenciones.md#9-definición-de-hecho-y-entrega).

---

## 7. Dónde vive el conocimiento histórico

- [`docs/ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md`](../ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md):
  auditoría del código *anterior* al rewrite. Útil para entender el estado de
  partida; **no** es normativo y contiene afirmaciones ya superadas por RF
  v1.5.4 (por ejemplo, trata `transactions` como equivalente de lectura).
- [`07-registro-de-progreso.md`](07-registro-de-progreso.md): qué se hizo, en
  qué orden y con qué commit.
- `git log --oneline`: historia atómica desde el tag `legacy-lending`.

---

## 8. Mantenimiento de esta carpeta

- Los agentes **no reescriben** estos documentos para "adaptarlos" a lo que
  hicieron. Si una decisión cambia, se registra en el ADR (F0-T2) y se actualiza
  el documento afectado en el mismo commit.
- Al cerrar una fase, F7-T5 reconcilia diagramas y documentación.
- Las copias de `normativa/` son congeladas: si el dueño entrega una versión
  nueva del RF, se reemplaza el archivo completo y se anota en
  [`normativa/README.md`](normativa/README.md).
