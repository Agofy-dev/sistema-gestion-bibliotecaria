# 01 · Brecha de base de datos

> Comparación entre el esquema real del repositorio y el **Diagrama de BD v1.2 /
> ER lógico v1.0.1**, con el detalle de columnas del
> [diccionario de datos](normativa/diccionario-de-datos.md).
> Referencia obligatoria para F1–F5.
>
> **Actualización F1 (2026-11-29):** `users`, `roles`, `permissions` y
> `role_permissions` ya están alineados (`4d6e43a`, `853c241`). Las secciones
> 3.1–3.4 se conservan como registro de la brecha inicial; el resto sigue
> vigente hasta F2–F5.

---

## 1. Método

El esquema actual se obtuvo ejecutando **las 37 migraciones** del repo contra una
base SQLite temporal (`DB_CONNECTION=sqlite DB_DATABASE=... php artisan migrate`)
y volcando `PRAGMA table_info` de cada tabla. No se consultó la base PostgreSQL
de desarrollo ni se leyó `.env`.

Resultado: **18 tablas de dominio** (más 9 de framework: `migrations`, `users`
comparte, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`,
`job_batches`, `failed_jobs`, `activity_log`).

## 2. Resumen

| Métrica | Objetivo | Actual | Cobertura |
|---|---|---|---|
| Tablas del modelo | 21 | 12 nombres exactos + `fines` (sustituto) | 13/21 |
| Tablas ausentes | — | `donations`, `book_book_collection`, `readings`, `inspections`, `incidents`, `sanction_rules`, `sanction_rule_permissions`, `sanction_permissions` | 8 |
| Tablas sobrantes | — | `locations`, `book_cases`, `loans`, `reservations`, `transactions`, `transaction_details` | 6 |
| Vistas derivadas | 3 | 0 | 0/3 |
| Columnas alineadas exactamente | — | 0 tablas con el 100 % | — |
| `CHECK` de dominio | 11 | 11 (F7-T3) | 11/11 |

Ninguna tabla coincide columna por columna. Las más cercanas son `authors`,
`book_categories` y `book_collections` (solo sobran `code`, `status`,
`deleted_at`).

## 3. Comparación tabla por tabla

Leyenda: ✅ alineada · 🟡 existe, estructura distinta · ❌ ausente · ➕ sobrante.

### 3.1 Seguridad y control de acceso

#### `roles` 🟡 → tarea **F1-T2**
- Objetivo: `id`, `name VARCHAR(30) UNIQUE NOT NULL`, `description VARCHAR(255) NULL`, `created_at`, `updated_at`.
- Actual: `id`, `key VARCHAR(255) UNIQUE`, `name`, `description`, `status BOOL`, `deleted_at`.
- Falta: nada.
- Sobra: `key`, `status`, `deleted_at` (decisión F0-T2).
- Cambia: los valores fijos pasan de `super_admin/admin/lector` a **`lector/bibliotecario/director`**; el nombre legible se mueve a `description`.
- Acción: migración de rename/limpieza + reescritura de `RoleSeeder` y `User::hasRole()`.

#### `users` 🟡 → **F1-T1**
- Objetivo: `id`, `first_name VARCHAR(60)`, `middle_name VARCHAR(60) NULL`, `first_surname VARCHAR(60)`, `second_surname VARCHAR(60) NULL`, `identification_number VARCHAR(20) UNIQUE`, `email VARCHAR(255) UNIQUE`, `email_verified_at`, `password`, `remember_token VARCHAR(100)`, `status VARCHAR(15)` (`ACTIVA|DESHABILITADA`), `role_id INT NOT NULL`, `created_at`, `updated_at`.
- Actual: `name`, `second_name`, `last_name`, `second_last_name`, `cedula VARCHAR(255) UNIQUE`, `telefono`, `status BOOL`, `suspended_until TIMESTAMP`, `role_id NULL`, `deleted_at`.
- Falta: nombres con la nomenclatura objetivo.
- Sobra: `telefono` (no está en usuarios; decisión F0-T2), `suspended_until` (las sanciones no deshabilitan la cuenta, RF-02), `deleted_at`.
- Cambia: `status` de booleano a catálogo textual; `role_id` a NOT NULL.
- Acción: rename de 5 columnas + `change()` de `status` + backfill (`true→ACTIVA`, `false→DESHABILITADA`) + FK obligatoria.

#### `permissions` 🟡 → **F1-T2**
- Objetivo: `id`, `name VARCHAR(60) UNIQUE`, `description VARCHAR(255) NULL`, timestamps.
- Actual: `id`, `name`, `module`, `action`, `deleted_at`; **53 filas** con estilo `module.action`.
- Falta: `description` como texto humano.
- Sobra: `module`, `action`, `deleted_at`.
- Cambia: catálogo de 53 → **19 códigos fijos** (ver [02 §4](02-brecha-clases-casos-de-uso-rbac.md#4-permisos-objetivo-19)).
- Acción: nueva migración que colapsa `module/action` en `name`, agrega `description`, borra y resiembra el catálogo.

#### `role_permissions` 🟡 → **F1-T3**
- Objetivo: PK compuesta (`role_id`, `permission_id`), sin `id` ni timestamps.
- Actual: `id`, timestamps, `role_id`, `permission_id` + unique compuesto.
- Acción: recrear la tabla (drop `id`/timestamps) o dejarla como extensión documentada. Recomendado: recrear.

### 3.2 Catálogo bibliográfico

#### `books` 🟡 → **F2-T1**
- Objetivo: `id`, `title VARCHAR(255)`, `edition VARCHAR(60) NULL`, `publication_city VARCHAR(100) NULL`, `publisher VARCHAR(150) NULL`, `publication_year SMALLINT NULL`, `page_count INT NULL`, `volume VARCHAR(30) NULL`, `isbn VARCHAR(13) UNIQUE NULL`, `observations TEXT NULL`, `dewey_cutter VARCHAR(40) NULL`, timestamps.
- Actual: `id`, `titulo`, `isbn VARCHAR(20) UNIQUE NOT NULL`, `descripcion TEXT`, `imagen_portada`, `stock INT`, `estado VARCHAR`, `book_collection_id`, timestamps, `deleted_at`.
- Falta: `title` (rename), `edition`, `publication_city`, `publisher`, `publication_year`, `page_count`, `volume`, `observations` (rename de `descripcion`), `dewey_cutter`.
- Sobra: `stock`, `estado`, `imagen_portada` (extensión opcional), `book_collection_id` (pasa a pivote), `deleted_at`.
- Cambia: ISBN nullable y de 13 caracteres.

#### `authors` 🟡 → **F2-T2**
- Objetivo: `id`, `name VARCHAR(150)`, timestamps.
- Actual: `id`, `name`, `code`, `status`, timestamps, `deleted_at`.
- Sobra: `code`, `status`, `deleted_at`.

#### `book_categories` 🟡 → **F2-T2**
- Objetivo: `id`, `name VARCHAR(80) UNIQUE`, `description VARCHAR(255) NULL`, timestamps.
- Actual: `id`, `name`, `code UNIQUE`, `status`, timestamps, `deleted_at`.
- Falta: `description`.
- Sobra: `code`, `status`, `deleted_at`.

#### `book_collections` 🟡 → **F2-T2**
- Objetivo: `id`, `name VARCHAR(120) UNIQUE`, `description VARCHAR(255) NULL`, timestamps.
- Actual: `id`, `name`, `code UNIQUE`, `status`, `disable`, timestamps, `deleted_at`.
- Falta: `description`.
- Sobra: `code`, `status`, `disable`, `deleted_at`.

#### `author_book` 🟡 → **F2-T2**
- Objetivo: PK (`book_id`, `author_id`), sin `id` ni timestamps.
- Actual: `id`, timestamps, `author_id`, `book_id`, unique compuesto.
- Acción: recrear sin surrogate.

#### `book_category_book` 🟡 → **F2-T2**
- Objetivo: PK (`book_id`, `book_category_id`), sin extras.
- Actual: `id`, timestamps, `book_category_id`, `book_id`, unique compuesto.
- Acción: recrear sin surrogate.

#### `book_book_collection` ❌ → **F2-T3**
- Objetivo: PK (`book_id`, `book_collection_id`).
- Actual: no existe; la relación es 1:N por `books.book_collection_id`.
- Acción: crear pivote, **backfill** desde `books.book_collection_id`, eliminar la columna y cambiar `Book::collection()` a `belongsToMany`.

#### `book_copies` ✅ → **F2-T4** + **F3-T6**
- Objetivo: `id`, `book_id NOT NULL`, `is_restricted BOOL NOT NULL`, `donation_id NULL`, `operational_status VARCHAR(10)` (`ACTIVO|PERDIDO|DE_BAJA`), timestamps.
- Actual: `id`, `book_id`, `book_case_id`, `cota`, `barcode UNIQUE`, `shelf_level`, `condition`, `status BOOL`, `disable BOOL`, timestamps, `deleted_at`.
- Falta: `is_restricted`, `donation_id`, `operational_status`.
- Sobra: `book_case_id`, `cota`, `barcode`, `shelf_level`, `condition`, `status`, `disable`, `deleted_at`.
- Cambia: la condición física y la disponibilidad **dejan de almacenarse**; se derivan de `v_book_copy_status`.
- **Estado F3 (2026-11-30):** `donation_id` existe con FK
  `ON DELETE SET NULL` y backfill desde `transactions`; los ejemplares
  documentan su donación de procedencia.
- **Estado F2 (2026-11-29):** `BookCopy::available()` solo filtra
  `operational_status = 'ACTIVO'`; la vista `v_book_copy_status` y la
  condición física derivada de inspecciones quedan **pendientes para F4-T3**.

#### Estado del catálogo al cerrar F2 (2026-11-29)

| Tabla | Estado | Excepciones aprobadas |
|---|---|---|
| `books` | ✅ columnas del diccionario | `imagen_portada` (D2), `deleted_at` (D1); sin `stock`/`estado`/`book_collection_id` |
| `authors` | ✅ | `deleted_at` (D1); sin `code`/`status` |
| `book_categories` | ✅ | `deleted_at` (D1); sin `code`/`status` |
| `book_collections` | ✅ | `deleted_at` (D1); sin `code`/`status`/`disable` |
| `book_copies` | ✅ (con `donation_id` desde F3-T6) | `barcode` (D2), `deleted_at` (D1); sin `cota`/`shelf_level`/`condition`/`status`/`disable`/`book_case_id` |
| `author_book`, `book_category_book`, `book_book_collection` | ✅ PK compuesta, 2 columnas | sin `id` ni timestamps |

> Las listas de “sobra” de las secciones anteriores reflejan el diagnóstico
> inicial; **D1 y D2 prevalecen**: `deleted_at` se conserva en entidades de
> negocio y `books.imagen_portada` + `book_copies.barcode` se mantienen como
> extensiones. No quedan columnas objetivo pendientes en el catálogo:
> `book_copies.donation_id` se completó en F3-T6.
- ⚠️ `barcode` es útil operativamente pero el RF v1.5.4 lo elimina explícitamente. Si se conserva, debe registrarse como extensión en F0-T2.

### 3.3 Donaciones

#### `donors` ✅ → **F3-T1**
- Objetivo: `id`, `donor_type VARCHAR(16)` (`PERSONA_NATURAL|PERSONA_JURIDICA`), `name VARCHAR(200)`, `phone VARCHAR(30) NULL`, `email VARCHAR(255) NULL`, timestamps.
- Estado inicial (pre-F3): `id`, `name`, `status BOOL`, `disable BOOL`, timestamps, `deleted_at`.
- Falta: `donor_type`, `phone`, `email`.
- Sobra: `status`, `disable` (`deleted_at` se conserva por D1).
- **Estado F3 (2026-11-30):** `donor_type`, `phone` y `email` creados;
  `status`/`disable` retirados; `deleted_at` conservado por D1.

#### `donations` ✅ → **F3-T2**
- Objetivo: `id`, `donor_id NOT NULL`, `registered_by_user_id NOT NULL`, `donation_type VARCHAR(14)` (`BIBLIOGRAFICA|ARTICULOS|MONETARIA`), `received_at`, `description TEXT NOT NULL`, `observations TEXT NULL`, `amount NUMERIC(14,2) NULL`, `currency VARCHAR(10) NULL` (`BOLIVARES|DOLARES|EUROS`), `status VARCHAR(10)` (`RECIBIDA|ACEPTADA|RECHAZADA`), `decided_by_user_id NULL`, `decided_at NULL`, `decision_observations TEXT NULL`, timestamps.
- Estado inicial (pre-F3): no existe; se usa `transactions.type='donacion'` + `donor_id`.
- **Estado F3 (2026-11-30):** tabla creada con CHECK de dominio y flujo
  `RECIBIDA → ACEPTADA/RECHAZADA`; filas históricas migradas en F3-T6.

### 3.4 Lectura en sala

#### `readings` ❌ → **F4-T1**
- Objetivo: `id`, `reader_user_id NOT NULL`, `book_copy_id NOT NULL`, `registered_by_user_id NOT NULL`, `started_at NOT NULL`, `finalized_at NULL`, timestamps.
- Restricciones: una lectura activa por lector y una por ejemplar (`finalized_at IS NULL`), más `UNIQUE(id, book_copy_id)` para la FK compuesta de `incidents`.
- Actual: `transactions` (`user_id`, `type`, `status`, `reading_desk`, `transaction_date`, `due_date`, `return_date`) + `transaction_details` (`transaction_id`, `book_copy_id`, `status`). Modelo N:M con múltiples ejemplares.
- Acción: crear, migrar y retirar `transactions`/`transaction_details` (F4-T8).

#### `inspections` ❌ → **F4-T2**
- Objetivo: `id`, `reading_id NOT NULL`, `inspected_by_user_id NOT NULL`, `inspected_at NOT NULL`, `result VARCHAR(20)` (`BUENAS_CONDICIONES|CON_DAÑOS`), `observations TEXT NULL`, `corrects_inspection_id UNIQUE NULL`, timestamps.
- Restricciones: `UNIQUE(id, reading_id)`; FK compuesta (`corrects_inspection_id`, `reading_id`) → `inspections(id, reading_id)`; una inspección se corrige una sola vez.
- Actual: no existe; solo `transaction_details.status ∈ {devuelto, dañado, perdido}`.

#### `incidents` ❌ → **F5-T1**
- Objetivo: `id`, `reader_user_id NOT NULL`, `registered_by_user_id NOT NULL`, `occurred_at NOT NULL`, `description TEXT NOT NULL`, `observations TEXT NULL`, `reading_id NULL`, `book_copy_id NULL`, `status VARCHAR(12)` (`PENDIENTE|SANCIONADA|SIN_SANCION`), timestamps.
- Restricción: FK compuesta (`reading_id`, `book_copy_id`) → `readings(id, book_copy_id)`; el `UNIQUE (id, book_copy_id)` vive en `readings` y garantiza que ambos valores sean coherentes cuando están informados (MATCH SIMPLE: si uno es NULL, no se valida).
- Actual: no existe.

### 3.5 Sanciones

#### `sanction_rules` ❌ → **F5-T2**
- Objetivo: `id`, `conduct VARCHAR(255) NOT NULL`, `severity VARCHAR(5)` (`BAJO|MEDIO|ALTO`), `measure_type VARCHAR(25)` (`AMONESTACION|SUSPENSION_TEMPORAL|REPOSICION_EJEMPLAR|BLOQUEO_DEFINITIVO`), `duration_days INT NULL`, `is_active BOOL NOT NULL`, timestamps.
- Actual: no existe; `fines.tipo` usa `MONETARIA|SUSPENSION_TEMPORAL|SUSPENSION_PERMANENTE`.

#### `sanction_rule_permissions` ❌ → **F5-T2**
- Objetivo: PK (`sanction_rule_id`, `permission_id`).
- Actual: no existe.

#### `sanctions` 🟡 (sustituto `fines`) → **F5-T3**
- Objetivo: `id`, `incident_id UNIQUE NOT NULL`, `sanction_rule_id NOT NULL`, `decided_by_user_id NOT NULL`, `applied_at NOT NULL`, `status VARCHAR(10)` (`VIGENTE|LEVANTADA|CUMPLIDA`), `expires_at NULL`, `closed_at NULL`, `closed_by_user_id NULL`, `conduct_snapshot VARCHAR(255)`, `severity_snapshot VARCHAR(5)`, `measure_snapshot VARCHAR(25)`, `duration_days_snapshot INT NULL`, timestamps.
- Actual (`fines`): `loan_id`, `monto`, `motivo`, `pagada`, `fecha_pago`, `user_id`, `transaction_id`, `transaction_detail_id`, `book_copy_id`, `tipo`, `status` (`PENDIENTE|PAGADA|CONDONADA|ACTIVA|CUMPLIDA`), `dias_suspension`, `suspension_hasta`, `created_by`.
- Diagnóstico: no hay vínculo con incidencia ni con regla, no hay snapshots, el catálogo de estados/tipos no coincide y hay 6 FKs opcionales solapadas.
- Acción: crear `sanctions` y migrar lo migrable (F5-T9); conservar `legacy_fines` como archivo.

#### `sanction_permissions` ❌ → **F5-T3**
- Objetivo: PK (`sanction_id`, `permission_id`).
- Actual: no existe.

### 3.6 Vistas derivadas

| Vista | Semántica | Dónde se crea |
|---|---|---|
| `v_valid_inspections` | Inspecciones que **ninguna otra corrige** (la vigente de cada lectura) | F4-T2 / F2-T7 |
| `v_book_copy_status` | Condición física + disponibilidad derivadas: `operational_status = ACTIVO`, sin lectura activa y última inspección válida en BUENAS_CONDICIONES | F4-T3 |
| `v_active_restrictions` | Permisos restringidos por sanciones en estado `VIGENTE` | F5-T8 |

Las vistas son **solo PostgreSQL**. En SQLite (tests) deben implementarse como
scopes/consultas Eloquent equivalentes o saltarse con guarda de driver.

## 4. Tablas sobrantes que se retiran

| Tabla | Motivo | Fase |
|---|---|---|
| `locations` | El ejemplar ya no tiene ubicación física (RF v1.5.2) | F7-T1 |
| `book_cases` | Ídem | F7-T1 |
| `loans` | Préstamo circulante prohibido (RN-01); sin rutas ni controlador | F4-T8 / F7-T2 |
| `reservations` | Ídem | F4-T8 / F7-T2 |
| `transactions` | Sustituida por `readings` | F4-T8 |
| `transaction_details` | Sustituida por la relación 1:1 lectura-ejemplar | F4-T8 |
| `fines` | Sustituida por `sanctions` | F5-T9 |

No se tocan: `activity_log` (auditoría, se conserva), `sessions`, `cache*`,
`jobs*`, `password_reset_tokens`, `migrations`.

## 5. Dominios y `CHECK` (11/11 implementados en F7-T3)

| Tabla.columna | Valores |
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

Reglas condicionales (además del `CHECK`):
- Donación `MONETARIA` exige `amount` y `currency`; las demás no los usan.
- `duration_days` y `expires_at` solo aplican a `SUSPENSION_TEMPORAL`.
- Sanción cerrada exige `closed_at` y `closed_by_user_id`.
- `sanctions.incident_id` es único: una incidencia genera como máximo una sanción.
- `inspections.corrects_inspection_id` es único y debe pertenecer a la misma lectura.

**Estado F7-T3 (2026-11-30):** los 11 dominios están activos en PostgreSQL.
Las migraciones F3–F5 ya crearon 8; la migración
`2026_12_05_000003_add_domain_checks_and_align_foreign_keys.php` agregó
`roles_name_check`, `users_status_check` y
`book_copies_operational_status_check`, y alineó `book_copies.book_id`,
`users.role_id` y `donations.donor_id` a `ON DELETE RESTRICT`.
Las reglas condicionales también están en base (`donations_amount_check`,
`sanction_rules_duration_check`, `sanctions_expires_check`,
`sanctions_closure_check` y el único de `sanctions.incident_id`).
En SQLite no se replican por limitaciones del motor: se validan con Form
Requests y con `tests/Feature/Schema/DomainCatalogTest.php`; la prueba real es
`tests/Feature/Schema/PostgresIntegrityTest.php` (`@group pgsql`).

## 6. Estrategia de migración

1. **Renombrar en sitio** lo que no cambia de semántica: `users`, `books`,
   `roles`, `donors`.
2. **Recrear** las pivotes (`author_book`, `book_category_book`,
   `role_permissions`, `book_book_collection`, `sanction_*_permissions`) para
   fijar PK compuesta.
3. **Recrear** `book_copies` (muchos drop/add) y `fines` → `sanctions`.
4. **Crear** las 7 tablas nuevas + 3 vistas.
5. **Retirar** el legado al final de cada fase, nunca antes de migrar datos.
6. Cada migración debe ser reversible en `down()` salvo pérdida de datos
   documentada (en ese caso, archivar la tabla como `legacy_*`).

## 7. Verificación de la brecha

Comandos usados y reproducibles:

```bash
# Esquema real sin tocar PostgreSQL
DB_CONNECTION=sqlite DB_DATABASE=/tmp/probe.sqlite php artisan migrate --force
sqlite3 /tmp/probe.sqlite ".tables"
sqlite3 /tmp/probe.sqlite "PRAGMA table_info(users);"

# Comparación visual con el diagrama
open docs/diagramas-CU-Clases-ER-DB-png/DIAGRAMA_BASE_DE_DATOS_CASA_RAMOS_SUCRE_v1_2.drawio.png
```

Al cerrar F7-T6, este documento debe reflejar **0 diferencias** o las
extensiones aprobadas en el ADR.
