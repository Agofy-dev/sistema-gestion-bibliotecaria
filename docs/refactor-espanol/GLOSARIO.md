# Glosario de nombres EN → ES — refactor a español

> **Base:** PR #4, head `6d58d06` (rewrite F0–F7, 21 tablas + 3 vistas, 520 tests).
> **Norma:** [ADR-0004](../rewrite/adr/0004-idioma-espanol.md).
> **Plan:** [PLAN-REFACTOR-ESPANOL.md](PLAN-REFACTOR-ESPANOL.md).
> **Estado:** aplicado en F0–F8; guard de idioma en 0 desde F9. Verificado en SQLite y PostgreSQL 17.12 (2026-12-01).
> **Uso:** este archivo es la fuente única de nombres. Si un término no está aquí, se agrega y se revisa antes de codificarlo.

---

## 0. Reglas rápidas

- Dominio en español; framework/Laravel/Breeze/librerías en inglés.
- Sin tildes ni `ñ` en identificadores: `sancion`, `categoria`, `anio`, `cedula`.
- Tablas en plural; modelos en singular.
- Columnas `snake_case`; clases `StudlyCase`; métodos/variables `camelCase`.
- FK con sufijo `_id`; fechas de dominio con `_en`.
- Se conservan: `id`, `created_at`, `updated_at`, `deleted_at`, `email` (solo Auth), `password`, `remember_token`, `email_verified_at`, tablas de Laravel.
- Los valores de dominio visibles conservan su ortografía (`ACTIVA`, `VIGENTE`, `PERSONA_JURIDICA`, `CON_DAÑOS`).

---

## 1. Tablas y vistas

### 1.1 Tablas

| Actual | Español | Notas |
|---|---|---|
| `users` | `usuarios` | `role_id` → `rol_id`; `email`/`password` se conservan |
| `roles` | `roles` | `name` → `nombre`; valores fijos |
| `permissions` | `permisos` | `name` → `codigo`; 19 códigos |
| `role_permissions` | `rol_permiso` | `role_id` → `rol_id`, `permission_id` → `permiso_id` |
| `authors` | `autores` | `name` → `nombre` |
| `author_book` | `autor_libro` | `author_id` → `autor_id`, `book_id` → `libro_id` |
| `book_categories` | `categorias_libro` | `name` → `nombre` |
| `book_category_book` | `libro_categoria` | `book_id` → `libro_id`, `book_category_id` → `categoria_libro_id` |
| `book_collections` | `colecciones_libro` | `name` → `nombre` |
| `book_book_collection` | `libro_coleccion` | `book_id` → `libro_id`, `book_collection_id` → `coleccion_libro_id` |
| `books` | `libros` | `title` → `titulo`; `isbn` se conserva |
| `book_copies` | `ejemplares` | `book_id` → `libro_id`; `barcode` → `codigo_barras` |
| `donors` | `donantes` | `donor_type` → `tipo_donante`; `email` → `correo` |
| `donations` | `donaciones` | `donor_id` → `donante_id`; `donation_type` → `tipo_donacion` |
| `readings` | `lecturas` | `reader_user_id` → `lector_id`; `book_copy_id` → `ejemplar_id` |
| `inspections` | `inspecciones` | `reading_id` → `lectura_id`; `result` → `resultado` |
| `incidents` | `incidencias` | `reader_user_id` → `lector_id`; `reading_id` → `lectura_id` |
| `sanction_rules` | `reglas_sancion` | `conduct` → `conducta`; `severity` → `gravedad` |
| `sanction_rule_permissions` | `regla_sancion_permiso` | `sanction_rule_id` → `regla_sancion_id` |
| `sanctions` | `sanciones` | `incident_id` → `incidencia_id`; `sanction_rule_id` → `regla_sancion_id` |
| `sanction_permissions` | `sancion_permiso` | `sanction_id` → `sancion_id` |

### 1.2 Vistas

| Actual | Español |
|---|---|
| `v_book_copy_status` | `v_estado_ejemplar` |
| `v_valid_inspections` | `v_inspecciones_validas` |
| `v_active_restrictions` | `v_restricciones_activas` |

### 1.3 Tablas de framework (se conservan)

`migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `activity_log`.

---

## 2. Columnas por tabla

> Las columnas marcadas **conservar** son contratos de Laravel, Breeze o del paquete de auditoría. No se traducen.

### 2.1 `usuarios` (`users`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `first_name` | `primer_nombre` | |
| `middle_name` | `segundo_nombre` | nullable |
| `first_surname` | `primer_apellido` | |
| `second_surname` | `segundo_apellido` | nullable |
| `identification_number` | `cedula` | único |
| `phone` | `telefono` | nullable, opcional (ADR-0005) |
| `email` | `email` | Auth, conservar |
| `email_verified_at` | `email_verified_at` | Auth, conservar |
| `password` | `password` | Auth, conservar |
| `remember_token` | `remember_token` | Auth, conservar |
| `role_id` | `rol_id` | FK `roles.id` |
| `status` | `estado` | `ACTIVA`/`DESHABILITADA` |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | soft delete |

### 2.2 `roles`

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `name` | `nombre` | `lector`/`bibliotecario`/`director` |
| `description` | `descripcion` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.3 `permisos` (`permissions`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `name` | `codigo` | 19 códigos (ver §5) |
| `description` | `descripcion` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.4 `rol_permiso` (`role_permissions`)

| Actual | Español | Nota |
|---|---|---|
| `role_id` | `rol_id` | PK compuesta |
| `permission_id` | `permiso_id` | PK compuesta |

### 2.5 `autores` (`authors`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `name` | `nombre` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.6 `autor_libro` (`author_book`)

| Actual | Español | Nota |
|---|---|---|
| `book_id` | `libro_id` | PK compuesta |
| `author_id` | `autor_id` | PK compuesta |

### 2.7 `categorias_libro` (`book_categories`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `name` | `nombre` | único |
| `description` | `descripcion` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.8 `libro_categoria` (`book_category_book`)

| Actual | Español | Nota |
|---|---|---|
| `book_id` | `libro_id` | PK compuesta |
| `book_category_id` | `categoria_libro_id` | PK compuesta |

### 2.9 `colecciones_libro` (`book_collections`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `name` | `nombre` | único |
| `description` | `descripcion` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.10 `libro_coleccion` (`book_book_collection`)

| Actual | Español | Nota |
|---|---|---|
| `book_id` | `libro_id` | PK compuesta |
| `book_collection_id` | `coleccion_libro_id` | PK compuesta |

### 2.11 `libros` (`books`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `title` | `titulo` | |
| `isbn` | `isbn` | acrónimo, se conserva |
| `observations` | `observaciones` | |
| `imagen_portada` | `imagen_portada` | ya está en español |
| `edition` | `edicion` | |
| `publication_city` | `ciudad_publicacion` | |
| `publisher` | `editorial` | |
| `publication_year` | `anio_publicacion` | |
| `page_count` | `numero_paginas` | |
| `volume` | `volumen` | |
| `dewey_cutter` | `codigo_dewey_cutter` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.12 `ejemplares` (`book_copies`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `book_id` | `libro_id` | FK `libros.id` |
| `barcode` | `codigo_barras` | único |
| `is_restricted` | `es_restringido` | booleano |
| `operational_status` | `estado_operativo` | `ACTIVO`/`PERDIDO`/`DE_BAJA` |
| `donation_id` | `donacion_id` | FK nullable `donaciones.id` |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.13 `donantes` (`donors`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `name` | `nombre` | |
| `donor_type` | `tipo_donante` | `PERSONA_NATURAL`/`PERSONA_JURIDICA` |
| `phone` | `telefono` | nullable |
| `email` | `correo` | dominio, no Auth |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |
| `deleted_at` | `deleted_at` | conservar |

### 2.14 `donaciones` (`donations`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `donor_id` | `donante_id` | FK `donantes.id` |
| `registered_by_user_id` | `registrado_por_id` | FK `usuarios.id` |
| `donation_type` | `tipo_donacion` | `BIBLIOGRAFICA`/`ARTICULOS`/`MONETARIA` |
| `received_at` | `recibida_en` | |
| `description` | `descripcion` | |
| `observations` | `observaciones` | |
| `amount` | `monto` | nullable; CHECK monetario |
| `currency` | `moneda` | `BOLIVARES`/`DOLARES`/`EUROS` |
| `status` | `estado` | `RECIBIDA`/`ACEPTADA`/`RECHAZADA` |
| `decided_by_user_id` | `decidido_por_id` | FK nullable `usuarios.id` |
| `decided_at` | `decidida_en` | |
| `decision_observations` | `observaciones_decision` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.15 `lecturas` (`readings`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `reader_user_id` | `lector_id` | FK `usuarios.id` |
| `book_copy_id` | `ejemplar_id` | FK `ejemplares.id` |
| `registered_by_user_id` | `registrado_por_id` | FK `usuarios.id` |
| `started_at` | `iniciada_en` | |
| `finalized_at` | `finalizada_en` | nullable |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.16 `inspecciones` (`inspections`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `reading_id` | `lectura_id` | FK `lecturas.id` |
| `inspected_by_user_id` | `inspeccionado_por_id` | FK `usuarios.id` |
| `inspected_at` | `inspeccionada_en` | |
| `result` | `resultado` | `BUENAS_CONDICIONES`/`CON_DAÑOS` |
| `observations` | `observaciones` | |
| `corrects_inspection_id` | `corrige_inspeccion_id` | FK única nullable `inspecciones.id` |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.17 `incidencias` (`incidents`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `reader_user_id` | `lector_id` | FK `usuarios.id` |
| `registered_by_user_id` | `registrado_por_id` | FK `usuarios.id` |
| `occurred_at` | `ocurrida_en` | |
| `description` | `descripcion` | |
| `observations` | `observaciones` | |
| `reading_id` | `lectura_id` | FK nullable `lecturas.id` |
| `book_copy_id` | `ejemplar_id` | FK nullable `ejemplares.id` |
| `status` | `estado` | `PENDIENTE`/`SANCIONADA`/`SIN_SANCION` |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.18 `reglas_sancion` (`sanction_rules`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `conduct` | `conducta` | |
| `severity` | `gravedad` | `BAJO`/`MEDIO`/`ALTO` |
| `measure_type` | `tipo_medida` | `AMONESTACION`/`SUSPENSION_TEMPORAL`/`REPOSICION_EJEMPLAR`/`BLOQUEO_DEFINITIVO` |
| `duration_days` | `dias_duracion` | nullable; CHECK |
| `is_active` | `activa` | booleano |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.19 `regla_sancion_permiso` (`sanction_rule_permissions`)

| Actual | Español | Nota |
|---|---|---|
| `sanction_rule_id` | `regla_sancion_id` | PK compuesta |
| `permission_id` | `permiso_id` | PK compuesta |

### 2.20 `sanciones` (`sanctions`)

| Actual | Español | Nota |
|---|---|---|
| `id` | `id` | conservar |
| `incident_id` | `incidencia_id` | FK `incidencias.id` |
| `sanction_rule_id` | `regla_sancion_id` | FK `reglas_sancion.id` |
| `decided_by_user_id` | `decidido_por_id` | FK `usuarios.id` |
| `applied_at` | `aplicada_en` | |
| `status` | `estado` | `VIGENTE`/`LEVANTADA`/`CUMPLIDA` |
| `expires_at` | `vence_en` | nullable |
| `closed_at` | `cerrada_en` | nullable |
| `closed_by_user_id` | `cerrado_por_id` | FK nullable `usuarios.id` |
| `conduct_snapshot` | `conducta_instantanea` | |
| `severity_snapshot` | `gravedad_instantanea` | |
| `measure_snapshot` | `medida_instantanea` | |
| `duration_days_snapshot` | `dias_duracion_instantanea` | |
| `created_at` | `created_at` | conservar |
| `updated_at` | `updated_at` | conservar |

### 2.21 `sancion_permiso` (`sanction_permissions`)

| Actual | Español | Nota |
|---|---|---|
| `sanction_id` | `sancion_id` | PK compuesta |
| `permission_id` | `permiso_id` | PK compuesta |

---

## 3. Modelos y clases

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

### 3.1 Servicios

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
| `ReportFile` | `ArchivoReporte` |
| `GeneradorReportes` | se conserva |
| `FormateadorReporte` | se conserva |
| `FormateadorPdf` | se conserva |
| `FormateadorExcel` | se conserva |

### 3.2 Middleware, excepciones y comandos

| Actual | Español |
|---|---|
| `AdminMiddleware` | `MiddlewareAdministrador` |
| `SuperAdminMiddleware` | `MiddlewareSuperAdministrador` |
| `CheckPermission` | `VerificarPermiso` |
| `PermissionMiddleware` | `MiddlewarePermiso` |
| `SecurityHeaders` | `CabecerasSeguridad` |
| `BusinessRuleException` | `ExcepcionReglaNegocio` |
| `SanctionsExpire` | `ExpirarSanciones` (`sanciones:expirar`) |

### 3.3 Componentes Blade

| Actual | Español | Origen |
|---|---|---|
| `action-link` | `enlace-accion` | propio |
| `alert` | `alerta` | propio |
| `empty-state` | `estado-vacio` | propio |
| `institutional-brand` | `marca-institucional` | propio |
| `page-header` | `encabezado-pagina` | propio |
| `panel` | `panel` | propio (igual) |
| `reader-status` | `estado-lector` | propio |
| `status-badge` | `etiqueta-estado` | propio |
| `application-logo` | se conserva | Breeze |
| `auth-session-status` | se conserva | Breeze |
| `danger-button` | se conserva | Breeze |
| `dropdown` | se conserva | Breeze |
| `dropdown-link` | se conserva | Breeze |
| `input-error` | se conserva | Breeze |
| `input-label` | se conserva | Breeze |
| `modal` | se conserva | Breeze |
| `nav-link` | se conserva | Breeze |
| `primary-button` | se conserva | Breeze |
| `responsive-nav-link` | se conserva | Breeze |
| `secondary-button` | se conserva | Breeze |
| `text-input` | se conserva | Breeze |

---

## 4. Controladores

| Actual | Español |
|---|---|
| `AuthorController` | `AutorController` |
| `BookCategoryController` | `CategoriaLibroController` |
| `BookCollectionController` | `ColeccionLibroController` |
| `BookController` | `LibroController` |
| `CatalogController` | `CatalogoController` |
| `InspectionController` | `InspeccionController` |
| `ReadingController` | `LecturaController` |
| `DonationController` | `DonacionController` |
| `BookCopyController` | `EjemplarController` |
| `DonorController` | `DonanteController` |
| `MyStatusController` | `MiEstadoController` |
| `ReaderStatusController` | `EstadoLectorController` |
| `HistoryController` | `HistorialController` |
| `ReportController` | `ReporteController` |
| `IncidentController` | `IncidenciaController` |
| `SanctionController` | `SancionController` |
| `SanctionRuleController` | `ReglaSancionController` |
| `PermissionController` | `PermisoController` |
| `ProfileController` | `PerfilController` |
| `RoleController` | `RolController` |
| `UserController` | `UsuarioController` |
| `Controller` (base) | se conserva |
| Auth: `AuthenticatedSessionController`, `ConfirmablePasswordController`, `EmailVerificationNotificationController`, `EmailVerificationPromptController`, `NewPasswordController`, `PasswordController`, `PasswordResetLinkController`, `RegisteredUserController`, `VerifyEmailController` | se conservan (Breeze) |

### 4.1 Métodos de controlador

| Actual | Español |
|---|---|
| `index` | `listar` |
| `create` | `crear` |
| `store` | `guardar` (excepción: `sanctions.store` → `aplicar`) |
| `show` | `mostrar` |
| `edit` | `editar` |
| `update` | `actualizar` |
| `destroy` | `eliminar` |
| `finalize` | `finalizar` |
| `decide` | `decidir` |
| `close` | `cerrar` |
| `correct` | `corregir` |
| `dismiss` | `descartar` |
| `export` | `exportar` |
| `__construct` / `__invoke` | se conservan |

---

## 5. Form Requests (42)

| Actual | Español |
|---|---|
| `Auth/LoginRequest` | se conserva (Breeze) |
| `Catalog/IndexAuthorRequest` | `ListarAutoresRequest` |
| `Catalog/StoreAuthorRequest` | `GuardarAutorRequest` |
| `Catalog/UpdateAuthorRequest` | `ActualizarAutorRequest` |
| `Catalog/IndexBookCategoryRequest` | `ListarCategoriasLibroRequest` |
| `Catalog/StoreBookCategoryRequest` | `GuardarCategoriaLibroRequest` |
| `Catalog/UpdateBookCategoryRequest` | `ActualizarCategoriaLibroRequest` |
| `Catalog/IndexBookCollectionRequest` | `ListarColeccionesLibroRequest` |
| `Catalog/StoreBookCollectionRequest` | `GuardarColeccionLibroRequest` |
| `Catalog/UpdateBookCollectionRequest` | `ActualizarColeccionLibroRequest` |
| `Catalog/IndexBookRequest` | `ListarLibrosRequest` |
| `Catalog/StoreBookRequest` | `GuardarLibroRequest` |
| `Catalog/UpdateBookRequest` | `ActualizarLibroRequest` |
| `Circulation/IndexReadingRequest` | `ListarLecturasRequest` |
| `Circulation/StoreReadingRequest` | `GuardarLecturaRequest` |
| `Circulation/FinalizeReadingRequest` | `FinalizarLecturaRequest` |
| `Circulation/CorrectInspectionRequest` | `CorregirInspeccionRequest` |
| `Donations/IndexDonationRequest` | `ListarDonacionesRequest` |
| `Donations/StoreDonationRequest` | `GuardarDonacionRequest` |
| `Donations/DecideDonationRequest` | `DecidirDonacionRequest` |
| `PhysicalInventory/IndexBookCopyRequest` | `ListarEjemplaresRequest` |
| `PhysicalInventory/StoreBookCopyRequest` | `GuardarEjemplarRequest` |
| `PhysicalInventory/UpdateBookCopyRequest` | `ActualizarEjemplarRequest` |
| `PhysicalInventory/IndexDonorRequest` | `ListarDonantesRequest` |
| `PhysicalInventory/StoreDonorRequest` | `GuardarDonanteRequest` |
| `PhysicalInventory/UpdateDonorRequest` | `ActualizarDonanteRequest` |
| `ProfileUpdateRequest` | `ActualizarPerfilRequest` |
| `RegisterUserRequest` | `RegistrarUsuarioRequest` |
| `Reports/IndexHistoryRequest` | `ListarHistorialRequest` |
| `Reports/ExportHistoryRequest` | `ExportarHistorialRequest` |
| `Reports/ExportReportRequest` | `ExportarReporteRequest` |
| `Sanctions/IndexIncidentRequest` | `ListarIncidenciasRequest` |
| `Sanctions/StoreIncidentRequest` | `GuardarIncidenciaRequest` |
| `Sanctions/IndexSanctionRuleRequest` | `ListarReglasSancionRequest` |
| `Sanctions/StoreSanctionRuleRequest` | `GuardarReglaSancionRequest` |
| `Sanctions/UpdateSanctionRuleRequest` | `ActualizarReglaSancionRequest` |
| `Sanctions/IndexSanctionRequest` | `ListarSancionesRequest` |
| `Sanctions/StoreSanctionRequest` | `AplicarSancionRequest` |
| `Sanctions/CloseSanctionRequest` | `CerrarSancionRequest` |
| `StoreUserRequest` | `GuardarUsuarioRequest` |
| `UpdateUserRequest` | `ActualizarUsuarioRequest` |
| `UpdateRoleRequest` | `ActualizarRolRequest` |

---

## 6. Constantes

| Actual | Español |
|---|---|
| `STATUS_ACTIVA` | `ESTADO_ACTIVA` |
| `STATUS_DESHABILITADA` | `ESTADO_DESHABILITADA` |
| `STATUS_ACTIVO` | `ESTADO_ACTIVO` |
| `STATUS_PERDIDO` | `ESTADO_PERDIDO` |
| `STATUS_DE_BAJA` | `ESTADO_DE_BAJA` |
| `STATUS_RECIBIDA` | `ESTADO_RECIBIDA` |
| `STATUS_ACEPTADA` | `ESTADO_ACEPTADA` |
| `STATUS_RECHAZADA` | `ESTADO_RECHAZADA` |
| `STATUS_PENDIENTE` | `ESTADO_PENDIENTE` |
| `STATUS_SANCIONADA` | `ESTADO_SANCIONADA` |
| `STATUS_SIN_SANCION` | `ESTADO_SIN_SANCION` |
| `STATUS_VIGENTE` | `ESTADO_VIGENTE` |
| `STATUS_LEVANTADA` | `ESTADO_LEVANTADA` |
| `STATUS_CUMPLIDA` | `ESTADO_CUMPLIDA` |
| `TYPE_PERSONA_NATURAL` | `TIPO_PERSONA_NATURAL` |
| `TYPE_PERSONA_JURIDICA` | `TIPO_PERSONA_JURIDICA` |
| `TYPE_BIBLIOGRAFICA` | `TIPO_BIBLIOGRAFICA` |
| `TYPE_ARTICULOS` | `TIPO_ARTICULOS` |
| `TYPE_MONETARIA` | `TIPO_MONETARIA` |
| `RESULT_BUENAS_CONDICIONES` | `RESULTADO_BUENAS_CONDICIONES` |
| `RESULT_CON_DANOS` | `RESULTADO_CON_DANOS` |
| `SEVERITY_BAJO` | `GRAVEDAD_BAJA` (valor `BAJO`) |
| `SEVERITY_MEDIO` | `GRAVEDAD_MEDIA` (valor `MEDIO`) |
| `SEVERITY_ALTO` | `GRAVEDAD_ALTA` (valor `ALTO`) |
| `MEASURE_AMONESTACION` | `MEDIDA_AMONESTACION` |
| `MEASURE_SUSPENSION_TEMPORAL` | `MEDIDA_SUSPENSION_TEMPORAL` |
| `MEASURE_REPOSICION_EJEMPLAR` | `MEDIDA_REPOSICION_EJEMPLAR` |
| `MEASURE_BLOQUEO_DEFINITIVO` | `MEDIDA_BLOQUEO_DEFINITIVO` |
| `CURRENCY_BOLIVARES` | `MONEDA_BOLIVARES` |
| `CURRENCY_DOLARES` | `MONEDA_DOLARES` |
| `CURRENCY_EUROS` | `MONEDA_EUROS` |
| `LABELS` | `ETIQUETAS` |
| `LECTOR_PERMISSIONS` | `PERMISOS_LECTOR` |
| `PER_PAGE` | `POR_PAGINA` |
| `STATUSES` | `ESTADOS` |
| `SEVERITIES` | `GRAVEDADES` |
| `MEASURES` | `MEDIDAS` |
| `RESULTS` | `RESULTADOS` |
| `CATEGORIA_ACTIVITY` | `CATEGORIA_ACTIVIDAD` |
| `CATEGORIA_DONATIONS` | `CATEGORIA_DONACIONES` |
| `CATEGORIA_INCIDENTS` | `CATEGORIA_INCIDENCIAS` |
| `CATEGORIA_INSPECTIONS` | `CATEGORIA_INSPECCIONES` |
| `CATEGORIA_READINGS` | `CATEGORIA_LECTURAS` |
| `CATEGORIA_SANCTIONS` | `CATEGORIA_SANCIONES` |
| `TIPO_DONATIONS` | `TIPO_DONACIONES` |
| `TIPO_HISTORY` | `TIPO_HISTORIAL` |
| `TIPO_INVENTORY` | `TIPO_INVENTARIO` |
| `TIPO_READINGS` | `TIPO_LECTURAS` |
| `TIPO_SANCTIONS` | `TIPO_SANCIONES` |

---

## 7. Relaciones y métodos

### 7.1 Relaciones Eloquent

| Actual | Español |
|---|---|
| `role()` | `rol()` |
| `roles()` | `roles()` |
| `permissions()` | `permisos()` |
| `reader()` | `lector()` |
| `registeredBy()` | `registradoPor()` |
| `book()` | `libro()` |
| `bookCopy()` | `ejemplar()` |
| `bookCopies()` | `ejemplares()` |
| `author()` | `autor()` |
| `authors()` | `autores()` |
| `category()` | `categoria()` |
| `categories()` | `categorias()` |
| `collection()` | `coleccion()` |
| `collections()` | `colecciones()` |
| `donor()` | `donante()` |
| `donation()` | `donacion()` |
| `donations()` | `donaciones()` |
| `reading()` | `lectura()` |
| `readings()` | `lecturas()` |
| `inspection()` | `inspeccion()` |
| `inspections()` | `inspecciones()` |
| `inspectedBy()` | `inspeccionadoPor()` |
| `corrects()` | `corrige()` |
| `incident()` | `incidencia()` |
| `incidents()` | `incidencias()` |
| `sanctionRule()` | `reglaSancion()` |
| `sanction()` | `sancion()` |
| `sanctions()` | `sanciones()` |
| `decidedBy()` | `decididoPor()` |
| `closedBy()` | `cerradoPor()` |

### 7.2 Métodos de dominio

| Actual | Español |
|---|---|
| `hasRole()` | `tieneRol()` |
| `hasPermission()` | `tienePermiso()` |
| `hasPermissionCode()` | `tieneCodigoPermiso()` |
| `effectivePermissions()` | `permisosEfectivos()` |
| `hasActiveRestriction()` | `tieneRestriccionActiva()` |
| `isActive()` | `estaActiva()` |
| `isRestricted()` | `esRestringido()` |
| `isAvailable()` | `estaDisponible()` |
| `statusLabel()` | `etiquetaEstado()` |
| `typeLabel()` | `etiquetaTipo()` |
| `severityLabel()` | `etiquetaGravedad()` |
| `measureLabel()` | `etiquetaMedida()` |
| `register()` | `registrar()` |
| `finalize()` | `finalizar()` |
| `apply()` | `aplicar()` |
| `close()` | `cerrar()` |
| `expire()` | `expirar()` |
| `decide()` | `decidir()` |
| `dismiss()` | `descartar()` |
| `correct()` | `corregir()` |
| `available()` (scope) | `disponibles()` |
| `active()` (scope) | `activas()` |
| `finalized()` (scope) | `finalizadas()` |

> Los nombres exactos se confirman en la fase del módulo; esta tabla es el objetivo.

---

## 8. Permisos (19)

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

Los IDs se recrean con la nueva línea base. Las etiquetas visibles ya están en español y se conservan.

---

## 9. Rutas

### 9.1 Prefijos

| Actual | Español |
|---|---|
| `/users` | `/usuarios` |
| `/roles` | `/roles` |
| `/permissions` | `/permisos` |
| `/authors` | `/autores` |
| `/books` | `/libros` |
| `/book-categories` | `/categorias-libro` |
| `/book-collections` | `/colecciones-libro` |
| `/book-copies` | `/ejemplares` |
| `/donors` | `/donantes` |
| `/donations` | `/donaciones` |
| `/readings` | `/lecturas` |
| `/inspections` | `/inspecciones` |
| `/incidents` | `/incidencias` |
| `/sanction-rules` | `/reglas-sancion` |
| `/sanctions` | `/sanciones` |
| `/reports` | `/reportes` |
| `/history` | `/historial` |
| `/catalog` | `/catalogo` |
| `/my-status` | `/mi-estado` |
| `/readers/status` | `/lectores/estado` |
| `/dashboard` | `/inicio` |
| `/profile` | `/perfil` |

### 9.2 Acciones

| Actual | Español |
|---|---|
| `.index` | `.listar` |
| `.create` | `.crear` |
| `.store` | `.guardar` (excepción `sanctions.store` → `.aplicar`) |
| `.show` | `.mostrar` |
| `.edit` | `.editar` |
| `.update` | `.actualizar` |
| `.destroy` | `.eliminar` |
| `.finalize` | `.finalizar` |
| `.decide` | `.decidir` |
| `.close` | `.cerrar` |
| `.correct` | `.corregir` |
| `.dismiss` | `.descartar` |
| `.export` | `.exportar` |

### 9.3 Rutas que se conservan (Breeze)

`login`, `logout`, `register`, `password.confirm`, `password.email`, `password.request`, `password.reset`, `password.store`, `password.update`, `verification.notice`, `verification.send`, `verification.verify`.

### 9.4 Ejemplos

| Actual | Español |
|---|---|
| `authors.index` | `autores.listar` |
| `authors.create` | `autores.crear` |
| `authors.store` | `autores.guardar` |
| `authors.show` | `autores.mostrar` |
| `authors.edit` | `autores.editar` |
| `authors.update` | `autores.actualizar` |
| `authors.destroy` | `autores.eliminar` |
| `books.index` | `libros.listar` |
| `book-copies.index` | `ejemplares.listar` |
| `donations.decide` | `donaciones.decidir` |
| `readings.finalize` | `lecturas.finalizar` |
| `inspections.correct` | `inspecciones.corregir` |
| `incidents.dismiss` | `incidencias.descartar` |
| `sanctions.store` | `sanciones.aplicar` |
| `sanctions.close` | `sanciones.cerrar` |
| `reports.export` | `reportes.exportar` |
| `history.index` | `historial.listar` |
| `my-status` | `mi-estado` |
| `readers.status` | `lectores.estado` |
| `dashboard` | `inicio` |
| `profile.edit` | `perfil.editar` |
| `permissions.index` | `permisos.listar` |

---

## 10. Vistas

| Actual | Español |
|---|---|
| `welcome.blade.php` | `bienvenida.blade.php` |
| `dashboard.blade.php` | `inicio.blade.php` |
| `authors/` | `autores/` |
| `books/` | `libros/` |
| `book-categories/` | `categorias-libro/` |
| `book-collections/` | `colecciones-libro/` |
| `book-copies/` | `ejemplares/` |
| `catalog/` | `catalogo/` |
| `donors/` | `donantes/` |
| `donations/` | `donaciones/` |
| `readings/` | `lecturas/` |
| `incidents/` | `incidencias/` |
| `sanction-rules/` | `reglas-sancion/` |
| `sanctions/` | `sanciones/` |
| `reports/` | `reportes/` |
| `history/` | `historial/` |
| `my-status/` | `mi-estado/` |
| `readers/` | `lectores/` |
| `users/` | `usuarios/` |
| `roles/` | `roles/` |
| `permissions/` | `permisos/` |
| `profile/` | `perfil/` |
| `layouts/navigation.blade.php` | `layouts/navegacion.blade.php` |
| `layouts/sidebar.blade.php` | `layouts/barra-lateral.blade.php` |
| `index.blade.php` | `listar.blade.php` |
| `create.blade.php` | `crear.blade.php` |
| `edit.blade.php` | `editar.blade.php` |
| `show.blade.php` | `mostrar.blade.php` |
| `partials/` | `parciales/` |
| `_form.blade.php` | `_formulario.blade.php` |

**Se conservan:** `auth/`, `components/` (Breeze), `layouts/app.blade.php`, `layouts/guest.blade.php`, `vendor/pagination/`.

---

## 11. Allowlist de inglés permitido

Se permite en código, sin marcarlo como deuda:

- PHP: `namespace`, `use`, `class`, `function`, `public`, `private`, `protected`, `static`, `return`, `new`, `array`, `string`, `int`, `bool`, `float`, `null`, `true`, `false`, `void`, `self`, `parent`.
- Laravel: `Model`, `Controller`, `Request`, `Middleware`, `Factory`, `Seeder`, `Test`, `Route`, `Schema`, `Blueprint`, `DB`, `Cache`, `Auth`, `Gate`, `Policy`, `Str`, `Arr`, `Carbon`, `Collection`, `Builder`, `BelongsTo`, `HasMany`, `BelongsToMany`, `SoftDeletes`, `HasFactory`, `timestamps`, `fillable`, `casts`, `table`, `foreignId`, `constrained`, `cascadeOnDelete`, `restrictOnDelete`, `nullOnDelete`.
- Columnas/tablas de framework: `id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, `remember_token`, `email_verified_at`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `password_reset_tokens`, `activity_log`.
- Breeze: `app/Http/Controllers/Auth/*`, `app/Http/Requests/Auth/LoginRequest.php`, componentes Blade de Breeze, rutas de autenticación.
- `config/`, `lang/en/`, `bootstrap/`, `public/`, `vendor/`, `node_modules/`, `.env`.
- Clases de Tailwind, atributos HTML, verbos HTTP, nombres de paquetes Composer/npm.
- `isbn` (acrónimo), `dewey` (nombre propio), `email` en `usuarios` (Auth).

---

## 12. Términos prohibidos (lista negra)

En código nuevo de dominio no deben aparecer como identificadores:

`book`, `books`, `author`, `authors`, `category`, `categories`, `collection`, `collections`, `copy`, `copies`, `reading`, `readings`, `inspection`, `inspections`, `incident`, `incidents`, `sanction`, `sanctions`, `rule`, `donor`, `donors`, `donation`, `donations`, `user`, `users`, `role`, `roles`, `permission`, `permissions`, `loan`, `loans`, `fine`, `fines`, `transaction`, `transactions`, `status`, `type`, `amount`, `currency`, `title`, `name`, `description`, `observations`, `publisher`, `edition`, `volume`, `page_count`, `barcode`, `is_restricted`, `operational_status`, `severity`, `measure`, `duration`, `snapshot`, `started_at`, `finalized_at`, `decided_at`, `closed_at`, `expires_at`, `occurred_at`, `received_at`, `inspected_at`.

> `name`, `email`, `password` se permiten solo en contextos de framework/Auth documentados.

---

## 13. Decisiones abiertas que se ratifican en F0

1. `App\Models`, `App\Http\Controllers`, `App\Http\Requests`, `App\Http\Middleware`, `App\Services`, `App\View\Components`, `App\Exceptions`, `App\Console\Commands` se conservan como nombres de capa; los subdirectorios de dominio se traducen.
2. `Auth`/Breeze se conserva en inglés.
3. Las vistas CRUD se llaman `listar/crear/editar/mostrar` (no `index/create/edit/show`).
4. `welcome.blade.php` → `bienvenida.blade.php`; `dashboard.blade.php` → `inicio.blade.php`.
5. `donantes.email` → `donantes.correo`; `usuarios.email` se conserva por Auth.

---

**Fin del glosario.** Cualquier término nuevo se agrega aquí antes de usarlo.
