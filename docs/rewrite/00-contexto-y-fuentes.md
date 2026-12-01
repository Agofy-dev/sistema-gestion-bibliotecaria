# 00 · Contexto, fuentes de verdad y alcance

> Leer después del [README](README.md). Este documento explica **por qué** el
> rewrite existe y **qué documento manda** cuando hay dudas.
>
> **Estado (2026-11-30):** el rewrite F0–F7 y el refactor a español F0–F8 están
> aplicados. Este documento conserva el diagnóstico histórico de la brecha; para
> el estado actual ver [`docs/refactor-espanol/`](../refactor-espanol/) y el
> [README](README.md).

---

## 1. El sistema

**Sistema de Gestión Bibliotecaria — Casa Ramos Sucre** (Cumaná, Venezuela),
biblioteca literaria vinculada a la Universidad de Oriente. Monolito Laravel 13
renderizado en servidor (Blade MVC), interfaz 100 % en español, PostgreSQL en
desarrollo y SQLite en memoria para tests.

Módulos actuales: autenticación Breeze, perfil, usuarios, roles, permisos,
autores, libros, categorías, colecciones, ejemplares, donantes, donaciones,
lecturas en sala, inspecciones, incidencias, reglas de sanción, sanciones,
reportes, historial, estado del lector y auditoría Spatie. Sin préstamo
circulante, ubicaciones ni estantes.

## 2. El cambio de paradigma

| Dimensión | Código actual (legacy) | Normativa vigente (objetivo) |
|---|---|---|
| Circulación | Préstamo circulante con vencimiento (`loans`, `transactions.due_date`) | **Solo lectura en sala** (RN-01) |
| Unidad de operación | `transaction` con N ejemplares (`transaction_details`) | `reading` con **exactamente 1 ejemplar** |
| Devolución | Actualiza estado del detalle y libera copia | Finaliza la lectura **y genera inspección obligatoria** |
| Estado del ejemplar | `status` booleano + `condition` + `disable` | `operational_status` (ACTIVO/PERDIDO/DE_BAJA) + condición **derivada** de la inspección válida |
| Disponibilidad | Booleano almacenado | **Derivada** (vista `v_book_copy_status`) |
| Sanción | Multa monetaria / suspensión (`fines`) | `sanctions` con regla, gravedad BAJO/MEDIO/ALTO y permisos restringidos |
| Incidencia | No existe | `incidents` (solo Director), separada de la sanción |
| Donación | `transactions.type='donacion'` | `donations` con flujo RECIBIDA → ACEPTADA/RECHAZADA |
| Ubicación física | `locations` → `book_cases` → `book_copies` | **No existe**; el ejemplar no tiene cota, código de barras ni estante |
| Reportes | No existen | `GeneradorReportes` + `FormateadorPdf`/`FormateadorExcel` |

**Consecuencia:** no es un refactor incremental de nombres. Es una migración de
dominio con corte de esquema. El 55–60 % del código (auth, RBAC UI, catálogo
CRUD, sistema visual, arnés de pruebas) se conserva; la circulación y las
sanciones se reescriben.

## 3. Fuentes de verdad

Orden de precedencia ante conflicto:

1. [`normativa/RF.md`](normativa/RF.md) — Requisitos Funcionales **v1.5.4**
   (26-nov-2026). Define los 21 CU y sus criterios de aceptación.
2. [`normativa/RN.md`](normativa/RN.md) — Reglas de Negocio **v0.3**. Define
   RN-01…RN-13.
3. [`normativa/RNF.md`](normativa/RNF.md) — Requisitos No Funcionales **v0.6**.
4. [`normativa/diccionario-de-datos.md`](normativa/diccionario-de-datos.md) —
   diccionario normalizado derivado del **Diagrama de BD v1.2**.
5. Diagramas (PNG en [`docs/diagramas-CU-Clases-ER-DB-png/`](../diagramas-CU-Clases-ER-DB-png)):
   - Casos de uso (21 CU + `CU-A01`).
   - Clases **v4.7** (15 entidades + servicios de reporte).
   - ER conceptual **v1.2** (notación Chen, dominios).
   - ER lógico **v1.0.1** (21 tablas, PK/FK/UQ, 3 vistas).
   - BD **v1.2** (tipos, longitudes, `CHECK`, índices).
6. [`docs/ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md`](../ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md)
   — **no normativo**. Retrato del código legacy; útil para navegarlo, pero
   contiene afirmaciones superadas (p. ej., acepta `transactions` como lectura).

Si dos fuentes normativas chocan, se detiene la tarea y se pregunta. No se
resuelve por criterio propio.

## 4. Veredicto de cumplimiento (resumen)

| Artefacto | Cobertura actual | Detalle |
|---|---|---|
| Tablas | 12/21 nombres exactos + `fines` como sustituto de `sanctions` + 8 ausentes | [01](01-brecha-base-de-datos.md) |
| Vistas derivadas | 0/3 | [01](01-brecha-base-de-datos.md) |
| Clases | 9/15 aproximadas, 1 sustituto, 5 ausentes, 0/3 de reporte | [02](02-brecha-clases-casos-de-uso-rbac.md) |
| Casos de uso | 10/21 completos, 6 parciales, 5 ausentes | [02](02-brecha-clases-casos-de-uso-rbac.md) |
| Reglas de negocio | RN-01 contradicha; 8 reglas no aplicadas | [02](02-brecha-clases-casos-de-uso-rbac.md) |
| Permisos | 53 `module.action` vs **19 códigos fijos** | [02](02-brecha-clases-casos-de-uso-rbac.md) |

**Conclusión:** el proyecto **no cumple** los diagramas. El plan de
[04-plan-de-fases.md](04-plan-de-fases.md) cierra la brecha en 8 fases.

## 5. Glosario de nombres (ADR-0004: español)

La base de datos y el dominio usan **español `snake_case`/`StudlyCase`** desde
[ADR-0004](adr/0004-idioma-espanol.md). La UI también es español. Los nombres
ingleses que aparecen en el ER lógico v1.0.1 y el diagrama de BD v1.2 se
conservan como referencia histórica hasta que esos diagramas se regeneren.

| Concepto (UI / UML) | Tabla / clase | Notas |
|---|---|---|
| Usuario | `usuarios` / `Usuario` | `primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido` |
| Cédula | `cedula` | antes `identification_number` |
| Rol | `roles` / `Rol` | valores fijos: `lector`, `bibliotecario`, `director` |
| Permiso | `permisos` / `Permiso` | 19 códigos fijos (`consultar_catalogo`, `leer_en_sala`, …) |
| Donante | `donantes` / `Donante` | `tipo_donante` PERSONA_NATURAL / PERSONA_JURIDICA |
| Donación | `donaciones` / `Donacion` | flujo de decisión del Director |
| Obra | `libros` / `Libro` | `titulo`, sin `stock` |
| Autor | `autores` / `Autor` | sin `codigo` ni `estado` |
| Categoría | `categorias_libro` / `CategoriaLibro` | sin `codigo` |
| Colección | `colecciones_libro` / `ColeccionLibro` | N:M vía `libro_coleccion` |
| Ejemplar | `ejemplares` / `Ejemplar` | `es_restringido`, `estado_operativo`, `donacion_id` |
| Lectura en sala | `lecturas` / `Lectura` | `lector_id`, `ejemplar_id`, `iniciada_en`, `finalizada_en` |
| Inspección | `inspecciones` / `Inspeccion` | `corrige_inspeccion_id` (único) |
| Incidencia | `incidencias` / `Incidencia` | solo Director |
| Regla de sanción | `reglas_sancion` / `ReglaSancion` | `gravedad`, `tipo_medida`, `dias_duracion` |
| Sanción | `sanciones` / `Sancion` | instantáneas de la regla aplicada |
| Reporte | `reportes` / `GeneradorReportes` | PDF / Excel |

Tabla completa de tablas, columnas, rutas, vistas y permisos:
[`docs/refactor-espanol/GLOSARIO.md`](../refactor-espanol/GLOSARIO.md).
Diccionario de datos original (inglés, histórico):
[`normativa/diccionario-de-datos.md`](normativa/diccionario-de-datos.md).

## 6. Alcance

**Dentro:**

- Convergencia del esquema a las 21 tablas + 3 vistas.
- Reescritura de circulación (lecturas/inspecciones) y sanciones.
- Donaciones como módulo propio.
- Reportes PDF/Excel e historial consultable.
- Alineación de RBAC con los 3 actores y 19 permisos.
- Eliminación del legado (`loans`, `reservations`, `locations`, `book_cases`,
  `transactions`, `transaction_details`, `fines`).
- Pruebas de las 13 reglas de negocio.

**Fuera:**

- Despliegue, backups y hardening (RNF-01/02) — se documentan, no se ejecutan.
- Diagramas de secuencia (existen aparte; se usan como apoyo, no como gate).
- Rediseño visual. Se integra como **P0** desde la rama de UI, ya cerrada
  (`faa05e2`, merge `784c8d2`); el rewrite no rediseña, solo consume el sistema
  resultante
  ([`08`](08-linea-base-ui.md)).
- Multi-sede, multitenancy, API pública, aplicación móvil.

## 7. Supuestos y riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Pérdida de datos de desarrollo al cortar tablas | Alto | F0-T1: snapshot + tag; decidir en F0-T2 si hay datos que migrar |
| Bloqueo de acceso durante el cambio de RBAC | Alto | F1 se mergea completa y con tests; `super_admin` de emergencia documentado |
| Vistas/índices parciales no funcionan en SQLite | Medio | Guardas por driver + tests Postgres en F1/F2 |
| La suite actual (≈320 tests) queda obsoleta | Alto | Se reescribe por fase; no se acepta una tarea con tests rojos |
| Deriva entre diagramas y RF | Medio | Precedencia declarada en §3; dudas al registro |
| Un agente “arregla” de más | Medio | Una tarea por sesión, alcance cerrado, revisión humana por fase |
| Reportes PDF/Excel eligen librería incompatible con PHP 8.5 | Bajo | F6-T1 evalúa dompdf/PhpSpreadsheet antes de instalar |

## 8. Cómo se relaciona con el trabajo ya hecho

- El commit `44c286d` (merge de `feature-consistencia`) y anteriores
  implementaron el modelo legacy. **No se reescribe la historia**: se agrega
  una capa de migraciones y se retira el legado en F7.
- Los informes históricos del dueño (fuera del repo) y el
  [registro](07-registro-de-progreso.md) permiten reconstruir decisiones.
- El tag `legacy-lending` (F0-T1) marca el punto exacto de partida.
