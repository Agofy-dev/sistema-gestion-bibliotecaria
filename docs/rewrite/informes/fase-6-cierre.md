# Fase 6 · Cierre — Reportes, historial y experiencia del Lector

- **Fecha:** 2026-11-30
- **Rama:** `rewrite/f6-reportes`
- **Base:** `develop` (`b32d3f5`, F5 mergeada)
- **Gate:** G6

## 1. Tareas y commits

| Tarea | Resultado | Commit |
|---|---|---|
| F6-T1 | Contratos `GeneradorReportes`/`FormateadorReporte` + PDF/Excel | `4f55166` |
| F6-T2 | `ReportController`, rutas, vista, sidebar y auditoría de exportación | `fe0e415` |
| F6-T3 | CU-19: historial por categorías, filtros, detalle saneado y exportación | `bf147e8` |
| F6-T4 | CU-07: `/my-status` aislado y ficha del personal | `894d880` |
| F6-T5 | CU-04/05: catálogo y disponibilidad de solo lectura | `674641f` |
| F6-T6 | Matriz de tests 4×2, historial Excel y Playwright de cinco pantallas | `d5010ca` |

## 2. Gate G6 — criterio por criterio

### 2.1 `GeneradorReportes` + PDF/Excel operativos — **Cumplido**

- Contrato `FormateadorReporte` y servicio sin estado `GeneradorReportes`
  (`app/Services/Reports/`).
- Cuatro tipos: lecturas, acervo, donaciones y sanciones; filtros de fecha,
  estado y entidad relacionada.
- `dompdf/dompdf` 3.1.6 y `phpoffice/phpspreadsheet` 5.12.0, verificados en PHP
  8.5.13. Archivos en `storage/app/reports/` y descarga con eliminación
  posterior.
- Evidencia: `tests/Unit/Services/Reports` (8), `ReportControllerTest`
  (11, incluida la matriz 4×2).

### 2.2 Reportes solo para Director (`manage_reports`) — **Cumplido**

- Rutas `reports.index` y `reports.export` con
  `check_permission:manage_reports`.
- Bibliotecario y Lector reciben 403 (test HTTP y Playwright).
- Evidencia: `tests/Feature/Reports/ReportControllerTest.php`.

### 2.3 Historial consultable (CU-19) con `consult_history` — **Cumplido**

- `/history` con seis categorías, filtros, paginación y exportación PDF/Excel.
- Detalle de cambios con eliminación recursiva de claves sensibles; test
  dedicado de `password`/secretos.
- Evento de cambio de rol visible con su etiqueta «Rol».
- Evidencia: `tests/Feature/Reports/HistoryControllerTest.php` (11).

### 2.4 Perfil del Lector con estado, sanciones y lecturas (CU-07) — **Cumplido**

- `/my-status` filtra siempre por `auth()->id()`; sin parámetro de usuario.
- Muestra cuenta, sanciones vigentes, permisos restringidos, lectura activa,
  últimas cinco lecturas y antecedentes.
- Ficha reutilizable para el personal en `/readers/{user}/status` con
  `manage_readings`; el Lector no puede abrir la de otro (403).
- Evidencia: `tests/Feature/Readers/ReaderStatusTest.php` (9) y capturas
  `mi-estado.png`, `estado-lector-staff.png`.

### 2.5 Lector ve catálogo y disponibilidad (CU-04/05) — **Cumplido**

- `/catalog` y `/catalog/{book}` con `check_permission:consult_catalog`.
- Búsqueda por título/ISBN, autor, categoría y colección; paginación.
- Disponibilidad derivada sin N+1; restringido marcado «Solo consulta con el
  Director»; sin códigos de barras.
- Los tres roles acceden; sin acciones de administración.
- Evidencia: `tests/Feature/Catalog/CatalogControllerTest.php` (9) y capturas
  `catalogo.png`, `catalogo-ficha.png`.

### 2.6 Verificación Playwright de las cinco pantallas — **Cumplido**

Sesiones reales con Director y Lector sobre `http://127.0.0.1:8001`:

| Pantalla | Rol | HTTP | Consola |
|---|---|---|---|
| Reportes | Director | 200 | 0 errores |
| Historial | Director | 200 | 0 errores |
| Catálogo | Director/Lector | 200 | 0 errores |
| Ficha de obra | Director/Lector | 200 | 0 errores |
| Mi estado | Lector | 200 | 0 errores |
| Estado de lector (staff) | Director | 200 | 0 errores |
| Reportes / Historial | Lector | 403 esperado | — |

Capturas versionadas en [`capturas-f6/`](capturas-f6/).

## 3. Suite

- **SQLite `:memory:`:** 528 tests, 519 pasan, 9 omitidos, 1 risky,
  1823 aserciones, **0 fallos**.
- **PostgreSQL 17.12** (`ramo_sucre_test`, guía [`09`](../09-postgres-de-verificacion.md)):
  `migrate:fresh --seed` limpio y suite **528/528**, 1846 aserciones, 1 risky,
  0 fallos (772 s). Los tests `@group pgsql` se ejecutaron realmente.
- `php artisan route:list`: 122 rutas, sin excepciones; 8 rutas nuevas de F6.
- No hay migraciones nuevas en F6; el esquema queda como en F5.

## 4. Observaciones

1. **Validación de formularios:** las tareas F6-T2/F6-T3 redactaban «rango
   inválido → 422». En Blade el rechazo de validación se traduce en 302 +
   errores de sesión (convención del proyecto, igual que el resto de módulos);
   el 422 queda reservado para reglas de negocio con `abort(422)`. Se priorizó
   la consistencia y la UX del formulario; queda documentado para revisión del
   dueño.
2. **Tipo `history`:** es un tipo interno de exportación reutilizado por CU-19;
   no aparece en el selector de CU-18, que conserva los cuatro grupos del RF-18.
3. **Dependencias nuevas:** `composer.json`/`composer.lock` incorporan dompdf y
   PhpSpreadsheet. `composer audit` no reporta avisos para ellas; los 54 avisos
   existentes son de paquetes Symfony/Laravel de la línea base.
4. **Memoria de tests:** `phpunit.xml` fija `memory_limit=512M` porque la carga
   de PhpSpreadsheet supera el límite por defecto de 128 MB en la suite
   completa.
5. **Datos de demostración:** se usaron usuarios/lecturas/sanción temporales
   para Playwright; se retiraron al cerrar la fase y no están versionados.

## 5. Deuda residual

- Indicadores de reporte mínimos según el RF-18; la Dirección puede pedir
  métricas adicionales en una fase posterior.
- No hay generación programada de reportes (fuera del alcance del RF-18).
- Los scripts Playwright fueron ad-hoc; la evidencia versionada son las
  capturas y los tests HTTP. Si se quiere CI de navegador, se puede añadir un
  spec permanente en F7.
- F7 debe retirar `locations`/`book_cases` y los recursos legados; F6 no los
  toca.

## 6. Veredicto

**G6 APROBADO CON OBSERVACIONES** (validación 302 vs 422 y datos de demo
locales). Las cinco pantallas nuevas están operativas, la suite está verde y no
hay bloqueos para F7.

## 7. Siguiente fase habilitada

F7 · Limpieza y cierre. **No ejecutada en esta sesión.**
