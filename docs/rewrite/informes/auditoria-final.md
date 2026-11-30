# Auditoría final esquema ↔ diccionario (F7-T6)

- **Fecha:** 2026-11-30
- **Rama:** `rewrite/f7-cierre`
- **Prueba:** `tests/Feature/Schema/SchemaAlignmentTest.php`
- **Comando:** `php artisan test --compact --filter=SchemaAlignmentTest`
- **Esquema de referencia:** [`schema-final.sql`](schema-final.sql) (PostgreSQL 17.12)

## Resultado

| Criterio | Resultado |
|---|---|
| Tablas de dominio | **21/21** |
| Vistas | **3/3** (`v_valid_inspections`, `v_book_copy_status`, `v_active_restrictions`) |
| Columnas declaradas | **coinciden exactamente** con el diccionario + extensiones D1/D2 |
| Columnas no declaradas | **0** |
| PK compuestas | 6/6 (`role_permissions`, `author_book`, `book_category_book`, `book_book_collection`, `sanction_rule_permissions`, `sanction_permissions`) |
| UNIQUE principales | 12/12, incluidos los nuevos de categorías y colecciones |
| FK principales | 20/20 apuntan a la tabla correcta |
| Acciones `ON DELETE` | coinciden con el diccionario §9 (RESTRICT/SET NULL/CASCADE) |
| Tablas legadas | **0** |
| Tablas de dominio no declaradas | **0** |

- PostgreSQL: **9/9 tests, 155 aserciones**.
- SQLite: **7 pasan, 2 omitidos** (acciones de FK y vistas son PostgreSQL).
- Suite completa del cierre G7: **520/520 PostgreSQL, 2077 aserciones**;
  **520 SQLite (485 pasan, 35 omitidos, 0 risky), 2001 aserciones**.

## Lista blanca (ADR-0001)

| Extensión | Tabla(s) | Decisión |
|---|---|---|
| `deleted_at` | `roles`, `users`, `authors`, `book_categories`, `book_collections`, `books`, `book_copies`, `donors` | D1 · soft deletes |
| `books.imagen_portada` | `books` | D2 · extensión de UI |
| `book_copies.barcode` | `book_copies` | D2 · extensión operativa |

Todo lo demás debe existir tal cual el diccionario: el test compara **conjuntos
exactos** de columnas, así que una columna extra fuera de la lista blanca hace
fallar la suite.

## Hallazgos y correcciones

| # | Hallazgo | Corrección |
|---|---|---|
| 1 | Faltaba la vista `v_valid_inspections` (el diccionario la exige) | F7-T5 · `2026_12_06_000001_create_v_valid_inspections_view.php` |
| 2 | `users.suspended_until` seguía en el esquema y no está en el diccionario | F7-T5 · `2026_12_06_000002_drop_suspended_until_from_users.php` |
| 3 | `book_categories.name` y `book_collections.name` no tenían UNIQUE | F7-T6 · `2026_12_06_000003_add_unique_names_to_categorization_tables.php` |

## Cobertura del test

1. Las 21 tablas existen.
2. No existen tablas legadas (`locations`, `book_cases`, `loans`, `reservations`,
   `transactions`, `transaction_details`, `fines`/`legacy_*`).
3. No hay tablas de dominio no declaradas (se excluyen framework y
   `sqlite_*`).
4. Columnas exactas por tabla contra el diccionario + lista blanca.
5. PK esperada por tabla (simple o compuesta).
6. UNIQUE principales (roles, permisos, usuarios, catálogo, lecturas,
   inspecciones, sanciones).
7. FK principales hacia la tabla correcta.
8. Acciones `ON DELETE` (solo PostgreSQL).
9. Las 3 vistas y sus columnas (solo PostgreSQL).

## Conclusión

**El esquema converge con el diccionario.** No quedan diferencias sin
justificar: solo las extensiones D1/D2 aprobadas por el dueño y documentadas en
el ADR-0001.
