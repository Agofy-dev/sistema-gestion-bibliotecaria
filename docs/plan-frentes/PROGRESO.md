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
| 1 | Justificación del alcance (Frente 1) | ✅ |
| 3A | Frente 3: brechas (permiso Bibliotecario, menú Donantes, `vence_en` en autorización) | ✅ |
| 4A | Frente 4: modelo/servicio/permisos de solicitudes | ✅ |
| 4B | Frente 4: UI catálogo, listados, notificaciones, entrega | ✅ |
| 5A | Frente 5: límite 3 con bloqueo, alerta y horario de biblioteca | ✅ |
| 5B | Frente 5: pausa con motivo, reserva y devolución (dominio) | ✅ |
| 5C | Frente 5: Mis lecturas, listados y buscadores (UI + e2e) | ✅ |
| 6A | Frente 6: renglones de donación y validaciones (dominio) | ✅ |
| 6B | Frente 6: formulario dinámico con «Agregar», vistas y e2e | ✅ |
| 7A | Frente 7A: welcome, inicio, avatar | ✅ |
| 7B | Frente 7B: tarjeta de cuenta accionable y procesos por rol | ✅ |
| 7C1 | Frente 7C: validaciones por campo y límite de intentos | ✅ |
| 7C2 | Frente 7C: rediseño de filtros en todos los módulos | ✅ |
| F | Cierre: suite completa, e2e, PostgreSQL, documentación | ✅ |

Leyenda: ⏳ pendiente · 🔄 en curso · ✅ verificado · ⚠️ con deuda anotada.

## Registro por fase

### Fase 0 · Entorno y línea base ✅
- `composer install`, `npm install`, `.env` desde `.env.example` (SQLite), `key:generate`, `migrate:fresh --seed`, `npm run build`.
- `php artisan test --compact`: **543 tests, 508 pasados, 35 omitidos (`@group pgsql`), 0 fallos**.
- `pw test casos-de-uso.spec.ts`: **26/26 e2e** en SQLite (~33 s).

### Fase 3A · Frente 3 ✅
- RBAC: `bibliotecario` recibe `gestionar_incidencias_sanciones`; `administrar_reglas_sancion` sigue solo en `director`.
- Menú: Donantes movido de Administración a Circulación (mismo gate `registrar_donaciones`).
- `Usuario::restriccionesActivas()` y `v_restricciones_activas` respetan `vence_en` (migración nueva, solo pgsql).
- Buscador en el registro de incidencias (lector, lectura, ejemplar; límite 50).
- Verificación: suite **553 tests, 517 pasados, 36 omitidos, 0 fallos**; e2e **26/26** tras actualizar la matriz de actores.
- Commits: `e153cf6`, `72f7307`.
- Deuda: el test de la vista pgsql queda omitido en SQLite; verificar en clementine en la fase de cierre.

### Fase 4A · Frente 4 (dominio) ✅
- Zona horaria `America/Caracas`; tabla `solicitudes_lectura` (22 tablas de dominio), modelo, factory y `ServicioSolicitudesLectura` (solicitar, aprobar, rechazar, entregar, rechazarPorSancion) con cupo de 3.
- Hook en `ServicioSanciones::aplicar`: una sanción que retira `leer_en_sala` rechaza las solicitudes pendientes.
- Verificación: suite **582 tests, 546 pasados, 36 omitidos, 0 fallos**; guard de idioma OK; e2e **26/26**.
- Commit: `513d218`.

### Fase 4B · Frente 4 (interfaz) ✅
- 8 rutas `solicitudes.*`; botón "Solicitar" por ejemplar disponible en el catálogo; listado/ficha del Bibliotecario con aprobar, rechazar (motivo) y entregar; "Mis solicitudes" del lector con motivo del rechazo.
- E2E CU-22 agregado (solicitar → aprobar → entregar → rechazo visible).
- Verificación: suite **598 tests, 562 pasados, 36 omitidos, 0 fallos**; guard de idioma OK; e2e **27/27**.
- Commit: `c6ada9d`.

### Fase 5A · Frente 5 (límite y horario) ✅
- Índice `lecturas_lector_activa` no único; límite de 3 con bloqueo del lector y mensaje del plan.
- `App\Support\HorarioBiblioteca` (lun–vie 08:00–16:00, `America/Caracas`) validado en entrega y devolución; `config/biblioteca.php` permite desactivarlo en suites (phpunit y e2e).
- Verificación: suite **616 tests, 580 pasados, 36 omitidos, 0 fallos**; e2e **27/27** con RN-02 reescrito al límite de 3.
- Commit: `d5a613b`.

### Fase 5B · Frente 5 (dominio de devoluciones) ✅
- Columnas `pausada_en`, `motivo_pausa`, `reserva_vence_en`, `devolucion_solicitada_en`; estados derivados en `Lectura`; `pausar`/`reanudar`/`solicitarDevolucion`; reserva hasta las 16:00 del siguiente día hábil (`HorarioBiblioteca::proximaReserva`); la inspección limpia la pausa.
- Verificación: suite **637 tests, 601 pasados, 36 omitidos, 0 fallos**; e2e **27/27**; guard de idioma OK.
- Commit: `001fa5a`.

### Fase 5C · Frente 5 (interfaz) ✅
- «Mis lecturas» con pausa/reanudación/devolución, reserva y vencimiento; filtros y estado en el listado del personal; CU-23 e2e.
- Verificación: suite **649 tests, 613 pasados, 36 omitidos, 0 fallos**; e2e **28/28**; guard de idioma OK.
- Commit: `2a9b9a5`.

### Fase 6A · Frente 6 (dominio) ✅
- Tabla `renglones_donacion` (23 tablas de dominio) con backfill; validación de cantidades 1–1000, dinero decimal, moneda y donante; el payload antiguo sigue funcionando.
- Verificación: suite **677 tests, 637 pasados, 40 omitidos, 0 fallos**; e2e **28/28**; guard de idioma OK.
- Commit: `e31048a`.

### Fase 6B · Frente 6 (interfaz) ✅
- Formulario multi-renglón con «Agregar» (Alpine), campos por tipo, errores por fila y resumen de renglones en listado, ficha y reporte; CU-24 e2e.
- Verificación: suite **682 tests, 642 pasados, 40 omitidos, 0 fallos**; e2e **29/29**; guard de idioma OK.
- Commit: `021bedf`.

### Fase 7A · Frente 7 (navegación y avatar) ✅
- Welcome sin «Ir a la biblioteca»/«Crear cuenta»; inicio con «Consultar catálogo» + «Solicitar lectura en sala»; foto de usuario persistida (columna `foto`, drag-and-drop, JPG/PNG/WebP ≤ 2 MB) visible en todos los círculos; menú del pie del sidebar con Mi estado/Perfil/Cerrar sesión.
- Verificación: suite **687 tests, 647 pasados, 40 omitidos, 0 fallos**; e2e **30/30**; guard de idioma OK.
- Commit: `b72940b`.

### Fase 7B · Frente 7 (tarjeta de cuenta) ✅
- `ServicioResumenCuenta` + VO `ResumenCuenta`/`ResumenModulo`; tarjeta con sanción y días de suspensión, contadores por rol y campana con el detalle activo/pendiente/finalizado; cédula/correo/fecha se retiraron (viven en Perfil).
- Verificación: suite **694 tests, 654 pasados, 40 omitidos, 0 fallos**; e2e **30/30**; guard de idioma OK.
- Commit: `e67420f`.

### Fase 7C1 · Frente 7 (validaciones y límite) ✅
- `PatronesValidacion` compartido (nombre, cédula, teléfono) aplicado en registro, login, usuarios, perfil y HTML `pattern`; límite restaurado a 5 intentos por correo+IP con mensaje de espera.
- Verificación: suite **702 tests, 662 pasados, 40 omitidos, 0 fallos**; e2e **30/30**; guard de idioma OK.
- Commit: `5394995`.

### Fase 7C2 · Frente 7 (panel de filtros) ✅
- Panel de filtros compartido y unificado en todos los módulos sin cambiar su funcionamiento (buscador, estados, tipos, fechas y botones de limpiar/aplicar).
- Verificación: línea base de cierre **702 tests, 662 pasados, 40 omitidos, 0 fallos**; e2e **30/30**; guard de idioma OK.
- Commit: `66d54df`.

### Fase 1 · Justificación del alcance ✅
- `docs/plan-frentes/JUSTIFICACION-ALCANCE.md`: el sistema es un sistema de gestión y control de préstamo de lectura en sala; ciclo catálogo → solicitud → entrega → pausa/reserva → devolución con inspección → sanción → reportes; exclusiones justificadas (préstamo circulante, multas, devolución diaria, correo, API/SPA).
- Casos de uso: `docs/rewrite/02-brecha-clases-casos-de-uso-rbac.md` §2.2 documenta CU-22…CU-24 y la relación **«extend»** entre «Registrar donante» y CU-14 (la donación exige donante existente; el alta es condicional, no un `«include»`).
- Sin cambios de código ni de normativa congelada. Guard de idioma: 0 hallazgos (los documentos no entran en su alcance).
- Commit: `bae420a`.

### Fase F · Cierre ✅
- Documentación de cierre: `CIERRE-FRENTES-3-7.md`, `AGENTS.md`, `README.md`, `07-registro-de-progreso.md`.
- Verificación final: SQLite **705 tests, 665 pasados, 40 omitidos, 0 fallos**; e2e **30/30**; guard de idioma 0.
- PostgreSQL 17.12 (clementine, `ramo_sucre_test`): **702/702 tests, 2879 aserciones, 0 fallos, 0 omitidos** (~17,6 min); tras la revisión, **38/38** de incidencias y sanciones incluidas las 3 pruebas nuevas.
- La corrida pgsql destapó cuatro problemas que SQLite ocultaba; corregidos en `dd07aef` (zona horaria de sesión, microsegundos, CHECK de `vence_en` y savepoints en las pruebas de CHECK).
- Revisión del PR aplicada: bitácora sin atribución exclusiva al Director y edición de incidencias pendientes (`incidencias.editar`/`incidencias.actualizar`).
- Rama lista para el PR a `develop`.
