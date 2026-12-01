# Fase 7 · Limpieza, integridad y cierre

> **Objetivo:** eliminar el legado, fijar la integridad en la base y demostrar
> que el esquema final coincide con el diccionario.
> **Gate:** [G7](../04-plan-de-fases.md#g7--cierre).

---

## F7-T1 · Retirar `locations` y `book_cases`

- **Estado:** `[ ]` · **Depende de:** G6
- **Objetivo:** eliminar el modelo de ubicación física, ya sin uso desde F2.

**Alcance**

1. Verificar que ninguna tabla referencia `book_cases` ni `locations`
   (`book_copies.book_case_id` se eliminó en F2-T4).
2. Eliminar en una migración: `book_cases` y luego `locations`.
3. Borrar:
   - `app/Models/BookCase.php`, `app/Models/Location.php`;
   - `app/Http/Controllers/PhysicalInventory/BookCaseController.php`,
     `LocationController.php`;
   - `app/Http/Requests/PhysicalInventory/*BookCase*`, `*Location*`;
   - rutas `book-cases.*`, `locations.*`;
   - vistas `book-cases/*`, `locations/*`;
   - factories, seeders y tests asociados.
4. Quitar el acordeón **Infraestructura** del sidebar.
5. No tocar `book_copies` (ya migrado).

**Criterios**

- [ ] `/locations` y `/book-cases` devuelven 404.
- [ ] No quedan referencias en `app/`, `routes/`, `resources/`, `database/`.
- [ ] `php artisan migrate:fresh --seed` limpio.
- [ ] Sidebar sin “Infraestructura”.

---

## F7-T2 · Retirar modelos y recursos del legado

- **Estado:** `[ ]` · **Depende de:** G6
- **Objetivo:** que no quede código muerto del modelo de préstamo.

**Alcance**

1. Confirmar que `legacy_fines` ya no tiene FKs activas hacia
   `legacy_transactions`/`legacy_loans` (o resolverlas en la migración).
2. Eliminar tablas archivadas:
   `legacy_fines`, `legacy_transaction_details`, `legacy_transactions`,
   `legacy_loans`, `legacy_reservations`.
3. Borrar modelos: `Loan`, `Reservation`, `Transaction`, `TransactionDetail`,
   `RolePermission` (si sigue sin uso).
4. Borrar `app/Http/Resources/*` si nadie los consume (hoy son huérfanos).
5. Borrar `LoanService` y cualquier referencia.
6. Limpiar `User` (`loans()`, `reservations()`, `transactions()`) y `Book`
   (`loans()`, `reservations()`).
7. Eliminar factories y tests del legado.
8. `grep -rn "Transaction\|Loan\|Reservation\|Fine" app/ routes/ resources/`
   no debe devolver referencias de dominio.

**Criterios**

- [ ] Las 5 tablas `legacy_*` no existen.
- [ ] No hay modelos ni servicios del legado.
- [ ] `composer dump-autoload` sin clases huérfanas.
- [ ] Suite verde.

**Riesgo:** si el dueño pidió conservar historia, exportar `legacy_*` a un
archivo antes de borrar. Documentarlo en el informe.

---

## F7-T3 · `CHECK` de dominios e integridad referencial

- **Estado:** `[ ]` · **Depende de:** F7-T1, F7-T2
- **Objetivo:** que la base impida estados imposibles, no solo la app.

**Alcance**

1. Los 11 `CHECK` de [01 §5](../01-brecha-base-de-datos.md#5-dominios-y-check-a-implementar-011-hoy):
   - `roles.name`, `users.status`, `book_copies.operational_status`,
   - `donations.donation_type|status|currency`,
   - `inspections.result`, `incidents.status`,
   - `sanction_rules.severity|measure_type`, `sanctions.status`.
2. Reglas condicionales:
   - donación `MONETARIA` exige `amount` y `currency`;
   - `duration_days` y `expires_at` solo en `SUSPENSION_TEMPORAL`;
   - sanción cerrada exige `closed_at` + `closed_by_user_id`;
   - `sanctions.incident_id` único.
3. Revisar `onDelete`/`onUpdate` de cada FK contra el diagrama.
4. Tests de integridad con `@group pgsql`:
   - insertar un estado inválido falla;
   - borrar una lectura con inspecciones falla o cascadea según el diagrama
     (definir y documentar).
5. En SQLite, replicar con validaciones de Form Request + tests de aplicación.

**Criterios**

- [ ] `\d+` muestra los `CHECK` en PostgreSQL.
- [ ] Insert inválido rechazado en los 11 dominios.
- [ ] Sin FKs huérfanas (`book_copies.donation_id`, etc.).
- [ ] Documento `01` actualizado.

---

## F7-T4 · Suite completa y cobertura de las 13 RN

- **Estado:** `[ ]` · **Depende de:** F7-T3
- **Objetivo:** demostrar el sistema completo, no solo por módulos.

**Alcance**

1. `php artisan migrate:fresh --seed` en PostgreSQL.
2. `php artisan test --compact` completo.
3. Matriz de cobertura RN-01…RN-13 → test que la demuestra
   (`docs/rewrite/informes/cobertura-rn.md`).
4. Smoke de rutas: script que recorre las rutas `GET` principales con el
   usuario de cada rol y verifica que ninguna devuelve 500.
5. `php -l` de todos los PHP; `vendor/bin/pint --test` (si el proyecto lo usa).
6. Revisar que no queden `TODO`, `FIXME` ni código comentado sin registrar.

**Criterios**

- [ ] 13/13 RN con al menos un test.
- [ ] 0 errores 500 en el smoke.
- [ ] Suite verde y conteo documentado.
- [ ] Sin deuda de tests declarada.

---

## F7-T5 · Regenerar diagramas y actualizar documentación

- **Estado:** `[ ]` · **Depende de:** F7-T4
- **Objetivo:** que el corpus refleje el sistema real.

**Alcance**

1. Volcar el esquema final (`pg_dump --schema-only`) a
   `docs/rewrite/informes/schema-final.sql`.
2. Comparar con `normativa/diccionario-de-datos.md` y corregir el diccionario
   si hubo una decisión aprobada (nunca al revés sin ADR).
3. Actualizar:
   - `01-brecha-base-de-datos.md` → estado final (0 brechas o extensiones);
   - `02-brecha-clases-casos-de-uso-rbac.md` → CU completos;
   - `README.md` → tablero global;
   - `07-registro-de-progreso.md`.
4. Si el diagrama de BD debe reflejar extensiones aprobadas, actualizar el
   `.drawio` fuente en `normativa/fuente-diagramas/` y reexportar el PNG.
   Si no es posible, dejar constancia de la diferencia aprobada en el ADR.
5. Crear tag `rewrite-v1` cuando el gate esté cerrado.

**Criterios**

- [ ] Documentación coherente con el esquema.
- [ ] Diagramas y diccionario sin contradicciones.
- [ ] Tag `rewrite-v1` creado.
- [ ] Informe final de fase.

---

## F7-T6 · Auditoría final esquema ↔ diccionario

- **Estado:** `[ ]` · **Depende de:** F7-T5
- **Objetivo:** prueba automática y repetible de la convergencia.

**Alcance**

1. Crear `tests/Feature/Schema/SchemaAlignmentTest.php` con la lista canónica:
   - 21 tablas + 3 vistas;
   - columnas esperadas por tabla;
   - PK/FK/unique principales.
2. El test consulta `Schema::getColumns()`/`information_schema` y compara.
3. Ignorar explícitamente las extensiones aprobadas en el ADR (lista blanca).
4. Ejecutarlo en PostgreSQL y, con guardas, en SQLite.
5. Generar `docs/rewrite/informes/auditoria-final.md` con el resultado.

**Criterios**

- [ ] El test falla si falta una tabla/columna del diccionario.
- [ ] El test falla si aparece una tabla/columna no declarada.
- [ ] Las extensiones aprobadas están en la lista blanca y documentadas.
- [ ] Auditoría final adjunta.

---

## Gate G7

- [ ] Legado eliminado (tablas, modelos, rutas, vistas, tests).
- [ ] Integridad en base (11 `CHECK` + reglas condicionales).
- [ ] 13/13 RN cubiertas por tests.
- [ ] `SchemaAlignmentTest` verde.
- [ ] Documentación y diagramas alineados.
- [ ] Tag `rewrite-v1`.
