# E2E de casos de uso — verificación del rewrite

- **Fecha:** 2026-11-30
- **Rama:** `verify/e2e-casos-de-uso` (creada desde `rewrite/f7-cierre`, tag `rewrite-v1`)
- **Suite:** [`e2e/casos-de-uso.spec.ts`](../../../e2e/casos-de-uso.spec.ts)
- **Resultado:** **26/26 tests E2E en SQLite y 26/26 en PostgreSQL 17.12**

## 1. Qué se verificó

La suite recorre la UI real, no solo HTTP: navegador Chromium, formularios,
sesiones de los tres roles, descargas y confirmaciones nativas. Cada prueba se
apoya en el corpus [`02`](../02-brecha-clases-casos-de-uso-rbac.md) y en
[`normativa/RF.md`](../normativa/RF.md).

### Cobertura de casos de uso

| CU | Evidencia E2E | Resultado |
|---|---|---|
| CU-01 | Registro público; rol Lector; sin menú de administración | ✅ |
| CU-02 | Login del Director; panel y sidebar completo | ✅ |
| CU-03 | Logout del Lector | ✅ |
| CU-04 | Lector consulta catálogo y ficha de obra | ✅ |
| CU-05 | Disponibilidad por ejemplar en la ficha | ✅ |
| CU-06 | Landing institucional pública | ✅ |
| CU-07 | `/my-status` del Lector y ficha del personal | ✅ |
| CU-08 | Bibliotecario registra lectura; Director registra restringida | ✅ |
| CU-09 | Finalización con inspección obligatoria | ✅ |
| CU-10 | Inspección y corrección única (`CON_DAÑOS`) | ✅ |
| CU-11 | Alta y edición de obra con autor/categoría/colección | ✅ |
| CU-12 | Alta de ejemplar, barcode, estado operativo y restricción | ✅ |
| CU-13 | Alta de autor, categoría y colección | ✅ |
| CU-14 | Donante → donación → decisión del Director → ejemplar vinculado | ✅ |
| CU-15 | Alta de Bibliotecario, edición y baja lógica de una cuenta temporal | ✅ |
| CU-16 | Edición de descripción de rol | ✅ |
| CU-17 | Catálogo fijo de 19 permisos, paginado | ✅ |
| CU-18 | 4 tipos de reporte × PDF/Excel (8 descargas) | ✅ |
| CU-19 | Historial y exportación Excel | ✅ |
| CU-20 | Incidencia → sanción → restricción → levantamiento | ✅ |
| CU-21 | Regla de sanción con suspensión temporal y permiso restringido | ✅ |
| CU-A01 | Ejemplar desaparece de disponibles durante la lectura y vuelve al finalizar | ✅ |

### Reglas de negocio ejercitadas de punta a punta

| RN | Evidencia E2E |
|---|---|
| RN-01 | `/loans`, `/reservations`, `/transactions`, `/fines`, `/locations`, `/book-cases` → 404; sin “préstamo/reserva/multa” en el sidebar |
| RN-02 | Segundo intento de lectura del mismo Lector → error de validación |
| RN-04 | No hay finalización sin inspección; el formulario exige resultado |
| RN-06 | Bibliotecario recibe 403 al registrar un ejemplar restringido; el Director sí puede |
| RN-10 | Bibliotecario no accede a incidencias/sanciones/reglas; Director sí |
| RN-11 | Incidencia sin sanción no crea sanción; segunda incidencia se cierra `SIN_SANCION` |
| RN-12 | Matriz de 403/200 por rol en 8 módulos |
| RN-03/05/07/08/09/13 | Cubiertas por la suite PHP ([`cobertura-rn.md`](cobertura-rn.md)); la E2E valida sus flujos visibles |

## 2. Matriz de actores (RN-12)

| Ruta | Lector | Bibliotecario | Director |
|---|---|---|---|
| `/users`, `/roles`, `/permissions` | 403 | 403 | 200 |
| `/book-copies`, `/donations` | 403 | 200 | 200 |
| `/readings` | 403 | 200 | 200 |
| `/incidents`, `/sanction-rules`, `/sanctions` | 403 | 403 | 200 |
| `/reports`, `/history` | 403 | 403 | 200 |
| `/catalog`, `/my-status` | 200 | 200 | 200 |

## 3. Capacidades que el código legado no tenía

La E2E confirma que el corpus `docs/rewrite` sirvió para implementar y alinear
las capacidades que el sistema anterior no tenía:

1. **Donaciones reales** (`donors` + `donations`), con tipo, moneda, decisión
   del Director y vínculo del ejemplar (`CU-14`).
2. **Lectura en sala** (`readings`) con un lector y un ejemplar, sin préstamo
   (`CU-08`, RN-01/02/03).
3. **Inspección obligatoria** y corrección única (`inspections`, `CU-09/10`).
4. **Incidencias separadas de sanciones** (`incidents`, `CU-20`, RN-11).
5. **Reglas de sanción y sanciones con instantánea** (`sanction_rules`,
   `sanctions`, `CU-20/21`, RN-10).
6. **Restricciones efectivas en autorización** (`v_active_restrictions`): el
   Lector sancionado queda bloqueado en la UI y recupera el permiso al levantar
   la sanción.
7. **Estado del lector** (`CU-07`) con cuenta, sanciones, restricciones y
   lecturas.
8. **Reportes PDF/Excel** de los 4 tipos y **historial exportable**
   (`CU-18/19`).
9. **RBAC de 19 permisos** y jerarquía Director → Bibliotecario → Lector
   (`RN-12`).
10. **Disponibilidad derivada** de `v_book_copy_status` en PostgreSQL: la
    lectura activa oculta el ejemplar y una inspección `CON_DAÑOS` lo deja no
    disponible, sin columnas almacenadas.
11. **Retiro del legado**: no existen rutas ni menús de préstamos, reservas,
    multas, ubicaciones o estantes.

## 4. Ejecución

### SQLite (entorno local)

```bash
cd e2e
pw test casos-de-uso.spec.ts
```

Resultado: **26 passed (19,7 s)**.

### PostgreSQL 17.12

Se levantó un segundo `php artisan serve` en `:8001` con las variables
`DB_CONNECTION=pgsql` apuntando a `ramo_sucre` (instancia del tailnet), y se
ejecutó:

```bash
E2E_BASE_URL=http://127.0.0.1:8001 pw test casos-de-uso.spec.ts
```

Resultado: **26 passed (1,7 min)**. Esta corrida usa las vistas
`v_book_copy_status` y `v_active_restrictions` reales.

> La suite resetea la base (`migrate:fresh --seed`) y crea usuarios E2E. **No
> debe ejecutarse contra una base con datos reales.**

## 5. Hallazgos

### Funcionales

Ninguno. Los 26 escenarios pasan en ambos motores; no hubo respuestas 500,
errores JS ni descargas corruptas.

### Observaciones no bloqueantes

1. **Etiqueta de rol con paréntesis vacío:** `users/create` muestra
   `bibliotecario ()` porque la vista aún usa `$role->key`, columna eliminada
   en F1. No impide operar, pero conviene limpiar la vista.
2. **Alias de nombres en formularios de usuario:** los formularios usan
   `name`, `second_name`, `last_name`, `second_last_name` y `cedula`; los
   accessors los mapean a las columnas del diccionario. Es deuda cosmética de
   F1, no de esquema.
3. **Clasificación de ejemplar restringido:** el Bibliotecario puede marcar
   `is_restricted` al crear un ejemplar; las reglas solo reservan al Director
   la **operación** del ejemplar. Si la institución quiere reservar también la
   clasificación, requiere una decisión de negocio.
4. **Cobertura E2E vs. suite PHP:** la E2E demuestra los flujos; las 13 RN y
   las garantías de base siguen cubiertas por la suite PHP/PostgreSQL.

## 6. Evidencia

- Resultado JSON: [`e2e-resultados.json`](e2e-resultados.json)
- Capturas:
  [`capturas-e2e/director-dashboard.png`](capturas-e2e/director-dashboard.png),
  [`capturas-e2e/director-reportes.png`](capturas-e2e/director-reportes.png),
  [`capturas-e2e/director-sancion.png`](capturas-e2e/director-sancion.png),
  [`capturas-e2e/bibliotecario-lectura-inspeccion.png`](capturas-e2e/bibliotecario-lectura-inspeccion.png),
  [`capturas-e2e/lector-catalogo.png`](capturas-e2e/lector-catalogo.png),
  [`capturas-e2e/lector-estado.png`](capturas-e2e/lector-estado.png)

## 7. Conclusión

**El rewrite quedó alineado y operable.** Los 21 CU + CU-A01 funcionan en la UI
real, la jerarquía de actores se respeta, las reglas críticas se cumplen y las
capacidades que el código legado no tenía están implementadas y verificadas.
Las observaciones son cosméticas o requieren una decisión institucional; no
bloquean el cierre.
