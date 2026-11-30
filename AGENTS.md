# Project Context: Library Management System — Casa Ramos Sucre

## Overview
A **Library Management, Inventory Control and Loans System** for the
**Casa Ramos Sucre Literary Library** (Calle Sucre Nº 29, Cumaná — birthplace of
Venezuelan writer José Antonio Ramos Sucre, institutionally linked to the
Universidad de Oriente, UDO).
UI is 100% in Spanish (`lang/es/`, `App::setLocale('es')`). Venezuelan context:
ID card fields (format `V-xxxxxxxx`) and mobile phone numbers `04xx`.

## Tech Stack
- **Backend:** PHP ^8.3, Laravel Framework ^13.7 (server-rendered Blade MVC monolith; NO REST API, NO SPA).
- **Database:** PostgreSQL (development); SQLite in-memory for tests (`phpunit.xml`).
- **Frontend:** Blade Templates + components, Tailwind CSS **v3** (^3.1) with `@tailwindcss/forms`, Vite 8, Alpine.js 3.
  - ⚠️ `@tailwindcss/vite` v4 appears installed but is **NOT used**: the project compiles via PostCSS using `@tailwind base/components/utilities` directives. Do not migrate to v4 or change the build pipeline without asking first.
- **Authentication:** Laravel Breeze (Blade stack), database sessions, bcrypt 12 rounds.
- **QA:** Playwright (`playwright-browser` skill) for DOM audits and headless browser e2e tests.
- **Environment:** Linux Fedora / local server `http://127.0.0.1:8000`.

## Commands
- `composer dev` — full dev environment: artisan serve + queue:listen + pail + vite dev (via concurrently).
- `composer setup` — complete initial installation.
- `composer test` — config clear + `artisan test`.
- `npm run build` — production asset build.

## Current System State
**Implemented:**
- Public landing page (`welcome.blade.php`) with institutional history and branding.
- Full Breeze auth: registration (compound name, ID number, phone, email), login/logout, password reset & email verification, password confirmation.
- Profile management (edit info, change password, delete account).
- Users CRUD (`UserController`, admin/super_admin only, soft-deletes).
- Authors CRUD (`AuthorController`, soft-deletes).
- Bibliographic catalog: books, copies, categories and collections CRUD.
- Circulation: transactions, returns and fines/sanctions.
- Infrastructure: locations and book-cases.
- Donors, users, roles and permissions CRUD with seeded RBAC and `check_permission` middleware.
- Institutional design system: semantic Tailwind tokens, shared Blade components, accessible shell, Spanish pagination and optimized WebP assets.

**Roadmap / residual:** reports and advanced dashboard metrics remain pending.

## Development Rules

### 1. Backend Conventions (PHP / Laravel)
- Strict typing: explicit return types and typed arguments in Controllers, Models and Services.
- Clear, explicit Eloquent relationships (`hasMany`, `belongsTo`, etc.). Follow existing PHPDoc generic docblocks style on models.
- Validate input with custom *Form Requests* before processing in controllers.
- Modern controllers: use `HasMiddleware` as `UserController` and `AuthorController` already do.
- Soft deletes on business entities (established pattern in users, roles, permissions, authors).

### 2. Business Rules (RBAC)
- Three roles: `super_admin` (Director), `admin` (Librarian), `lector` (Regular User).
- The `'admin'` middleware allows super_admin/admin only; otherwise redirect to dashboard with an error message.
- Public registration ALWAYS assigns the `lector` role.
- Only the SuperAdmin can assign/change user roles.
- `User::hasRole()` normalizes keys (strips spaces/hyphens/underscores): `hasRole('superadmin')` matches DB key `super_admin`. Keep that flexibility.

### 3. Frontend Conventions (Blade & Tailwind)
- Respect existing layouts: `layouts/app.blade.php` (authenticated) and `layouts/guest.blade.php` (login/register).
- Sidebar fijo en `layouts/sidebar.blade.php` (`w-64`, 4 acordeones Alpine con `x-show`+`x-transition`: Circulación, Acervo y Catálogo, Infraestructura, Administración; Inicio y Perfil son enlaces directos). Topbar delgada en `navigation.blade.php` (hamburger móvil + dropdown usuario accesible); role-conditional links con los mismos gates `hasPermission`; activo tipo 'pill' vía `request()->routeIs()`.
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
- Table/column names follow Laravel's pluralized conventions.
- PostgreSQL in development; verify SQLite compatibility (tests).

### 6. Workflow & Testing
- Before committing changes to views or controllers, use the `playwright-browser` skill to verify routes locally.
- Report any HTTP 500, PHP syntax error, or JS console error immediately.

### 7. Norma de Trazabilidad (informes + commits atómicos)
- Tras **cada acción Build** (micro-paso, módulo o fix), el agente **debe** redactar un informe técnico `.md` y arrojarlo a `/home/angel-ocque/Downloads/` (fuera del repo) con nombre `informe-<modulo>-<paso>.md`: alcance, decisiones, archivos creados/actualizados/eliminados (rutas absolutas), verificación (`php -l`, `route:list`, `migrate`, `php artisan test` con conteos, Playwright si aplica), seeders y deudas residuales.
- Tras el informe, crear **commits atómicos** dentro del repo: `git status` + `git diff` + `git log --oneline -5`, staging solo de lo intencional, mensaje convencional en español (`feat(circulation): ...` / `docs(agents): ...`), nunca `--amend` de commit fallido, nunca `force-push`, nunca secretos. Un commit por micro-paso/lógica.
- Objetivo: que una futura sesión/modelo reconstruya el contexto leyendo `Downloads/*.md` + `git log`.

### 8. Zenbu Workflow (Live Preview con Carbonyl + Playwright)
Simula el flujo de trabajo de Zenbu (IDE para agentes) usando Carbonyl para preview visual y Playwright para control programático.

**Activar skill**: `zenbu-workflow` (disponible en `~/.config/opencode/skills/zenbu-workflow/`)

**Flujo rápido**:
```bash
# 1. Verificar ruta
./scripts/verify-route.sh /users

# 2. Probar interacción
./scripts/test-interaction.sh /users/create "input[name='name']" "fill" "Juan Pérez"

# 3. Verificar estilos
./scripts/verify-styles.sh

# 4. Recargar carbonyl (presionar r en terminal carbonyl)
```

**Rama experimental**: Los cambios experimentales se hacen en `feature-experimental`, no en `develop`.

**Documentación completa**: Ver `scripts/README.md` o invocar el skill `zenbu-workflow`.

## Known Technical Debt (do not add more)
1. Magic fallback `?? 3` for role_id in `UserController::store`.
2. `.env` contains real PostgreSQL credentials (gitignored; never expose or log them).
3. `package-lock.json` mixes unused Tailwind v4 Vite plugin with Tailwind v3.
