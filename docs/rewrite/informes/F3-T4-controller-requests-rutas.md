# F3-T4 · `DonationController`, requests y rutas

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commit:** `bd9d4be`
- **Tipo:** controlador + requests + servicio + rutas + tests

## Alcance ejecutado

Rutas de CU-14 con permisos separados:

| Método | Ruta | Nombre | Permiso |
|---|---|---|---|
| GET | `/donations` | `donations.index` | `register_donations` |
| GET | `/donations/create` | `donations.create` | `register_donations` |
| POST | `/donations` | `donations.store` | `register_donations` |
| GET | `/donations/{donation}` | `donations.show` | `register_donations` |
| PATCH | `/donations/{donation}/decide` | `donations.decide` | `decide_donations` |

No existen `edit`, `update` ni `destroy`: la donación no se modifica ni se
elimina; se decide una sola vez.

Componentes:

- `DonationController` en `App\Http\Controllers\Donations`.
- `StoreDonationRequest`: donante activo, tipo, fecha, descripción,
  observaciones; importe/moneda condicionales a `MONETARIA`; importe positivo y
  con máximo dos decimales.
- `DecideDonationRequest`: decisión `ACEPTADA|RECHAZADA`; justificación
  obligatoria al rechazar.
- `IndexDonationRequest`: búsqueda, estado y tipo.
- `DonationService::register()`: crea en `RECIBIDA`, descarta importe/moneda en
  tipos no monetarios.
- `DonationService::decide()`: revalida permiso, bloquea la fila
  (`lockForUpdate`), exige estado `RECIBIDA`, rechaza una segunda decisión con
  422 y sella `decided_by_user_id`/`decided_at`/`decision_observations`. El
  cambio queda auditado por `LogsActivity`.

## Decisiones tomadas

- **Defensa en profundidad:** además del middleware de ruta, el servicio
  revalida `decide_donations` y aborta 403 si se invoca por otra vía.
- **Doble decisión:** se responde 422 (conflicto de estado) y no se sobrescribe
  la decisión original.
- **Importe no monetario:** se normaliza a `NULL` en el servicio para cumplir el
  `CHECK` de PostgreSQL sin obligar al formulario a enviar campos vacíos.
- **Un permiso por ruta:** todas las rutas usan la forma de un argumento
  `check_permission:<código>`, sin el par legado.
- **Fechas:** se acepta cualquier fecha válida; el RF no impone una restricción
  adicional de fecha futura.

## Archivos

- Creados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Controllers/Donations/DonationController.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Requests/Donations/IndexDonationRequest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Requests/Donations/StoreDonationRequest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Http/Requests/Donations/DecideDonationRequest.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/app/Services/DonationService.php`
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/tests/Feature/Donations/DonationControllerTest.php`
- Modificados:
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-6fab33b3-27338a48243d0955/routes/web.php`
- Eliminados: ninguno.

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (7 archivos) | Sin errores |
| `php artisan route:list` | OK; 110 rutas |
| `php artisan test --filter=DonationControllerTest` | **12/12**, 47 aserciones |
| `php artisan test --compact` | **361/361**, 1004 aserciones, 1 risky preexistente |
| `php artisan migrate:fresh --seed` | OK |

Cobertura de la tarea:

- [x] Rutas con un solo permiso (`check_permission:register_donations`).
- [x] `decide` solo con `decide_donations`.
- [x] Bibliotecario recibe 403 al decidir.
- [x] No se decide dos veces (422).
- [x] Transición `RECIBIDA → ACEPTADA/RECHAZADA` y sellos de decisión.
- [x] Donación monetaria exige importe y moneda; rechazo exige justificación.

## Seeders

Ninguno afectado.

## Deuda residual

- Las vistas `donations.index/create/show` se crean en F3-T5; hasta entonces las
  rutas GET renderizan una vista inexistente (los tests de F3-T4 no las visitan).
- El sidebar, `PAGE_TITLES` y `BREADCRUMB_MODULES` se actualizan en F3-T5.
- La cobertura ampliada de filtros y Playwright se cierra en F3-T7.

## Siguiente tarea habilitada

`F3-T5` · Vistas de donaciones y entrada en sidebar.
