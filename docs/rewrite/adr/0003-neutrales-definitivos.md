# ADR-0003 · Neutrales definitivos de la paleta institucional

- **Estado:** aprobado
- **Fecha:** 2026-11-29
- **Decisores:** dueño del proyecto
- **Relacionado:** ADR-0002 (paleta institucional oficial)

---

## Contexto

ADR-0002 fijó el teal, el carbón y el stone, pero los neutrales iniciales
(`sage #A4AD8D`, `parchment #faf6ee`, `stone-soft #DDD5CD`) resultaron
demasiado contrastados o sucios en las pantallas operativas. En la ronda final
de QA del rediseño se ajustaron para mejorar la legibilidad y la jerarquía de
superficies, y se agregó un token para fondos de tabla.

## Decisión

Los valores definitivos de los neutrales son:

| Token | Valor | Uso |
|---|---|---|
| `sage` / `line-strong` | `#d0cfca` | Bordes fuertes, outlines, tablas |
| `parchment` | `#faf7ef` | Tarjetas, navbar, superficies elevadas |
| `stone-soft` | `#faf7ef` | Panel de cuenta y superficies claras |
| `surface-muted` | `#ede9dc` | Fondos de tablas y superficies interactivas |
| `line` / `stone` / `guest-parchment` | `#D9D0C6` | Bordes y stone institucional |
| `paper` | `#f7f5f0` | Fondo de página |
| `input` | `#ffffff` | Superficie de campos |

No cambian:

- `institutional` / `coffee` / `primary` / `muted` = `#295458`.
- `carbon` / `ink` = `#0A0A0A`.
- Estados `success`, `warning`, `danger`, `info`.
- Tipografías Figtree / Playfair Display; sin modo oscuro.

## Consecuencias

1. `tailwind.config.js` incorpora `surface-muted` y actualiza `sage`,
   `parchment`, `stone-soft` y `line-strong`.
2. Quedan prohibidos los neutrales intermedios `#A4AD8D`, `#faf6ee` y `#DDD5CD`
   en código nuevo.
3. `AGENTS.md`, `03 §6`, `08 §3.1` y los prompts se actualizaron.
4. La UI se verificó con 328/328 tests y build de producción.
5. Cualquier ajuste cromático posterior requiere un ADR nuevo.

## Trazabilidad

- ADR-0002 (decisión base).
- [`03 §6`](../03-arquitectura-y-convenciones.md#6-ui-y-sistema-visual-línea-base-institucional).
- [`08`](../08-linea-base-ui.md).
- Rama de UI: `faa05e2`; merge en `develop`: `784c8d2`.
