# Fase 0 · Decisiones y línea base

> **Objetivo:** congelar el punto de partida y tomar las decisiones que
> condicionan todo el rewrite. No se escribe código de dominio en esta fase.
> **Gate:** [G0](../04-plan-de-fases.md#g0--línea-base).
>
> ⚠️ **Antes de F0-T1:** completar **P0**, el merge de la línea base de UI
> ([`../08-linea-base-ui.md`](../08-linea-base-ui.md)).

---

## F0-T1 · Sellar línea base

- **Estado:** `[x]` (2026-11-29)
- **Depende de:** —
- **Rama:** `develop` / `t3/c03391f7`
- **Objetivo:** poder volver exactamente al estado legacy si algo sale mal.

**Resultado**

- Tag `legacy-lending` → commit `b2eb273` (anotado).
- Snapshot: `docs/rewrite/informes/schema-legacy.sql` (438 líneas).
  La conexión de desarrollo es **SQLite**, así que se usó
  `php artisan schema:dump`; si el entorno cambia a PostgreSQL, repetir con
  `pg_dump --schema-only`.
- Suite base: `docs/rewrite/informes/tests-legacy.txt` → 328/328 tests,
  859 aserciones, 1 risky.

**Alcance**

1. Verificar que `develop` está limpio y al día.
2. Crear tag anotado `legacy-lending` en el HEAD actual.
3. Guardar un snapshot del esquema (sin datos) en `docs/rewrite/informes/`.
4. Ejecutar la suite actual y guardar el resultado (aunque haya fallos).
5. Anotar en [`07-registro-de-progreso.md`](../07-registro-de-progreso.md) la
   fecha, el commit y el conteo de tests.

**Comandos**

```bash
git status
git log --oneline -5
git tag -a legacy-lending -m "Último estado del modelo de préstamo circulante"
git push origin legacy-lending

# Snapshot de esquema (no leer .env; usar la conexión configurada)
# Desarrollo actual (SQLite):
php artisan schema:dump
cp database/schema/sqlite-schema.sql docs/rewrite/informes/schema-legacy.sql
rm -rf database/schema

# Si el entorno es PostgreSQL:
# pg_dump --schema-only --no-owner --no-privileges "$DB_URL" > docs/rewrite/informes/schema-legacy.sql

php artisan test --compact | tee docs/rewrite/informes/tests-legacy.txt
```

**Criterios de aceptación**

- [x] Tag `legacy-lending` existe localmente en `b2eb273`.
- [x] `docs/rewrite/informes/schema-legacy.sql` contiene las 18 tablas de dominio.
- [x] `docs/rewrite/informes/tests-legacy.txt` registra el resultado base.
- [x] Registro actualizado.

**Nota:** el push del tag queda pendiente si el remoto no está configurado;
no se ejecutó `git push` para no publicar sin autorización.

**Riesgos**

- El `pg_dump` puede requerir credenciales; **no** imprimirlas ni commitearlas.
  Si no hay acceso, usar el volcado SQLite del método de [01](../01-brecha-base-de-datos.md).

---

## F0-T2 · ADR de alcance

- **Estado:** `[ ]`
- **Depende de:** F0-T1
- **Rama:** `rewrite/f0-decisiones`
- **Objetivo:** cerrar por escrito las 6 decisiones que bloquean F1–F7.

**Entregable:** `docs/rewrite/adr/0001-alcance-del-rewrite.md` (crear carpeta
`adr/` si no existe). Formato: contexto → decisión → consecuencias.

### Decisiones a registrar

| # | Decisión | Opciones | Recomendación |
|---|---|---|---|
| D1 | Soft deletes | (a) eliminarlos para calcar el ER; (b) conservarlos como extensión documentada | **(b)** conservar `deleted_at` en tablas de negocio, documentado como desviación |
| D2 | Extensiones operativas | `book_copies.barcode`, `users.telefono`, `books.imagen_portada` | Mantener solo si el dueño lo aprueba; si no, eliminar en F2/F1. **`barcode` es el caso más delicado** |
| D3 | Naming | (a) inglés snake_case del diccionario; (b) mantener español actual | **(a)**; la UI sigue en español |
| D4 | Estrategia de datos | (a) `migrate:fresh`; (b) backfill; (c) híbrido | En desarrollo **(a)**; migraciones igualmente reversibles |
| D5 | Ubicación de Donaciones y Reportes en el sidebar | Circulación / Acervo / nuevo acordeón | Donaciones en **Circulación**; Reportes en **Administración** |
| D6 | Interpretación de permisos | ¿`manage_books` cubre autores? ¿`manage_categories` cubre colecciones? | **Sí** a ambas; registrar la interpretación |
| D7 | Roles fijos | ¿Se permite crear/eliminar roles? | **No**: solo editar descripción y asignar permisos (RF-16) |
| D8 | Verificación de correo | El RF no la exige; Breeze la tiene | Mantenerla desactivada en registro (ya lo está) y no bloquear login |

**Criterios de aceptación**

- [ ] Las 8 decisiones están escritas con su justificación.
- [ ] Cada una tiene impacto explícito en tareas (`F1-T1`, `F2-T4`, …).
- [ ] El dueño aprobó el ADR (firma o comentario en el archivo).
- [ ] El tablero y los documentos `01`/`02` se corrigen si alguna decisión
      contradice lo escrito.

**Nota para el agente:** si el dueño no responde, **no** elegir por cuenta
propia. Marcar `[!]` y detenerse.

---

## F0-T3 · Versionar artefactos normativos ✅

- **Estado:** `[x]` (corpus inicial, 2026-11-29)
- **Depende de:** —
- **Objetivo:** que el repo sea autosuficiente para cualquier agente.

**Hecho**

- `docs/diagramas-CU-Clases-ER-DB-png/` con los 5 PNG + ZIP del entregable.
- `docs/rewrite/normativa/RF.md` (v1.5.4), `RN.md` (v0.3), `RNF.md` (v0.6).
- `docs/rewrite/normativa/fuente-diagramas/` con los `.drawio`/`.xml` editables.
- `docs/rewrite/normativa/diccionario-de-datos.md`.
- Este corpus de documentación.

**Pendiente de verificación**

- [ ] Confirmar que las versiones citadas siguen siendo las vigentes antes de
      empezar F1.

---

## Gate G0

- [ ] F0-T1, F0-T2 y F0-T3 cerradas.
- [ ] ADR aprobado.
- [ ] Tag `legacy-lending` visible.
- [ ] Suite base registrada.
