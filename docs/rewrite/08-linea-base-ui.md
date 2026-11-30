# 08 · Línea base de UI (precondición P0)

> **Estado:** la rama de rediseño **todavía no está cerrada**. No iniciar F1
> hasta que el dueño confirme el merge y esta página pase a `integrada`.
>
> Esta precondición **no cuenta como tarea** de las 56: la ejecuta el dueño (o
> el primer agente, si el dueño lo autoriza) antes de F1.

---

## 1. Qué es y por qué bloquea el rewrite

En paralelo a este plan se está ejecutando un rediseño de la interfaz para
llevar la identidad institucional (papel envejecido, tipografía, marca UDO /
Casa Ramos Sucre) a toda la aplicación. Ese trabajo vive en otra rama y cambia
layouts, sidebar, componentes compartidos y todas las vistas CRUD.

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
| Estado del hilo | `running` (ronda final de QA) |
| Ref para el merge | `{{UI_BASELINE_REF}}` = `t3/d72d54a3` (actualizar al cerrar) |

> Cuando el hilo termine, el dueño confirmará el commit/tag definitivo y
> reemplazará `{{UI_BASELINE_REF}}` aquí y en
> [`06-prompts-para-el-humano.md`](06-prompts-para-el-humano.md). Si el dueño
> mergea la rama a `develop`, el ref efectivo pasa a ser `develop`.

## 3. Qué contiene la rama (inventario verificado)

### 3.1 Tokens semánticos en `tailwind.config.js`

Se deja de escribir hex suelto en las vistas. Los nombres son de uso:

| Token | Valor | Uso |
|---|---|---|
| `paper` | `#f7f5f0` | Fondo de página |
| `parchment` | `#faf6ee` | Tarjetas, navbar, superficies |
| `guest-parchment` | `#f3edd9` | Layouts invitado |
| `ink` | `#373222` | Texto primario |
| `muted` | `#6b634b` | Texto secundario (contraste AA) |
| `coffee` | `#5c3e21` | Enlaces, foco, acentos |
| `primary` | `#4a432e` / hover `#373222` / active `#2c281d` | Botón primario |
| `line` | `#e2dcce` / `strong #d1c9b8` | Bordes |
| `input` | `#fcfbfa` | Superficie de campos |
| `placeholder` | `#a39a83` | Placeholder |
| `success` | `#2d5227` / soft `#e7f0e3` / line `#b8d8b0` | Éxito |
| `warning` | `#78350f` / soft `#fef3c7` / line `#f59e0b` | Advertencia |
| `danger` | `#7f1d1d` / soft `#fde8e8` / line `#f5b5b5` / solid `#dc2626` | Peligro |
| `info` | `#1e40af` / soft `#dbeafe` / line `#93c5fd` | Información |

Tipografías: `font-sans` = Figtree; `font-serif` = Playfair Display.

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

- Layout autenticado y sidebar con marca, foco visible y accesibilidad.
- Layout invitado con lockup y metadatos institucionales.
- Paginación en español (`resources/views/vendor/pagination/*`).
- Favicon institucional multiresolución.
- Variantes WebP de las imágenes institucionales y su documentación.
- `APP_NAME` y locale español por defecto.
- Corrección de tests de búsqueda (urlencode) y foco en WebKit.

## 4. Procedimiento P0

### Paso 1 — Confirmar que el hilo cerró

- [ ] El hilo de UI está `completed` (no `running`).
- [ ] El dueño confirmó el commit/tag final.
- [ ] `git -C <worktree-ui> status` está limpio.

Si el hilo sigue corriendo, **no empezar F1**. Es la única excepción a “un
agente puede empezar cuando quiera”.

### Paso 2 — Mergear a `develop` (dueño)

```bash
git checkout develop
git merge --no-ff t3/d72d54a3 -m "merge: integrar rediseño institucional de UI"
git push origin develop
```

Si el dueño prefiere no mergear todavía, debe entregar un **ref estable**
(rama o tag) en `{{UI_BASELINE_REF}}`.

### Paso 3 — Verificar el marcador en la rama del agente

Un agente comprueba que la línea base está presente con este marcador técnico,
sin depender del nombre de la rama:

```bash
test -f resources/views/components/institutional-brand.blade.php
grep -q "paper:" tailwind.config.js
grep -q "status-badge" resources/views/components/status-badge.blade.php
```

Los tres deben pasar. Si alguno falla, la UI no está integrada.

### Paso 4 — Mergear dentro de la rama de fase

```bash
git fetch origin
git switch rewrite/f1-rbac
git merge --no-ff origin/develop -m "chore(ui): integrar línea base institucional (P0)"
```

Reglas de conflicto:

1. Gana la **UI nueva** en layouts, sidebar, componentes y vistas existentes.
2. Gana el **rewrite** en migraciones, modelos, controladores y rutas.
3. Nunca revertir tokens, componentes ni accesibilidad para “resolver” un
   conflicto.
4. Si el conflicto es estructural (por ejemplo, el sidebar cambió de
   acordeones), **detenerse** y reportar; no improvisar.

### Paso 5 — Verificación mínima

```bash
npm run build
php artisan test --compact
php artisan route:list > /dev/null
```

Si algo falla por la UI y no por la tarea, se reporta como bloqueo de P0.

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

- Usar `bg-paper`, `bg-parchment`, `text-ink`, `text-muted`, `border-line`,
  `text-coffee`, `bg-primary`, `text-success`, `bg-danger-soft`, etc.
- No reintroducir `bg-[#...]` ni `text-gray-*` en vistas nuevas.
- Los estados usan `<x-status-badge>`; no badges ad hoc.
- Las tablas vacías usan `<x-empty-state>`.
- Los encabezados usan `<x-page-header>`.
- La paginación es la del vendor en español; no crear otra.

## 6. Qué actualizar cuando la UI cierre

Cuando el dueño avise que el rediseño terminó:

- [ ] Reemplazar `{{UI_BASELINE_REF}}` por el commit/tag/`develop`.
- [ ] Cambiar el estado de esta página a **integrada**.
- [ ] Actualizar [`03 §6`](03-arquitectura-y-convenciones.md#6-ui-y-sistema-visual-línea-base-institucional)
      para que la paleta se describa como tokens (no como hex inline).
- [ ] Revisar las vistas de los módulos existentes que el rewrite toca
      (catálogo, usuarios, roles, permisos) para no duplicar componentes.
- [ ] Agregar a cada tarea de vista nueva (F3-T5, F4-T7, F5-T5, F5-T6, F5-T7,
      F6-T2, F6-T3, F6-T4, F6-T5) el componente concreto a reutilizar.
- [ ] Añadir una verificación Playwright visual (sin snapshots frágiles:
      presencia de `page-header`, `panel`, tokens y jerarquía de títulos).
- [ ] Registrar la decisión en [`07`](07-registro-de-progreso.md).

## 7. Riesgos

| Riesgo | Mitigación |
|---|---|
| El hilo cambia la rama después del merge | Esperar a `completed`; usar tag/commit final |
| Conflictos masivos en vistas | Mergear P0 primero, antes de cualquier tarea de UI |
| Se pierde el rediseño al resolver conflictos | Regla “gana UI en vistas, gana rewrite en dominio” |
| Nuevos módulos con hex sueltos | Contrato §5 + revisión del gate |
| El dueño mergea a `develop` y el agente no actualiza | Paso 3/4 obligatorio en el prompt |
