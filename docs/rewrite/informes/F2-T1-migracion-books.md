# F2-T1 · Migración de `books`

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `9d2cb46`
- **Tipo:** migración + modelo + factory + test unitario

## Alcance ejecutado

- `titulo → title` y `descripcion → observations`.
- Nuevas columnas: `edition VARCHAR(60)`, `publication_city VARCHAR(100)`,
  `publisher VARCHAR(150)`, `publication_year SMALLINT`, `page_count INT`,
  `volume VARCHAR(30)`, `dewey_cutter VARCHAR(40)`.
- `isbn` pasa de `VARCHAR(20) NOT NULL` a `VARCHAR(13) NULL` (unique se
  conserva). Se normalizan guiones/espacios de los ISBN existentes antes de
  estrechar la columna.
- Eliminadas `stock` y `estado` (la disponibilidad se deriva en F2-T7). Se
  elimina antes el índice `books_estado_idx` para compatibilidad con SQLite.
- `imagen_portada` se conserva por D2; `deleted_at` se conserva por D1.
- `book_collection_id` **no se toca**; su retiro corresponde a F2-T3.

## Decisiones

1. **ISBN heredado:** se limpian guiones y espacios cuando el resultado cabe en
   13 caracteres; si no, el valor se conserva y PostgreSQL rechazará el cambio.
   D4 (`migrate:fresh --seed`) es la vía de desarrollo aprobada.
2. **Orden físico de columnas:** Laravel no reordena en PostgreSQL; el gate se
   valida por columnas/tipos, no por posición física.
3. **Constantes `Book::STATUS_*`:** retiradas junto con `estado`; los Form
   Requests que las usan se reescriben en F2-T6.

## Archivos

- **Creado:**
  `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-5083ff6d-0d799a14f6341fb7/database/migrations/2026_12_01_000001_align_books_to_er.php`
- **Modificados:**
  - `app/Models/Book.php`
  - `database/factories/BookFactory.php`
  - `app/Services/BookService.php` (búsqueda por `title`)
  - `tests/Unit/Models/BookTest.php`

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` (migración, modelo, factory) | OK |
| `php artisan migrate:fresh --seed` (SQLite) | OK |
| Columnas tras migrar | `id, title, isbn, observations, imagen_portada, timestamps, deleted_at, book_collection_id, edition, publication_city, publisher, publication_year, page_count, volume, dewey_cutter` |
| `php artisan migrate:rollback --step=1` + `migrate` | OK |
| `php artisan test --filter=BookTest` | 9/9, 27 aserciones |

> Nota: este host no tiene binarios de PostgreSQL; la verificación de migración
> se ejecutó sobre SQLite, que es también el motor de la suite.

## Deuda residual

- [ ] Controllers/Requests/Vistas siguen usando `titulo`, `estado`, `stock`,
  `book_collection_id` hasta F2-T6 (esperado dentro de la rama).
- [ ] `Book::collection()` sigue existiendo hasta F2-T3.
- [ ] Suite completa en rojo hasta F2-T6/T8 (esperado dentro de la rama).

## Siguiente tarea habilitada

`F2-T2` · Migración de `authors`, `book_categories`, `book_collections` y pivotes.
