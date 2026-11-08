# ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md

Auditoría técnica de solo lectura del Sistema de Gestión Bibliotecaria — Casa Ramos Sucre.
Entregable destinado a otra IA para estudiar la arquitectura real, comprender el modelo de datos y compararlo con los requisitos funcionales y el diagrama de clases en elaboración.

**Repositorio auditado:** `/home/angel-ocque/repo/sistema-gestion-bibliotecaria`
**Entregable ubicado:** `/home/angel-ocque/Documents/ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md`
**Modo de trabajo:** solo lectura. No se modificó, creó, renombró ni eliminó ningún archivo del proyecto. No se ejecutaron migraciones, seeders, tests ni comandos que alteren datos. No se leyó ni reprodujo el contenido de `.env` ni secretos/tokens/contraseñas.

---

## A. Resumen ejecutivo

### A.1 Arquitectura actual

El proyecto es un **monolito Laravel servidor-renderizado (Blade MVC)** sin API REST, sin SPA, sin Livewire, sin Vue, sin React y sin Inertia.

- **Backend:** PHP `^8.3`, Laravel Framework `^13.7`, base de datos PostgreSQL en desarrollo y SQLite en memoria para pruebas (`phpunit.xml`).
- **Presentación:** Blade + Tailwind CSS v3 (vía PostCSS, `@tailwind base/components/utilities`), Alpine.js 3 para acordeones de la barra lateral, Vite 8 para el pipeline de assets. El plugin `@tailwindcss/vite` v4 está instalado en `package.json` pero **no se usa** (deuda técnica documentada).
- **Autenticación:** Laravel Breeze (stack Blade), sesiones en base de datos, bcrypt 12 rondas.
- **Autorización:** roles y permisos almacenados en tablas `roles`, `permissions`, pivote `role_permissions`; middleware `check_permission:module,action` aplicado en rutas; `User::hasPermission()` y `User::hasRole()` con normalización de claves.
- **Auditoría:** `spatie/laravel-activitylog ^4.0` instalado y usado a nivel modelo en `User`, `Transaction` y `Fine`; no existe interfaz de usuario de historial de cambios.

### A.2 Módulos principales (evidencia verificada)

Los siguientes módulos tienen **flujo completo verificado** (ruta + controlador + FormRequest + servicio/modelo + vista + pruebas):

1. Autenticación (registro, login, logout, restablecimiento, verificación de email, confirmación de contraseña).
2. Perfil de usuario (editar información, cambiar contraseña, eliminar cuenta).
3. Gestión de usuarios (CRUD completo, soft-delete, asignación de rol).
4. Gestión de roles y permisos (CRUD completo, sincronización de permisos por rol, guardas contra eliminación de `super_admin` y roles con usuarios).
5. Catálogo bibliográfico: autores, categorías, colecciones, libros (CRUD completo, pivotes autores/categorías, copias asociadas).
6. Inventario físico: ubicaciones, estantes (book cases), ejemplares (book copies), donantes (CRUD completo).
7. Circulación: transacciones (`type`: préstamo/reserva/donación) con detalles por ejemplar, devolución parcial o total, cancelación.
8. Sanciones (multas): creación, edición, eliminación, pago (`PAGADA`) y condonación (`CONDONADA`), sincronización de suspensión de usuario.

### A.3 Módulos ausentes o parciales

| Área | Estado |
|------|--------|
| Reportes PDF / Excel | **Ausente** (no hay librerías de PDF/Excel, ni rutas, ni vistas, ni servicios) |
| UI de auditoría / historial de cambios | **Ausente** (solo logging a nivel modelo vía Spatie) |
| Reservas como módulo separado | **Ausente** (`reserva` es solo un `type` dentro de `transactions`) |
| Préstamos legacy (`Loan`) | **Huérfano** (modelo y tabla existen, sin rutas ni controlador) |
| Donaciones como módulo separado | **Parcial** (modelado como `Transaction::TYPE_DONACION`, sin modelo `Donation`) |
| Restaurar soft-deletes | **Ausente** (no hay vistas ni rutas de restauración) |

### A.4 Distinción hechos vs inferencias

- **Hechos:** todo lo leído directamente en archivos PHP, migraciones, vistas Blade, tests, `composer.json`, `package.json`, rutas, configuraciones.
- **Inferencias razonables:** deducciones a partir de patrones de código (por ejemplo, que `Loan` y `Reservation` son legado reemplazado por `Transaction`/`TransactionDetail`; que los recursos API `app/Http/Resources/` fueron preparados para una API que no se expone por rutas).
- **No determinado con la evidencia disponible:** esquemas y datos reales de PostgreSQL (no se consultó la BD viva), si todas las migraciones están aplicadas, comportamiento real de concurrencia, uso de S3 (configurado en `config/filesystems.php` pero sin uso explícito verificado en el código inspeccionado).

---

## B. Inventario de la arquitectura

### B.1 Versiones y dependencias verificables

| Componente | Versión / origen | Evidencia |
|------------|------------------|-----------|
| PHP | `^8.3` (CLI reporta 8.5.10 en el entorno) | `composer.json:9`, `php -v` |
| Laravel Framework | `^13.7` | `composer.json:10` |
| Base de datos | PostgreSQL (dev), SQLite `:memory:` (tests) | `config/database.php`, `phpunit.xml` |
| Autenticación | Laravel Breeze `^2.4` | `composer.json:17` |
| Auditoría | `spatie/laravel-activitylog ^4.0` | `composer.json:12`, `config/activitylog.php` |
| Frontend CSS | Tailwind CSS `^3.1` | `package.json:17`, `tailwind.config.js` |
| Frontend JS | Alpine.js `^3.4.2`, Vite `^8.0.0` | `package.json` |
| Plugin Tailwind (no usado) | `@tailwindcss/vite ^4.0.0` | `package.json:11` |
| Pruebas | PHPUnit `^12.5.12` | `composer.json:23`, `phpunit.xml` |
| Pint | `^1.27` | `composer.json:20` |

### B.2 Arquitectura de presentación

- Motor de plantillas: **Blade** (Laravel).
- Layouts: `resources/views/layouts/app.blade.php` (autenticado), `resources/views/layouts/guest.blade.php` (invitado, fondo parchment `#f3edd9`), `resources/views/layouts/sidebar.blade.php` (5 acordeones Alpine), `resources/views/layouts/navigation.blade.php` (topbar + dropdown usuario).
- Componentes Blade: 14 componentes en `resources/views/components/` (alert, text-input, primary-button, secondary-button, danger-button, nav-link, responsive-nav-link, modal, input-label, input-error, dropdown, dropdown-link, auth-session-status, application-logo).
- Estilos: paleta sepia/aged paper definida como utilidades hex inline en las vistas (no hay colores custom en `tailwind.config.js`). Fuentes Figtree y Playfair Display vía Bunny Fonts.
- **No hay Livewire, Inertia, Vue ni React** (verificado por ausencia de dependencias y por `grep` en `app/` sin coincidencias).

### B.3 Acceso a datos

- **Eloquent ORM** con modelos en `app/Models/` (17 modelos).
- **Soft deletes** en todas las tablas de negocio salvo `role_permissions`, `activity_log` y tablas framework.
- **Form Requests** para validación (aprox. 40 requests en `app/Http/Requests/`).
- **Services** en `app/Services/` (`UserService`, `BookService`, `LoanService`). Nota: `LoanService` opera sobre `Transaction`/`TransactionDetail`, no sobre `Loan`.
- **API Resources** en `app/Http/Resources/` (`UserResource`, `BookResource`, `TransactionResource`, `FineResource`) — existen pero **no son usados por ningún controlador** (todos retornan vistas Blade).

### B.4 Autenticación y autorización

- **Autenticación:** Breeze Blade, guard `web`, proveedor Eloquent `users`, sesiones en base de datos, bcrypt.
- **Autorización:** middleware `check_permission:module,action` en todas las rutas de dominio; `User::hasPermission(module, action)` con memoización por request; `User::hasRole()` con normalización de claves (quita espacios, guiones, guiones bajos, minúsculas).
- **Middlewares registrados** en `bootstrap/app.php:19-24`: `admin`, `super_admin`, `check_permission`, `permission`; `SecurityHeaders` global.
- **Policies/Gates:** directorio `app/Policies/` **no existe**. No se usa el facade `Gate`.

---

## C. Inventario de modelos y entidades

Cada entrada indica: clase real, archivo, tabla, PK/FK, campos, relaciones Eloquent con firma y línea, casts/scopes, uso observado, observaciones e inconsistencias.

### C.1 Identidad y RBAC

#### `User`
- **Archivo:** `app/Models/User.php` (clase `App\Models\User extends Authenticatable`)
- **Tabla:** `users`
- **PK:** `id`
- **Fillable:** `name`, `second_name`, `last_name`, `second_last_name`, `cedula` (unique), `telefono` (nullable), `email` (unique), `password`, `role_id` (nullable FK→roles.id), `suspended_until` (nullable). Además `email_verified_at`, `remember_token`, timestamps, `deleted_at`.
- **Casts:** `email_verified_at`→datetime (`:187`), `password`→hashed (`:188`), `suspended_until`→datetime (`:189`)
- **Relaciones:**
  - `role(): BelongsTo` → `Role::class` (`:57-60`)
  - `loans(): HasMany` → `Loan::class` (`:62-65`) — legado, sin uso en controladores
  - `reservations(): HasMany` → `Reservation::class` (`:67-70`) — legado, sin uso en controladores
  - `transactions(): HasMany` → `Transaction::class` (`:72-75`) — vigente
- **Métodos:** `email()` mutador (set: strtolower+trim) (`:80-85`); `fullName()` accessor (`:90-95`); `hasRole(string|array)` normaliza claves (`:101-121`); `hasPermission(module, action)` memoiza (`:127-162`); `hasAnyPermission(array)` (`:168-177`)
- **Traits:** `HasFactory`, `LogsActivity` (Spatie), `Notifiable`, `SoftDeletes` (`:23`)
- **Activitylog:** loguea `['name','email','role_id','suspended_until']`, `logOnlyDirty()`, `dontSubmitEmptyLogs()` (`:28-34`)
- **Observación:** `users.status` existe en BD pero no está en fillable ni se usa en controladores/requests/vistas (campo residual)

#### `Role`
- **Archivo:** `app/Models/Role.php` (clase `App\Models\Role extends Model`)
- **Tabla:** `roles`
- **Fillable:** `key` (unique), `name`, `description`, `status` (boolean default true), `disabled` (boolean default false)
- **Relaciones:** `users(): HasMany` (`:24-27`); `permissions(): BelongsToMany` vía `role_permissions` (`:34-37`)
- **Método:** `byKey(string): ?self` (`:29-32`)
- **Inconsistencia:** migración original define `status` y `disabled` duplicados (comentario "same as disabled but visible in the frontend"); la migración de soft deletes elimina `disabled` de `roles`

#### `Permission`
- **Archivo:** `app/Models/Permission.php` (clase `App\Models\Permission extends Model`)
- **Tabla:** `permissions`
- **Fillable:** `name`, `module`, `action`
- **Relaciones:** `roles(): BelongsToMany` vía `role_permissions` (`:22-25`)
- **Índice:** unique(`module`,`action`) (migración `2026_08_30_000001`)

#### `RolePermission`
- **Archivo:** `app/Models/RolePermission.php` (clase `App\Models\RolePermission extends Model`)
- **Tabla:** `role_permissions`
- **Fillable:** `role_id`, `permission_id`
- **Observación:** modelo redundante sin timestamps ni softDeletes declarados (aunque la tabla sí los tiene); no se usa directamente en seeders (estos usan `sync()` vía BelongsToMany)

### C.2 Catálogo bibliográfico

#### `Book`
- **Archivo:** `app/Models/Book.php` (clase `App\Models\Book extends Model`)
- **Tabla:** `books`
- **Fillable:** `book_collection_id` (nullable FK), `titulo`, `isbn` (unique, varchar 20), `descripcion` (text nullable), `imagen_portada` (nullable), `stock` (integer default 0), `estado` (string default 'disponible')
- **Constantes:** `STATUS_DISPONIBLE='disponible'`, `STATUS_PRESTADO='prestado'`, `STATUS_RESERVADO='reservado'`, `STATUS_INACTIVO='inactivo'` (`:18-21`)
- **Casts:** `stock`→integer (`:33-38`)
- **Relaciones:** `authors()` BelongsToMany (`:40-43`); `categories()` BelongsToMany vía `book_category_book` (`:45-48`); `loans()` HasMany→`Loan` (`:50-53`); `reservations()` HasMany→`Reservation` (`:55-58`); `collection()` BelongsTo→`BookCollection` con `withTrashed()` (`:60-63`); `copies()` HasMany→`BookCopy` (`:65-68`)
- **Inconsistencia:** `Book.estado` string libre sin restricción ENUM/check en BD; `stock` vs copias individuales en `book_copies` (posible duplicidad de control de disponibilidad)

#### `Author`
- **Archivo:** `app/Models/Author.php`
- **Tabla:** `authors`
- **Fillable:** `name`, `code`, `status` (boolean default true)
- **Relaciones:** `books(): BelongsToMany`→`Book` (pivot `author_book`) (`:29-32`)
- **Observación:** `authors.code` se valida como único en el request pero no tiene índice único en BD

#### `BookCategory`
- **Archivo:** `app/Models/BookCategory.php`
- **Tabla:** `book_categories`
- **Fillable:** `name`, `code` (unique), `status` (boolean default true)
- **Relaciones:** `books(): BelongsToMany`→`Book` vía `book_category_book` (`:29-32`)

#### `BookCollection`
- **Archivo:** `app/Models/BookCollection.php`
- **Tabla:** `book_collections`
- **Fillable:** `name`, `code` (unique), `status`, `disable` (boolean default false)
- **Relaciones:** `books(): HasMany`→`Book` vía `book_collection_id` (`:31-34`)
- **Inconsistencia:** `status` y `disable` duplicados (mismo patrón que `roles`)

### C.3 Inventario físico

#### `BookCopy`
- **Archivo:** `app/Models/BookCopy.php` (clase `App\Models\BookCopy extends Model`)
- **Tabla:** `book_copies`
- **Fillable:** `book_id` (FK), `book_case_id` (FK), `cota`, `barcode` (unique), `shelf_level`, `condition`, `status` (boolean default true), `disable` (boolean default false)
- **Casts:** `status`, `disable` → boolean (`:28-34`)
- **Relaciones:** `book()` BelongsTo→`Book` con `withTrashed()` (`:36-39`); `bookCase()` BelongsTo→`BookCase` con `withTrashed()` (`:41-44`); `transactionDetails(): HasMany`→`TransactionDetail` (`:46-49`)
- **Semántica real:** `status=true` = disponible; `status=false` = no disponible (prestado, inactivo, perdido); `disable=true` usado para dañado/perdido

#### `BookCase`
- **Archivo:** `app/Models/BookCase.php`
- **Tabla:** `book_cases`
- **Fillable:** `location_id` (FK), `name`, `code`, `type`, `status`, `disable`
- **Índice:** unique(`location_id`,`code`)
- **Relaciones:** `location()` BelongsTo→`Location` con `withTrashed()` (`:34-37`); `copies(): HasMany`→`BookCopy` (`:39-42`)

#### `Location`
- **Archivo:** `app/Models/Location.php`
- **Tabla:** `locations`
- **Fillable:** `name`, `code` (unique), `status`, `disable`
- **Relaciones:** `bookCases(): HasMany`→`BookCase` (`:31-34`)

#### `Donor`
- **Archivo:** `app/Models/Donor.php`
- **Tabla:** `donors`
- **Fillable:** `name`, `status`, `disable`
- **Relaciones:** `transactions(): HasMany`→`Transaction` (`:36-39`)
- **Comentario (L:30-34):** relación `donations(): HasMany→Donation::class` **comentada**; no existe modelo `Donation` ni tabla `donations`

### C.4 Circulación y sanciones

#### `Transaction`
- **Archivo:** `app/Models/Transaction.php` (clase `App\Models\Transaction extends Model`)
- **Tabla:** `transactions`
- **Fillable:** `user_id` (FK→users.id), `donor_id` (nullable FK→donors.id), `type` (string), `code` (string unique), `status` (string), `reading_desk` (nullable), `transaction_date` (datetime), `due_date` (nullable datetime), `return_date` (nullable datetime)
- **Casts:** fechas a datetime (`:49-56`)
- **Constantes tipo:** `TYPE_PRESTAMO='prestamo'`, `TYPE_RESERVA='reserva'`, `TYPE_DONACION='donacion'` (`:28-30`)
- **Constantes estado:** `STATUS_ACTIVA='activa'`, `STATUS_COMPLETADA='completada'`, `STATUS_CANCELADA='cancelada'`, `STATUS_VENCIDA='vencida'` (`:32-35`)
- **Relaciones:** `user()` BelongsTo→`User` con `withTrashed()` (`:58-61`); `donor()` BelongsTo→`Donor` con `withTrashed()` (`:63-66`); `details(): HasMany`→`TransactionDetail` (`:68-71`)
- **Scopes:** `search`, `byType`, `byStatus`, `dateRange` (`:77-123`)
- **Traits:** `LogsActivity` — loguea `['code','type','status']` (`:20-26`)
- **Uso observado:** Factory default `type=prestamo`, `status=activa`; `donation()` state setea `donor_id`

#### `TransactionDetail`
- **Archivo:** `app/Models/TransactionDetail.php` (clase `App\Models\TransactionDetail extends Model`)
- **Tabla:** `transaction_details`
- **Fillable:** `transaction_id` (FK→transactions.id), `book_copy_id` (FK→book_copies.id), `status` (string)
- **Constantes estado:** `STATUS_PRESTADO='prestado'`, `STATUS_DEVUELTO='devuelto'`, `STATUS_DANADO='dañado'`, `STATUS_PERDIDO='perdido'` (`:16-19`)
- **Relaciones:** `transaction(): BelongsTo`→`Transaction` (`:27-30`); `bookCopy(): BelongsTo`→`BookCopy` con `withTrashed()` (`:32-35`)
- **SoftDeletes:** sí (`:14`)

#### `Fine`
- **Archivo:** `app/Models/Fine.php` (clase `App\Models\Fine extends Model`)
- **Tabla:** `fines`
- **Fillable:** `user_id` (FK→users.id), `transaction_id` (nullable FK→transactions.id), `transaction_detail_id` (nullable FK→transaction_details.id), `book_copy_id` (nullable FK→book_copies.id), `tipo`, `monto` (decimal 10,2), `motivo`, `dias_suspension` (integer nullable), `suspension_hasta` (timestamp nullable), `status` (string default 'PENDIENTE'), `fecha_pago` (datetime nullable), `created_by` (nullable FK→users.id), `loan_id` (FK→loans.id, nullable tras parche), `pagada` (boolean default false)
- **Casts:** `monto`→decimal:2, `dias_suspension`→integer, fechas→datetime, `pagada`→boolean (`:66-75`)
- **Constantes tipo:** `TYPE_MONETARY='MONETARIA'`, `TYPE_TEMPORARY_SUSPENSION='SUSPENSION_TEMPORAL'`, `TYPE_PERMANENT_SUSPENSION='SUSPENSION_PERMANENTE'` (`:27-29`)
- **Constantes estado:** `STATUS_PENDING='PENDIENTE'`, `STATUS_PAID='PAGADA'`, `STATUS_WAIVED='CONDONADA'`, `STATUS_ACTIVE='ACTIVA'`, `STATUS_FULFILLED='CUMPLIDA'` (`:36-40`)
- **Relaciones:** `user()`, `transaction()`, `transactionDetail()`, `bookCopy()`, `creator()` (vía `created_by`), `loan()` — todos BelongsTo con `withTrashed()` (`:77-105`)
- **Inconsistencia:** `fines.loan_id` (FK a tabla `loans` legacy) coexiste con `transaction_id`/`transaction_detail_id`/`book_copy_id` sin restricción de exclusividad ni coherencia

#### `Loan` (legado)
- **Archivo:** `app/Models/Loan.php` (clase `App\Models\Loan extends Model`)
- **Tabla:** `loans`
- **Fillable:** `user_id`, `book_id`, `fecha_prestamo`, `fecha_devolucion`, `fecha_retorno`, `estado` (default 'activo')
- **Relaciones:** `user()`, `book()`, `fines(): HasMany`→`Fine`
- **Observación:** `Loan` referencia `Book` (no `BookCopy`); no tiene rutas, controlador ni servicio. Dead code.

#### `Reservation` (legado)
- **Archivo:** `app/Models/Reservation.php` (clase `App\Models\Reservation extends Model`)
- **Tabla:** `reservations`
- **Fillable:** `user_id`, `book_id`, `fecha_reserva`, `estado` (default 'pendiente')
- **Relaciones:** `user()`, `book()`
- **Observación:** `Reservation` referencia `Book` (no `BookCopy`); no tiene rutas, controlador ni servicio. Dead code.

---

## D. Base de datos y migraciones

### D.1 Inventario de tablas (37 migraciones en `database/migrations/`)

| Tabla | Migración | PK | FKs relevantes | Uniques | SoftDelete |
|-------|-----------|----|----------------|---------|------------|
| `users` | `0001_..._create_users_table` + alters | `id` | `role_id`→roles.id (nullOnDelete) | `email`, `cedula` | sí |
| `roles` | `2026_06_07_225313` | `id` | — | `key` | sí (post softDeletes) |
| `permissions` | `2026_06_07_215603` | `id` | — | `module,action` | sí (post softDeletes) |
| `role_permissions` | `2026_06_07_230243` | `id` | `role_id`→roles.id (cascade); `permission_id`→permissions.id (cascade) | `role_id,permission_id` | no |
| `authors` | `2026_08_16_000002` | `id` | — | — | sí |
| `book_collections` | `2026_08_24_000001` | `id` | — | `code` | sí |
| `locations` | `2026_08_24_000002` | `id` | — | `code` | sí |
| `book_categories` | `2026_08_24_000003` | `id` | — | `code` | sí |
| `books` | `2026_08_31_000001` | `id` | `book_collection_id`→book_collections.id (nullOnDelete) | `isbn` | sí |
| `author_book` | `2026_08_31_000002` | `id` | `author_id`→authors.id (cascade); `book_id`→books.id (cascade) | `author_id,book_id` | no |
| `book_category_book` | `2026_08_31_000003` | `id` | `book_category_id`→book_categories.id (cascade); `book_id`→books.id (cascade) | `book_category_id,book_id` | no |
| `loans` | `2026_08_31_000004` | `id` | `user_id`→users.id (cascade); `book_id`→books.id (cascade) | — | sí |
| `reservations` | `2026_08_31_000005` | `id` | `user_id`→users.id (cascade); `book_id`→books.id (cascade) | — | sí |
| `fines` | `2026_08_31_000006` + parche `..._000015` | `id` | `loan_id`→loans.id (cascade, nullable); `user_id`→users.id (cascade); `transaction_id`→transactions.id (nullOnDelete); `transaction_detail_id`→transaction_details.id (nullOnDelete); `book_copy_id`→book_copies.id (nullOnDelete); `created_by`→users.id (nullOnDelete) | — | sí |
| `book_cases` | `2026_08_31_000008` | `id` | `location_id`→locations.id (cascade) | `location_id,code` | sí |
| `donors` | `2026_08_31_000011` | `id` | — | — | sí |
| `book_copies` | `2026_08_31_000012` | `id` | `book_id`→books.id (cascade); `book_case_id`→book_cases.id (cascade) | `barcode` | sí |
| `transactions` | `2026_08_31_000013` | `id` | `user_id`→users.id (cascade); `donor_id`→donors.id (nullOnDelete, nullable) | `code` | sí |
| `transaction_details` | `2026_08_31_000014` | `id` | `transaction_id`→transactions.id (cascade); `book_copy_id`→book_copies.id (cascade) | — | sí |
| `activity_log` | `2026_09_18_033145` (+ columnas `event`, `batch_uuid`) | `id` | — (polimórfico subject/causer sin FK) | — | no |

### D.2 Estructuras por dominio

**Usuarios, roles y permisos:** `users` (con `role_id`, `cedula`, `telefono`, `suspended_until`), `roles` (con `key`, `status`, `disabled` legado), `permissions` (con `name`, `module`, `action`), `role_permissions` (pivote).

**Obras y ejemplares:** `books` (obra: título, ISBN, stock, estado), `authors`, `book_categories`, `book_collections`, pivotes `author_book` y `book_category_book`; `book_copies` (ejemplar: cota, barcode, estante, condición, status, disable), `book_cases`, `locations`, `donors`.

**Lecturas o transacciones:** `transactions` (con `type`, `code`, `status`, `transaction_date`, `due_date`, `return_date`, `reading_desk`), `transaction_details` (con `book_copy_id`, `status`).

**Devoluciones e inspecciones:** no hay tabla dedicada a inspecciones; la devolución se modela actualizando `TransactionDetail.status` (devuelto/dañado/perdido) y `Transaction.return_date` en `LoanService::processReturn()`.

**Sanciones:** `fines` (con `tipo`, `monto`, `motivo`, `status`, `dias_suspension`, `suspension_hasta`, `fecha_pago`, `created_by`, múltiples FK opcionales).

**Donantes y donaciones:** `donors` (solo nombre, status, disable); la donación se representa como `Transaction.type='donacion'` con `donor_id`. No existe tabla `donations`.

**Históricos y auditoría:** `activity_log` (Spatie, con `log_name`, `description`, morphs subject/causer, `properties` JSON, `event`, `batch_uuid`). Soft deletes en entidades de negocio.

### D.3 Tablas o campos residuales, duplicados o incompatibles

1. **Dualidad de circulación:** `loans`/`reservations` frente a `transactions`/`transaction_details`. Ambas coexisten; solo `transactions` tiene rutas y controlador.
2. **`fines.loan_id` vs `transaction_id`/`transaction_detail_id`:** múltiples vías de relación simultáneas sin restricción de coherencia.
3. **`status` / `disabled` / `disable` duplicados:** `roles` tenía `status`+`disabled` (eliminado `disabled` por soft deletes); `users` tenía `status`+`disabled` (ambos eliminados `disabled` por soft deletes, `status` queda); `book_collections`, `locations`, `book_cases`, `donors`, `book_copies` tienen `status`+`disable`.
4. **`Book.estado` vs `BookCopy.status`:** `Book.estado` string libre sin sincronización con `BookCopy.status`/`disable`.
5. **`Fine.pagada` duplica `status=PAGADA`.**
6. **`Donor` sin modelo `Donation`:** relación comentada en `Donor.php:30-34`.
7. **`sistema-gestion-bibliotecaria.sql` obsoleto:** contiene solo 9 migraciones (batch 1), conserva columnas `disabled`, no tiene tablas nuevas ni `deleted_at` en roles/permissions/users; además incluye datos personales (emails, cédulas, hashes bcrypt, tokens de sesión).

---

## E. Flujo real de las operaciones

Cada flujo traza la secuencia `Ruta → Middleware → Controlador → FormRequest/Validación → Servicio o modelo → Base de datos → Vista/Respuesta`.

### E.1 Registro de usuarios e inicio/cierre de sesión

**Registro:**
`POST /register` (`routes/auth.php:20`) → `guest` → `RegisteredUserController@store` (`app/Http/Controllers/Auth/RegisteredUserController.php:30`) → `RegisterUserRequest` → `User::create()` con `role_id` = rol `lector` (vía `Role::firstOrCreate(['key'=>'lector'])`) → evento `Registered` → `Auth::login()` → BD `users` → redirect `dashboard`.

**Login:**
`POST /login` (`routes/auth.php:25`) → `guest` → `AuthenticatedSessionController@store` → `LoginRequest` (email minúsculas, password) → `Auth::attempt()` → `session()->regenerate()` → redirect `dashboard`. **Sin chequeo de `suspended_until`.**

**Logout:**
`POST /logout` (`routes/auth.php:58`) → `auth` → `AuthenticatedSessionController@destroy` → `Auth::logout()` → `session()->invalidate()` → redirect `/`.

### E.2 Consulta del catálogo y disponibilidad

`GET /books` (`routes/web.php:78`) → `auth` + `check_permission:books,read` → `BookController@index` (`app/Http/Controllers/Catalog/BookController.php`) → `IndexBookRequest` → `BookService::filteredQuery()` → BD `books` + autores/categorías → vista `books.index`.

**Disponibilidad de ejemplares:** `GET /book-copies` → `BookCopyController@index` → `IndexBookCopyRequest` → filtro por `book_id`/disponibilidad → BD `book_copies` → vista `book-copies.index`.

### E.3 Gestión de transacciones

`GET/POST /transactions` (`routes/web.php:101-108`) → `auth` + `check_permission:transactions,read/create` → `TransactionController@index/@store` → `IndexTransactionRequest`/`StoreTransactionRequest` → `LoanService::registerTransaction()` / `filteredQuery()` → BD `transactions`, `transaction_details`, `book_copies` (marca copias `status=false`) → vistas `transactions.index` / `transactions.create` / `transactions.show`.

**Nota:** `TransactionController` tiene middleware propio (`HasMiddleware`) que hace `abort(403)` si el usuario es lector, redundante con el `check_permission` de ruta.

### E.4 Registro de devoluciones y finalización de una lectura

`PATCH /transactions/{transaction}/return` (`routes/web.php:110`) → `auth` + `check_permission:transactions,update` → `TransactionController@processReturn` → `ReturnTransactionRequest` → `LoanService::processReturn()` → actualiza `transaction_details` (status `devuelto`/`dañado`/`perdido`), actualiza `book_copies` (libera o inhabilita copia), establece `return_date=now()`, si no quedan pendientes → `status=completada` → vista `transactions.show`.

### E.5 Inspecciones

**No existen** rutas, controladores ni vistas dedicadas a inspecciones. Las inspecciones físicas podrían maparse a `book-copies` (estado de ejemplares) pero no hay un flujo específico.

### E.6 Gestión de usuarios, roles y permisos

- **Usuarios:** `GET/PUT/DELETE /users/*` → `UserController` (implementa `HasMiddleware` con `check_permission` por método) → `UserService::createUser/updateUser` → BD `users`/`roles`. CRUD completo, soft-delete.
- **Roles:** `GET/PUT/DELETE /roles/*` → `RoleController` → `UserService::syncRolePermissions()` → BD `roles`/`role_permissions`. `destroy` protege `super_admin` y roles con usuarios asignados.
- **Permisos:** `GET/PUT/DELETE /permissions/*` → `PermissionController` → BD `permissions`. `destroy` protege permisos asignados a roles.

### E.7 Sanciones

`GET/POST/PUT/DELETE /fines/*` + `POST /fines/{id}/pay` + `POST /fines/{id}/waive` (`routes/web.php:124-150`) → `FineController` → `StoreFineRequest`/`UpdateFineRequest` → `LoanService::createFine/updateFine/deleteFine/payFine/waiveFine` → `UserService::syncSuspension/recalculateSuspension` → BD `fines`.

Tipos: `MONETARIA`, `SUSPENSION_TEMPORAL`, `SUSPENSION_PERMANENTE`. Estados: `PENDIENTE`, `PAGADA`, `CONDONADA`, `ACTIVA`, `CUMPLIDA`.

### E.8 Obras, ejemplares, categorías, colecciones, ubicaciones y donantes

Todos los módulos del catálogo e inventario físico tienen CRUD completo con vistas Blade: index (búsqueda + paginación 15), create, store, show, edit, update, destroy (soft-delete).

### E.9 Donaciones

Se manejan como `type='donacion'` dentro de `Transaction`. `donor_id` requerido solo si `type=donacion`. No hay módulo separado de donaciones ni modelo `Donation`.

### E.10 Reportes PDF/Excel e información histórica

**Reportes PDF/Excel:** no existen rutas, controladores, servicios ni vistas.

**Información histórica:** `Transaction` y `Fine` usan Spatie `LogsActivity` (loguean cambios de `code/type/status` y `tipo/status/monto` respectivamente); `User` loguea `name/email/role_id/suspended_until`. No hay UI de historial de cambios.

---

## F. Análisis específico de Transactions y TransactionDetail

### F.1 Qué representan realmente

`Transaction` representa **operaciones de varios tipos**, no exclusivamente préstamos circulantes. El campo `type` puede asumir:
- `prestamo` (`Transaction::TYPE_PRESTAMO`)
- `reserva` (`Transaction::TYPE_RESERVA`)
- `donacion` (`Transaction::TYPE_DONACION`)

### F.2 Estados implementados

`Transaction::STATUS_ACTIVA='activa'`, `STATUS_COMPLETADA='completada'`, `STATUS_CANCELADA='cancelada'`, `STATUS_VENCIDA='vencida'`.

`TransactionDetail::STATUS_PRESTADO='prestado'`, `STATUS_DEVUELTO='devuelto'`, `STATUS_DANADO='dañado'`, `STATUS_PERDIDO='perdido'`.

### F.3 Vinculación con User, BookCopy y TransactionDetail

- `Transaction.user()` → BelongsTo `User` (con trashed)
- `Transaction.donor()` → BelongsTo `Donor` (con trashed, nullable)
- `Transaction.details()` → HasMany `TransactionDetail`
- `TransactionDetail.transaction()` → BelongsTo `Transaction`
- `TransactionDetail.bookCopy()` → BelongsTo `BookCopy` (con trashed)

### F.4 Múltiples ejemplares por transacción

**Sí.** `Transaction` tiene `hasMany TransactionDetail`, y cada `TransactionDetail` referencia un `book_copy_id`. Una transacción puede abarcar varios ejemplares.

### F.5 Fechas de inicio y devolución

- **Inicio:** `transaction_date` (establecida en `LoanService::registerTransaction()`, línea ~94)
- **Devolución:** `return_date` (establecida en `LoanService::processReturn()` con `now()`, línea ~150)
- **Vencimiento:** `due_date` (nullable, datetime). Usada en `LoanService::dashboardMetrics()` para detectar transacciones vencidas: `status=activa AND due_date < now()`. También validada como `after_or_equal:transaction_date` en `StoreTransactionRequest`.

### F.6 Cierre o completación de una transacción

En `LoanService::processReturn()`, cuando ya no quedan detalles con `status='prestado'`, la transacción pasa a `STATUS_COMPLETADA` (líneas ~154-156 de `LoanService.php`).

### F.7 Restricciones de lecturas activas duplicadas

**No existen restricciones** para impedir:
- Dos lecturas activas del mismo lector simultáneamente.
- Dos lecturas activas del mismo ejemplar simultáneamente.

La única validación de disponibilidad es en `StoreTransactionRequest` (líneas 32-39): los `book_copy_id` deben existir en `book_copies` con `status=true`, `disable=false`, `deleted_at IS NULL`. Pero no se verifica que ese ejemplar no ya esté prestado en otra transacción activa. `BookService::assertCopyAvailable()` existe (líneas 91-103) pero solo se usa en `BookCopyController@update` y `@destroy`, **no** en `TransactionController@store`.

### F.8 Servicios antiguos `Loan`, `Reservation`, `LoanService`

- **`Loan`** (`app/Models/Loan.php`): `STATUS_ACTIVO='activo'`, `STATUS_DEVUELTO='devuelto'`, `STATUS_ATRASADO='atrasado'`. Campos: `user_id`, `book_id`, `fecha_prestamo`, `fecha_devolucion`, `fecha_retorno`, `estado`. Relaciones: User, Book, fines. No tiene rutas, controlador ni servicio.
- **`Reservation`** (`app/Models/Reservation.php`): `STATUS_PENDIENTE`, `STATUS_COMPLETADA`, `STATUS_CANCELADA`, `STATUS_EXPIRADA`. Campos: `user_id`, `book_id`, `fecha_reserva`, `estado`. Relaciones: User, Book. No tiene rutas, controlador ni servicio.
- **`LoanService`** (`app/Services/LoanService.php`): a pesar del nombre, opera sobre `Transaction`/`TransactionDetail`, no sobre `Loan`.

**Referencias actuales a `Loan`/`Reservation`:** solo aparecen como relaciones en `User` (`loans()`, `reservations()`), `Book` (`loans()`, `reservations()`), `Fine` (`loan()`), y en factories. Ningún controller los instancia.

### F.9 Alternativas viables para lectura activa sin préstamo circulante (recomendación, sin modificar)

1. Usar `Transaction` con `type='prestamo'` y `status='activa'` como representación de lectura activa en sala. `reading_desk` ya captura la mesa de lectura.
2. Agregar restricción en `LoanService::registerTransaction()` para impedir que un `book_copy_id` ya tenga un detalle `status='prestado'` en una transacción con `status IN ('activa','vencida')`.
3. Agregar restricción para impedir que un usuario tenga más de una transacción activa de tipo lectura simultáneamente.
4. Mantener `TransactionDetail` para permitir múltiples ejemplares por lectura.

---

## G. Seguridad, roles y permisos

### G.1 Autenticación

Las cuentas se autentican mediante Laravel Breeze (guard `web`, proveedor Eloquent `users`, sesiones en base de datos, bcrypt). Registro público asigna siempre el rol `lector`. Login no verifica `suspended_until`.

### G.2 Comprobación de permisos

La autorización se hace exclusivamente mediante:
- Middleware `check_permission:module,action` en rutas (alias registrado en `bootstrap/app.php:22`).
- `User::hasPermission(module, action)` (línea 127 de `User.php`) con memoización por request y `loadMissing('role.permissions')`.
- `User::hasRole()` (línea 101 de `User.php`) con normalización de claves.

No existe directorio `app/Policies/` ni uso del facade `Gate`.

### G.3 Diferencias entre roles efectivos y actores UML

| Actor UML | Rol efectivo en código |
|-----------|------------------------|
| Lector | `lector` (permisos de lectura limitada: `users.read`, `authors.read`, y read de módulos de catálogo según `RolePermissionSeeder`) |
| Bibliotecario | `admin` (permisos amplios: usuarios read/update, autores, libros, transacciones, multas, catálogo, inventario, etc.) |
| Director | `super_admin` (todos los 52 permisos) |

La implementación usa **roles y permisos en base de datos**, no clases PHP independientes por actor. No hay herencia de clases PHP que refleje la generalización UML (Bibliotecario → Lector, Director → Bibliotecario).

### G.4 Capacidades del Director

El Director (`super_admin`) tiene todos los 52 permisos sembrados por `PermissionSeeder` y asignados por `RolePermissionSeeder`. Puede gestionar usuarios, roles, permisos y sanciones. **No existen reportes PDF/Excel** (pendiente).

### G.5 Restricción de ejemplares patrimoniales al Director

No existe mecanismo implementado para restringir ejemplares patrimoniales al Director. No hay campo `patrimonial` en `BookCopy`, ni middleware, ni policy, ni gate que lo contemple. La arquitectura actual (roles + permisos granulares por módulo/acción) permitiría agregar un permiso como `book_copies.manage_heritage` y condicionar rutas/vistas, pero actualmente **no está implementado**.

---

## H. Clases o conceptos ausentes

| Concepto | ¿Existe representación funcional? | Evidencia |
|----------|-----------------------------------|-----------|
| Registro de lectura en sala | **Parcial** | `Transaction.type='prestamo'` + `TransactionDetail` + `reading_desk` representan la operación, pero no hay concepto explícito de "lectura en sala" ni restricción de un ejemplar activo por lector |
| Inspección de ejemplar devuelto | **Parcial** | `TransactionDetail.status='dañado'`/`'perdido'` se registra en devolución; no hay formulario dedicado de inspección física |
| Sanción | **Cubierto** | Modelo `Fine`, `FineController`, rutas `/fines/*`, vistas, tipos MONETARIA/SUSPENSION_TEMPORAL/SUSPENSION_PERMANENTE, estados PENDIENTE/PAGADA/CONDONADA/ACTIVA/CUMPLIDA |
| Donación | **Parcial** | `Transaction.type='donacion'` + `donor_id`; no existe modelo `Donation` ni flujo dedicado |
| Generación de reportes | **Ausente** | No hay librerías PDF/Excel, ni rutas, ni vistas, ni servicios de reportes |
| Auditoría e información histórica | **Parcial** | `spatie/laravel-activitylog` en User/Transaction/Fine (nivel modelo); **sin UI de auditoría** |

---

## I. Análisis de brechas frente al modelo objetivo

| Área | Implementación verificada | Necesidad del sistema objetivo | Brecha | Evidencia | Recomendación |
|------|---------------------------|--------------------------------|--------|-----------|---------------|
| Actores UML (Lector/Bibliotecario/Director) | Roles `lector`/`admin`/`super_admin` + permisos | Generalización UML Bibliotecario→Lector, Director→Bibliotecario | Parcial | Roles y permisos en BD, sin herencia PHP | Mapear permisos granulares a capacidades UML |
| Lectura en sala | `Transaction.type='prestamo'` + detalles | Un ejemplar activo por lector, sin préstamo circulante | Parcial | `LoanService::registerTransaction` sin restricción de duplicidad | Agregar restricción de ejemplar/lector único activo |
| Devolución con inspección | `processReturn` actualiza detalle y copia | Devolución definitiva + inspección física registrada | Parcial | `ReturnTransactionRequest` permite `devuelto`/`dañado`/`perdido` | Formulario dedicado de inspección |
| Sanciones BAJO/MEDIO/ALTO | `Fine.tipo`: MONETARIA/SUSPENSION_TEMPORAL/SUSPENSION_PERMANENTE | Niveles BAJO/MEDIO/ALTO | Parcial | Tipos no coinciden con niveles solicitados | Agregar campo `nivel` o mapear tipos a niveles |
| Incidencia vs sanción | Solo `Fine` | Conceptos distintos, sin caso de uso autónomo de incidencias | Ausente | No existe modelo `Incident` ni rutas | No implementar hasta requerirlo explícitamente |
| Obras vs ejemplares | `Book` (obra) + `BookCopy` (ejemplar) | Distinción clara Dewey+Cutter en obra, cota/ubicación en ejemplar | Cubierto | `Book` tiene título/ISBN; `BookCopy` tiene cota/barcode/estante | Ninguna |
| Donaciones | `Transaction.type='donacion'` + `donor_id` | Distinguir donante de cada donación | Parcial | `Donor` existe, `Donation` no | Crear modelo `Donation` si se requiere flujo separado |
| Reportes PDF/Excel | Ausente | Director genera reportes (PDF/Excel inicialmente) | Ausente | No hay librerías ni rutas de reportes | Agregar librería y controlador de reportes |
| Información histórica | Spatie activitylog en User/Transaction/Fine | Director consulta historial | Parcial | Logging a nivel modelo, sin UI | Agregar UI de historial de cambios |
| Login suspensión | No verifica `suspended_until` | Usuario suspendido no debería acceder | Parcial | `LoginRequest` sin chequeo de suspensión | Agregar verificación en login |
| Ejemplares patrimoniales | Sin campo ni restricción | Director gestiona ejemplares patrimoniales | Ausente | No hay campo `patrimonial` en `BookCopy` | Agregar campo y permiso/restricción |

Clasificación: **Cubierto** = funcionalidad implementada con evidencia; **Parcial** = implementación incompleta; **Ausente** = evidencia suficiente de que no existe; **No determinado** = sin evidencia suficiente.

---

## J. Revisión de pruebas

### J.1 Pruebas existentes (archivos en `tests/`)

| Archivo | Tests aprox. | Comportamientos cubiertos |
|---------|--------------|---------------------------|
| `tests/Feature/Circulation/TransactionControllerTest.php` | ~27 | RBAC (403 a lector), store atómico (préstamo/reserva/donación), validaciones, duplicado de ejemplar, devolución (devuelto/parcial/perdido/dañado), rechaza si completada/cancelada, cancelar, destroy soft-delete, filtros index, formato código TRX-, métricas dashboard |
| `tests/Feature/Circulation/FineControllerTest.php` | ~39 | RBAC/auth, lectura con permiso, CRUD básico, `pay()`/`waive()`, sincronización de suspensión, filtros/búsqueda index |
| `tests/Feature/UserControllerTest.php` | 14 | Auth, RBAC, CRUD super_admin, cédula única, soft-delete, paginación, password hasheado |
| `tests/Feature/RoleControllerTest.php` | 12 | Auth, RBAC, CRUD super_admin, no eliminar super_admin ni rol con usuarios, soft-delete |
| `tests/Feature/PermissionControllerTest.php` | 13 | Auth, RBAC, CRUD super_admin, unicidad módulo+acción, soft-delete, paginación, `hasPermission`/`hasAnyPermission` |
| `tests/Feature/ProfileTest.php` | 5 | Ver perfil, actualizar info, email sin reverificar, eliminar cuenta |
| `tests/Feature/BookControllerTest.php` | 23 | Auth/RBAC, store con pivots autores/categorías, ISBN único, estado válido, update+sync pivots, soft-delete, show con ejemplares, búsqueda+filtros, paginación |
| `tests/Feature/PhysicalInventory/BookCopyControllerTest.php` | 17 | Auth/RBAC, CRUD, barcode único, **bloqueo 422 si préstamo activo** (update/destroy), búsqueda, paginación |
| `tests/Feature/BookCollectionControllerTest.php` | 16 | Auth/RBAC, CRUD, código/nombre único, show con libros, búsqueda, paginación |
| `tests/Feature/BookCategoryTest.php` | 16 | Igual a collections |
| `tests/Feature/BookCaseControllerTest.php` | 16 | Auth/RBAC, create, location obligatoria y activa, código único por ubicación, update, soft-delete |
| `tests/Feature/AuthorControllerTest.php` | 15 | Auth/RBAC (lector lee, no crea), CRUD, código/nombre únicos, soft-delete, búsqueda, paginación |
| `tests/Feature/LocationControllerTest.php` | 16 | Patrón CRUD ubicaciones |
| `tests/Feature/DonorControllerTest.php` | 12 | Auth/RBAC, CRUD donantes, búsqueda, paginación |
| `tests/Feature/Auth/RegistrationTest.php` | 6 | Render, registro, asigna rol lector, cédula/email duplicados, password corta y mismatch |
| `tests/Feature/Auth/AuthenticationTest.php` | 6 | Render login, login OK/inválido, logout, requiere email+password |
| `tests/Feature/Auth/PasswordResetTest.php` | 4 | Render forgot, solicitar enlace, render reset, reset con token válido |
| `tests/Feature/Auth/PasswordConfirmationTest.php` | 3 | Render confirmar, confirmar OK, password inválida |
| `tests/Feature/Auth/EmailVerificationTest.php` | 4 | Render verificar, verificar válido/inválido |
| `tests/Unit/ActivityLogTest.php` | 3 | ActivityLog: update escribe solo atributos sucios, password nunca se loguea |
| `tests/Unit/Models/TransactionTest.php` | 6 | Constantes type/status, casts fechas, relaciones, scopes, soft-delete |
| `tests/Unit/Models/UserTest.php` | 9 | `hasRole` normalización, full_name, email mutator, password hashed, relaciones, activitylog options |
| `tests/Unit/Models/BookTest.php` | 9 | Constantes estado, stock cast, M2M autores/categorías, collection, copies, filteredQuery |
| `tests/Unit/Services/LoanServiceTest.php` | 14 | Código TRX-, filteredQuery, métricas dashboard, copias disponibles, register transaction, process return, cancel, crear fine, pay→waive |
| `tests/Unit/Services/UserServiceTest.php` | 6 | rol lector, resolveRoleId, syncRolePermissions, syncSuspension, recalculateSuspension |
| `tests/Unit/Resources/ResourceTest.php` | 6 | UserResource excluye password, rol cuando está/no cargado, BookResource, TransactionResource, FineResource |

**Total aproximado:** más de 320 pruebas entre unit y feature.

### J.2 Vacíos de cobertura

- No hay pruebas de reportes ni exportación PDF/Excel (no existen tales funcionalidades).
- No hay pruebas Blade/Pest de DOM (ninguna prueba renderiza vistas y asertea HTML; todo es HTTP/feature).
- No hay pruebas de UI de auditoría (no existe).
- No hay pruebas exhaustivas de seeders `PermissionSeeder`/`RoleSeeder` más allá del uso inline en cada test.
- No existe modelo `Reservation` separado ni módulo de reservas aparte; `reserva` es solo un `type` dentro de `transactions`.

---

## K. Propuesta de evolución mínima

### K.1 Recomendaciones urgentes

1. **Eliminar o deprecabar modelos legacy `Loan` y `Reservation`** (o unificarlos bajo `Transaction`). Evitan confusión en el diagrama de clases y en reportes. Evidencia: `app/Models/Loan.php`, `app/Models/Reservation.php` sin rutas ni controladores.
2. **Agregar restricción de ejemplar activo único por transacción** en `LoanService::registerTransaction()`. Evita que un ejemplar esté prestado en dos transacciones activas simultáneamente. Evidencia: ausencia de verificación en `StoreTransactionRequest`.
3. **Agregar restricción de lectura activa única por lector** (máximo un ejemplar activo simultáneamente). Requisito funcional del modelo de lectura en sala.
4. **Verificar `suspended_until` en el login** para impedir acceso de usuarios suspendidos. Evidencia: `LoginRequest` sin chequeo.
5. **Agregar campo `nivel_sancion` (BAJO/MEDIO/ALTO) o mapear tipos de `Fine` a niveles**. Requisito funcional de sanciones.
6. **Resolver duplicidad `status`/`disable`/`deleted_at`** en tablas de negocio para tener una semántica de baja clara.

### K.2 Mejoras opcionales

1. **Crear modelo `Donation`** si se requiere un flujo de donaciones separado de las transacciones.
2. **Agregar UI de auditoría/historial de cambios** sobre `activity_log`.
3. **Implementar reportes PDF/Excel** para el Director (requiere librería como dompdf o phpspreadsheet).
4. **Agregar campo `patrimonial` en `BookCopy`** y permiso para restringir gestión al Director.
5. **Restaurar soft-deletes** (vistas y rutas para recuperar registros eliminados lógicamente).

---

## L. Referencias verificables

Cada hallazgo incluye ruta de archivo y, cuando aplica, clase, método y líneas aproximadas.

| Hallazgo | Referencia |
|----------|------------|
| Modelo `User` y relaciones | `app/Models/User.php` — clase L:20, `role()` L:57-60, `transactions()` L:72-75, `hasRole()` L:101-121, `hasPermission()` L:127-162, casts L:184-191 |
| Modelo `Role` | `app/Models/Role.php` — `byKey()` L:29-32, `permissions()` L:34-37 |
| Modelo `Permission` | `app/Models/Permission.php` — `roles()` L:22-25 |
| Modelo `Book` y estados | `app/Models/Book.php` — constantes L:18-21, relaciones L:40-68 |
| Modelo `BookCopy` | `app/Models/BookCopy.php` — relaciones L:36-49 |
| Modelo `Transaction` y tipos | `app/Models/Transaction.php` — constantes tipo L:28-30, estados L:32-35, relaciones L:58-71 |
| Modelo `TransactionDetail` y estados | `app/Models/TransactionDetail.php` — constantes L:16-19, relaciones L:27-35 |
| Modelo `Fine` y tipos/estados | `app/Models/Fine.php` — constantes tipo L:27-29, estados L:36-40, relaciones L:77-105 |
| Modelo `Loan` (legado) | `app/Models/Loan.php` — clase L:13, constantes L:17-19, relaciones L:39-52 |
| Modelo `Reservation` (legado) | `app/Models/Reservation.php` — clase L:12, constantes L:16-19, relaciones L:35-43 |
| Rutas web | `routes/web.php` — transacciones L:101-121, fines L:124-150, usuarios L:35-52, roles L:153-170, permisos L:173-190 |
| Rutas auth | `routes/auth.php` — registro L:17-20, login L:22-25, logout L:58-59 |
| Middleware de permiso | `app/Http/Middleware/CheckPermission.php` — `handle()` L:11-20 |
| Aliases middleware | `bootstrap/app.php` — L:19-24 |
| Servicio de circulación | `app/Services/LoanService.php` — `registerTransaction` L:82-110, `processReturn` L:115-183, `createFine` L:190-216, `payFine` L:247-267, `waiveFine` L:267-272 |
| Servicio de usuarios | `app/Services/UserService.php` — `resolveRoleId` L:31-42, `syncSuspension` L:95-114, `recalculateSuspension` L:115-139 |
| Registro de usuario (rol lector) | `app/Http/Controllers/Auth/RegisteredUserController.php` — `store()` L:30-55 |
| Requests de transacción | `app/Http/Requests/Circulation/StoreTransactionRequest.php` — reglas L:25-39; `ReturnTransactionRequest.php` — reglas L:25-36 |
| Requests de sanción | `app/Http/Requests/Fines/StoreFineRequest.php` — reglas L:25-36 |
| Vistas de transacciones | `resources/views/transactions/index.blade.php`, `create.blade.php`, `show.blade.php` |
| Vistas de sanciones | `resources/views/fines/index.blade.php`, `create.blade.php`, `edit.blade.php`, `show.blade.php` |
| Sidebar y permisos | `resources/views/layouts/sidebar.blade.php` — acordeones y condicionales `hasPermission` L:36-223 |
| Migraciones de circulación | `database/migrations/2026_08_31_000013_create_transactions_table.php`, `..._000014_create_transaction_details_table.php` |
| Migración de sanciones | `database/migrations/2026_09_14_000015_update_fines_table_for_sanctions.php` |
| Seeders RBAC | `database/seeders/PermissionSeeder.php`, `database/seeders/RoleSeeder.php`, `database/seeders/RolePermissionSeeder.php` |
| Factories | `database/factories/UserFactory.php`, `database/factories/TransactionFactory.php`, `database/factories/FineFactory.php` |
| Configuración activitylog | `config/activitylog.php` |
| Pruebas de circulación | `tests/Feature/Circulation/TransactionControllerTest.php`, `tests/Feature/Circulation/FineControllerTest.php`, `tests/Unit/Services/LoanServiceTest.php` |

### Índice breve de archivos importantes para continuar la investigación

- `routes/web.php` — todas las rutas del dominio
- `routes/auth.php` — rutas de autenticación
- `bootstrap/app.php` — registro de middlewares y routing
- `app/Models/User.php` — autenticación, roles, permisos
- `app/Models/Transaction.php` — modelo central de circulación
- `app/Models/TransactionDetail.php` — detalles de ejemplares por transacción
- `app/Models/Fine.php` — modelo de sanciones
- `app/Models/Loan.php` — modelo legacy de préstamos
- `app/Models/Reservation.php` — modelo legacy de reservas
- `app/Services/LoanService.php` — lógica de transacciones, devoluciones y sanciones
- `app/Services/UserService.php` — lógica de usuarios, roles y suspensiones
- `app/Services/BookService.php` — lógica de catálogo
- `app/Http/Controllers/Circulation/TransactionController.php` — controlador de transacciones
- `app/Http/Controllers/Circulation/FineController.php` — controlador de sanciones
- `database/migrations/` — esquema completo (37 archivos)
- `database/seeders/` — seeders de RBAC (5 archivos)
- `resources/views/layouts/sidebar.blade.php` — navegación condicionada a permisos
- `tests/Feature/Circulation/` — pruebas de transacciones y multas
- `phpunit.xml` — configuración de pruebas (SQLite `:memory:`)

---

**Fin del informe.** No se modificó ningún archivo del proyecto Laravel. El entregable se encuentra en `/home/angel-ocque/Documents/ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md`.