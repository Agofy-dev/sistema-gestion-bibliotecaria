# F1-T1 · Migración de `users`

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f1-rbac`
- **Commit:** `4d6e43a`
- **Tipo:** migración + modelo

## Alcance ejecutado

- Renombres: `name → first_name`, `second_name → middle_name`,
  `last_name → first_surname`, `second_last_name → second_surname`,
  `cedula → identification_number`.
- `identification_number` a `VARCHAR(20)` único.
- `status` de booleano a `VARCHAR(15)` (`ACTIVA|DESHABILITADA`) con backfill.
- `telefono` eliminado (D2).
- `role_id` backfilled y `NOT NULL`.
- `User` actualizado: `$fillable`, `fullName`, activity log y casts.
- Búsquedas de `Transaction` y `Fine` migradas a `first_name/first_surname`.
- Factory y tests de usuarios/actividad actualizados.

## Decisiones transitorias

1. **Alias de nombres** (`name`, `second_name`, `last_name`,
   `second_last_name`, `cedula`, `telefono`) en el modelo, para no romper
   vistas y requests existentes. **F1-T6 los retira.**
2. **`suspended_until`** se conserva hasta F5, cuando el módulo de multas se
   reemplaza por sanciones.
3. `telefono` ya no se persiste; las vistas que lo muestran quedan con valor
   nulo hasta F1-T6.

## Archivos

- **Creado:**
  `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-c03391f7-953aaeb6f464401f/database/migrations/2026_11_30_000001_align_users_to_er.php`
- **Modificados:**
  - `app/Models/User.php`
  - `app/Models/Transaction.php`
  - `app/Models/Fine.php`
  - `database/factories/UserFactory.php`
  - `app/Http/Requests/{StoreUserRequest,UpdateUserRequest,RegisterUserRequest,ProfileUpdateRequest}.php`
  - `tests/Feature/UserControllerTest.php`
  - `tests/Unit/ActivityLogTest.php`

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` | OK |
| `migrate:fresh --seed` | OK (usuario Admin creado, `ACTIVA`, rol 1) |
| `PRAGMA table_info(users)` | 5 nombres nuevos; sin `telefono`; `role_id` NOT NULL |
| `php artisan test --compact` | 328/328, 859 aserciones, 1 risky |

## Deuda residual

- [ ] Retirar los alias de nombres y `telefono` de las vistas/requests en F1-T6.
- [ ] Eliminar `suspended_until` en F5.
- [ ] Actualizar `01` al cerrar la fase.

## Siguiente tarea habilitada

`F1-T2` · Migración de `roles` y `permissions`.
