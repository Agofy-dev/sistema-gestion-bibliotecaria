# Fase 1 · Identidad, roles y permisos

> **Objetivo:** alinear `users`, `roles`, `permissions` y `role_permissions`
> con el ER lógico, y reemplazar el RBAC de 53 permisos `module.action` por los
> **19 códigos fijos** del RF v1.5.4.
> **Gate:** [G1](../04-plan-de-fases.md#g1--rbac).
> **Estado:** cerrada (2026-11-29) — 320/320 tests, `migrate:fresh --seed` OK.

⚠️ **Esta fase rompe la app mientras esté a medias.** Todos los commits van a la
rama `rewrite/f1-rbac`; no se mergea hasta que el gate esté verde.

---

## Esquema objetivo

```sql
roles (
  id INT PK,
  name VARCHAR(30) UNIQUE NOT NULL,      -- lector | bibliotecario | director
  description VARCHAR(255) NULL,
  created_at, updated_at
)

permissions (
  id INT PK,
  name VARCHAR(60) UNIQUE NOT NULL,      -- consult_catalog, ...
  description VARCHAR(255) NULL,
  created_at, updated_at
)

role_permissions (
  role_id INT NOT NULL,                  -- PK, FK roles.id
  permission_id INT NOT NULL,            -- PK, FK permissions.id
  PRIMARY KEY (role_id, permission_id)
)

users (
  id INT PK,
  first_name VARCHAR(60) NOT NULL,
  middle_name VARCHAR(60) NULL,
  first_surname VARCHAR(60) NOT NULL,
  second_surname VARCHAR(60) NULL,
  identification_number VARCHAR(20) UNIQUE NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  email_verified_at TIMESTAMPTZ NULL,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  status VARCHAR(15) NOT NULL,           -- ACTIVA | DESHABILITADA
  role_id INT NOT NULL,                  -- FK roles.id
  created_at, updated_at
)
```

---

## F1-T1 · Migración de `users`

- **Estado:** `[x]` · **Depende de:** F0-T2 · **Rama:** `rewrite/f1-rbac`
- **Objetivo:** que `users` tenga los nombres, tipos y nulabilidad del ER.

**Resultado (2026-11-29, `4d6e43a`)**

- Migración `2026_11_30_000001_align_users_to_er` aplicada.
- Renombres y `status` textual completados; `telefono` eliminado; `role_id`
  NOT NULL con backfill.
- `suspended_until` y los alias de nombres se conservan **transitoriamente**
  (se retiran en F5 y F1-T6 respectivamente).
- 328/328 tests y `migrate:fresh --seed` correctos.

**Alcance**

1. Renombrar:
   `name → first_name`, `second_name → middle_name`,
   `last_name → first_surname`, `second_last_name → second_surname`,
   `cedula → identification_number`.
2. `identification_number`: `string(20)` + `unique()` (hoy `string(255)`).
3. `status`: de `boolean` a `string(15)` con valores `ACTIVA|DESHABILITADA`;
   backfill `true→ACTIVA`, `false→DESHABILITADA`.
4. `role_id`: backfill de nulos al rol `lector` y luego `NOT NULL`.
5. Según D1/D2: mantener o quitar `deleted_at`, `telefono`, `suspended_until`.
6. Actualizar `User` (`$fillable`, `fullName`, casts, factories), los Form
   Requests y las vistas que usan los nombres viejos. **No** cambiar aún la
   lógica de permisos (eso es F1-T5).

**Archivos**

- `database/migrations/<nuevo>_align_users_to_er.php`
- `app/Models/User.php`
- `app/Http/Requests/StoreUserRequest.php`, `UpdateUserRequest.php`,
  `RegisterUserRequest.php`, `ProfileUpdateRequest.php`
- `database/factories/UserFactory.php`, `database/seeders/UserSeeder.php`
- `resources/views/users/*`, `resources/views/auth/register.blade.php`,
  `resources/views/profile/*`
- Tests de usuarios, registro y perfil.

**Criterios de aceptación**

- [x] `php artisan migrate:fresh` sin errores.
- [x] `PRAGMA table_info(users)` (o `\d users`) muestra los 5 nombres nuevos.
- [x] Ningún `role_id` nulo; FK activa.
- [x] `User::fullName()` sigue funcionando.
- [x] `php artisan test` completo verde (328/328).
- [x] Los alias transitorios están documentados; se retiran en F1-T6.

**Riesgos**

- `renameColumn` requiere Laravel ≥ 11 (nativo). Verificar en el primer intento.
- Cambiar `status` de bool a string rompe comparaciones `if ($user->status)`;
  buscar con `grep -rn "->status" app/`.

---

## F1-T2 · Migración de `roles` y `permissions`

- **Estado:** `[x]` · **Depende de:** F0-T2
- **Objetivo:** 3 roles fijos y catálogo de 19 permisos.

**Alcance**

1. `roles`: mover el valor de `key` a `name` con el mapeo
   `super_admin→director`, `admin→bibliotecario`, `lector→lector`;
   conservar el nombre legible en `description`; eliminar `key`; `name`
   `string(30) UNIQUE`.
2. Quitar `status`/`deleted_at` de `roles` si D1 lo permite.
3. `permissions`: agregar `description VARCHAR(255) NULL`; eliminar
   `module`, `action`, `deleted_at`; `name` `string(60) UNIQUE`.
4. **No** sembrar aquí los 19 permisos; eso es F1-T4.

**Archivos**

- Migración nueva `align_roles_and_permissions_to_er.php`
- `app/Models/Role.php`, `app/Models/Permission.php`
- Referencias a `key` en `User::hasRole()`, seeders, factories y tests.

**Criterios de aceptación**

- [ ] `roles` tiene exactamente 3 filas y `name` único.
- [ ] `permissions` no tiene `module` ni `action`.
- [ ] `User::hasRole('superadmin')` sigue siendo `true` para `director`
      (la normalización se conserva y se amplía).
- [ ] `php artisan migrate:fresh` limpio.

**Nota:** conservar la normalización de `hasRole()` (quita espacios, guiones y
guiones bajos) es obligatorio: hay tests que dependen de ella.

---

## F1-T3 · Migración de `role_permissions`

- **Estado:** `[x]` · **Depende de:** F1-T2
- **Objetivo:** PK compuesta, sin surrogate.

**Alcance**

1. Crear tabla temporal o recrear: `role_id`, `permission_id`, PK compuesta,
   FKs con `cascadeOnDelete`/`cascadeOnUpdate`.
2. Backfill desde la tabla actual.
3. Eliminar `id`, `created_at`, `updated_at`.
4. Ajustar `Role::permissions()` (la tabla pivote sigue llamándose igual, no
   requiere cambios si la PK compuesta está bien).

**Criterios de aceptación**

- [ ] `PRAGMA table_info(role_permissions)` devuelve solo 2 columnas.
- [ ] No hay filas duplicadas (`GROUP BY role_id, permission_id HAVING COUNT(*)>1`).
- [ ] `RoleController` y tests de roles verdes.

---

## F1-T4 · Seeders: roles, permisos y matriz

- **Estado:** `[x]` · **Depende de:** F1-T2, F1-T3
- **Objetivo:** dejar la base sembrada con el RBAC objetivo.

**Alcance**

1. `RoleSeeder`: 3 roles con descripciones institucionales.
2. `PermissionSeeder`: los 19 códigos y su descripción en español.
3. `RolePermissionSeeder`: matriz de [02 §4](../02-brecha-clases-casos-de-uso-rbac.md#4-permisos-objetivo-19).
4. `UserSeeder`: el usuario director conserva todos los permisos; los
   bibliotecarios, los 11 operativos.
5. `DatabaseSeeder`: orden correcto.
6. Limpiar permisos viejos: el seeder debe ser idempotente
   (`updateOrCreate` + `sync`) y eliminar los 53 códigos obsoletos.

**Criterios de aceptación**

- [ ] `php artisan migrate:fresh --seed` deja 3 roles y 19 permisos.
- [ ] `director` tiene 19, `bibliotecario` 11, `lector` 5.
- [ ] Ejecutar el seeder dos veces no duplica filas.
- [ ] Test que cuenta permisos por rol.

**Riesgo:** si un usuario queda sin rol tras la migración, el login debe seguir
funcionando pero sin permisos; documentarlo.

---

## F1-T5 · Adaptar autorización, rutas y sidebar

- **Estado:** `[x]` · **Depende de:** F1-T4
- **Objetivo:** que toda la app use los 19 códigos.

**Alcance**

1. `CheckPermission::handle(Request, Closure, string $permission, ?string $action = null)`
   con la transición descrita en [03 §5.2](../03-arquitectura-y-convenciones.md#52-transición-f1-t5).
2. `User::hasPermission(string $permission, ?string $action = null)`:
   - si `$action` es null, `$permission` es el código nuevo;
   - si no, construir `module.action` para compatibilidad temporal.
3. Reescribir **todas** las rutas de `routes/web.php` con un solo argumento.
4. Actualizar `resources/views/layouts/sidebar.blade.php` y
   `navigation.blade.php`.
5. Actualizar `AdminMiddleware`/`SuperAdminMiddleware` si dependen de `key`.
6. No tocar la lógica de negocio; solo autorización.

**Criterios de aceptación**

- [ ] `php artisan route:list` sin errores.
- [ ] `grep -rn "check_permission:[a-z_]*," routes/` sin resultados.
- [ ] Ninguna vista usa `hasPermission('modulo', 'accion')`.
- [ ] Tests de RBAC actualizados y verdes.
- [ ] Un `lector` recibe 403 en `/users`, `/roles`, `/sanctions`; 200 en
      `/books` (cuando F6-T5 lo habilite, hoy puede seguir en 403 y el test lo
      refleja).

---

## F1-T6 · CRUD de usuarios, roles y permisos

- **Estado:** `[x]` · **Depende de:** F1-T1, F1-T5
- **Objetivo:** que la UI refleje el nuevo modelo y las reglas del RF.

**Alcance**

1. **Usuarios:** formularios con `first_name`, `middle_name`, `first_surname`,
   `second_surname`, `identification_number`, `status` (select
   ACTIVA/DESHABILITADA), `role_id` (solo 3 roles). Listado y ficha con los
   nombres nuevos.
2. **Roles:** el RF fija 3 roles. Eliminar `create/store/destroy`; conservar
   `index`, `edit`, `update` (descripción + permisos). Proteger `director`
   contra edición destructiva.
3. **Permisos:** catálogo fijo. Eliminar `create/store/edit/update/destroy`;
   conservar `index` (solo lectura). La asignación se hace desde Roles.
4. Actualizar rutas, controladores, requests, vistas y tests.
5. Sidebar: “Administración” conserva Usuarios, Roles y Permisos.

**Criterios de aceptación**

- [ ] `/users` lista y edita con los campos nuevos.
- [ ] `/roles` solo permite editar los 3 roles.
- [ ] `/permissions` es solo lectura.
- [ ] Rutas eliminadas devuelven 404.
- [ ] Tests de `UserController`, `RoleController`, `PermissionController`
      actualizados y verdes.
- [ ] Verificación Playwright de las 3 pantallas (sin errores de consola).

**Riesgo:** los tests actuales esperan CRUD completo de roles/permisos. Se
reescriben según el RF, no se “ajustan” para que pasen.

---

## F1-T7 · Login de cuentas deshabilitadas

- **Estado:** `[x]` · **Depende de:** F1-T1, F1-T6
- **Objetivo:** RF-02: una cuenta `DESHABILITADA` no inicia sesión; una sanción
  **no** la deshabilita.

**Alcance**

1. En `LoginRequest::authenticate()` (o en el controlador, tras `Auth::attempt`),
   verificar `status === 'ACTIVA'`.
2. Si está deshabilitada: cerrar la sesión recién creada y devolver un error
   genérico de credenciales (no revelar el estado).
3. Ignorar `suspended_until` (si D1 decidió conservarla, queda como dato
   histórico sin efecto sobre el login).
4. Tests: cuenta activa entra; deshabilitada no; sanción vigente no bloquea.

**Criterios de aceptación**

- [ ] Test `AuthenticationTest` cubre los 3 casos.
- [ ] No se filtra si el correo existe o no.
- [ ] `php artisan test --filter=Auth` verde.

---

## Gate G1

- [ ] 3 roles y 19 permisos sembrados.
- [ ] Sin rutas con `check_permission` de dos argumentos.
- [ ] `lector` puede consultar catálogo (cuando F6-T5 esté) y su estado.
- [ ] `bibliotecario` no administra usuarios ni sanciones.
- [ ] `director` tiene los 19.
- [ ] Login bloquea deshabilitadas.
- [ ] Suite de F1 verde.
