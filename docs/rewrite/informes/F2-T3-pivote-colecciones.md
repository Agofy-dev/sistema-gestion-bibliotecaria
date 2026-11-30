# F2-T3 · `book_book_collection` y retiro de `books.book_collection_id`

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `06ad531`
- **Tipo:** migraciones + relaciones + tests

## Alcance ejecutado

- Creado el pivote `book_book_collection (book_id, book_collection_id)` con PK
  compuesta y FKs `cascadeOnDelete`.
- Backfill desde `books.book_collection_id` con verificación de conteo
  (lanza `RuntimeException` si no coincide).
- Retirados el índice `books_collection_idx`, la FK y la columna
  `books.book_collection_id`.
- `Book::collection()` reemplazado por `Book::collections(): BelongsToMany`
  (con `withTrashed()` para conservar colecciones auditables).
- `BookCollection::books()` pasa de `hasMany` a `belongsToMany`.
- Tests de modelo y de esquema actualizados.

## Decisiones

1. **Backfill y drop en migraciones separadas** (`000004` crea+copia,
   `000005` retira), siguiendo la política add → backfill → drop.
2. **Rollback 1:N:** `down()` de `000005` restaura la columna y asigna la
   primera colección (menor id) de cada obra. Si una obra tenía N colecciones,
   el rollback conserva una; se documenta como limitación aceptada.
3. **`withTrashed()`** en `collections()` para no ocultar colecciones
   soft-deleted en la ficha de la obra, igual que el comportamiento anterior.

## Archivos

- **Creados:**
  - `database/migrations/2026_12_01_000004_create_book_book_collection_pivot.php`
  - `database/migrations/2026_12_01_000005_drop_book_collection_id_from_books.php`
- **Modificados:**
  - `app/Models/Book.php`
  - `app/Models/BookCollection.php`
  - `tests/Unit/Models/BookTest.php`
  - `tests/Unit/Models/CatalogSchemaTest.php`

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` | OK |
| `php artisan migrate:fresh --seed` | OK |
| `migrate:rollback --step=2` + `migrate` | OK |
| Backfill con dato real (1 obra → 1 colección) | `pivot rows: 1`, `libros con colección: 1` |
| Columna retirada | `books` sin `book_collection_id` |
| `php artisan test --filter="BookTest\|CatalogSchemaTest"` | 14/14, 39 aserciones |

## Deuda residual

- [ ] `BookController` sigue cargando `collection` y los formularios envían
  `book_collection_id`; se corrige en F2-T6 (selector múltiple).
- [ ] `BookCollectionController::show()` pagina `books()` como `hasMany`; el
  cambio a `belongsToMany` funciona, pero la vista se ajusta en F2-T6.

## Siguiente tarea habilitada

`F2-T4` · Migración de `book_copies`.
