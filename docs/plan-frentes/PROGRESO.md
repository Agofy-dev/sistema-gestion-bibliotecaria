# Progreso · Plan por frentes (`~/plan.md` + notas del profesor)

> Estado vivo de la ejecución orquestada. Cada fase la implementa un subagente y el
> orquestador la verifica antes de continuar. Para retomar tras una compactación:
> leer este archivo y `git log --oneline`.

## Decisiones fijadas

- **Rama:** `feature/frentes-3-7` (renombrada desde `docs/plan-audit-tooling`), worktree original de T3.
- **Sanciones:** se sigue `plan.md`: el Bibliotecario registra incidencias y sanciones; solo el Director administra las reglas.
- **Devolución del lector:** el lector marca *devolución pendiente*; el Bibliotecario confirma con la inspección física obligatoria.
- **Donaciones monetarias:** mayor que cero con hasta 2 decimales, sin tope de 1000. Libros y artículos: enteros 1–1000.
- **Notificaciones:** solo dentro de la aplicación (sin correo).
- **Avatar:** se persiste; columna `foto` y archivo en disco público.
- **Cota vs ISBN:** `cota` sigue siendo el identificador único del ejemplar; el ISBN es metadato de la obra.
- **Datos:** desechables (`migrate:fresh --seed`). SQLite local para iterar; PostgreSQL en clementine para las compuertas `pgsql`.

## Fases

| # | Fase | Estado |
|---|---|---|
| 0 | Entorno + línea base (543 tests, 26/26 e2e) | ✅ |
| 1 | Justificación del alcance (Frente 1) | ⏳ |
| 3A | Frente 3: brechas (permiso Bibliotecario, menú Donantes, `vence_en` en autorización) | ⏳ |
| 4A | Frente 4: modelo/servicio/permisos de solicitudes | ⏳ |
| 4B | Frente 4: UI catálogo, listados, notificaciones, entrega | ⏳ |
| 5A | Frente 5: límite 3 con bloqueo y alerta | ⏳ |
| 5B | Frente 5: horario de biblioteca + zona horaria `America/Caracas` | ⏳ |
| 5C | Frente 5: pausa con motivo, reserva, Mis lecturas, devolución | ⏳ |
| 5D | Frente 5: listados de préstamos/devoluciones con buscadores | ⏳ |
| 6 | Frente 6: donaciones con renglones y cantidades | ⏳ |
| 7A | Frente 7A: welcome, inicio, avatar | ⏳ |
| 7B | Frente 7B: tarjeta de cuenta accionable y procesos por rol | ⏳ |
| 7C | Frente 7C: filtros, validaciones y límite de intentos | ⏳ |
| F | Cierre: suite completa, e2e, PostgreSQL, documentación | ⏳ |

Leyenda: ⏳ pendiente · 🔄 en curso · ✅ verificado · ⚠️ con deuda anotada.

## Registro por fase

### Fase 0 · Entorno y línea base ✅
- `composer install`, `npm install`, `.env` desde `.env.example` (SQLite), `key:generate`, `migrate:fresh --seed`, `npm run build`.
- `php artisan test --compact`: **543 tests, 508 pasados, 35 omitidos (`@group pgsql`), 0 fallos**.
- `pw test casos-de-uso.spec.ts`: **26/26 e2e** en SQLite (~33 s).
