# Fase 4 · Cierre y gate G4

- **Fecha:** 2026-11-30
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `rewrite/f4-lecturas` (desde `develop`, sin merge)
- **Base:** `develop` @ `4528390`
- **Estado:** **G4 APROBADO CON OBSERVACIONES**

---

## 1. Tareas completadas

| Tarea | Resultado | Commit |
|---|---|---|
| F4-T1 · Crear `readings` | Índices únicos parciales + UNIQUE (id, book_copy_id) | `0eec210` |
| F4-T2 · Crear `inspections` | CHECK pgsql, corrección única y FK compuesta | `3e0eeb4` |
| F4-T3 · Modelos y vista | `Reading`, `Inspection`, `v_book_copy_status`, disponibilidad derivada | `4624d5e` |
| F4-T4 · `ReadingService` | Alta con RN-02/05/06, locks y auditoría RN-07 | `8b996d2` |
| F4-T5 · `InspectionService` | Cierre obligatorio con inspección y corrección única | `fce1123` |
| F4-T6 · Controller y rutas | 6 rutas con permisos de un argumento | `9724dbc` |
| F4-T7 · Vistas | Listado, alta y detalle con cronología y corrección | `9700289` |
| F4-T8 · Migración y conmutación | Comando idempotente, `FineService`, legado retirado | `fc5ef0b` |
| F4-T9 · Tests RN | 11 casos RN-02…RN-07 | `850ebc2` |
| Ajuste de gate | Pantallas de ejemplar leen la vista | `bde0276` |

---

## 2. Gate G4 · criterio por criterio

| # | Criterio | Evidencia | Estado |
|---|---|---|---|
| 1 | `transactions`, `transaction_details`, `loans` y `reservations` sin uso por la aplicación | `routes/web.php` sin `transactions.*`; `/transactions` → **404**; `route:list` 109 rutas y `grep transactions\. routes/ app/Http/Controllers resources/views` vacío; `FineController` ya no carga `transaction` | ✅ |
| 2 | `readings` con índices únicos parciales (lector y ejemplar) | `\d readings` en PostgreSQL 17.12: `readings_active_reader` y `readings_active_copy` con `WHERE finalized_at IS NULL`; pruebas SQL directas devuelven `23505` | ✅ |
| 3 | `inspections` con corrección única y FK compuesta | `\d inspections`: `inspections_corrects_unique`, `inspections_id_reading_unique`, `inspections_result_check` y FK `(corrects_inspection_id, reading_id) → inspections(id, reading_id)` | ✅ |
| 4 | `v_book_copy_status` creada y usada por las pantallas de ejemplar | Vista PostgreSQL inspeccionada; `BookCopy::is_available`, `physical_condition` y `hasActiveReading()` leen la vista en pgsql; `BookCopyStatusViewTest` 3/3 en pgsql | ✅ |
| 5 | Una segunda lectura activa del mismo lector devuelve error | HTTP **422** (`reader_user_id`) + `23505 readings_active_reader` a nivel de BD | ✅ |
| 6 | Finalizar una lectura sin inspección es imposible | `readings.finalize` exige `result`; sin inspección la lectura sigue activa; no existe endpoint de devolución (`Route::has('transactions.return') === false`) | ✅ |
| 7 | Bibliotecario no puede operar ejemplar restringido (403) | 403 en alta y en finalización para Bibliotecario; Director autorizado y auditado | ✅ |
| 8 | Tests RN-02/03/04/05/06 verdes | `BusinessRulesTest` 11/11 + suites de servicio/controlador; SQLite **428/428** (4 skip esperados) y PostgreSQL **432/432** | ✅ |

> G4 de [`04-plan-de-fases.md`](../04-plan-de-fases.md) queda marcado como
> aprobado con las mismas evidencias.

---

## 3. Verificación técnica

| Comprobación | Resultado |
|---|---|
| `php -l` sobre todos los PHP tocados | Sin errores |
| `php artisan migrate:fresh --seed` (SQLite) | OK |
| `php artisan migrate:fresh --seed` (PostgreSQL 17.12) | OK |
| `php artisan route:list` | 109 rutas, sin excepciones |
| `php artisan test --compact` (SQLite `:memory:`) | **428/428**, 4 skipped, 1259 aserciones |
| `php artisan test --compact` (PostgreSQL 17.12) | **432/432**, 1274 aserciones, 0 skipped |
| `npm run build` (Tailwind v3) | OK |
| Playwright crear → finalizar → corregir → listado → ejemplar | 8/8 pasos, **0 errores de consola** |
| Migración legada en PostgreSQL | 3 lecturas, 3 inspecciones, 1 ejemplar `PERDIDO`, 1 fila no mapeada; segunda pasada omite 3 |
| `\d readings` / `\d inspections` / `\d+ v_book_copy_status` | Coinciden con el diccionario |

Capturas: [`informes/capturas-f4/`](capturas-f4/).

---

## 4. Decisiones relevantes de la fase

1. **Una lectura = un lector + un ejemplar** (RN-01/02/03): sin vencimiento,
   sin devolución diaria ni cierre por horario.
2. **Finalización inseparable de la inspección** (RN-04): `ReadingService`
   delega en `InspectionService`; la UI no ofrece otra vía.
3. **Corrección única por original y de la misma lectura**, reforzada por la
   FK compuesta, no sólo por el servicio.
4. **Condición y disponibilidad derivadas**: nunca se escriben en
   `book_copies`; la vista PostgreSQL es la fuente en producción y Eloquent el
   equivalente de tests.
5. **RN-06**: alta, finalización y corrección de ejemplares restringidos son
   exclusivas del Director, con auditoría RN-07.
6. **Migración del legado**: los detalles múltiples de una transacción abierta
   se cierran administrativamente con inspección `BUENAS_CONDICIONES`; se
   documenta como decisión de migración, no como regla nueva.

---

## 5. Observaciones (no bloqueantes)

1. **Excepción de devolución inmediata (RN-04)** del Director no se implementa:
   la propia normativa la deja “pendiente de validación institucional”
   (`RN.md`, decisiones 4). No se inventó el flujo.
2. **Tablas legadas dormidas:** `transactions`, `transaction_details`, `loans`
   y `reservations` siguen existiendo con sus modelos y la FK de `fines`, tal
   como autoriza el gate; se archivan en F5-T9/F7-T2.
3. **Host de desarrollo:** la BD local es SQLite; la verificación PostgreSQL se
   ejecutó contra `clementine` (contenedor `ramo-sucre-postgres`, 17.12). La
   suite pgsql tarda ~12 min por latencia de red, no por fallos.
4. **Cuentas temporales de Playwright** (`auditor.playwright@example.com`,
   `lector.f4@example.com`) viven sólo en la BD de desarrollo.

---

## 6. Deuda residual

- F5-T9: migrar/archivar `fines` y retirar sus FK a `transaction_details`.
- F7-T2: retirar modelos, tablas y permisos legados (`transactions`, `loans`,
  `reservations`, alias `transactions.*` de `User::hasPermission`).
- F5-T8: aplicar sanciones `VIGENTE` al permiso `read_in_room`.
- F5/F6: incidencias, reportes e historial sobre `readings`/`inspections`.

---

## 7. Siguiente fase habilitada

**F5 · Incidencias y sanciones** (gate G5). No se inicia en esta sesión.
