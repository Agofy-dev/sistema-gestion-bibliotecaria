# F2-T6 · Controladores, Form Requests y vistas del catálogo

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `f65d887`
- **Tipo:** controladores + Form Requests + vistas + verificación Playwright

## Alcance ejecutado

- `BookController` y `BookService`: búsqueda por título/ISBN, filtros por autor,
  categoría y colección; `withCount('copies')`; sincronización de autores,
  categorías y colecciones en `store`/`update`.
- `StoreBookRequest` / `UpdateBookRequest`: ficha completa, ISBN nullable max 13,
  año entre 1000 y año actual + 1, páginas ≥ 1, `collections[]`.
- `IndexBookRequest`: elimina `estado`; agrega `collection_id`.
- `AuthorController` / `BookCategoryController` / `BookCollectionController`:
  búsqueda solo por nombre; descripción en categorías y colecciones.
- `BookCopyController` + requests: `is_restricted`, `operational_status`
  (`ACTIVO|PERDIDO|DE_BAJA`), barcode; se eliminan cota/estante/condición.
  Filtros por estado operativo y restricción.
- Vistas reescritas con los tokens y componentes institucionales:
  - `books/{index,create,edit,show}` + parcial `books/partials/form-fields`;
  - `book-copies/{index,create,edit,show}`;
  - `authors/{index,create,edit,show}`;
  - `book-categories/{index,create,edit,show}`;
  - `book-collections/{index,create,edit,show}`.
- `Fine::scopeSearch` deja de buscar `cota` (columna retirada) para evitar un
  SQL error en el módulo legado de multas.

## Decisiones

1. **Selector múltiple de colecciones** con `<select multiple>` nativo, sin
   dependencias JS, coherente con el resto del formulario.
2. **Formulario de obra compartido** en un parcial para que create/edit no
   dupliquen campos ni reglas visuales.
3. **Ejemplares:** el estado operativo es editable; la condición física ya no se
   captura porque se derivará de inspecciones (F4).
4. **Vistas legadas de circulación** siguen mostrando `cota` como texto nulo
   hasta F4; no se tocaron para no invadir esa fase.

## Archivos

- **Creados:** `resources/views/books/partials/form-fields.blade.php`
- **Modificados:** controladores y requests de `Catalog` y `PhysicalInventory`,
  `app/Services/BookService.php`, `app/Models/Fine.php` y las 20 vistas de
  catálogo.

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` en todos los PHP tocados | OK |
| `php artisan route:list` | 105 rutas, sin excepciones |
| Playwright: 17 rutas de catálogo | todas 200, `has500=false`, 0 errores de consola |
| Playwright: alta de obra con 2 autores, 1 categoría y colección | OK; edición conserva pivotes |
| Playwright: alta/edición/borrado de autor, categoría y colección | OK (incluye descripción) |
| Playwright: ejemplar restringido | alta OK; edición a `PERDIDO` OK en BD y listado |
| Campos auditados en formularios | sin `cota`, `stock`, `estado`, `book_case_id`, `condition` |
| Textos prohibidos en pantallas | `Cota`, `Estante`, `Condición`, `Stock` ausentes |
| `php artisan test` | aún en rojo por tests legados; se actualizan en F2-T8 |

## Deuda residual

- [ ] Suite completa roja hasta F2-T8 (tests de libros, ejemplares y
  circulación usan columnas retiradas).
- [ ] `transactions/*` y `fines/*` conservan textos de `cota` como nulos hasta
  F4/F5.

## Siguiente tarea habilitada

`F2-T7` · Disponibilidad derivada en Eloquent.
