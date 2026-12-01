# Reglas de Negocio (RN) — Versión Depurada y Alineada
## Sistema de Gestión Bibliotecaria — Biblioteca de la Casa Ramos Sucre

**Versión:** 0.3 — Depurada y alineada con RF v1.5.0, RNF v0.5 y diagrama vigente  
**Base documental:** `diagrama_de_casos_de_uso-boceto_v1_3_1_2_4_2.drawio` (Boceto v1.3, 21 CU + `CU-A01`), `REQUISITOS_FUNCIONALES_CASA_RAMOS_SUCRE_v1_5_0_borrador_alineado.md` (RF v1.5.0) y `Requisitos_No_Funcionales_Casa_Ramos_Sucre_v0_5_borrador_alineado.md` (RNF v0.5).  
**Criterio aplicado:** Se conservan únicamente las políticas, restricciones y reglas propias del dominio bibliotecario institucional. Los aspectos puramente técnicos de arquitectura, seguridad en servidor, respaldos físicos y retención técnica se trasladaron al documento de **Requisitos No Funcionales (RNF)**.

---

## RN-01 — Lectura exclusivamente en sala

La biblioteca no permite el préstamo circulante; ningún ejemplar puede ser retirado fuera del recinto institucional. Toda consulta física se realiza exclusivamente mediante lectura en sala, solicitada presencialmente por el **Lector** y registrada en el sistema por el **Bibliotecario** (o por el **Director** mediante generalización de actores).

* **Trazabilidad:** RF-06, RF-08; CU-06, CU-08.
* **Estado:** Confirmada.

---

## RN-02 — Un único ejemplar activo por Lector

Un **Lector** solo puede mantener una lectura en sala activa a la vez. El sistema debe impedir el registro de una nueva lectura mientras exista una lectura en curso sin devolución definitiva registrada.

* **Trazabilidad:** RF-08; CU-08, CU-A01.
* **Estado:** Confirmada.

---

## RN-03 — Vigencia continua de la lectura activa

Una lectura en sala permanece activa —manteniendo el ejemplar en estado ocupado y vinculado al **Lector**— hasta que se registre formalmente su devolución definitiva. El cierre de la jornada diaria no finaliza automáticamente la lectura ni se registran devoluciones diarias intermedias.

* **Trazabilidad:** RF-05, RF-08, RF-09; CU-05, CU-08, CU-09.
* **Estado:** Confirmada.

---

## RN-04 — Devolución definitiva e inspección física obligatoria

La devolución definitiva se registra cuando el **Lector** entrega el ejemplar tras concluir su consulta en sala, liberándolo para futuros usos tras verificar su estado. Toda devolución definitiva desencadena obligatoriamente la inspección física del ejemplar y el registro de su resultado (`CU-09 «include» CU-10`).

* **Excepción institucional:** En caso de **devolución inmediata** ordenada por el **Director**, el registro de devolución definitiva se efectúa únicamente al producirse la entrega física efectiva del ejemplar, sin cerrar previamente la lectura activa.
* **Trazabilidad:** RF-09, RF-10; CU-09, CU-10.
* **Estado:** Confirmada en su flujo principal; criterios operativos de la excepción de devolución inmediata pendientes de validación institucional.

---

## RN-05 — Clasificación de ejemplares patrimoniales o restringidos

Los ejemplares antiguos, históricos o de valor patrimonial que requieren resguardo especial (como las obras antiguas de José Antonio Ramos Sucre o las colecciones *Colombeia* de Francisco de Miranda) deben estar identificados explícitamente como restringidos/patrimoniales en el inventario. Esta condición se asigna a nivel de ejemplar físico individual (o a todos los ejemplares de una obra si la dirección así lo determina).

* **Trazabilidad:** RF-08, RF-11; CU-08, CU-11 *(verificar enlace con CU-12 solo si afecta ubicación física)*.
* **Estado:** Confirmada la necesidad de clasificación; catálogo de valores/categorías y alcance por obra pendientes de definición.

---

## RN-06 — Exclusividad del Director en lecturas de material patrimonial

Cuando un ejemplar esté clasificado como patrimonial o restringido, únicamente el **Director** está facultado para autorizar y registrar directamente su lectura en sala (`CU-08`) desde su cuenta institucional. El **Bibliotecario** solo puede gestionar lecturas de ejemplares ordinarios. El flujo es de ejecución directa por parte del Director, sin etapas intermedias de solicitud-aprobación dentro del sistema.

* **Trazabilidad:** RF-08, RF-16, RF-17; CU-08, CU-16, CU-17 *(reforzada técnicamente por RNF-04)*.
* **Estado:** Confirmada.

---

## RN-07 — Trazabilidad y atribución de responsabilidad en operaciones críticas

Toda gestión de lectura sobre ejemplares patrimoniales o restringidos debe quedar vinculada de forma inequívoca a la cuenta del **Director** que ejecutó la operación, dejando constancia del Lector atendido, el ejemplar asignado y la fecha/hora exacta del registro.

* **Trazabilidad:** RF-08, RF-19; CU-08, CU-19 *(respaldada por RNF-02 y RNF-04)*.
* **Estado:** Pendiente de aprobación del esquema definitivo de auditoría institucional.

---

## RN-08 — Acceso autenticado para consultas del sistema

Todo **Lector** debe contar con una cuenta registrada (`CU-01`) e iniciar sesión (`CU-02`) para consultar el catálogo bibliográfico, la disponibilidad de ejemplares, la normativa institucional o su propio estado. El **Bibliotecario** y el **Director** heredan estas capacidades de consulta por generalización de actores. Un Lector únicamente puede visualizar la información correspondiente a su propio perfil y estado.

* **Trazabilidad:** RF-01, RF-02, RF-04 a RF-07; CU-01 a CU-07; RNF-04.
* **Estado:** Confirmada para `CU-01` a `CU-06`; sujeta al alcance final validado para `CU-07` (*Consultar estado del lector*).

---

## RN-09 — Independencia entre el horario de atención y la operatividad del software

El horario de atención al público es una norma administrativa interna que no restringe el acceso técnico al sistema. El software no debe bloquear el inicio de sesión, las consultas ni el registro de operaciones fuera del horario laboral habitual.

* **Trazabilidad:** RF-02, RF-04 a RF-10; CU-02, CU-04 a CU-10; RNF-03.
* **Estado:** Confirmada.

---

## RN-10 — Niveles de sanción y exclusividad de gestión del Director

El sistema clasifica las sanciones disciplinarias en tres niveles de severidad: **BAJO**, **MEDIO** y **ALTO**. Únicamente el **Director** puede registrar sanciones (de cualquier nivel) y administrar el catálogo de reglas sancionatorias (`CU-20`, `CU-21`). El **Bibliotecario** carece de facultades para registrar sanciones, emitir advertencias formales en el sistema o modificar dichas reglas.

* **Trazabilidad:** RF-20, RF-21; CU-20, CU-21; RNF-04.
* **Estado:** Confirmados los tres niveles y la exclusividad del Director; catálogo de conductas, medidas asociadas y efectos sobre el acceso pendientes de aprobación institucional.

---

## RN-11 — Separación entre incidencia física y sanción disciplinaria

El registro de una incidencia o deterioro detectado durante la inspección física de un ejemplar (`CU-10`) no genera ni aplica automáticamente una sanción (`CU-20`). Corresponde exclusivamente al **Director** evaluar la incidencia y determinar si procede registrar una sanción conforme a las normas de la biblioteca.

* **Trazabilidad:** RF-10, RF-20; CU-10, CU-20.
* **Estado:** Confirmada la separación conceptual; procedimiento administrativo detallado pendiente de definición.

---

## RN-12 — Jerarquía de actores y gobernanza de cuentas

Los actores funcionales del sistema se estructuran en una jerarquía de herencia estricta: **Director → Bibliotecario → Lector** (sin relación de herencia directa entre Director y Lector, y sin actores genéricos externos).

* El **Lector** gestiona su propio registro inicial (`CU-01`).
* El **Director** posee la exclusividad sobre la administración de usuarios, roles y permisos (`CU-15`, `CU-16`, `CU-17`).
* **Trazabilidad:** RF-01 a RF-03, RF-15 a RF-17; CU-01 a CU-03, CU-15 a CU-17; RNF-04.
* **Estado:** Confirmada.

---

## RN-13 — Gestión del acervo y validación previa de donaciones

La administración del acervo bibliográfico y el registro de donaciones (`CU-11` a `CU-14`) corresponden operativamente al **Bibliotecario** (y son heredadas por el **Director**). Los ejemplares recibidos por donación (`CU-14`) no pasan a estar disponibles de inmediato en el catálogo público sino tras cumplir la revisión e incorporación formal establecida por la institución.

* **Trazabilidad:** RF-11 a RF-14; CU-11 a CU-14.
* **Estado:** Confirmada en distribución de roles; flujo documental de aprobación de donaciones pendiente de precisión.

---

## Decisiones y datos por precisar

1. **Catálogo patrimonial (`RN-05`, `RN-07`):** Valores exactos para marcar ejemplares patrimoniales/restringidos, quién puede modificarlos y si aplican a ejemplares individuales o a todos los ejemplares de una obra.
2. **Colecciones restringidas (`RN-05`):** Confirmación institucional sobre si existen otras colecciones especiales además de los libros antiguos de José Antonio Ramos Sucre y las colecciones *Colombeia* de Francisco de Miranda.
3. **Auditoría de operaciones críticas (`RN-07`):** Campos mínimos de auditoría y retención que se conservarán para las gestiones ejecutadas por el Director sobre ejemplares patrimoniales.
4. **Excepción de devolución inmediata (`RN-04`):** Criterios y motivo que justifican la orden del Director y forma de registro en el sistema.
5. **Régimen sancionatorio (`RN-10`, `RN-11`):** Conductas asociadas a los niveles `BAJO`, `MEDIO` y `ALTO`, medidas concretas y restricciones temporales que cada nivel impone sobre el Lector, así como el criterio temporal de retraso y su gestión en `CU-21`.
6. **Alcance operativo pendiente (`RN-08`, `RN-12`, `RN-13`):** Detalle funcional exacto de `CU-07` (*Consultar estado del lector*), matriz de permisos de `CU-15`–`CU-17` y criterio documental de aprobación/incorporación de donaciones (`CU-14`).