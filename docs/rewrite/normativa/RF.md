# Requisitos Funcionales (RF)
## Sistema de Gestión Bibliotecaria — Biblioteca de la Casa Ramos Sucre

**Versión:** 1.5.4 — alinea RF-11 con la autoría opcional de la obra (ER conceptual v1.2); parte de v1.5.3, versión revisada y depurada a partir de v1.5.2; elimina contradicciones heredadas sobre ubicación física de ejemplares, precisa la distinción entre estado operativo y condición física/disponibilidad, aclara el alcance de donaciones monetarias y unifica la trazabilidad con `diagrama_de_casos_de_uso-boceto_v1_3_1_2_4_2.drawio` (21 CU y un CU de apoyo).  
**Fecha:** 26 de noviembre de 2026  
**Base documental:** RF v1.5.3, Consolidación global del modelo de datos v0.1, Catálogo CU vigente, RNF, plantillas de CU, diagrama vigente y decisiones funcionales confirmadas hasta el 23-11-2026.  
**Estado:** en revisión; incorpora las decisiones D1–D20 del modelo de datos y las correcciones internas de consistencia; pendientes la aprobación del ER conceptual y la integración con las reglas de negocio.  
**Propósito:** consolidar una versión limpia, coherente y verificable de los RF vigentes para continuar su revisión y alineación con los demás artefactos del sistema.

> **Advertencia de continuidad:** esta versión conserva íntegramente las decisiones confirmadas del proyecto y corrige inconsistencias editoriales detectadas en v1.5.2. Los puntos que requieren decisión institucional o académica se identifican explícitamente como **Pendiente de validación**.

---

## Convenciones del documento

- Los actores funcionales vigentes son **Lector**, **Bibliotecario** y **Director**, relacionados por generalización: **Bibliotecario → Lector** y **Director → Bibliotecario**. El Bibliotecario hereda del Lector las funciones de CU-01 a CU-07 (registrar usuario, iniciar y cerrar sesión, y consultar catálogo, disponibilidad, información institucional y estado del lector). El actor abstracto «Usuario registrado» se elimina.
- La herencia de «Registrar usuario» (RF-01) es una abstracción del modelo UML. No implica que el personal se autorregistre: las cuentas del Bibliotecario y del Director las administra el Director mediante RF-15.
- El Director puede ejecutar todas las operaciones del Bibliotecario (y, por herencia, las del Lector) en el software. Esta capacidad es la justificación funcional de la generalización Director → Bibliotecario en el diagrama; no se utiliza solamente para representar jerarquía laboral.
- El registro y la gestión de la lectura en sala se realizan informáticamente por el Bibliotecario. El Lector puede expresar físicamente su deseo de leer una obra, pero no presenta una solicitud digital mediante un CU propio.
- **RF-nn corresponde al mismo CU-nn** (RF-01 ↔ CU-01 … RF-21 ↔ CU-21). CU-A01 es un comportamiento de apoyo incluido por CU-08. CU-10 se ejecuta mediante CU-09 (`«include»`), por lo que no tiene asociación directa con un actor.
- La biblioteca **no permite préstamo circulante**. El uso de ejemplares es exclusivamente para lectura en sala.
- La **lectura activa** permanece vigente hasta la devolución definitiva del ejemplar. No se registra una devolución diaria en el sistema.
- Obra bibliográfica y ejemplar físico son entidades conceptualmente distintas. La clasificación Dewey + Cutter (por ejemplo, `001 / A882`) pertenece a la obra y se almacena una sola vez; el ejemplar se identifica por su ID interno y no tiene cota, código de barras ni ubicación física independientes.
- En el ejemplar físico se distinguen tres planos diferentes:
  1. **Estado operativo** (almacenado): `ACTIVO`, `PERDIDO` o `DE_BAJA`.
  2. **Condición física** (derivada): proviene de la última inspección válida de su lectura finalizada más reciente (`BUENAS_CONDICIONES` o `CON_DAÑOS`).
  3. **Disponibilidad para lectura** (derivada): un ejemplar está disponible únicamente cuando su estado operativo es `ACTIVO`, no tiene una lectura activa y su condición física derivada no es `CON_DAÑOS`.
- La terminología vigente para los niveles de sanción es exclusivamente **BAJO, MEDIO y ALTO**.
- **Incidencia y sanción no son sinónimos.** No existe un CU independiente para registrar incidencias: el Director registra y evalúa los hechos dentro de CU-20. Una incidencia se conserva aunque no genere sanción. El Bibliotecario no registra incidencias, sanciones ni advertencias.
- El SuperAdmin/Desarrollador pertenece al ámbito técnico, no al modelo de actores institucionales de estos RF. No forma parte del catálogo de roles: su acceso es por consola o base de datos.
- Los roles institucionales son tres y fijos (`lector`, `bibliotecario`, `director`); cada cuenta tiene exactamente un rol. Los permisos pertenecen a un catálogo fijo (19 permisos) y se asignan a roles, nunca directamente a cuentas.
- No existen multas monetarias ni registro de pagos: las medidas de sanción son exclusivamente las cuatro del catálogo (RF-20).
- Las cuentas, ejemplares y demás registros con historial no se eliminan: se habilitan, deshabilitan o dan de baja mediante estados.
- Este documento describe el comportamiento funcional deseado. La presencia de una función en Laravel no la convierte automáticamente en requisito.
- **Confirmado** indica que la decisión está respaldada por las decisiones recientes del usuario. **Pendiente de validación** indica que hace falta precisar el alcance o una política institucional.

---

## Registro de cambios respecto a RF v1.2.7 (acumulado)

1. Se elimina el registro de cuenta temporal de Visitante y la lógica de vigencia de 30 días; el registro contemplado pasa a ser el del Lector.
2. Se eliminan Jefe de Biblioteca y Coordinador como actores funcionales y se retira del alcance de los RF la complejidad de delegaciones/autorizaciones institucionales.
3. Se redefine la gestión de lectura en sala como una operación informática realizada por el Bibliotecario; no se conserva un CU de solicitud digital del Lector ni uno independiente para consultar el estado de solicitud.
4. Se elimina la devolución diaria registrada por el sistema. La lectura activa termina con la devolución definitiva.
5. Se elimina la gestión de ubicaciones como RF/CU independiente y, desde v1.5.2, se suprime definitivamente el registro de ubicación física y cota en el ejemplar (ver ítem 31).
6. Se mantienen por separado la gestión de usuarios, roles y permisos.
7. Se establece que el Director es el único actor directo para gestionar reportes, consultar información histórica y gestionar sanciones; hereda todas las operaciones del Bibliotecario.
8. Se reemplazan las denominaciones anteriores de gravedad por BAJO, MEDIO y ALTO. Se conserva un catálogo inicial de conductas y se establece que cada regla de sanción define una medida concreta y sus propias restricciones sobre permisos; estas no se deducen automáticamente de la gravedad.
9. Se renuevan los identificadores RF para facilitar una trazabilidad más clara con el catálogo de CU (a partir de la v1.4.0 la numeración de RF coincide con la de CU; ver ítem 24).
10. Se confirma el conjunto de ocho campos para el registro de Lector y se incorporan validaciones explícitas, separando las confirmadas de las que requieren definición técnica.
11. Se actualiza la política de acceso: consultar catálogo, disponibilidad y normativa requiere que el Lector se registre e inicie sesión. Esta decisión sustituye la interpretación anterior de que esas consultas no requerían autenticación.
12. Se precisa que la lectura activa mantiene ocupado el ejemplar hasta la devolución definitiva registrada, el Lector solo puede tener un ejemplar activo a la vez y el Director puede determinar una devolución inmediata excepcional.
13. Se establece que la inspección del ejemplar se realiza en cada devolución definitiva, como parte obligatoria del flujo de devolución.
14. Se confirma `CU-09 «include» CU-10`: CU-09 representa la devolución definitiva y, por ser la inspección obligatoria tras cada una, queda incluida. La devolución diaria es un acto físico que el sistema no modela.
15. Se alinea RF-18 / CU-18 con el nombre **«Gestionar Reportes»** del diagrama vigente. El alcance descrito incluye seleccionar el tipo de reporte, definir filtros/parámetros disponibles y solicitar al sistema que procese y presente los resultados. No se presume la creación o edición de plantillas de reportes.
16. Se establece que únicamente el Director registra incidencias y sanciones y decide si un hecho genera sanción. El Bibliotecario no registra incidencias, sanciones ni advertencias en el sistema.
17. Se conserva un catálogo inicial de conductas con niveles BAJO, MEDIO y ALTO. Se confirma el catálogo de medidas (amonestación, suspensión temporal, reposición de ejemplar y bloqueo definitivo); cada regla establece exactamente una medida y define explícitamente los permisos que restringe.
18. Se confirma que ciertos ejemplares antiguos/patrimoniales —incluidas obras antiguas de José Antonio Ramos Sucre y colecciones Colombeia de Francisco de Miranda— requieren intervención directa del Director: él debe realizar personalmente CU-08 desde su cuenta; no hay un flujo independiente de aprobación.
19. Se confirma que el sistema no debe bloquear sus funciones según el horario institucional; el horario es una política humana.
20. Se incorpora como necesidad inicial de calidad la realización de copias de seguridad y la conservación del historial, dejando la periodicidad, la retención y otros parámetros por definir.
21. Se aclara la restricción de ejemplares patrimoniales: no existe un flujo separado de solicitud/aprobación. El Director debe realizar personalmente CU-08 en el sistema; el Bibliotecario no puede asignar ejemplares patrimoniales. La operación debe poder atribuirse a la cuenta que la ejecutó.
22. **Alineación con el diagrama `diagrama_de_casos_de_uso-boceto_v1_3_1_2_4.drawio` (v1.4.0):** 19 CU y un CU de apoyo. Se elimina el actor abstracto «Usuario registrado»; el Bibliotecario hereda del Lector los CU-01 a CU-06 y el Director hereda del Bibliotecario.
23. Se elimina la gestión de ubicaciones como RF/CU independiente (antes RF-12/CU-12). *(Nota: en v1.4.0 se consideró inicialmente como dato del ejemplar, decisión superada en v1.5.2; ver ítem 31).*
24. Se renumeran los RF y CU iniciales para que Registrar usuario, Iniciar sesión y Cerrar sesión coincidan con CU-01, CU-02 y CU-03.
25. **Alineación con el diagrama `diagrama_de_casos_de_uso-boceto_v1_3_1_2_4_2.drawio` (v1.5.0):** 21 CU y un CU de apoyo. Se incorporan CU-07 Consultar estado del lector y CU-21 Administrar reglas de sanciones. Lector: CU-01 a CU-07; Bibliotecario: CU-08, CU-09 y CU-11 a CU-14; Director: CU-15 a CU-21; CU-10 se ejecuta mediante CU-09.
26. Se renombran RF-01 / CU-01 «Registrar usuario», RF-06 / CU-06 «Consultar información institucional» y RF-09 / CU-09 «Gestionar devolución del ejemplar».
27. Se renumeran RF/CU 07 a 19 como 08 a 20. RF-nn sigue correspondiendo a CU-nn.
28. El contenido de RF-07 y RF-21 se consolida y valida con las decisiones de los Módulos 4 a 7.
29. Nota: los números de RF/CU de los ítems 1 a 24 reflejan la evolución histórica de versiones anteriores.
30. **v1.5.2:** se incorporan las decisiones de los Módulos 5, 6 y 7 y de la consolidación global del modelo de datos (Anexo I).
31. Se elimina definitivamente del RF la cota y la ubicación física del ejemplar. Dewey + Cutter queda en la obra; el ejemplar se identifica por su ID interno, su marca patrimonial/restringida y su estado operativo (`ACTIVO`, `PERDIDO`, `DE_BAJA`).
32. Las categorías se definen como géneros literarios y se retira «servicio» de los datos bibliográficos.
33. Se cierra el modelo de donaciones: tipo de donante, monedas, estados `RECIBIDA`/`ACEPTADA`/`RECHAZADA`, registro por el Bibliotecario y decisión exclusiva del Director.
34. Se cierran los roles fijos, el catálogo fijo de 19 permisos asignados a roles y el estado de cuenta (`ACTIVA`/`DESHABILITADA`).
35. RF-09 se reordena: la lectura finaliza al concluir la inspección, no antes.
36. Sanciones: cierre de las medidas no temporales, restricciones únicamente sobre permisos de nivel Lector, sin multas monetarias y sin reglas por reincidencia.
37. **v1.5.3:** se corrige la redacción residual sobre ubicación física del ejemplar en los anexos históricos, se explicita la separación entre estado operativo (`ACTIVO`, `PERDIDO`, `DE_BAJA`), condición física derivada (`BUENAS_CONDICIONES`, `CON_DAÑOS`) y disponibilidad derivada en RF-05 y RF-12, y se precisa el registro de importe y moneda en RF-14.
38. **v1.5.4:** se corrige RF-11: la autoría de la obra es opcional (cero, uno o varios autores), conforme a la decisión confirmada y al ER conceptual v1.2.

---

# 1. Acceso al sistema

## RF-01 — Registrar usuario

**Actor:** Lector (persona que aún no posee cuenta). El Bibliotecario y el Director heredan formalmente esta función; sus cuentas se administran mediante RF-15.  
**Caso de uso relacionado:** CU-01 Registrar usuario.

### Descripción
El sistema permitirá que una persona registre una cuenta de Lector como punto de entrada para utilizar las funcionalidades autenticadas del sistema, incluida la consulta del catálogo, la disponibilidad, la información institucional y la gestión de lectura en sala cuando corresponda.

### Datos requeridos confirmados
Los siguientes campos forman parte del registro; el segundo nombre y el segundo apellido son opcionales:

1. Primer nombre.
2. Segundo nombre (opcional).
3. Primer apellido.
4. Segundo apellido (opcional).
5. Cédula.
6. Correo electrónico.
7. Contraseña.
8. Confirmación de contraseña.

### Comportamiento requerido
1. La persona accede a la opción de registro desde el acceso inicial del sistema.
2. El sistema presenta los ocho campos requeridos.
3. La persona introduce los datos.
4. El sistema valida la información y comprueba que la confirmación de contraseña coincida con la contraseña introducida.
5. El sistema comprueba las reglas de formato y unicidad que se definan para cédula y correo electrónico.
6. Si las validaciones son satisfactorias, el sistema crea la cuenta con el perfil de Lector y comunica el resultado.

### Situaciones alternativas
- **Campo obligatorio vacío:** el sistema indica los campos que deben completarse y no registra la cuenta.
- **La confirmación no coincide con la contraseña:** el sistema solicita corregirla y no completa el registro.
- **Cédula o correo ya registrados:** la cédula y el correo electrónico deben ser únicos; el sistema informa del conflicto y no crea una cuenta duplicada.
- **Formato inválido:** el sistema indica el dato que debe corregirse de acuerdo con las reglas de validación aprobadas.
- **Error al guardar:** el sistema informa que el registro no pudo completarse y no muestra una confirmación falsa de éxito.

### Resultado esperado
La cuenta de Lector queda registrada con estado `ACTIVA` y puede autenticarse mediante RF-02 para utilizar las funciones protegidas. El registro no es temporal y no reutiliza la lógica descartada de cuenta de Visitante.

### Decisiones confirmadas y pendientes
- La cédula se registra como texto compuesto solo por dígitos y es única. Queda por confirmar si deben admitirse extranjeros o pasaporte y la longitud permitida.
- El correo electrónico es único sin distinguir mayúsculas de minúsculas; no se exige verificación por correo.
- La cuenta nueva se crea con rol Lector y estado `ACTIVA`.
- Pendiente: longitud mínima y demás criterios de seguridad de la contraseña; política de recuperación y cambio de contraseña.

---

## RF-02 — Iniciar sesión

**Actor:** Lector (heredado por el Bibliotecario y el Director).  
**Caso de uso relacionado:** CU-02 Iniciar sesión.

### Descripción
El sistema permitirá que una persona con cuenta se autentique con sus credenciales y acceda a las funciones habilitadas para su cuenta.

### Comportamiento requerido
1. El usuario accede al inicio de sesión.
2. El sistema solicita sus credenciales.
3. El usuario introduce las credenciales.
4. El sistema valida las credenciales.
5. Si son válidas, el sistema establece la sesión autenticada e identifica el rol y los permisos efectivos de la cuenta.
6. El sistema habilita únicamente las funcionalidades autorizadas para esa cuenta.

### Situaciones alternativas
- **Credenciales inválidas:** el sistema rechaza el acceso e informa que no se pudo autenticar al usuario.
- **Cuenta en estado `DESHABILITADA`:** el sistema impide el inicio de sesión e informa la situación sin revelar información sensible innecesaria.
- **Fallo de autenticación o del sistema:** no se crea una sesión autenticada.

### Resultado esperado
El usuario queda autenticado y dispone de las funciones que corresponden a su cuenta.

### Pendiente de validación
La política de recuperación y cambio de credenciales. Las sanciones no deshabilitan automáticamente la cuenta ni bloquean por defecto el inicio de sesión: sus efectos se aplican sobre los permisos que la regla de sanción haya definido expresamente.

---

## RF-03 — Cerrar sesión

**Actor:** Lector (heredado por el Bibliotecario y el Director), con sesión activa.  
**Caso de uso relacionado:** CU-03 Cerrar sesión.

### Descripción
El sistema permitirá que el usuario autenticado finalice su sesión.

### Comportamiento requerido
1. El usuario selecciona la opción de cerrar sesión.
2. El sistema invalida/finaliza la sesión activa.
3. El sistema redirige al usuario fuera del área autenticada hacia la pantalla de acceso/inicio de sesión.

### Resultado esperado
La sesión queda finalizada y el usuario debe autenticarse nuevamente para acceder a funciones protegidas.

---

# 2. Consulta e información institucional

## RF-04 — Consultar catálogo bibliográfico

**Actor:** Lector (heredado por el Bibliotecario y el Director).  
**Caso de uso relacionado:** CU-04 Consultar catálogo bibliográfico.

### Descripción
El sistema permitirá al Lector autenticado buscar y consultar las obras bibliográficas registradas en el catálogo de la biblioteca. Para realizar la consulta, la persona debe tener una cuenta de Lector y haber iniciado sesión.

### Precondición
El Lector ha iniciado sesión y su rol conserva el permiso `consult_catalog` sin restricciones vigentes.

### Comportamiento requerido
1. El Lector, con sesión iniciada, accede a la consulta del catálogo.
2. Introduce un criterio de búsqueda o selecciona una opción de exploración disponible.
3. El sistema busca las obras que coinciden con los criterios.
4. El sistema muestra los resultados.
5. Al seleccionar una obra, el sistema presenta los datos bibliográficos disponibles y la cantidad de ejemplares registrados asociados.

### Información contemplada
Los datos bibliográficos comprenden título, autoría, edición, ciudad, editorial, año de publicación, número de páginas, volumen, ISBN, observaciones, géneros literarios (categorías), colecciones y clasificación Dewey + Cutter de la obra. El campo «servicio» se eliminó por no tener utilidad en el sistema.

### Situaciones alternativas
- **No hay coincidencias:** el sistema informa que no se encontraron obras para los criterios indicados.
- **Obra sin ejemplares asociados:** el sistema presenta la información de la obra e indica que no tiene ejemplares registrados.

### Resultado esperado
El Lector puede conocer qué obras están registradas y consultar su información bibliográfica. La consulta de catálogo no confirma por sí sola que un ejemplar esté disponible.

### Decisión confirmada y pendientes
La consulta requiere autenticación: una persona primero debe registrarse y después iniciar sesión. Queda por definir cuáles criterios de búsqueda se ofrecerán.

---

## RF-05 — Consultar disponibilidad de ejemplar

**Actor:** Lector (heredado por el Bibliotecario y el Director).  
**Caso de uso relacionado:** CU-05 Consultar disponibilidad de ejemplar.

### Descripción
El sistema permitirá al Lector autenticado consultar la disponibilidad actual de los ejemplares registrados para una obra.

### Precondición
El Lector ha iniciado sesión y su rol conserva el permiso `consult_availability` sin restricciones vigentes.

### Comportamiento requerido
1. El Lector, con sesión iniciada, identifica la obra o el ejemplar que desea consultar.
2. El sistema localiza los ejemplares asociados a la obra.
3. El sistema evalúa el estado operativo, la existencia de lecturas activas y la condición física derivada de cada ejemplar para mostrar su disponibilidad actual.

### Criterio funcional
La existencia de una obra, la cantidad de ejemplares asociados, el estado operativo, la condición física y la disponibilidad actual son conceptos distintos:
- El **estado operativo** almacenado del ejemplar solo puede ser `ACTIVO`, `PERDIDO` o `DE_BAJA`.
- Un ejemplar puede mantener estado operativo `ACTIVO` y aun así **no estar disponible** para lectura en sala si tiene una lectura activa en curso o si su última inspección válida arrojó condición física `CON_DAÑOS` pendiente de restauración.
- Un ejemplar ligado a una lectura activa se considera ocupado hasta que se registre su devolución definitiva; no vuelve a estar disponible simplemente porque el lector termine la jornada.

### Situaciones alternativas
- **No existen ejemplares registrados:** el sistema informa que no hay ejemplares asociados a la obra.
- **Todos los ejemplares están ocupados o no utilizables:** el sistema informa que no existe disponibilidad actual.
- **Ejemplar `ACTIVO` pero `CON_DAÑOS` (pendiente de restauración), o ejemplar `PERDIDO` / `DE_BAJA`:** el sistema no lo presenta como disponible mientras se mantenga la condición impeditiva aplicable.

### Resultado esperado
El Lector debe iniciar sesión para consultar la disponibilidad. La consulta no equivale a la autorización para utilizar un ejemplar; esa autorización se verifica cuando el Bibliotecario o el Director gestionan la lectura en sala (RF-08).

### Decisiones confirmadas
La consulta requiere iniciar sesión. Un ejemplar se presenta como disponible únicamente si cumple simultáneamente estas tres condiciones:
1. Su estado operativo es `ACTIVO`.
2. No tiene una lectura activa asociada.
3. Su última inspección válida (RF-10) no indica `CON_DAÑOS`.

---

## RF-06 — Consultar información institucional

**Actor:** Lector (heredado por el Bibliotecario y el Director).  
**Caso de uso relacionado:** CU-06 Consultar información institucional.

### Descripción
El sistema permitirá al Lector autenticado consultar información institucional y normas relacionadas con la utilización de la biblioteca.

### Precondición
El Lector ha iniciado sesión y su rol conserva el permiso `consult_institutional_info` sin restricciones vigentes.

### Comportamiento requerido
1. El Lector, con sesión iniciada, accede al apartado de normativa/información institucional.
2. El sistema presenta la información publicada.
3. El Lector selecciona la información que desea leer, cuando exista una organización por categorías.
4. El sistema muestra el contenido correspondiente.

### Contenido previsto
Normas de uso, lectura exclusivamente en sala, prohibiciones institucionales, información general de la biblioteca y horario vigente que la institución confirme.

### Resultado esperado
El Lector autenticado puede consultar las normas y la información institucional publicadas por la biblioteca.

### Decisiones confirmadas y pendientes
La consulta requiere que el Lector se registre e inicie sesión. Falta confirmar el contenido definitivo y quién lo mantiene. El horario institucional es una política humana: el software no debe bloquear el acceso o las operaciones únicamente por la hora del día.

---

## RF-07 — Consultar estado del lector

**Actor:** Lector (heredado por el Bibliotecario y el Director).  
**Caso de uso relacionado:** CU-07 Consultar estado del lector.

### Descripción
El sistema permitirá al Lector autenticado consultar su propio estado frente a la biblioteca, incluida la situación de su cuenta y las sanciones que tenga registradas, tanto vigentes como aquellas que ya dejaron de producir efectos. El Lector solo podrá consultar sus propios antecedentes.

### Precondición
El Lector ha iniciado sesión y su rol conserva el permiso `consult_own_status` sin restricciones vigentes.

### Comportamiento requerido
1. El Lector, con sesión iniciada, accede al apartado de consulta de su estado.
2. El sistema recupera la información de la cuenta del propio Lector.
3. El sistema muestra las sanciones vigentes, cuando existan, e identifica las restricciones que producen efectos sobre sus funciones.
4. El sistema permite consultar los antecedentes de sanciones levantadas o cumplidas, conservando la información histórica de cada decisión.
5. Cuando exista una suspensión temporal vigente, el sistema muestra su fecha de vencimiento.
6. Si no existen sanciones vigentes, el sistema indica que el Lector no tiene restricciones activas derivadas de sanciones, sin eliminar ni ocultar los antecedentes históricos que conserve.

### Datos que puede mostrar
Estado de la cuenta (`ACTIVA` o `DESHABILITADA`); conducta que originó la incidencia; gravedad (`BAJO`, `MEDIO` o `ALTO`); medida aplicada; fecha de aplicación; estado de la sanción (`VIGENTE`, `LEVANTADA` o `CUMPLIDA`); restricciones asociadas y, cuando corresponda, duración y fecha de vencimiento de una suspensión temporal. El alcance de otros datos personales o administrativos se limita a lo necesario para que el Lector conozca su propia situación.

### Resultado esperado
El Lector conoce su situación actual frente a la biblioteca y puede consultar sus antecedentes de sanciones, aunque estas ya no produzcan efectos.

### Decisiones confirmadas y pendientes
- El Lector puede consultar su propio estado y el historial de sus sanciones.
- El Director puede consultar y gestionar las sanciones conforme a RF-20.
- Sigue pendiente definir si CU-07 también mostrará la lectura activa vigente y el historial de lecturas, y si el personal podrá consultar el estado de otros Lectores fuera de las funciones de gestión que le correspondan.

---

# 3. Lectura en sala y control de ejemplares

## RF-08 — Gestionar lectura en sala

**Actor directo habitual:** Bibliotecario. El Director también puede ejecutar el caso de uso por la generalización de actores vigente y tiene la facultad de realizar todas las operaciones del Bibliotecario.  
**Caso de uso relacionado:** CU-08 Gestionar lectura en sala.  
**Relación:** CU-08 incluye CU-A01 Verificar disponibilidad de ejemplar.

### Descripción
El sistema permitirá gestionar la asignación de un ejemplar a un Lector para su utilización exclusivamente dentro de la biblioteca. La gestión informática es realizada por el Bibliotecario en los casos ordinarios. Cuando el ejemplar esté identificado como patrimonial o de consulta restringida, la gestión debe ser realizada personalmente por el Director desde su propia cuenta.

La solicitud de lectura se expresa presencialmente en la institución; el caso de uso describe la gestión que el Bibliotecario o, cuando corresponda, el Director realiza en el software. No se modela una solicitud digital iniciada por el Lector ni un flujo separado donde el Bibliotecario envíe una petición de permiso al Director.

### Comportamiento requerido
1. El actor autorizado identifica al Lector en el sistema.
2. El sistema verifica que el Lector tenga cuenta `ACTIVA`, conserve habilitado el permiso `read_in_room` (sin sanciones `VIGENTE` que lo restrinjan) y no tenga ya otro ejemplar con lectura activa.
3. El actor localiza la obra y el ejemplar que se desea utilizar.
4. El sistema verifica la disponibilidad del ejemplar mediante el comportamiento de apoyo CU-A01 (estado operativo `ACTIVO`, sin lectura activa y última inspección válida distinta de `CON_DAÑOS`).
5. El sistema comprueba si el ejemplar individual está marcado como patrimonial o de consulta restringida (`is_restricted`).
6. Si el ejemplar no es patrimonial, el Bibliotecario o el Director pueden continuar la gestión, siempre que se cumplan las demás condiciones.
7. Si el ejemplar es patrimonial o de consulta restringida, solo el Director puede continuar y completar personalmente esta misma gestión desde una sesión autenticada con su rol Director. En ese caso, la intervención directa del Director satisface la condición institucional de permiso; no se exige una aprobación previa independiente ni un caso de uso adicional.
8. Si todas las condiciones se cumplen, el actor autorizado registra la asignación al Lector y la operación de lectura en sala.
9. El sistema establece la lectura activa y marca el ejemplar como ocupado por ese Lector.
10. Si el Lector ya tiene un ejemplar activo, tiene restringido `read_in_room`, el ejemplar no está disponible o el actor autenticado no tiene facultad para gestionar un ejemplar patrimonial, el sistema impide iniciar la lectura e informa la causa.

### Condiciones funcionales conocidas
- La operación es exclusivamente de lectura en sala; no existe préstamo circulante.
- La obra y el ejemplar deben existir en el sistema, y el ejemplar debe tener estado operativo `ACTIVO` y condición física apta (última inspección válida distinta de `CON_DAÑOS`).
- La disponibilidad se determina por ejemplar físico individual, no solo por título/obra.
- Un Lector solo puede tener un ejemplar asignado con lectura activa a la vez.
- Si existen varios ejemplares utilizables de una misma obra, pueden asignarse a lectores distintos, siempre que cada ejemplar esté disponible y cada Lector respete el límite de un ejemplar activo.
- Si el único ejemplar disponible está ocupado por un Lector, otra persona debe esperar hasta que exista otro ejemplar utilizable disponible o se registre la devolución definitiva del ejemplar ocupado.
- Una lectura activa permanece vigente aunque transcurran varias jornadas; no se registra una devolución diaria.
- El ejemplar permanece ocupado y asociado al mismo Lector hasta la devolución definitiva registrada.
- El Lector debe haberse registrado e iniciado sesión para consultar catálogo, disponibilidad e información institucional. La autorización para utilizar un ejemplar es distinta y se verifica durante este proceso.
- Antes de iniciar una lectura, el sistema comprueba si el Lector tiene sanciones `VIGENTE` cuyas reglas restrinjan el permiso `read_in_room` (la facultad del Lector de ser asignado a una lectura en sala). Si existe esa restricción, impide la operación. El actor que registra la lectura necesita `manage_readings`; el Lector sancionado conserva su rol, pero pierde `read_in_room` mientras la sanción esté `VIGENTE`. Las restricciones provienen de los permisos asociados a la regla seleccionada y no se deducen de la gravedad.
- Determinados ejemplares antiguos/patrimoniales —incluidas obras antiguas de José Antonio Ramos Sucre y colecciones Colombeia de Francisco de Miranda— requieren intervención directa del Director antes de su uso en sala.
- El ejemplar debe poder identificarse en el sistema como patrimonial/restringido mediante `is_restricted`. La condición se registra en el ejemplar físico individual, salvo que la biblioteca determine que todos los ejemplares de una obra concreta deben recibir esa condición.
- El Director no se limita a aprobar una solicitud para que luego opere el Bibliotecario: cuando se trata de un ejemplar patrimonial, el Director realiza personalmente la gestión en CU-08.
- La lectura conserva la cuenta autenticada que la registró y la fecha y hora de inicio.
- El software no bloquea esta operación por la hora del día; el horario institucional es una política humana.

### Situaciones alternativas
- **Obra o ejemplar no registrado:** no se inicia una lectura activa para un ejemplar inexistente en el sistema.
- **Ejemplar ocupado:** el sistema impide una nueva asignación simultánea.
- **Ejemplar no apto (`CON_DAÑOS`, `PERDIDO`, `DE_BAJA`) o sujeto a otra restricción:** el sistema impide la asignación mientras la condición impeditiva esté vigente.
- **Bibliotecario intenta asignar un ejemplar patrimonial:** el sistema deniega la operación e indica que debe realizarla el Director desde su propia cuenta. No se crea una solicitud de autorización para su aprobación posterior.
- **Lector ya tiene una lectura activa o tiene sancionado `read_in_room`:** el sistema impide asignar el ejemplar e informa el motivo.
- **Fallo de guardado:** el sistema no debe mostrar la lectura como iniciada si la operación no quedó registrada.

### Resultado esperado
Cuando la gestión se completa correctamente, existe una lectura activa asociada a un Lector y a un ejemplar individual. Cada Lector solo puede mantener una lectura activa. Los ejemplares patrimoniales solo pueden asignarse mediante la gestión realizada personalmente por el Director.

### Decisiones confirmadas
- La condición patrimonial/restringida se registra en el campo booleano `is_restricted` del ejemplar individual.
- En ejemplares patrimoniales, la cuenta que registra la lectura es la del Director, que queda conservada junto con la fecha y hora de inicio.
- Permisos: el actor que registra la lectura necesita `manage_readings`; el Lector necesita `read_in_room`, que es el permiso que una sanción puede restringir.

---

## RF-09 — Gestionar devolución del ejemplar

**Actor directo:** Bibliotecario. El Director también puede realizar este requisito por generalización.  
**Caso de uso relacionado:** CU-09 Gestionar devolución del ejemplar (`«include»` CU-10).

### Descripción
El sistema permitirá registrar la devolución definitiva de un ejemplar cuando el Lector termine su lectura y lo entregue por última vez.

### Comportamiento requerido
1. El Bibliotecario identifica la lectura activa y el ejemplar físicamente entregado.
2. El sistema muestra la información necesaria para confirmar la operación.
3. El Bibliotecario registra la recepción física definitiva del ejemplar. La lectura permanece `ACTIVA` mientras se realiza la inspección.
4. Como parte obligatoria del flujo de devolución definitiva, se inspecciona el estado físico del ejemplar y se registra el resultado según RF-10 / CU-10.
5. Al concluir la inspección, el sistema registra la fecha y hora de la devolución definitiva y finaliza la lectura activa. La lectura no puede finalizar sin esa inspección.
6. La disponibilidad posterior del ejemplar se determina de acuerdo con su estado operativo y el resultado de la inspección registrada.

### Excepción decidida por el Director
El Director puede determinar, excepcionalmente, que un ejemplar sea devuelto de inmediato aunque el Lector no haya decidido terminar su lectura. En tal caso, la devolución definitiva se registra cuando el ejemplar es efectivamente entregado; no debe cerrarse el registro de lectura antes de que la devolución física ocurra. El motivo y la trazabilidad de esta excepción deben detallarse en las reglas de negocio.

### Regla estructural
No existe devolución diaria registrada en el sistema. Si el Lector deja físicamente el ejemplar al terminar la jornada y todavía pretende continuar leyéndolo en otra ocasión, la lectura activa continúa y el ejemplar sigue ligado a ese Lector. Solo la entrega final registrada como devolución definitiva cierra la lectura activa.

### Situaciones alternativas
- **No existe lectura activa asociada:** el sistema informa que no encuentra una operación activa que pueda finalizarse.
- **Identificación no coincide:** el sistema no finaliza una lectura distinta de la que corresponde al ejemplar entregado.
- **Fallo de guardado:** la lectura no debe marcarse como finalizada hasta que la devolución quede registrada correctamente.

### Resultado esperado
La devolución definitiva queda registrada, la lectura activa finaliza y el resultado de la inspección queda asociado a la devolución. El ejemplar solo vuelve a estar disponible si mantiene estado operativo `ACTIVO` y la inspección válida arroja `BUENAS_CONDICIONES`.

### Pendiente de validación
Precisar los campos de devolución y los datos de trazabilidad de la excepción ordenada por el Director. La devolución física cotidiana no constituye, por sí sola, una operación informática.

---

## RF-10 — Inspeccionar ejemplar devuelto

**Actor directo:** Bibliotecario. El Director también puede realizar este requisito por generalización.  
**Caso de uso relacionado:** CU-10 Inspeccionar ejemplar devuelto (incluido por CU-09).

### Descripción
El sistema permitirá registrar el resultado de la inspección física de un ejemplar como parte obligatoria de cada devolución definitiva.

### Comportamiento requerido
1. El Bibliotecario identifica el ejemplar y la devolución relacionada.
2. Realiza la revisión física fuera del software.
3. Registra en el sistema el resultado y las observaciones relevantes.
4. El sistema conserva el resultado, el inspector, la fecha y hora y las observaciones; la condición física derivada del ejemplar se actualiza a partir de la inspección válida más reciente.

### Resultados posibles
Los resultados son `BUENAS_CONDICIONES` y `CON_DAÑOS`; los daños se describen en las observaciones, sin catálogo de tipos de daño. Cada inspección es un registro histórico inalterable: una corrección crea una nueva inspección que referencia la corregida (de la misma lectura; una inspección se corrige una sola vez). La inspección válida de una lectura es la que ninguna otra corrige, y la condición física derivada del ejemplar proviene de la inspección válida de su lectura finalizada más reciente. La restauración de un ejemplar dañado se registra mediante una inspección correctiva `BUENAS_CONDICIONES`, manteniendo intacto el estado operativo `ACTIVO` del ejemplar.

### Situaciones alternativas
- **No se encuentra devolución asociada:** el sistema informa que no puede relacionar la inspección con una devolución registrada.
- **Se observa una afectación (`CON_DAÑOS`):** el sistema permite registrar la observación y bloquea la disponibilidad del ejemplar para nuevas lecturas hasta que se registre su restauración, sin alterar su estado operativo `ACTIVO`.
- **Datos incompletos:** el sistema solicita la información necesaria para registrar el resultado.

### Resultado esperado
El resultado de la inspección queda registrado y determina la condición física derivada y la disponibilidad posterior del ejemplar conforme a las reglas de negocio.

### Consideraciones
La inspección física y la gestión informática de una sanción son actividades distintas. Una afectación no genera una sanción de manera automática; si procede evaluar una sanción, su gestión corresponde al RF-20.

### Decisiones confirmadas
Los campos, los resultados válidos y la representación de la restauración quedan definidos en esta versión. La inspección se considera obligatoria tras cada devolución definitiva; por ello, el catálogo de CU y el diagrama representan la relación `CU-09 «include» CU-10`.

---

# 4. Gestión del acervo

## RF-11 — Gestionar obras bibliográficas

**Actor directo:** Bibliotecario. El Director también puede realizar este requisito por generalización.  
**Caso de uso relacionado:** CU-11 Gestionar obra bibliográfica.

### Descripción
El sistema permitirá administrar los registros de obras bibliográficas que forman parte del catálogo, distinguiendo cada obra de sus ejemplares físicos.

### Comportamiento requerido
1. El Bibliotecario accede a la gestión de obras.
2. Consulta obras existentes o inicia el registro de una obra.
3. Introduce o actualiza los datos bibliográficos definidos.
4. El sistema valida y almacena la información.
5. El registro de obra queda disponible para consulta y para asociarle ejemplares.

### Información bibliográfica contemplada
Título (obligatorio); autoría (cero, uno o varios autores; no se exige un autor obligatorio mientras la biblioteca no confirme esa regla); edición, ciudad, editorial, año de publicación, número de páginas, volumen, ISBN, observaciones y clasificación Dewey + Cutter (por ejemplo, `001 / A882`), todos opcionales según la disponibilidad bibliográfica; géneros literarios (categorías) y colecciones institucionales, ambos con relación de varios a varios. La clasificación Dewey + Cutter se gestiona como dato de la obra dentro de este requisito, se almacena una sola vez y no se repite en los ejemplares; no existe un campo de ubicación física independiente en la obra ni en el ejemplar. No se registra una cantidad manual de ejemplares: se obtiene contando los ejemplares registrados.

### Situaciones alternativas
- **Datos necesarios ausentes o inválidos:** el sistema indica qué debe corregirse y no guarda un registro inconsistente.
- **Posible obra duplicada:** el sistema informa la coincidencia (mismo ISBN, o mismos título, edición, editorial y autoría) sin bloquear el registro cuando no hay ISBN. El ISBN, normalizado, es único cuando se informa.
- **Actualización de una obra:** el sistema valida y guarda los cambios permitidos.

### Resultado esperado
La información de las obras permanece registrada y diferenciada de la información de sus ejemplares.

### Pendiente de validación
Una obra con ejemplares asociados no puede eliminarse. Pendiente: qué acción de baja se permite para obras sin ejemplares.

---

## RF-12 — Gestionar ejemplares

**Actor directo:** Bibliotecario. El Director también puede realizar este requisito por generalización.  
**Caso de uso relacionado:** CU-12 Gestionar ejemplares.

### Descripción
El sistema permitirá administrar cada ejemplar físico de manera individual y asociarlo a una obra bibliográfica.

### Comportamiento requerido
1. El Bibliotecario consulta ejemplares existentes o inicia el registro de uno nuevo.
2. Para un nuevo ejemplar, selecciona la obra asociada.
3. Introduce o actualiza los datos propios del ejemplar.
4. El sistema valida y almacena los datos.
5. El ejemplar queda identificado individualmente para las consultas, lecturas, devoluciones e inspecciones.

### Información contemplada
- **Atributos propios del ejemplar:** obra asociada; identificador interno individual; marca patrimonial/restringida (`is_restricted`); donación de procedencia (cuando corresponda a una donación `BIBLIOGRAFICA` en estado `ACEPTADA`); y estado operativo (`ACTIVO`, `PERDIDO` o `DE_BAJA`).
- **Propiedades derivadas (no almacenadas directamente como estado operativo):** la **condición física** (`BUENAS_CONDICIONES` o `CON_DAÑOS`) se deriva de la última inspección válida (RF-10), la **ocupación** se deriva de la existencia de una lectura activa (RF-08/RF-09) y la **disponibilidad** resulta de combinar estado operativo `ACTIVO`, ausencia de lectura activa y condición física distinta de `CON_DAÑOS`.

### Criterios funcionales
- Una obra puede tener varios ejemplares físicos.
- El ejemplar no repite título, autoría, ISBN, editorial ni Dewey + Cutter: esos datos pertenecen a la obra. No existen cota, código de barras ni ubicación física independientes; el ejemplar se identifica por su ID interno.
- No existe un RF ni un CU de ubicaciones, y el ejemplar no registra ubicación física.
- Un ejemplar asociado a una lectura activa permanece ocupado hasta la devolución definitiva.
- Los estados relativos a disponibilidad deben reflejar el estado operativo, la lectura activa, la inspección válida y las restricciones aplicables.
- El sistema debe permitir marcar e identificar cada ejemplar físico que sea patrimonial o de consulta restringida (`is_restricted`). Esa marca determina que solo el Director puede realizar personalmente la gestión de lectura en sala para dicho ejemplar.

### Situaciones alternativas
- **Obra asociada inexistente:** el sistema impide registrar el ejemplar sin una obra válida.
- **Donación asociada no aceptada o no bibliográfica:** el sistema impide vincular un ejemplar a una donación que no sea de tipo `BIBLIOGRAFICA` en estado `ACEPTADA`.
- **Datos inválidos o incompletos:** el sistema impide guardar hasta corregir los datos requeridos.
- **Actualización del ejemplar:** el sistema valida el cambio y conserva el estado coherente con sus operaciones activas e históricas.

### Resultado esperado
Cada ejemplar tiene identidad propia y se encuentra vinculado a su obra, a su estado operativo (`ACTIVO`, `PERDIDO` o `DE_BAJA`), a su marca patrimonial/restringida y, cuando exista, a su donación de procedencia.

### Pendiente de validación
Un ejemplar con historial no se elimina: se marca `PERDIDO` o `DE_BAJA`, y en esos estados no puede asignarse a una lectura. Pendiente: si un ejemplar `PERDIDO` que se recupera puede volver a `ACTIVO`.

---

## RF-13 — Gestionar categorías

**Actor directo:** Bibliotecario. El Director también puede realizar este requisito por generalización.  
**Caso de uso relacionado:** CU-13 Gestionar categorías.

### Descripción
El sistema permitirá administrar las categorías, que representan exclusivamente géneros literarios (poesía, novela, cuento, ensayo, teatro, etc.), con las que se clasifican las obras del catálogo. No representan materia temática, colecciones institucionales ni la clasificación Dewey + Cutter.

### Comportamiento requerido
1. El Bibliotecario consulta las categorías registradas.
2. Registra una categoría o actualiza sus datos, cuando corresponda.
3. El sistema valida y guarda la información.
4. Las categorías pueden asociarse a las obras según el modelo de catálogo.

### Situaciones alternativas
- **Datos incompletos o duplicados:** el sistema solicita la corrección o informa que ya existe una categoría equivalente según las reglas establecidas.
- **Categoría relacionada con obras existentes:** el sistema debe preservar la integridad de las relaciones al modificarla o intentar retirarla.

### Resultado esperado
Las categorías permanecen disponibles para organizar las obras del catálogo.

### Pendiente de validación
Campos de la categoría: nombre (único) y descripción opcional. Una categoría asociada a obras no puede eliminarse. Las colecciones institucionales (por ejemplo, José Antonio Ramos Sucre y Francisco de Miranda) son un concepto distinto, relacionado con las obras dentro de RF-11.

---

## RF-14 — Gestionar donaciones

**Actor directo:** Bibliotecario. El Director también puede realizar este requisito por generalización.  
**Caso de uso relacionado:** CU-14 Gestionar donaciones.

### Descripción
El sistema permitirá registrar las donaciones recibidas y conservar la información necesaria para identificar al donante, describir lo recibido y documentar el tratamiento dado a la donación.

### Tipos identificados y estructura del aporte
- **Tipos de donación:** `BIBLIOGRAFICA`, `ARTICULOS` y `MONETARIA`. Cada registro de donación corresponde a un único tipo y a una única decisión institucional. Si un mismo donante entrega aportes de distinta naturaleza o que requieran decisiones separadas, se registran como donaciones independientes.
- **Datos del donante:** tipo (`PERSONA_NATURAL` o `PERSONA_JURIDICA`), nombre o razón social (obligatorio), y teléfono y correo electrónico (opcionales).
- **Datos específicos según tipo:**
  - En donaciones `BIBLIOGRAFICA` y `ARTICULOS`: descripción general de lo recibido y observaciones.
  - En donaciones `MONETARIA`: importe numérico positivo (con precisión decimal estándar para montos monetarios) y moneda (`BOLIVARES`, `DOLARES` o `EUROS`). El sistema conserva cada monto en su moneda original y no realiza conversiones cambiarias ni suma importes de monedas distintas.

### Comportamiento requerido
1. El Bibliotecario accede a la gestión de donaciones.
2. Registra la información del donante y selecciona el tipo de donación.
3. Introduce la descripción o el importe y moneda según el tipo, junto con las observaciones necesarias.
4. El sistema valida los datos y guarda la donación en estado `RECIBIDA`, conservando la fecha de registro y la cuenta que la registró.
5. Únicamente el Director decide aceptar o rechazar la donación completa (`ACEPTADA` o `RECHAZADA`), registrando la fecha de decisión, su cuenta como responsable y las observaciones pertinentes. La decisión no es parcial ni reversible.

### Situaciones alternativas
- **Datos del donante o de lo recibido incompletos o inválidos:** el sistema solicita completar o corregir la información necesaria (por ejemplo, importe faltante o no positivo en una donación `MONETARIA`).
- **Donación pendiente de decisión:** permanece `RECIBIDA` hasta que el Director decida.
- **Bibliotecario intenta aceptar o rechazar una donación:** el sistema impide la acción por requerir el permiso `decide_donations`, exclusivo del Director.
- **Donación aceptada o rechazada:** el sistema registra el resultado, la fecha y el Director responsable. Una donación rechazada no puede originar ejemplares incorporados al acervo.

### Resultado esperado
La donación queda registrada con sus datos básicos, su estado de tramitación y, una vez evaluada por el Director, con el resultado documentado.

### Consideraciones
Una donación bibliográfica no se incorpora automáticamente al catálogo solo por haber sido recibida. Su incorporación al acervo se realiza mediante RF-11 y RF-12 únicamente cuando la donación tiene estado `ACEPTADA`.

### Decisiones confirmadas
Una donación bibliográfica aceptada puede dar origen a uno o varios ejemplares, que conservan la donación de procedencia; su incorporación puede realizarse en fechas posteriores, solo si la donación está `ACEPTADA`. No existe detalle ítem por ítem dentro del registro de donación.

---

# 5. Administración de usuarios y acceso

## RF-15 — Gestionar usuarios

**Actor:** Director.  
**Caso de uso relacionado:** CU-15 Gestionar usuarios.

### Descripción
El sistema permitirá al Director administrar las cuentas de usuario necesarias para el funcionamiento del sistema, sin incluir la gestión del contenido de obras, ejemplares o donaciones.

### Comportamiento requerido
1. El Director accede a la gestión de usuarios.
2. Consulta las cuentas registradas.
3. Selecciona una cuenta o inicia la operación de administración permitida.
4. El sistema muestra la información de cuenta disponible.
5. El Director realiza una operación autorizada sobre los datos o el estado de la cuenta.
6. El sistema valida, guarda y refleja el cambio.

### Resultado esperado
Las cuentas se pueden administrar desde la funcionalidad asignada al Director, manteniendo su integridad y relación con los roles y permisos.

### Decisiones confirmadas y pendientes
Operaciones: consultar cuentas, actualizar datos, crear cuentas de personal (Bibliotecario o Director), habilitar o deshabilitar (`ACTIVA` / `DESHABILITADA`) y cambiar el rol mediante RF-16. Las cuentas con historial no se eliminan: se deshabilitan, y una cuenta deshabilitada no inicia sesión. El Director no puede deshabilitar su propia cuenta. Cada cuenta tiene exactamente un rol. El alta autónoma de cuenta de Lector pertenece a RF-01. La cuenta técnica del desarrollador (SuperAdmin) queda fuera del catálogo de roles institucionales.

---

## RF-16 — Gestionar roles

**Actor:** Director.  
**Caso de uso relacionado:** CU-16 Gestionar roles.

### Descripción
El sistema permitirá al Director gestionar los roles disponibles para organizar el acceso de las cuentas a las funcionalidades del sistema.

### Comportamiento requerido
1. El Director consulta los roles registrados.
2. El sistema muestra los datos y las asociaciones del rol seleccionado.
3. El Director realiza una operación de gestión permitida conforme al alcance definido.
4. El sistema valida y almacena los cambios.

### Resultado esperado
Los roles pueden mantenerse desde el sistema y sirven como parte del mecanismo de autorización de funcionalidades.

### Decisiones confirmadas y pendientes
Los roles son tres y fijos: `lector`, `bibliotecario` y `director`. El Director no crea, modifica ni elimina roles: consulta los roles y sustituye el rol de una cuenta por otro, sin dejarla nunca sin rol. Cada cuenta tiene exactamente un rol. Pendiente menor: si los cambios de rol deben conservar historial.

---

## RF-17 — Gestionar permisos

**Actor:** Director.  
**Caso de uso relacionado:** CU-17 Gestionar permisos.

### Descripción
El sistema permitirá al Director administrar los permisos que determinan las acciones autorizadas para los roles, conforme al modelo de autorización establecido.

### Comportamiento requerido
1. El Director accede a la gestión de permisos.
2. Consulta los permisos disponibles y las asignaciones relacionadas con cada rol.
3. Selecciona la operación de gestión permitida (asignar o retirar un permiso existente a un rol).
4. El sistema valida que los cambios sean coherentes con el modelo de roles y permisos.
5. El sistema guarda los cambios y los aplica a las autorizaciones correspondientes.

### Resultado esperado
Los permisos se mantienen de forma controlada y se utilizan para determinar qué acciones puede ejecutar cada cuenta en el sistema según su rol.

### Decisiones confirmadas
El catálogo de permisos es fijo (19 permisos) y se asigna únicamente a roles, nunca directamente a cuentas. El Director asigna o retira permisos existentes de los roles; no crea, modifica ni desactiva permisos.
- **Lector (5):** `consult_catalog`, `consult_availability`, `consult_institutional_info`, `consult_own_status`, `read_in_room`.
- **Bibliotecario, además de los de Lector (6):** `manage_readings`, `manage_returns`, `manage_books`, `manage_book_copies`, `manage_categories`, `register_donations`.
- **Director, además de los de Bibliotecario (8):** `decide_donations`, `manage_users`, `manage_user_roles`, `manage_role_permissions`, `manage_reports`, `consult_history`, `manage_incidents_sanctions`, `manage_sanction_rules`.

Las sanciones no modifican las asignaciones del rol: sus restricciones se evalúan junto con ellas. La delegación de facultades institucionales no se modela como proceso independiente.

---

# 6. Reportes, históricos y sanciones

## RF-18 — Gestionar Reportes

**Actor:** Director.  
**Caso de uso relacionado:** CU-18 Gestionar Reportes.

### Descripción
El sistema permitirá al Director gestionar la obtención de reportes a partir de información registrada en el sistema. El alcance documentado comprende acceder a la sección de reportes, seleccionar un tipo de reporte, definir los filtros o parámetros disponibles y solicitar al sistema que procese y presente los resultados.

Esta definición se alinea con el nombre del caso de uso en el diagrama. «Gestionar reportes» no incluye crear, modificar ni eliminar plantillas o definiciones de reportes de forma permanente.

### Comportamiento requerido
1. El Director accede a la sección de reportes.
2. El sistema muestra las opciones de reportes disponibles.
3. El Director selecciona el tipo de reporte y define los filtros o parámetros disponibles.
4. El Director solicita la generación del reporte.
5. El sistema recupera y procesa los datos registrados que correspondan y presenta el resultado.

### Contenido confirmado y pendiente
Cuatro grupos iniciales confirmados: `readings` (lecturas en sala), `collection` (estado del acervo), `donations` y `sanctions`. Filtros mínimos: rango de fechas y estado o tipo. Los importes de donaciones monetarias se presentan separados por moneda (`BOLIVARES`, `DOLARES`, `EUROS`) sin mezclarlos ni convertirlos. Los reportes se generan a partir de consultas sobre los registros existentes; no se almacenan como documentos estáticos. Los indicadores detallados y los formatos de exportación quedan por definir según la necesidad de la Dirección.

### Resultado esperado
El Director obtiene en pantalla el reporte solicitado a partir de los datos disponibles y de los parámetros seleccionados. La exportación solo se considerará parte del alcance en la medida en que esté prevista en el sistema y se confirme como necesidad.

### Pendiente de validación
Precisar los indicadores específicos y formatos de exportación que requiere la Dirección dentro de los cuatro grupos confirmados. No atribuir al sistema datos que no se registren en otros procesos.

---

## RF-19 — Consultar información histórica

**Actor:** Director.  
**Caso de uso relacionado:** CU-19 Consultar información histórica.

### Descripción
El sistema permitirá al Director consultar antecedentes previamente registrados de la gestión bibliotecaria, diferenciándolos de los reportes estadísticos o consolidados de gestión (CU-18).

### Comportamiento requerido
1. El Director accede a la consulta histórica.
2. El sistema presenta las categorías históricas que estén disponibles.
3. El Director selecciona una categoría o registro.
4. El sistema recupera y muestra los antecedentes relacionados que conserve.

### Categorías candidatas
Lectores/cuentas, obras y ejemplares, lecturas en sala, devoluciones e inspecciones, donaciones, incidencias y sanciones. Las incidencias se conservan dentro del proceso de CU-20 aunque no generen una sanción; su consulta histórica no requiere crear un caso de uso independiente.

### Situaciones alternativas
- **No existen antecedentes:** el sistema informa que no hay registros para la consulta seleccionada.
- **La información no se conserva:** el sistema no inventa datos históricos ausentes en el sistema.

### Resultado esperado
El Director puede consultar la información histórica que el sistema haya conservado y que haya sido definida como consultable.

### Pendiente de validación
El alcance principal es el historial de operaciones (lecturas, inspecciones, donaciones, incidencias, sanciones y demás registros conservados). Filtros mínimos: tipo de operación, rango de fechas, lector y ejemplar. El historial de modificaciones técnicas se consulta solo cuando exista una necesidad específica (por ejemplo, los cambios de reglas de sanción). No inventar información que nunca se haya registrado.

---

## RF-20 — Gestionar sanciones

**Actor:** Director.  
**Caso de uso relacionado:** CU-20 Gestionar sanciones.

### Descripción
El sistema permitirá exclusivamente al Director registrar y evaluar incidencias ocurridas durante el uso de la biblioteca, decidir si corresponde aplicar una sanción y gestionar las sanciones resultantes. La incidencia y la sanción son registros diferentes: una incidencia puede conservarse sin generar sanción o puede dar lugar a una única sanción.

### Responsabilidad de registro
- El Director es el único actor autorizado para registrar incidencias y sanciones en el sistema.
- El Bibliotecario no registra incidencias, sanciones ni advertencias, aunque observe un hecho relevante.
- El registro de incidencias forma parte de CU-20. No se crea un caso de uso independiente para esta operación.

### Registro y evaluación de incidencias
Cada incidencia corresponde a un único Lector. Cuando un mismo hecho involucre a varios Lectores y deban conservarse antecedentes individuales, se registra una incidencia por cada Lector involucrado.

La información de la incidencia comprende, como mínimo:
- Lector relacionado.
- Director responsable del registro.
- Fecha y hora del hecho.
- Descripción del hecho.
- Observaciones, cuando existan.
- Lectura relacionada, si corresponde.
- Ejemplar relacionado, si corresponde.
- Estado de la incidencia.

La relación con una lectura (`Reading`) y con un ejemplar (`BookCopy`) es opcional. Si se registran ambas referencias, deben corresponder entre sí: el ejemplar indicado debe ser el que forma parte de la lectura relacionada.

Los estados de la incidencia son:
- `PENDIENTE`: el hecho fue registrado y todavía no se ha decidido si corresponde una sanción.
- `SANCIONADA`: el Director decidió aplicar una sanción y esta quedó registrada. Este estado indica que la incidencia produjo una sanción; no cambia cuando posteriormente la sanción pasa a `LEVANTADA` o `CUMPLIDA`.
- `SIN_SANCION`: el Director evaluó el hecho y decidió no aplicar una sanción.

No todo hecho genera una sanción. Las incidencias con estado `SIN_SANCION` también se conservan como antecedentes. Una incidencia puede generar como máximo una sanción.

### Catálogo inicial de conductas y niveles
Los niveles oficiales son **BAJO, MEDIO y ALTO**. La siguiente tabla recoge las conductas identificadas inicialmente; el catálogo se administra mediante RF-21 y puede ser actualizado por el Director.

| Conducta o hecho | Nivel inicial |
|---|---|
| Robar un ejemplar | ALTO |
| Vender un ejemplar | ALTO |
| Alquilar un ejemplar | ALTO |
| Quemar un ejemplar | ALTO |
| Destrozar un ejemplar | ALTO |
| Perder un ejemplar | ALTO |
| Faltar el respeto al personal | ALTO |
| Negarse a devolver un ejemplar | MEDIO |
| Rayar un ejemplar | MEDIO |
| Mojar un ejemplar | MEDIO |
| Ensuciar un ejemplar | MEDIO |
| Irse después del horario de cierre | BAJO |
| Llegar antes del horario de apertura | BAJO |
| Irrespetar las normas de lectura de la biblioteca | MEDIO |

La conducta «Devolver el ejemplar después de mucho tiempo» se elimina del catálogo inicial por ser poco práctica y no contar con un criterio temporal objetivo.

### Medidas de sanción disponibles
El catálogo de medidas confirmado comprende:
- Amonestación.
- Suspensión temporal.
- Reposición de ejemplar.
- Bloqueo definitivo.

Cada regla de sanción establece exactamente una medida. Al aplicar una regla, el Director decide si corresponde sancionar y selecciona la regla aplicable; la medida aplicada es la que está definida en esa regla.

La duración en días solo corresponde a la medida de suspensión temporal.

No existen multas monetarias ni registro de pagos: las medidas son exclusivamente las cuatro del catálogo.

### Vigencia y efectos de las sanciones
Las sanciones tienen los siguientes estados:
- `VIGENTE`: la sanción se encuentra activa y produce los efectos definidos por su regla.
- `LEVANTADA`: el Director retiró anticipadamente la vigencia de la sanción. El sistema conserva la fecha y la identidad del Director que realizó el cierre.
- `CUMPLIDA`: la sanción cumplió su objeto y deja de producir efectos. Una suspensión temporal pasa a `CUMPLIDA` automáticamente al vencer su duración; en la amonestación y la reposición de ejemplar, el Director la marca como `CUMPLIDA` manualmente, y el sistema conserva la fecha y el Director responsable. El bloqueo definitivo solo puede terminar mediante `LEVANTADA`.

Una sanción vigente puede restringir funciones del sistema. Las funciones restringidas son los permisos definidos expresamente en la regla aplicada (RF-21); no se deducen automáticamente del nivel de gravedad. El sistema debe hacer cumplir esas restricciones mientras la sanción permanezca `VIGENTE`. Solo pueden restringirse permisos de nivel Lector (`consult_catalog`, `consult_availability`, `consult_institutional_info`, `consult_own_status` y `read_in_room`): la sanción afecta al Lector como sujeto de la operación, no a las facultades del personal.

Cuando vence una suspensión temporal, el sistema deja de aplicar sus restricciones y actualiza la sanción a `CUMPLIDA`. El Director también puede retirar la vigencia de una sanción, registrándose el estado `LEVANTADA`, la fecha y quién realizó la acción.

La sanción y su antecedente no se eliminan cuando dejan de producir efectos. El registro conserva los valores que tenía la regla al momento de aplicar la sanción, incluidos conducta, gravedad, medida, duración cuando corresponda y permisos restringidos. Las modificaciones posteriores de la regla no alteran sanciones anteriores.

El Lector puede consultar sus sanciones vigentes y sus antecedentes históricos mediante CU-07. El Director puede consultar y gestionar esos registros mediante CU-20; también puede consultarlos dentro de la información histórica prevista en CU-19.

### Comportamiento requerido
1. El Director accede a la gestión de sanciones.
2. Registra la incidencia e identifica al Lector involucrado.
3. Documenta la fecha, la descripción y las observaciones del hecho; cuando corresponda, relaciona una lectura o un ejemplar.
4. El sistema conserva la incidencia con estado `PENDIENTE`.
5. El Director evalúa el hecho y decide si corresponde aplicar una sanción.
6. Si decide no sancionar, el sistema cambia el estado de la incidencia a `SIN_SANCION` y conserva el registro.
7. Si decide sancionar, selecciona una regla habilitada que corresponda al hecho. El sistema aplica la medida definida por esa regla, registra la sanción con estado `VIGENTE` y cambia la incidencia a `SANCIONADA`.
8. El sistema conserva en la sanción una fotografía de los valores de la regla aplicada, incluidos los permisos que quedan restringidos.
9. El sistema aplica las restricciones de permisos mientras la sanción esté `VIGENTE` y deja de aplicarlas cuando pase a `LEVANTADA` o `CUMPLIDA`.
10. El sistema permite al Lector consultar sus propios antecedentes mediante CU-07 y al Director consultar y gestionar las sanciones mediante CU-20.

### Situaciones alternativas
- **El hecho no involucra a un Lector identificable:** no se registra como incidencia de Lector mediante este requisito.
- **El hecho involucra a varios Lectores:** se registra una incidencia individual por cada Lector cuyos antecedentes deban conservarse.
- **No corresponde sanción:** la incidencia se conserva con estado `SIN_SANCION`, sin crear un registro de sanción.
- **La regla está deshabilitada:** no puede seleccionarse para aplicar una nueva sanción.
- **La suspensión temporal vence:** el sistema cambia su estado a `CUMPLIDA` y deja de aplicar las restricciones correspondientes.
- **El Director levanta una sanción:** el sistema registra `LEVANTADA`, la fecha y el Director responsable, y deja de aplicar sus restricciones.
- **La regla cambia o se deshabilita después de aplicar una sanción:** el antecedente conserva los valores y restricciones que se aplicaron originalmente.

### Resultado esperado
Las incidencias y las decisiones del Director quedan registradas. Las sanciones aplicadas producen únicamente los efectos establecidos en sus reglas mientras están vigentes, y sus antecedentes permanecen disponibles para el Lector afectado y para el Director aunque hayan sido levantadas o cumplidas.

### Decisiones confirmadas y pendientes
- Reincidencia (confirmado): no existen reglas diferenciadas; el Director consulta el historial del Lector y selecciona la regla aplicable.
- Pendiente: precisar qué datos adicionales, si alguno, deben mostrarse al Lector en el historial de sanciones, más allá de la conducta, gravedad, medida, fechas, estado y restricciones aplicadas.

---

## RF-21 — Administrar reglas de sanciones

**Actor:** Director.  
**Caso de uso relacionado:** CU-21 Administrar reglas de sanciones.

### Descripción
El sistema permitirá exclusivamente al Director crear, consultar, modificar y deshabilitar las reglas que sustentan CU-20. Cada regla identifica una conducta, establece su nivel de gravedad (BAJO, MEDIO o ALTO), define una única medida concreta y determina expresamente qué permisos del sistema quedan restringidos cuando se aplica una sanción basada en ella.

### Precondición
El Director ha iniciado sesión y tiene permiso para administrar reglas de sanciones (`manage_sanction_rules`).

### Información de cada regla
Cada regla debe conservar, como mínimo:
- Conducta o hecho contemplado.
- Nivel de gravedad: `BAJO`, `MEDIO` o `ALTO`.
- Una única medida: amonestación, suspensión temporal, reposición de ejemplar o bloqueo definitivo.
- Duración en días, únicamente cuando la medida sea suspensión temporal.
- Permisos del sistema que la regla restringe, definidos mediante los permisos administrados en RF-17.
- Estado de la regla (habilitada o deshabilitada).

Una regla puede restringir uno o varios permisos. Si una medida no requiere restringir funciones del sistema, la regla debe reflejar expresamente que no establece restricciones de permisos. Las restricciones no se calculan ni se asignan automáticamente por el nivel de gravedad.

### Comportamiento requerido
1. El Director accede a la administración de reglas de sanciones.
2. El sistema muestra las reglas habilitadas y deshabilitadas.
3. El Director registra una regla nueva, modifica una existente o la deshabilita.
4. Al crear o modificar una regla, el Director define la conducta, el nivel, una única medida y los permisos que esa regla restringirá; cuando corresponda, establece la duración de la suspensión temporal.
5. El sistema valida la coherencia de los datos y guarda la regla.
6. Las reglas habilitadas quedan disponibles para ser seleccionadas al gestionar sanciones mediante RF-20. Las reglas deshabilitadas no pueden aplicarse a nuevas sanciones.
7. El sistema conserva el historial de modificaciones de las reglas, incluyendo quién realizó el cambio, cuándo se realizó y los valores anteriores y nuevos.

### Criterios funcionales
- Los niveles oficiales son `BAJO`, `MEDIO` y `ALTO`.
- Cada regla establece exactamente una medida.
- El catálogo de medidas comprende amonestación, suspensión temporal, reposición de ejemplar y bloqueo definitivo.
- La duración en días solo corresponde a la suspensión temporal.
- Las funciones restringidas se representan reutilizando `Permission` de RF-17. Una regla puede relacionarse con varios permisos y un permiso puede estar restringido por distintas reglas. Solo pueden asociarse permisos de nivel Lector (RF-20).
- Cada regla define sus propias restricciones. La gravedad no determina automáticamente qué permisos se restringen.
- Solo el Director puede crear, modificar y deshabilitar reglas.
- Modificar o deshabilitar una regla no altera sanciones ya registradas. Cada sanción conserva la fotografía de la regla aplicada, incluidos los permisos restringidos.
- El historial de cambios conserva los valores anteriores y nuevos, la fecha y el Director responsable. La implementación aprovechará el registro de actividad disponible (Activitylog), siempre que cubra estos datos; ese historial no se depura automáticamente.

### Resultado esperado
El Director dispone de un catálogo administrable de reglas, y CU-20 puede aplicarlas conservando la medida, gravedad y restricciones que correspondan a cada una. Los cambios posteriores no alteran los antecedentes de sanciones ya registradas.

### Decisiones confirmadas y pendientes
- Reincidencia (confirmado): no existen reglas diferenciadas.
- Pendiente: precisar si el catálogo inicial de conductas requiere ajustes institucionales adicionales antes de su carga inicial.

---

# Anexo A — Trazabilidad RF ↔ CU (1:1)

| RF | Requisito | CU relacionado | Actor directo (hereda) |
|---|---|---|---|
| RF-01 | Registrar usuario | CU-01 Registrar usuario | Lector (Bibliotecario y Director heredan) |
| RF-02 | Iniciar sesión | CU-02 Iniciar sesión | Lector (Bibliotecario y Director heredan) |
| RF-03 | Cerrar sesión | CU-03 Cerrar sesión | Lector (Bibliotecario y Director heredan) |
| RF-04 | Consultar catálogo bibliográfico | CU-04 Consultar catálogo bibliográfico | Lector (Bibliotecario y Director heredan) |
| RF-05 | Consultar disponibilidad de ejemplar | CU-05 Consultar disponibilidad de ejemplar | Lector (Bibliotecario y Director heredan) |
| RF-06 | Consultar información institucional | CU-06 Consultar información institucional | Lector (Bibliotecario y Director heredan) |
| RF-07 | Consultar estado del lector | CU-07 Consultar estado del lector | Lector (Bibliotecario y Director heredan) |
| RF-08 | Gestionar lectura en sala | CU-08 Gestionar lectura en sala; incluye CU-A01 | Bibliotecario (Director hereda) |
| RF-09 | Gestionar devolución del ejemplar | CU-09 Gestionar devolución del ejemplar; incluye CU-10 | Bibliotecario (Director hereda) |
| RF-10 | Inspeccionar ejemplar devuelto | CU-10 Inspeccionar ejemplar devuelto | Bibliotecario, mediante CU-09 (include); sin asociación directa |
| RF-11 | Gestionar obras bibliográficas | CU-11 Gestionar obra bibliográfica | Bibliotecario (Director hereda) |
| RF-12 | Gestionar ejemplares | CU-12 Gestionar ejemplares | Bibliotecario (Director hereda) |
| RF-13 | Gestionar categorías | CU-13 Gestionar categorías | Bibliotecario (Director hereda) |
| RF-14 | Gestionar donaciones | CU-14 Gestionar donaciones | Bibliotecario (Director hereda) |
| RF-15 | Gestionar usuarios | CU-15 Gestionar usuarios | Director |
| RF-16 | Gestionar roles | CU-16 Gestionar roles | Director |
| RF-17 | Gestionar permisos | CU-17 Gestionar permisos | Director |
| RF-18 | Gestionar reportes | CU-18 Gestionar Reportes | Director |
| RF-19 | Consultar información histórica | CU-19 Consultar información histórica | Director |
| RF-20 | Gestionar sanciones | CU-20 Gestionar sanciones | Director |
| RF-21 | Administrar reglas de sanciones | CU-21 Administrar reglas de sanciones | Director |

## Nota sobre la correspondencia
La numeración de RF y de CU coincide. CU-10 no tiene asociación directa con un actor: se ejecuta como parte de CU-09 (`«include»`). CU-A01 no es un RF independiente: es el comportamiento de verificación de disponibilidad incluido por CU-08 y relacionado con RF-05.

## Asociaciones del diagrama vigente
- **Lector:** CU-01 a CU-07.
- **Bibliotecario:** CU-08, CU-09 y CU-11 a CU-14 (hereda CU-01 a CU-07).
- **Director:** CU-15 a CU-21 (hereda las del Bibliotecario y, por transitividad, las del Lector).

---

# Anexo B — Correspondencia con RF v1.2.7

Esta tabla ayuda a reconocer qué ocurrió con los 22 RF del borrador anterior. Es una correspondencia de trabajo, no una afirmación de que todos los detalles antiguos sigan vigentes.

| RF v1.2.7 | Tratamiento | RF actual (v1.5.3) / decisión |
|---|---|---|
| RF-01 Registrar cuenta de Visitante | Se sustituye el alcance. | RF-01 Registrar usuario. La cuenta temporal queda eliminada. |
| RF-02 Iniciar sesión | Se conserva y se ajusta a los actores actuales. | RF-02. |
| RF-03 Cerrar sesión | Se conserva. | RF-03. |
| RF-04 Consultar catálogo bibliográfico | Se conserva, sin asociación con Visitante. | RF-04. |
| RF-05 Consultar disponibilidad de ejemplar | Se conserva, sin asociación con Visitante. | RF-05. |
| RF-06 Consultar normativa e información institucional | Se conserva y simplifica. | RF-06 Consultar información institucional. |
| RF-07 Solicitar lectura de ejemplar en sala | Se integra en la gestión informática del Bibliotecario. | RF-08 Gestionar lectura en sala. |
| RF-08 Consultar estado de solicitud de lectura | Se elimina como requisito independiente. | Sin equivalente 1:1. El RF-07 actual consulta el estado del Lector (cuenta y sanciones), no el de una solicitud. |
| RF-09 Gestionar solicitud de lectura en sala | Se consolida con el antiguo RF-07. | RF-08. |
| RF-10 Registrar devolución de ejemplar | Se delimita a la devolución definitiva. | RF-09 Gestionar devolución del ejemplar. |
| RF-11 Inspeccionar ejemplar devuelto | Se conserva como requisito/CU independiente, incluido por CU-09. | RF-10 Inspeccionar ejemplar devuelto. |
| RF-12 Registrar y gestionar incidencias | No se conserva como requisito/CU autónomo. | El registro de incidencias forma parte de RF-20/CU-20 y corresponde exclusivamente al Director. La incidencia se conserva tanto si genera sanción como si termina en `SIN_SANCION`. |
| RF-13 Gestionar sanciones | Se conserva con nuevo actor y nueva nomenclatura. | RF-20 Gestionar sanciones; Director; niveles BAJO/MEDIO/ALTO. Sus reglas se mantienen mediante RF-21. |
| RF-14 Gestionar obras bibliográficas | Se conserva y renumera. | RF-11. |
| RF-15 Gestionar ejemplares | Se conserva y renumera. | RF-12. |
| RF-16 Gestionar ubicaciones y clasificación | La gestión de ubicaciones deja de ser RF/CU. | La clasificación Dewey + Cutter se trata dentro de RF-11. Desde v1.5.2 el ejemplar no registra cota ni ubicación física. |
| (nuevo) Gestionar categorías | Se incorpora como RF/CU propio. | RF-13 Gestionar categorías. |
| RF-17 Gestionar donaciones | Se conserva sin cargos administrativos. | RF-14; actor directo Bibliotecario y herencia del Director. |
| RF-18 Gestionar usuarios y lectores | Se conserva con alcance pendiente de detalle. | RF-15 Gestionar usuarios. |
| RF-19 Gestionar personal y especializaciones institucionales | Se excluye la jerarquía/cargos administrativos como función separada. | Sin equivalente independiente: las cuentas se tratan en RF-15 y las autorizaciones en RF-16 y RF-17. |
| RF-20 Gestionar facultades y delegaciones | Se elimina el proceso de delegación institucional. | RF-16 Gestionar roles y RF-17 Gestionar permisos. |
| RF-21 Gestionar informes de gestión | Se reorienta a reportes de Dirección. | RF-18 Gestionar Reportes. |
| RF-22 Consultar información histórica | Se conserva, limitando el actor a Director. | RF-19 Consultar información histórica. |
| (nuevo) Administrar reglas de sanciones | Se incorpora según el diagrama vigente. | RF-21 Administrar reglas de sanciones. |

---

# Anexo C — Decisiones confirmadas aplicadas en esta revisión

1. Visitante y toda su lógica de cuenta temporal quedan fuera de los RF vigentes.
2. Actores del modelo: Lector, Bibliotecario y Director. El Bibliotecario hereda del Lector y el Director hereda del Bibliotecario. Se elimina el actor abstracto «Usuario registrado».
3. El Director hereda todas las funciones del Bibliotecario, que a su vez hereda las del Lector (CU-01 a CU-07).
4. El Bibliotecario gestiona informáticamente la lectura en sala; no existe CU digital de solicitud del Lector.
5. No hay CU independiente para consultar el estado de una solicitud. El CU-07 consulta el estado del Lector.
6. No se registra devolución diaria; la lectura activa termina solo con la devolución definitiva registrada.
7. La inspección del ejemplar devuelto es obligatoria tras cada devolución definitiva y se representa con `CU-09 «include» CU-10`.
8. El Director gestiona sanciones y sus reglas (CU-20 y CU-21) y es el único actor de reportes e históricos.
9. Los niveles de gravedad son `BAJO`, `MEDIO` y `ALTO`.
10. Se conservan CU independientes para gestionar usuarios, roles y permisos, y para gestionar categorías.
11. No se representan delegaciones o aprobaciones administrativas complejas en el catálogo vigente.
12. La existencia de una función en Laravel no basta para justificarla como requisito.
13. La gestión de ubicaciones no es un RF/CU independiente y el ejemplar físico no registra cota ni ubicación física (RF-11, RF-12).
14. Se incorporan CU-07 Consultar estado del lector y CU-21 Administrar reglas de sanciones por el diagrama vigente, consolidados con las decisiones de los Módulos 4 a 7.

---

# Anexo D — Pendientes para la siguiente revisión (v1.5.3)

| Código | Pregunta pendiente | RF afectados |
|---|---|---|
| P-RF-01 | ¿Qué longitud y política de contraseña se exigen, cómo se recupera la contraseña y se admiten cédulas de extranjeros o pasaportes? | RF-01, RF-02 |
| P-RF-02 | ¿Qué criterios de búsqueda se ofrecen y quién mantiene la normativa pública? | RF-04, RF-06 |
| P-RF-07 | ¿Debe CU-07 mostrar también la lectura activa vigente y el historial de lecturas? ¿Puede el personal consultar el estado de otros Lectores fuera de las funciones de gestión que le correspondan? | RF-07, RF-15 |
| P-RF-10 | ¿Qué indicadores y formatos de exportación necesita la Dirección? | RF-18 |
| P-RF-11 | ¿Qué campos se muestran y qué límites de acceso tiene el historial? | RF-19 |
| P-RF-15 | ¿Qué significa académicamente «requisitos específicos» en la plantilla del profesor? | Conjunto de RF |
| P-RF-17 | ¿Qué información mínima debe guardarse cuando el Director exige una devolución inmediata excepcional? | RF-09 |
| P-RF-19 | ¿Puede un ejemplar `PERDIDO` que se recupera volver a `ACTIVO`? | RF-12 |
| P-RF-20 | ¿Qué baja se permite para obras sin ejemplares? | RF-11 |
| P-RF-22 | ¿Los cambios de rol deben conservar historial? | RF-16 |

**Resueltos en v1.5.2 y consolidados en v1.5.3:** P-RF-03 (estados del ejemplar), P-RF-04 y P-RF-05 (datos de lectura e inspección), P-RF-06 (operaciones sobre usuarios), P-RF-08 (roles y permisos), P-RF-09 (donaciones), P-RF-14 (campos de obra, categorías y ejemplar), P-RF-18 (la administración de plantillas queda fuera del alcance) y P-RF-21 (sin reglas por reincidencia). Los antiguos P-RF-12, P-RF-13 y P-RF-16 se resolvieron en v1.5.1.

---

# Anexo E — Decisiones incorporadas el 12-10-2026 (numeración vigente desde v1.5.0)

1. Un Lector solo puede tener un ejemplar asignado con lectura activa a la vez.
2. Los ejemplares antiguos/patrimoniales, incluidos obras de José Antonio Ramos Sucre y colecciones Colombeia de Francisco de Miranda, solo pueden asignarse mediante la gestión realizada personalmente por el Director en CU-08. No existe un flujo independiente de solicitud/aprobación previa; la operación del Director constituye la intervención requerida.
3. El Lector debe registrarse y después iniciar sesión para consultar el catálogo, la disponibilidad de ejemplares y la normativa institucional. Esta decisión reemplaza cualquier frase anterior del documento que las describa como consultas públicas sin autenticación.
4. El sistema no debe bloquear las operaciones por el horario humano de la biblioteca.
5. Se deben contemplar copias de seguridad y conservación de historial. La frecuencia de respaldo, el responsable, la ubicación, la política de restauración y el período de retención no están definidos. No asumir una retención de un año.
6. Se confirma `CU-09 «include» CU-10` y que CU-09 representa la devolución definitiva (la devolución diaria es un acto físico no modelado).
7. RF-18/CU-18 adopta el nombre «Gestionar Reportes» del diagrama vigente. El alcance actual cubre seleccionar el tipo de reporte, definir filtros/parámetros y solicitar la generación/presentación de resultados; la administración de plantillas está fuera del alcance.
8. El Director registra todas las sanciones; el Bibliotecario no registra sanciones ni advertencias.

---

# Anexo F — Cambios de versiones anteriores (v1.4.1 y v1.4.2)

> Los números de RF/CU de este anexo corresponden a la numeración vigente en cada versión.

### v1.4.1

1. Se actualiza el nombre de RF-17/CU-17 de «Consultar informes de gestión» a «Gestionar Reportes», conforme al diagrama de referencia.
2. Se ajusta el flujo de RF-17 a las acciones descritas en la plantilla expandida: seleccionar el tipo de reporte, definir filtros/parámetros y solicitar al sistema que procese y presente los resultados.
3. Se actualizan las referencias cruzadas a RF-17/CU-17 en la trazabilidad y los anexos.
4. Se deja pendiente de validación si el alcance incluye solo obtener reportes existentes o también crear/modificar plantillas de reportes; no se añade esta última función por suposición.
5. El resto de los requisitos se conserva sin reescritura general.

### v1.4.2

- Se verificó que los 19 RF se corresponden 1:1 con los 19 CU del diagrama (nombres, actor directo y herencia) y que RF-07 y RF-08 reflejan los `«include»` a CU-A01 y CU-09. No hubo discrepancias de nombres ni de asociaciones.
- Se actualiza la base documental (RF v1.4.1, Catálogo v0.9.1, RNF v0.4.1).
- Se unifica la terminología de RF-17: «reportes» (encabezado del módulo 6, RF-18 y pendiente P-RF-09).
- Se reordena la cola del documento: el cierre «Fin del borrador» queda al final, después de los anexos.

---

# Anexo G — Cambios de la v1.5.0 (alineación con el diagrama v1_3_1_2_4_2)

- Se tomó el diagrama como fuente de verdad: 21 CU y un CU de apoyo, con las asociaciones Lector (CU-01 a CU-07), Bibliotecario (CU-08, CU-09 y CU-11 a CU-14) y Director (CU-15 a CU-21).
- Se incorporan RF-07 (Consultar estado del lector) y RF-21 (Administrar reglas de sanciones).
- Se renombran RF-01, RF-06 y RF-09 según el diagrama.
- Se renumeran los RF 07 a 19 como 08 a 20 y se actualizan referencias, anexos y pendientes.
- RF-20 remite a RF-21 para el origen de las conductas, niveles y medidas.
- Corrección de una afirmación previa: la regla «un Lector solo puede tener un ejemplar asignado con lectura activa a la vez» sí figura en el Anexo E (ítem 1) y no es nueva.

---

# Anexo H — Decisiones incorporadas en la revisión v1.5.1 (22-11-2026)

1. Se establece que únicamente el Director registra incidencias y sanciones. El Bibliotecario no registra incidencias, sanciones ni advertencias.
2. Se confirma que no existe un CU independiente para incidencias: su registro y evaluación forman parte de CU-20/RF-20.
3. Se establece que cada incidencia corresponde a un único Lector; puede relacionarse opcionalmente con una lectura y/o un ejemplar. Si se registran ambas referencias, deben ser coherentes entre sí.
4. Se confirma que una incidencia puede no generar sanción y debe conservarse con estado `SIN_SANCION`. Los estados de incidencia son `PENDIENTE`, `SANCIONADA` y `SIN_SANCION`.
5. Se establece que una incidencia puede generar como máximo una sanción y que cada sanción se fundamenta en una única regla.
6. Se elimina del catálogo inicial de RF-20 la conducta «Devolver el ejemplar después de mucho tiempo» por ser poco práctica y no contar con un criterio temporal objetivo.
7. Se confirma el catálogo de medidas: amonestación, suspensión temporal, reposición de ejemplar y bloqueo definitivo. Cada regla establece exactamente una medida; la duración en días solo aplica a la suspensión temporal.
8. Se confirman los estados de sanción `VIGENTE`, `LEVANTADA` y `CUMPLIDA`. Una sanción `VIGENTE` produce los efectos definidos por su regla; el Director puede levantarla y una suspensión temporal pasa a `CUMPLIDA` al vencer su duración.
9. Se establece que cada regla define explícitamente los permisos que restringe. La gravedad no determina automáticamente las restricciones. Se reutiliza `Permission` de RF-17 para identificar las funciones restringidas.
10. Se confirma que las sanciones conservan la fotografía de la regla aplicada, incluidos sus valores y permisos restringidos, para que los cambios posteriores de la regla no modifiquen sanciones anteriores.
11. Se confirma que el historial de sanciones puede ser consultado por el Lector afectado mediante CU-07 y por el Director mediante CU-20 y las funciones históricas correspondientes.
12. Se establece que el historial de modificaciones de reglas debe conservar quién realizó el cambio, cuándo y los valores anteriores y nuevos.
13. Se elimina del Anexo D la necesidad de volver a definir las medidas, el tratamiento de incidencias sin sanción, el efecto de restricciones y el criterio temporal de la conducta retirada.

---

# Anexo I — Decisiones incorporadas en las revisiones v1.5.2 y v1.5.3

1. **Estado operativo, condición física y disponibilidad del ejemplar:** el estado operativo almacenado es `ACTIVO`, `PERDIDO` o `DE_BAJA`. La condición física (`BUENAS_CONDICIONES` o `CON_DAÑOS`) se deriva de la última inspección válida, y la ocupación se deriva de la lectura activa. La disponibilidad no se almacena y exige estado `ACTIVO`, ausencia de lectura activa y condición física distinta de `CON_DAÑOS`.
2. **Estado de cuenta:** `ACTIVA` o `DESHABILITADA`. Las sanciones no deshabilitan la cuenta. El Director no puede deshabilitar su propia cuenta.
3. **Cédula y correo:** únicos; cédula solo con dígitos; correo sin distinción de mayúsculas y sin verificación; segundo nombre y segundo apellido opcionales.
4. **Donaciones:** estados `RECIBIDA`, `ACEPTADA`, `RECHAZADA`; el Bibliotecario registra la recepción y queda conservado; solo el Director decide. El donante tiene teléfono y correo opcionales. Las donaciones monetarias registran importe positivo y moneda (`BOLIVARES`, `DOLARES` o `EUROS`) sin conversión ni suma entre monedas distintas.
5. **Permisos:** catálogo fijo de 19, con `read_in_room` como permiso del Lector; las reglas de sanción solo restringen permisos de nivel Lector.
6. **Cierre de sanciones no temporales:** el Director marca `CUMPLIDA` en amonestación y reposición; el bloqueo definitivo solo se levanta.
7. **Inspección válida:** la que ninguna otra corrige; una inspección se corrige una sola vez y dentro de la misma lectura. La restauración se registra con una inspección correctiva `BUENAS_CONDICIONES`.
8. **Datos de la obra:** año de publicación, volumen y páginas independientes y opcionales; ISBN normalizado y único cuando existe; aviso de posibles duplicados sin bloqueo.
9. **Reincidencia:** no hay reglas diferenciadas.
10. **Lectura:** finaliza al concluir la inspección (RF-09 reordenado).
11. **Reportes e historial:** filtros mínimos definidos; las donaciones bibliográficas aceptadas pueden incorporar ejemplares en fechas posteriores.
12. **Historial de reglas de sanción:** se apoya en el registro de actividad, sin depuración automática.
13. **Sin eliminación de registros con historial:** se usan estados en lugar de borrado lógico.
14. **SuperAdmin:** fuera del catálogo de roles institucionales.
15. **Campos fuera del alcance funcional:** teléfono del usuario, portada, descripción de la obra, mesa de lectura y códigos de autores, categorías y colecciones.
16. **Sin multas monetarias.**
17. **Correcciones de redacción (v1.5.2 – v1.5.3):** se retiran «servicio» (RF-04) y la cota y ubicación del ejemplar en todo el documento (Convenciones, Registro de cambios, RF-11, RF-12 y Anexo C), se explicita la distinción entre estado operativo y condición física derivada (RF-05, RF-10, RF-12) y se precisa la validación de importe y moneda en donaciones monetarias (RF-14).
18. **Autoría opcional (v1.5.4):** la relación entre obra y autor admite cero, uno o varios autores (RF-11); el ER conceptual v1.2, el modelo lógico y el diagrama de clases ya la representan así.

Las decisiones de estrategia de migraciones, pruebas en PostgreSQL y nombres de columnas (D15, D17 y D20) son de implementación y no modifican estos requisitos.

---

**Fin del borrador RF v1.5.3.** La siguiente tarea recomendada es continuar la revisión con las Reglas de Negocio, los Requisitos No Funcionales, los Casos de Uso y el modelo de datos para garantizar su plena alineación.