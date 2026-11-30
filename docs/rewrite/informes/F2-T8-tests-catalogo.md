# F2-T8 · Tests de catálogo y disponibilidad

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `23ed214`
- **Tipo:** tests de feature/unitarios

## Alcance ejecutado

Se actualizaron y ampliaron los tests de catálogo y de la circulación legada
afectada por el nuevo esquema:

- `BookControllerTest`: obra con y sin ISBN, múltiples autores/categorías/
  colecciones, validación de año/páginas, unicidad de ISBN con soft delete,
  filtros por autor/categoría/colección, paginación, permisos de
  bibliotecario/lector.
- `BookCopyControllerTest`: alta/edición con `is_restricted` y
  `operational_status`, unicidad de barcode, filtros por estado/restricción,
  préstamo activo (422), borrado lógico.
- `AuthorControllerTest`, `BookCategoryTest`, `BookCollectionControllerTest`:
  sin `code`/`status`, con `description`; unicidad por nombre con soft delete.
- `BookServiceTest`: sincronización de los 3 pivotes, filtro por colección.
- `BookCopyAvailabilityTest`: los 3 estados operativos, `physical_condition`
  nula y ausencia de columnas derivadas.
- `LoanServiceTest` y `TransactionControllerTest`: adaptados a
  `operational_status` (la ocupación vive en `transaction_details`).

## Cobertura mínima de la tarea

- [x] Alta/edición de obra con y sin ISBN.
- [x] Obra con múltiples autores, categorías y colecciones.
- [x] Ejemplar restringido y estados operativos.
- [x] Disponibilidad derivada (3 casos de F2-T7).
- [x] Búsqueda y paginación.
- [x] Permisos: `bibliotecario` gestiona; `lector` no.

## Verificación

| Comando | Resultado |
|---|---|
| `php artisan test --compact` | **336/336**, 897 aserciones, 1 risky preexistente |
| `php artisan test --filter="BookControllerTest\|BookCopyControllerTest\|AuthorControllerTest\|BookCategoryTest\|BookCollectionControllerTest\|BookServiceTest\|CatalogSchemaTest\|BookTest\|BookCopyAvailabilityTest"` | **116/116**, 324 aserciones |
| `php artisan migrate:fresh --seed` | OK (incluye `CatalogSeeder`) |
| `php artisan route:list` | OK, 105 rutas |

> No existe un grupo PHPUnit `Catalog`; se usaron los filtros por controlador
> indicados por la propia tarea.

## Deuda residual

- [ ] Tests de lecturas/inspecciones y disponibilidad completa llegan en F4-T9.
- [ ] `BookCopy::available()` se ampliará en F4-T3 con lectura activa e
  inspección.

## Siguiente tarea habilitada

Gate **G2** y, tras su aprobación, `F3-T1` (Donaciones).
