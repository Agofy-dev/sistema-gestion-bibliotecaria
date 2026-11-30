# F2-T2 · Migración de autores, categorías, colecciones y pivotes

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `56d3771`
- **Tipo:** migraciones + modelos + factories + test de esquema

## Alcance ejecutado

- `authors`: eliminadas `code` y `status` (se conserva `deleted_at` por D1).
- `book_categories`: nueva `description VARCHAR(255) NULL`; eliminadas `code`
  (con su unique) y `status`.
- `book_collections`: nueva `description VARCHAR(255) NULL`; eliminadas `code`
  (con su unique), `status` y `disable`.
- `author_book` y `book_category_book` recreados sin `id` ni timestamps, con PK
  compuesta `(book_id, author_id)` y `(book_id, book_category_id)`, FKs
  `cascadeOnDelete` y conservación de filas verificada con conteo antes/después.
- Modelos, factories y tests de esquema actualizados.

## Decisiones

1. **Reversibilidad:** el `down()` recrea las columnas eliminadas con valores
   únicos (`AUTH-<id>`, `CAT-<id>`, `COL-<id>`) para poder restaurar el
   `NOT NULL`/unique históricos.
2. **Pivotes:** se usa tabla temporal + `INSERT ... SELECT` + conteo de control
   antes de retirar la tabla vieja. Las FKs se nombran explícitamente para que
   sobrevivan al rename.
3. **`cascadeOnUpdate`:** se omite; el diccionario §9 solo fija el `ON DELETE`.

## Archivos

- **Creados:**
  - `database/migrations/2026_12_01_000002_align_catalog_reference_tables_to_er.php`
  - `database/migrations/2026_12_01_000003_rebuild_catalog_pivots.php`
  - `tests/Unit/Models/CatalogSchemaTest.php`
- **Modificados:**
  - `app/Models/Author.php`
  - `app/Models/BookCategory.php`
  - `app/Models/BookCollection.php`
  - `database/factories/AuthorFactory.php`
  - `database/factories/BookCategoryFactory.php`
  - `database/factories/BookCollectionFactory.php`

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` | OK |
| `php artisan migrate:fresh` / `--seed` | OK |
| `migrate:rollback --step=2` + `migrate` | OK (ida y vuelta) |
| Columnas `author_book` | `book_id, author_id` (2) |
| Columnas `book_category_book` | `book_id, book_category_id` (2) |
| `book_categories` / `book_collections` | `description` presente; sin `code/status/disable` |
| `php artisan test --filter="BookTest\|CatalogSchemaTest"` | 13/13, 36 aserciones |

## Deuda residual

- [ ] `AuthorController` / `BookCategoryController` / `BookCollectionController`
  siguen buscando por `code` hasta F2-T6 (esperado dentro de la rama).
- [ ] `BookCollection::books()` sigue siendo `hasMany` hasta F2-T3.

## Siguiente tarea habilitada

`F2-T3` · `book_book_collection` + retiro de `books.book_collection_id`.
