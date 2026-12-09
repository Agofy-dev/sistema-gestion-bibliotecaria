# Cierre de los frentes 3–7

> **Fecha:** 2026-12-09 · **Rama:** `feature/frentes-3-7` ·
> **Plan de origen:** `~/plan.md` (frentes 3 a 7).
> Este documento resume lo entregado, las decisiones tomadas, la verificación
> declarada y la deuda residual. El detalle micro-paso a micro-paso vive en
> [`PROGRESO.md`](PROGRESO.md); la justificación del alcance en
> [`JUSTIFICACION-ALCANCE.md`](JUSTIFICACION-ALCANCE.md).

---

## 1. Alcance entregado

Los frentes 3 a 7 completan el sistema de **lectura en sala** sobre la base del
rewrite y del refactor a español: solicitudes digitales, control de cupo y
horario, pausa/reserva/devolución, donaciones multirrenglón y la capa de
interfaz/validaciones.

| Frente | Micro-pasos | Entregado | Commit(s) |
|---|---|---|---|
| **3** · Brechas de incidencias y sanciones | 3A | Permiso `gestionar_incidencias_sanciones` para el Bibliotecario; Donantes movido a Circulación; restricciones respetan `vence_en`; buscador en el registro de incidencias | `e153cf6`, `72f7307` |
| **4** · Solicitudes de lectura en sala | 4A, 4B | Tabla `solicitudes_lectura` (CU-22); estados `EN_REVISION → APROBADA/RECHAZADA → ENTREGADA`; aprobación, rechazo con motivo y entrega que crea la lectura; hook de sanción; zona horaria `America/Caracas` | `513d218`, `c6ada9d` |
| **5** · Préstamo, límite y devoluciones | 5A, 5B, 5C | Límite de 3 lecturas activas; horario lun–vie 08:00–16:00; pausa con motivo; reserva hasta 16:00 del siguiente día hábil; devolución pendiente; «Mis lecturas»; listados con filtros (CU-23) | `d5a613b`, `001fa5a`, `2a9b9a5` |
| **6** · Donaciones | 6A, 6B | Tabla `renglones_donacion`; cantidades 1–1000; dinero decimal con moneda; formulario dinámico «Agregar»; resumen en listado, ficha y reporte (CU-24) | `e31048a`, `021bedf` |
| **7** · Interfaz y validaciones | 7A, 7B, 7C1, 7C2 | Welcome e inicio reordenados; foto de usuario persistida; tarjeta de cuenta con resumen de procesos por rol; validaciones por campo; límite de 5 intentos; panel de filtros compartido | `b72940b`, `e67420f`, `5394995`, `66d54df` |

---

## 2. Decisiones clave

Estas decisiones quedaron fijadas durante la ejecución y se reflejan en el código
y en la documentación:

1. **Sanciones:** el Bibliotecario registra incidencias y sanciones; solo el
   Director administra las reglas (`administrar_reglas_sancion`).
2. **Devolución del lector:** el lector marca *devolución pendiente*; el
   Bibliotecario confirma con la inspección física obligatoria. El lector nunca
   cierra la lectura.
3. **Donaciones monetarias:** importe mayor que cero con hasta 2 decimales y sin
   tope de 1000. Libros y artículos: enteros 1–1000.
4. **Notificaciones:** solo dentro de la aplicación; no se envía correo.
5. **Avatar:** se persiste en la columna `foto` y en el disco público.
6. **Cota vs ISBN:** `cota` es el identificador único del ejemplar; el ISBN es
   metadato de la obra.
7. **Cupo:** se sustituye el «un único ejemplar activo» de RN-02 por un máximo de
   **3 lecturas activas**, y las solicitudes en revisión o aprobadas consumen
   cupo.
8. **Horario:** la entrega y la devolución se validan dentro del horario
   institucional; el acceso al sistema no se bloquea por hora (RN-09).
9. **Solicitud digital (CU-22):** se agrega como extensión del plan; la
   autorización y la entrega siguen siendo actos del Bibliotecario y nadie
   aprueba su propia solicitud.
10. **Datos:** desechables (`migrate:fresh --seed`); SQLite para iterar y
    PostgreSQL para las compuertas `pgsql`.

---

## 3. Módulos y superficies nuevas

| Superficie | Rutas / piezas principales |
|---|---|
| Solicitudes | `solicitudes.solicitar`, `solicitudes.listar`, `solicitudes.mostrar`, `aprobar`, `rechazar`, `entregar`, `solicitudes.mias`, `solicitudes.mia` |
| Mis lecturas | `MiLecturaController`; pausa, reanudación y devolución pendiente |
| Lecturas | `ServicioLecturas::registrar/finalizar/pausar/reanudar/solicitarDevolucion`; `HorarioBiblioteca` |
| Donaciones | `renglones_donacion`, `RenglonDonacion`, `DonacionController`, formulario multi-renglón |
| Donantes | CRUD `donantes.*` con permiso `registrar_donaciones` |
| Incidencias | Alta, consulta, **edición mientras está pendiente**, anulación sin sanción y sanción (`incidencias.editar/actualizar` solo si `estado = PENDIENTE`) |
| Cuenta e interfaz | `ServicioResumenCuenta`, `ResumenCuenta`, `ResumenModulo`, tarjeta de cuenta, panel de filtros compartido, `PatronesValidacion` |

Modelos de dominio afectados: `SolicitudLectura`, `Lectura` (pausa, reserva,
devolución), `RenglonDonacion`, `Usuario` (`foto`). Migraciones del periodo: las
de `2026_12_06` (vistas derivadas), `2026_12_07` (teléfono de usuario) y las
siete de `2026_12_08` (cota, `vence_en`, solicitudes, tres lecturas, pausa y
reserva, renglones de donación y foto).

---

## 4. Verificación declarada

Verificación ejecutada en la fase F (2026-12-09):

| Comprobación | Resultado |
|---|---|
| PHPUnit (SQLite) | **705 tests · 665 pasados · 40 omitidos (`@group pgsql`) · 0 fallos** |
| Playwright E2E | **30/30** (21 CU + CU-A01 + CU-22…CU-24) |
| Guard de idioma | **0 hallazgos** (`php scripts/verificar-idioma.php`) |
| PostgreSQL 17.12 (clementine) | **702/702** en la corrida completa de la fase F, más **38/38** de incidencias y sanciones (incluidas las 3 pruebas nuevas de edición) tras la revisión |

> La corrida en PostgreSQL destapó y corrigió cuatro clases de problema que
> SQLite ocultaba: la sesión de Postgres no compartía `America/Caracas` con la
> aplicación (desfase de 4 h en `timestamptz`), una aserción con microsegundos
> truncados, un `vence_en` puesto sobre una amonestación (viola su CHECK) y dos
> pruebas de CHECK que dejaban la transacción abortada. Commit `dd07aef`.
>
> Tras la revisión del PR se corrigieron además los textos de bitácora que
> atribuían al Director toda incidencia o sanción (hoy también las registra el
> Bibliotecario) y se añadió la edición de incidencias **mientras están
> pendientes**, con lo que el CRUD queda completo sin reescribir el historial.

---

## 5. Deuda residual

| # | Deuda | Impacto | Dónde se cierra |
|---|---|---|---|
| 1 | ~~Los 40 tests `@group pgsql` solo se omiten en SQLite; falta correrlos en PostgreSQL 17.12~~ | **Cerrada**: 702/702 en PostgreSQL 17.12 (clementine) | Fase F |
| 2 | ~~El test de la vista PostgreSQL del Frente 3A queda omitido en SQLite~~ | **Cerrada**: cubierta por la corrida completa en PostgreSQL | Fase F |
| 3 | CU-22 no existe en el RF v1.5.4, que niega la solicitud digital del lector | Tensión normativa documentada, no funcional | Nota de versión del RF si el dueño lo aprueba |
| 4 | RN-02 dice «un único ejemplar activo» y el sistema aplica 3 | Discrepancia entre normativa y regla operativa | Actualizar RN o registrar la excepción |
| 5 | Notificaciones solo in-app; sin correo | El lector debe entrar a consultar el motivo del rechazo | Decisión de alcance, no bug |
| 6 | El horario es configurable (`config/biblioteca.php`) y se desactiva en suites | Riesgo de que un cambio de configuración oculte la validación real | Revisar en Fase F |
| 7 | Datos de demostración desechables | No hay migración de datos de producción | Política vigente (`migrate:fresh --seed`) |
| 8 | ~~El panel de filtros (7C2) se cerró sin fila propia de verificación en `PROGRESO.md`~~ | **Cerrada**: fila 7C2 registrada con commit `66d54df` | Fase F |

---

## 6. Estado del plan

| # | Fase | Estado |
|---|---|---|
| 0 | Entorno + línea base | ✅ |
| 1 | Justificación del alcance | ✅ |
| 3A | Frente 3: brechas | ✅ |
| 4A / 4B | Frente 4: dominio e interfaz | ✅ |
| 5A / 5B / 5C | Frente 5: límite, dominio y UI | ✅ |
| 6A / 6B | Frente 6: dominio e interfaz | ✅ |
| 7A / 7B / 7C1 / 7C2 | Frente 7 | ✅ |
| F | Cierre: suite completa, e2e, PostgreSQL, documentación | ✅ |

---

## 7. Siguiente paso

Abrir el PR de `feature/frentes-3-7` hacia `develop` con el resumen de los
frentes 3–7 y la verificación de la fase F (702/702 en PostgreSQL, 702 en
SQLite, 30/30 E2E, guard de idioma en 0).
