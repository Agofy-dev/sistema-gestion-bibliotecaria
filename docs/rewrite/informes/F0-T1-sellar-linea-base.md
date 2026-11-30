# F0-T1 · Sellar línea base

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `develop` / `t3/c03391f7`
- **Tag:** `legacy-lending` → `b2eb273`
- **Tipo:** línea base (sin cambios de dominio)

## Alcance ejecutado

- Se verificó `develop` limpio y al día tras P0/F0-T3.
- Se creó el tag anotado `legacy-lending` en `b2eb273` (UI institucional
  integrada, dominio legacy intacto).
- Se generó el snapshot del esquema en
  `docs/rewrite/informes/schema-legacy.sql` (438 líneas, 18 tablas de dominio).
- Se ejecutó la suite base y se guardó en
  `docs/rewrite/informes/tests-legacy.txt`.
- Se actualizaron tablero, registro y este informe.

## Decisiones

1. **Snapshot con `php artisan schema:dump`.** La conexión de desarrollo de este
   entorno es SQLite, no PostgreSQL; el dump real es `sqlite-schema.sql`. Si el
   equipo cambia a PostgreSQL, se repite con
   `pg_dump --schema-only`.
2. **Tag local, sin push.** No se publicó el tag para no tocar el remoto sin
   autorización explícita.
3. El tag se creó **después** de P0, de modo que la línea base incluye la UI
   institucional pero conserva el dominio de préstamo que el rewrite reemplaza.

## Archivos

- **Creados:**
  - `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-c03391f7-953aaeb6f464401f/docs/rewrite/informes/schema-legacy.sql`
  - `docs/rewrite/informes/tests-legacy.txt`
  - `docs/rewrite/informes/F0-T1-sellar-linea-base.md`
- **Modificados:**
  - `docs/rewrite/05-tareas/README.md`
  - `docs/rewrite/05-tareas/fase-0-decisiones.md`
  - `docs/rewrite/07-registro-de-progreso.md`
  - `docs/rewrite/README.md`

## Verificación

| Comando | Resultado |
|---|---|
| `git tag -n` | `legacy-lending` → `b2eb273` |
| `wc -l schema-legacy.sql` | 438 líneas |
| `php artisan test --compact` | 328/328, 859 aserciones, 1 risky |
| `npm run build` | OK (verificado en P0) |

## Deuda residual

- [ ] Publicar el tag en el remoto cuando el dueño lo autorice.
- [ ] Re-generar el snapshot con `pg_dump` si el entorno se mueve a PostgreSQL.

## Siguiente tarea habilitada

`F0-T2` · ADR de alcance (decisiones D1–D8). Requiere la aprobación del dueño
para D1 (soft deletes), D2 (extensiones) y D4 (estrategia de datos).
