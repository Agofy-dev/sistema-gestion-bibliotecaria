# F5-T4 · Modelos y `SanctionRuleSeeder`

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f5-sanciones`
- **Commit:** `9e3eef7`
- **Estado:** completada

## Alcance ejecutado

1. `app/Models/Incident.php`
   - Constantes `STATUS_PENDIENTE|SANCIONADA|SIN_SANCION` y mapa de etiquetas.
   - Relaciones `reader()`, `registeredBy()`, `reading()`, `bookCopy()`,
     `sanction()`; scopes `pending()`, `sanctioned()`, `withoutSanction()`.
2. `app/Models/SanctionRule.php`
   - Constantes de severidad y medida, mapas de etiquetas.
   - `permissions(): BelongsToMany`, `sanctions(): HasMany`, scope `active()`,
     `isActive()`, `requiresDuration()`.
3. `app/Models/Sanction.php`
   - Constantes `STATUS_VIGENTE|LEVANTADA|CUMPLIDA`.
   - Relaciones `incident()`, `rule()`, `decidedBy()`, `closedBy()`,
     `permissions()`; scope `active()`, `isActive()`, `isTemporarySuspension()`.
4. Factories con estados: `IncidentFactory` (`pendingIncident`, `sanctioned`,
   `withoutSanction`, `forReading`, `forCopy`), `SanctionRuleFactory`
   (`suspension`, `inactive`, `restricting`), `SanctionFactory`
   (`activeSanction`, `closedSanction`, `lifted`, `forIncident`, `fromRule`).
5. `SanctionRuleSeeder` con 5 reglas y `DatabaseSeeder` actualizado.

## Decisiones

- **Catálogo provisional:** las conductas y medidas son las del RF; la
  asignación de permisos restringidos es una propuesta técnica pendiente de
  validación institucional:
  - *Uso indebido de la sala* y *Rayar o marcar un ejemplar*: sin restricciones
    (RF-21 exige que la regla lo refleje de forma expresa).
  - *Dañar un ejemplar* (reposición) y *Reincidencia en daños* (suspensión):
    restringen `read_in_room`.
  - *Sustraer un ejemplar* (bloqueo definitivo): restringe los 5 permisos de
    Lector.
- El seeder es idempotente por `conduct` y sincroniza permisos por nombre, por
  lo que puede re-ejecutarse sin duplicar ni perder filas.
- Se siembra siempre (no solo en local/testing) porque es catálogo de negocio.

## Archivos

- Creados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Incident.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/SanctionRule.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/app/Models/Sanction.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/factories/IncidentFactory.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/factories/SanctionRuleFactory.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/factories/SanctionFactory.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/seeders/SanctionRuleSeeder.php`
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/tests/Unit/Models/SanctionModelsTest.php`
- Modificados:
  - `/Users/alpha/work/sistema-gestion-bibliotecaria/database/seeders/DatabaseSeeder.php`
- Eliminados: —

## Verificación

- `php -l`: sin errores en los 9 archivos.
- `migrate:fresh --seed` (SQLite): 5 reglas y 7 filas de permisos.
- `migrate:fresh --seed` (PostgreSQL 17.12): 5 reglas.
- `SanctionModelsTest`: 7/7 y 40 aserciones en SQLite y PostgreSQL.
- Suite completa SQLite: **459 tests, 451 pasan, 8 omitidos, 1 risky**
  (1 369 aserciones). Los omitidos son `@group pgsql`/vistas.

## Seeders

`SanctionRuleSeeder` (nuevo) registrado en `DatabaseSeeder` después de
`PermissionSeeder`.

## Deuda residual

- Validación institucional del catálogo y de las restricciones propuestas.
- El formulario de reglas llega en F5-T6 y la aplicación efectiva en F5-T8.

## Siguiente tarea habilitada

F5-T5 · `IncidentController` y vistas (solo Director).
