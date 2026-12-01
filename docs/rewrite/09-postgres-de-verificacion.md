# 09 · PostgreSQL de verificación (imagen `ramo-sucre`)

> **Obligatorio antes de cerrar cualquier tarea o fase que toque base de datos.**
> El `.env` local del repo apunta a SQLite; **eso no valida PostgreSQL**.
> Esta guía describe la instancia PostgreSQL 17.12 disponible en el tailnet y
> cómo ejecutar migraciones, constraints y la suite completa contra ella.

---

## 1. Qué es

El dueño mantiene una imagen Docker dedicada al proyecto en el host
`clementine` (tailnet `100.99.153.61`):

| Recurso | Valor |
|---|---|
| Compose | `/home/alpha/images/ramo-sucre/docker-compose.yml` |
| Contenedor | `ramo-sucre-postgres` (`postgres:17-alpine`) |
| Versión | PostgreSQL **17.12** (x86_64-pc-linux-musl) |
| Puerto publicado | `100.99.153.61:55432` → `5432` (solo tailnet) |
| Usuario | `ramo_sucre` |
| Base de desarrollo | `ramo_sucre` |
| Base de tests | `ramo_sucre_test` (creada por `init/01-test-db.sql`) |
| Volumen | `ramo_sucre_pgdata` |
| Password | `/home/alpha/images/ramo-sucre/.env` → `POSTGRES_PASSWORD` |

**La contraseña no se versiona ni se imprime.** Se lee del `.env` remoto en
tiempo de ejecución.

> Las dos bases son **desechables**: `migrate:fresh` las borra. No guardes allí
> datos personales ni nada que no se pueda regenerar con seeders.

---

## 2. Conexión rápida

### 2.1 `psql` desde el host (sin password en la línea de comandos)

El contenedor acepta la conexión local como `ramo_sucre`:

```bash
ssh clementine 'docker exec ramo-sucre-postgres psql -U ramo_sucre -d ramo_sucre -c "\d lecturas"'
ssh clementine 'docker exec ramo-sucre-postgres psql -U ramo_sucre -d ramo_sucre_test -c "select version();"'
```

Modo silencioso para scripts (sin tags de `INSERT`/`DELETE`):

```bash
ssh clementine 'docker exec ramo-sucre-postgres psql -q -t -A -U ramo_sucre -d ramo_sucre -c "select count(*) from lecturas;"'
```

### 2.2 Laravel desde el Mac (tailnet)

Laravel **no** sobreescribe variables de entorno ya exportadas, así que se puede
apuntar a PostgreSQL sin tocar `.env`:

```bash
cd /Users/alpha/work/sistema-gestion-bibliotecaria

PGENV=$(mktemp)
ssh clementine 'grep -E "^POSTGRES_PASSWORD=" /home/alpha/images/ramo-sucre/.env' > "$PGENV"
chmod 600 "$PGENV"
set -a; . "$PGENV"; set +a

export DB_CONNECTION=pgsql
export DB_HOST=100.99.153.61
export DB_PORT=55432
export DB_DATABASE=ramo_sucre_test
export DB_USERNAME=ramo_sucre
export DB_PASSWORD="$POSTGRES_PASSWORD"

php artisan migrate:fresh --seed --force
php artisan test --compact

rm -f "$PGENV"
```

Para la base de desarrollo, cambiar `DB_DATABASE=ramo_sucre`.

> Si el host no tiene el módulo `pdo_pgsql`, la conexión falla con
> `could not find driver`. En ese caso ejecutar la suite dentro de un entorno
> con PHP + `pdo_pgsql` o pedir al dueño; **no** sustituir la verificación por
> SQLite.

### 2.3 Si falta `ramo_sucre_test`

El script de `init/` solo corre la primera vez que se crea el volumen. Si la
base de tests no existe:

```bash
ssh clementine 'docker exec ramo-sucre-postgres psql -U ramo_sucre -d ramo_sucre -c "CREATE DATABASE ramo_sucre_test OWNER ramo_sucre;"'
```

---

## 3. Qué verificar en cada fase con BD

1. **Instalación limpia:** `php artisan migrate:fresh --seed --force` termina
   sin errores (dev y test).
2. **Esquema:** `\d <tabla>` coincide con
   [`normativa/diccionario-de-datos.md`](normativa/diccionario-de-datos.md):
   columnas, tipos con zona horaria, `UNIQUE`, `CHECK` y FKs.
3. **Vistas:** `\d+ v_estado_ejemplar` (y las que agregue la fase) existen y
   devuelven las columnas esperadas.
4. **Constraints de negocio:** probar con SQL directo que las violaciones
   fallan con el SQLSTATE esperado (`23505` único, `23503` FK, `23514` CHECK).
   Guardar la evidencia en el informe de la tarea.
5. **Suite completa:** `php artisan test --compact` con las variables de §2.2.
   Las tareas con `@group pgsql` solo se ejecutan realmente aquí.
6. **`route:list`:** sin excepciones y sin rutas legadas que la fase deba
   retirar.

> Los tests normales corren en SQLite `:memory:` y **saltan** las pruebas
> PostgreSQL (vistas, `CHECK`, índices parciales). Un cierre de fase sin la
> corrida de §2.2 está incompleto.

---

## 4. Evidencia acumulada

| Fecha | Alcance | Resultado |
|---|---|---|
| 2026-11-30 | F3 + hardening (G3) | 372/372, backfill y 10 constraints (ver [`informes/F3-verificacion-postgresql.md`](informes/F3-verificacion-postgresql.md)) |
| 2026-11-30 | F4 completa (G4) | 52 migraciones, 432/432 (1274 aserciones), `readings`, `inspections` y `v_book_copy_status` verificadas (ver [`informes/fase-4-cierre.md`](informes/fase-4-cierre.md)) |
| 2026-11-30 | Revalidación F4 sobre HEAD `695653e` | `migrate:fresh --seed` en `ramo_sucre` y `ramo_sucre_test`; suite **432/432**; 5/5 constraints: únicos parciales de lector/ejemplar, FK compuesta de corrección, corrección doble y `CHECK` de resultado |
| 2026-11-30 | F6 completa (G6) | `migrate:fresh --seed` en `ramo_sucre_test` (52 migraciones, sin cambios de esquema en F6); suite **528/528**, 1846 aserciones, 1 risky, 0 fallos (772 s); los 9 tests `@group pgsql` se ejecutaron |
| 2026-11-30 | F7 completa (G7) | `migrate:fresh --seed` en `ramo_sucre` y `ramo_sucre_test`; 21 tablas + 3 vistas + 15 `CHECK`; suite **520/520**, 2077 aserciones, 0 omitidos, 0 risky (796 s); `SchemaAlignmentTest` 9/9 |
| 2026-11-30 | E2E de casos de uso (post-cierre) | Servidor `:8001` sobre `ramo_sucre`; **26/26** escenarios E2E (21 CU + CU-A01) en PostgreSQL 17.12; disponibilidad y restricciones desde las vistas reales (ver [`informes/e2e-casos-de-uso.md`](informes/e2e-casos-de-uso.md)) |
| 2026-12-01 | F9 cierre (refactor español) | `migrate:fresh --seed` en `ramo_sucre` y `ramo_sucre_test`; **30 tablas** (21 + 9 framework) + **3 vistas españolas**; 19 permisos; **16 CHECK, 33 FK, 30 PK, 13 UNIQUE**; suite **520/520**, 2.078 aserciones, 0 omitidos; E2E **26/26** (1,6 min); `pg_dump` 17.12 regenerado |

---

## 5. Problemas conocidos

- **Latencia:** la suite pgsql tarda ~11–12 minutos desde el Mac por la
  distancia al tailnet. No es un fallo; usar timeout amplio.
- **Usuario `postgres` no existe** en este contenedor: el superusuario es
  `ramo_sucre`.
- **No hay `psql` local** en el Mac: usar `docker exec` vía SSH o `php artisan`
  con las variables de §2.2.
- **`.env` local en SQLite:** si un comando “funciona en local” pero no se
  probó con §2.2, no está validado para producción.
- **`migrate:fresh` borra datos:** es esperado en estas bases de verificación.

---

## 6. Checklist para el agente

- [ ] ¿La tarea toca migraciones, modelos, vistas SQL o constraints?
- [ ] ¿Corrí `migrate:fresh --seed` en `ramo_sucre_test` **y** en `ramo_sucre`?
- [ ] ¿Inspeccioné el esquema con `\d` / `\d+`?
- [ ] ¿Probé las violaciones de constraints con SQL directo?
- [ ] ¿Corrí la suite completa contra PostgreSQL?
- [ ] ¿Anoté los conteos y resultados en el informe de la tarea, enlazando
      esta guía?
