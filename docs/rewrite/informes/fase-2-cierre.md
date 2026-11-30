# Fase 2 · Catálogo — informe de cierre y gate G2

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f2-catalogo`
- **Base:** `develop` (`bb75b15`; la rama del workspace estaba 67 commits atrás
  y se avanzó por fast-forward antes de empezar).
- **Tareas:** F2-T1 … F2-T8 (8/8)
- **Estado del gate:** **APROBADO CON OBSERVACIONES**

---

## 1. Resumen de tareas y commits

| Tarea | Resultado | Commit |
|---|---|---|
| F2-T1 | `books` alineado al ER | `9d2cb46` |
| F2-T2 | autores, categorías, colecciones y pivotes | `56d3771` |
| F2-T3 | `book_book_collection` + retiro de `book_collection_id` | `06ad531` |
| F2-T4 | `book_copies` con restricción y estado operativo | `e5653cd` |
| F2-T5 | modelos, relaciones y seeder de catálogo | `b931ab6` |
| F2-T6 | controladores, requests y vistas | `f65d887` |
| F2-T7 | disponibilidad derivada Eloquent | `4ef09e7` |
| F2-T8 | tests de catálogo y disponibilidad | `23ed214` |

Commits de cierre documental: `6c6f56b`, `6d6b9f3`, `18e0ac5`, `e3a947a`,
`7e08144`, `f551d27` y el commit final de este informe.

---

## 2. Gate G2 — criterio por criterio

### 2.1 `01-brecha-base-de-datos.md` actualizado: catálogo sin diferencias

**Cumple.** Se añadió la tabla “Estado del catálogo al cerrar F2” con las cinco
tablas, los tres pivotes y las excepciones aprobadas (D1/D2, `donation_id` en
F3-T6). La única diferencia objetivo pendiente es `book_copies.donation_id`,
planificada para **F3-T6** por diseño del plan.

### 2.2 Esquema de las cinco tablas y tres pivotes

Esquema verificado con `Schema::getColumns()` (SQLite de desarrollo/pruebas):

```text
books: id, title, isbn(null), observations(null), imagen_portada(null),
       created_at, updated_at, deleted_at, edition(null), publication_city(null),
       publisher(null), publication_year(null), page_count(null), volume(null),
       dewey_cutter(null)
authors: id, name, created_at, updated_at, deleted_at
book_categories: id, name, created_at, updated_at, deleted_at, description(null)
book_collections: id, name, created_at, updated_at, deleted_at, description(null)
book_copies: id, book_id, barcode, created_at, updated_at, deleted_at,
             is_restricted, operational_status
author_book: book_id, author_id                                  (PK compuesta)
book_category_book: book_id, book_category_id                    (PK compuesta)
book_book_collection: book_id, book_collection_id                (PK compuesta)
```

**Cumple**, con las excepciones de D1 (`deleted_at`), D2 (`imagen_portada`,
`barcode`) y `donation_id` diferido a F3-T6.

### 2.3 Sin columnas heredadas

- `books`: sin `stock`, `estado`, `titulo`, `descripcion`,
  `book_collection_id`.
- `book_copies`: sin `cota`, `shelf_level`, `condition`, `status`, `disable`,
  `book_case_id`.
- `authors`, `book_categories`, `book_collections`: sin `code`, `status`,
  `disable`.

**Cumple con observación:** `book_copies.barcode` **se conserva** por
ADR-0001 D2 (extensión operativa aprobada). El texto del gate lo incluía en la
lista de retiro, pero la propia fase (F2-T4 §5) y el ADR lo preservan. Se
registra como excepción de la lista blanca de F7-T6.

### 2.4 Disponibilidad derivada

- `BookCopy::available()` filtra `operational_status = 'ACTIVO'`.
- `physical_condition` → `null` (sin inspecciones hasta F4).
- `has_active_reading()` → `false` (sin `readings` hasta F4).
- `is_available` se calcula, no se almacena.
- Vistas de ejemplar muestran el badge de disponibilidad.
- `v_book_copy_status` queda **pendiente para F4-T3**, tal como exige F2-T7.

**Cumple** para el alcance de F2; los dos criterios de lectura activa/inspección
se validan en F4.

### 2.5 CRUD y verificación visual

Playwright (Chromium, sesión de Director) sobre `http://127.0.0.1:8001`:

- 17 rutas de catálogo → todas HTTP 200, `has500=false`, 0 errores de consola.
- Alta de obra con 2 autores, 1 categoría y colecciones → OK.
- Edición conserva pivotes (autores y colecciones preseleccionados) → OK.
- Alta/edición/borrado de autor, categoría y colección (con descripción) → OK.
- Alta de ejemplar restringido y edición a `PERDIDO` → OK (BD y listado).
- Formularios sin `cota`, `shelf_level`, `condition`, `stock`, `estado`,
  `book_case_id`; pantallas sin textos “Cota/Estante/Condición/Stock”.

**Cumple.**

### 2.6 Tests

| Comando | Resultado |
|---|---|
| `php artisan test --compact` | **336/336**, 897 aserciones, 1 risky preexistente |
| Filtro de catálogo (`BookControllerTest`, `BookCopyControllerTest`, `AuthorControllerTest`, `BookCategoryTest`, `BookCollectionControllerTest`, `BookServiceTest`, `CatalogSchemaTest`, `BookTest`, `BookCopyAvailabilityTest`) | **116/116**, 324 aserciones |
| `php artisan migrate:fresh --seed` | OK |
| `php artisan route:list` | OK, 105 rutas |
| `php -l` en PHP tocados | OK |

**Cumple.**

---

## 3. Decisiones y desviaciones

1. **Base de datos:** este host no tiene binarios de PostgreSQL; la verificación
   de migraciones y la suite se ejecutaron sobre SQLite (motor de tests). Las
   migraciones usan operaciones portables y no incluyen SQL exclusivo de
   PostgreSQL.
2. **`barcode` conservado** por D2, aunque el gate G2 lo enumere entre las
   columnas a retirar. Conflicto resuelto a favor del ADR aprobado.
3. **Circulación legada adaptada** en F2-T4 para no romperla antes de F4:
   la ocupación vive en `transaction_details`; devolución `dañado → DE_BAJA`,
   `perdido → PERDIDO`.
4. **`CatalogSeeder`** añadido solo para `local`/`testing`; no se ejecuta en
   producción.
5. **`images/imagen_portada`** y `deleted_at` se conservan por D1/D2.
6. **Vista `v_book_copy_status`** diferida a F4-T3 por dependencia de
   `readings`/`inspections`.

---

## 4. Deuda residual

- [ ] `book_copies.donation_id` y su FK → **F3-T6**.
- [ ] `BookCopy::available()` completo (lectura activa + inspección) y vista
  `v_book_copy_status` → **F4-T3**.
- [ ] Retirar `Book::loans()` / `Book::reservations()` y modelos legados →
  **F7-T2**.
- [ ] Vistas legadas de `transactions`/`fines` muestran `cota` como `—` hasta
  F4/F5; no rompen.
- [ ] La rama no se mergea a `develop`; queda para revisión del dueño.

---

## 5. Siguiente fase habilitada

**F3 — Donaciones** (`rewrite/f3-donaciones`), comenzando por **F3-T1**
(`donors`), una vez que el dueño apruebe este cierre y mergee la rama.
