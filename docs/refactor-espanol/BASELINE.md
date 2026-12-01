# Baseline de F0 — refactor a español

> **Fecha:** 2026-11-30.
> **Base:** PR #4, head `6d58d06053846937f11b598bf180b8343d2e3648` (`6d58d06`).
> **Rama de trabajo:** `refactor/spanish-codebase`.
> **Tag de rollback:** `pre-espanol` (apunta a `6d58d06`).
> **Worktree:** `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-83f61be7-0518514929f0b87f`.

---

## 1. Entorno

| Herramienta | Versión |
|---|---|
| PHP | 8.5.13 |
| Laravel | 13.8.0 |
| Composer | 2.11.3 |
| Node | 24.21.0 |
| npm | 11.19.0 |
| PostgreSQL | 17.12 (verificación en `clementine`) |
| SQLite | `:memory:` (tests) |

Dependencias instaladas en el worktree: `composer install`, `npm install --ignore-scripts`, `npm run build`.

## 2. Suite de tests

```text
520 tests, 485 passed, 35 skipped, 0 failed, 2001 assertions, ~20 s
```

Los 35 omitidos son pruebas que dependen de PostgreSQL o de un entorno específico; se revisan en F9.

## 3. Build de assets

```text
vite v8.0.11
56 modules transformed
public/build/manifest.json
public/build/assets/app-BImNKVWR.css   56.93 kB
public/build/assets/app-hXBokQ4a.js    86.49 kB
built in ~1 s
```

`public/build/` no se commitea; cualquier checkout nuevo debe ejecutar `npm install && npm run build` antes de tests que rendericen Blade.

## 4. Guard de idioma (baseline esperado)

```text
php scripts/verificar-idioma.php --summary
Archivos escaneados: 318
Archivos omitidos (framework/Breeze/vendor): 42
Hallazgos: 7608
```

El guard **falla a propósito** en la base `6d58d06`: el código de dominio sigue en inglés. Debe llegar a 0 hallazgos al cierre de F9. Los términos más frecuentes del baseline son `User`, `BookCopy`, `Donation`, `books`, `users`, `permissions`, `readings`, `authors`, `Reading`, `SanctionRule`, `Inspection`, `Sanction`, etc.

Comando disponible:

```bash
composer idioma
```

No se agregó a `composer test` para no bloquear la suite durante el refactor; se integra en F9.

## 5. Documentos de F0

| Archivo | Propósito |
|---|---|
| `docs/rewrite/adr/0004-idioma-espanol.md` | ADR que deroga ADR-0001 D3 y fija español de dominio/framework inglés |
| `docs/refactor-espanol/GLOSARIO.md` | Fuente única de nombres (tablas, columnas, clases, rutas, vistas, permisos) |
| `docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md` | Plan F0–F9, 62 tareas |
| `AGENTS.md` | Política de idioma y estado real del rewrite |
| `docs/rewrite/03-arquitectura-y-convenciones.md` | Política de nombres actualizada |
| `docs/rewrite/00-contexto-y-fuentes.md` | Glosario ES y alcance actualizado |
| `scripts/verificar-idioma.php` | Guard de idioma |

## 6. Estado de código

F0 **no modifica código de dominio**. Solo agrega documentación, el glosario, el guard y el script de Composer. La primera modificación de código ocurre en F1 (línea base de base de datos + modelos).

## 7. Próximo paso

F1-T1: migraciones de identidad y RBAC en español (`usuarios`, `roles`, `permisos`, `rol_permiso`), con `migrate:fresh --seed` y la suite verde.
