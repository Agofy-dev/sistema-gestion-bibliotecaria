# Fase 6 · Reportes, historial y experiencia del Lector

> **Objetivo:** cerrar los CU que el modelo exige y hoy no existen: reportes
> (CU-18), información histórica (CU-19), estado del lector (CU-07) y consulta
> de catálogo/disponibilidad por el Lector (CU-04/CU-05).
> **Gate:** [G6](../04-plan-de-fases.md#g6--reportes-historial-y-lector).

---

## F6-T1 · Contratos de reportes + PDF/Excel

- **Estado:** `[ ]` · **Depende de:** G5
- **Objetivo:** implementar el servicio y la interfaz del diagrama de clases.

**Alcance**

```php
namespace App\Services\Reports;

interface FormateadorReporte
{
    /** @return string Ruta absoluta del archivo generado */
    public function formatear(array $datos): string;
}

final class GeneradorReportes
{
    public function generar(string $tipo, array $filtros, FormateadorReporte $formateador): string;
}
```

1. `GeneradorReportes` **sin estado persistente** (nota del diagrama): consulta
   lecturas, acervo, donaciones y sanciones, arma un `array` y delega el
   formato.
2. `FormateadorPdf` y `FormateadorExcel`.
3. Tipos de reporte iniciales: `readings`, `inventory`, `donations`,
   `sanctions`.
4. Filtros por rango de fechas, estado y entidad relacionada.
5. Decisión de librerías (evaluar compatibilidad con PHP 8.5):
   - PDF: `barryvdh/laravel-dompdf` o `dompdf/dompdf`;
   - Excel: `phpoffice/phpspreadsheet` (o `maatwebsite/excel` si se prefiere).
   Registrar la elección en el informe y en `composer.json`.
6. Los archivos se generan en `storage/app/reports/` con nombre único y se
   descargan; no se sirven desde `public/`.

**Criterios**

- [ ] `GeneradorReportes` no conoce Blade ni HTTP.
- [ ] Los 4 tipos generan PDF y Excel válidos.
- [ ] Test unitario con un formateador falso (`FakeFormateador`) que verifica
      que el servicio consulta y delega.
- [ ] Sin consultas N+1 evidentes (`with()`).

---

## F6-T2 · `ReportController`, rutas y vistas

- **Estado:** `[ ]` · **Depende de:** F6-T1
- **Alcance**
  1. Rutas con `check_permission:manage_reports`:
     `GET /reports`, `POST /reports/export`.
  2. `ReportController@index` (selector y filtros) y `@export` (descarga).
  3. `ExportReportRequest`: tipo, formato (`pdf|excel`), rango y filtros.
  4. Vistas `reports/index` con formulario y descripción de cada reporte.
  5. Entrada en el sidebar (según D5) solo para Director.
  6. Registrar en `activity_log` cada exportación (RN-07).
7. Vistas con `x-page-header`, `x-panel` y los campos tokenizados
   ([08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos)).
   Registrar `reports.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- **Criterios**
  - [ ] Bibliotecario/Lector → 403.
  - [ ] PDF y Excel descargan con `Content-Type` correcto.
  - [ ] Filtros vacíos generan el reporte completo.
  - [ ] Rango inválido (`desde > hasta`) → 422.

---

## F6-T3 · CU-19 · Información histórica

- **Estado:** `[ ]` · **Depende de:** G5
- **Objetivo:** que el Director consulte la historia sin tocar la base.

**Alcance**

1. Pantalla `/history` con `check_permission:consult_history`.
2. Fuente principal: `activity_log` (Spatie) + consultas de dominio:
   - lecturas finalizadas,
   - inspecciones (incluidas correcciones),
   - incidencias y sanciones,
   - donaciones decididas.
3. Filtros: fecha, usuario, tipo de evento, entidad.
4. Detalle de cada evento con valores anteriores/nuevos (JSON de
   `properties`), sin exponer `password`, tokens ni datos sensibles.
5. Exportable a PDF/Excel con `GeneradorReportes` (reutiliza F6-T1).
6. Sin edición ni borrado: solo lectura.
7. Usar `x-page-header`, `x-panel`, `x-status-badge` y `x-empty-state` de
   [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
   Registrar `history.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.

**Criterios**

- [ ] Solo Director.
- [ ] No se muestran campos sensibles.
- [ ] Paginación y filtros funcionan.
- [ ] Test de que un evento de cambio de rol aparece.

---

## F6-T4 · CU-07 · Estado del lector

- **Estado:** `[ ]` · **Depende de:** G5
- **Objetivo:** que cada Lector vea su cuenta, sanciones y lecturas.

**Alcance**

1. Página `/my-status` (o sección en el perfil) con
   `check_permission:consult_own_status`.
2. Muestra:
   - estado de la cuenta (`ACTIVA|DESHABILITADA`);
   - sanciones `VIGENTE` con medida, motivo y vigencia;
   - permisos restringidos actualmente;
   - lectura activa (si existe): obra, ejemplar, fecha de inicio;
   - últimas N lecturas finalizadas.
3. Un Lector **solo** ve sus propios datos: el controlador filtra por
   `auth()->id()`; no hay parámetro de usuario.
4. El Bibliotecario/Director pueden ver el estado de un lector desde su ficha
   (reutiliza el componente), pero no desde `/my-status`.
5. Enlace en el dropdown de usuario y en el sidebar.
6. Usar `x-page-header`, `x-panel` y `x-status-badge` de
   [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
   Ruta `my-status`: agregar entrada en `PAGE_TITLES` y caso explícito en
   `AppLayout::breadcrumbs()`.

**Criterios**

- [ ] Un Lector no puede ver datos de otro cambiando la URL.
- [ ] Una sanción vigente aparece con su efecto real.
- [ ] Sin sanción: mensaje “Sin sanciones vigentes”.
- [ ] Playwright del perfil.

---

## F6-T5 · CU-04/CU-05 · Catálogo y disponibilidad para el Lector

- **Estado:** `[ ]` · **Depende de:** F2-T7, F1-T5
- **Objetivo:** cumplir RN-08: el Lector consulta el catálogo y la
  disponibilidad autenticado.

**Alcance**

1. Rutas de solo lectura con `check_permission:consult_catalog`:
   - `GET /catalog` (búsqueda por título, autor, categoría, colección);
   - `GET /catalog/{book}` (ficha).
2. Disponibilidad con `check_permission:consult_availability`:
   - número de ejemplares disponibles (derivado);
   - ejemplar restringido marcado como “solo consulta con el Director”;
   - sin datos internos (códigos, notas de conservación privadas).
3. Reutilizar el diseño de `books/index` pero en modo lectura, sin acciones de
   administración.
4. Enlace “Catálogo” visible para los 3 roles.
5. No duplicar lógica: extraer un `CatalogQuery` o reutilizar `BookService`.
6. Usar `x-page-header`, `x-panel`, `x-empty-state` y `x-action-link` de
   [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
   Registrar `catalog.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.

**Criterios**

- [ ] Lector ve catálogo y disponibilidad (200).
- [ ] Lector no ve botones de edición ni rutas admin.
- [ ] Búsqueda y paginación funcionan.
- [ ] Ejemplar restringido se muestra con su aviso.
- [ ] Tests de permisos para los 3 roles.

---

## F6-T6 · Tests y Playwright

- **Estado:** `[ ]` · **Depende de:** F6-T2…F6-T5
- **Cobertura**
  - [ ] Reportes: 4 tipos × 2 formatos; permisos; filtros.
  - [ ] Historial: acceso, filtros, datos sensibles ocultos.
  - [ ] Estado del lector: aislamiento por usuario.
  - [ ] Catálogo: los 3 roles; disponibilidad correcta.
  - [ ] Playwright: catálogo, ficha, mi estado, reportes, historial.
- **Criterios**
  - [ ] `php artisan test` verde.
  - [ ] Sin errores de consola ni 500 en las 5 pantallas nuevas.
  - [ ] Capturas guardadas en `docs/rewrite/informes/` si el dueño las pide.

---

## Gate G6

- [x] `GeneradorReportes` + PDF/Excel operativos.
- [x] CU-18 y CU-19 solo para Director.
- [x] CU-07 con aislamiento por usuario.
- [x] CU-04/05 operables por el Lector.
- [x] Suite y Playwright verdes.

> **Estado:** G6 aprobado con observaciones el 2026-11-30. Evidencia en
> [`../informes/fase-6-cierre.md`](../informes/fase-6-cierre.md).
