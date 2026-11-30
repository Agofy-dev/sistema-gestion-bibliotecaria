# Fase 2 · Catálogo bibliográfico

> **Objetivo:** alinear obras, autores, categorías, colecciones, ejemplares y
> pivotes con el ER lógico; eliminar el modelo de ubicación física; derivar la
> disponibilidad.
> **Gate:** [G2](../04-plan-de-fases.md#g2--catálogo) — **APROBADO CON
> OBSERVACIONES** (2026-11-29).
> **Estado:** cerrada — 8/8 tareas, 336/336 tests.

⚠️ Fase destructiva: se eliminan columnas y tablas. Todos los commits van a
`rewrite/f2-catalogo`; el merge espera al gate.

---

## Esquema objetivo (resumen)

```sql
books (
  id, title VARCHAR(255), edition VARCHAR(60) NULL,
  publication_city VARCHAR(100) NULL, publisher VARCHAR(150) NULL,
  publication_year SMALLINT NULL, page_count INT NULL,
  volume VARCHAR(30) NULL, isbn VARCHAR(13) UNIQUE NULL,
  observations TEXT NULL, dewey_cutter VARCHAR(40) NULL,
  created_at, updated_at
)
authors (id, name VARCHAR(150), created_at, updated_at)
book_categories (id, name VARCHAR(80) UNIQUE, description VARCHAR(255) NULL, timestamps)
book_collections (id, name VARCHAR(120) UNIQUE, description VARCHAR(255) NULL, timestamps)
author_book (book_id, author_id)                         -- PK compuesta
book_category_book (book_id, book_category_id)           -- PK compuesta
book_book_collection (book_id, book_collection_id)       -- PK compuesta
book_copies (
  id, book_id NOT NULL, is_restricted BOOLEAN NOT NULL,
  donation_id INT NULL,                                  -- FK se agrega en F3-T6
  operational_status VARCHAR(10) NOT NULL,               -- ACTIVO|PERDIDO|DE_BAJA
  created_at, updated_at
)
```

---

## F2-T1 · Migración de `books`

- **Estado:** `[x]` · **Depende de:** G1 · **Rama:** `rewrite/f2-catalogo`
- **Objetivo:** ficha bibliográfica del ER.

**Alcance**

1. Renombrar `titulo → title`, `descripcion → observations`.
2. Agregar `edition`, `publication_city`, `publisher`, `publication_year`
   (`smallint`), `page_count` (`integer`), `volume`, `dewey_cutter`.
3. `isbn`: `string(13)`, **nullable**, unique (hoy `string(20)` NOT NULL).
4. Eliminar `stock` y `estado` (la disponibilidad se deriva; el stock no existe
   en el ER).
5. `imagen_portada`: conservar solo si D2 lo aprueba como extensión.
6. **No** eliminar `book_collection_id` todavía (lo hace F2-T3).

**Criterios de aceptación**

- [ ] `\d books` coincide con el bloque de arriba.
- [ ] Se puede crear una obra sin ISBN.
- [ ] `php artisan migrate:fresh` limpio.
- [ ] Test unitario de `Book` con los nuevos campos.

---

## F2-T2 · Migración de autores, categorías, colecciones y pivotes

- **Estado:** `[x]` · **Depende de:** G1

**Alcance**

1. `authors`: eliminar `code`, `status` (y `deleted_at` si D1).
2. `book_categories`: agregar `description VARCHAR(255) NULL`; eliminar `code`,
   `status` (y `deleted_at`).
3. `book_collections`: agregar `description`; eliminar `code`, `status`,
   `disable` (y `deleted_at`).
4. Recrear `author_book` y `book_category_book` con PK compuesta, sin `id` ni
   timestamps, conservando los datos y los `unique` equivalentes.
5. Ajustar índices y FKs (`cascadeOnDelete`).

**Criterios de aceptación**

- [ ] `PRAGMA table_info(author_book)` devuelve 2 columnas.
- [ ] No se perdió ninguna relación (conteo antes/después igual).
- [ ] `\d book_categories` y `\d book_collections` con `description`.
- [ ] Migración reversible.

**Nota:** al eliminar `code`, los Form Requests y vistas que lo usan quedan
temporalmente rotos hasta F2-T6. Es esperado dentro de la rama.

---

## F2-T3 · `book_book_collection` + retiro de `books.book_collection_id`

- **Estado:** `[x]` · **Depende de:** F2-T1, F2-T2
- **Objetivo:** pasar de 1:N a N:M.

**Alcance**

1. Crear `book_book_collection (book_id, book_collection_id)` con PK compuesta
   y FKs.
2. Backfill:
   `INSERT INTO book_book_collection SELECT id, book_collection_id FROM books WHERE book_collection_id IS NOT NULL;`
3. Verificar conteos.
4. Eliminar la FK y la columna `books.book_collection_id`.
5. `Book::collection()` → `collections(): BelongsToMany`.
6. `BookCollection::books()` → `belongsToMany`.

**Criterios de aceptación**

- [ ] Ninguna obra perdió su colección (conteo igual al backfill).
- [ ] `books` ya no tiene `book_collection_id`.
- [ ] Un libro puede pertenecer a 0..N colecciones.
- [ ] Tests de colecciones actualizados.

---

## F2-T4 · Migración de `book_copies`

- **Estado:** `[x]` · **Depende de:** F2-T1
- **Objetivo:** ejemplar del ER, sin ubicación física.

**Alcance**

1. Agregar `is_restricted BOOLEAN NOT NULL DEFAULT false`.
2. Agregar `operational_status VARCHAR(10) NOT NULL DEFAULT 'ACTIVO'`.
3. Backfill:
   - `disable = true` o `status = false` con condición de pérdida → `PERDIDO`;
   - resto → `ACTIVO`.
   Documentar el criterio exacto en la migración.
4. Eliminar `book_case_id`, `cota`, `shelf_level`, `condition`, `status`,
   `disable`.
5. `barcode`: eliminar salvo que D2 lo conserve como extensión.
6. **No** agregar `donation_id` (F3-T6).
7. Conservar `deleted_at` si D1 lo decide.

**Criterios de aceptación**

- [ ] `\d book_copies` coincide con el objetivo (sin `donation_id` aún).
- [ ] Ningún ejemplar queda sin `operational_status`.
- [ ] Las ubicaciones y estantes ya no son referenciados por el esquema.
- [ ] Migración reversible (recrear columnas eliminadas es aceptable).

---

## F2-T5 · Modelos y relaciones del catálogo

- **Estado:** `[x]` · **Depende de:** F2-T1…F2-T4

**Alcance**

- `Book`: fillable, casts (`publication_year`, `page_count`), relaciones
  `authors()`, `categories()`, `collections()`, `copies()`.
- `Author`, `BookCategory`, `BookCollection`: fillable y relaciones.
- `BookCopy`: fillable (`book_id`, `is_restricted`, `operational_status`,
  `donation_id` cuando exista), casts booleanos, `book()`.
- Constantes:
  `BookCopy::STATUS_ACTIVO = 'ACTIVO'`, `STATUS_PERDIDO = 'PERDIDO'`,
  `STATUS_DE_BAJA = 'DE_BAJA'`.
- Factories y seeders de catálogo.

**Criterios de aceptación**

- [ ] `php artisan test --filter=Models` verde.
- [ ] No quedan referencias a `status`, `disable`, `condition`, `cota`,
      `barcode`, `shelf_level` en los modelos.

---

## F2-T6 · Controladores, Form Requests y vistas

- **Estado:** `[x]` · **Depende de:** F2-T5

**Alcance**

1. `BookController` + `StoreBookRequest`/`UpdateBookRequest`: nuevos campos,
   ISBN nullable, reglas de año/páginas.
2. `BookCopyController` + requests: `is_restricted`, `operational_status`;
   eliminar barcode/cota/estante/condición.
3. `AuthorController`, `BookCategoryController`, `BookCollectionController`:
   quitar `code`; agregar `description` en categorías y colecciones.
4. Vistas:
   - `books/create|edit|show|index` con los campos nuevos;
   - `book-copies/*` con restricción y estado operativo;
   - `authors/*`, `book-categories/*`, `book-collections/*` sin `code`;
   - selector múltiple de colecciones en el formulario de obra.
5. Actualizar filtros de búsqueda (título, ISBN, autor, categoría, colección).

**Criterios de aceptación**

- [ ] CRUD de las 5 entidades funciona en navegador.
- [ ] No hay campos huérfanos ni errores de “columna inexistente”.
- [ ] Búsquedas y paginación funcionan.
- [ ] Sin errores de consola.

---

## F2-T7 · Disponibilidad derivada (scope Eloquent)

- **Estado:** `[x]` · **Depende de:** F2-T4, F2-T5
- **Objetivo:** dejar de almacenar disponibilidad y calcularla en consulta.

**Semántica**

| Valor derivado | Cálculo |
|---|---|
| `physical_condition` | resultado de la última inspección **válida** del ejemplar, o `NULL` si nunca se inspeccionó |
| `has_active_reading` | existe `readings` con `finalized_at IS NULL` para ese ejemplar |
| `is_available` | `operational_status = 'ACTIVO'` **y** sin lectura activa **y** (`physical_condition` es `NULL` o `BUENAS_CONDICIONES`) |

**Alcance**

1. Scope `BookCopy::available()` y accessor `physical_condition` en el modelo,
   con consultas Eloquent (compatibles con SQLite y PostgreSQL).
2. Mientras `readings`/`inspections` no existan (llegan en F4), el scope se
   limita a `operational_status = 'ACTIVO'`; F4 lo amplía.
3. **La vista `v_book_copy_status` se crea en F4-T3**, cuando ya existen las
   tablas que consume. Aquí solo se deja el cálculo Eloquent.
4. No almacenar `is_available` en ninguna columna.

**Criterios de aceptación (al cerrar F2)**

- [ ] `BookCopy::available()` devuelve solo ejemplares con
      `operational_status = 'ACTIVO'`.
- [ ] Un ejemplar `PERDIDO` o `DE_BAJA` nunca aparece.
- [ ] Test unitario de los 3 estados operativos.
- [ ] `01` documenta que la vista queda pendiente para F4-T3.

**Criterios que se completan en F4**

- [ ] Un ejemplar con lectura activa no aparece como disponible.
- [ ] Un ejemplar con última inspección `CON_DAÑOS` no aparece como disponible.

---

## F2-T8 · Tests de catálogo

- **Estado:** `[x]` · **Depende de:** F2-T6, F2-T7

**Cobertura mínima**

- [ ] Alta/edición de obra con y sin ISBN.
- [ ] Obra con múltiples autores, categorías y colecciones.
- [ ] Ejemplar restringido y estados operativos.
- [ ] Disponibilidad derivada (3 casos de F2-T7).
- [ ] Búsqueda y paginación.
- [ ] Permisos: `bibliotecario` gestiona; `lector` no (hasta F6-T5).

**Comando:** `php artisan test --filter=Catalog` (o los filtros por controlador).

---

## Gate G2

- [ ] `01-brecha-base-de-datos.md` actualizado: catálogo sin diferencias.
- [ ] `books`, `authors`, `book_categories`, `book_collections`,
      `book_copies` y 3 pivotes con el esquema objetivo.
- [ ] Sin `stock`, `estado`, `cota`, `barcode`, `shelf_level`, `condition`,
      `disable`, `book_case_id`.
- [ ] Disponibilidad derivada demostrada.
- [ ] CRUD y tests verdes.
