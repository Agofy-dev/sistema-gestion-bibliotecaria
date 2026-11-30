# Fase 3 · Donantes y donaciones — Cierre y gate G3

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Base:** `develop` @ `fc0c850`
- **Gate:** **G3 — APROBADO**
- **Tareas:** 7/7 (`F3-T1` … `F3-T7`)

---

## 1. Punto de partida

El worktree de la fase se creó sobre una punta antigua de `develop`
(`44c286d`, 92 commits por detrás). La rama `rewrite/f3-donaciones` no tenía
commits propios, por lo que se avanzó a `develop` @ `fc0c850` antes de tocar
código. El handoff P0/F0/F1/F2 y los marcadores de UI se verificaron en esa
base. Suite inicial: **336/336**, 897 aserciones.

> Entorno: la verificación inicial se hizo sobre SQLite. Después se montó un
> PostgreSQL 17.12 temporal en `clementine` y se repitieron migraciones,
> constraints, backfill y la suite completa. Detalle:
> [`F3-verificacion-postgresql.md`](F3-verificacion-postgresql.md).

---

## 2. Tareas cerradas

| Tarea | Resultado | Commit de código |
|---|---|---|
| F3-T1 | `donors` alineada al ER (`donor_type/phone/email`, sin `status`/`disable`, CHECK pgsql) | `1002532` |
| F3-T2 | Tabla `donations` con FKs, índices y CHECK de dominio/moneda | `0475e71` |
| F3-T3 | Modelos `Donor`/`Donation`, scopes, casts, auditoría y factories | `a66c0e5` |
| F3-T4 | `DonationController`, requests, 5 rutas y `DonationService` | `bd9d4be` |
| F3-T5 | Vistas `donations.*`, sidebar Circulación y títulos/breadcrumbs | `8bc3fc7` |
| F3-T6 | FK `book_copies.donation_id`, relación y backfill idempotente | `bac0d2d` |
| F3-T7 | Tests de CU-14, permisos, filtros, vistas y vínculo | `812f218` |

Commits de documentación asociados: `3ab21cb`, `85b297d`, `b196bf4`,
`c40cf9a`, `a9d93a8`, `334b83a`, `aef1a52`, `b49b315`, `8d1f78f`, `6852f37`,
`ca5e3ed`, `caf9d60`, `d37d8bb`, `d940d1e` y el commit de cierre de fase.

---

## 3. Gate G3 — verificación criterio por criterio

### 3.1 `donors` con `donor_type/phone/email`

**APROBADO.** Migración `2026_12_02_000001_align_donors_to_er.php`.

- Columnas verificadas por `PRAGMA table_info(donors)`:
  `donor_type varchar NOT NULL`, `phone varchar NULL`, `email varchar NULL`,
  `name`, timestamps y `deleted_at`.
- `status` y `disable` ya no existen.
- `CHECK donors_donor_type_check` en PostgreSQL; validación equivalente en
  `StoreDonorRequest`/`UpdateDonorRequest` para SQLite.
- Backfill de filas existentes como `PERSONA_NATURAL`.
- Tests: `DonorControllerTest` (15), `DonorTest`.

### 3.2 `donations` con flujo `RECIBIDA → ACEPTADA/RECHAZADA`

**APROBADO.** Migración `2026_12_02_000002_create_donations_table.php`.

- Columnas verificadas: `donor_id`, `registered_by_user_id`,
  `donation_type`, `received_at`, `description`, `observations`, `amount`,
  `currency`, `status`, `decided_by_user_id`, `decided_at`,
  `decision_observations`, timestamps.
- FKs verificadas por `PRAGMA foreign_key_list(donations)`:
  `donor_id → donors`, `registered_by_user_id → users`,
  `decided_by_user_id → users ON DELETE SET NULL`.
- `DonationService::decide()` exige estado `RECIBIDA`, bloquea la fila y
  sella `decided_*`; una segunda decisión devuelve 422.
- Estados y tipos cerrados por constantes y CHECK en PostgreSQL.
- Tests: `DonationControllerTest`, `DonationTest`.

### 3.3 `register_donations` (bibliotecario) y `decide_donations` (director)

**APROBADO.** `routes/web.php`:

```
GET    /donations                  donations.index    check_permission:register_donations
GET    /donations/create           donations.create   check_permission:register_donations
POST   /donations                  donations.store    check_permission:register_donations
GET    /donations/{donation}       donations.show     check_permission:register_donations
PATCH  /donations/{donation}/decide donations.decide  check_permission:decide_donations
```

- `grep -rn "check_permission:[a-z_]*," routes/` → sin resultados (forma de un
  solo permiso).
- Bibliotecario: registra y consulta; recibe **403** al decidir.
- Lector: **403** en índice, alta, creación y detalle.
- Director: hereda `register_donations` y decide.
- Cobertura en `DonationControllerTest`.

### 3.4 `book_copies.donation_id` con FK y backfill

**APROBADO.** Migración `2026_12_02_000003_add_donation_id_to_book_copies.php`.

- FK verificada: `book_copies.donation_id → donations.id ON DELETE SET NULL`.
- Backfill probado con fixture legado:
  - `TRX-LEGACY-DON-1` (con donante) → donación `ACEPTADA`; `LEG-1` y `LEG-2`
    enlazados.
  - `TRX-LEGACY-DON-2` (sin donante) → no mapeable; `LEG-3` queda `NULL`.
- Rollback + nuevo `up()`: sin duplicar donaciones (backfill idempotente).
- La tabla `donations` y las transacciones originales se conservan en `down()`.
- Filas no mapeables documentadas: **1** en el fixture (donante nulo). En
  producción debe auditarse el mismo caso.

### 3.5 CU-14 demostrado de punta a punta

**APROBADO.** Playwright (Chromium) con Director + Bibliotecario, **17/17**
comprobaciones y **0 errores de consola**:

- Crear donante desde `/donors/create`.
- Sidebar **Donaciones** visible para ambos roles.
- `h1` de índice, creación y detalle coincide con `PAGE_TITLES`.
- Bloque monetario oculto/visible según el tipo (Alpine).
- Registrar donación → `Recibida`.
- Director ve el formulario de decisión; justificación obligatoria al rechazar.
- Rechazo registrado y visible con su justificación.
- Bibliotecario no ve el formulario de decisión y sí el aviso de pendiente.
- Índice sin overflow horizontal a 390 px.

### 3.6 Tests verdes

**APROBADO.**

| Comando | Resultado |
|---|---|
| `php artisan test --compact` | **372/372**, 1048 aserciones, 1 risky preexistente |
| `php artisan test --filter="DonationControllerTest\|DonationTest"` | **29/29**, 128 aserciones |
| `php artisan migrate:fresh --seed` | OK |
| `php artisan route:list` | OK, 110 rutas |
| `npm run build` | OK (Vite 8, Tailwind v3) |
| `php artisan view:clear` | OK |
| `vendor/bin/phpunit -c <config-pgsql>` | **372/372**, 1048 aserciones (PostgreSQL 17.12) |

### 3.7 PostgreSQL 17.12

**APROBADO.** Contenedor `ramo-sucre-postgres` en `clementine`
(`postgres:17-alpine`, `100.99.153.61:55432`, bases `ramo_sucre` y
`ramo_sucre_test`).

- `migrate:fresh --seed` completo: 31 migraciones + seeders.
- CHECK/FK inspeccionados en `pg_constraint` / `pg_indexes`.
- 10/10 pruebas de constraints con SQLSTATE esperado.
- Backfill F3-T6 verificado en PostgreSQL (incluida idempotencia).
- Suite completa PostgreSQL: **372/372**, 1048 aserciones.

Se corrigieron dos incompatibilidades reales detectadas por PostgreSQL:

1. Migración F1: `status = 1` sobre una columna boolean (`42883`).
2. Consultas legadas a `users.name`, `users.cedula` y
   `permissions.module/action`, ocultas en SQLite por la interpretación de
   identificadores entre comillas como literales.

Detalle y evidencia: [`F3-verificacion-postgresql.md`](F3-verificacion-postgresql.md).

---

## 4. Observaciones y deuda del gate

1. **PostgreSQL — RESUELTA.** Verificado en PostgreSQL 17.12 (ver §3.7):
   migraciones, CHECK/FK, backfill y suite completa.
2. **RF-12 sin formulario de vínculo.** Solo una donación `BIBLIOGRAFICA` en
   estado `ACEPTADA` puede originar ejemplares. La FK y la relación existen,
   pero el formulario de ejemplares aún no permite elegir donación; la regla
   deberá validarse cuando se exponga ese campo.
3. **Backfill con donante nulo.** Las transacciones `donacion` sin `donor_id`
   no pueden convertirse en donaciones (`donor_id` NOT NULL). Quedan sin
   vínculo y deben auditarse en producción.
4. **`deleted_at` en `donors`.** Se conserva por ADR-0001 D1; es una excepción
   documentada frente al diccionario.
5. **Default de `donor_type` en SQLite.** PostgreSQL retira el default tras el
   backfill; SQLite lo mantiene porque no permite quitarlo sin reconstruir la
   tabla. No afecta la aplicación.
6. **Playwright visual final de P0** sigue pendiente como deuda global, no de
   F3.

---

## 5. Deuda residual

- ~~Validación RF-12 al incorporar ejemplares desde una donación~~ → resuelta
  en el hardening pre-F4 (`a9de26d`).
- ~~Auditar las transacciones `donacion` sin `donor_id`~~ → resuelta con
  `donations:audit-legacy` (`2fe7402`); en producción debe ejecutarse antes de
  F7-T2.
- ~~Playwright visual final P0~~ → resuelto el 2026-11-30 (361/361, 0 fallos;
  `c4acd35`). Queda el visto bueno visual del dueño sobre las capturas.
- Deuda de producto restante: ninguna de G3.

### Adenda · Hardening pre-F4 (2026-11-30)

Se cerraron los tres pendientes declarados al aprobar G3 antes de iniciar F4:

- **RF-12:** selector de donación en ejemplares + validación de servidor +
  procedencia en la ficha (`a9de26d`).
- **Auditoría de legado:** comando `donations:audit-legacy` con CSV y modo
  `--fail-on-findings` (`2fe7402`).
- **P0 visual:** barrido Playwright de 28 rutas autenticadas, 6 móviles y 3 de
  invitado; 361/361, 0 errores de consola (`c4acd35`).

Suite final tras el hardening: **382/382** en SQLite y **382/382** en
PostgreSQL 17.12, 1084 aserciones. Informe:
[`hardening-pre-f4.md`](hardening-pre-f4.md).

---

## 6. Siguiente fase habilitada

**F4 — Lecturas e inspecciones** (`F4-T1`). El gate G3 queda aprobado y F4
está desbloqueada; no se ejecutó en esta sesión. La rama queda limpia y lista
para revisión; no se mergeó a `develop`.
