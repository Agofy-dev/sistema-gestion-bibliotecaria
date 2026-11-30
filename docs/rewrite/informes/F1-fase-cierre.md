# F1 · Cierre de la fase de identidad y RBAC

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f1-rbac`
- **Commits:** `853c241` (T2–T6), `44ba322` (T7)
- **Tipo:** migraciones, RBAC, controladores y pruebas

## Alcance ejecutado

### F1-T2 · Roles y permisos
- `roles.name` pasa a ser el identificador fijo (`lector`, `bibliotecario`,
  `director`); se eliminan `key` y `status`.
- `permissions.name` pasa a ser el código fijo; se eliminan `module`, `action`
  y el soft delete.
- `description` se conserva/agrega en ambas tablas.

### F1-T3 · Pivote
- `role_permissions` queda con PK compuesta (`role_id`, `permission_id`), sin
  `id` ni timestamps.

### F1-T4 · Seeders
- 3 roles fijos y 19 permisos del RF v1.5.4.
- Matriz: director 19, bibliotecario 11, lector 5.
- `UserSeeder` usa los nuevos campos y el rol director.

### F1-T5 · Autorización
- `CheckPermission` acepta un solo código (y opcionalmente el par legado).
- `User::hasPermission()` consulta el catálogo nuevo, con capa de
  compatibilidad para permisos `module.action` históricos.
- 90 rutas y 103 gates de Blade migrados a los 19 códigos.
- `hasRole()` normaliza y mapea `super_admin→director`,
  `admin→bibliotecario`.

### F1-T6 · Gestión
- Roles: solo `index`, `edit`, `update` (descripción + permisos).
- Permisos: solo `index` (catálogo fijo de lectura).
- Rutas de creación/edición/borrado de roles y permisos eliminadas.
- Vistas de roles/permisos reescritas con el sistema institucional.

### F1-T7 · Login
- Tras `Auth::attempt`, una cuenta con `status != ACTIVA` se desloguea y
  recibe un error de credenciales.
- Pruebas de login activo/deshabilitado.

## Decisiones

1. **Catálogo fijo de 19 permisos**; no se crean permisos desde la UI.
2. **Roles fijos**; no se crean ni eliminan.
3. **Compatibilidad transitoria** en `hasPermission` para instalaciones y
   pruebas con permisos `module.action`. Se retira cuando F7-T6 lo verifique.
4. **`suspended_until`** sigue en `users` hasta F5 (módulo de multas).
5. **Alias de nombres** (`name`, `cedula`, `telefono`) se conservan en el
   modelo para las vistas de usuarios/perfil/registro; no afectan el esquema.
   Se retiran en F7-T5.

## Verificación

| Comprobación | Resultado |
|---|---|
| `migrate:fresh --seed` | OK |
| Matriz de permisos | director 19 · bibliotecario 11 · lector 5 |
| `grep "check_permission:...,..."` | 0 resultados |
| `php artisan test --compact` | **320/320**, 840 aserciones, 1 risky |
| Login deshabilitado | Rechazado |

## Deuda residual

- [ ] Retirar alias de nombres y `telefono` de vistas/requests (F7-T5 o antes).
- [ ] Retirar la capa de compatibilidad `module.action` (F7-T6).
- [ ] Eliminar `suspended_until` en F5.
- [ ] Actualizar `01` al cerrar cada fase.

## Siguiente fase

`F2` · Catálogo bibliográfico (`F2-T1`).
