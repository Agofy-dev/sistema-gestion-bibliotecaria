# F6-T6 · Tests y verificación Playwright

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f6-reportes`
- **Commit(s):** `d5010ca`

## Alcance ejecutado

1. Matriz completa de exportación **4 tipos × 2 formatos** por HTTP
   (`readings`, `inventory`, `donations`, `sanctions`; PDF y Excel), con
   verificación de MIME, nombre de archivo y firma binaria (`%PDF` / `PK`).
2. Exportación del historial en PDF y Excel.
3. Se conservan y amplían las pruebas de:
   - permisos de reportes (Director sí; Bibliotecario/Lector 403);
   - filtros de reportes y validación de rango/estado;
   - historial (acceso, filtros, paginación, evento de cambio de rol y datos
     sensibles ocultos);
   - estado del lector (aislamiento por usuario, sanción vigente, restricciones,
     lectura activa, últimas cinco lecturas);
   - catálogo (tres roles, búsqueda, paginación, disponibilidad derivada,
     ejemplar restringido y ausencia de datos internos).
4. Verificación Playwright de las cinco pantallas nuevas con sesiones reales de
   Director y Lector.

## Decisiones tomadas

- La matriz 4×2 se ejecuta en un solo test para que cualquier regresión de un
  formateador o de un tipo de reporte falle de forma explícita.
- La verificación Playwright se separó en dos sesiones (Director y Lector) para
  comprobar los enlaces del sidebar y los 403 de los módulos exclusivos sin
  mezclar cookies.

## Archivos

- **Creados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/docs/rewrite/informes/F6-T6-tests-playwright.md`
- **Modificados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Reports/ReportControllerTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Reports/HistoryControllerTest.php`
- **Eliminados:** ninguno.

## Verificación

- `php -l`: sin errores en los tests modificados.
- `php artisan test --compact` (SQLite): **528 tests, 519 pasan, 9 omitidos,
  1 risky, 1823 aserciones, 0 fallos**.
- PostgreSQL 17.12 (ver [`09`](../09-postgres-de-verificacion.md)):
  `migrate:fresh --seed` en `ramo_sucre_test` y suite **528/528**, 1846
  aserciones, 1 risky, 0 fallos (772 s; los tests `@group pgsql` se ejecutan
  realmente).
- Playwright (Chromium, `http://127.0.0.1:8001`):
  - Director: `/reports`, `/history`, `/catalog`, `/catalog/4`,
    `/readers/3/status` → 200;
  - Lector: `/my-status`, `/catalog`, `/catalog/4` → 200; `/reports` y
    `/history` → 403;
  - **0 errores de consola, 0 page errors y 0 respuestas ≥ 500** en las
    pantallas permitidas;
  - capturas en [`capturas-f6/`](capturas-f6/): `reportes.png`, `historial.png`,
    `mi-estado.png`, `catalogo.png`, `catalogo-ficha.png` y
    `estado-lector-staff.png`.

## Seeders

No se modificaron seeders.

## Deuda residual

- La BD local de desarrollo usó datos de demostración temporales para
  Playwright; se retiraron al cerrar la fase y no están versionados ni se usan
  en tests.
- La validación de formularios Blade sigue devolviendo 302 + errores de sesión
  (no 422); se documenta en F6-T2 como convención del proyecto.

## Siguiente tarea habilitada

Cierre de fase F6 (gate G6). La fase siguiente es F7, que no se ejecuta en esta
sesión.
