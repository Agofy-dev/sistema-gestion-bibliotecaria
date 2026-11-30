# F6-T1 · Contratos de reportes + PDF/Excel

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f6-reportes`
- **Commit(s):** `4f55166`

## Alcance ejecutado

1. Se creó el contrato `FormateadorReporte` y el servicio `GeneradorReportes`
   sin estado persistente, sin dependencias de Blade ni HTTP.
2. Se implementaron `FormateadorPdf` (dompdf) y `FormateadorExcel`
   (PhpSpreadsheet) con escritura en `storage/app/reports/`.
3. Se cubrieron los cuatro tipos iniciales del RF-18: `readings`, `inventory`
   (estado del acervo), `donations` y `sanctions`.
4. Filtros comunes: rango de fechas inclusivo, estado del dominio y entidad
   relacionada (lector, obra o donante según el tipo).
5. Se añadió `ReportFile` para nombres únicos y creación del directorio.
6. Se agregaron tests unitarios con `FakeFormateador` y pruebas de PDF/Excel
   reales.

## Decisiones tomadas

- **PDF:** `dompdf/dompdf:^3.1` (3.1.6 instalado) en lugar de
  `barryvdh/laravel-dompdf`. Motivo: el contrato exige que el generador no
  conozca HTTP ni Blade; usar la librería directa evita el wrapper de Laravel y
  reduce el riesgo de incompatibilidad con Laravel 13. Verificado en PHP 8.5.13.
- **Excel:** `phpoffice/phpspreadsheet:^5.12` (5.12.0 instalado), que soporta
  PHP 8.5 y escribe `.xlsx` sin depender de `maatwebsite/excel`.
- **Formato de datos:** un `array` normalizado con `tipo`, `titulo`,
  `descripcion`, `generado_en`, `filtros`, `columnas` y `filas`. El formateador
  no vuelve a consultar la base.
- **Disponibilidad del acervo:** se calcula en la consulta con subconsultas
  correlacionadas (`active_reading_id` y `last_inspection_result`), de modo que
  el número de consultas no crece con los ejemplares. Hay un test que lo
  verifica (máximo 4 consultas con 11 ejemplares).
- **Memoria de la suite:** tras incorporar PhpSpreadsheet, la suite completa
  superó el límite por defecto de 128 MB al cargar las clases de Excel. Se fijó
  `memory_limit=512M` en `phpunit.xml`; con eso `php artisan test --compact`
  vuelve a estar verde.

## Archivos

- **Creados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Reports/FormateadorReporte.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Reports/GeneradorReportes.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Reports/FormateadorPdf.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Reports/FormateadorExcel.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Services/Reports/ReportFile.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/Reports/GeneradorReportesTest.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Services/Reports/FormateadoresTest.php`
- **Modificados:**
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/composer.json`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/composer.lock`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/phpunit.xml`
- **Eliminados:** ninguno.

## Verificación

- `php -l` en los 5 archivos de `app/Services/Reports` y los 2 tests: sin errores.
- `php artisan route:list`: sin excepciones (sin rutas nuevas todavía; llegan en
  F6-T2).
- `migrate:fresh --seed`: no aplica; la tarea no crea migraciones.
- `php artisan test --compact`: **488 tests, 479 pasan, 9 omitidos, 1 risky,
  1565 aserciones, 0 fallos**. Subconjunto de reportes: 8/8.
- `composer audit`: no se reportan avisos para `dompdf/dompdf` ni
  `phpoffice/phpspreadsheet`; los 54 avisos existentes corresponden a paquetes
  de Symfony/Laravel ya presentes en la línea base.
- Playwright: no aplica (sin vistas nuevas).

## Seeders

No se modificaron seeders.

## Deuda residual

- Los indicadores concretos de cada reporte siguen siendo los mínimos
  confirmados por el RF-18; la Dirección puede pedir más en una fase posterior.
- Exportar el historial (CU-19) reutilizará este generador en F6-T3.

## Siguiente tarea habilitada

F6-T2 · `ReportController`, rutas y vistas.
