# Plan de refactorización a español — Sistema de Gestión Bibliotecaria Casa Ramos Sucre

> **Estado:** ejecutado F0–F9 (2026-11-30). **Tag `es-v1`.** Guard de idioma en 0; 520 tests verdes; E2E 26/26; PostgreSQL 17.12 verificado (2026-12-01).
> **Base:** PR #4 — `feat!: rewrite completo — de préstamo circulante a lectura en sala (F0–F7, 56 tareas)`.
> **Head de la base:** `6d58d06053846937f11b598bf180b8343d2e3648` (`6d58d06`).
> **Repositorio:** `Agofy-dev/sistema-gestion-bibliotecaria`.
> **PR:** <https://github.com/Agofy-dev/sistema-gestion-bibliotecaria/pull/4>.
> **Fecha:** 2026-11-30.
> **Alcance aprobado:** dominio en español; framework, Laravel, Breeze y librerías en inglés.
> **Datos:** descartables; se elimina la data y se reescribe la línea base de migraciones, modelos, factories y seeders.
> **Regla de oro:** una fase, una rama, un commit atómico por tarea, un informe por tarea, suite verde antes de mergear.

---

## 0. Resumen ejecutivo

Sí es posible llevar el proyecto a español, pero no es un buscar-y-reemplazar. El rewrite de la PR #4 dejó el dominio y la base de datos en inglés por decisión explícita (ADR-0001 D3), mientras el diagrama de clases v4.7 ya usa terminología en español. La refactorización consiste en alinear el código con ese diagrama y derogar la política de nombres en inglés.

Volumen aproximado sobre la base `6d58d06`:

| Capa | Volumen |
|---|---|
| Tablas de negocio | 21 |
| Vistas SQL | 3 |
| Columnas documentadas | 143 |
| Archivos PHP en `app/` | 114 |
| Modelos | 15 |
| Controladores | 31 |
| Form Requests | 42 |
| Servicios | 15 |
| Métodos | 483 |
| Rutas | 90 definiciones / 101 nombres |
| Vistas Blade | 92 |
| Permisos | 19 |
| Tests | 65 archivos / 520 tests / 2.001 aserciones ejecutadas |
| Migraciones | 63 |
| Líneas aproximadas | 32.700 (app + vistas + tests + migraciones) |

La suite de la PR #4 está verde: **520 tests, 485 pasan, 35 omitidos, 0 fallos, 2.001 aserciones, ~24 s**.

**Estrategia recomendada:** línea base nueva de base de datos (sin datos) + capa de modelos mapeada al esquema español + traducción por dominio, manteniendo la suite verde después de cada fase. No big-bang de toda la aplicación.

**Esfuerzo estimado:** 31–42 jornadas efectivas, 6–8 semanas de calendario con revisión diaria, 62 tareas atómicas.

---

## 1. Base de trabajo

### 1.1 PR #4

- **Título:** `feat!: rewrite completo — de préstamo circulante a lectura en sala (F0–F7, 56 tareas)`.
- **Estado:** abierta, mergeable, sin checks reportados, sin revisiones pendientes.
- **Base:** `Agofy-dev/sistema-gestion-bibliotecaria:develop`.
- **Head:** `AlphaTechnolog:develop` → `6d58d06`.
- **Rango:** `44c286d..6d58d06` — 239 commits (230 sin merge).
- **Diff:** 537 archivos, +48.738 / −11.191.
- **Tag de cierre:** `rewrite-v1`.
- **Documentación:** `docs/rewrite/` (README, 09 documentos, 56 informes).

Esta refactorización **no modifica la PR #4**. Se apoya en su head como línea base. Si la PR #4 se mergea a `develop` antes de empezar, la rama de refactorización se rebasa sobre ese merge; si no, se trabaja sobre `6d58d06` y la PR de español se abre contra `develop` cuando la #4 esté integrada.

### 1.2 Estado del worktree

Este worktree quedó sincronizado a `6d58d06` (PR #4). El checkout principal `/Users/alpha/work/sistema-gestion-bibliotecaria` también está en `develop` (`6d58d06`).

Antes de la primera tarea:

```bash
git fetch fork develop
git switch -c refactor/espanol 6d58d06
git tag pre-espanol 6d58d06
```

No se reescribe historia, no se hace `force-push` y no se toca `main`.

### 1.3 Baseline obligatorio

Antes de cambiar una línea de código:

```bash
php artisan test --compact
npm run build
php artisan route:list
```

Resultado esperado de referencia (2026-11-30):

```text
520 tests, 485 passed, 35 skipped, 0 failed, 2001 assertions, ~24 s
```

Si el baseline no coincide, se detiene la ejecución y se documenta la diferencia.

---

## 2. Objetivo y no objetivos

### 2.1 Objetivo

1. Todos los identificadores de **dominio** en español: modelos, clases, métodos, variables, relaciones, constantes, tablas, columnas, rutas, nombres de ruta, vistas, componentes propios, factories, seeders, tests y comandos.
2. Base de datos recreada desde cero en español: 21 tablas, 3 vistas, claves, índices, constraints y checks.
3. Los 19 permisos con códigos en español y sus etiquetas.
4. Documentación y diagramas alineados: ADR, `AGENTS.md`, `docs/rewrite/03`, `00`, ER lógico y diagrama de BD en español.
5. Un guard de idioma que impida que vuelva a entrar inglés no justificado.

### 2.2 No objetivos

- No cambiar reglas de negocio, flujos, permisos efectivos ni comportamiento funcional.
- No traducir Laravel, Breeze, PHP, Composer, npm, Tailwind, dompdf, PhpSpreadsheet ni `vendor/`.
- No traducir las tablas de infraestructura de Laravel (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `password_reset_tokens`, `activity_log`).
- No traducir `id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, `remember_token`, `email_verified_at`.
- No traducir claves de `.env`, `config/`, `lang/en/`, nombres de paquetes ni clases base del framework.
- No reescribir la historia de Git ni hacer `force-push`.
- No migrar datos: la data actual es descartable y no hay producción.

---

## 3. Política de idioma (nueva regla)

Esta política **deroga** el ADR-0001 D3 y la sección 3 de `docs/rewrite/03-arquitectura-y-convenciones.md`, que hoy obligan a inglés. La fuente de nombres de clases es el **diagrama de clases v4.7**; la fuente de tablas y columnas es el diccionario de datos, traducido con las reglas de esta sección.

| Contexto | Idioma | Formato | Ejemplo |
|---|---|---|---|
| Tablas | español | `snake_case`, plural | `libros`, `ejemplares`, `reglas_sancion` |
| Columnas | español | `snake_case`, singular | `titulo`, `estado_operativo`, `iniciada_en` |
| Modelos y clases | español | `StudlyCase` | `Libro`, `Ejemplar`, `ReglaSancion` |
| Métodos y variables | español | `camelCase` | `finalizarLectura()`, `$ejemplarBloqueado` |
| Relaciones Eloquent | español | `camelCase` | `lector()`, `ejemplar()`, `reglaSancion()` |
| Constantes | español | `MAYUSCULAS_CON_GUIONES` | `ESTADO_ACTIVO`, `TIPO_MONETARIA` |
| Rutas (URL) | español | `kebab-case` | `/reglas-sancion`, `/ejemplares/{ejemplar}` |
| Nombres de ruta | español | `dot.case` | `reglas-sancion.listar`, `ejemplares.guardar` |
| Vistas | español | carpeta/archivo | `lecturas/listar.blade.php` |
| Permisos | español | `snake_case` | `leer_en_sala`, `gestionar_libros` |
| Tests | español | clase y método | `LecturaTest::test_registra_lectura_en_sala()` |
| Commits | español | convencional | `refactor(lecturas): traducir dominio` |

### 3.1 Reglas de escritura

1. **Sin tildes ni `ñ` en identificadores.** Se translitera a ASCII: `sancion`, `categoria`, `anio`, `danios`, `cedula`, `numero`. Los valores de dominio visibles conservan su ortografía (`'CON_DAÑOS'`, `'SUSPENSIÓN_TEMPORAL'` si el RF lo exige).
2. **Tablas en plural; modelos en singular.** `libros` ↔ `Libro`, `ejemplares` ↔ `Ejemplar`.
3. **FK con sufijo `_id`:** `libro_id`, `ejemplar_id`, `lector_id`, `permiso_id`, `rol_id`.
4. **Fechas de dominio con `_en`:** `iniciada_en`, `finalizada_en`, `recibida_en`, `decidida_en`, `inspeccionada_en`, `aplicada_en`, `cerrada_en`, `vence_en`. Las de Laravel (`created_at`, `updated_at`, `deleted_at`) no se tocan.
5. **Booleanos:** `activa`, `restringido`, `es_restringido`, `vigente`. Evitar `is_*`.
6. **Pivotes:** `<entidad>_<entidad>` en orden de dominio, no alfabético: `autor_libro`, `libro_categoria`, `libro_coleccion`, `rol_permiso`, `sancion_permiso`, `regla_sancion_permiso`.
7. **Sufijos de framework permitidos:** `Controller`, `Request`, `Middleware`, `Service` (en el namespace de capa), `Factory`, `Seeder`, `Test`. El nombre del dominio va delante: `LibroController`, `GuardarLibroRequest`.
8. **Directorios de capa del framework se conservan:** `app/Models`, `app/Http/Controllers`, `app/Http/Requests`, `app/Http/Middleware`, `app/Services`, `app/View/Components`, `app/Exceptions`, `app/Console/Commands`. Los subdirectorios de dominio sí se traducen: `Catalog` → `Catalogo`, `Circulation` → `Circulacion`, `Donations` → `Donaciones`, `Sanctions` → `Sanciones`, `Reports` → `Reportes`, `Readers` → `Lectores`, `PhysicalInventory` → `InventarioFisico`. `Auth` se conserva por ser Breeze.
9. **Métodos CRUD en español:** `listar`, `crear`, `guardar`, `mostrar`, `editar`, `actualizar`, `eliminar`. Rutas explícitas, no `Route::resource`. Se conservan `__construct` y `__invoke`.
10. **Breeze queda en inglés:** `app/Http/Controllers/Auth/*`, `app/Http/Requests/Auth/*`, componentes `primary-button`, `text-input`, `input-label`, `dropdown`, `modal`, `nav-link`, layouts `app-layout`/`guest-layout`, rutas `login`, `register`, `logout`, `password.*`, `verification.*`. Se documenta como excepción de terceros.

### 3.2 Qué se queda en inglés (allowlist)

- Sintaxis PHP, palabras clave, tipos, `namespace`, `use`.
- Laravel: `Model`, `Controller`, `Request`, `Middleware`, `Factory`, `Seeder`, `Test`, `belongsTo`, `hasMany`, `belongsToMany`, `timestamps`, `SoftDeletes`, `Route`, `Schema`, `DB`, `Cache`, `Auth`, `Gate`, `Policy`, `Str`, `Arr`, `Carbon`.
- Columnas y tablas del framework: `id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, `remember_token`, `email_verified_at`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `password_reset_tokens`, `activity_log`.
- Breeze: controladores y requests de `Auth/`, componentes Blade de Breeze, rutas de autenticación.
- `config/`, `lang/en/`, `bootstrap/`, `public/`, `vendor/`, `node_modules/`, `.env`.
- Clases de Tailwind, tokens CSS, nombres de paquetes Composer/npm, atributos HTML, verbos HTTP.
- Nombres de constraints/indexes de Laravel que no sean de dominio, si se generan automáticamente.

---

## 4. Estrategia de ejecución

### 4.1 Principios

1. **Primero la base de datos, después el código.** Se crea la línea base española completa y se mapean los modelos ingleses al esquema español. Así la aplicación sigue funcionando mientras se traduce el código, módulo a módulo.
2. **La rama puede estar roja durante una fase, pero no se mergea roja.** Cada gate exige suite verde.
3. **Una tarea = un commit atómico + un informe.** No se mezclan dominios.
4. **No se editan migraciones ya aplicadas** porque se eliminan todas y se recrea la línea base. No hay datos que preservar.
5. **Se traduce por dominio, no por archivo suelto.** Un módulo incluye migración, modelo, factory, seeder, request, controlador, servicio, ruta, vista y tests.
6. **El glosario manda.** Si una palabra no está en el glosario, se agrega y se revisa antes de usarla.

### 4.2 Fases

| Fase | Objetivo | Tareas | Gate |
|---|---|---|---|
| **F0** | Decisión, glosario, baseline y guard | 5 | G0: ADR + glosario aprobados; baseline registrado |
| **F1** | Nueva línea base de BD + modelos | 7 | G1: 21 tablas/3 vistas en español; 520 tests verdes |
| **F2** | Núcleo de código (middleware, excepciones, componentes, comandos) | 5 | G2: suite verde |
| **F3** | RBAC, usuarios y perfil | 7 | G3: RBAC y 19 permisos en español |
| **F4** | Catálogo (autores, libros, categorías, colecciones, ejemplares) | 8 | G4: catálogo completo |
| **F5** | Donaciones | 5 | G5: CU-14 completo |
| **F6** | Lecturas e inspecciones | 6 | G6: RN-01…RN-07 |
| **F7** | Incidencias, reglas de sanción y sanciones | 8 | G7: RN-10/RN-11 |
| **F8** | Reportes, historial y lector | 5 | G8: CU-04/05/07/18/19 |
| **F9** | Auditoría, guard, documentación, diagramas y cierre | 6 | G9: auditoría sin inglés no justificado |

**Total:** 62 tareas atómicas.

### 4.3 Protocolo de cada tarea

1. Reclamar la tarea en el tablero de este plan: `[ ]` → `[~]` + `@agente AAAA-MM-DD`.
2. Leer el glosario y la sección del módulo.
3. Implementar solo esa tarea.
4. Verificar: `php -l`, `php artisan test --filter=<Test>`, y al cerrar la fase la suite completa.
5. Actualizar el glosario si apareció un término nuevo.
6. Escribir el informe en `docs/refactor-espanol/informes/F<n>-T<n>-<slug>.md` y, según la norma del proyecto, copiarlo a `Downloads/`.
7. Commit atómico: `refactor(<modulo>): <descripción en español>`.
8. Marcar `[x]` y reportar el SHA y la siguiente tarea habilitada.

---

## 5. Glosario y mapas de referencia

El glosario completo es el **primer entregable de F0** (`docs/refactor-espanol/GLOSARIO.md`). Debe contener, como mínimo:

- 21 tablas y 143 columnas con su nombre español, tipo y restricciones.
- 15 modelos, 31 controladores, 42 Form Requests y 15 servicios.
- 101 nombres de ruta y 92 vistas.
- 19 códigos de permiso.
- Middleware, excepciones, comandos, componentes Blade y constantes.
- Relaciones Eloquent y nombres de métodos.
- Términos prohibidos y sinónimos aceptados.

### 5.1 Mapas de tablas

| Actual | Español | Notas |
|---|---|---|
| `users` | `usuarios` | `role_id` → `rol_id`; Auth (`email`, `password`, etc.) se conserva |
| `roles` | `roles` | `name` → `nombre`; valores `lector`, `bibliotecario`, `director` |
| `permissions` | `permisos` | `name` → `codigo`; 19 códigos en español |
| `role_permissions` | `rol_permiso` | `role_id` → `rol_id`, `permission_id` → `permiso_id` |
| `authors` | `autores` | `name` → `nombre` |
| `author_book` | `autor_libro` | `author_id` → `autor_id`, `book_id` → `libro_id` |
| `book_categories` | `categorias_libro` | `name` → `nombre`, `description` → `descripcion` |
| `book_category_book` | `libro_categoria` | `book_id` → `libro_id`, `book_category_id` → `categoria_libro_id` |
| `book_collections` | `colecciones_libro` | `name` → `nombre`, `description` → `descripcion` |
| `book_book_collection` | `libro_coleccion` | `book_id` → `libro_id`, `book_collection_id` → `coleccion_libro_id` |
| `books` | `libros` | `title` → `titulo`, etc. |
| `book_copies` | `ejemplares` | `book_id` → `libro_id`, `barcode` → `codigo_barras` |
| `donors` | `donantes` | `donor_type` → `tipo_donante` |
| `donations` | `donaciones` | `donor_id` → `donante_id`, `donation_type` → `tipo_donacion` |
| `readings` | `lecturas` | `reader_user_id` → `lector_id`, `book_copy_id` → `ejemplar_id` |
| `inspections` | `inspecciones` | `reading_id` → `lectura_id`, `result` → `resultado` |
| `incidents` | `incidencias` | `reader_user_id` → `lector_id`, `reading_id` → `lectura_id` |
| `sanction_rules` | `reglas_sancion` | `conduct` → `conducta`, `severity` → `gravedad` |
| `sanction_rule_permissions` | `regla_sancion_permiso` | `sanction_rule_id` → `regla_sancion_id`, `permission_id` → `permiso_id` |
| `sanctions` | `sanciones` | `incident_id` → `incidencia_id`, `sanction_rule_id` → `regla_sancion_id` |
| `sanction_permissions` | `sancion_permiso` | `sanction_id` → `sancion_id`, `permission_id` → `permiso_id` |

### 5.2 Vistas

| Actual | Español |
|---|---|
| `v_book_copy_status` | `v_estado_ejemplar` |
| `v_valid_inspections` | `v_inspecciones_validas` |
| `v_active_restrictions` | `v_restricciones_activas` |

### 5.3 Columnas de ejemplo (las 143 van al glosario)

| Actual | Español |
|---|---|
| `first_name` | `primer_nombre` |
| `middle_name` | `segundo_nombre` |
| `first_surname` | `primer_apellido` |
| `second_surname` | `segundo_apellido` |
| `identification_number` | `cedula` |
| `status` | `estado` |
| `title` | `titulo` |
| `subtitle` | `subtitulo` |
| `publication_city` | `ciudad_publicacion` |
| `publisher` | `editorial` |
| `publication_year` | `anio_publicacion` |
| `edition` | `edicion` |
| `page_count` | `numero_paginas` |
| `volume` | `volumen` |
| `observations` | `observaciones` |
| `barcode` | `codigo_barras` |
| `is_restricted` | `es_restringido` |
| `operational_status` | `estado_operativo` |
| `donation_type` | `tipo_donacion` |
| `received_at` | `recibida_en` |
| `amount` | `monto` |
| `currency` | `moneda` |
| `decided_by_user_id` | `decidido_por_id` |
| `decision_observations` | `observaciones_decision` |
| `reader_user_id` | `lector_id` |
| `registered_by_user_id` | `registrado_por_id` |
| `started_at` | `iniciada_en` |
| `finalized_at` | `finalizada_en` |
| `inspected_by_user_id` | `inspeccionado_por_id` |
| `inspected_at` | `inspeccionada_en` |
| `result` | `resultado` |
| `corrects_inspection_id` | `corrige_inspeccion_id` |
| `occurred_at` | `ocurrida_en` |
| `conduct` | `conducta` |
| `severity` | `gravedad` |
| `measure_type` | `tipo_medida` |
| `duration_days` | `dias_duracion` |
| `is_active` | `activa` |
| `applied_at` | `aplicada_en` |
| `expires_at` | `vence_en` |
| `closed_at` | `cerrada_en` |
| `closed_by_user_id` | `cerrado_por_id` |
| `conduct_snapshot` | `conducta_instantanea` |
| `severity_snapshot` | `gravedad_instantanea` |
| `measure_snapshot` | `medida_instantanea` |
| `duration_days_snapshot` | `dias_duracion_instantanea` |

### 5.4 Clases y archivos

| Actual | Español |
|---|---|
| `User` | `Usuario` |
| `Role` | `Rol` |
| `Permission` | `Permiso` |
| `Author` | `Autor` |
| `Book` | `Libro` |
| `BookCategory` | `CategoriaLibro` |
| `BookCollection` | `ColeccionLibro` |
| `BookCopy` | `Ejemplar` |
| `Donor` | `Donante` |
| `Donation` | `Donacion` |
| `Reading` | `Lectura` |
| `Inspection` | `Inspeccion` |
| `Incident` | `Incidencia` |
| `SanctionRule` | `ReglaSancion` |
| `Sanction` | `Sancion` |

| Actual | Español |
|---|---|
| `BookService` | `ServicioLibros` |
| `UserService` | `ServicioUsuarios` |
| `ReadingService` | `ServicioLecturas` |
| `InspectionService` | `ServicioInspecciones` |
| `SanctionService` | `ServicioSanciones` |
| `DonationService` | `ServicioDonaciones` |
| `HistoryService` | `ServicioHistorial` |
| `HistoryEntry` | `EntradaHistorial` |
| `ReaderStatusService` | `ServicioEstadoLector` |
| `ReaderStatus` | `EstadoLector` |
| `GeneradorReportes` | se conserva |
| `FormateadorReporte` / `FormateadorPdf` / `FormateadorExcel` | se conservan |
| `ReportFile` | `ArchivoReporte` |
| `BusinessRuleException` | `ExcepcionReglaNegocio` |
| `AdminMiddleware` | `MiddlewareAdministrador` |
| `SuperAdminMiddleware` | `MiddlewareSuperAdministrador` |
| `CheckPermission` | `VerificarPermiso` |
| `PermissionMiddleware` | `MiddlewarePermiso` |
| `SecurityHeaders` | `CabecerasSeguridad` |
| `SanctionsExpire` | `ExpirarSanciones` |

### 5.5 Permisos (19)

| Actual | Español |
|---|---|
| `consult_catalog` | `consultar_catalogo` |
| `consult_availability` | `consultar_disponibilidad` |
| `consult_institutional_info` | `consultar_informacion_institucional` |
| `consult_own_status` | `consultar_estado_propio` |
| `read_in_room` | `leer_en_sala` |
| `manage_readings` | `gestionar_lecturas` |
| `manage_returns` | `gestionar_devoluciones` |
| `manage_books` | `gestionar_libros` |
| `manage_book_copies` | `gestionar_ejemplares` |
| `manage_categories` | `gestionar_categorias` |
| `register_donations` | `registrar_donaciones` |
| `decide_donations` | `decidir_donaciones` |
| `manage_users` | `gestionar_usuarios` |
| `manage_user_roles` | `gestionar_roles_usuarios` |
| `manage_role_permissions` | `gestionar_permisos_roles` |
| `manage_reports` | `gestionar_reportes` |
| `consult_history` | `consultar_historial` |
| `manage_incidents_sanctions` | `gestionar_incidencias_sanciones` |
| `manage_sanction_rules` | `administrar_reglas_sancion` |

Los IDs se recrean con la nueva línea base; no hay datos que preservar. Las etiquetas visibles ya están en español y se conservan.

### 5.6 Rutas y vistas (patrón)

| Actual | Español |
|---|---|
| `/users`, `users.*` | `/usuarios`, `usuarios.*` |
| `/roles`, `roles.*` | `/roles`, `roles.*` |
| `/permissions`, `permissions.*` | `/permisos`, `permisos.*` |
| `/authors`, `authors.*` | `/autores`, `autores.*` |
| `/books`, `books.*` | `/libros`, `libros.*` |
| `/book-categories`, `book-categories.*` | `/categorias-libro`, `categorias-libro.*` |
| `/book-collections`, `book-collections.*` | `/colecciones-libro`, `colecciones-libro.*` |
| `/book-copies`, `book-copies.*` | `/ejemplares`, `ejemplares.*` |
| `/donors`, `donors.*` | `/donantes`, `donantes.*` |
| `/donations`, `donations.*` | `/donaciones`, `donaciones.*` |
| `/readings`, `readings.*` | `/lecturas`, `lecturas.*` |
| `/inspections`, `inspections.*` | `/inspecciones`, `inspecciones.*` |
| `/incidents`, `incidents.*` | `/incidencias`, `incidencias.*` |
| `/sanction-rules`, `sanction-rules.*` | `/reglas-sancion`, `reglas-sancion.*` |
| `/sanctions`, `sanctions.*` | `/sanciones`, `sanciones.*` |
| `/reports`, `reports.*` | `/reportes`, `reportes.*` |
| `/history`, `history.*` | `/historial`, `historial.*` |
| `/catalog`, `catalog.*` | `/catalogo`, `catalogo.*` |
| `/my-status` | `/mi-estado` |
| `/readers/status`, `readers.status` | `/lectores/estado`, `lectores.estado` |
| `/dashboard` | `/inicio`, `inicio` |
| `/profile`, `profile.*` | `/perfil`, `perfil.*` |

**Métodos de controlador y nombres de acción:** `index` → `listar`, `create` → `crear`, `store` → `guardar`, `show` → `mostrar`, `edit` → `editar`, `update` → `actualizar`, `destroy` → `eliminar`; acciones especiales: `finalize` → `finalizar`, `decide` → `decidir`, `close` → `cerrar`, `correct` → `corregir`, `dismiss` → `descartar`, `export` → `exportar`. Las rutas se declaran explícitamente; no se usa `Route::resource`.

**Vistas:** `authors/` → `autores/`, `books/` → `libros/`, `book-copies/` → `ejemplares/`, `sanction-rules/` → `reglas-sancion/`, etc. Archivos `index` → `listar`, `create` → `crear`, `edit` → `editar`, `show` → `mostrar`; `partials` → `parciales`; `welcome.blade.php` → `bienvenida.blade.php` (landing pública); `dashboard.blade.php` → `inicio.blade.php` (home autenticado). Se conservan `layouts/`, `components/` y `auth/` por ser framework/Breeze; dentro de `layouts/`, `navigation` → `navegacion` y `sidebar` → `barra-lateral`.

**Excepción Breeze:** `login`, `register`, `logout`, `password.*`, `verification.*` y `/profile` si se decide conservar el scaffold. La recomendación es traducir solo `profile.*` a `perfil.*` porque el módulo es propio y las vistas ya son del proyecto.

---

## 6. Plan detallado por fases

### F0 — Decisión, glosario y baseline (5 tareas) — ✅ cerrada 2026-11-30

> Commits: `f48f4bc` (baseline), `218c4ef` (ADR-0004), `195af6d` (política/docs), `f5f7490` (glosario), `435201f` (guard). Baseline: 520 tests, 485 pasan, 35 omitidos, 0 fallos; guard inicial 7.608 hallazgos (esperado).

- [x] **F0-T1 — Congelar y sincronizar la base.**
  - Crear la rama `refactor/espanol` desde `6d58d06`.
  - Tag `pre-espanol`.
  - Confirmar que la PR #4 no se mueve durante la ejecución (o rebasar si se mergea).
  - Ejecutar baseline: tests, build, `route:list`, E2E.
  - **Criterio:** baseline documentado; árbol limpio.

- [x] **F0-T2 — ADR-0004 "Idioma del código: español".**
  - Crear `docs/rewrite/adr/0004-idioma-espanol.md`.
  - Derogar ADR-0001 D3 y `docs/rewrite/03 §3`.
  - Declarar el diagrama de clases v4.7 como fuente de nombres.
  - Declarar la excepción de framework/Breeze/Laravel.
  - **Criterio:** ADR aprobado; referencias cruzadas actualizadas.

- [x] **F0-T3 — Actualizar la documentación normativa.**
  - `AGENTS.md`: política de idioma, estado real del rewrite (lecturas/sanciones/reportes), deuda técnica.
  - `docs/rewrite/03-arquitectura-y-convenciones.md`: reemplazar la tabla de nombres.
  - `docs/rewrite/00-contexto-y-fuentes.md`: invertir el glosario ES→EN a EN→ES y cambiar "la BD usa inglés".
  - `README.md` y `DOCUMENTACION_ARQUITECTURA.md` si mencionan el naming inglés.
  - **Criterio:** no queda ninguna regla vigente que exija inglés.

- [x] **F0-T4 — Glosario completo.**
  - Crear `docs/refactor-espanol/GLOSARIO.md` con 21 tablas, 143 columnas, 19 permisos, 15 modelos, 31 controladores, 42 requests, 15 servicios, 101 rutas, 92 vistas, middleware, excepciones, comandos y componentes.
  - Revisar falsos amigos: `BookCopy` → `Ejemplar` (no `CopiaLibro`), `Fine` → `Sancion` (no `Multa`), `Loan` → `Lectura` (no `Prestamo`), `Transaction` legado → `Transaccion` (solo si sobrevive; no sobrevive).
  - Aprobar el glosario con el dueño.
  - **Criterio:** cada identificador tiene un destino único.

- [x] **F0-T5 — Guard de idioma y allowlist.**
  - Crear `scripts/verificar-idioma.php` (o comando `php artisan idioma:verificar`).
  - Lista negra: términos ingleses de dominio (`book`, `author`, `reading`, `sanction`, `donor`, `loan`, `fine`, `user`, `role`, `permission`).
  - Lista blanca: framework, Breeze, `vendor/`, `config/`, `lang/en/`, migraciones de framework, columnas de Laravel.
  - Integrar en `composer test` o CI.
  - **Criterio:** el guard falla con la base actual y pasará al cierre.

### F1 — Nueva línea base de BD + modelos (7 tareas) — ✅ cerrada 2026-11-30, G1 con reserva PostgreSQL

> Commits: `d20dc9d` (identidad/RBAC), `ece4c9f` (catálogo), `80319bd` (donaciones), `508a67d` (lecturas/inspecciones), `39071f5` (incidencias/sanciones), `f18eb43` (vistas/integridad), `afd8f95` (modelos/factories/seeders), `d3093c1` (referencias en app/tests). 21 tablas + 3 vistas; 520 tests, 485 pasan, 35 omitidos, 0 fallos; guard 4.682 (−38,5 %). **Reserva:** PostgreSQL 17.12 no verificable desde el Mac (sin psql/Docker y tailnet caído); pendiente `migrate:fresh --seed` + tests `@group pgsql` y regenerar `schema-final.sql`.

> **Esta fase es la más delicada.** Se reemplazan las 63 migraciones actuales (framework + negocio) por una línea base española; las de framework se conservan o se reescriben mínimamente. La aplicación sigue funcionando porque los modelos ingleses se mapean temporalmente al esquema español. No se mergea hasta que la suite esté verde.

- [x] **F1-T1 — Migraciones de identidad y RBAC.**
  - `usuarios`, `roles`, `permisos`, `rol_permiso`.
  - Columnas de Auth en inglés.
  - Checks de `roles.nombre` y `usuarios.estado`.
  - **Criterio:** `migrate:fresh` en PostgreSQL y SQLite.

- [x] **F1-T2 — Migraciones de catálogo.**
  - `autores`, `autor_libro`, `categorias_libro`, `libro_categoria`, `colecciones_libro`, `libro_coleccion`, `libros`, `ejemplares`.
  - Checks de `ejemplares.estado_operativo`.
  - **Criterio:** FKs y pivotes correctos.

- [x] **F1-T3 — Migraciones de donaciones.**
  - `donantes`, `donaciones`.
  - Checks de tipo, estado, moneda y monto.
  - **Criterio:** CHECK monetario y de dominio.

- [x] **F1-T4 — Migraciones de lecturas e inspecciones.**
  - `lecturas`, `inspecciones`.
  - Índices únicos parciales: una lectura activa por lector y por ejemplar; inspección de corrección única.
  - **Criterio:** restricciones equivalentes a las actuales.

- [x] **F1-T5 — Migraciones de incidencias y sanciones.**
  - `incidencias`, `reglas_sancion`, `regla_sancion_permiso`, `sanciones`, `sancion_permiso`.
  - Checks de estado, gravedad, medida y cierre.
  - **Criterio:** snapshots y checks equivalents.

- [x] **F1-T6 — Vistas, índices y constraints.**
  - `v_estado_ejemplar`, `v_inspecciones_validas`, `v_restricciones_activas`.
  - Índices de rendimiento y constraints de integridad.
  - Guardas `DB::getDriverName() === 'pgsql'` para SQLite.
  - **Criterio:** las 3 vistas consultan correctamente en PostgreSQL; SQLite usa equivalente Eloquent.

- [x] **F1-T7 — Modelos, factories y seeders mapeados.**
  - Los 15 modelos ingleses apuntan a tablas/columnas españolas (`$table`, `$fillable`, `$casts`, relaciones, pivotes, `foreignKey`/`relatedPivotKey`).
  - Factories y seeders usan columnas españolas.
  - Permisos: se mantienen temporalmente los códigos ingleses para no romper la app; se traducen en F3.
  - Actualizar tests de esquema (`SchemaAlignmentTest`) y factories.
  - **Criterio:** `migrate:fresh --seed` + 520 tests verdes; 21 tablas/3 vistas.

**Gate G1:** esquema español completo, suite verde, `schema-final.sql` regenerado en español.

### F2 — Núcleo de código (5 tareas) — ✅ cerrada 2026-11-30

> Commit: `f09322e`. Middleware (`MiddlewareAdministrador`, `MiddlewareSuperAdministrador`, `VerificarPermiso`, `MiddlewarePermiso`, `CabecerasSeguridad`), excepción (`ExcepcionReglaNegocio`), componentes Blade propios (`alerta`, `enlace-accion`, `estado-vacio`, `marca-institucional`, `encabezado-pagina`, `estado-lector`, `etiqueta-estado`), comando `sanciones:expirar` y claves de caché (`catalogo.*`, `roles.todos`, `permisos.agrupados`). 520 tests, 485 pasan, 35 omitidos, 0 fallos; guard 4.583 (−99).

- [x] **F2-T1 — Middleware.**
  - `MiddlewareAdministrador`, `MiddlewareSuperAdministrador`, `VerificarPermiso`, `MiddlewarePermiso`, `CabecerasSeguridad`.
  - Aliases: `administrador`, `super_administrador`, `verificar_permiso`, `permiso`.
  - Actualizar `bootstrap/app.php`, rutas y tests.

- [x] **F2-T2 — Excepciones.**
  - `ExcepcionReglaNegocio`.
  - Mensajes y claves de validación en español.
  - Actualizar `Handler`/render y tests.

- [x] **F2-T3 — Componentes Blade propios.**
  - `encabezado-pagina`, `etiqueta-estado`, `enlace-accion`, `estado-vacio`, `marca-institucional`, `estado-lector`.
  - `panel` y `alert` se conservan (ya son español).
  - Breeze (`primary-button`, `text-input`, etc.) se conserva.
  - Actualizar 92 vistas y tests de componentes.

- [x] **F2-T4 — Comandos y claves de caché.**
  - `ExpirarSanciones` (`sanciones:expirar`).
  - Claves de caché `catalog.authors` → `catalogo.autores`, etc.
  - Actualizar `routes/console.php`/scheduler y tests.

- [x] **F2-T5 — Bootstrap, providers y aliases.**
  - Revisar `app/Providers`, `bootstrap/app.php`, `config/app.php` (locale `es` ya está).
  - Verificar que no queden aliases ingleses.
  - **Criterio:** suite verde.

### F3 — RBAC, usuarios y perfil (7 tareas) — ✅ cerrada 2026-11-30, G3 con reserva PostgreSQL

> Commits: `6180d2f`, `bc98c4d`, `fa0fdfa`, `bfd1ce6`, `78a794e`, `8436bd7`, `d9e5aed`. Modelos `Usuario`, `Rol`, `Permiso`; 19 permisos en español; rutas `/usuarios`, `/permisos`, `/perfil`, `/inicio`; 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones); guard 3.692 (−891). **Reserva:** PostgreSQL 17.12 sigue sin verificar desde el Mac; se retoma en F9 o cuando `clementine` vuelva.

- [x] **F3-T1 — Modelo `Usuario`.**
  - `app/Models/Usuario.php`, relaciones `rol()`, `lecturas()`, `sanciones()`, `incidencias()`.
  - `hasRole()` → `tieneRol()`, `hasPermission()` → `tienePermiso()`, `effectivePermissions()` → `permisosEfectivos()`.
  - Mantener la normalización de roles (quitar espacios/guiones/guiones bajos).
  - Factory y seeder.

- [x] **F3-T2 — Modelos `Rol` y `Permiso`.**
  - `Rol`, `Permiso`, pivote `rol_permiso`.
  - `Permission::LABELS` → `Permiso::ETIQUETAS`; `LECTOR_PERMISSIONS` → `PERMISOS_LECTOR`.
  - `byKey()` → `porClave()` si aplica.

- [x] **F3-T3 — Códigos de permiso (19).**
  - Traducir `permisos.codigo` y seeders.
  - Actualizar `middleware`, `routes`, controladores, servicios, vistas y tests.
  - Actualizar `Permiso::ETIQUETAS`, `PERMISOS_LECTOR`, `sanction_permissions`/`regla_sancion_permiso`.
  - **Criterio:** `grep` de códigos ingleses sin resultados.

- [x] **F3-T4 — Controladores, requests y servicios.**
  - `UsuarioController`, `RolController`, `PermisoController`.
  - `GuardarUsuarioRequest`, `ActualizarUsuarioRequest`, `ListarUsuariosRequest`.
  - `ServicioUsuarios`.
  - `perfil.*` y `PerfilController`.

- [x] **F3-T5 — Rutas, vistas y sidebar.**
  - `/usuarios`, `/roles`, `/permisos`, `/perfil`, `/inicio`.
  - Vistas `usuarios/`, `roles/`, `permisos/`, `perfil/`.
  - Sidebar con `routeIs('usuarios.*')`, etc.
  - **Criterio:** navegación completa.

- [x] **F3-T6 — Historial y activity log.**
  - `ServicioHistorial::subjectLabel()` con `Usuario`, `Rol`, `Permiso`.
  - `subject_type` nuevo (`App\Models\Usuario`); data fresca, sin backfill.
  - Tests de historial.

- [x] **F3-T7 — Tests y E2E RBAC.**
  - Renombrar tests de Auth/Users/Roles/Permissions.
  - E2E de login, registro, usuarios, roles, permisos.
  - **Criterio:** G3 verde.

### F4 — Catálogo (8 tareas) — ✅ cerrada 2026-11-30, G4 con reserva PostgreSQL

> Commits: `1fb4505` (modelos), `b7d6a49` (controladores/requests/servicio), `8943630` (rutas/vistas/navegación), `5a16a58` (tests). `Autor`, `Libro`, `CategoriaLibro`, `ColeccionLibro`, `Ejemplar`; rutas `/autores`, `/libros`, `/categorias-libro`, `/colecciones-libro`, `/ejemplares`, `/catalogo`; 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones); guard 2.397 (−1.295). **Reserva:** PostgreSQL 17.12 sigue pendiente; se retoma en F9 o cuando `clementine` vuelva.

- [x] **F4-T1 — Modelos `Autor`, `Libro`, `CategoriaLibro`, `ColeccionLibro`, `Ejemplar`.**
  - Relaciones y pivotes `autor_libro`, `libro_categoria`, `libro_coleccion`.
  - Constantes `ESTADO_ACTIVO`, `ESTADO_PERDIDO`, `ESTADO_DE_BAJA`.
  - Scopes `disponibles()`, `activos()`.

- [x] **F4-T2 — Factories y seeders.**
  - `AutorFactory`, `LibroFactory`, `CategoriaLibroFactory`, `ColeccionLibroFactory`, `EjemplarFactory`.
  - `CatalogoSeeder`.

- [x] **F4-T3 — Requests.**
  - `GuardarAutorRequest`, `ActualizarAutorRequest`, `ListarAutoresRequest`.
  - Equivalentes para libros, categorías, colecciones y ejemplares.

- [x] **F4-T4 — Controladores.**
  - `AutorController`, `LibroController`, `CategoriaLibroController`, `ColeccionLibroController`, `EjemplarController`, `CatalogoController`.
  - Métodos `listar/crear/guardar/mostrar/editar/actualizar/eliminar`.

- [x] **F4-T5 — Servicios y caché.**
  - `ServicioLibros` (disponibilidad derivada, caché).
  - Claves `catalogo.libros`, `catalogo.autores`, `catalogo.categorias`, `catalogo.colecciones`.

- [x] **F4-T6 — Rutas.**
  - `/catalogo`, `/libros`, `/autores`, `/categorias-libro`, `/colecciones-libro`, `/ejemplares`.
  - Nombres `libros.listar`, etc.

- [x] **F4-T7 — Vistas.**
  - `catalogo/`, `libros/`, `autores/`, `categorias-libro/`, `colecciones-libro/`, `ejemplares/`.
  - Archivos `listar/crear/editar/mostrar`.
  - Actualizar sidebar y breadcrumbs.

- [x] **F4-T8 — Tests y E2E.**
  - `AutorTest`, `LibroTest`, `CategoriaLibroTest`, `ColeccionLibroTest`, `EjemplarTest`, `CatalogoTest`.
  - E2E de catálogo y disponibilidad.

### F5 — Donaciones (5 tareas) — ✅ cerrada 2026-11-30, G5 con reserva PostgreSQL

> Commits: `b0ec014` (modelos), `6a25225` (controladores/requests/servicio), `e4fe739` (rutas/vistas/navegación), `2951d55` (tests). `Donante`, `Donacion`, `ServicioDonaciones`; rutas `/donantes`, `/donaciones`; `PhysicalInventory` eliminado; 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones); guard 1.776 (−621). **Reserva:** PostgreSQL 17.12 sigue pendiente.

- [x] **F5-T1 — Modelos `Donante` y `Donacion`.**
  - `tipo_donante`, `tipo_donacion`, `estado`, `monto`, `moneda`.
  - Relaciones `donante()`, `registradoPor()`, `decididoPor()`.

- [x] **F5-T2 — `ServicioDonaciones`.**
  - Flujo `RECIBIDA → ACEPTADA/RECHAZADA`.
  - Checks y transacciones.

- [x] **F5-T3 — Requests y controladores.**
  - `GuardarDonanteRequest`, `ActualizarDonanteRequest`, `GuardarDonacionRequest`, `DecidirDonacionRequest`.
  - `DonanteController`, `DonacionController`.

- [x] **F5-T4 — Rutas y vistas.**
  - `/donantes`, `/donaciones`, acciones `decidir`.
  - Vistas `donantes/`, `donaciones/`.

- [x] **F5-T5 — Tests y E2E.**
  - `DonanteTest`, `DonacionTest`, `CU14Test`.

### F6 — Lecturas e inspecciones (6 tareas) — ✅ cerrada 2026-11-30, G6 con reserva PostgreSQL

> Commits: `30ffb8b` (modelos), `8bab484` (controladores/requests/servicios), `dcfb00f` (rutas/vistas/navegación), `ac5c76c` (variables de formulario), `409c57d` (tests). `Lectura`, `Inspeccion`, `ServicioLecturas`, `ServicioInspecciones`; `Circulation`→`Circulacion`; rutas `/lecturas`, `/inspecciones`; 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones); guard 1.143 (−633). **Reserva:** PostgreSQL 17.12 sigue pendiente.

- [x] **F6-T1 — Modelos `Lectura` e `Inspeccion`.**
  - `lector_id`, `ejemplar_id`, `registrado_por_id`, `iniciada_en`, `finalizada_en`.
  - `inspeccionado_por_id`, `resultado`, `corrige_inspeccion_id`.

- [x] **F6-T2 — `ServicioLecturas` y `ServicioInspecciones`.**
  - Locks, transacciones, reglas RN-01…RN-07.
  - Finalización obligatoria con inspección.

- [x] **F6-T3 — Requests y controladores.**
  - `GuardarLecturaRequest`, `FinalizarLecturaRequest`, `CorregirInspeccionRequest`.
  - `LecturaController`, `InspeccionController`.

- [x] **F6-T4 — Rutas y vistas.**
  - `/lecturas`, `/inspecciones`.
  - Vistas `lecturas/`, `inspecciones/`.

- [x] **F6-T5 — Vistas SQL y disponibilidad.**
  - `v_estado_ejemplar`, `v_inspecciones_validas`.
  - Scopes y tests de disponibilidad.

- [x] **F6-T6 — Tests y E2E.**
  - `LecturaTest`, `InspeccionTest`, `ReadingServiceTest` → `ServicioLecturasTest`.

### F7 — Incidencias, reglas y sanciones (8 tareas) — ✅ cerrada 2026-11-30, G7 con reserva PostgreSQL

> Commits: `87255c1` (modelos), `6f859cc` (controladores/requests/servicio), `49bcbb7` (rutas/vistas/navegación), `8972002` (tests). `Incidencia`, `ReglaSancion`, `Sancion`, `ServicioSanciones`, `ExpirarSanciones`; `Sanctions`→`Sanciones`; rutas `/incidencias`, `/reglas-sancion`, `/sanciones`; 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones); guard 265 (−878). **Reserva:** PostgreSQL 17.12 sigue pendiente.

- [x] **F7-T1 — Modelos `Incidencia`, `ReglaSancion`, `Sancion`.**
  - Snapshots en español.
  - Relaciones y constantes.

- [x] **F7-T2 — `ServicioSanciones`.**
  - Aplicar, cerrar, expirar; permisos efectivos.
  - `permisosEfectivos()` usa la vista `v_restricciones_activas`.

- [x] **F7-T3 — Comando `sanciones:expirar`.**
  - `ExpirarSanciones`.
  - Programación diaria.

- [x] **F7-T4 — Requests y controladores.**
  - `GuardarIncidenciaRequest`, `DescartarIncidenciaRequest`, `GuardarReglaSancionRequest`, `ActualizarReglaSancionRequest`, `AplicarSancionRequest`, `CerrarSancionRequest`.
  - `IncidenciaController`, `ReglaSancionController`, `SancionController`.

- [x] **F7-T5 — Rutas y vistas.**
  - `/incidencias`, `/reglas-sancion`, `/sanciones`.
  - Vistas correspondientes.

- [x] **F7-T6 — Restricciones y permisos.**
  - `regla_sancion_permiso`, `sancion_permiso`.
  - Actualizar `Permiso::PERMISOS_LECTOR` y middleware.

- [x] **F7-T7 — Historial y auditoría.**
  - `ServicioHistorial` con `Incidencia`, `ReglaSancion`, `Sancion`.
  - Activity log con FQCN españoles.

- [x] **F7-T8 — Tests y E2E.**
  - `IncidenciaTest`, `ReglaSancionTest`, `SancionTest`, `ServicioSancionesTest`.
  - E2E de sanción y restricción de lectura.

### F8 — Reportes, historial y lector (5 tareas) — ✅ cerrada 2026-11-30, G8 con reserva PostgreSQL

> Commits: `e21337d` (servicios/controladores), `fae66a1` (rutas/vistas/navegación), `00fb13b` (historial/lector/exportaciones), `d4c1a90` (tests). `ServicioHistorial`, `EntradaHistorial`, `ServicioEstadoLector`, `EstadoLector`, `ArchivoReporte`, `ReporteController`, `HistorialController`, `MiEstadoController`, `EstadoLectorController`; rutas `/reportes`, `/historial`, `/mi-estado`, `/lectores/{usuario}/estado`; 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones); guard 86 (solo falsos positivos `roles` y `Illuminate\Foundation\Auth\User`). **Reserva:** PostgreSQL 17.12 sigue pendiente.

- [x] **F8-T1 — Controladores.**
  - `ReporteController`, `HistorialController`, `MiEstadoController`, `EstadoLectorController`.

- [x] **F8-T2 — Servicios.**
  - `ServicioHistorial`, `EntradaHistorial`, `ServicioEstadoLector`, `EstadoLector`.
  - `GeneradorReportes`, `FormateadorReporte`, `FormateadorPdf`, `FormateadorExcel`, `ArchivoReporte`.

- [x] **F8-T3 — Rutas y vistas.**
  - `/reportes`, `/historial`, `/mi-estado`, `/lectores/estado`.
  - Vistas `reportes/`, `historial/`, `mi-estado/`, `lectores/`.

- [x] **F8-T4 — Exportaciones.**
  - PDF/Excel con nombres de archivo en español.
  - Tests de exportación.

- [x] **F8-T5 — Tests y E2E.**
  - `ReporteTest`, `HistorialTest`, `MiEstadoTest`.

### F9 — Cierre (6 tareas) — ✅ cerrada 2026-12-01; tag `es-v1`

> Commits: `5d03e35` (guard en `composer test`), `d687e53` (documentación y diagrama), `78ed9a8` (esquema final en español), `6d3875f` (E2E), `f94e1e2` (guard sobre E2E). Guard **0**; `composer test` 520 tests, 485 pasan, 35 omitidos, 0 fallos (2.002 aserciones) en SQLite; E2E **26/26** (21 CU + CU-A01 + reglas); build Vite; 108 rutas; SQLite 30 tablas + 19 permisos. **PostgreSQL 17.12 verificado (2026-12-01):** 520/520, 2.078 aserciones, 26/26 E2E, 30 tablas + 3 vistas, 16 CHECK/33 FK/30 PK/13 UNIQUE, `pg_dump` 17.12 regenerado.

- [x] **F9-T1 — Auditoría de identificadores.**
  - `git grep` de términos ingleses en `app/`, `routes/`, `resources/views/`, `database/`, `tests/`.
  - Revisar allowlist.
  - Corregir residuales.

- [x] **F9-T2 — Guard definitivo.**
  - `php artisan idioma:verificar` en CI/`composer test`.
  - Reporte de deuda permitida.

- [x] **F9-T3 — Documentación.**
  - ADR-0004, `AGENTS.md`, `docs/rewrite/03`, `00`, `README`, `DOCUMENTACION_ARQUITECTURA`.
  - `docs/refactor-espanol/GLOSARIO.md` final.
  - `schema-final.sql` en español.

- [x] **F9-T4 — Diagramas.**
  - Regenerar ER lógico y diagrama de BD en español.
  - Mantener el diagrama de clases v4.7 (ya está en español).
  - Actualizar fuentes `.drawio`/`.xml` en `docs/rewrite/normativa/fuente-diagramas/`.

- [x] **F9-T5 — Verificación integral.**
  - `php artisan migrate:fresh --seed` en PostgreSQL 17.12.
  - `php artisan test` (520+ tests).
  - `npm run build`.
  - Playwright de los 26 tests E2E.
  - `php artisan route:list` (108 rutas totales: 101 de dominio en español + rutas de Auth en inglés).
  - `php artisan view:cache`, `config:cache`, `optimize:clear`.
  - `\d+` de las 21 tablas y 3 vistas.

- [x] **F9-T6 — Cierre y tag.**
  - Informe final.
  - Tag `es-v1`.
  - Reporte al dueño con SHA, conteos y deudas.

---

## 7. Estrategia de base de datos (línea base nueva)

### 7.1 Por qué línea base nueva

La data es descartable y no hay producción. Reescribir las migraciones elimina el híbrido actual (migraciones inglesas + renombres), deja un historial limpio y permite que un `migrate:fresh` produzca directamente el esquema español. No se necesitan migraciones de renombre, backfills ni compatibilidad con datos viejos.

### 7.2 Qué se conserva de Laravel

- Migraciones de `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `migrations`, `activity_log`.
- Columnas `id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, `remember_token`, `email_verified_at`.
- Nombres de constraints/indexes generados por Laravel cuando no sean de dominio.

### 7.3 Orden de migraciones

1. Framework: cache, jobs, sessions, password reset, activity log.
2. Identidad/RBAC: `usuarios`, `roles`, `permisos`, `rol_permiso`.
3. Catálogo: `autores`, `autor_libro`, `categorias_libro`, `libro_categoria`, `colecciones_libro`, `libro_coleccion`, `libros`, `ejemplares`.
4. Donaciones: `donantes`, `donaciones`.
5. Lecturas: `lecturas`, `inspecciones`.
6. Sanciones: `incidencias`, `reglas_sancion`, `regla_sancion_permiso`, `sanciones`, `sancion_permiso`.
7. Vistas: `v_estado_ejemplar`, `v_inspecciones_validas`, `v_restricciones_activas`.
8. Índices, checks y constraints de integridad.

### 7.4 Compatibilidad PostgreSQL / SQLite

- PostgreSQL 17.12 es el motor de desarrollo y verificación.
- SQLite `:memory:` es el motor de tests.
- Los `CHECK` se declaran en migraciones con `DB::statement` y guarda de driver, o con validación equivalente en Form Request + tests.
- Las vistas SQL se crean con `DB::getDriverName() === 'pgsql'`; en SQLite se usa un scope/consulta Eloquent equivalente.
- Los índices únicos parciales se declaran solo en PostgreSQL; en SQLite se validan por servicio + tests.
- `migrate:fresh --seed` debe pasar en ambos.

### 7.5 Datos y seeders

- No hay backfill.
- `DatabaseSeeder` se conserva por convención de Laravel; su contenido y los seeders de dominio se renombran.
- Roles fijos: `lector`, `bibliotecario`, `director`.
- 19 permisos con códigos españoles.
- `E2eSeeder`/`SeederE2E` para Playwright.
- No se siembran datos de producción.

### 7.6 Activity log

- La tabla `activity_log` se conserva en inglés (paquete `spatie/laravel-activitylog`).
- `subject_type` y `causer_type` guardarán FQCN españoles (`App\Models\Lectura`, `App\Models\Usuario`).
- `HistoryService`/`ServicioHistorial` debe mapear los `class_basename()` españoles.
- Al ser data fresca, no hay filas viejas que migrar.
- Si en el futuro se conserva data, se necesitará un mapa de FQCN; hoy no.

---

## 8. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Rama roja durante F1 (BD + modelos) | Alto | Rama dedicada; no mergear hasta G1; commits atómicos; suite completa |
| Nombres de rutas/vistas en strings | Alto | Glosario + `git grep` + `route:list` + tests; traducir por módulo |
| `activity_log.subject_type` con FQCN | Medio | Data fresca; actualizar `ServicioHistorial` y tests; no backfill |
| Códigos de permiso como datos | Alto | Traducir en F3 con seeders y grep de los 19 códigos; IDs nuevos |
| PostgreSQL vs SQLite | Medio | Guardas de driver; tests en ambos; verificación en clementine |
| Breeze/Auth en inglés | Bajo | Allowlist documentada; no tocar el scaffold |
| 63 migraciones históricas | Medio | Se eliminan y se reemplazan; no hay datos que preservar |
| Conflictos con la PR #4 | Medio | Base `6d58d06`; congelar; rebasar si la PR se mergea |
| Churn de Git / blame | Bajo | `git mv`; commits por módulo; tag de rollback; `git log --follow` |
| Falsos amigos (`BookCopy`, `Fine`, `Loan`) | Medio | Glosario aprobado antes de codificar |
| Acentos/ñ en identificadores | Bajo | ASCII en identificadores; ortografía solo en valores visibles |
| Pérdida de cobertura de tests | Alto | No borrar tests; renombrarlos y mantener aserciones |

---

## 9. Verificación y definición de terminado

### 9.1 Por tarea

- `php -l` de los archivos tocados.
- Tests del módulo verdes.
- `git grep` del término viejo sin resultados en el módulo.
- Informe con archivos, comandos, resultado y SHA.

### 9.2 Por fase (gate)

- Suite completa: `php artisan test --compact` (0 fallos).
- `php artisan route:list` sin rutas de dominio en inglés.
- `php artisan migrate:fresh --seed` en PostgreSQL y SQLite.
- `npm run build`.
- Playwright del módulo.
- `php artisan idioma:verificar` (cuando exista).

### 9.3 Cierre global

- 21 tablas + 3 vistas en español.
- 19 permisos en español.
- 101 nombres de ruta de dominio en español (Auth exceptuado).
- 92 vistas en carpetas/archivos españoles (Breeze exceptuado).
- 520+ tests verdes.
- 26/26 tests E2E (21 CU + CU-A01 + reglas).
- Diagramas ER/DB en español.
- `AGENTS.md` y `docs/rewrite` sin la regla de inglés.
- Guard de idioma en CI.
- Tag `es-v1`.

---

## 10. Esfuerzo y cronograma

| Fase | Jornadas estimadas |
|---|---|
| F0 | 2–3 |
| F1 | 6–8 |
| F2 | 2–3 |
| F3 | 3–4 |
| F4 | 4–5 |
| F5 | 2–3 |
| F6 | 3–4 |
| F7 | 4–5 |
| F8 | 2–3 |
| F9 | 3–4 |
| **Total** | **31–42 jornadas efectivas** |

Con ejecución por agentes y revisión diaria: **6–8 semanas de calendario**. Si se limita a base de datos + identificadores (sin rutas/vistas/namespaces), baja a **15–20 jornadas**; pero la regla aprobada incluye rutas, vistas y tests.

La fase F1 es la de mayor riesgo y la que define el ritmo. Si F1 cierra verde, el resto es mecánico y verificable.

---

## 11. Entregables

1. `docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md` (este documento).
2. `docs/refactor-espanol/GLOSARIO.md` (F0-T4).
3. `docs/rewrite/adr/0004-idioma-espanol.md` (F0-T2).
4. `AGENTS.md`, `docs/rewrite/03`, `docs/rewrite/00`, `README.md` actualizados.
5. Nueva línea base de migraciones, modelos, factories y seeders.
6. 15 modelos, 31 controladores, 42 requests, 15 servicios, 101 rutas y 92 vistas en español.
7. 19 permisos en español.
8. Tests renombrados y verdes.
9. Diagramas ER lógico y BD en español.
10. `scripts/verificar-idioma.php` o comando `idioma:verificar`.
11. `schema-final.sql` en español.
12. Informes por tarea y informe final.
13. Tag `es-v1`.

---

## 12. Decisiones pendientes de confirmar en F0

Estas decisiones se proponen; el dueño las aprueba antes de F1.

1. **Métodos CRUD y nombres de ruta en español total.**
   - Propuesta: `listar/crear/guardar/mostrar/editar/actualizar/eliminar`, rutas `autores.listar`, etc.
   - Alternativa: conservar `index/store/show/...` como convención de Laravel y traducir solo el dominio de la URL.
   - Recomendación: español total, porque la regla incluye métodos y rutas.

2. **Subdirectorios de dominio.**
   - Propuesta: traducir `Catalog` → `Catalogo`, `Circulation` → `Circulacion`, `Donations` → `Donaciones`, `Sanctions` → `Sanciones`, `Reports` → `Reportes`, `Readers` → `Lectores`, `PhysicalInventory` → `InventarioFisico`; conservar `Auth`.
   - Alternativa: conservar todos los subdirectorios en inglés como estructura de framework.
   - Recomendación: traducir los de dominio; conservar los de capa (`Models`, `Http`, `Services`, `View`, `Exceptions`, `Console`).

3. **Auth/Breeze.**
   - Propuesta: conservar `app/Http/Controllers/Auth/*`, requests de Auth, componentes Breeze y rutas `login/register/password/verification` en inglés.
   - Alternativa: traducir también el scaffold.
   - Recomendación: conservar; es código de terceros y el coste/riesgo no aporta.

4. **Vistas CRUD.**
   - Propuesta: `listar.blade.php`, `crear.blade.php`, `editar.blade.php`, `mostrar.blade.php`.
   - Alternativa: conservar `index/create/edit/show` como convención.
   - Recomendación: español total, por coherencia con la regla.

5. **`App\Models`, `App\Services`, `App\Http\Controllers` como namespaces.**
   - Propuesta: conservarlos (estructura de framework); traducir solo los nombres de clase y los subdirectorios de dominio.
   - Alternativa: `App\Modelos`, `App\Servicios`, `App\Http\Controladores`.
   - Recomendación: conservarlos; el usuario ya eligió "framework en inglés".

---

## 13. Anexo A — Checklist de aceptación global

- [x] La rama parte de `6d58d06` (PR #4) y tiene tag `pre-espanol`.
- [x] ADR-0004 aprobado y enlazado desde `AGENTS.md`.
- [x] Glosario completo aprobado.
- [x] 21 tablas y 3 vistas en español.
- [x] 143 columnas de negocio en español; columnas de Laravel intactas.
- [x] 19 permisos en español.
- [x] 15 modelos en español.
- [x] 31 controladores en español.
- [x] 42 Form Requests en español.
- [x] 15 servicios en español.
- [x] 101 nombres de ruta de dominio en español; Auth exceptuado.
- [x] 92 vistas en carpetas/archivos españoles; Breeze exceptuado.
- [x] 520+ tests verdes.
- [x] 26/26 tests E2E (21 CU + CU-A01 + reglas).
- [x] `npm run build` verde.
- [x] `migrate:fresh --seed` en PostgreSQL 17.12 y SQLite.
- [x] `composer idioma` / `php scripts/verificar-idioma.php` verde (0 hallazgos).
- [x] Diagramas ER/DB en español.
- [x] `AGENTS.md` y `docs/rewrite` sin la regla de inglés.
- [x] Informe final y tag `es-v1`.

---

## 14. Anexo B — Comandos de referencia

```bash
# Base
git fetch fork develop
git switch -c refactor/espanol 6d58d06
git tag pre-espanol 6d58d06

# Calidad
php -l app/Models/Libro.php
php artisan test --compact
php artisan test --filter=LibroTest
npm run build

# Base de datos
php artisan migrate:fresh --seed
php artisan migrate:fresh --seed --database=pgsql
php artisan route:list
php artisan view:cache
php artisan config:cache
php artisan optimize:clear

# Auditoría
git grep -nE "book|author|reading|sanction|donor|loan|fine|user|role|permission" -- app routes resources/views database tests
php artisan idioma:verificar

# Git
git status
git diff
git log --oneline -5
git mv app/Models/Book.php app/Models/Libro.php
```

---

## 15. Anexo C — Glosario mínimo de falsos amigos

| Inglés | No usar | Usar |
|---|---|---|
| `BookCopy` | `CopiaLibro` | `Ejemplar` |
| `Fine` | `Multa` | `Sancion` |
| `Loan` | `Prestamo` | `Lectura` (el préstamo circulante ya no existe) |
| `Transaction` | `Transaccion` | `Lectura`/`Inspeccion` según el caso; el legado se retiró |
| `Return` | `Retorno` | `Devolucion`/`Finalizacion` |
| `Reading` | `Lectura` (correcto) | `Lectura` |
| `Inspection` | `Inspeccion` | `Inspeccion` |
| `Sanction` | `Sancion` | `Sancion` |
| `SanctionRule` | `ReglaSancion` | `ReglaSancion` |
| `Donor` | `Donador` | `Donante` |
| `Donation` | `Donativo` | `Donacion` |
| `Book` | `Obra`/`Libro` | `Libro` |
| `User` | `Usuario` | `Usuario` |
| `Role` | `Rol` | `Rol` |
| `Permission` | `Permiso` | `Permiso` |
| `Status` | `Status`/`Estatus` | `Estado` |
| `Type` | `Type` | `Tipo` |
| `Amount` | `Amount` | `Monto` |
| `Currency` | `Currency` | `Moneda` |
| `Snapshot` | `Snapshot` | `Instantanea` |
| `Severity` | `Severidad` | `Gravedad` |
| `Measure` | `Medida` | `Medida` |
| `Duration` | `Duracion` | `Duracion` |
| `Barcode` | `Barcode` | `CodigoBarras` |
| `Publisher` | `Publisher` | `Editorial` |
| `PageCount` | `PageCount` | `NumeroPaginas` |
| `Volume` | `Volume` | `Volumen` |
| `Edition` | `Edition` | `Edicion` |

---

**Fin del plan.** Cualquier cambio de alcance se documenta como ADR nuevo; no se improvisa durante la ejecución.
