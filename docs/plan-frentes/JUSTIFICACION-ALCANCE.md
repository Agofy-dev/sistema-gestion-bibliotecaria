# Justificación del alcance

## «Sistema de gestión y control de préstamo de lectura en sala»

> **Frente 1 del plan por frentes.** Responde a la observación del profesor sobre la
> falta de justificación del alcance. No modifica código ni normativa: ordena la
> evidencia ya implementada y la confronta con los artefactos vigentes.

- **Proyecto:** Biblioteca Literaria Casa Ramos Sucre (Calle Sucre Nº 29, Cumaná).
- **Título del plan:** *Sistema de gestión y control de préstamo de lectura en sala*.
- **Artefactos de referencia:** [ADR-0001](../rewrite/adr/0001-alcance-del-rewrite.md),
  [RF v1.5.4](../rewrite/normativa/RF.md),
  [RN v0.3](../rewrite/normativa/RN.md),
  [casos de uso y RBAC](../rewrite/02-brecha-clases-casos-de-uso-rbac.md).
- **Estado del sistema:** frentes 3 a 7 entregados; línea base de 702 pruebas
  PHPUnit (662 pasadas, 40 omitidas en SQLite) y 30 pruebas E2E.

---

## 1. La pregunta que hay que responder

El título del trabajo habla de **«gestión y control de préstamo»**, pero la
normativa institucional prohíbe el préstamo a domicilio (RN-01, RF-08). La
observación del profesor apunta a una aparente contradicción: si la biblioteca no
presta, ¿por qué el sistema se llama «de préstamo»?

La respuesta es que **«préstamo» no equivale a «préstamo circulante»**. En
bibliotecología, el préstamo es la **cesión temporal de un ejemplar** para su uso,
y ese uso puede estar limitado al recinto. Lo que la institución prohíbe es la
**salida del ejemplar de la biblioteca**, no la entrega controlada del ejemplar al
lector. El sistema implementa precisamente esa entrega controlada: un ejemplar
sale del depósito, se asigna a un lector identificado, se usa en sala, se pausa o
se reserva, y se devuelve con inspección física obligatoria.

Por tanto, el sistema **sí es** un sistema de gestión y control de préstamo: el
objeto prestado es el ejemplar físico y el plazo de uso es la jornada de lectura
en sala, no un plazo domiciliario.

---

## 2. Qué se entiende por «préstamo de lectura en sala»

| Aspecto | Préstamo circulante (fuera de alcance) | Préstamo de lectura en sala (implementado) |
|---|---|---|
| Lugar de uso | Domicilio del lector | Recinto de la biblioteca |
| Entrega | Salida del ejemplar | Asignación y entrega en mostrador |
| Devolución | Por fecha de vencimiento | Al concluir la consulta, con inspección |
| Límite | Política de préstamos por lector | Cupo de lecturas activas simultáneas |
| Sanción por incumplimiento | Multa monetaria | Medidas disciplinarias no monetarias |
| Trazabilidad | Préstamo y renovaciones | Lectura, inspección, incidencia y sanción |

La normativa fija esta frontera de forma explícita:

- **RN-01:** «La biblioteca no permite el préstamo circulante; ningún ejemplar
  puede ser retirado fuera del recinto institucional».
- **RF-08:** «La operación es exclusivamente de lectura en sala; no existe
  préstamo circulante».
- **RF.md, convenciones:** «La biblioteca **no permite préstamo circulante**. El
  uso de ejemplares es exclusivamente para lectura en sala».
- **ADR-0001:** el código anterior implementaba un modelo de préstamo circulante;
  el rewrite lo retira y lo sustituye por lectura en sala. Las tablas `loans`,
  `reservations`, `transactions`, `transaction_details`, `fines`, `locations` y
  `book_cases` fueron eliminadas.

El nombre del módulo en el dominio es **`lecturas`**, no `préstamos`, porque lo
que se registra es el acto de lectura y el ejemplar queda comprometido mientras
esa lectura esté activa. El «préstamo» es el efecto operativo de la entrega
(Frente 4), no una entidad distinta.

---

## 3. Ciclo de préstamo implementado de punta a punta

El ciclo completo existe en código, con rutas, permisos, servicios, transiciones
y pruebas. Cada etapa es un control sobre el ejemplar y sobre el lector:

| # | Etapa | Qué controla | Evidencia |
|---|---|---|---|
| 1 | **Catálogo** | Qué obras y ejemplares existen y cuáles son prestables | `Libro`, `Ejemplar`, `CatalogoController`; disponibilidad derivada |
| 2 | **Solicitud** (CU-22) | Quién pide, qué ejemplar y en qué estado entra la petición | `SolicitudLectura`, `ServicioSolicitudesLectura::solicitar`, rutas `solicitudes.*` |
| 3 | **Revisión** | Aprobación o rechazo con motivo por el Bibliotecario | `aprobar` / `rechazar`; estados `EN_REVISION`, `APROBADA`, `RECHAZADA` |
| 4 | **Entrega** | Convierte la solicitud aprobada en lectura activa | `entregar` → `ServicioLecturas::registrar`; estado `ENTREGADA` |
| 5 | **Uso en sala** | Cupo, horario, pausa y reserva del ejemplar | `MAX_LECTURAS = 3`; `HorarioBiblioteca`; `pausar` / `reanudar` |
| 6 | **Devolución** | Cierre del préstamo y liberación del ejemplar | `solicitarDevolucion` + `ServicioLecturas::finalizar` |
| 7 | **Inspección** (CU-10) | Condición física del ejemplar devuelto | `ServicioInspecciones::inspeccionar` / `corregir` |
| 8 | **Sanción** (CU-20/21) | Consecuencia por daño o incumplimiento | `ServicioSanciones::aplicar`; restricciones de permisos |
| 9 | **Trazabilidad y reportes** | Quién hizo qué, cuándo y sobre qué ejemplar | `activity_log`, `HistorialController`, `ReporteController` |

Las etapas 4 a 7 son exactamente el control de un préstamo: **entrega, uso,
devolución y verificación del estado del bien prestado**. Sin préstamo no
tendrían sentido la inspección obligatoria ni la sanción por daño.

---

## 4. Los cinco controles que justifican la palabra «control»

Un sistema de gestión describe; un sistema de control **impone límites y deja
rastro**. El sistema cumple ambas cosas:

1. **Control de disponibilidad por ejemplar físico.** La disponibilidad no se
   guarda ni se estima: se deriva de tres condiciones simultáneas —estado
   operativo `ACTIVO`, ausencia de lectura activa y última inspección válida
   distinta de `CON_DAÑOS`— (RF-05, RF-12). Dos ejemplares de la misma obra
   pueden estar en estados distintos.
2. **Control de cupo.** Un lector no puede acumular lecturas sin límite: el tope
   es de **3 lecturas activas simultáneas**, y las solicitudes `EN_REVISION` y
   `APROBADA` consumen cupo. El bloqueo se aplica en el servicio con bloqueo de
   fila, no solo en la interfaz (`ServicioSolicitudesLectura::validarCupo`).
3. **Control de horario.** La entrega y la devolución se registran dentro del
   horario institucional (lunes a viernes, 08:00–16:00, `America/Caracas`); la
   pausa reserva el ejemplar hasta las 16:00 del siguiente día hábil.
4. **Control disciplinario.** Una sanción vigente puede retirar permisos de nivel
   lector —incluido `leer_en_sala`—, y al aplicarse rechaza las solicitudes
   pendientes del lector. La sanción no deshabilita la cuenta: restringe
   funciones concretas (RF-20, RN-10).
5. **Control de trazabilidad.** Cada transición relevante queda en
   `activity_log` con la cuenta que la ejecutó; el Director puede consultar el
   historial y generar reportes de lecturas, acervo, donaciones y sanciones
   (CU-18, CU-19).

A esto se suma la **gestión** del acervo y del entorno: catálogo, autores,
categorías, colecciones, ejemplares, donantes, donaciones con renglones,
usuarios, roles, permisos y reglas de sanción.

---

## 5. Evidencia normativa de la correspondencia

| Requisito normativo | Implementación | Estado |
|---|---|---|
| RF-08 Gestionar lectura en sala | `ServicioLecturas::registrar` + `LecturaController` | ✅ |
| RF-09 Gestionar devolución | `ServicioLecturas::finalizar` + inspección obligatoria | ✅ |
| RF-10 Inspeccionar ejemplar devuelto | `ServicioInspecciones` (resultado, observaciones, corrección única) | ✅ |
| RF-14 Gestionar donaciones | `Donacion`, `RenglonDonacion`, `ServicioDonaciones` | ✅ |
| RF-18 / RF-19 Reportes e historial | `GeneradorReportes`, `HistorialController` | ✅ |
| RF-20 / RF-21 Sanciones y reglas | `ServicioSanciones`, `ReglaSancion` | ✅ |
| RN-01 Solo lectura en sala | Sin tablas de préstamo circulante; sin `due_date` | ✅ |
| RN-02 Cupo por lector | Índice `lecturas_lector_activa` + validación en servicio | ✅ (límite de 3) |
| RN-04 Devolución con inspección | `finalizar` exige inspección en la misma transacción | ✅ |
| RN-06 Restringidos solo por el Director | `Ejemplar::es_restringido` + autorización | ✅ |
| RN-09 El horario no bloquea el software | `HorarioBiblioteca` actúa sobre entrega y devolución, no sobre el acceso | ✅ |

> **Matiz de alcance.** El RF v1.5.4 afirma que «no se modela una solicitud
> digital iniciada por el Lector». El Frente 4 del plan aprobado por el dueño
> incorpora esa solicitud (CU-22) como **extensión funcional**: el lector expresa
> digitalmente su deseo, pero la autorización y la entrega siguen siendo actos
> del Bibliotecario. La extensión no contradice RN-01 ni RN-06; agrega un canal
> de entrada y un estado previo a la lectura. Queda registrada en
> [`docs/rewrite/02-brecha-clases-casos-de-uso-rbac.md` §2.2](../rewrite/02-brecha-clases-casos-de-uso-rbac.md)
> y como decisión de trazabilidad.

---

## 6. Qué queda fuera de alcance y por qué

| Exclusión | Motivo normativo | Consecuencia técnica |
|---|---|---|
| **Préstamo circulante a domicilio** | RN-01 y RF-08 lo prohíben; ADR-0001 retira el modelo anterior | No existen `loans`, `reservations`, fechas de vencimiento ni renovaciones. Cualquier `due_date` sería un error de diseño |
| **Multas monetarias y registro de pagos** | RF-20: «No existen multas monetarias»; las medidas son amonestación, suspensión, reposición y bloqueo | No existen `fines` ni pasarela de pago; la reposición es una medida, no un cobro |
| **Devolución diaria** | RF-09/RN-03: la lectura sigue activa hasta la devolución definitiva | No se registra un movimiento por cada jornada |
| **Reserva de ejemplares a futuro (hold)** | El plan solo define la reserva derivada de una pausa, con vencimiento a las 16:00 del siguiente día hábil | No hay cola de espera ni reserva anticipada |
| **Notificaciones por correo** | Decisión del plan: solo notificaciones dentro de la aplicación | Sin colas de correo ni plantillas de email |
| **Ubicación física, estantería y código de barras** | RF v1.5.2 retira la ubicación; el ejemplar se identifica por `cota` e ID interno | Sin `locations` ni `book_cases` |
| **API REST o SPA** | Arquitectura Blade MVC declarada en AGENTS.md | Sin rutas API ni cliente JavaScript separado |
| **Plantillas de reportes editables** | RF-18: «no incluye crear, modificar ni eliminar plantillas» | Reportes parametrizados por filtros, exportables a PDF/Excel |

Estas exclusiones no son carencias: son **decisiones de alcance** documentadas.
Cada una evita modelar un proceso que la institución no ejecuta y que, de
existir, contradiría RN-01.

---

## 7. Por qué el alcance es coherente con un trabajo de T.S.U.

El sistema cubre un proceso real de la institución con profundidad verificable:

- **Un proceso completo**, no un CRUD aislado: solicitud → entrega → uso →
  devolución → inspección → sanción.
- **Reglas de negocio demostradas con pruebas**, no supuestos: cupo, horario,
  disponibilidad derivada, restricciones por sanción.
- **Roles y permisos reales**: 3 roles fijos y 19 permisos; el Bibliotecario
  opera la circulación y el Director conserva las decisiones institucionales.
- **Trazabilidad y reportes** que permiten rendir cuentas del acervo.
- **Alcance acotado y defendible**: se excluye lo que la normativa prohíbe o no
  define, en lugar de inventarlo.

La nota del profesor se satisface así: el título no promete un préstamo
domiciliario que el sistema no hace; promete **gestión y control del préstamo de
lectura en sala**, y eso es exactamente lo que el código implementa.

---

## 8. Deudas de esta justificación

1. La solicitud digital (CU-22) es una extensión posterior al RF v1.5.4; si la
   institución adopta el RF como contrato, conviene una nota de versión que la
   reconozca (no se modifica la copia congelada sin autorización del dueño).
2. El límite de 3 lecturas activas sustituye el «un único ejemplar activo» de
   RN-02 por decisión del plan; la RN debe anotarse como ajustada.
3. La verificación en PostgreSQL 17.12 de las 40 pruebas `@group pgsql` sigue
   pendiente en la fase de cierre (ver `PROGRESO.md`).

---

**Conclusión.** El sistema es un sistema de gestión y control de préstamo de
lectura en sala porque **entrega, limita, verifica y recupera** ejemplares
físicos con trazabilidad. Lo que no hace —préstamo a domicilio y multas— es
precisamente lo que la normativa institucional prohíbe.
