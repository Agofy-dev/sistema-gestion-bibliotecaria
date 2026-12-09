# 02 · Brecha de clases, casos de uso, actores y reglas

> Cubre el **diagrama de clases v4.7**, el **diagrama de casos de uso**, los
> **3 actores** y las **13 reglas de negocio**. Complementa a
> [01](01-brecha-base-de-datos.md).

## 0. Estado final (2026-11-30 · cierre F7)

- **15/15 clases** del diagrama implementadas (las 5 nuevas: `Donation`,
  `Reading`, `Inspection`, `Incident`, `SanctionRule`; `Sanction` sustituye a
  `Fine`).
- **21/21 CU + CU-A01** operables con ruta, controlador, Form Request y test.
- **3 roles** fijos (`lector`, `bibliotecario`, `director`) y **19 permisos**
  fijos asignados solo a roles.
- **13/13 RN** demostradas por tests ([`cobertura-rn.md`](informes/cobertura-rn.md)).
- Las clases del código que no estaban en el diagrama (`Transaction`, `Loan`,
  `Reservation`, `Location`, `BookCase`, `RolePermission`, `LoanService`) se
  retiraron en F7-T1/T2.

> Las secciones 1–3 conservan el diagnóstico inicial; la tabla de CU de §2 ya
> refleja el estado final.

---

## 1. Diagrama de clases v4.7 (15 entidades + reportes)

### 1.1 Entidades

| # | Clase UML | Implementación actual | Estado | Tarea |
|---|---|---|---|---|
| 1 | `Usuario` | `User` | 🟡 atributos renombrados; faltan `cambiarEstado`/`cambiarRol` como operaciones de dominio | F1-T1, F1-T6 |
| 2 | `Rol` | `Role` | ✅ `permissions()` cubre `agregarPermiso`/`quitarPermiso` vía `sync()` | F1-T2 |
| 3 | `Permiso` | `Permission` | 🟡 `module/action` en vez de `name/description` | F1-T2 |
| 4 | `Donante` | `Donor` | 🟡 sin `tipoDonante`, `telefono`, `correo` | F3-T1 |
| 5 | `Donacion` | — | ❌ | F3-T2 |
| 6 | `Libro` | `Book` | 🟡 8 atributos faltantes, 3 sobrantes | F2-T1 |
| 7 | `Autor` | `Author` | ✅ (sobran `code`, `status`) | F2-T2 |
| 8 | `CategoriaLibro` | `BookCategory` | 🟡 falta `description`, sobran `code`, `status` | F2-T2 |
| 9 | `ColeccionLibro` | `BookCollection` | 🟡 falta `description`, sobran `code`, `status`, `disable` | F2-T2 |
| 10 | `Ejemplar` | `BookCopy` | 🟡 modelo físico equivocado | F2-T4 |
| 11 | `Lectura` | — (`Transaction`/`TransactionDetail` aproximan) | ❌ | F4-T1 |
| 12 | `Inspeccion` | — | ❌ | F4-T2 |
| 13 | `Incidencia` | — | ❌ | F5-T1 |
| 14 | `Sancion` | `Fine` | 🟡 semántica distinta (multa/suspensión, sin incidencia ni regla) | F5-T3 |
| 15 | `ReglaSancion` | — | ❌ | F5-T2 |

### 1.2 Clases de reporte

| Clase | Tipo | Estado | Tarea |
|---|---|---|---|
| `GeneradorReportes` | `«Servicio»` | ❌ | F6-T1 |
| `FormateadorReporte` | `«Interfaz»` | ❌ | F6-T1 |
| `FormateadorPdf` | implementación | ❌ | F6-T1 |
| `FormateadorExcel` | implementación | ✅ | F6-T1 |

**Estado final:** las 4 clases de reporte existen en `app/Services/Reports/` y
están cubiertas por `GeneradorReportesTest` y `FormateadoresTest`.

Contrato objetivo (del diagrama):

```text
GeneradorReportes.generar(tipo: String, filtros: Map, formateador: FormateadorReporte)
FormateadorReporte.formatear(datos: Map): File
```

### 1.3 Clases del código que **no** están en el diagrama

`Transaction`, `TransactionDetail`, `Loan`, `Reservation`, `Location`,
`BookCase`, `RolePermission`, `BookService`, `LoanService`, `UserService`.

**Estado final:** las siete primeras se retiraron (F4-T8, F7-T1, F7-T2);
`BookService` y `UserService` se conservan como infraestructura interna y
`LoanService` ya no existe.

### 1.4 Atributos de las entidades nuevas (referencia rápida)

```text
Lectura:      id, fechaInicio, fechaFinalizacion, estaActiva (derivado)
Inspeccion:   id, fechaInspeccion, resultado, observaciones
Incidencia:   id, fechaOcurrencia, descripcion, observaciones, estado
ReglaSancion: id, conducta, gravedad, tipoMedida, diasDuracion, estaActiva
Sancion:      id, fechaAplicacion, estado, fechaExpiracion, fechaCierre,
              instantaneaConducta, instantaneaGravedad, instantaneaMedida,
              instantaneaDiasDuracion
Donacion:     id, tipoDonacion, fechaRecepcion, descripcion, observaciones,
              monto, moneda, estado, fechaDecision, observacionesDecision
```

La fuente exacta de columnas es el [diccionario](normativa/diccionario-de-datos.md);
los nombres de clase y métodos son los del diagrama.

---

## 2. Diagrama de casos de uso (21 CU + CU-A01)

Actores y herencia estricta: **Director → Bibliotecario → Lector**. No hay
asociación directa Director–Lector. `CU-10` no tiene actor directo: se ejecuta
por `«include»` desde `CU-09`.

| CU | Nombre | Estado | Evidencia |
|---|---|---|---|
| CU-01 | Registrar usuario | ✅ | `RegisteredUserController`; `RegistrationTest` |
| CU-02 | Iniciar sesión | ✅ | Breeze; `AuthenticationTest` (incluye bloqueo `DESHABILITADA`) |
| CU-03 | Cerrar sesión | ✅ | Breeze; `AuthenticationTest` |
| CU-04 | Consultar catálogo bibliográfico | ✅ | `CatalogController`; `CatalogControllerTest` |
| CU-05 | Consultar disponibilidad de ejemplar | ✅ | `BookCopy::available()` + `v_book_copy_status`; `BookCopyAvailabilityTest` |
| CU-06 | Consultar información institucional | ✅ | `welcome.blade.php` |
| CU-07 | Consultar estado del lector | ✅ | `MyStatusController`, `ReaderStatusController`; `ReaderStatusTest` |
| CU-08 | Gestionar lectura en sala | ✅ | `ReadingController` + `ReadingService`; `ReadingControllerTest` |
| CU-09 | Gestionar devolución del ejemplar | ✅ | Finalización con inspección; `BusinessRulesTest` (RN-04) |
| CU-10 | Inspeccionar ejemplar devuelto | ✅ | `InspectionController` + `InspectionService`; `InspectionServiceTest` |
| CU-11 | Gestionar obra bibliográfica | ✅ | `BookController`; `BookControllerTest` |
| CU-12 | Gestionar ejemplares | ✅ | `BookCopyController`; `BookCopyControllerTest` |
| CU-13 | Gestionar categorías | ✅ | `BookCategoryController`; `BookCategoryTest` |
| CU-14 | Gestionar donaciones | ✅ | `DonationController` + `DonationService`; `DonationControllerTest` |
| CU-15 | Gestionar usuarios | ✅ | `UserController`; `UserControllerTest` |
| CU-16 | Gestionar roles | ✅ | `RoleController`; `RoleControllerTest` |
| CU-17 | Gestionar permisos | ✅ | `PermissionController` (catálogo fijo de 19); `PermissionControllerTest` |
| CU-18 | Gestionar reportes | ✅ | `ReportController` + `GeneradorReportes`; `ReportControllerTest` |
| CU-19 | Consultar información histórica | ✅ | `HistoryController` + `HistoryService`; `HistoryControllerTest` |
| CU-20 | Gestionar sanciones | ✅ | `SanctionController` + `SanctionService`; `SanctionControllerTest` |
| CU-21 | Administrar reglas de sanción | ✅ | `SanctionRuleController`; `SanctionRuleControllerTest` |
| CU-A01 | Verificar disponibilidad (incluido por CU-08) | ✅ | Scope `available()` + vista; `BookCopyAvailabilityTest` |

**Resumen final:** 21/21 CU + CU-A01 operables, con ruta, controlador, Form
Request y test. A ellos se suman tres flujos de apoyo/extensión que el plan por
frentes incorporó después del RF v1.5.4 (**CU-22…CU-24**, véase §2.2).

**Diagnóstico inicial (histórico):** 10 completos, 6 parciales, 5 ausentes y 1
parcial de apoyo.

### 2.1 Criterios transversales de CU

Cada CU debe cumplir, además de su flujo:

- autorización por **permiso**, no por nombre de rol;
- validación con Form Request;
- respuesta Blade con redirect + mensaje flash;
- registro en `activity_log` cuando el RF lo exija (operaciones del Director);
- prueba Feature del camino feliz + al menos un camino de rechazo.

### 2.2 Extensiones post-normativas (CU-22…CU-24)

El RF v1.5.4 fija 21 CU. El plan por frentes aprobado por el dueño agregó
después tres flujos que el corpus original no describe. Se documentan aquí para
que la trazabilidad CU ↔ RF no quede rota; **no** sustituyen a ningún CU
vigente.

| CU | Nombre | Actor | Relación con el corpus | Evidencia |
|---|---|---|---|---|
| CU-22 | Solicitar lectura en sala | Lector (Bibliotecario y Director heredan) | **Extensión** de CU-08: añade un estado digital previo (`EN_REVISION`) a la gestión presencial; la autorización y la entrega siguen siendo del Bibliotecario | `SolicitudLecturaController`, `ServicioSolicitudesLectura`, rutas `solicitudes.*`, `SolicitudLecturaControllerTest` |
| CU-23 | Mis lecturas: pausa, reanudación y devolución pendiente | Lector (consulta propia) | **Extensión** de CU-07/CU-08: expone el ciclo de la lectura al lector sin darle la potestad de cerrarla | `MiLecturaController`, `ServicioLecturas::pausar/reanudar/solicitarDevolucion` |
| CU-24 | Registrar donación con varios renglones | Bibliotecario | **Refinamiento** de CU-14: una donación con N renglones tipados (bibliográfica, artículos, monetaria) | `RenglonDonacion`, `DonacionController::guardar`, `GuardarDonacionRequest` |

**Por qué CU-22 es una extensión y no un CU del RF.** El RF v1.5.4 afirma que
«no se modela una solicitud digital iniciada por el Lector ni un flujo separado
donde el Bibliotecario envíe una petición de permiso al Director». El Frente 4
del plan introdujo el canal digital sin alterar la regla de fondo: el lector
**solicita**, pero **nadie aprueba su propia solicitud** y solo el Bibliotecario
(o el Director) **entrega**. Se conserva RN-01 (sin salida del recinto) y RN-06
(restringidos solo por el Director). Si la institución adopta el RF como
contrato, corresponde una nota de versión que reconozca CU-22.

#### Nota sobre Donantes y «Gestionar donaciones» (CU-14)

El corpus del RF no define un CU de donantes: los datos del donante forman parte
de RF-14 y se describen como atributos de la donación («tipo, nombre o razón
social, teléfono y correo opcionales»). En el código, en cambio, **Donantes es
una entidad y un CRUD propios**:

- Modelo `Donante`; rutas `donantes.listar/crear/guardar/mostrar/editar/actualizar/eliminar`;
  `DonanteController`; Form Requests `GuardarDonanteRequest` y
  `ActualizarDonanteRequest`; permiso `registrar_donaciones` (el mismo de
  CU-14); menú en *Circulación*; `DonanteControllerTest`.
- La donación **exige un donante ya existente**:
  `GuardarDonacionRequest` valida `donante_id` con `required` +
  `Rule::exists('donantes', 'id')->whereNull('deleted_at')`.
- El formulario de donación **selecciona** un donante de la lista; no lo crea
  en línea.

**Relación UML:** `Gestionar donaciones` (CU-14) **no ejecuta** «registrar
donante», porque el donante puede existir de antes y el alta vive en su propio
módulo. Por tanto, «Registrar donante» es un **CU de apoyo independiente** que
**`«extend»`** al flujo de donación **solo cuando el donante es nuevo**: en ese
caso el actor debe registrarlo primero y volver al formulario de donación. No es
un `«include»`, porque un `«include»` se ejecutaría en **toda** donación; aquí la
ejecución es **condicional** (donante inexistente) y **opcional** (puede
reutilizarse uno ya registrado).

> La frase del plan «Toda donación incluye un donante» describe una **obligación
> de datos** (la FK `donante_id` es obligatoria), no una relación `«include»`
> entre casos de uso. La distinción importa para el diagrama: dibujar un
> `«include»` obligaría a ejecutar el alta de donante en cada donación, lo que el
> código no hace.

---

## 3. Actores y RBAC

### 3.1 Roles

| Actor UML | Rol actual | Rol objetivo | Competencias |
|---|---|---|---|
| Lector | `lector` | `lector` | CU-01…07 |
| Bibliotecario | `admin` | `bibliotecario` | CU-01…14 (hereda 01–07) |
| Director | `super_admin` | `director` | CU-01…21 (hereda todo) |

La jerarquía es **funcional**, no necesariamente una herencia de clases PHP. Se
implementa con la matriz de permisos: `director ⊇ bibliotecario ⊇ lector`.

### 3.2 Problemas del RBAC inicial (histórico; resueltos en F1)

1. `admin` tiene `users.read/update`, `roles.read`, `permissions.read` y
   `fines.*`, que el RF reserva al Director (RN-12, RN-10).
2. `lector` **no** tiene `books.read` ni `book_copies.read`; no puede cumplir
   CU-04/CU-05 (RN-08).
3. El catálogo tiene 53 permisos `module.action`; el RF fija **19 códigos**.
4. El middleware `check_permission:module,action` está replicado en ~60 rutas;
   cambiar el catálogo obliga a tocar todas.
5. No hay Policies ni Gates (`app/Policies/` no existe).
6. `TransactionController` duplica la autorización con `HasMiddleware` +
   `abort(403)`.

**Estado final:** los 6 problemas quedaron resueltos en F1: 19 permisos fijos,
middleware de un solo argumento, `lector` con los 5 permisos de consulta y sin
`TransactionController`.

---

## 4. Permisos objetivo (19)

Catálogo derivado de RF v1.5.4 (los códigos aparecen literalmente en el texto
normativo). La asignación por rol es una **propuesta** a confirmar en F0-T2.

| # | Permiso | Lector | Bibliotecario | Director | CU |
|---|---|---|---|---|---|
| 1 | `consult_catalog` | ✅ | ✅ | ✅ | CU-04 |
| 2 | `consult_availability` | ✅ | ✅ | ✅ | CU-05 |
| 3 | `consult_institutional_info` | ✅ | ✅ | ✅ | CU-06 |
| 4 | `consult_own_status` | ✅ | ✅ | ✅ | CU-07 |
| 5 | `read_in_room` | ✅ | ✅ | ✅ | CU-08 (sujeto) |
| 6 | `manage_readings` | — | ✅ | ✅ | CU-08 |
| 7 | `manage_returns` | — | ✅ | ✅ | CU-09 |
| 8 | `manage_books` | — | ✅ | ✅ | CU-11 (+ autores) |
| 9 | `manage_book_copies` | — | ✅ | ✅ | CU-12 |
| 10 | `manage_categories` | — | ✅ | ✅ | CU-13 (+ colecciones) |
| 11 | `register_donations` | — | ✅ | ✅ | CU-14 |
| 12 | `decide_donations` | — | — | ✅ | CU-14 (decisión) |
| 13 | `manage_users` | — | — | ✅ | CU-15 |
| 14 | `manage_user_roles` | — | — | ✅ | CU-16 |
| 15 | `manage_role_permissions` | — | — | ✅ | CU-17 |
| 16 | `manage_reports` | — | — | ✅ | CU-18 |
| 17 | `consult_history` | — | — | ✅ | CU-19 |
| 18 | `manage_incidents_sanctions` | — | — | ✅ | CU-20 |
| 19 | `manage_sanction_rules` | — | — | ✅ | CU-21 |

Notas de interpretación pendientes de F0-T2:

- No hay permiso separado para autores ni colecciones: se asume que
  `manage_books` cubre autores y `manage_categories` cubre colecciones.
- `read_in_room` es el permiso que una sanción puede retirar al Lector.
- Solo pueden restringirse permisos de nivel Lector (RF-20).

---

## 5. Reglas de negocio (RN-01…RN-13)

| RN | Regla | Estado | Punto de aplicación objetivo | Tarea |
|---|---|---|---|---|
| RN-01 | Solo lectura en sala; sin préstamo circulante | ❌ contradicha | Esquema sin `loans`/`reservations`/`due_date` | F4, F7 |
| RN-02 | Un único ejemplar activo por Lector | ❌ | Índice único parcial en `readings` + validación en servicio | F4-T1, F4-T4 |
| RN-03 | La lectura sigue activa hasta la devolución definitiva | ❌ | `finalized_at` solo al finalizar; sin vencimientos | F4-T1 |
| RN-04 | Devolución definitiva + inspección obligatoria | ❌ | `finalize()` transaccional crea inspección | F4-T4, F4-T5 |
| RN-05 | Ejemplares patrimoniales marcados | ❌ | `book_copies.is_restricted` | F2-T4 |
| RN-06 | Solo el Director opera material restringido | ❌ | Validación en `ReadingService` + política UI | F4-T4 |
| RN-07 | Trazabilidad de operaciones del Director | ⚠️ | `activity_log` + campos de auditoría | F4-T4, F6-T3 |
| RN-08 | Lector autenticado consulta catálogo, disponibilidad, normativa y su estado | ❌ | Permisos 1–4 + vistas de consulta | F6-T4, F6-T5 |
| RN-09 | El horario no bloquea el software | ✅ | No hay bloqueo horario | — |
| RN-10 | 3 niveles de gravedad; solo Director sanciona y administra reglas | ❌ | `sanction_rules` + permisos 18–19 | F5 |
| RN-11 | Incidencia ≠ sanción | ❌ | `incidents` independiente; decisión posterior | F5-T1, F5-T7 |
| RN-12 | Jerarquía de actores y gobernanza de cuentas | ❌ | Matriz de permisos §4 | F1-T4 |
| RN-13 | Donaciones revisadas antes de ingresar al acervo | ❌ | `donations.status` + `decide_donations` | F3 |

Las reglas completas están en [`normativa/RN.md`](normativa/RN.md).

---

## 6. Trazabilidad CU ↔ RF ↔ RN

Cada par CU-nn/RF-nn comparte número (RF-01 ↔ CU-01 … RF-21 ↔ CU-21).

| CU | RF | RN asociadas |
|---|---|---|
| 01 | RF-01 | RN-08, RN-12 |
| 02 | RF-02 | RN-08, RN-09 |
| 03 | RF-03 | RN-08 |
| 04 | RF-04 | RN-08 |
| 05 | RF-05 | RN-08 |
| 06 | RF-06 | RN-08 |
| 07 | RF-07 | RN-08 |
| 08 | RF-08 | RN-01, RN-02, RN-03, RN-05, RN-06, RN-07 |
| 09 | RF-09 | RN-03, RN-04 |
| 10 | RF-10 | RN-04, RN-11 |
| 11 | RF-11 | RN-05, RN-13 |
| 12 | RF-12 | RN-05 |
| 13 | RF-13 | RN-13 |
| 14 | RF-14 | RN-13 |
| 15 | RF-15 | RN-12 |
| 16 | RF-16 | RN-12 |
| 17 | RF-17 | RN-12 |
| 18 | RF-18 | — |
| 19 | RF-19 | RN-07 |
| 20 | RF-20 | RN-10, RN-11 |
| 21 | RF-21 | RN-10 |

---

## 7. Qué se conserva del código actual

| Activo | Uso en el rewrite |
|---|---|
| Breeze (login, registro, reset, verificación) | Se conserva; se agrega bloqueo por estado |
| `UserController`/`RoleController`/`PermissionController` + vistas | Se conservan con ajustes de campos y permisos |
| CRUD de catálogo (autores, libros, categorías, colecciones, ejemplares) | Se conserva la estructura; cambian campos y validaciones |
| Patrón Form Request + Service + Blade | Se mantiene |
| `activity_log` (Spatie) | Se mantiene y se expone en CU-19 |
| Sistema visual institucional (teal/sage/carbon/stone), sidebar, breadcrumbs y componentes | Se conserva y se extiende con tokens oficiales |
| Factories y arnés de tests | Se reutiliza la infraestructura; se reescriben los casos |
| `app/Http/Resources/*` | No se usan; se retiran si siguen huérfanos (F7-T2) |
