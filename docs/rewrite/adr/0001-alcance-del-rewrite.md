# ADR-0001 · Alcance y decisiones del rewrite

- **Estado:** aprobado (2026-11-29)
- **Fecha:** 2026-11-29
- **Decisores:** dueño del proyecto
- **Contexto:** el código implementa un modelo de préstamo circulante; los
  artefactos vigentes (RF v1.5.4, ER v1.2) describen lectura en sala. Antes de
  migrar hay que fijar qué se conserva como extensión y qué se elimina.

---

## D1 · Soft deletes

**Opciones**
- (a) Eliminar `deleted_at` de todas las tablas para calcar el ER.
- (b) Conservarlos como extensión documentada.

**Decisión:** **(b)**, conservar `deleted_at` en entidades de negocio.
Aprobado por el dueño el 2026-11-29.

**Consecuencias**
- El esquema difiere del ER en una columna por tabla; se declara en la lista
  blanca de F7-T6.
- Se conserva la posibilidad de auditoría y recuperación.
- No se agrega `deleted_at` a pivotes ni a tablas de historia.

---

## D2 · Extensiones operativas

**Opciones**
- (a) Fidelidad estricta: eliminar `barcode`, `telefono`, `imagen_portada`.
- (b) Mantener las tres como extensiones.
- (c) Mantener solo las que el dueño apruebe.

**Decisión:** **(c)**, aprobada por el dueño el 2026-11-29:
- `book_copies.barcode`: **se mantiene** como extensión operativa.
- `users.telefono`: **se elimina** (no está en el modelo).
- `books.imagen_portada`: **se mantiene** como extensión de UI.

**Consecuencias**
- Cada extensión aprobada se agrega a la lista blanca de F7-T6 y a `01`.
- Si se elimina `barcode`, la búsqueda de ejemplares será por obra/ID.

---

## D3 · Naming

**Decisión:** inglés `snake_case` en base de datos y clases; español
solo en UI y mensajes (ver [03 §3](../03-arquitectura-y-convenciones.md#3-política-de-nombres)).
Aprobada por el dueño el 2026-11-29.

> **Estado:** reemplazada por [ADR-0004](0004-idioma-espanol.md) el
> 2026-11-30. Se conserva como registro histórico; no aplicar D3 en código
> nuevo.

**Consecuencias**
- Renames masivos en F1/F2.
- Los informes y la documentación usan el nombre nuevo con el viejo entre
  paréntesis la primera vez.

---

## D4 · Estrategia de datos

**Opciones**
- (a) `migrate:fresh --seed` en desarrollo.
- (b) Backfill completo.
- (c) Híbrido: catálogo sí, circulación no.

**Decisión:** **(a)** en desarrollo, con migraciones reversibles y backfill
documentado para producción. El dueño confirmó el 2026-11-29 que **todos los
datos actuales son descartables**.

**Consecuencias**
- Se pueden usar `migrate:fresh --seed` para validar cada fase.
- F4-T8 y F5-T9 igualmente escriben el mapeo, por si producción los necesita.

---

## D5 · Ubicación en el sidebar

**Decisión (aprobada):**
- **Donaciones** dentro de *Circulación*.
- **Lecturas** reemplaza a *Transacciones* en *Circulación*.
- **Sanciones** (incidencias, sanciones, reglas) dentro de *Circulación*.
- **Reportes** e **Historial** dentro de *Administración*.
- **Infraestructura** desaparece en F7-T1.

**Consecuencias**
- Cambios en `layouts/sidebar.blade.php` en F3-T5, F4-T7, F5-T5, F6-T2.
- Sin cambios de paleta ni de estructura de acordeones.

---

## D6 · Cobertura de permisos

**Decisión (aprobada):**
- `manage_books` cubre obras **y autores**.
- `manage_categories` cubre categorías **y colecciones**.
- `manage_incidents_sanctions` cubre incidencias y sanciones.
- `manage_sanction_rules` cubre el catálogo de reglas.

**Consecuencias**
- La matriz de 19 permisos queda cerrada.
- Si el RF enumera un permiso adicional, se crea un ADR nuevo.

---

## D7 · Roles fijos

**Decisión (aprobada):** no se crean ni eliminan roles; solo se edita su
descripción y se asignan permisos (RF-16).

**Consecuencias**
- `RoleController` pierde `create/store/destroy` (F1-T6).
- `PermissionController` pasa a solo lectura.

---

## D8 · Verificación de correo

**Decisión (aprobada):** se conserva la columna y el flujo de Breeze, pero el
registro no exige verificación para operar (el RF no la pide).

**Consecuencias**
- `email_verified_at` queda en el esquema como columna estándar.
- No se bloquea el login por correo no verificado.

---

## Aprobación

- [x] D1 aprobada
- [x] D2 aprobada
- [x] D3 aprobada
- [x] D4 aprobada
- [x] D5 aprobada
- [x] D6 aprobada
- [x] D7 aprobada
- [x] D8 aprobada

**Firma / comentario del dueño:** aprobado en el hilo de trabajo el
2026-11-29 (D1 conservar soft deletes; D2 barcode + portada sí, teléfono no;
D4 datos descartables).

Estado cambiado a `aprobado`; registrar en
[`07-registro-de-progreso.md`](../07-registro-de-progreso.md).
