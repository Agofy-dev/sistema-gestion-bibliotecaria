# 08 · Línea base de UI (precondición P0)

> **Estado:** la rama de rediseño **está cerrada** (`completed`, limpia,
> 328/328 tests). Falta el merge a `develop` y a las ramas de fase.
>
> Esta precondición **no cuenta como tarea** de las 56: la ejecuta el dueño (o
> el primer agente, si el dueño lo autoriza) antes de F1.

---

## 1. Qué es y por qué bloquea el rewrite

Se ejecutó un rediseño de la interfaz para llevar la identidad institucional
(paleta oficial, tipografía, marca UDO / Casa Ramos Sucre, breadcrumbs y
componentes compartidos) a toda la aplicación. Ese trabajo vive en otra rama y
cambia layouts, sidebar, componentes compartidos y todas las vistas CRUD.

Si el rewrite empieza antes de integrarlo:

- los nuevos módulos (lecturas, inspecciones, donaciones, sanciones, reportes)
  nacerían con el diseño viejo y habría que rehacerlos;
- los cambios en `layouts/sidebar`, `navigation` y los componentes compartidos
  chocarían con el rediseño;
- la paleta y los tokens quedarían duplicados.

Por eso **P0 se ejecuta antes de F1**.

## 2. Origen

| Campo | Valor |
|---|---|
| Hilo | [look at the images at disenios para el proyecto an...](t3-thread://v2/2e3154fa-ed8a-4b28-b4be-32787dd04328/df596729-e8a2-4f64-b95f-a21fb6e10284) |
| Rama | `t3/d72d54a3` |
| Worktree | `/Users/alpha/.t3/worktrees/sistema-gestion-bibliotecaria/t3-d72d54a3-2b6426043dd324d7` |
| Estado del hilo | `completed` |
| HEAD estable | `faa05e2bbc6eb90f5d571f58d4a3c315c5ccdfe8` (`faa05e2`) |
| Merge en `develop` | `784c8d2104e4ea4bbdf5c85d14972157e4833419` (`784c8d2`) |
| Worktree | limpio |
| Tests | 328/328, 859 aserciones |
| Ref para el merge | `faa05e2` (o la rama `t3/d72d54a3`) |

> La rama está mergeada en `develop` mediante `784c8d2`. El ref `4100c93`
> corresponde al cierre inicial; los 5 commits posteriores ajustaron los
> neutrales (`sage #d0cfca`, `parchment/stone-soft #faf7ef`, `surface-muted
> #ede9dc`) y el logotipo compacto.

## 3. Qué contiene la rama (inventario verificado)

### 3.1 Tokens semánticos en `tailwind.config.js`

Se deja de escribir hex suelto en las vistas. Los nombres son de uso:

| Token | Valor | Uso |
|---|---|---|
| `institutional` | `#295458` | Teal institucional (alias de `coffee` y `primary`) |
| `sage` | `#d0cfca` | Bordes fuertes, outlines y tablas |
| `carbon` | `#0A0A0A` | Texto y titulares (alias de `ink`) |
| `stone` | `#D9D0C6` | Superficies y bordes (alias de `line` y `guest-parchment`) |
| `surface-muted` | `#ede9dc` | Fondos de tablas y superficies interactivas |
| `stone-soft` | `#faf7ef` | Panel de cuenta y superficies claras |
| `paper` | `#f7f5f0` | Fondo de página |
| `parchment` | `#faf7ef` | Tarjetas, navbar, superficies |
| `guest-parchment` | `#D9D0C6` | Layouts invitado (stone) |
| `ink` | `#0A0A0A` | Texto primario |
| `muted` | `#295458` | Texto secundario y metadatos |
| `coffee` | `#295458` | Enlaces, foco y acentos |
| `primary` | `#295458` / hover `#0A0A0A` / active `#0A0A0A` | Botón primario |
| `line` | `#D9D0C6` / strong `#d0cfca` | Bordes |
| `input` | `#ffffff` | Superficie de campos |
| `placeholder` | `#295458` | Placeholder |
| `success` | `#2d5227` / soft `#e7f0e3` / line `#b8d8b0` | Éxito |
| `warning` | `#78350f` / soft `#fef3c7` / line `#f59e0b` | Advertencia |
| `danger` | `#7f1d1d` / soft `#fde8e8` / line `#f5b5b5` / solid `#dc2626` | Peligro |
| `info` | `#1e40af` / soft `#dbeafe` / line `#93c5fd` | Información |

La paleta oficial es **teal / sage / carbon / stone**; las superficies de papel
(`paper`, `parchment`) se conservan para legibilidad operativa. Los alias
mantienen estables las clases Blade existentes.

Tipografías: `font-sans` = Figtree; `font-serif` = Playfair Display. Sin modo
oscuro.

### 3.2 Componentes compartidos nuevos

| Componente | Uso |
|---|---|
| `<x-institutional-brand>` | Lockup UDO + Casa Ramos Sucre; prop `compact` para sidebar |
| `<x-page-header>` | Título, subtítulo y acciones de una pantalla |
| `<x-panel>` | Superficie/tarjeta institucional |
| `<x-status-badge>` | Badge de estado con tonos semánticos |
| `<x-empty-state>` | Estado vacío con icono y acción |
| `<x-action-link>` | Acción compacta de tabla (ver/editar/eliminar) |

Además se tokenizaron `alert`, `text-input`, `input-label`, `input-error`,
`primary-button`, `secondary-button`, `danger-button`, `modal`, `dropdown`,
`dropdown-link`, `nav-link`, `responsive-nav-link`, `auth-session-status`.

### 3.3 Otros cambios integrados

- **Paleta oficial aplicada**: `#295458`, `#d0cfca`, `#0A0A0A`, `#D9D0C6`,
  `#ede9dc` y `#faf7ef`, con alias semánticos estables.
- Sidebar de **4 acordeones** (Circulación, Acervo y Catálogo, Infraestructura,
  Administración); Inicio y Perfil son enlaces directos.
- **Breadcrumbs globales** en la topbar de escritorio
  (`Inicio › Sección › Módulo`), resueltos por `AppLayout` y renderizados en
  `navigation.blade.php`; ocultos en móvil.
- **Títulos de página centralizados** en `AppLayout::PAGE_TITLES` y secciones en
  `AppLayout::BREADCRUMB_MODULES`.
- `x-page-header` con `eyebrow`, `description`, slot `actions` y slot
  `breadcrumb` opcional (sin duplicar la miga global).
- Layout autenticado y sidebar con marca, foco visible y accesibilidad.
- Layout invitado con lockup y metadatos institucionales.
- Paginación en español (`resources/views/vendor/pagination/*`).
- Favicon institucional multiresolución.
- Variantes WebP de las imágenes institucionales y su documentación.
- `APP_NAME` y locale español por defecto.
- Corrección de tests de búsqueda (urlencode) y foco en WebKit.
- `AGENTS.md` actualizado con la paleta oficial y la estructura del sidebar.

## 4. Procedimiento P0

### Paso 1 — Confirmar el cierre (hecho)

- [x] El hilo de UI está `completed`.
- [x] HEAD estable: `faa05e2bbc6eb90f5d571f58d4a3c315c5ccdfe8`.
- [x] Merge en `develop`: `784c8d2104e4ea4bbdf5c85d14972157e4833419`.
- [x] `git -C <worktree-ui> status` limpio.
- [x] 328/328 tests, 859 aserciones.
- [x] `AGENTS.md` actualizado con la paleta oficial y el sidebar de 4
      acordeones.

### Paso 2 — Mergear a `develop` (dueño)

```bash
git checkout develop
git merge --no-ff faa05e2 -m "merge: integrar rediseño institucional de UI"
git push origin develop
```

También es válido `git merge --no-ff t3/d72d54a3`. El merge ya se hizo en este
repo con `784c8d2`; si trabajas desde `develop`, el ref efectivo es `develop`.

### Paso 3 — Verificar el marcador en la rama del agente

Un agente comprueba que la línea base está presente con este marcador técnico,
sin depender del nombre de la rama:

```bash
test -f resources/views/components/institutional-brand.blade.php
grep -q "institutional:" tailwind.config.js
grep -q "surface-muted" tailwind.config.js
grep -q "stone-soft" tailwind.config.js
grep -q "status-badge" resources/views/components/status-badge.blade.php
grep -q "BREADCRUMB_MODULES" app/View/Components/AppLayout.php
```

Los cinco deben pasar. Si alguno falla, la UI no está integrada.

### Paso 4 — Mergear dentro de la rama de fase

```bash
git fetch origin
git switch rewrite/f1-rbac
git merge --no-ff faa05e2 -m "chore(ui): integrar línea base institucional (P0)"
```

Reglas de conflicto:

1. Gana la **UI nueva** en layouts, sidebar, componentes y vistas existentes.
2. Gana el **rewrite** en migraciones, modelos, controladores y rutas.
3. Nunca revertir tokens, componentes, breadcrumbs ni accesibilidad para
   “resolver” un conflicto.
4. El sidebar tiene **4 acordeones** (no 5). Si un conflicto intenta reintroducir
   “Principal”, se resuelve a favor de la UI nueva.
5. Si el conflicto es estructural (por ejemplo, el sidebar cambió de
   acordeones), **detenerse** y reportar; no improvisar.

### Paso 5 — Verificación mínima

```bash
npm run build
php artisan test --compact
php artisan route:list > /dev/null
```

Smoke manual: `dashboard`, `books.index` y `login` deben renderizar con la
paleta oficial y la miga de pan en la topbar. Si algo falla por la UI y no por
la tarea, se reporta como bloqueo de P0.

## 5. Contrato de UI para los módulos nuevos

Toda vista nueva de F3–F6 usa el sistema de la rama de UI. No se aceptan hex
sueltos, grises de Breeze ni tablas sin tokens.

| Módulo nuevo | Componentes obligatorios |
|---|---|
| Donaciones (F3-T5) | `page-header`, `panel`, `status-badge`, `empty-state`, `action-link` |
| Lecturas e inspecciones (F4-T7) | `page-header`, `panel`, `status-badge`, `empty-state`; timeline con tokens |
| Incidencias (F5-T5) | `page-header`, `panel`, `status-badge`, `empty-state` |
| Reglas de sanción (F5-T6) | `page-header`, `panel`, `status-badge`; matriz de permisos con checkboxes tokenizados |
| Sanciones (F5-T7) | `page-header`, `panel`, `status-badge`, `empty-state` |
| Reportes (F6-T2) | `page-header`, `panel`; formulario con `text-input`, `input-label`, `primary-button` |
| Historial (F6-T3) | `page-header`, `panel`, `status-badge`, `empty-state` |
| Estado del lector (F6-T4) | `page-header`, `panel`, `status-badge` |
| Catálogo del lector (F6-T5) | `page-header`, `panel`, `empty-state`, `action-link` |

Reglas:

- Usar `bg-paper`, `bg-parchment`, `bg-surface-muted`, `bg-stone-soft`,
  `text-ink`, `text-muted`, `border-line`, `border-line-strong`, `text-coffee`,
  `bg-primary`, `text-success`, `bg-danger-soft`, etc.
- **La paleta es teal/sage/carbon/stone**: `coffee` y `primary` ya **no** son
  marrones; son el teal `#295458`. No asumir la paleta sepia anterior.
- No reintroducir `bg-[#...]` ni `text-gray-*` en vistas nuevas.
- Los estados usan `<x-status-badge>`; no badges ad hoc.
- Las tablas vacías usan `<x-empty-state>`.
- Los encabezados usan `<x-page-header>` con `eyebrow`, `title`, `description`
  y slot `actions`.
- La paginación es la del vendor en español; no crear otra.

### 5.1 Títulos y breadcrumbs (obligatorio para rutas nuevas)

El shell resuelve el título del documento y la miga de pan en un único punto:

- `AppLayout::PAGE_TITLES` → `nombre.de.ruta => 'Título visible'`.
- `AppLayout::BREADCRUMB_MODULES` → `'prefijo.' => ['section', 'index', 'label']`.
- `navigation.blade.php` renderiza `Inicio › Sección › Módulo` en la topbar de
  escritorio; en móvil no se muestra.
- `page-header` puede recibir un slot `breadcrumb` para una miga local, pero
  **no se duplica** la global.

Toda ruta nueva de F3–F6 debe:

1. agregar sus entradas a `PAGE_TITLES`;
2. agregar su prefijo a `BREADCRUMB_MODULES` (sección, ruta índice y etiqueta);
3. si la ruta no encaja en un prefijo (p. ej. `my-status`), agregar un caso
   explícito en `AppLayout::breadcrumbs()`;
4. verificar que el `h1` de `page-header` coincide con `PAGE_TITLES`.

Ejemplo para lecturas:

```php
// PAGE_TITLES
'readings.index' => 'Lecturas en sala',
'readings.create' => 'Registrar lectura',
'readings.show' => 'Detalle de la lectura',

// BREADCRUMB_MODULES
'readings.' => ['section' => 'Circulación', 'index' => 'readings.index', 'label' => 'Lecturas'],
```

## 6. Qué actualizar cuando la UI cierre

El rediseño ya cerró. Estado de la reconciliación:

- [x] `{{UI_BASELINE_REF}}` actualizado a `faa05e2`.
- [x] Estado de esta página: **integrada** (`784c8d2`).
- [x] `03 §6` actualizado a la paleta oficial (teal/sage/carbon/stone), sidebar
      de 4 acordeones y breadcrumbs.
- [x] Contrato de UI por módulo nuevo (F3–F6) actualizado.
- [x] `AGENTS.md` de la rama de UI refleja la paleta y el sidebar nuevos.
- [x] **Merge de P0** a `develop` y a la rama de fase (`784c8d2`).
- [x] `npm run build` OK y `php artisan test` 328/328, 859 aserciones.
- [x] Playwright visual final (topbar con miga, 4 acordeones, paleta oficial,
      sin hex sueltos) sobre los neutrales definitivos: **361/361** comprobaciones
      el 2026-11-30, 0 fallos; capturas en
      [`informes/capturas-p0/`](informes/capturas-p0/).
- [ ] Revisar las capturas finales con el dueño (capturas versionadas; el
      barrido automatizado ya está verde).

> `AGENTS.md` ya está integrado; no reintroducir la paleta anterior.

## 7. Riesgos

| Riesgo | Mitigación |
|---|---|
| Conflictos masivos en vistas | Mergear P0 primero, antes de cualquier tarea de UI |
| Se pierde el rediseño al resolver conflictos | Regla “gana UI en vistas, gana rewrite en dominio” |
| Nuevos módulos con hex sueltos o paleta sepia | Contrato §5 + revisión del gate |
| Rutas nuevas sin breadcrumb/título | Registrar en `PAGE_TITLES` y `BREADCRUMB_MODULES` (§5.1) |
| El dueño mergea a `develop` y el agente no actualiza | Paso 3/4 obligatorio en el prompt |
