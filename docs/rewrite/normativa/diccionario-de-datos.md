# Diccionario de datos objetivo

> Normalización del `Diccionario_de_Datos_Casa_Ramos_Sucre_v1_1.docx` y del
> **Diagrama de BD v1.2**. Es la referencia que usan las migraciones de F1–F5.
>
> Convenciones: `INT` = `BIGINT`/`integer` de Laravel; `TIMESTAMPTZ` = fecha con
> zona; `created_at`/`updated_at` = timestamps de Laravel. Las columnas marcadas
> **PK**, **FK**, **UQ** son claves.

---

## 1. Seguridad y control de acceso

### 1.1 `roles`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | Identificador del rol |
| `name` | VARCHAR(30) | UQ, NOT NULL | `lector`, `bibliotecario`, `director` |
| `description` | VARCHAR(255) | NULL | Descripción funcional |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

### 1.2 `permissions`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | Identificador del permiso |
| `name` | VARCHAR(60) | UQ, NOT NULL | Código técnico (19 fijos) |
| `description` | VARCHAR(255) | NULL | Acción autorizada |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

**Catálogo fijo (19):**

| # | Código | Nivel |
|---|---|---|
| 1 | `consult_catalog` | Lector |
| 2 | `consult_availability` | Lector |
| 3 | `consult_institutional_info` | Lector |
| 4 | `consult_own_status` | Lector |
| 5 | `read_in_room` | Lector |
| 6 | `manage_readings` | Bibliotecario |
| 7 | `manage_returns` | Bibliotecario |
| 8 | `manage_books` | Bibliotecario |
| 9 | `manage_book_copies` | Bibliotecario |
| 10 | `manage_categories` | Bibliotecario |
| 11 | `register_donations` | Bibliotecario |
| 12 | `decide_donations` | Director |
| 13 | `manage_users` | Director |
| 14 | `manage_user_roles` | Director |
| 15 | `manage_role_permissions` | Director |
| 16 | `manage_reports` | Director |
| 17 | `consult_history` | Director |
| 18 | `manage_incidents_sanctions` | Director |
| 19 | `manage_sanction_rules` | Director |

### 1.3 `role_permissions`

| Columna | Tipo | Restricciones |
|---|---|---|
| `role_id` | INT | PK, FK → `roles.id`, NOT NULL |
| `permission_id` | INT | PK, FK → `permissions.id`, NOT NULL |

### 1.4 `users`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `first_name` | VARCHAR(60) | NOT NULL | Primer nombre |
| `middle_name` | VARCHAR(60) | NULL | Segundo nombre |
| `first_surname` | VARCHAR(60) | NOT NULL | Primer apellido |
| `second_surname` | VARCHAR(60) | NULL | Segundo apellido |
| `identification_number` | VARCHAR(20) | UQ, NOT NULL | Cédula |
| `email` | VARCHAR(255) | UQ, NOT NULL | Correo |
| `email_verified_at` | TIMESTAMPTZ | NULL | Estándar Laravel; no se usa |
| `password` | VARCHAR(255) | NOT NULL | Hash |
| `remember_token` | VARCHAR(100) | NULL | Laravel Auth |
| `status` | VARCHAR(15) | NOT NULL | `ACTIVA` / `DESHABILITADA` |
| `role_id` | INT | FK → `roles.id`, NOT NULL | Rol único |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

---

## 2. Catálogo bibliográfico

### 2.1 `authors`

| Columna | Tipo | Restricciones |
|---|---|---|
| `id` | INT | PK |
| `name` | VARCHAR(150) | NOT NULL |
| `created_at` | TIMESTAMPTZ | NULL |
| `updated_at` | TIMESTAMPTZ | NULL |

### 2.2 `book_categories`

| Columna | Tipo | Restricciones |
|---|---|---|
| `id` | INT | PK |
| `name` | VARCHAR(80) | UQ, NOT NULL |
| `description` | VARCHAR(255) | NULL |
| `created_at` | TIMESTAMPTZ | NULL |
| `updated_at` | TIMESTAMPTZ | NULL |

### 2.3 `book_collections`

| Columna | Tipo | Restricciones |
|---|---|---|
| `id` | INT | PK |
| `name` | VARCHAR(120) | UQ, NOT NULL |
| `description` | VARCHAR(255) | NULL |
| `created_at` | TIMESTAMPTZ | NULL |
| `updated_at` | TIMESTAMPTZ | NULL |

### 2.4 `books`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `title` | VARCHAR(255) | NOT NULL | Título |
| `edition` | VARCHAR(60) | NULL | Edición |
| `publication_city` | VARCHAR(100) | NULL | Ciudad |
| `publisher` | VARCHAR(150) | NULL | Editorial |
| `publication_year` | SMALLINT | NULL | Año |
| `page_count` | INT | NULL | Páginas |
| `volume` | VARCHAR(30) | NULL | Tomo/volumen |
| `isbn` | VARCHAR(13) | UQ, NULL | ISBN |
| `observations` | TEXT | NULL | Notas |
| `dewey_cutter` | VARCHAR(40) | NULL | Dewey + Cutter de la **obra** |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

### 2.5 Pivotes de obra

| Tabla | Columnas |
|---|---|
| `author_book` | `book_id` PK/FK → `books.id`; `author_id` PK/FK → `authors.id` |
| `book_category_book` | `book_id` PK/FK → `books.id`; `book_category_id` PK/FK → `book_categories.id` |
| `book_book_collection` | `book_id` PK/FK → `books.id`; `book_collection_id` PK/FK → `book_collections.id` |

Sin `id` ni timestamps. PK compuesta.

### 2.6 `book_copies`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | Ejemplar físico |
| `book_id` | INT | FK → `books.id`, NOT NULL | Obra |
| `is_restricted` | BOOLEAN | NOT NULL | Patrimonial: solo Director |
| `donation_id` | INT | FK → `donations.id`, NULL | Donación de ingreso |
| `operational_status` | VARCHAR(10) | NOT NULL | `ACTIVO` / `PERDIDO` / `DE_BAJA` |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

**No se almacenan**: condición física, disponibilidad, cota, código de barras,
estante ni ubicación. Son datos derivados o eliminados por el RF v1.5.4.

---

## 3. Donaciones

### 3.1 `donors`

| Columna | Tipo | Restricciones |
|---|---|---|
| `id` | INT | PK |
| `donor_type` | VARCHAR(16) | NOT NULL (`PERSONA_NATURAL`, `PERSONA_JURIDICA`) |
| `name` | VARCHAR(200) | NOT NULL |
| `phone` | VARCHAR(30) | NULL |
| `email` | VARCHAR(255) | NULL |
| `created_at` | TIMESTAMPTZ | NULL |
| `updated_at` | TIMESTAMPTZ | NULL |

### 3.2 `donations`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `donor_id` | INT | FK → `donors.id`, NOT NULL | Donante |
| `registered_by_user_id` | INT | FK → `users.id`, NOT NULL | Quien recibe |
| `donation_type` | VARCHAR(14) | NOT NULL | `BIBLIOGRAFICA`, `ARTICULOS`, `MONETARIA` |
| `received_at` | TIMESTAMPTZ | NOT NULL | Recepción |
| `description` | TEXT | NOT NULL | Detalle |
| `observations` | TEXT | NULL | Notas |
| `amount` | NUMERIC(14,2) | NULL | Solo monetaria |
| `currency` | VARCHAR(10) | NULL | `BOLIVARES`, `DOLARES`, `EUROS` |
| `status` | VARCHAR(10) | NOT NULL | `RECIBIDA`, `ACEPTADA`, `RECHAZADA` |
| `decided_by_user_id` | INT | FK → `users.id`, NULL | Director |
| `decided_at` | TIMESTAMPTZ | NULL | Decisión |
| `decision_observations` | TEXT | NULL | Justificación |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

---

## 4. Lectura en sala

### 4.1 `readings`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `reader_user_id` | INT | FK → `users.id`, NOT NULL | Lector |
| `book_copy_id` | INT | FK → `book_copies.id`, NOT NULL | Ejemplar |
| `registered_by_user_id` | INT | FK → `users.id`, NOT NULL | Bibliotecario/Director |
| `started_at` | TIMESTAMPTZ | NOT NULL | Entrega |
| `finalized_at` | TIMESTAMPTZ | NULL | NULL = activa |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

**Restricciones:** `UNIQUE (id, book_copy_id)`; índices únicos parciales por
lector y por ejemplar con `WHERE finalized_at IS NULL`.

**No existe** `due_date`, `return_date`, `reading_desk` ni `code`.

### 4.2 `inspections`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `reading_id` | INT | FK → `readings.id`, NOT NULL | Lectura |
| `inspected_by_user_id` | INT | FK → `users.id`, NOT NULL | Inspector |
| `inspected_at` | TIMESTAMPTZ | NOT NULL | Fecha |
| `result` | VARCHAR(20) | NOT NULL | `BUENAS_CONDICIONES`, `CON_DAÑOS` |
| `observations` | TEXT | NULL | Hallazgos |
| `corrects_inspection_id` | INT | FK → `inspections.id`, UQ, NULL | Original corregida |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

**Restricciones:** `UNIQUE (id, reading_id)` y FK compuesta
`(corrects_inspection_id, reading_id)` → `inspections(id, reading_id)`.

---

## 5. Incidencias y sanciones

### 5.1 `incidents`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `reader_user_id` | INT | FK → `users.id`, NOT NULL | Lector involucrado |
| `registered_by_user_id` | INT | FK → `users.id`, NOT NULL | Director |
| `occurred_at` | TIMESTAMPTZ | NOT NULL | Ocurrencia |
| `description` | TEXT | NOT NULL | Relato |
| `observations` | TEXT | NULL | Notas |
| `reading_id` | INT | FK → `readings.id`, NULL | Lectura vinculada |
| `book_copy_id` | INT | FK → `book_copies.id`, NULL | Ejemplar afectado |
| `status` | VARCHAR(12) | NOT NULL | `PENDIENTE`, `SANCIONADA`, `SIN_SANCION` |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

**Restricción:** FK compuesta `(reading_id, book_copy_id)` →
`readings(id, book_copy_id)`.

### 5.2 `sanction_rules`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `conduct` | VARCHAR(255) | NOT NULL | Conducta |
| `severity` | VARCHAR(5) | NOT NULL | `BAJO`, `MEDIO`, `ALTO` |
| `measure_type` | VARCHAR(25) | NOT NULL | `AMONESTACION`, `SUSPENSION_TEMPORAL`, `REPOSICION_EJEMPLAR`, `BLOQUEO_DEFINITIVO` |
| `duration_days` | INT | NULL | Solo suspensión temporal |
| `is_active` | BOOLEAN | NOT NULL | Vigente |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

### 5.3 `sanction_rule_permissions`

| Columna | Tipo | Restricciones |
|---|---|---|
| `sanction_rule_id` | INT | PK, FK → `sanction_rules.id`, NOT NULL |
| `permission_id` | INT | PK, FK → `permissions.id`, NOT NULL |

Solo permisos de nivel Lector.

### 5.4 `sanctions`

| Columna | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | INT | PK | — |
| `incident_id` | INT | FK → `incidents.id`, UQ, NOT NULL | Una por incidencia |
| `sanction_rule_id` | INT | FK → `sanction_rules.id`, NOT NULL | Regla base |
| `decided_by_user_id` | INT | FK → `users.id`, NOT NULL | Director |
| `applied_at` | TIMESTAMPTZ | NOT NULL | Inicio |
| `status` | VARCHAR(10) | NOT NULL | `VIGENTE`, `LEVANTADA`, `CUMPLIDA` |
| `expires_at` | TIMESTAMPTZ | NULL | Suspensión temporal |
| `closed_at` | TIMESTAMPTZ | NULL | Cierre manual |
| `closed_by_user_id` | INT | FK → `users.id`, NULL | Director |
| `conduct_snapshot` | VARCHAR(255) | NOT NULL | Copia |
| `severity_snapshot` | VARCHAR(5) | NOT NULL | Copia |
| `measure_snapshot` | VARCHAR(25) | NOT NULL | Copia |
| `duration_days_snapshot` | INT | NULL | Copia |
| `created_at` | TIMESTAMPTZ | NULL | — |
| `updated_at` | TIMESTAMPTZ | NULL | — |

### 5.5 `sanction_permissions`

| Columna | Tipo | Restricciones |
|---|---|---|
| `sanction_id` | INT | PK, FK → `sanctions.id`, NOT NULL |
| `permission_id` | INT | PK, FK → `permissions.id`, NOT NULL |

---

## 6. Vistas derivadas

| Vista | Definición |
|---|---|
| `v_valid_inspections` | Inspecciones que ninguna otra corrige (`corrects_inspection_id` no apunta a ellas) |
| `v_book_copy_status` | `physical_condition` (última inspección válida), `has_active_reading`, `is_available` (ACTIVO + sin lectura activa + BUENAS_CONDICIONES o sin inspección) |
| `v_active_restrictions` | Permisos restringidos por sanciones `VIGENTE` del lector |

Las vistas son PostgreSQL; en SQLite se usan scopes Eloquent equivalentes.

---

## 7. Dominios (`CHECK`)

| Tabla.columna | Valores permitidos |
|---|---|
| `roles.name` | `lector`, `bibliotecario`, `director` |
| `users.status` | `ACTIVA`, `DESHABILITADA` |
| `book_copies.operational_status` | `ACTIVO`, `PERDIDO`, `DE_BAJA` |
| `donations.donation_type` | `BIBLIOGRAFICA`, `ARTICULOS`, `MONETARIA` |
| `donations.status` | `RECIBIDA`, `ACEPTADA`, `RECHAZADA` |
| `donations.currency` | `BOLIVARES`, `DOLARES`, `EUROS` |
| `inspections.result` | `BUENAS_CONDICIONES`, `CON_DAÑOS` |
| `incidents.status` | `PENDIENTE`, `SANCIONADA`, `SIN_SANCION` |
| `sanction_rules.severity` | `BAJO`, `MEDIO`, `ALTO` |
| `sanction_rules.measure_type` | `AMONESTACION`, `SUSPENSION_TEMPORAL`, `REPOSICION_EJEMPLAR`, `BLOQUEO_DEFINITIVO` |
| `sanctions.status` | `VIGENTE`, `LEVANTADA`, `CUMPLIDA` |

---

## 8. Reglas condicionales

1. `donations`: `MONETARIA` exige `amount` y `currency`; las demás no los usan.
2. `sanction_rules`: `duration_days` obligatorio solo en `SUSPENSION_TEMPORAL`.
3. `sanctions`: `expires_at` solo en `SUSPENSION_TEMPORAL`.
4. `sanctions`: si `status ∈ {LEVANTADA, CUMPLIDA}` y no es suspensión vencida,
   `closed_at` y `closed_by_user_id` son obligatorios.
5. `sanctions`: `incident_id` único (una sanción por incidencia).
6. `inspections`: `corrects_inspection_id` único; la corrección debe ser de la
   misma lectura; no se corrige una corrección.
7. `users`: `role_id` NOT NULL; un rol con usuarios no se elimina.
8. `book_copies`: `is_restricted = true` solo puede ser operado por Director.

---

## 9. Acciones referenciales recomendadas

> El diagrama no especifica `ON DELETE` para todas las FKs. Propuesta a
> confirmar en F0-T2 y fijar en F7-T3.

| FK | `ON DELETE` | Motivo |
|---|---|---|
| `role_permissions.*` | CASCADE | Pivote |
| `users.role_id` | RESTRICT | No borrar roles con usuarios |
| `author_book.*`, `book_category_book.*`, `book_book_collection.*` | CASCADE | Pivote |
| `book_copies.book_id` | RESTRICT | No borrar obra con ejemplares |
| `book_copies.donation_id` | SET NULL | La donación puede eliminarse del vínculo |
| `donations.donor_id` | RESTRICT | Conservar historia |
| `readings.*` | RESTRICT | Historia de lectura |
| `inspections.reading_id` | RESTRICT | Historia |
| `inspections.corrects_inspection_id` | RESTRICT | Integridad de corrección |
| `incidents.*` | RESTRICT | Historia |
| `sanctions.*` | RESTRICT | Historia |
| `sanction_*_permissions.*` | CASCADE | Pivote |

---

## 10. Notas de negocio del diccionario

- No hay préstamo circulante: el ejemplar nunca sale de la institución.
- Una lectura activa dura hasta la devolución definitiva; el cierre de jornada
  no la finaliza.
- La devolución siempre genera inspección; la lectura se finaliza al concluirla.
- La condición física y la disponibilidad **no se almacenan**.
- La sanción conserva una instantánea de la regla aplicada.
- Una incidencia puede quedar `SIN_SANCION`.
- Los roles y permisos son catálogos fijos.
- La cuenta `DESHABILITADA` no inicia sesión; una sanción no deshabilita la
  cuenta, restringe permisos.
