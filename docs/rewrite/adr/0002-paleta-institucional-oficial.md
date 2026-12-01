# ADR-0002 · Paleta institucional oficial

> **Actualización:** los neutrales de esta decisión fueron ajustados por
> [ADR-0003](0003-neutrales-definitivos.md) (`sage #d0cfca`,
> `parchment/stone-soft #faf7ef`, `surface-muted #ede9dc`). El teal, carbón,
> stone y los estados se mantienen.

- **Estado:** aprobado
- **Fecha:** 2026-11-29
- **Decisores:** dueño del proyecto
- **Contexto:** la identidad visual original usaba una paleta sepia
  (`#4a432e`, `#5c3e21`, `#373222`, `#e2dcce`). Durante el cierre del rediseño
  de UI, el dueño aprobó una paleta institucional oficial de cuatro colores y
  pidió aplicarla a toda la aplicación. El rediseño ya la implementó en la rama
  `t3/d72d54a3` (HEAD `4100c93`).

---

## Decisión

La paleta canónica del sistema es:

| Rol | Hex | Token |
|---|---|---|
| Deep teal institucional | `#295458` | `institutional` / `coffee` / `primary` / `muted` |
| Sage | `#A4AD8D` | `sage` / `line-strong` |
| Carbon | `#0A0A0A` | `carbon` / `ink` |
| Warm stone | `#D9D0C6` | `stone` / `line` / `guest-parchment` |
| Stone aclarado | `#DDD5CD` | `stone-soft` |

Se conservan como superficies neutrales de lectura:

- `paper` `#f7f5f0` (fondo de página),
- `parchment` `#faf6ee` (tarjetas/navbar),
- `input` `#ffffff`.

Los estados mantienen sus colores semánticos (`success`, `warning`, `danger`,
`info`). Sin modo oscuro.

## Consecuencias

1. `tailwind.config.js` define los tokens oficiales y los aliases heredados;
   las vistas **no** escriben hex.
2. La paleta sepia anterior queda prohibida en código nuevo
   (`#4a432e`, `#5c3e21`, `#373222`, `#e2dcce`, `#f3edd9`).
3. `AGENTS.md` de la rama de UI ya refleja esta paleta y el sidebar de 4
   acordeones; tras el merge es la referencia del proyecto.
4. `03 §6` y `08 §3.1` se actualizaron para describir tokens, no valores
   sepia.
5. Los módulos nuevos de F3–F6 nacen con esta paleta.
6. Cualquier extensión cromática futura requiere otro ADR.

## Trazabilidad

- P0 / G-UI ([`08`](../08-linea-base-ui.md)).
- [`03 §6`](../03-arquitectura-y-convenciones.md#6-ui-y-sistema-visual-línea-base-institucional).
- RF/RNF no fijan colores; es una decisión institucional del dueño.
