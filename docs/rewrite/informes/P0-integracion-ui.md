# P0 · Integración del rediseño de UI en `develop`

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `t3/c03391f7`
- **Merge:** `784c8d2104e4ea4bbdf5c85d14972157e4833419`
- **Tipo:** integración de UI + documentación (no toca el dominio)

## 1. Qué se integró

La rama `t3/d72d54a3` cerró en `faa05e2` con 5 commits posteriores al cierre
inicial (`4100c93`):

| Commit | Cambio |
|---|---|
| `525f6ce` | `#faf7ef` en superficies claras |
| `531f973` | sage `#d0cfca` |
| `de136dc` | fondos stone → `#ede9dc` (`surface-muted`) |
| `6bf5bc0` | logotipo institucional circular en dashboard |
| `faa05e2` | logotipo real en el lockup compacto |

Paleta final:

- teal `#295458`, carbon `#0A0A0A`, stone `#D9D0C6`;
- sage `#d0cfca`, parchment `#faf7ef`, stone-soft `#faf7ef`;
- surface-muted `#ede9dc`, paper `#f7f5f0`, input `#ffffff`.

## 2. Merge

1. `develop` (`2a4b7e5`) se integró primero en la rama del rewrite.
2. Se mergeó `t3/d72d54a3` (`faa05e2`) con `--no-ff`.
3. Único conflicto: `.env.example`.
   - `APP_NAME` → `Biblioteca Literaria Casa Ramos Sucre` (coincide con
     `config/app.php` y el lockup).
   - `APP_FAKER_LOCALE` → `es_VE` (contexto venezolano).
4. `develop` avanzó por fast-forward a `784c8d2`.

## 3. Verificación

| Comprobación | Resultado |
|---|---|
| `php artisan test --compact` | 328/328, 859 aserciones, 1 risky |
| `npm run build` | OK (Vite 8, 56 módulos) |
| Worktree de UI | limpio |
| Merge en `develop` | `784c8d2` |
| Documentación | enlaces/anclas verificados tras la actualización |

## 4. Documentación actualizada

- `03 §6`: neutrales definitivos y `surface-muted`.
- `08`: HEAD `faa05e2`, merge `784c8d2`, tokens finales, estado **integrada**.
- `04`: P0 y G-UI cerrados salvo Playwright visual.
- `05-tareas/README`: precondición P0 marcada.
- `06`: ref `faa05e2` y marcador con `surface-muted`.
- `07`: P0 integrada, D10.
- `00`, `README`: estado de P0.
- `adr/0003-neutrales-definitivos.md`: decisión de los neutrales finales.
- `adr/0002`: nota de actualización hacia 0003.

## 5. Pendiente

- [ ] Playwright visual final sobre los neutrales definitivos (topbar con miga,
      4 acordeones, sin hex sueltos).
- [ ] Empezar F0-T1.

## 6. Siguiente paso

`F0-T1` · Sellar línea base: tag `legacy-lending`, snapshot de esquema y suite
base registrada.
