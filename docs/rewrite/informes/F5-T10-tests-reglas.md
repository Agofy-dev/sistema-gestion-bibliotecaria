# F5-T10 · Tests de RN-10 y RN-11

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `0723ff1`
- **Estado:** completada

## Alcance ejecutado

`tests/Feature/Sanctions/SanctionsBusinessRulesTest.php` (9 casos de aceptación
a través de HTTP y del servicio):

| Caso | Regla |
|---|---|
| Bibliotecario y Lector no registran incidencias ni sanciones | RN-10 |
| Incidencia cerrada sin sanción queda `SIN_SANCION` y sin filas en `sanctions` | RN-11 |
| La sanción conserva snapshots y permisos aunque la regla cambie | RF-20 |
| Una incidencia admite una sola sanción (segundo intento 422) | RF-20 |
| `LEVANTADA` sella cierre y libera la lectura; el lector restringido no puede leer | RN-10 / RF-20 |
| La suspensión vencida pasa a `CUMPLIDA` con `sanctions:expire`, sin sello | RF-20 |
| Una regla deshabilitada no puede aplicarse | RF-21 |
| Un permiso de personal no puede restringirse | RF-20 / RF-21 |
| Un lector sin sanción conserva los 5 permisos de su nivel | RF-20 |

## Decisiones

- Se consolidan las reglas en un archivo de aceptación a través de HTTP (no
  duplicando los tests unitarios de servicio/esquema ya escritos en F5-T1…T9).
- El caso de expiración invoca `Artisan::call('sanctions:expire')` para probar el
  camino real del scheduler, no solo el método del servicio.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Feature/Sanctions/SanctionsBusinessRulesTest.php`
- Modificados: —
- Eliminados: —

## Verificación

- `php -l`: sin errores.
- `SanctionsBusinessRulesTest`: **9/9**, 51 aserciones (SQLite).
- Suite completa SQLite: **480 tests, 471 pasan, 9 omitidos, 1 risky**
  (1 517 aserciones).
- Suite completa PostgreSQL 17.12: ver informe de cierre de fase.

## Seeders

`SanctionRuleSeeder` sembrado en cada caso.

## Deuda residual

- Deuda documentada de la fase: validación institucional del catálogo de reglas,
  observación de RN-04 heredada de F4 y FK de `legacy_fines` hasta F7-T2.

## Siguiente tarea habilitada

F6-T1 · Contratos `GeneradorReportes` / `FormateadorReporte` + PDF/Excel.
