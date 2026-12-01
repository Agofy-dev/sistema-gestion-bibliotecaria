# Fase 3 · Donantes y donaciones

> **Objetivo:** que CU-14 exista como módulo propio, con el flujo de decisión
> del Director y el vínculo con los ejemplares ingresados.
> **Gate:** [G3](../04-plan-de-fases.md#g3--donaciones).

---

## Esquema objetivo

```sql
donors (
  id, donor_type VARCHAR(16) NOT NULL,   -- PERSONA_NATURAL | PERSONA_JURIDICA
  name VARCHAR(200) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(255) NULL,
  created_at, updated_at
)

donations (
  id, donor_id INT NOT NULL,
  registered_by_user_id INT NOT NULL,
  donation_type VARCHAR(14) NOT NULL,    -- BIBLIOGRAFICA | ARTICULOS | MONETARIA
  received_at TIMESTAMPTZ NOT NULL,
  description TEXT NOT NULL,
  observations TEXT NULL,
  amount NUMERIC(14,2) NULL,
  currency VARCHAR(10) NULL,             -- BOLIVARES | DOLARES | EUROS
  status VARCHAR(10) NOT NULL,           -- RECIBIDA | ACEPTADA | RECHAZADA
  decided_by_user_id INT NULL,
  decided_at TIMESTAMPTZ NULL,
  decision_observations TEXT NULL,
  created_at, updated_at
)
```

Reglas: `MONETARIA` exige `amount` + `currency`; las demás no los usan.
Dirección del flujo: `RECIBIDA → ACEPTADA | RECHAZADA` (sin retorno salvo
decisión institucional expresa).

---

## F3-T1 · Migración de `donors`

- **Estado:** `[ ]` · **Depende de:** G2
- **Alcance**
  1. Agregar `donor_type VARCHAR(16) NOT NULL DEFAULT 'PERSONA_NATURAL'`
     (backfill de filas existentes) y luego quitar el default si se desea.
  2. Agregar `phone VARCHAR(30) NULL`, `email VARCHAR(255) NULL`.
  3. Eliminar `status`, `disable` (y `deleted_at` si D1).
  4. `CHECK donor_type IN (...)`.
- **Criterios**
  - [ ] `\d donors` coincide.
  - [ ] Donantes existentes conservan nombre y quedan como `PERSONA_NATURAL`.
  - [ ] `DonorController` y tests actualizados.

---

## F3-T2 · Crear `donations`

- **Estado:** `[ ]` · **Depende de:** F3-T1
- **Alcance**
  1. Tabla con FKs `donor_id → donors`, `registered_by_user_id → users`,
     `decided_by_user_id → users (nullOnDelete)`.
  2. `CHECK` de `donation_type`, `currency`, `status`.
  3. Regla condicional de donación monetaria: `CHECK` (Postgres) o validación
     en Form Request + test (SQLite).
- **Criterios**
  - [ ] `\d donations` coincide con el bloque.
  - [ ] No se puede insertar `MONETARIA` sin monto/moneda.
  - [ ] Migración reversible.

---

## F3-T3 · Modelos `Donor` y `Donation`

- **Estado:** `[ ]` · **Depende de:** F3-T1, F3-T2
- **Alcance**
  - `Donor`: fillable, `donations(): HasMany`.
  - `Donation`: fillable, casts (`amount` decimal:2, `received_at`, `decided_at`),
    constantes `TYPE_*`, `STATUS_*`, `CURRENCY_*`; relaciones `donor()`,
    `registeredBy()`, `decidedBy()`, `bookCopies(): HasMany`.
  - Scopes: `byStatus`, `byType`, búsqueda por donante.
  - Factory y estados (`received`, `accepted`, `rejected`, `monetary`).
- **Criterios**
  - [ ] Tests unitarios de constantes, casts y relaciones.
  - [ ] No hay strings de dominio sueltos en el controlador.

---

## F3-T4 · `DonationController`, requests y rutas

- **Estado:** `[ ]` · **Depende de:** F3-T3, F1-T5
- **Objetivo:** CU-14 con permisos separados.

**Alcance**

1. Rutas:

```text
GET    /donations                 donations.index        register_donations
GET    /donations/create          donations.create       register_donations
POST   /donations                 donations.store        register_donations
GET    /donations/{donation}      donations.show         register_donations
PATCH  /donations/{donation}/decide donations.decide     decide_donations
```

2. **Sin** `edit`, `update` ni `destroy`: la donación no se modifica ni se
   elimina; se decide.
3. `StoreDonationRequest`: reglas condicionales por `donation_type`.
4. `DecideDonationRequest`: `decision` (`ACEPTADA|RECHAZADA`),
   `decision_observations` obligatorio si rechaza.
5. `DonationService::decide()`: valida estado `RECIBIDA`, sella `decided_*`,
   escribe `activity_log`.
6. Un Bibliotecario que intenta decidir recibe 403.

**Criterios**

- [ ] Rutas con un solo permiso (`check_permission:register_donations`).
- [ ] `decide` solo con `decide_donations`.
- [ ] No se puede decidir dos veces.
- [ ] Tests de autorización y de transición de estado.

---

## F3-T5 · Vistas de donaciones y sidebar

- **Estado:** `[ ]` · **Depende de:** F3-T4
- **Alcance**
  - `donations/index`: filtros por estado, tipo y donante; paginación.
  - `donations/create`: formulario condicional (monto/moneda solo si MONETARIA).
  - `donations/show`: detalle + panel de decisión (solo Director) + ejemplares
    vinculados.
  - Entrada en el sidebar (según D5) con `@if(Auth::user()->hasPermission(...))`.
  - Badges de estado con la paleta institucional oficial.
  - Usar `x-page-header`, `x-panel`, `x-status-badge`, `x-empty-state` y
    `x-action-link` de [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos); sin hex sueltos. Registrar `donations.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- **Criterios**
  - [ ] Formulario alterna campos monetarios sin JS complejo (Alpine).
  - [ ] Sin errores de consola.
  - [ ] Verificación Playwright de crear y decidir.

---

## F3-T6 · FK `book_copies.donation_id` y backfill

- **Estado:** `[ ]` · **Depende de:** F3-T2, F2-T4
- **Objetivo:** saber por qué donación ingresó cada ejemplar.

**Alcance**

1. Agregar `donation_id INT NULL` + FK `nullOnDelete`.
2. Backfill desde el legado:
   - `transactions.type = 'donacion'` + `transaction_details.book_copy_id`
     → `book_copies.donation_id`.
   - Crear una `donation` por transacción de donación, con
     `donor_id = transactions.donor_id`, `registered_by_user_id = transactions.user_id`,
     `donation_type = 'BIBLIOGRAFICA'` por defecto, `received_at = transaction_date`,
     `description` derivada del código/observaciones, `status = 'ACEPTADA'`.
3. Verificar conteos antes/después.
4. Documentar en el informe qué filas no pudieron mapearse.

**Criterios**

- [ ] `book_copies.donation_id` con FK.
- [ ] Cada ejemplar históricamente donado apunta a su donación.
- [ ] Las donaciones sin ejemplares siguen existiendo.
- [ ] Rollback posible sin perder el vínculo original (la columna se elimina en
      `down`, no la tabla).

---

## F3-T7 · Tests de CU-14

- **Estado:** `[ ]` · **Depende de:** F3-T5, F3-T6
- **Cobertura**
  - [ ] Bibliotecario registra donación; Director decide.
  - [ ] Bibliotecario no decide (403); Lector no accede.
  - [ ] Donación monetaria exige monto y moneda.
  - [ ] Rechazo exige justificación.
  - [ ] No se decide dos veces.
  - [ ] Ejemplar vinculado a donación.
  - [ ] Búsqueda/filtros.

---

## Gate G3

- [ ] `donors` y `donations` con el esquema objetivo.
- [ ] CU-14 operable de punta a punta.
- [ ] Permisos `register_donations` / `decide_donations` correctos.
- [ ] `book_copies.donation_id` poblado.
- [ ] Tests verdes.
