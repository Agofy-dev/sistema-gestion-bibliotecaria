# F6-T4 · CU-07 · Estado del lector

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f6-reportes`
- **Commit(s):** `894d880`

## Alcance ejecutado

1. `GET /my-status` (`my-status`) con `check_permission:consult_own_status`.
   El controlador usa siempre `auth()->user()`; la ruta no recibe parámetros de
   usuario.
2. `ReaderStatusService` resuelve, en una sola pasada:
   - estado de la cuenta (`ACTIVA`/`DESHABILITADA`);
   - sanciones `VIGENTE` con medida, motivo y vigencia;
   - permisos restringidos actualmente;
   - lectura activa (obra, ejemplar, inicio, responsable);
   - últimas cinco lecturas finalizadas;
   - antecedentes de sanciones levantadas/cumplidas.
3. Componente reutilizable `x-reader-status` usado por `/my-status` y por la
   ficha del personal `GET /readers/{user}/status` (`readers.status`,
   `check_permission:manage_readings`). El Lector no puede abrir la ficha de
   otro lector.
4. Enlaces «Mi estado» en el sidebar y en el dropdown de cuenta; enlace
   «Estado» en la gestión de usuarios y en el listado de lecturas.
5. `my-status` y `readers.status` registrados en `PAGE_TITLES`; migas explícitas
   en `AppLayout::breadcrumbs()`.
6. Vistas con `x-page-header`, `x-panel` y `x-status-badge`; textos
   institucionales en español.

## Decisiones tomadas

- **Reutilización por componente:** la ficha del personal y «Mi estado» comparten
  exactamente el mismo componente; solo cambia el controlador que resuelve el
  usuario. Así se evita duplicar la presentación de sanciones y lecturas.
- **Aislamiento:** `/my-status` no acepta `id` ni `user`; el filtro es
  `auth()->id()`. La ruta del personal exige `manage_readings`, permiso que el
  Lector no posee (test de 403).
- **Datos derivados, no columnas:** las restricciones se calculan con
  `User::activeRestrictions()` (vista/consulta de sanciones vigentes), no se
  escriben en `users`; una sanción levantada deja de restringir de inmediato.
- **Antecedentes:** se muestran las sanciones cerradas (máximo 10) para cumplir
  RF-07 sin eliminar información histórica.

## Archivos

- **Creados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Readers/ReaderStatus.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Readers/ReaderStatusService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Readers/MyStatusController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Readers/ReaderStatusController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/components/reader-status.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/my-status/index.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/readers/status.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Readers/ReaderStatusTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f6/mi-estado.png`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f6/estado-lector-staff.png`
- **Modificados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/navigation.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/readings/index.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/users/index.blade.php`
- **Eliminados:** ninguno.

## Verificación

- `php -l` en servicios, controladores y test: sin errores.
- `php artisan route:list --name=my-status` y `--name=readers.status`: ambas
  rutas presentes.
- `migrate:fresh --seed`: no aplica; la tarea no crea migraciones.
- `php artisan test --compact`: **517 tests, 508 pasan, 9 omitidos, 1 risky,
  1702 aserciones, 0 fallos**. Estado del lector: 9/9.
- `npm run build`: OK (57,17 kB CSS; se reconstruyó para incluir las clases de
  las vistas nuevas y comprobar el layout real).
- Playwright (Chromium):
  - Lector: `/my-status` muestra cuenta ACTIVA, sanción vigente con medida
    «Suspensión temporal», motivo, vencimiento, permiso restringido, lectura
    activa y una lectura finalizada;
  - el dropdown de cuenta expone «Mi estado»;
  - Director: `/readers/3/status` renderiza «Estado del lector» con la misma
    ficha;
  - **0 errores de consola**;
  - capturas: [`capturas-f6/mi-estado.png`](capturas-f6/mi-estado.png) y
    [`capturas-f6/estado-lector-staff.png`](capturas-f6/estado-lector-staff.png).

## Seeders

No se modificaron seeders. Para la verificación visual se crearon datos de
demostración en la BD local (lector, lectura, sanción) que no forman parte del
repositorio.

## Deuda residual

- El componente muestra las sanciones y lecturas, pero no permite al Lector
  solicitar una revisión; el RF-07 no lo contempla.
- La ficha del personal no está enlazada desde la ficha de lectura individual
  (`readings.show`), solo desde el listado; se puede añadir en F7 si el dueño lo
  considera necesario.

## Siguiente tarea habilitada

F6-T5 · CU-04/CU-05 · Catálogo y disponibilidad para el Lector.
