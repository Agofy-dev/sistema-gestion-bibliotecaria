# P0 · Cierre del rediseño de UI y reconciliación documental

- **Fecha:** 2026-11-29
- **Agente:** opencode (DeepSeek V4.1 Flash)
- **Rama:** `t3/c03391f7`
- **Commit:** `docs(rewrite): reconciliar paleta oficial y P0` (este informe va en él)
- **Tipo:** documentación (no toca código)

> **Actualización:** la integración final se completó en
> [`P0-integracion-ui.md`](P0-integracion-ui.md) (`faa05e2` → `784c8d2`). Este
> documento describe el cierre inicial en `4100c93`.

## 1. Estado final del hilo de UI

| Campo | Valor |
|---|---|
| Hilo | `df596729-e8a2-4f64-b95f-a21fb6e10284` |
| Estado | `completed` |
| Rama | `t3/d72d54a3` |
| HEAD | `4100c933d4fadc8d5977d3cc5667f4de7d024633` |
| Worktree | limpio |
| Tests | 328/328, 859 aserciones |
| Servidor local | `http://127.0.0.1:8000` |

El rediseño aplicó la **paleta oficial** del dueño, breadcrumbs globales y
correcciones de accesibilidad. Aún no está mergeado a `develop`: P0 sigue
pendiente de merge.

## 2. Qué cambió en la UI (verificado)

1. **Paleta oficial**: `#295458` (teal), `#A4AD8D` (sage), `#0A0A0A` (carbon),
   `#D9D0C6` (stone) y `#DDD5CD` (stone-soft); superficies de papel
   `#f7f5f0` / `#faf6ee` e inputs blancos.
2. **Tokens semánticos**: `institutional`, `sage`, `carbon`, `stone`,
   `stone-soft` + aliases (`paper`, `parchment`, `guest-parchment`, `ink`,
   `muted`, `coffee`, `primary`, `line`, `line-strong`, `input`, `placeholder`).
3. **Sidebar de 4 acordeones** (Circulación, Acervo y Catálogo, Infraestructura,
   Administración); Inicio y Perfil son enlaces directos.
4. **Breadcrumbs globales** en la topbar de escritorio, resueltos por
   `AppLayout::breadcrumbs()` con `PAGE_TITLES` y `BREADCRUMB_MODULES`.
5. **Títulos de página** centralizados en `AppLayout::PAGE_TITLES`.
6. Componentes nuevos: `institutional-brand`, `page-header`, `panel`,
   `status-badge`, `empty-state`, `action-link`.
7. Paginación en español, favicon, WebP, locale es, foco WebKit y tests de
   búsqueda corregidos.

## 3. Documentos actualizados

| Documento | Cambio |
|---|---|
| `README.md` | P0 cerrada, regla de paleta oficial, protocolo y catálogo |
| `00-contexto-y-fuentes.md` | P0 cerrada, alcance del rediseño |
| `02-brecha-clases-casos-de-uso-rbac.md` | Sistema visual institucional |
| `03-arquitectura-y-convenciones.md` | §6 reescrita: paleta, tokens, 4 acordeones, breadcrumbs y títulos |
| `04-plan-de-fases.md` | P0 con HEAD `4100c93`; G-UI actualizado |
| `05-tareas/README.md` | Precondición P0 con el marcador nuevo |
| `05-tareas/fase-3/4/5/6` | Paleta institucional + registro de rutas en breadcrumbs |
| `06-prompts-para-el-humano.md` | Ref `4100c93`, marcador, paleta y breadcrumbs |
| `07-registro-de-progreso.md` | P0 resuelta en rama, deuda y bitácora |
| `08-linea-base-ui.md` | Estado cerrado, inventario final, procedimiento y contrato §5.1 |
| `adr/0002-paleta-institucional-oficial.md` | Nuevo ADR con la paleta oficial |

## 4. Decisiones

- **ADR-0002** formaliza la paleta oficial y prohíbe los tonos sepia previos.
- P0 se mantiene como **precondición**, no como tarea de las 56.
- El ref de merge queda en `4100c93` hasta que el dueño lo integre a `develop`.
- Los módulos nuevos registran sus rutas en `PAGE_TITLES` y
  `BREADCRUMB_MODULES`; las rutas sin prefijo (`my-status`) llevan caso
  explícito.

## 5. Verificación

| Comprobación | Resultado |
|---|---|
| Hilo `completed` y worktree limpio | OK |
| Enlaces relativos | 0 roto |
| Anclas internas | 0 rota |
| Tareas del tablero | 56, sin duplicados |
| Referencias a la paleta oficial | 31 |
| `git status` | limpio tras el commit |
| `php -l` / `migrate` / `test` | no aplica: solo documentación |

## 6. Pendiente

- [ ] Merge de P0 (`4100c93`) a `develop` y a la rama de fase.
- [ ] `npm run build` + `php artisan test` en el checkout integrado.
- [ ] Playwright visual: topbar con miga, 4 acordeones, paleta oficial, sin hex
      sueltos.
- [ ] Cambiar `08` a “integrada” y anotar el SHA del merge.
- [ ] Empezar F0-T1.

## 7. Próximo paso

Ejecutar el merge de P0 y luego **F0-T1** (tag `legacy-lending`, snapshot de
esquema, suite base).
