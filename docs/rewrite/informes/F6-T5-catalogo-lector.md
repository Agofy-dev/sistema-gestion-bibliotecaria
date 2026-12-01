# F6-T5 · CU-04/CU-05 · Catálogo y disponibilidad para el Lector

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f6-reportes`
- **Commit(s):** `674641f`

## Alcance ejecutado

1. Rutas de solo lectura:
   - `GET /catalog` (`catalog.index`), búsqueda por título/ISBN, autor,
     categoría y colección;
   - `GET /catalog/{book}` (`catalog.show`), ficha bibliográfica y
     disponibilidad.
   Ambas con `check_permission:consult_catalog`.
2. Disponibilidad derivada con `check_permission:consult_availability`:
   - número de ejemplares disponibles;
   - ejemplar restringido marcado «Solo consulta con el Director»;
   - sin códigos de barras ni datos internos;
   - una copia con lectura activa o última inspección `CON_DAÑOS` no se muestra
     como disponible.
3. Se reutiliza `BookService::filteredQuery()` para la búsqueda y se añadió
   `BookService::copiesWithAvailability()` para resolver la disponibilidad de
   toda la ficha en una sola consulta (sin N+1).
4. Índice y ficha con `x-page-header`, `x-panel`, `x-empty-state` y
   `x-action-link`, sin acciones de administración.
5. Enlace **Catálogo** en el acordeón Acervo, visible para los tres roles;
   `catalog.*` registrado en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
6. `BookCopy::isAvailableFromSnapshot()` reutiliza los atributos calculados por
   la consulta (`active_reading_id`, `last_inspection_result`).

## Decisiones tomadas

- **Una sola consulta para la ficha:** la lectura activa y la última inspección
  válida viajan como subconsultas correlacionadas. El test comprueba el número
  de ejemplares y el conteo de disponibles sin consultas por fila.
- **Permiso de disponibilidad separado:** `consult_catalog` abre la ficha; si el
  rol perdió `consult_availability`, la ficha sigue disponible pero la sección
  de disponibilidad se sustituye por un aviso. Un Lector con una sanción vigente
  que retira `consult_availability` ve exactamente ese comportamiento (se
  verificó en la BD local con la sanción de F6-T4).
- **Sin datos internos:** no se muestra `barcode` ni procedencia; los tests
  comprueban que el código no aparece en el HTML.
- **Restringido ≠ no disponible:** un ejemplar `is_restricted` puede estar
  disponible, pero se marca «Solo consulta con el Director» (RN-05/RN-06). El
  conteo lo incluye; la autorización efectiva la valida el Director al registrar
  la lectura.

## Archivos

- **Creados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Http/Controllers/Catalog/CatalogController.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/catalog/index.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/catalog/show.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Catalog/CatalogControllerTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f6/catalogo.png`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/capturas-f6/catalogo-ficha.png`
- **Modificados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/routes/web.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/View/Components/AppLayout.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/resources/views/layouts/sidebar.blade.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/BookService.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/BookCopy.php`
- **Eliminados:** ninguno.

## Verificación

- `php -l` en controlador, servicio, modelo y test: sin errores.
- `php artisan route:list --name=catalog`: 2 rutas.
- `migrate:fresh --seed`: no aplica; la tarea no crea migraciones.
- `php artisan test --compact`: **526 tests, 517 pasan, 9 omitidos, 1 risky,
  1768 aserciones, 0 fallos**. Catálogo: 9/9.
- `npm run build`: OK (57,17 kB CSS) para incluir las clases nuevas.
- Playwright (Chromium, Lectora sin sanciones):
  - `/catalog` muestra el `h1=Catálogo`, la búsqueda y los filtros;
  - búsqueda «Obras completas» deja 1 resultado;
  - ficha con 2 ejemplares, 1 disponible, «En sala» y
    «Solo consulta con el Director»;
  - ningún código de barras en el HTML;
  - **0 errores de consola**;
  - capturas: [`capturas-f6/catalogo.png`](capturas-f6/catalogo.png) y
    [`capturas-f6/catalogo-ficha.png`](capturas-f6/catalogo-ficha.png).

## Seeders

No se modificaron seeders. Los datos de demostración usados para Playwright no
forman parte del repositorio.

## Deuda residual

- La búsqueda es por título/ISBN más filtros exactos de autor, categoría y
  colección; no hay búsqueda de texto libre en observaciones (no lo pide el RF).
- La ficha no muestra la signatura topográfica porque `locations`/`book_cases`
  se retiran en F7.

## Siguiente tarea habilitada

F6-T6 · Tests y verificación Playwright de las pantallas nuevas.
