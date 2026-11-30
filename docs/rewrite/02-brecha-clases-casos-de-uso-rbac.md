# 02 · Brecha de clases, casos de uso, actores y reglas

> Cubre el **diagrama de clases v4.7**, el **diagrama de casos de uso**, los
> **3 actores** y las **13 reglas de negocio**. Complementa a
> [01](01-brecha-base-de-datos.md).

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
| `FormateadorExcel` | implementación | ❌ | F6-T1 |

Contrato objetivo (del diagrama):

```text
GeneradorReportes.generar(tipo: String, filtros: Map, formateador: FormateadorReporte)
FormateadorReporte.formatear(datos: Map): File
```

### 1.3 Clases del código que **no** están en el diagrama

`Transaction`, `TransactionDetail`, `Loan`, `Reservation`, `Location`,
`BookCase`, `RolePermission`, `BookService`, `LoanService`, `UserService`.
Las seis primeras se retiran (F4-T8, F7-T1, F7-T2); los servicios se renombran o
se conservan como infraestructura interna.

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

| CU | Nombre | Estado actual | Qué falta / evidencia | Tarea |
|---|---|---|---|---|
| CU-01 | Registrar usuario | ✅ | Breeze + `RegisteredUserController`; asigna rol lector | — |
| CU-02 | Iniciar sesión | ✅ | Breeze | F1-T7 (bloqueo de DESHABILITADA) |
| CU-03 | Cerrar sesión | ✅ | Breeze | — |
| CU-04 | Consultar catálogo bibliográfico | ⚠️ | Existe `books.index`, pero el rol `lector` no tiene permiso (solo `users.read` + `authors.read`) | F6-T5 |
| CU-05 | Consultar disponibilidad de ejemplar | ⚠️ | Sin vista pública; `book_copies` es solo admin; disponibilidad almacenada, no derivada | F2-T7, F6-T5 |
| CU-06 | Consultar información institucional | ✅ | `welcome.blade.php` | — |
| CU-07 | Consultar estado del lector | ⚠️ | El perfil solo muestra datos personales; sin estado de cuenta, sanciones ni lecturas | F6-T4 |
| CU-08 | Gestionar lectura en sala | ⚠️ | `transactions(type=prestamo)` con `due_date` y N ejemplares; sin RN-02/05/06 | F4-T4, F4-T6 |
| CU-09 | Gestionar devolución del ejemplar | ⚠️ | `LoanService::processReturn`; no es devolución definitiva ni cierra lectura | F4-T4, F4-T6 |
| CU-10 | Inspeccionar ejemplar devuelto | ❌ | Solo un flag `devuelto/dañado/perdido` en el detalle | F4-T5 |
| CU-11 | Gestionar obra bibliográfica | ✅ | `BookController` (campos a alinear) | F2-T6 |
| CU-12 | Gestionar ejemplares | ✅ | `BookCopyController` (modelo a alinear) | F2-T6 |
| CU-13 | Gestionar categorías | ✅ | `BookCategoryController` | F2-T6 |
| CU-14 | Gestionar donaciones | ❌ | Solo `Donor` CRUD; la donación es un `type` de transacción | F3 |
| CU-15 | Gestionar usuarios | ✅ | `UserController` (RBAC a cambiar) | F1-T6 |
| CU-16 | Gestionar roles | ✅ | `RoleController` | F1-T6 |
| CU-17 | Gestionar permisos | ✅ | `PermissionController` (hoy permite CRUD de permisos; el RF dice catálogo fijo) | F1-T6 |
| CU-18 | Gestionar reportes | ❌ | Sin librería, rutas, servicio ni vistas | F6-T1, F6-T2 |
| CU-19 | Consultar información histórica | ❌ | `activity_log` a nivel modelo; sin UI | F6-T3 |
| CU-20 | Gestionar sanciones | ⚠️ | `fines` CRUD con catálogo distinto; sin incidencia ni snapshots | F5-T7 |
| CU-21 | Administrar reglas de sanción | ❌ | No existe catálogo | F5-T6 |
| CU-A01 | Verificar disponibilidad (incluido por CU-08) | ⚠️ | Booleano `status`, no derivado de lectura activa + inspección | F2-T7, F4-T4 |

**Resumen:** 10 completos (01, 02, 03, 06, 11, 12, 13, 15, 16, 17), 6 parciales
(04, 05, 07, 08, 09, 20), 5 ausentes (10, 14, 18, 19, 21) y 1 parcial de apoyo
(CU-A01).

### 2.1 Criterios transversales de CU

Cada CU debe cumplir, además de su flujo:

- autorización por **permiso**, no por nombre de rol;
- validación con Form Request;
- respuesta Blade con redirect + mensaje flash;
- registro en `activity_log` cuando el RF lo exija (operaciones del Director);
- prueba Feature del camino feliz + al menos un camino de rechazo.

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

### 3.2 Problemas actuales del RBAC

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
