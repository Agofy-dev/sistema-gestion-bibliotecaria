# Documentación de Arquitectura — Sistema de Gestión Bibliotecaria Casa Ramos Sucre

> Stack: PHP ^8.3 · Laravel Framework ^13.7 (monolito MVC server-rendered con Blade, sin API REST ni SPA) · PostgreSQL (desarrollo) / SQLite en memoria (tests) · Blade + Tailwind CSS v3 + Vite + Alpine.js 3 · Laravel Breeze (stack Blade) · `spatie/laravel-activitylog`.
> UI 100% en español. Contexto venezolano: cédula `V-xxxxxxxx`, teléfonos `04xx`.
> Todas las referencias `ruta:línea` son relativas a la raíz del proyecto y corresponden al código verificado por lectura directa.
>
> ⚠️ **Documento histórico (2026-11-30).** Este análisis describe la línea base
> anterior al rewrite F0–F7 y conserva nombres en inglés (`/users`, `books`,
> `transactions`, etc.). El código vigente está en español por
> [ADR-0004](docs/rewrite/adr/0004-idioma-espanol.md), con lectura en sala y rutas
> `/usuarios`, `/libros`, `/lecturas`, `/sanciones`, etc. Para el estado actual
> usar [`docs/refactor-espanol/`](docs/refactor-espanol/) y
> [`docs/rewrite/`](docs/rewrite/).

---

## 1. Arquitectura General y Patrón MVC

### 1.1. Mapa del flujo de una petición HTTP

```
Navegador
  │  GET /users  (cookie de sesión)
  ▼
routes/web.php            ← declaración de la ruta + middlewares
  │  middleware(['auth']) + check_permission:users,read
  ▼
bootstrap/app.php         ← alias de middlewares + SecurityHeaders global
  │
  ├─► auth                ← guard 'web' de sesión (config/auth.php:41-44)
  ├─► CheckPermission     ← app/Http/Middleware/CheckPermission.php:11-20
  │     auth()->user()->hasPermission('users','read') o abort(403)
  ▼
UserController@index      ← app/Http/Controllers/UserController.php:24-29
  │  User::with('role')->orderBy('id','desc')->paginate(15)
  ▼
Modelo Eloquent (User)    ← app/Models/User.php (+ Role, Permission)
  │  SQL generado por el query builder (PostgreSQL)
  ▼
resources/views/users/index.blade.php  ← Blade compilado a PHP + Tailwind
  │
  ▼
Respuesta HTML (+ cabeceras SecurityHeaders)
```

### 1.2. Las piezas, archivo por archivo

**Rutas — `routes/web.php` (331 líneas).** Tres bloques: `/` pública (`L19-21`), `/dashboard` con `['auth','verified']` (`L23-25`), grupo `auth` para perfil (`L27-31`) y el grupo grande `Route::middleware(['auth'])` (`L33-329`) donde cada ruta añade su permiso granular, por ejemplo usuarios (`L35-52`):

```php
Route::get('users', [UserController::class, 'index'])
    ->middleware('check_permission:users,read')
    ->name('users.index');
```

El resto de módulos repite el patrón (`authors`, `books`, `transactions`, `roles`, `permissions`, colecciones, ubicaciones, vitrinas, donantes, categorías, ejemplares), incluido `fines` (`L124-150`) con la convención CRUD (`read/create/update/delete`; `pay/waive` bajo `update`). `L331` carga `routes/auth.php` (login/registro/reset de Breeze).

**Middlewares — `bootstrap/app.php` (`L19-26`).** Registro de alias y capa global:

```php
$middleware->alias([
    'admin'          => AdminMiddleware::class,       // L20
    'super_admin'    => SuperAdminMiddleware::class,  // L21
    'check_permission' => CheckPermission::class,     // L22
    'permission'     => PermissionMiddleware::class,  // L23
]);
$middleware->append(SecurityHeaders::class);          // L26
```

`SecurityHeaders` (`app/Http/Middleware/SecurityHeaders.php:17-26`) ejecuta `$next($request)` y añade a **toda** respuesta: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `X-XSS-Protection`, `Referrer-Policy` y `Permissions-Policy`.

**Controlador — `UserController@index` (`app/Http/Controllers/UserController.php:24-29`):**

```php
public function index(): View
{
    $users = User::with('role')->orderBy('id', 'desc')->paginate(15)->withQueryString();

    return view('users.index', compact('users'));
}
```

Compárese con el equivalente procedural: abrir PDO, preparar `SELECT * FROM usuarios`, `while($row = $stmt->fetch())` e interpolar HTML a mano. Aquí Eloquent genera el SQL, pagina en base de datos (no en memoria) y entrega una colección tipada a la vista.

**Vista — `resources/views/users/index.blade.php`.** Renderiza banners (`L4-10`), encabezado (`L13-34`), tabla con `@forelse` (`L50-61`), acciones gateadas (`L99-118`) y paginación (`L134-138`):

```blade
{{ $users->links() }}
```

---

## 2. Módulo por Módulo (MVC + Servicios + RBAC)

### 2.1. Modelos (M)

**`app/Models/User.php` (192 líneas)** — `class User extends Authenticatable` (`L20`), traits `HasFactory, LogsActivity, Notifiable, SoftDeletes` (`L23`):

| Aspecto | Implementación | Línea |
|---|---|---|
| Ocultación de secretos | `#[Hidden(['password','remember_token'])]` (atributo PHP 8, equivale al clásico `$hidden`) | `L8, L19` |
| Asignación masiva segura | `$fillable` con los 10 campos permitidos (`name…suspended_until`) | `L41-52` |
| Hash de contraseña | `casts()` con `'password' => 'hashed'` (Bcrypt/Argon2 vía Hash facade; jamás texto plano) | `L184-191` |
| Relaciones explícitas | `role(): BelongsTo`, `loans/reservations/transactions(): HasMany` | `L57-75` |
| Borrado lógico | `SoftDeletes` (columna `deleted_at`, ver migración `2026_08_16_000001`) | `L13, L23` |
| Encapsulamiento RBAC | `hasRole(string\|array)` con normalización (ignora espacios, guiones y guiones bajos, por eso `hasRole('superadmin')` equivale a `super_admin`) | `L101-121` |
| Permisos memoizados | `hasPermission($module,$action)` con caché en memoria por petición + `loadMissing('role.permissions')` + fallback a consulta `exists()` | `L26, L128-162` |
| Higiene de datos | Mutador `email` (`strtolower+trim`), accesor `fullName`, auditoría `logOnly(name,email,role_id,suspended_until)` | `L80-95, L28-34` |

**`app/Models/Role.php` (38 líneas)** — `fillable: key, name, description, status` (`L17-22`); `users(): HasMany` (`L24-27`); `permissions(): BelongsToMany(Permission::class,'role_permissions')` (`L34-37`); buscador `byKey(string): ?self` (`L29-32`).

**`app/Models/Permission.php` (26 líneas)** — `fillable: name, module, action` (`L16-20`); `roles(): BelongsToMany` (`L22-25`). La tabla pivote `role_permissions` es el puente del RBAC (única `unique(role_id,permission_id)`, migración `2026_08_30_000002`).

### 2.2. Controladores y Capa de Negocio (C)

**`app/Http/Controllers/UserController.php` (98 líneas).** Recibe `UserService` por inyección (`__construct(private UserService $users)`, `L18`) y mantiene los métodos delgados:

```php
public function store(StoreUserRequest $request): RedirectResponse   // L45-56
{
    $isSuperAdmin = auth()->user()->hasRole('super_admin');          // L47
    $roleId = $this->users->resolveRoleId(                           // L48-51
        $request->input('role_id') !== null ? (int) $request->input('role_id') : null,
        $isSuperAdmin
    );

    $this->users->createUser($request->validated(), $roleId);        // L53

    return redirect()->route('users.index')->with('success', 'Usuario registrado correctamente.');
}
```

`edit/update/destroy` usan Route Model Binding (`edit(User $user)` `L61`, `update(... User $user)` `L71`, `destroy(User $user)` `L93`); `update` preserva el rol actual ante no-superadmin (`resolveRoleId(..., $user->role_id)`, `L74-78`); `destroy` hace borrado lógico (`$user->delete()`, `L95`). Nota de arquitectura: la protección de acceso vive en las rutas (`check_permission`); el controlador no implementa `HasMiddleware` (solo `TransactionController` lo hace).

**`app/Services/UserService.php` (140 líneas)** — el desacoplamiento real de la lógica de negocio:

```php
public function resolveRoleId(?int $requestedRoleId, bool $isSuperAdmin, ?int $currentRoleId = null): int  // L31-42
{
    if ($isSuperAdmin && $requestedRoleId !== null) {
        return $requestedRoleId;   // solo el SuperAdmin puede asignar roles
    }

    if ($currentRoleId !== null) {
        return $currentRoleId;     // los demás conservan el rol existente
    }

    return $this->lectorRole()->id; // altas de no-admin caen a lector
}
```

Completan el servicio `lectorRole()` (`firstOrCreate(['key'=>'lector'])`, `L19-29`), `createUser()` (`L47-60`), `updateUser()` —que solo toca `password` si viene no vacío (`L78-80`)— y la pareja de suspensiones por multas `syncSuspension/recalculateSuspension` (`L95-139`, con centinela `farFuture()` `2099-12-31` para suspensiones permanentes).

**`app/Http/Controllers/Auth/AuthenticatedSessionController.php` (56 líneas).** Login: normaliza el email a minúsculas (`L30-34`), autentica (`$request->authenticate()`, `L36`), **regenera el ID de sesión** anti-fijación (`$request->session()->regenerate()`, `L38`) y redirige al destino intentado (`L40`). Logout: `Auth::guard('web')->logout()` + `session()->invalidate()` + `session()->regenerateToken()` (`L48-52`).

**`app/Http/Controllers/Auth/RegisteredUserController.php` (61 líneas).** El registro público **siempre** asigna `lector` (`Role::firstOrCreate(['key'=>'lector'])`, `L34-41`; `'role_id' => $lectorRole->id`, `L52`), dispara `event(new Registered)` (`L55`), inicia sesión (`L57`), regenera la sesión (`L59`) y redirige al dashboard (`L61`).

**FormRequests — validación fuera del controlador.** `StoreUserRequest.php:31-41`: `name/last_name required`, segundos nombres `nullable`, `cedula/email` con `unique()->withoutTrashed()`, `password required|min:8|confirmed`, `role_id required|exists:roles,id`. `UpdateUserRequest.php:31-41`: idéntico salvo `unique()->ignore(route('user')->id)` y `password nullable|confirmed` (permite editar sin cambiar la clave). `authorize()` retorna `true` en ambos (`L19-22`) porque la autorización real la ejercen los middlewares de ruta. `RegisterUserRequest` es más estricto en nombres y no acepta `role_id` (lo fuerza el controlador).

### 2.3. Vistas (V)

**`resources/views/users/`** — `index` (tabla + paginación + banners), `create` y `edit` (formularios):

- Banners institucionales reutilizables (`index.blade.php:4-10`):
```blade
@if (session('success'))
    <x-alert type="success" :message="session('success')" />
@endif
```
`components/alert.blade.php:1-27` pinta verde esmeralda con check (`M5 13l4 4L19 7`) o rojo con icono de alerta, mismo lenguaje visual que el resto de módulos.
- Acciones gateadas por permiso, sin directivas `@can` (no hay Gates definidos; se usa el modelo):
```blade
@if (Auth::user()->hasPermission('users', 'create'))  {{-- index.blade.php:24 --}}
```
- Formularios con `@csrf` + `@method('PUT'/'DELETE')`, valores `old('campo')` / `old('campo', $user->campo)` y `<x-input-error>` por campo; el selector de rol solo se muestra a `hasRole('superadmin')` (`create:94`, `edit:80`) y el resto recibe `hidden role_id` del lector.
- Insignias de rol por slug (`index:68-95`): dorada `super/director`, azul `admin/bibliotecario`, gris lector.

**`resources/views/profile/`** — `edit.blade.php:1-43` apila banners `x-alert` (`L11-16`) y cuatro tarjetas sepia: ficha de **solo lectura** (`show-profile-information`: `dl` con los 7 campos), formulario de edición (`autocomplete="off"`, valores desde `$user`), cambio de contraseña y eliminación de cuenta.

---

## 3. Flujo de Seguridad y Control de Accesos

### 3.1. Autenticación (quién eres)

1. `POST /login` → `LoginRequest` valida (`email|password required`) y normaliza el correo → `Auth::attempt()` compara el hash Bcrypt → `session()->regenerate()` (el ID de sesión previo queda inútil: **fijación de sesión neutralizada**).
2. El guard `web` de sesión (`config/auth.php:41-44`, proveedor Eloquent `User`) persiste la identidad en la tabla `sessions` (driver `database`, vida 120 min, `http_only`, `same_site=lax`).
3. `POST /logout` (exige `auth`) → `logout()` + `invalidate()` (destruye la sesión) + `regenerateToken()` (rota el CSRF).
4. Registro y verificación: email verificado vía URL firmada (`signed`), reseteo con broker de expiración 60 min, re-confirmación de contraseña con ventana de 3 h (`password_timeout`).

### 3.2. Autorización (qué puedes hacer) — `CheckPermission`

```php
// app/Http/Middleware/CheckPermission.php:11-20
public function handle(Request $request, Closure $next, string $module, string $action): Response
{
    $user = auth()->user();

    if (! $user || ! $user->hasPermission($module, $action)) {
        abort(403, 'No tiene permisos para realizar esta acción.');
    }

    return $next($request);
}
```

Cada ruta declara su permiso (`check_permission:users,delete`); el middleware resuelve `hasPermission()` contra los permisos del rol (cargados una vez por petición) y **aborta con HTTP 403** ante cualquier carencia —incluido el acceso directo por URL, verificado en vivo (rol `lector` → 403 en `/users/create`). Variantes: `SuperAdminMiddleware` (403 restringido al módulo de roles), `PermissionMiddleware` (formato `modulo.accion` múltiple) y `AdminMiddleware` (redirige al dashboard con error en vez de 403).

---

## 4. Matriz de Cumplimiento de Requisitos Académicos

| Asignación | Requerimiento tradicional (PHP puro/procedural) | Implementación Laravel (este proyecto) | Estado | Por qué supera |
|---|---|---|---|---|
| **1 — POO / BD** | Tabla `usuarios` con columna `rol`; clase `User` con getters | Tablas `users` + `roles` + `permissions` + pivote, FK con `cascade`/`nullOnDelete`, uniques e índices (`users_role_id_idx`); `User` con `hasRole/hasPermission` normalizados y memoizados, cast `hashed`, `Hidden`, `SoftDeletes`; seeders idempotentes (`updateOrCreate/firstOrCreate`) | Supera | Un `ENUM rol` exige `ALTER TABLE` por cada rol nuevo; aquí un `INSERT` basta, con integridad referencial, borrado lógico y auditoría (`activity_log`) |
| **1 — POO / BD** | `password_hash()` manual en cada insert | Cast `'password' => 'hashed'` centralizado: todo `User::create/update` hashea aunque el llamante pase texto plano | Supera | Imposible olvidar el hash en un formulario nuevo |
| **2 — Autenticación** | `session_start()`, `$_SESSION`, `password_verify()`, `header(Location)` | Guard de sesión + `Auth::attempt()`, `session()->regenerate()/invalidate()/regenerateToken()`, `redirect()->intended()` | Supera | Anti-fixation, expiración, HTTP-only y CSRF vienen del framework, no de código ad-hoc |
| **2 — Seguridad** | `isset($_SESSION['user'])` copiado en cada página | Middlewares `auth/guest/verified` + `check_permission` por ruta + `SecurityHeaders` global + `@csrf` en el 100% de formularios con estado | Supera | La protección es declarativa y centralizada; una ruta nueva nace protegida |
| **3 — CRUD** | `SELECT/INSERT/UPDATE/DELETE` con PDO + `while` para tablas | Eloquent (`with('role')`, `paginate(15)` en BD), Route Model Binding, `SoftDeletes`, `FormRequests` con `unique:ignore+withoutTrashed` y `confirmed`, Blade (`@forelse`, `links()`, `x-alert`, `x-input-error`) | Supera | Paginación real en base de datos, validación reutilizable con mensajes en español, borrado reversible |
| **3 — RBAC** | `if ($_SESSION['rol'] == 'admin')` por página | Matriz `roles × permissions` en BD + `resolveRoleId` (solo SuperAdmin asigna) + gates en vistas (`hasPermission/hasRole`) + 403 en middleware | Supera | Permisos granulares por módulo/acción sin tocar código; verificado en vivo (403 a lector, CRUD completo a admin) |

### Deuda técnica conocida (no bloqueante, alcance académico)

1. Throttling de login deshabilitado intencionalmente (`LoginRequest` no-op, `routes/auth.php` sin `throttle`) por conveniencia académica para facilitar las pruebas del sistema — reactivar antes de cualquier despliegue.
2. ~~`UserController` sin `HasMiddleware`~~ ✅ Resuelto: implementa `HasMiddleware` con `check_permission:users,…` por método (defensa en profundidad junto a las rutas).
3. ~~`fines` con acciones literales~~ ✅ Resuelto: normalizado a CRUD (`read/create/update/delete`; `pay/waive` → `update`) en rutas, vistas, sidebar y `PermissionSeeder`.
4. ~~Credencial seed hardcodeada~~ ✅ Resuelto: `UserSeeder` usa `env('ADMIN_PASSWORD', env('ADMIN_INITIAL_PASSWORD', 'password'))` (compatible con el `.env` actual).
5. ~~Banners inline duplicados~~ ✅ Resuelto: los 14 índices usan `<x-alert>` (quedan `dashboard` y `transactions/show` con bloque propio, fuera del estándar de listados).

Nota: `authorize(): true` delegado a middlewares se mantiene por diseño.
