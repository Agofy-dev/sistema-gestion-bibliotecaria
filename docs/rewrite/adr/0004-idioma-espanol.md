# ADR-0004 · Idioma del código: español

- **Estado:** aprobado (2026-11-30)
- **Fecha:** 2026-11-30
- **Decisores:** dueño del proyecto
- **Reemplaza:** ADR-0001 D3 (naming en inglés) y `docs/rewrite/03-arquitectura-y-convenciones.md` §3.
- **Relacionado:** ADR-0001 D4 (datos descartables, `migrate:fresh --seed`), diagrama de clases v4.7, RF v1.5.4.

---

## Contexto

El rewrite de la PR #4 normalizó la base de datos, las clases y los métodos en
inglés `snake_case`/`StudlyCase` (ADR-0001 D3). Esa decisión dejó el código
alineado con el ER lógico v1.0.1 y el diagrama de BD v1.2, pero separado del
**diagrama de clases v4.7**, que usa terminología en español (`Usuario`, `Rol`,
`Libro`, `Ejemplar`, `Lectura`, `Sancion`, `ReglaSancion`, etc.).

La regla vigente del proyecto es que **todo lo que no sea código de terceros o
librerías debe estar en español**: comentarios, variables, funciones, tablas,
columnas, rutas y vistas. Los comentarios y la UI ya cumplen; los identificadores
y el esquema no. La data actual es descartable y no hay producción
(ADR-0001 D4), por lo que se puede recrear la base desde cero.

## Opciones

- **(A) Conservar inglés.** Mantiene la coherencia con el ER lógico y el
  diagrama de BD actuales, pero contradice la regla del proyecto y el diagrama
  de clases.
- **(B) Español en el dominio; inglés en el framework.** Traduce tablas,
  columnas, modelos, clases, métodos, variables, rutas, vistas, permisos,
  seeders y tests. Conserva los contratos de Laravel, Breeze, PHP y las
  librerías (`id`, `created_at`, `email`, `password`, `App\Models`,
  `app/Http/Controllers`, Auth, tablas de sesiones/caché/colas).
- **(C) Español total, incluido el framework.** Traduce también namespaces,
  directorios de capa, el scaffold de Breeze y las columnas de Laravel. No es
  viable sin romper contratos del framework y no aporta valor al dominio.

## Decisión

**(B) Español en el dominio; inglés en el framework.**

Reglas concretas:

1. **Tablas y columnas:** español `snake_case`; tablas en plural, columnas en
   singular. Sin tildes ni `ñ` en identificadores (`sancion`, `categoria`,
   `anio`, `cedula`). Los valores de dominio visibles conservan su ortografía.
2. **Clases y modelos:** español `StudlyCase` (`Usuario`, `Libro`, `Ejemplar`,
   `ReglaSancion`). Se conservan los sufijos de framework (`Controller`,
   `Request`, `Middleware`, `Factory`, `Seeder`, `Test`).
3. **Métodos y variables:** español `camelCase` (`finalizarLectura()`,
   `$ejemplarBloqueado`). Los métodos CRUD pasan a
   `listar/crear/guardar/mostrar/editar/actualizar/eliminar`; se conservan
   `__construct` y `__invoke`.
4. **Rutas y nombres de ruta:** español `kebab-case`/`dot.case`
   (`/reglas-sancion`, `reglas-sancion.listar`). Las rutas de Breeze
   (`login`, `register`, `password.*`, `verification.*`) se conservan.
5. **Vistas:** carpetas y archivos en español
   (`lecturas/listar.blade.php`). Se conservan `layouts/`, `components/` y
   `auth/` por ser framework/Breeze.
6. **Permisos:** 19 códigos en español (`leer_en_sala`, `gestionar_libros`,
   `administrar_reglas_sancion`).
7. **Base de datos:** línea base nueva, sin datos. Se eliminan las 63
   migraciones actuales y se reescriben en español; `migrate:fresh --seed` es
   el único camino de instalación. Las tablas y columnas de Laravel
   (`sessions`, `cache`, `jobs`, `migrations`, `activity_log`, `id`,
   `created_at`, `updated_at`, `deleted_at`, `email`, `password`,
   `remember_token`, `email_verified_at`) se conservan en inglés.
8. **Namespaces y directorios de capa:** se conservan `App\Models`,
   `App\Http\Controllers`, `App\Http\Requests`, `App\Http\Middleware`,
   `App\Services`, `App\View\Components`, `App\Exceptions`,
   `App\Console\Commands`. Los subdirectorios de dominio se traducen
   (`Catalog` → `Catalogo`, `Circulation` → `Circulacion`, `Donations` →
   `Donaciones`, `Sanctions` → `Sanciones`, `Reports` → `Reportes`,
   `Readers` → `Lectores`, `PhysicalInventory` → `InventarioFisico`).
   `Auth` se conserva.
9. **Documentación y diagramas:** el ER lógico y el diagrama de BD se regeneran
   en español; el diagrama de clases v4.7 se conserva como fuente de nombres.

## Consecuencias

- **Esquema:** 21 tablas de negocio + 3 vistas + 143 columnas documentadas se
  recrean en español. Los IDs se recrean; no hay datos que preservar.
- **Código:** 15 modelos, 31 controladores, 42 Form Requests, 15 servicios,
  101 nombres de ruta, 92 vistas y 19 permisos se renombran.
- **Tests:** los 520 tests existentes se renombran y se mantienen verdes; no se
  elimina cobertura.
- **Auditoría:** `activity_log.subject_type`/`causer_type` usarán FQCN
  españoles; `ServicioHistorial` debe mapearlos. Al ser data fresca, no hay
  backfill.
- **Documentación:** `AGENTS.md`, `docs/rewrite/03`, `docs/rewrite/00`, el
  glosario, los diagramas y `schema-final.sql` se actualizan. La política de
  inglés de ADR-0001 D3 queda derogada; el ADR-0001 se conserva como historia.
- **Riesgo:** la rama de refactorización puede estar roja durante la fase de
  base de datos + modelos; no se mergea hasta que la suite completa esté verde.
- **Alcance excluido:** no se cambian reglas de negocio, flujos, permisos
  efectivos ni comportamiento funcional. No se traduce `vendor/`, `config/`,
  `lang/en/`, Breeze, PHP, Composer, npm ni Tailwind.

## Trazabilidad

- Sustituye ADR-0001 D3.
- Modifica `docs/rewrite/03-arquitectura-y-convenciones.md` §3 y
  `docs/rewrite/00-contexto-y-fuentes.md` §5.
- Plan de ejecución: `docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md` (F0–F9).
- Fuente de nombres de clase: diagrama de clases v4.7.
- Fuente de tablas/columnas: diccionario de datos v1.1, traducido con las
  reglas de este ADR.
