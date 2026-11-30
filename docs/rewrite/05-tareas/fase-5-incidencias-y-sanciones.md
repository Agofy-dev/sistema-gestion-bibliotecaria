# Fase 5 · Incidencias, reglas de sanción y sanciones

> **Objetivo:** sustituir `fines` por el modelo `incidents` → `sanction_rules` →
> `sanctions`, con snapshots y restricciones de permisos.
> **Gate:** [G5](../04-plan-de-fases.md#g5--incidencias-y-sanciones).

⚠️ Reglas clave:
- Solo el **Director** registra incidencias y sanciones y administra reglas
  (RN-10, RN-12).
- Una incidencia **no** genera sanción automáticamente (RN-11).
- Una incidencia genera **como máximo una** sanción (`incident_id UNIQUE`).
- Solo pueden restringirse permisos de nivel **Lector**.

---

## Esquema objetivo

```sql
incidents (
  id,
  reader_user_id INT NOT NULL,
  registered_by_user_id INT NOT NULL,
  occurred_at TIMESTAMPTZ NOT NULL,
  description TEXT NOT NULL,
  observations TEXT NULL,
  reading_id INT NULL,
  book_copy_id INT NULL,
  status VARCHAR(12) NOT NULL,          -- PENDIENTE | SANCIONADA | SIN_SANCION
  created_at, updated_at,
  FOREIGN KEY (reading_id, book_copy_id)
    REFERENCES readings (id, book_copy_id)
)

sanction_rules (
  id, conduct VARCHAR(255) NOT NULL,
  severity VARCHAR(5) NOT NULL,         -- BAJO | MEDIO | ALTO
  measure_type VARCHAR(25) NOT NULL,    -- AMONESTACION | SUSPENSION_TEMPORAL | REPOSICION_EJEMPLAR | BLOQUEO_DEFINITIVO
  duration_days INT NULL,
  is_active BOOLEAN NOT NULL,
  created_at, updated_at
)
sanction_rule_permissions (sanction_rule_id, permission_id)   -- PK compuesta

sanctions (
  id, incident_id INT UNIQUE NOT NULL,
  sanction_rule_id INT NOT NULL,
  decided_by_user_id INT NOT NULL,
  applied_at TIMESTAMPTZ NOT NULL,
  status VARCHAR(10) NOT NULL,          -- VIGENTE | LEVANTADA | CUMPLIDA
  expires_at TIMESTAMPTZ NULL,
  closed_at TIMESTAMPTZ NULL,
  closed_by_user_id INT NULL,
  conduct_snapshot VARCHAR(255) NOT NULL,
  severity_snapshot VARCHAR(5) NOT NULL,
  measure_snapshot VARCHAR(25) NOT NULL,
  duration_days_snapshot INT NULL,
  created_at, updated_at
)
sanction_permissions (sanction_id, permission_id)              -- PK compuesta
```

---

## F5-T1 · Crear `incidents`

- **Estado:** `[ ]` · **Depende de:** G4
- **Alcance**
  1. Tabla con FKs a `users`, `readings` y `book_copies`.
  2. FK compuesta (`reading_id`, `book_copy_id`) → `readings (id, book_copy_id)`.
  3. `CHECK status IN ('PENDIENTE','SANCIONADA','SIN_SANCION')`.
  4. `occurred_at` NOT NULL; `description` NOT NULL.
- **Criterios**
  - [ ] `\d incidents` coincide.
  - [ ] Una incidencia con lectura y ejemplar incoherentes falla por FK.
  - [ ] Una incidencia sin lectura/ejemplar es válida.
  - [ ] Migración reversible.

---

## F5-T2 · Crear `sanction_rules` y su pivote

- **Estado:** `[ ]` · **Depende de:** G4
- **Alcance**
  1. `sanction_rules` con `CHECK` de `severity` y `measure_type`.
  2. `duration_days` obligatorio si `measure_type = 'SUSPENSION_TEMPORAL'`
     (validación + `CHECK` condicional en Postgres).
  3. `sanction_rule_permissions` con PK compuesta y FKs en cascada.
  4. Regla de negocio: solo permisos de nivel Lector pueden asociarse
     (`consult_catalog`, `consult_availability`,
     `consult_institutional_info`, `consult_own_status`, `read_in_room`).
- **Criterios**
  - [ ] `\d sanction_rules` y `\d sanction_rule_permissions` coinciden.
  - [ ] Una regla con permiso de personal se rechaza (validación de aplicación).
  - [ ] Migración reversible.

---

## F5-T3 · Crear `sanctions` y su pivote

- **Estado:** `[ ]` · **Depende de:** F5-T1, F5-T2
- **Alcance**
  1. `sanctions` con `incident_id UNIQUE`, FKs a `sanction_rules` y `users`.
  2. `CHECK status IN ('VIGENTE','LEVANTADA','CUMPLIDA')`.
  3. `sanction_permissions` con PK compuesta.
  4. Regla de cierre: si `status != 'VIGENTE'` y la medida no es suspensión
     temporal vencida → `closed_at` y `closed_by_user_id` obligatorios
     (validación de aplicación; `CHECK` en Postgres).
- **Criterios**
  - [ ] `\d sanctions` coincide.
  - [ ] No se puede crear una segunda sanción para la misma incidencia.
  - [ ] Migración reversible.

---

## F5-T4 · Modelos y `SanctionRuleSeeder`

- **Estado:** `[ ]` · **Depende de:** F5-T1…F5-T3

**Alcance**

1. `Incident`: fillable, casts, relaciones `reader()`, `registeredBy()`,
   `reading()`, `bookCopy()`, `sanction()`; constantes de estado; scope
   `pending()`.
2. `SanctionRule`: fillable, casts (`is_active`), `permissions(): BelongsToMany`,
   `sanctions(): HasMany`; constantes.
3. `Sanction`: fillable, casts de fechas, relaciones `incident()`, `rule()`,
   `decidedBy()`, `closedBy()`, `permissions(): BelongsToMany`; constantes;
   `isActive()`.
4. Factories con estados (`pendingIncident`, `sanctioned`, `activeSanction`,
   `closedSanction`).
5. `SanctionRuleSeeder`: catálogo inicial **técnico** (sujeto a validación
   institucional). Ejemplo:

| Conducta | Gravedad | Medida | Días |
|---|---|---|---|
| Uso indebido de la sala | BAJO | AMONESTACION | — |
| Rayar o marcar un ejemplar | BAJO | AMONESTACION | — |
| Dañar un ejemplar | MEDIO | REPOSICION_EJEMPLAR | — |
| Reincidencia en daños | ALTO | SUSPENSION_TEMPORAL | 30 |
| Sustraer un ejemplar | ALTO | BLOQUEO_DEFINITIVO | — |

**Criterios**

- [ ] Tests unitarios de constantes, relaciones y `isActive()`.
- [ ] Seeder idempotente.
- [ ] El catálogo se marca como provisional en el informe.

---

## F5-T5 · `IncidentController` y vistas

- **Estado:** `[ ]` · **Depende de:** F5-T4, F1-T5
- **Alcance**
  1. Rutas `incidents.index|create|store|show` con
     `check_permission:manage_incidents_sanctions`.
  2. Sin `destroy`: las incidencias no se eliminan.
  3. `StoreIncidentRequest`: lector, fecha, descripción, lectura/ejemplar
     opcionales y coherentes.
  4. Vista `show` con panel “Registrar sanción” (solo si `PENDIENTE`) y botón
     “Cerrar sin sanción” (→ `SIN_SANCION`).
  5. `registered_by_user_id` = Director autenticado, no editable.
  6. `activity_log`.
  7. Usar `x-page-header`, `x-panel`, `x-status-badge`, `x-empty-state` y
     `x-action-link` de [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
     Registrar `incidents.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- **Criterios**
  - [ ] Bibliotecario/Lector → 403.
  - [ ] Director registra y consulta.
  - [ ] Cerrar sin sanción deja `SIN_SANCION` y no crea `sanctions`.
  - [ ] Playwright del alta.

---

## F5-T6 · `SanctionRuleController` y matriz de permisos

- **Estado:** `[ ]` · **Depende de:** F5-T4, F5-T5
- **Alcance**
  1. Rutas `sanction-rules.index|create|store|edit|update` con
     `manage_sanction_rules`.
  2. Formulario con conducta, gravedad, medida, días y **solo los 5 permisos
     de Lector**.
  3. `duration_days` visible/obligatorio solo para `SUSPENSION_TEMPORAL`
     (Alpine).
  4. No se elimina una regla con sanciones: se desactiva (`is_active = false`).
  5. Vista índice con filtros por gravedad/medida/estado.
  6. Usar `x-page-header`, `x-panel` y `x-status-badge` de
     [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
     Registrar `sanction-rules.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- **Criterios**
  - [ ] No se puede asociar un permiso de personal.
  - [ ] Regla inactiva no puede usarse para sancionar.
  - [ ] Tests de validación y autorización.

---

## F5-T7 · `SanctionService`, `SanctionController` y vistas

- **Estado:** `[ ]` · **Depende de:** F5-T4, F5-T6
- **Objetivo:** aplicar, cerrar y consultar sanciones con snapshot.

**Alcance**

```php
apply(Incident $incident, SanctionRule $rule, User $director): Sanction
close(Sanction $sanction, User $director, string $outcome): Sanction
```

1. `apply()`:
   - incidencia `PENDIENTE` y sin sanción;
   - regla `is_active`;
   - copia snapshots (`conduct`, `severity`, `measure`, `duration_days`);
   - `applied_at = now()`, `status = 'VIGENTE'`;
   - `expires_at = applied_at + duration_days` solo si
     `SUSPENSION_TEMPORAL`;
   - copia los permisos restringidos a `sanction_permissions`;
   - marca `incidents.status = 'SANCIONADA'`;
   - todo en una transacción.
2. `close()`:
   - `LEVANTADA` (decisión del Director) o `CUMPLIDA`
     (amonestación/reposición ya cumplidas);
   - sella `closed_at` y `closed_by_user_id`.
3. Comando `sanctions:expire` para suspensiones temporales vencidas:
   `VIGENTE → CUMPLIDA`, **sin** `closed_at` (vence sola).
   Programar en `routes/console.php`.
4. Rutas `sanctions.index|show|store|close` con
   `manage_incidents_sanctions`.
5. Vistas: índice con filtros, detalle con snapshots y permisos restringidos,
   panel de cierre.
6. Usar `x-page-header`, `x-panel`, `x-status-badge` y `x-empty-state` de
   [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
   Registrar `sanctions.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- **Criterios**
  - [ ] Snapshot inmutable aunque la regla cambie después.
  - [ ] `expires_at` solo en suspensión temporal.
  - [ ] Cierre manual sella ambos campos.
  - [ ] Expiración automática deja `closed_at` nulo.
  - [ ] Una incidencia no puede sancionarse dos veces.

---

## F5-T8 · Aplicar restricciones de sanciones vigentes

- **Estado:** `[ ]` · **Depende de:** F5-T7
- **Objetivo:** que una sanción `VIGENTE` retire permisos al Lector.

**Alcance**

1. Vista `v_active_restrictions` (Postgres):
   `sanctions.status = 'VIGENTE'` + `sanction_permissions` + `incidents.reader_user_id`.
2. Equivalente Eloquent `User::activeRestrictions()`.
3. `User::effectivePermissions(): array` = permisos del rol − restricciones
   vigentes.
4. `hasPermission()` consulta los permisos efectivos; memoización por request.
5. `ReadingService::register()` valida `read_in_room` del **lector** con sus
   permisos efectivos (el lector no es el usuario autenticado).
6. La UI muestra “lector restringido” y bloquea el alta de lectura.
- **Criterios**
  - [ ] Lector con sanción que restringe `read_in_room` no puede iniciar lectura.
  - [ ] Al cerrar/expirar la sanción, recupera el permiso.
  - [ ] Solo se restringen permisos de Lector.
  - [ ] Test con sanción `LEVANTADA` y `CUMPLIDA`.

---

## F5-T9 · Archivar `fines` y retirar su módulo

- **Estado:** `[ ]` · **Depende de:** F5-T7
- **Objetivo:** eliminar el modelo monetario sin perder historia.

**Alcance**

1. Renombrar `fines` → `legacy_fines` (conserva datos y columnas).
2. **No** intentar mapear multas a sanciones: no hay incidencia ni regla
   asociada y el RF elimina las multas monetarias. Documentarlo.
3. Eliminar `Fine` model, `FineController`, `StoreFineRequest`,
   `UpdateFineRequest`, `IndexFineRequest`, rutas `fines.*`, vistas
   `fines/*`, `FineResource`, factory, tests.
4. Quitar `fines` del sidebar.
5. Las FKs de `legacy_fines` hacia `transactions`/`loans` se resuelven en
   F7-T2 al archivar esas tablas.

**Criterios**

- [ ] `/fines` devuelve 404.
- [ ] `legacy_fines` conserva el conteo original.
- [ ] No quedan referencias a `Fine` en `app/` ni en `routes/`.
- [ ] Tests de finanzas eliminados; suite verde.

---

## F5-T10 · Tests de RN-10 y RN-11

- **Estado:** `[ ]` · **Depende de:** F5-T8, F5-T9
- **Cobertura**
  - [ ] Solo Director registra incidencia/sanción.
  - [ ] Incidencia sin sanción → `SIN_SANCION`.
  - [ ] Sanción guarda snapshots y permisos.
  - [ ] Una sanción por incidencia.
  - [ ] Cierre `LEVANTADA`/`CUMPLIDA` y expiración automática.
  - [ ] Restricción efectiva sobre `read_in_room`.
  - [ ] Regla inactiva no sanciona.
  - [ ] Permiso de personal no restringible.

---

## Gate G5

- [ ] 5 tablas nuevas con `CHECK` y PK compuestas.
- [ ] Solo Director opera incidencias/sanciones/reglas.
- [ ] RN-10/RN-11 demostradas.
- [ ] `fines` archivada y módulo retirado.
- [ ] Restricciones vigentes aplicadas en autorización.
- [ ] Tests verdes.
