# Documento de Traspaso de Contexto — Fase 4 Completada (Sistema Bibliotecario)

## 1. Metadatos del Estado Activo
- **Rama Git:** `feature-experimental`
- **Último Commit:** `7a6a655 feat(sanciones): añadir rutas, vistas y navegación de sanciones con enlace en menú`
- **Estado de Trabajo:** Pendiente staging de `database/factories/FineFactory.php` (modificado) y `tests/Feature/Circulation/FineControllerTest.php` (nuevo). Commits pendientes.
- **Suite de Pruebas:** **227 passed**, 652 assertions, 0 failed en SQLite en memoria.

## 2. Resumen Técnico de Implementaciones (Fase 4.1 a 4.3 + 4.2D)

### Fase 4.1: Modelos y Migraciones Base
- 16 migraciones (`000001`–`000016`): books, author_book, book_category_book, loans, reservations, fines (legacy → unificado), locations disable, book_cases, book_collection_id, donors, book_copies, transactions, transaction_details, fines sanctions, users suspended_until.
- 14 modelos con `HasFactory, SoftDeletes`: Book, Author, BookCategory, BookCollection, Location, BookCase, Donor, BookCopy, Loan, Reservation, Fine, Transaction, TransactionDetail, User.
- 87 tests base + factories para todos los modelos.

### Fase 4.3 - PASO 1: Normalización de Seguridad RBAC en Rutas
- **Sub-pasos 1.1 - 1.3:** Sustitución del middleware `admin` genérico por `check_permission:{modulo},{accion}` en 35 rutas. Eliminación de `HasMiddleware` anti-lector de 5 controladores.
- 57 permisos en `PermissionSeeder` (13 módulos × 4-9 acciones).
- Roles: `super_admin` (todas), `admin` (13 módulos), `lector` (users.read/authors.read).

### Fase 4.3 - PASO 2: Gestión de Ejemplares Físicos (`book-copies`)
- **Sub-pasos 2.1 - 2.3:** `BookCopyController` con CRUD + guarda `assertNotOnLoan` (422 si préstamo activo).
- 7 rutas `book-copies` con `check_permission:book_copies,*`.
- 4 vistas Blade + suite 16 tests (`BookCopyControllerTest`).

### Fase 4.2D & 4.3 - PASO 3: Subsistema de Sanciones, Multas y Suspensiones
- **Sub-paso 3.1:** Migración unificada `fines` (tipos: MONETARIA, SUSPENSION_TEMPORAL, SUSPENSION_PERMANENTE; estados: PENDIENTE, PAGADA, CONDONADA, ACTIVA, CUMPLIDA). + `users.suspended_until`.
- **Sub-paso 3.2:** Modelo `Fine` con 13 campos, 3+5 consts, relaciones `user/transaction/transactionDetail/bookCopy/creator/loan` (con `withTrashed()`), scopes `pending/active/monetary`. FormRequests `StoreFineRequest`/`UpdateFineRequest` con validación condicional.
- **Sub-paso 3.3:** `Circulation\FineController` (190 líneas): CRUD + `pay()`/`waive()` con `abort(422)` idempotente + `syncSuspension`/`recalculateSuspension` vía `forceFill`. DB::transaction en store/update/destroy/pay/waive.
- **Sub-paso 3.4:** 9 rutas `fines` con `check_permission`, 4 vistas Blade (index/create/edit/show), navegación `Sanciones` en desktop+mobile. `User::fillable` + `suspended_until`.
- **Sub-paso 3.5:** `FineFactory` reescrita (defaults directos, 9 states). `FineControllerTest` — 32 tests, 81 assertions: RBAC (10), lectura (4), CRUD (8), pay/waive (6), sincronización suspensión (4).

## 3. Decisiones Arquitectónicas y Deudas Técnicas

### Decisiones
- **Controladores en namespace `Circulation\`:** `TransactionController`, `FineController` bajo `App\Http\Controllers\Circulation`.
- **Permisos granulares:** `check_permission:module,action` en todas las rutas (no `admin` genérico).
- **`forceFill` para `suspended_until`:** Permite bypass mass-assignment en controlador sin necesidad de `$guarded = []`.
- **Factory sin closures circulares:** Defaults directos + states explícitos. La factory no ejecuta lógica de negocio (`syncSuspension`).
- **Tests de suspensión vía `store()`:** Para tests que requieren `suspended_until` activo, se usa el endpoint del controller en vez de factory directa.

### Deudas Técnicas
1. `nav-link.blade.php` usa colores indigo/gray de Breeze (única inconsistencia visual).
2. `welcome.blade.php` usa `#4a422d` vs `#4a432e` en el resto.
3. Magic fallback `?? 3` para `role_id` en `UserController::store`.
4. `.env` contiene credenciales reales de PostgreSQL (gitignored).
5. `package-lock.json` mezcla Tailwind v4 Vite plugin con v3.
6. `FineController::index` sin filtros `search/tipo/status` (solo paginación).
7. Sin tests Blade para vistas `fines/`.

## 4. Hoja de Ruta para la Nueva Sesión (Fase 5)

### Fase 5.1: Filtros en `FineController::index`
- Añadir búsqueda por usuario/motivo y filtros `tipo`/`status` con `IndexFineRequest`.
- Tests de integración para filtros.

### Fase 5.2: Type Hinting y Return Types
- Revisar controladores y modelos para declaraciones de tipos completas.

### Fase 5.3: Capa de Servicios (`app/Services/`)
- Extraer lógica de `FineController` a `FineService` (sync/recalculate suspension).
- Extraer lógica de `TransactionController` a `TransactionService`.

### Fase 5.4: Soft Deletes universales
- Verificar que todos los modelos aplicables tengan `SoftDeletes`.

### Fase 5.5: Auditoría y Registro de Actividad
- Implementar audit log para acciones de circulación (pagos, condonaciones, creación de multas).

### Punto de Inicio Inmediato
El agente debe:
1. Leer este documento y `AGENTS.md` para contexto completo.
2. Ejecutar `php artisan test` para verificar estado (227 passed).
3. Revisar `/home/angel-ocque/Downloads/informe-sub-paso-3-5-tests.md` para detalles del último paso.
4. Continuar con Fase 5.1 (filtros en `FineController::index`).

## 5. Commits Recientes (últimos 10)
```
7a6a655 feat(sanciones): añadir rutas, vistas y navegación de sanciones con enlace en menú
7c08be2 feat(sanciones): añadir controlador de sanciones con permisos RBAC y sincronía de suspensión
dbc96a2 feat(sanciones): migrar fines a modelo unificado con sanciones y suspended_until
4043377 test(ejemplares): añadir suite de pruebas para bloqueo 422 y validaciones de ejemplares físicos
866c74c feat(ejemplares): añadir gestión física de ejemplares con bloqueo de préstamos activos
8907a52 refactor(rbac): normalizar permisos granulares en rutas de inventario y catalogo
2c32087 feat(circulacion): añadir filtros avanzados, metricas y scopes en listado de transacciones
68640e2 feat(circulacion): añadir cancelacion atomica de transacciones y borrado logico
a55890d feat(circulation): add atomic return processing with BookCopy state mutation
0b0e032 feat(circulation): add atomic transaction registration create/store with BookCopy mutation
```

## 6. Archivos Clave para Reanudación
| Archivo | Propósito |
|---------|-----------|
| `app/Http/Controllers/Circulation/FineController.php` | CRUD + pay/waive + sync/recalculate |
| `app/Http/Controllers/Circulation/TransactionController.php` | CRUD + processReturn/cancel |
| `database/factories/FineFactory.php` | Factory con 9 states |
| `tests/Feature/Circulation/FineControllerTest.php` | 32 tests, 81 assertions |
| `tests/Feature/Circulation/TransactionControllerTest.php` | 20 tests existentes |
| `database/seeders/PermissionSeeder.php` | 57 permisos (13 módulos) |
| `routes/web.php` | Todas las rutas (fines en líneas 124-150) |
| `AGENTS.md` | Reglas del proyecto, §7 trazabilidad |
