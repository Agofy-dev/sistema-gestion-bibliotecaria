# Requisitos No Funcionales (RNF) — Versión Alineada
## Sistema de Gestión Bibliotecaria — Biblioteca de la Casa Ramos Sucre

**Versión:** 0.6 — Alineada con RN v0.3, RF v1.5.0, Catálogo CU v0.10 y diagrama vigente  
**Base documental:** RNF v0.5, RN v0.3 (`reglas_de_negocio_v0_3.md`), RF v1.5.0, Catálogo CU v0.10 y `diagrama_de_casos_de_uso-boceto_v1_3_1_2_4_2.drawio`.

> Este documento no fija métricas arbitrarias que no hayan sido aprobadas por la institución. Incorpora los requerimientos técnicos extraídos durante la depuración de las Reglas de Negocio (antiguas RN-07 y RN-14), integrándolos en los requisitos correspondientes (`RNF-01`, `RNF-02` y `RNF-04`) con su trazabilidad completa.

**Convención de actores:** Los actores funcionales del sistema son **Lector**, **Bibliotecario** y **Director**, bajo la jerarquía de generalización **Director → Bibliotecario → Lector** (sin herencia directa entre Director y Lector). El término «rol» designa el perfil asociado a la cuenta autenticada con la que se ejecuta una operación en el software (`RNF-04`).

---

## RNF-01 — Copias de seguridad y recuperación de la base de datos

**Categoría:** Confiabilidad / Recuperación y protección de datos.  
**Trazabilidad:** Transversal (afecta a todos los datos registrados por los RF/CU); respalda indirectamente la integridad de RF-18 / CU-18 y RF-19 / CU-19 *(incorpora elemento técnico extraído de la antigua RN-14)*.

**Descripción.**  
El sistema deberá contar con mecanismos de copias de seguridad (respaldos) periódicas de la base de datos y procedimientos de restauración que permitan recuperar la información íntegra ante fallos, pérdida o corrupción de datos.

**Criterio de aceptación pendiente.**  
Para que este requisito sea completamente verificable en pruebas, la institución deberá aprobar:
1. Frecuencia de ejecución de los respaldos (diaria, semanal, etc.).
2. Ubicación de almacenamiento protegido y rol responsable de su ejecución y verificación.
3. Período de conservación de las copias de seguridad.
4. Criterio y periodicidad de pruebas de restauración.

**Estado:** Aceptado provisionalmente; parámetros operativos pendientes de definición institucional.

---

## RNF-02 — Conservación e integridad del historial de operaciones

**Categoría:** Confiabilidad / Retención e integridad de información.  
**Trazabilidad:** RN-07; RF-18 / CU-18 (*Gestionar Reportes*), RF-19 / CU-19 (*Consultar información histórica*) *(incorpora elemento técnico extraído de la antigua RN-14)*.

**Descripción.**  
El sistema deberá conservar los registros históricos de lecturas, devoluciones, inspecciones, sanciones y operaciones críticas ejecutadas por el personal (incluyendo la atribución de ejecutor, lector, ejemplar y marca de tiempo) necesarios para producir los reportes de gestión (`CU-18`) y consultar los antecedentes históricos (`CU-19`), conforme al período de retención que apruebe la institución.

**Criterio de aceptación pendiente.**  
Definir qué categorías de registros históricos se conservan, el plazo mínimo de retención aprobado y si existen políticas diferenciadas según el tipo de registro.

**Estado:** Aceptado provisionalmente; plazos y alcance de retención pendientes de definición institucional.

---

## RNF-03 — Acceso funcional sin restricción horaria

**Categoría:** Operatividad / Restricciones de funcionamiento.  
**Trazabilidad:** RN-09; RF-02 / CU-02 (*Iniciar sesión*), RF-04 a RF-07 / CU-04 a CU-07 (*Consultas, incluido estado del lector*), RF-08 a RF-10 / CU-08 a CU-10 (*Lectura en sala, devolución e inspección*).

**Descripción.**  
El software no deberá bloquear el inicio de sesión, las consultas ni el registro de operaciones únicamente porque la hora del sistema se encuentre fuera del horario institucional de atención al público. El horario de apertura y cierre constituye una política operativa humana y no una restricción automática en el código.

**Aclaración.**  
Este requisito evita bloqueos funcionales por reloj/horario; no constituye por sí mismo un acuerdo de nivel de servicio (SLA) de disponibilidad continua $24/7$.

**Criterio de aceptación propuesto.**  
Iniciar sesión y registrar una operación válida (como una consulta o una devolución) configurando la hora del servidor fuera del horario institucional de atención; la operación deberá completarse con éxito siempre que cumpla las demás condiciones funcionales y de negocio.

**Estado:** Confirmado en RN-09 y RF v1.5.0; criterio de aceptación pendiente de validación académica.

---

## RNF-04 — Control efectivo de autorización y validación en el servidor

**Categoría:** Seguridad / Control de acceso.  
**Trazabilidad:** RN-06, RN-07, RN-08, RN-10, RN-12; RF-07, RF-08, RF-15 a RF-17, RF-20, RF-21; CU-07, CU-08, CU-15 a CU-17, CU-20, CU-21 *(incorpora elemento técnico extraído de la antigua RN-07)*.

**Descripción.**  
El sistema deberá validar en el servidor, antes de ejecutar cualquier transacción protegida o crítica, que el rol y los permisos de la cuenta autenticada autoricen la operación solicitada. En ningún caso será suficiente ocultar o deshabilitar controles visuales en la interfaz de usuario.

**Casos de aplicación obligatorios:**
1. **Lectura de ejemplares patrimoniales o restringidos (`CU-08`):** Si el ejemplar está marcado como patrimonial/restringido y la cuenta autenticada pertenece a un **Bibliotecario**, el servidor deberá rechazar la petición. La operación solo podrá continuar si la cuenta autenticada posee el rol de **Director** y se cumplen las demás reglas de negocio (`RN-06`).
2. **Administración de cuentas, roles y permisos (`CU-15`, `CU-16`, `CU-17`):** Operaciones reservadas exclusivamente al rol **Director** (`RN-12`).
3. **Gestión disciplinaria y reglas de sanción (`CU-20`, `CU-21`):** Registro de sanciones y administración del catálogo de reglas sancionatorias reservados exclusivamente al rol **Director** (`RN-10`).
4. **Consulta de estado propio (`CU-07`):** Un **Lector** autenticado únicamente podrá consultar los datos correspondientes a su propia cuenta (`RN-08`).

**Criterio de aceptación propuesto.**  
Ejecutar peticiones directas al servidor (o mediante la interfaz) intentando asignar un ejemplar patrimonial con una cuenta **Bibliotecario**, gestionar usuarios/roles (`CU-15`–`CU-17`), registrar sanciones (`CU-20`–`CU-21`) o consultar el estado de otro lector (`CU-07`): el servidor deberá denegar todas las peticiones no autorizadas y permitirlas únicamente cuando el rol y la propiedad de los datos cumplan las reglas establecidas.

**Estado:** Confirmado como requerimiento de seguridad; pendiente de validación académica y cierre del esquema técnico de roles y permisos.

---

## Registro de decisiones pendientes

1. Aprobar la frecuencia de ejecución de las copias de seguridad (`RNF-01`).
2. Definir la ubicación de almacenamiento protegido y el rol responsable de los respaldos (`RNF-01`).
3. Definir el período de retención de copias de seguridad y registros históricos (`RNF-01`, `RNF-02`).
4. Establecer el criterio y la periodicidad de las pruebas de restauración (`RNF-01`).
5. Validar el criterio de aceptación de `RNF-03` con el tutor/jurado.
6. Definir el esquema técnico de representación de roles (**Lector**, **Bibliotecario**, **Director**) y permisos en el software (`RNF-04`; `CU-16`, `CU-17`).
7. Confirmar si la institución o la cátedra exige una plantilla tabular específica para los RNF y adaptar el formato si corresponde.

---

## Matriz de Trazabilidad RNF ↔ RN / RF / CU

| ID RNF | Requisito No Funcional | RN relacionadas | RF / CU relacionados |
|---|---|---|---|
| **RNF-01** | Copias de seguridad y recuperación de la base de datos | — *(Transversal)* | Transversal (todos los RF/CU) |
| **RNF-02** | Conservación e integridad del historial de operaciones | RN-07 | RF-18 / CU-18; RF-19 / CU-19 |
| **RNF-03** | Acceso funcional sin restricción horaria | RN-09 | RF-02 / CU-02; RF-04 a RF-10 / CU-04 a CU-10 |
| **RNF-04** | Control efectivo de autorización y validación en el servidor | RN-06, RN-07, RN-08, RN-10, RN-12 | RF-07 / CU-07; RF-08 / CU-08; RF-15 a RF-17 / CU-15 a CU-17; RF-20, RF-21 / CU-20, CU-21 |

---

## Sugerencias de seguridad no incorporadas (evaluación futura con tutor)

Se mantienen fuera del alcance obligatorio salvo aprobación expresa del tutor o la institución:
* Cifrado y políticas específicas de protección de datos personales del Lector (cédula, correo electrónico) y almacenamiento seguro de contraseñas (`RF-01`).
* Mecanismos avanzados de auditoría inmutable para cambios administrativos de roles y permisos (`CU-15`–`CU-17`).

---

## Historial de cambios (v0.5 → v0.6)

* **Integración desde RN v0.3:** Se incorporaron en `RNF-01`, `RNF-02` y `RNF-04` los requerimientos técnicos extraídos durante la depuración de las Reglas de Negocio (antiguas `RN-07` y `RN-14`).
* **Ampliación de cobertura de seguridad (`RNF-04`):** Se explicitaron todas las operaciones protegidas que exigen validación en el servidor (`CU-07`, `CU-08`, `CU-15`–`CU-17`, `CU-20`–`CU-21`), alineadas con `RN-06`, `RN-08`, `RN-10` y `RN-12`.
* **Matriz de trazabilidad ampliada:** Se añadió la columna explícita de `RN relacionadas` junto con los `RF` y `CU` vigentes.
* **Conservación de historial de versiones anteriores (v0.3–v0.5):** El registro histórico previo se mantiene documentado en las versiones anteriores del repositorio.