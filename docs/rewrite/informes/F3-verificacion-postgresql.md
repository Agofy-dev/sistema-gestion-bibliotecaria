# F3 · Verificación PostgreSQL 17.12 (gate G3)

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Host:** `clementine` (tailnet `100.99.153.61`)
- **Contenedor:** `ramo-sucre-postgres` (`postgres:17-alpine`)
- **Puerto:** `100.99.153.61:55432` (solo tailnet)
- **Bases:** `ramo_sucre` (desarrollo) y `ramo_sucre_test` (suite)
- **Commit de compatibilidad:** `f4e20e0`

---

## 1. Infraestructura temporal

| Recurso | Ruta / valor |
|---|---|
| Compose | `/home/alpha/images/ramo-sucre/docker-compose.yml` |
| Variables | `/home/alpha/images/ramo-sucre/.env` (`chmod 600`; password no versionado) |
| Init de base de test | `/home/alpha/images/ramo-sucre/init/01-test-db.sql` |
| Volumen | `ramo_sucre_pgdata` |
| Versión | PostgreSQL 17.12 (x86_64-pc-linux-musl) |

El `.env` local del proyecto (gitignored) se apuntó a `pgsql` /
`100.99.153.61:55432` / `ramo_sucre`. No se commiteó ningún secreto.

---

## 2. Hallazgos corregidos

### 2.1 Migración F1 incompatible con PostgreSQL

`2026_11_30_000001_align_users_to_er.php` hacía:

```sql
CASE WHEN status = 1 THEN 'ACTIVA' ELSE 'DESHABILITADA' END
```

`users.status` es `boolean` en PostgreSQL, por lo que la migración abortaba
con `SQLSTATE 42883` (`operator does not exist: boolean = integer`) e impedía
cualquier `migrate:fresh` en PostgreSQL.

Se cambió a una expresión portable:

```sql
CASE WHEN status THEN 'ACTIVA' ELSE 'DESHABILITADA' END
```

El `down()` también asignaba `1/0` a una columna boolean; ahora usa
`true/false`. No cambia el esquema ni el resultado en SQLite.

### 2.2 SQLite ocultaba columnas inexistentes

SQLite interpreta un identificador entre comillas dobles que no existe como
**literal de texto** (`"name"` → `'name'`). Eso hacía pasar en SQLite consultas
legadas que en PostgreSQL fallan con `SQLSTATE 42703`:

- `FineController`: `User::select(['id', 'name', 'cedula'])->orderBy('name')`.
- `TransactionController`: `User::orderBy('name')`.
- `TransactionControllerTest`: `Permission::where('module', ...)->where('action', ...)`.

Correcciones:

- `FineController` selecciona `id`, `first_name`, `identification_number` y
  ordena por `first_name`; las vistas siguen usando los accesores `name` y
  `cedula` del modelo `User`.
- `TransactionController` ordena por `first_name`.
- El test de permisos crea un rol con `manage_readings` (sin `manage_returns`)
  para verificar el 403 de `transactions.destroy` con el modelo de 19 permisos.

---

## 3. Verificación de esquema

`migrate:fresh --seed` ejecutó las 31 migraciones sin errores y sembró los
seeders (`Permission`, `Role`, `RolePermission`, `User`, `Catalog`).

Columnas confirmadas en PostgreSQL:

- `donors`: `donor_type varchar(16) NOT NULL`, `phone varchar(30) NULL`,
  `email varchar(255) NULL`, `name varchar(200) NOT NULL`, timestamps,
  `deleted_at`; sin `status`/`disable`.
- `donations`: todas las columnas del diccionario, `received_at` y
  `decided_at` con zona horaria, `amount numeric`, `status` default
  `RECIBIDA`.
- `book_copies.donation_id bigint NULL`.

CHECK constraints:

```text
donors_donor_type_check
donations_type_check
donations_status_check
donations_currency_check
donations_amount_check
```

FOREIGN KEYS:

```text
donations_donor_id_foreign              → donors(id)
donations_registered_by_user_id_foreign → users(id)
donations_decided_by_user_id_foreign    → users(id) ON DELETE SET NULL
book_copies_donation_id_foreign         → donations(id) ON DELETE SET NULL
```

Índices: `donations_status_index`, `donations_donation_type_index`,
`donations_received_at_index`, `book_copies_donation_id_index`, y las PK.

---

## 4. Pruebas de constraints

Script transaccional con `SAVEPOINT`/`ROLLBACK TO SAVEPOINT`: **10/10**
comprobaciones, todas con el SQLSTATE esperado.

| Caso | SQLSTATE esperado | Resultado |
|---|---|---|
| `donors.donor_type = 'EMPRESA'` | 23514 | OK |
| `donations.donation_type = 'OTRA'` | 23514 | OK |
| `donations.status = 'PENDIENTE'` | 23514 | OK |
| `donations.currency = 'PESOS'` | 23514 | OK |
| `MONETARIA` sin importe/moneda | 23514 | OK |
| `MONETARIA` con importe 0 | 23514 | OK |
| no monetaria con importe/moneda | 23514 | OK |
| `donor_id` inexistente | 23503 | OK |
| `registered_by_user_id` inexistente | 23503 | OK |
| `book_copies.donation_id` inexistente | 23503 | OK |
| borrar donación deja `book_copies.donation_id = NULL` | — | OK |

---

## 5. Backfill F3-T6 en PostgreSQL

Fixture legado creado tras revertir la migración T6:

- `TRX-LEGACY-DON-1` (con donante) → donación `ACEPTADA`
  “Donación histórica TRX-LEGACY-DON-1”.
- `LEG-1` y `LEG-2` → `donation_id` de esa donación.
- `TRX-LEGACY-DON-2` (sin donante) → no mapeable; `LEG-3` queda `NULL`.
- Rollback + nuevo `up()`: `donations = 1`, sin duplicados; vínculos
  restaurados.

---

## 6. Suites

| Comando | Motor | Resultado |
|---|---|---|
| `php artisan test --compact` | SQLite `:memory:` | **372/372**, 1048 aserciones, 1 risky preexistente |
| `vendor/bin/phpunit -c <config-pgsql>` | PostgreSQL 17.12 (`ramo_sucre_test`) | **372/372**, 1048 aserciones, 1 risky preexistente |
| `php artisan migrate:fresh --seed` | PostgreSQL 17.12 (`ramo_sucre`) | OK |
| `php artisan route:list` | — | OK, 110 rutas |
| `npm run build` | — | OK |

La suite PostgreSQL corrió con una configuración temporal (fuera del repo) que
fuerza `DB_CONNECTION=pgsql` y `DB_DATABASE=ramo_sucre_test`; no se modificó
`phpunit.xml` ni se versionó el password.

---

### Nota de política de migraciones

La migración F1 ya se había aplicado en SQLite, pero **nunca pudo aplicarse en
PostgreSQL**. Se editó únicamente la expresión de backfill (`status = 1` →
`CASE WHEN status` y `1/0` → `true/false`), sin cambiar el esquema ni el
resultado en SQLite. Se documenta como excepción justificada: sin ella no
existe instalación limpia posible en PostgreSQL y F4 queda bloqueada. No se
usó `--amend` ni `force-push`.

## 7. Conclusión

La observación “PostgreSQL no ejecutado localmente” del cierre F3 queda
**resuelta**. El gate G3 pasa de *APROBADO CON OBSERVACIONES* a **APROBADO**.
La deuda funcional de RF-12 (formulario de ejemplares con donación) sigue
siendo deuda de producto, no un bloqueo del gate.

F4 queda habilitada.
