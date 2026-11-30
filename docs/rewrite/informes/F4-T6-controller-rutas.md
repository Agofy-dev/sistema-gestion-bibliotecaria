# F4-T6 · `ReadingController`, requests y rutas

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas`
- **Commit(s):** `9724dbc`

## Alcance ejecutado

1. Rutas (permisos de un solo argumento):
   - `GET /readings` · `readings.index` · `manage_readings`
   - `GET /readings/create` · `readings.create` · `manage_readings`
   - `POST /readings` · `readings.store` · `manage_readings`
   - `GET /readings/{reading}` · `readings.show` · `manage_readings`
   - `PATCH /readings/{reading}/finalize` · `readings.finalize` · `manage_returns`
   - `PATCH /inspections/{inspection}/correct` · `inspections.correct` · `manage_returns`
2. `ReadingController` con `index`, `create`, `store`, `show`, `finalize`.
3. `InspectionController::correct`.
4. Form Requests: `IndexReadingRequest`, `StoreReadingRequest`,
   `FinalizeReadingRequest`, `CorrectInspectionRequest` (mensajes en español).
5. Las `BusinessRuleException` se convierten en `ValidationException` (422) con
   el campo culpable; los abortos de autorización permanecen 403.
6. Sin `destroy`: una lectura no se elimina.

## Decisiones tomadas

- Autorización solo por middleware de ruta (un código por ruta), sin duplicar
  en `HasMiddleware`, según §2.4 de la arquitectura.
- Los buscadores de `create` son server-side (`reader_search`, `copy_search`),
  sin endpoints JSON ni API: la vista filtra lectores activos y ejemplares
  disponibles.
- `index` admite `search`, `state` (activa/finalizada), `reader` y `book`; la
  búsqueda de lector cubre nombres y cédula; la de obra, título y código de
  barras.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/ReadingController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Circulation/InspectionController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Circulation/IndexReadingRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Circulation/StoreReadingRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Circulation/FinalizeReadingRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Requests/Circulation/CorrectInspectionRequest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Circulation/ReadingControllerTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
- Eliminados: ninguno.

## Verificación

- `php -l`: OK.
- `php artisan route:list --name=readings` y `--name=inspections`: 6 rutas.
- `php artisan test --compact`: **439/439**, 4 skipped esperados, 1255
  aserciones.
- `ReadingControllerTest`: 14 casos (invitados, Lector 403, alta, RN-02 por
  lector y ejemplar, restringido 403/OK, finalización con inspección,
  resultado obligatorio, corrección, corrección única y 403 de Lector).

## Seeders

Sin cambios.

## Deuda residual

- Las vistas `readings.*` llegan en F4-T7: hasta entonces `index/create/show`
  no renderizan (los tests de T6 solo cubren escritura y autorización).

## Siguiente tarea habilitada

F4-T7 · Vistas de lecturas e inspecciones.
