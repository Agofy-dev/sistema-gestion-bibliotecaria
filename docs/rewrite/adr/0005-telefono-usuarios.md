# ADR-0005 · Teléfono de contacto del usuario

- **Estado:** aprobado (2026-12-01)
- **Fecha:** 2026-12-01
- **Decisores:** dueño del proyecto
- **Reemplaza parcialmente:** ADR-0001 D2 (que retiró `users.telefono`)
- **Relacionado:** ADR-0004 (idioma español), RF de registro/perfil de usuarios.

---

## Contexto

El registro público (`/register`), el perfil (`/perfil`) y la gestión de
usuarios del Director (`/usuarios`) muestran un campo de teléfono y lo envían
en sus peticiones. Sin embargo, la tabla `usuarios` no tenía columna para
guardarlo: el modelo `Usuario` definía un accesor/mutador no-op que descartaba
el valor en silencio. El resultado era un formulario que aparentaba guardar el
teléfono pero nunca lo persistía.

ADR-0001 D2 había retirado `users.telefono` al considerar que el teléfono solo
pertenecía a los donantes. La operación real del registro y del perfil demuestra
que el dato sí se necesita y que ya existe en la interfaz.

## Opciones

- **(A) Persistir `telefono` en `usuarios`.** Columna opcional compatible con
  PostgreSQL y SQLite, mantiene los formularios actuales y no afecta otras
  tablas.
- **(B) Retirar el teléfono de la interfaz.** Rompe el registro, el perfil y la
  gestión de usuarios ya cableados; requiere más cambios y elimina información
  útil para contactar lectores.
- **(C) Guardarlo solo en una tabla aparte.** Añade una entidad y relaciones
  innecesarias para un dato simple y opcional.

## Decisión

Se elige **(A)**. Se añade `usuarios.telefono` como `varchar(20)` **nullable**
mediante una migración nueva y no destructiva. Se elimina el accesor/mutador
no-op de `Usuario` y se conserva `telefono` en `$fillable`. El teléfono queda
opcional tanto en registro como en perfil, coherente con las reglas de
validación (`nullable|string|max:20`).

## Consecuencias

- Esquema: una columna nullable; los usuarios existentes conservan `NULL`.
- Código: `Usuario` deja de descartar el valor; los controladores y servicios
  que ya enviaban `telefono` empiezan a persistirlo.
- Pruebas: se actualizan el test de alineación de esquema y las pruebas de
  registro, perfil y CRUD de usuarios.
- Documentación: se actualizan el diagrama de BD y el glosario.
- La instalación puede aplicarse con `php artisan migrate`; no exige
  `migrate:fresh`.

## Trazabilidad

- RF: registro de lectores (`/register`), edición de perfil (`/perfil`) y
  gestión de usuarios (`/usuarios`).
- ADR-0001 D2 queda reemplazado únicamente en lo relativo al teléfono de
  usuarios.
