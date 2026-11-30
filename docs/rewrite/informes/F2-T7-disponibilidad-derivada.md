# F2-T7 · Disponibilidad derivada en Eloquent

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Commit:** `4ef09e7`
- **Tipo:** modelo + vistas + tests

## Alcance ejecutado

- `BookCopy::scopeAvailable()` → `operational_status = 'ACTIVO'`.
- `BookCopy::getPhysicalConditionAttribute()` → `null` mientras no existan
  inspecciones (F4).
- `BookCopy::hasActiveReading()` → `false` mientras no exista `readings` (F4).
- `BookCopy::isAvailable()` y accessor `is_available` con la fórmula:
  `ACTIVO` **y** sin lectura activa **y** (`physical_condition` nula o
  `BUENAS_CONDICIONES`).
- Vistas de ejemplar muestran la disponibilidad derivada; no se agregó ninguna
  columna `is_available` ni `physical_condition`.
- `01` documenta que `v_book_copy_status` y la condición física quedan
  pendientes para F4-T3.

## Decisiones

1. **Scope compatible con SQLite/PostgreSQL:** solo `where` simple, sin vistas
   ni índices parciales.
2. **Extensión futura:** F4-T3 reemplazará `hasActiveReading()` y
   `physical_condition` por consultas reales y creará `v_book_copy_status`.
3. **Fórmula completa ya implementada:** aunque hoy los dos últimos factores
   son constantes, la lógica `ACTIVO && !lectura && condición buena` queda lista
   para F4 sin reescribir el modelo.
4. **`barcode`:** se conserva (D2) y no interviene en la disponibilidad.

## Archivos

- **Modificados:** `app/Models/BookCopy.php`,
  `resources/views/book-copies/{index,show}.blade.php`,
  `docs/rewrite/01-brecha-base-de-datos.md`
- **Creado:** `tests/Unit/Models/BookCopyAvailabilityTest.php`

## Verificación

| Comprobación | Resultado |
|---|---|
| `php -l app/Models/BookCopy.php` | OK |
| `php artisan test --filter=BookCopyAvailabilityTest` | 4/4, 12 aserciones |
| `BookCopy::available()` con 3 estados | solo devuelve el `ACTIVO` |
| `PERDIDO` / `DE_BAJA` | nunca disponibles |
| Columnas `is_available` / `physical_condition` | no existen en `book_copies` |

## Criterios que se completan en F4

- [ ] Un ejemplar con lectura activa no aparece como disponible.
- [ ] Un ejemplar con última inspección `CON_DAÑOS` no aparece como disponible.
- [ ] Crear la vista `v_book_copy_status` (F4-T3).

## Siguiente tarea habilitada

`F2-T8` · Tests de catálogo y disponibilidad.
