# Hardening pre-F4 — RF-12, auditoría de legado y P0 visual

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f3-donaciones`
- **Commits:** `a9de26d`, `2fe7402`, `c4acd35`
- **Alcance:** cerrar los tres pendientes declarados al aprobar G3, antes de
  iniciar F4. No se creó una fase nueva ni se renumeraron tareas.

---

## 1. RF-12 — Vincular ejemplares a donaciones aceptadas

**Problema:** la FK `book_copies.donation_id` existía, pero el formulario de
ejemplares no permitía elegir donación y el servidor aceptaba cualquier
`donation_id` insertado por código.

**Implementación:**

- `Donation::acceptedBibliographic()`: scope reutilizable con
  `donation_type = BIBLIOGRAFICA` y `status = ACEPTADA`.
- `StoreBookCopyRequest` / `UpdateBookCopyRequest`:
  - `donation_id` nullable, entero y `Rule::exists` restringido a donaciones
    bibliográficas aceptadas.
  - Mensaje: “Solo se puede vincular una donación bibliográfica en estado
    aceptada.”
- `BookCopyController::create/edit`: lista solo donaciones elegibles; `show`
  carga `donation.donor`.
- Vistas `book-copies/create/edit`: selector “Donación de procedencia” con
  opción “Sin donación asociada” y ayuda RF-12.
- Vista `book-copies/show`: muestra donación, donante, fecha y tipo; enlaza al
  detalle de la donación si el usuario tiene `register_donations`.

**Pruebas nuevas (6):**

- Vincular donación bibliográfica aceptada.
- Rechazar donación no bibliográfica.
- Rechazar donación `RECIBIDA` y `RECHAZADA`.
- Rechazar donación inexistente.
- Actualizar y quitar el vínculo.
- Mostrar la procedencia en la ficha del ejemplar.

---

## 2. Auditoría de donaciones del legado

**Problema:** las transacciones `donacion` sin `donor_id` no pueden convertirse
en donaciones (`donor_id` NOT NULL). Había que poder detectarlas y exportarlas
antes de que F7-T2 elimine las tablas `legacy_*`.

**Implementación:** comando

```bash
php artisan donations:audit-legacy
php artisan donations:audit-legacy --export=/ruta/auditoria.csv
php artisan donations:audit-legacy --fail-on-findings
```

Reporta:

1. Transacciones de donación totales, con y sin donante.
2. Donaciones creadas por el backfill.
3. Transacciones sin donante con sus ejemplares.
4. Ejemplares de transacciones con donante que siguen sin `donation_id`.
5. Exportación CSV de ambos grupos.
6. `--fail-on-findings` devuelve exit code 1 para CI.
7. Si las tablas legadas ya no existen, termina limpiamente con un aviso.

**Prueba real en PostgreSQL** con fixture legado:

| Caso | Resultado |
|---|---|
| `TRX-LEGACY-DON-1` con donante | 2 ejemplares (`LEG-1`, `LEG-2`) sin vínculo |
| `TRX-LEGACY-DON-2` sin donante | 1 ejemplar (`LEG-3`) no mapeable |
| Hallazgos | **3 filas** |
| CSV | `issue,transaction_id,code,transaction_date,detail_id,book_copy_id,barcode` |

**Pruebas nuevas (4):** reporte con hallazgos, `--fail-on-findings`, exportación
CSV y base limpia.

---

## 3. P0 — Playwright visual final

Se ejecutó un barrido Chromium con el Director sobre:

- 28 rutas autenticadas (índices y formularios de todos los módulos).
- 6 rutas móviles representativas (390 px).
- 3 rutas de invitado (`/`, `/login`, `/register`).

**Resultado: 361 comprobaciones, 0 fallos.**

Por ruta se verificó:

- HTTP 200 y `h1` visible.
- Sidebar visible y **4 acordeones** en escritorio.
- Miga de pan visible en escritorio y empieza en “Inicio”.
- `h1` alineado con `PAGE_TITLES` (prefijo estático + sufijo de registro
  cuando aplica).
- Fondo `paper #f7f5f0`, `h1` carbón `#0A0A0A`.
- Ausencia de colores sepia prohibidos en estilos computados.
- Sin overflow horizontal; móvil con hamburguesa visible.
- Cero errores de consola.

**Correcciones derivadas:**

- 4 hex sueltos tokenizados:
  - `verify-email` y `auth-session-status` → `success-soft/line`.
  - `action-link` delete → `danger-soft/line`.
  - badge Director del dashboard → `warning-soft/line`.
- 3 títulos alineados con `PAGE_TITLES`: `book-copies.create`,
  `roles.index`, `permissions.index`.
- `book-copies.edit` normalizado a “Editar ejemplar”.

**Evidencia visual versionada:**

- [dashboard-desktop.png](capturas-p0/dashboard-desktop.png)
- [dashboard-mobile.png](capturas-p0/dashboard-mobile.png)
- [book-copies-create-desktop.png](capturas-p0/book-copies-create-desktop.png)
- [donations-desktop.png](capturas-p0/donations-desktop.png)

> El dashboard conserva un `h1` personalizado (“Le damos la bienvenida, …”)
> distinto del título del documento (“Panel de control”); es una excepción
> intencional de bienvenida, no una miga ni un módulo.

---

## 4. Verificación

| Comando | Resultado |
|---|---|
| `php -l` (archivos tocados) | Sin errores |
| `php artisan route:list` | OK, 110 rutas |
| `npm run build` | OK |
| `php artisan migrate:fresh --seed` (PostgreSQL 17.12) | OK |
| `php artisan test --compact` (SQLite) | **382/382**, 1084 aserciones, 1 risky |
| Suite completa PostgreSQL 17.12 | **382/382**, 1084 aserciones, 1 risky |
| Playwright P0 | **361/361**, 0 fallos |
| `donations:audit-legacy` (fixture PG) | 3 hallazgos, CSV correcto |

---

## 5. Deuda residual

- El visto bueno visual final del dueño sobre las capturas versionadas.
- La auditoría de producción de `transactions.donacion` con `donor_id NULL`
  debe ejecutarse **antes de F7-T2**, que elimina las tablas `legacy_*`.
- RF-12 ya está cubierto en la UI; no queda deuda funcional de ese requisito.

## 6. Siguiente tarea habilitada

`F4-T1` · Crear `readings` con índices únicos parciales.
