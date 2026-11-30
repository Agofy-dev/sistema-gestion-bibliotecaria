# F2-T5 · Modelos y relaciones del catálogo

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `b931ab6` (seeders) + modelo consolidado en `9d2cb46`, `56d3771`, `06ad531`, `e5653cd`
- **Tipo:** modelos + factory + seeder de desarrollo

## Alcance ejecutado

- `Book`: fillable de la ficha bibliográfica, casts de `publication_year` y
  `page_count`, relaciones `authors()`, `categories()`, `collections()`,
  `copies()` (más las heredadas `loans()` y `reservations()` hasta F7).
- `Author`, `BookCategory`, `BookCollection`: fillable y relaciones
  `belongsToMany` con el pivote correcto.
- `BookCopy`: constantes `STATUS_ACTIVO|PERDIDO|DE_BAJA`, fillable, cast de
  `is_restricted`, `book()` y `transactionDetails()`.
- `BookCopyFactory` con estados `restricted()`, `lost()` y `retired()`.
- `CatalogSeeder` con 3 autores, 2 categorías, 1 colección, 3 obras y 3
  ejemplares; `DatabaseSeeder` lo ejecuta **solo** en `local`/`testing`.

## Decisiones

1. **Seeder de catálogo:** no existía ninguno; se crea para que
   `migrate:fresh --seed` deje datos navegables en desarrollo. No se ejecuta en
   producción.
2. **`barcode`:** sigue en `BookCopy` como extensión aprobada (D2), aunque el
   criterio general de la tarea lo enumere entre las referencias a retirar. Se
   documenta como excepción de la lista blanca de F7-T6.
3. **Relaciones legadas:** `Book::loans()` y `Book::reservations()` se conservan
   hasta que F7 retire los modelos; no dependen de columnas removidas.

## Archivos

- **Creados:** `database/seeders/CatalogSeeder.php`
- **Modificados:** `database/seeders/DatabaseSeeder.php`
- **Consolidados en tareas previas:** `app/Models/{Book,Author,BookCategory,BookCollection,BookCopy}.php`,
  `database/factories/*`.

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l` | OK |
| `php artisan migrate:fresh --seed` | OK (incluye `CatalogSeeder`) |
| `php artisan test --filter=Models` | 32/32, 68 aserciones |
| Referencias a `status/disable/condition/cota/shelf_level` en modelos | ninguna; solo `barcode` (D2) y `operational_status` |

## Deuda residual

- [ ] `Book::loans()` / `Book::reservations()` se retiran en F7-T2.
- [ ] `BookCopy::donation_id` se agrega a fillable en F3-T6.

## Siguiente tarea habilitada

`F2-T6` · Controladores, Form Requests y vistas.
