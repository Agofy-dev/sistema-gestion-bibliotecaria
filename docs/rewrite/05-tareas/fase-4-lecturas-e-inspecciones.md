# Fase 4 · Lecturas en sala e inspecciones

> **Objetivo:** reemplazar el préstamo circulante por el modelo de lectura en
> sala con inspección obligatoria. Es la fase de mayor riesgo del rewrite.
> **Gate:** [G4](../04-plan-de-fases.md#g4--lecturas-e-inspecciones).

⚠️ **Regla de oro:** una lectura = un lector + un ejemplar. No hay lectura
multi-ejemplar, ni vencimiento, ni devolución diaria, ni préstamo externo
(RN-01, RN-02, RN-03).

---

## Esquema objetivo

```sql
readings (
  id,
  reader_user_id INT NOT NULL,        -- FK users.id
  book_copy_id INT NOT NULL,          -- FK book_copies.id
  registered_by_user_id INT NOT NULL, -- FK users.id
  started_at TIMESTAMPTZ NOT NULL,
  finalized_at TIMESTAMPTZ NULL,      -- NULL = lectura activa
  created_at, updated_at
)
-- Una lectura activa por lector y una por ejemplar:
CREATE UNIQUE INDEX readings_active_reader
  ON readings (reader_user_id) WHERE finalized_at IS NULL;
CREATE UNIQUE INDEX readings_active_copy
  ON readings (book_copy_id) WHERE finalized_at IS NULL;
-- Necesario para la FK compuesta de incidents:
UNIQUE (id, book_copy_id)

inspections (
  id,
  reading_id INT NOT NULL,            -- FK readings.id
  inspected_by_user_id INT NOT NULL,  -- FK users.id
  inspected_at TIMESTAMPTZ NOT NULL,
  result VARCHAR(20) NOT NULL,        -- BUENAS_CONDICIONES | CON_DAÑOS
  observations TEXT NULL,
  corrects_inspection_id INT NULL,    -- UNIQUE, FK inspections.id
  created_at, updated_at
)
UNIQUE (id, reading_id)
FOREIGN KEY (corrects_inspection_id, reading_id)
  REFERENCES inspections (id, reading_id)
```

Reglas:
- Una inspección solo puede corregir a una **original** de la **misma lectura**.
- Una inspección se corrige **una sola vez**.
- La inspección **válida** es la que ninguna otra corrige.

---

## F4-T1 · Crear `readings`

- **Estado:** `[ ]` · **Depende de:** G2, F1-T5
- **Alcance**
  1. Tabla con FKs y `UNIQUE (id, book_copy_id)`.
  2. Índices únicos parciales (`WHERE finalized_at IS NULL`). SQLite y
     PostgreSQL los soportan; verificar en ambos.
  3. `started_at` NOT NULL sin default (lo fija el servicio).
  4. Sin `code`, `reading_desk`, `due_date` ni `return_date`.
- **Criterios**
  - [ ] Insertar dos lecturas activas del mismo lector falla a nivel de BD.
  - [ ] Insertar dos lecturas activas del mismo ejemplar falla a nivel de BD.
  - [ ] Insertar una lectura finalizada no colisiona con los índices.
  - [ ] `\d readings` coincide.

---

## F4-T2 · Crear `inspections`

- **Estado:** `[ ]` · **Depende de:** F4-T1
- **Alcance**
  1. Tabla con `reading_id`, `inspected_by_user_id`, `inspected_at`, `result`,
     `observations`, `corrects_inspection_id`.
  2. `CHECK result IN ('BUENAS_CONDICIONES', 'CON_DAÑOS')`.
  3. `UNIQUE (id, reading_id)` y FK compuesta
     `(corrects_inspection_id, reading_id) → inspections (id, reading_id)`.
  4. `corrects_inspection_id` UNIQUE (una corrección por inspección original).
- **Criterios**
  - [ ] Corregir una inspección de otra lectura falla a nivel de BD.
  - [ ] Corregir dos veces la misma inspección falla.
  - [ ] `\d inspections` coincide.

**Nota técnica:** PostgreSQL exige que el par referenciado sea único; de ahí
`UNIQUE (id, reading_id)`. En SQLite también funciona.

---

## F4-T3 · Modelos y vista de disponibilidad

- **Estado:** `[ ]` · **Depende de:** F4-T1, F4-T2

**Alcance**

1. `Reading`: fillable, casts (`started_at`, `finalized_at`), relaciones
   `reader()`, `registeredBy()`, `bookCopy()`, `inspections()`; scopes
   `active()`, `finalized()`; `isActive(): bool`.
2. `Inspection`: fillable, casts, relaciones `reading()`, `inspectedBy()`,
   `corrects()`, `correction()`; scopes `valid()`, `originals()`.
3. Constantes de dominio (`Inspection::RESULT_*`).
4. Crear la vista `v_book_copy_status` (guarda `pgsql`) con la semántica de
   [F2-T7](fase-2-catalogo.md#f2-t7--disponibilidad-derivada-scope-eloquent).
5. Actualizar `BookCopy::available()` para considerar lectura activa e
   inspección válida.
6. Factories `ReadingFactory`, `InspectionFactory`.

**Criterios**

- [ ] `Reading::active()` devuelve solo `finalized_at IS NULL`.
- [ ] `Inspection::valid()` excluye las corregidas.
- [ ] `BookCopy::available()` usa la vista en Postgres y Eloquent en SQLite.
- [ ] Tests unitarios de scopes.

---

## F4-T4 · `ReadingService`

- **Estado:** `[ ]` · **Depende de:** F4-T3
- **Objetivo:** RN-02, RN-03, RN-05, RN-06 en un solo punto.

**Alcance**

```php
register(User $reader, BookCopy $copy, User $registeredBy): Reading
finalize(Reading $reading, User $actor, array $inspection): Reading
```

`register()` valida, en este orden:

1. El lector existe, está `ACTIVA` y conserva `read_in_room` (las sanciones se
   integran en F5-T8).
2. No tiene otra lectura activa (RN-02).
3. El ejemplar está `ACTIVO` y sin lectura activa.
4. Si `is_restricted`, el actor debe ser `director` (RN-06); si no, 403.
5. Crea la lectura con `started_at = now()` dentro de una transacción.
6. Registra en `activity_log` cuando el ejemplar es restringido (RN-07).

`finalize()` delega en `InspectionService` (F4-T5): **no existe finalización sin
inspección** (RN-04). La lectura no vence ni se cierra por horario (RN-03).

**Criterios**

- [ ] Segundo `register()` del mismo lector lanza excepción de dominio (422).
- [ ] Segundo `register()` del mismo ejemplar lanza excepción (422).
- [ ] Bibliotecario sobre restringido → 403; Director → OK.
- [ ] Lector `DESHABILITADA` → rechazo.
- [ ] Test de transacción: si falla la inspección, la lectura no se finaliza.
- [ ] `LoanService` deja de usarse.

---

## F4-T5 · `InspectionService`

- **Estado:** `[ ]` · **Depende de:** F4-T3, F4-T4
- **Objetivo:** RN-04 y la corrección única.

**Alcance**

```php
inspect(Reading $reading, User $inspector, string $result, ?string $observations): Inspection
correct(Inspection $original, User $inspector, string $result, ?string $observations): Inspection
```

1. `inspect()`:
   - la lectura debe estar activa;
   - crea la inspección original;
   - sella `finalized_at = inspected_at` en la misma transacción.
2. `correct()`:
   - la original no debe tener corrección;
   - no se corrige una corrección;
   - la corrección pertenece a la misma lectura;
   - la lectura permanece finalizada.
3. El resultado **no** escribe condición ni disponibilidad en `book_copies`:
   se derivan.
4. Registrar en `activity_log` (RN-07).

**Criterios**

- [ ] Finalizar sin inspección es imposible por diseño.
- [ ] Corrección única por inspección original.
- [ ] Corrección cruzada entre lecturas rechazada.
- [ ] Tests de los 5 casos.

---

## F4-T6 · `ReadingController`, requests y rutas

- **Estado:** `[ ]` · **Depende de:** F4-T4, F4-T5

**Alcance**

```text
GET   /readings              readings.index      manage_readings
GET   /readings/create       readings.create     manage_readings
POST  /readings              readings.store      manage_readings
GET   /readings/{reading}    readings.show       manage_readings
PATCH /readings/{reading}/finalize readings.finalize manage_returns
PATCH /inspections/{inspection}/correct inspections.correct manage_returns
```

1. `StoreReadingRequest`: `reader_user_id`, `book_copy_id`.
2. `FinalizeReadingRequest`: `result`, `observations`.
3. `CorrectInspectionRequest`: `result`, `observations`.
4. El controlador captura excepciones de dominio y las convierte en
   `ValidationException` (422) con mensaje en español.
5. Sin `destroy`: una lectura no se elimina.

**Criterios**

- [ ] Rutas con permisos de un solo argumento.
- [ ] Mensajes de error claros para RN-02/RN-06.
- [ ] 403 para Lector y para Bibliotecario en ejemplar restringido.

---

## F4-T7 · Vistas de lecturas e inspecciones

- **Estado:** `[ ]` · **Depende de:** F4-T6
- **Alcance**
  - `readings/index`: activas/finalizadas, filtros por lector y obra, paginación.
  - `readings/create`: buscador de lector (cédula/nombre) y de ejemplar
    (título/ISBN); aviso de restricción.
  - `readings/show`: datos, cronología de inspecciones, estado derivado,
    formulario de finalización.
  - Formulario de corrección de inspección (solo si es válida y no corregida).
  - Sidebar: “Circulación → Lecturas” reemplaza “Transacciones”.
  - Usar tokens y `x-page-header`, `x-panel`, `x-status-badge`, `x-empty-state`
    de [08 §5](../08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
    Registrar `readings.*` en `PAGE_TITLES` y `BREADCRUMB_MODULES`.
- **Criterios**
  - [ ] Crear → finalizar → corregir en navegador.
  - [ ] La disponibilidad se refleja al instante.
  - [ ] Sin errores de consola.
  - [ ] Playwright del flujo completo.

---

## F4-T8 · Migrar datos y conmutar la circulación

- **Estado:** `[ ]` · **Depende de:** F4-T6, F4-T7
- **Objetivo:** que la app use `readings` y deje de usar `transactions`, sin
  romper `fines` (que se migra en F5).

**Alcance**

1. Comando/migración de datos:
   - por cada `transaction_details` de una transacción `prestamo`:
     crear una `reading` (`reader_user_id = transactions.user_id`,
     `registered_by_user_id = transactions.user_id`,
     `started_at = transaction_date`);
   - si el detalle está `devuelto`: `finalized_at = transactions.return_date` y
     crear inspección `BUENAS_CONDICIONES`;
   - si está `dañado`: inspección `CON_DAÑOS`;
   - si está `perdido`: inspección `CON_DAÑOS` + `book_copies.operational_status = 'PERDIDO'`;
   - transacciones con varios detalles: la primera lectura activa se conserva;
     las demás se crean finalizadas (documentar la decisión).
2. **No** renombrar ni borrar `transactions` todavía: `fines` tiene FKs a
   `transactions`, `transaction_details` y `loans`. Se archivan en F5-T9/F7-T2.
3. Quitar del código: `TransactionController`, `LoanService`, vistas
   `transactions/*`, rutas y tests.
4. Mantener `Fine` funcionando con sus FKs actuales hasta F5.
5. Verificar conteos: detalles migrados = lecturas creadas.

**Criterios**

- [ ] `/transactions` ya no existe; `/readings` sí.
- [ ] Conteo de lecturas = conteo de detalles `prestamo` migrados.
- [ ] `fines` sigue funcionando.
- [ ] No hay referencias a `Transaction` en rutas ni controladores.
- [ ] Informe con filas no mapeadas.

---

## F4-T9 · Tests de reglas RN-02…RN-06

- **Estado:** `[ ]` · **Depende de:** F4-T7, F4-T8
- **Cobertura**
  - [ ] RN-02: segunda lectura activa del mismo lector → 422.
  - [ ] RN-02: segunda lectura activa del mismo ejemplar → 422.
  - [ ] RN-03: lectura sin `finalized_at` sigue activa tras cualquier fecha.
  - [ ] RN-04: finalizar crea inspección y sella `finalized_at`.
  - [ ] RN-04: no existe endpoint de devolución sin inspección.
  - [ ] RN-05/06: restringido solo Director.
  - [ ] Corrección única y de la misma lectura.
  - [ ] Permisos: Lector no accede a gestión.

---

## Gate G4

- [ ] `readings` e `inspections` con índices y FKs correctas.
- [ ] `v_book_copy_status` creada y usada.
- [ ] `transactions*`, `loans`, `reservations` **sin uso** por la aplicación
      (se archivan en F5-T9/F7-T2).
- [ ] RN-02/03/04/05/06 demostradas con tests.
- [ ] Migración de datos verificada por conteos.
- [ ] Sin errores de consola en el flujo completo.
