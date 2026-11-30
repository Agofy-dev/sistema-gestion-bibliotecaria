# Fase 7 · Limpieza, integridad y cierre — informe de gate G7

- **Fecha:** 2026-11-30
- **Rama:** `rewrite/f7-cierre` (sin merge a `develop`)
- **Fase:** F7 · Limpieza y cierre
- **Tareas:** F7-T1…F7-T6 (6/6)
- **Gate:** G7 — **APROBADO CON OBSERVACIONES** (deuda no bloqueante en §7)

## 1. Tareas completadas

| Tarea | Resultado | Commit de código |
|---|---|---|
| F7-T1 | `locations` y `book_cases` retiradas (tablas, modelos, rutas, vistas, tests, acordeón) | `0c371bb` |
| F7-T2 | 5 tablas legadas, modelos, resources, comandos y tests retirados | `d391d9d` |
| F7-T3 | 11/11 dominios con `CHECK`, 5 FK restrict, condicionales y tests | `f7c5d76` |
| F7-T4 | 13/13 RN, smoke de rutas, suite completa y limpieza de código muerto | `8ca937e`, `e5bbb18` |
| F7-T5 | `v_valid_inspections`, retiro de `suspended_until`, `schema-final.sql` y docs | `172bc18`, `1960793` |
| F7-T6 | `SchemaAlignmentTest` y auditoría final | `e5a7689` |

## 2. Gate G7 — criterio por criterio

### 2.1 Legado eliminado (tablas, modelos, rutas, vistas, tests) ✅

- `locations` y `book_cases` no existen; `/locations` y `/book-cases` → 404.
- `loans`, `reservations`, `transactions`, `transaction_details` y
  `legacy_fines` no existen.
- Modelos `Loan`, `Reservation`, `Transaction`, `TransactionDetail`,
  `RolePermission`, `Location`, `BookCase` eliminados.
- `BookResource`, `UserResource`, `LoanService` y comandos legados eliminados.
- Evidencia: `LegacyCirculationRemovalTest` (4 tests) y
  `PhysicalLocationRemovalTest` (4 tests); `grep -rn "Transaction\|Loan\|Reservation\|Fine" app/ routes/ resources/` sin referencias.

### 2.2 Integridad en base (11 `CHECK` + condicionales) ✅

- 15 constraints en PostgreSQL:
  - 11 dominios: `roles.name`, `users.status`,
    `book_copies.operational_status`, `donations.donation_type|status|currency`,
    `inspections.result`, `incidents.status`,
    `sanction_rules.severity|measure_type`, `sanctions.status`.
  - 4 condicionales: importe/moneda, duración, vencimiento y cierre.
- `sanctions.incident_id` único y `inspections.corrects_inspection_id` único.
- FK alineadas: `book_copies.book_id`, `users.role_id` y `donations.donor_id`
  a `RESTRICT`; `book_copies.donation_id` a `SET NULL`.
- Evidencia: `PostgresIntegrityTest` **22/22**; `pg_constraint` y
  `confdeltype` en [`auditoria-final.md`](auditoria-final.md).

### 2.3 13/13 RN cubiertas por tests ✅

- Matriz completa en [`cobertura-rn.md`](cobertura-rn.md).
- Las 13 reglas tienen al menos un test que las demuestra; RN-09 se agregó en
  F7-T4 (operación a las 03:15).

### 2.4 `SchemaAlignmentTest` verde ✅

- PostgreSQL: **9/9, 155 aserciones**.
- SQLite: **7 pasan, 2 omitidos** (FK/vistas son PostgreSQL).
- Verifica 21 tablas, 3 vistas, columnas exactas, PK, UNIQUE, FK y acciones
  `ON DELETE`, con lista blanca D1/D2.

### 2.5 Documentación y diagramas alineados ✅

- [`schema-final.sql`](schema-final.sql): pg_dump de PostgreSQL 17.12.
- `01-brecha-base-de-datos.md` §0: 21/21 tablas, 3/3 vistas, 11/11 `CHECK`,
  0 brechas.
- `02-brecha-clases-casos-de-uso-rbac.md` §0: 21/21 CU + CU-A01.
- `README.md`: 56/56 tareas.
- Diagramas: el `.drawio` ya declaraba las 3 vistas; el código se alineó al
  diagrama. Las extensiones D1/D2 están en el ADR-0001 y en la lista blanca.
  No se reexportó PNG porque no cambió el modelo dibujado.

### 2.6 Tag `rewrite-v1` ✅

- Creado al cerrar este informe sobre el commit de cierre de F7 en
  `rewrite/f7-cierre`.

## 3. Suite y comandos

| Comando | Resultado |
|---|---|
| `php artisan migrate:fresh --seed --force` (SQLite) | limpio |
| `php artisan migrate:fresh --seed --force` (`ramo_sucre`, PostgreSQL 17.12) | limpio |
| `php artisan migrate:fresh --seed --force` (`ramo_sucre_test`) | limpio |
| `php artisan test --compact` (PostgreSQL) | **520/520, 2077 aserciones, 0 omitted, 0 risky** (~796 s) |
| `php artisan test --compact` (SQLite) | **520 tests, 485 pasan, 35 omitidos, 0 risky, 2001 aserciones** |
| `php -l` (todos los PHP de `app database routes config tests`) | sin errores |
| `route:list` | 108 rutas, sin excepciones |
| Smoke de rutas | 52 rutas × 3 roles = 156 peticiones, 0 respuestas 5xx |
| Playwright final | 9 pantallas con 200, 3 acordeones, 0 errores JS |
| `npm run build` | OK (Vite 8) |

## 4. Playwright final

- `/dashboard`, `/catalog`, `/readings`, `/donations`, `/incidents`,
  `/sanctions`, `/reports`, `/history`, `/users`: **200**.
- Sidebar con 3 acordeones (Circulación, Acervo y Catálogo, Administración),
  sin Infraestructura.
- Consola del navegador sin errores.
- Captura: [`capturas-f7/f7-t6-dashboard.png`](capturas-f7/f7-t6-dashboard.png).

## 5. Trazabilidad

`git log` reconstruye el rewrite completo: tags de fase, reclamos, commits de
código y cierres documentales. F7 produjo 6 tareas con commits atómicos y más
de 20 commits en la rama.

## 6. Bloqueos

Ninguno. La fase no requirió detenerse por contradicciones de normativa.

## 7. Deuda residual

1. **SQLite no aplica `CHECK` ni cambios de FK**: la verificación vinculante es
   PostgreSQL (§3); en SQLite se usan Form Requests y `DomainCatalogTest`.
2. **Pint**: el repo tiene deuda de estilo preexistente; `composer.json` no lo
   ejecuta como gate. Los archivos nuevos de F7 están formateados.
3. **Alias transitorios de `users`**: los formularios siguen usando
   `second_name`, `last_name`, `cedula`; los accessors los mapean a las columnas
   nuevas. No afecta el esquema ni las reglas.
4. **`barcode` e `imagen_portada`**: extensiones D2 aprobadas que no están en el
   diagrama; documentadas en el ADR-0001.

## 8. Siguiente fase

No hay fase siguiente. El rewrite queda listo para revisión del dueño y merge
`--no-ff` de `rewrite/f7-cierre` a `develop`, según el protocolo de merge
([`04 §6`](../04-plan-de-fases.md)).
