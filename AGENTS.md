# Project Context: Library Management System — Casa Ramos Sucre

## Overview
A **Library Management, Catalog, Reading Room and Sanctions System** for the
**Casa Ramos Sucre Literary Library** (Calle Sucre Nº 29, Cumaná — birthplace of
Venezuelan writer José Antonio Ramos Sucre, institutionally linked to the
Universidad de Oriente, UDO).
UI is 100% in Spanish (`lang/es/`, `App::setLocale('es')`). Venezuelan context:
ID card fields (format `V-xxxxxxxx`) and mobile phone numbers `04xx`.
The code domain follows [ADR-0004](docs/rewrite/adr/0004-idioma-espanol.md):
**Spanish identifiers for the domain, English only for framework/libraries**.

## Tech Stack
- **Backend:** PHP ^8.3, Laravel Framework ^13.7 (server-rendered Blade MVC monolith; NO REST API, NO SPA).
- **Database:** PostgreSQL (development); SQLite in-memory for tests (`phpunit.xml`).
- **Frontend:** Blade Templates + components, Tailwind CSS **v3** (^3.1) with `@tailwindcss/forms`, Vite 8, Alpine.js 3.
  - ⚠️ `@tailwindcss/vite` v4 appears installed but is **NOT used**: the project compiles via PostCSS using `@tailwind base/components/utilities` directives. Do not migrate to v4 or change the build pipeline without asking first.
- **Authentication:** Laravel Breeze (Blade stack), database sessions, bcrypt 12 rounds.
- **QA:** Playwright (`playwright-browser` skill) for DOM audits and headless browser e2e tests.
- **Environment:** Linux Fedora (deploy) / macOS (T3 worktree) · local server `http://127.0.0.1:8000`.

## Commands
- `composer dev` — full dev environment: artisan serve + queue:listen + pail + vite dev (via concurrently).
- `composer setup` — complete initial installation.
- `composer test` — config clear + guard de idioma + `artisan test`.
- `composer idioma` — guard de idioma (`scripts/verificar-idioma.php`).
- `npm run build` — production asset build.

## Current System State

**Implemented (rewrite F0–F7, tag `rewrite-v1`; refactor español F0–F8; frentes 3–7 applied):**
- Public landing page (`welcome.blade.php`) with institutional history and branding.
- Full Breeze auth: registration (compound name, ID number, email), login/logout, password reset & email verification, password confirmation.
- Profile management (edit info, change password, delete account) plus a persisted user photo (`usuarios.foto`, drag-and-drop, JPG/PNG/WebP ≤ 2 MB).
- Users, roles and permissions CRUD: 3 fixed roles (`director`, `bibliotecario`, `lector`) and 19 permission codes. Authorization is by permission, not by role name.
- Bibliographic catalog: authors, books, categories, collections and copies. Availability and physical condition are derived from the last valid inspection.
- Reading-room requests (`solicitudes_lectura`): `EN_REVISION → APROBADA/RECHAZADA → ENTREGADA`, approval/rejection with reason, delivery creates the reading, and a sanction that revokes `leer_en_sala` rejects pending requests. Timezone `America/Caracas`.
- Reading room: readings, mandatory inspection on finalization, incidents, sanction rules, sanctions that honour `vence_en`, and a searchable incident registry.
- Reading limits: **3 active readings** per reader (requests in review/approved consume quota), library hours Mon–Fri 08:00–16:00, pause with reason, reservation until 16:00 of the next business day, pending-return flow and «Mis lecturas».
- Donors and donations: `RECIBIDA → ACEPTADA/RECHAZADA` flow decided by the Director, with `renglones_donacion` (quantities 1–1000; money > 0 with up to 2 decimals).
- Reports (PDF/Excel), consultable history and reader status (`/mi-estado` isolated by user).
- Institutional design system: semantic Tailwind tokens, shared Blade components, shared filter panel, account card with per-role process summary, per-field validation (HTML `pattern` + server), 5-attempt login limit, accessible shell, Spanish pagination and optimized WebP assets.

**Legacy removed:** `loans`, `reservations`, `transactions`, `transaction_details`, `fines`, `locations`, `book_cases`, and their code.

**Roadmap / residual:** refactor español F0–F8 closed; F9 closes audit, guard, documentation, E2E and tag `es-v1`. Frentes 3–7 of `~/plan.md` delivered; phase F (full suite + PostgreSQL 17.12 verification) remains open. Plans: [`docs/plan-frentes/PROGRESO.md`](docs/plan-frentes/PROGRESO.md) and [`docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md`](docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md).

## Language Policy (ADR-0004)

- **Domain:** Spanish. Tables, columns, models, classes, methods, variables, relationships, constants, routes, route names, views, permissions, seeders and tests.
- **Framework/libraries:** English. PHP, Laravel, Breeze, Composer, npm, Tailwind, `vendor/`, `config/`, `lang/en/`, `id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, `remember_token`, `email_verified_at`, framework tables (`sessions`, `cache`, `jobs`, `migrations`, `activity_log`, `password_reset_tokens`).
- **Namespaces:** `App\Models`, `App\Http\Controllers`, `App\Http\Requests`, `App\Http\Middleware`, `App\Services`, `App\View\Components`, `App\Exceptions`, `App\Console\Commands` are kept. Domain subfolders are translated (`Catalogo`, `Circulacion`, `Donaciones`, `Lectores`, `Reportes`, `Sanciones`); `Auth` is kept.
- **Writing rules:** no accents or `ñ` in identifiers (`sancion`, `categoria`, `anio`, `cedula`); plural tables, singular models; FK suffix `_id`; domain dates `_en`; pivots in domain order (`autor_libro`, `libro_categoria`, `libro_coleccion`, `rol_permiso`, `sancion_permiso`, `regla_sancion_permiso`).
- **Base de datos:** Spanish baseline applied, data disposable, `migrate:fresh --seed` only. Guard de idioma en 0 desde F9.
- **Full rule:** [ADR-0004](docs/rewrite/adr/0004-idioma-espanol.md).

## Development Rules

### 1. Backend Conventions (PHP / Laravel)
- Strict typing: explicit return types and typed arguments in Controllers, Models and Services.
- Clear, explicit Eloquent relationships (`hasMany`, `belongsTo`, etc.). Follow existing PHPDoc generic docblocks style on models.
- Validate input with custom *Form Requests* before processing in controllers.
- Modern controllers: use `HasMiddleware` as `UsuarioController` and `AutorController` already do.
- Soft deletes on business entities (established pattern in users, roles, permissions, authors).

### 2. Business Rules (RBAC)
- Three fixed roles: `director` (Director), `bibliotecario` (Librarian), `lector` (Reader).
- Authorization is by **permission**, not by role name. `Usuario::tienePermiso()` is the contract; the 19 permission codes are the RBAC source of truth.
- Route protection uses `verificar_permiso`. The `admin`/`super_admin` role aliases and `Usuario::tieneRol()` are compatibility layers for old data; prefer permissions in new code.
- Public registration ALWAYS assigns the `lector` role.
- Only the Director can assign/change user roles and edit the role-permission matrix.
- An active sanction subtracts effective permissions at authorization time; it is not written to `usuarios`.
- `Usuario::tieneRol()` normalizes spaces/hyphens/underscores and maps `superadmin`/`super_admin` → `director`, `admin` → `bibliotecario`. Keep the aliases for old data; do not use them in new code.

### 3. Frontend Conventions (Blade & Tailwind)
- Respect existing layouts: `layouts/app.blade.php` (authenticated) and `layouts/guest.blade.php` (login/register).
- Sidebar fijo en `layouts/sidebar.blade.php` (`w-64`, 3 acordeones Alpine con `x-show`+`x-transition`: Circulación, Acervo y Catálogo, Administración; Inicio y Perfil son enlaces directos). Topbar delgada en `navigation.blade.php` (hamburger móvil + dropdown usuario accesible); role-conditional links con los mismos gates de permiso; activo tipo 'pill' vía `request()->routeIs()`.
- Iconography: inline Heroicons SVGs (24×24 stroke style).
- The palette is centralized as semantic Tailwind v3 tokens in `tailwind.config.js` (`paper`, `parchment`, `guest-parchment`, `surface-muted`, `stone-soft`, `ink`, `muted`, `coffee`, `primary`, `line`, `input`, `placeholder`, `success`, `warning`, `danger`, `info`). Prefer tokens over arbitrary hex; the canonical values remain below.

### 4. Visual Identity (official institutional palette — do NOT break it)
| Usage | Hex |
|---|---|
| Official deep teal (links, focus, primary actions) | `#295458` |
| Official sage (active outlines, strong borders) | `#d0cfca` |
| Official carbon (primary text and headings) | `#0A0A0A` |
| Official warm stone (borders and non-background accents) | `#D9D0C6` |
| Muted interactive/table background | `#ede9dc` |
| Light neutral account/panel surface | `#faf7ef` |
| Neutral page canvas | `#f7f5f0` |
| Light elevated surface | `#faf7ef` |
| Input surface | `#ffffff` |
| Success | badge `#e7f0e3`/`#2d5227`/border `#b8d8b0` |
| Warning | badge `#fef3c7`/`#78350f`/border `#f59e0b` |
| Danger | badge `#fde8e8`/`#7f1d1d` or red Tailwind buttons |
| Info | badge `#dbeafe`/`#1e40af`/border `#93c5fd` |
| SuperAdmin badge | gold `#fef3c7` / `#78350f` / border `#f59e0b` ⭐ |

The semantic tokens `institutional`, `sage`, `carbon` and `stone` expose the official colors directly. Existing aliases (`coffee`, `primary`, `ink`, `muted`, `line`, `guest-parchment`) are mapped to the same official palette so older views remain consistent.

Fonts (via Bunny Fonts): **Figtree** (400–700, body text) and **Playfair Display**
(600/700, serif headings via `font-serif` class). No dark mode.

### 5. Database & Migrations
- Every structural change goes in a declarative migration (`database/migrations/`).
- Target naming (ADR-0004): Spanish `snake_case` tables/columns; framework columns (`id`, `created_at`, `updated_at`, `deleted_at`, `email`, `password`, etc.) stay English.
- PostgreSQL in development; verify SQLite compatibility (tests).
- Data is disposable and there is no production: `migrate:fresh --seed` is the only installation path. F1 replaces the 63 current migrations with a Spanish baseline; do not edit applied migrations before F1.
- The 21 business tables + 3 views and their constraints must be recreated exactly in the Spanish baseline.

### 6. Workflow & Testing
- Before committing changes to views or controllers, use the `playwright-browser` skill to verify routes locally.
- Report any HTTP 500, PHP syntax error, or JS console error immediately.
- Before each commit: `php -l` on changed PHP, the relevant test filter, and at phase gates `php artisan test --compact` (baseline: 705 tests, 665 passed, 40 skipped, 0 failed) plus `npm run build`.
- When available, run `php artisan idioma:verificar` (language guard) before closing a task. It must pass at F9.
- Database checks: `php artisan migrate:fresh --seed` on PostgreSQL and SQLite; `php artisan route:list`; `php artisan view:cache`.
- Never add new English domain identifiers while the refactor is open; use the glossary in `docs/refactor-espanol/`.

### 7. Norma de Trazabilidad (informes + commits atómicos)
- Tras **cada acción Build** (micro-paso, módulo o fix), el agente **debe** redactar un informe técnico `.md` y arrojarlo a `/home/angel-ocque/Downloads/` (fuera del repo) con nombre `informe-<modulo>-<paso>.md`: alcance, decisiones, archivos creados/actualizados/eliminados (rutas absolutas), verificación (`php -l`, `route:list`, `migrate`, `php artisan test` con conteos, Playwright si aplica), seeders y deudas residuales. Si el entorno no tiene esa ruta (macOS/T3), usar `~/Downloads/` y dejar la ruta real en el informe.
- Tras el informe, crear **commits atómicos** dentro del repo: `git status` + `git diff` + `git log --oneline -5`, staging solo de lo intencional, mensaje convencional en español (`feat(circulation): ...` / `docs(agents): ...`), nunca `--amend` de commit fallido, nunca `force-push`, nunca secretos. Un commit por micro-paso/lógica.
- Objetivo: que una futura sesión/modelo reconstruya el contexto leyendo `Downloads/*.md` + `git log`.

### 8. Zenbu Workflow (Live Preview con Carbonyl + Playwright)
Simula el flujo de trabajo de Zenbu (IDE para agentes) usando Carbonyl para preview visual y Playwright para control programático.

**Activar skill**: `zenbu-workflow` (disponible en `~/.config/opencode/skills/zenbu-workflow/`)

**Flujo rápido**:
```bash
# 1. Verificar ruta
./scripts/verify-route.sh /usuarios

# 2. Probar interacción
./scripts/test-interaction.sh /usuarios/crear "input[name='primer_nombre']" "fill" "Juan Pérez"

# 3. Verificar estilos
./scripts/verify-styles.sh

# 4. Recargar carbonyl (presionar r en terminal carbonyl)
```

**Rama experimental**: Los cambios experimentales se hacen en `feature-experimental`, no en `develop`.

**Documentación completa**: Ver `scripts/README.md` o invocar el skill `zenbu-workflow`.

## Known Technical Debt (do not add more)
1. PostgreSQL 17.12 verified on 2026-12-01 in `clementine` (`ramo_sucre`/`ramo_sucre_test`) with the then-current **520 tests** and **26/26 E2E**; `pg_dump` 17.12 regenerated. Since frentes 3–7 the baseline is 705 tests (665 passed, 40 skipped on SQLite) and 30 E2E; the `@group pgsql` tests were re-verified in phase F (**702/702** on PostgreSQL, plus 38/38 for incidencias/sanciones after the PR review).
2. `docs/rewrite/03`, `00` y los PNG históricos del ER/DB conservan referencias anteriores al refactor; el diagrama vigente en español vive en `docs/refactor-espanol/DIAGRAMA-BD-ES.md`.
3. `Usuario::tieneRol()` conserva alias de compatibilidad (`super_admin`, `admin`) para datos/seeders antiguos; no eliminar sin revisar migraciones y tests.
4. `.env` contiene credenciales PostgreSQL reales en algunos checkouts (gitignored; nunca exponerlas ni loggearlas).
5. `package-lock.json` mezcla el plugin Vite de Tailwind v4 sin usar con Tailwind v3.
6. `public/build/` no se commitea; ejecutar `npm install && npm run build` antes de tests que rendericen Blade.
7. La suite E2E vive en `e2e/` y requiere `pw test`; se actualizó a rutas/campos en español en F9 y hoy son 30 pruebas (21 CU + CU-A01 + CU-22…CU-24).
