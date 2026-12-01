# 03 · Arquitectura y convenciones del rewrite

> Normas de código, base de datos, UI, pruebas y entrega. **Todo agente las
> respeta sin excepción.** Si una tarea exige romperlas, se detiene y se
> pregunta.

---

## 1. Stack y mapa del proyecto

| Capa | Tecnología | Ubicación |
|---|---|---|
| Backend | PHP 8.3+ / Laravel 13 | `app/`, `routes/`, `bootstrap/app.php` |
| Vistas | Blade + componentes | `resources/views/` |
| Estilos | Tailwind CSS **v3** vía PostCSS | `resources/css/`, `tailwind.config.js` |
| JS | Alpine.js 3 | `resources/js/` |
| Build | Vite 8 | `vite.config.js` |
| BD dev | PostgreSQL 17.12 (contenedor `ramo-sucre-postgres` en `clementine`; ver [`09`](09-postgres-de-verificacion.md)) | `config/database.php` |
| BD tests | SQLite `:memory:` | `phpunit.xml` |
| RBAC | `roles`, `permissions`, `role_permissions` + middleware | `app/Http/Middleware/` |
| Auditoría | `spatie/laravel-activitylog` | `config/activitylog.php` |
| Tests | PHPUnit 12 | `tests/Feature`, `tests/Unit` |

Estructura de dominio actual (se conserva, se renombra):

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                 # Breeze (inglés, excepción ADR-0004)
│   │   ├── Catalogo/             # Autor, Libro, CategoriaLibro, ColeccionLibro, Ejemplar, Catalogo
│   │   ├── Circulacion/          # Lectura, Inspeccion
│   │   ├── Donaciones/           # Donante, Donacion
│   │   ├── Lectores/             # MiEstado, EstadoLector
│   │   ├── Reportes/             # Reporte, Historial
│   │   ├── Sanciones/            # Incidencia, ReglaSancion, Sancion
│   │   └── UsuarioController, RolController, PermisoController, PerfilController
│   ├── Middleware/               # MiddlewareAdministrador, MiddlewareSuperAdministrador,
│   │                             # VerificarPermiso, MiddlewarePermiso, CabecerasSeguridad
│   └── Requests/                 # un FormRequest por operación (Auth/ se conserva)
├── Models/                       # Usuario, Rol, Permiso, Autor, Libro, CategoriaLibro,
│                                 # ColeccionLibro, Ejemplar, Donante, Donacion, Lectura,
│                                 # Inspeccion, Incidencia, ReglaSancion, Sancion
├── Services/                     # ServicioLibros, ServicioDonaciones, ServicioLecturas,
│                                 # ServicioInspecciones, ServicioSanciones, ServicioUsuarios,
│                                 # ServicioHistorial, ServicioEstadoLector
│   ├── Historial/                # ServicioHistorial, EntradaHistorial
│   ├── Lectores/                 # ServicioEstadoLector, EstadoLector
│   └── Reportes/                 # GeneradorReportes, Formateador*, ArchivoReporte
└── View/Components/
```

> La estructura inicial en inglés se conserva en el historial de Git
> (`6d58d06` y anteriores). El árbol anterior es el estado final tras F0–F8.

---

## 2. Convenciones PHP

1. `declare(strict_types=1);` en archivos nuevos.
2. Tipos explícitos en parámetros y retorno de controladores, modelos y
   servicios.
3. Form Requests para **toda** validación; el controlador nunca valida inline.
4. `HasMiddleware` en controladores que ya lo usan, o middleware en rutas.
   No duplicar ambos (hoy `TransactionController` lo hace mal).
5. Servicios para lógica de negocio con más de una escritura o que cruce
   modelos. El controlador orquesta, no calcula.
6. Relaciones Eloquent explícitas con tipo de retorno (`BelongsTo`, `HasMany`,
   `BelongsToMany`) y `withTrashed()` cuando la tabla lo requiera.
7. PHPDoc con genéricos en modelos (`@property`, `@method`) siguiendo el estilo
   existente.
8. Constantes de dominio en el modelo (`ESTADO_*`, `TIPO_*`), nunca strings
   sueltos en controladores o vistas.
9. `declare(strict_types=1)` no se agrega retroactivamente a archivos que no lo
   tienen si la tarea no los toca.

---

## 3. Política de nombres

> **Vigente desde ADR-0004 (2026-11-30).** Esta sección sustituye la política
> anterior de inglés. El código existente se migra por fases (F1–F9); hasta
> cerrar el refactor pueden convivir nombres viejos y nuevos en la rama de
> trabajo, nunca en `develop`.

| Contexto | Idioma | Formato | Ejemplo |
|---|---|---|---|
| Tablas y columnas | español | `snake_case` | `ejemplares.estado_operativo` |
| Modelos y clases | español | `StudlyCase` | `ReglaSancion` |
| Métodos y variables | español | `camelCase` | `finalizarLectura()` |
| Rutas y nombres de ruta | español | `kebab-case` / `dot.case` | `/reglas-sancion`, `reglas-sancion.listar` |
| Vistas | español | `carpeta.archivo` | `lecturas/listar.blade.php` |
| Permisos | español | `snake_case` | `leer_en_sala`, `gestionar_libros` |
| Textos de UI | español | — | “Registrar lectura en sala” |
| Mensajes de validación | español | — | `lang/es/validation.php` |
| Commits | español | convencional | `refactor(lecturas): traducir dominio` |

**Prohibido** en código nuevo: identificadores de dominio en inglés (`book`,
`author`, `reading`, `sanction`, `donor`, `user`, `role`, `permission`,
`status`, `type`, `amount`, `currency`, `loan`, `fine`). Se permite el
vocabulario de framework y librerías de la allowlist de ADR-0004: `id`,
`created_at`, `updated_at`, `deleted_at`, `email`, `password`,
`remember_token`, `email_verified_at`, `App\Models`, `App\Http\Controllers`,
Breeze, PHP, Laravel, Composer, npm y Tailwind.

Reglas de escritura:

1. Sin tildes ni `ñ` en identificadores: `sancion`, `categoria`, `anio`,
   `cedula`. Los valores visibles conservan su ortografía.
2. Tablas en plural; modelos en singular: `libros` ↔ `Libro`.
3. FK con sufijo `_id`: `libro_id`, `ejemplar_id`, `lector_id`.
4. Fechas de dominio con `_en`: `iniciada_en`, `finalizada_en`,
   `inspeccionada_en`; las de Laravel (`created_at`, `updated_at`,
   `deleted_at`) no se tocan.
5. Pivotes en orden de dominio: `autor_libro`, `libro_categoria`,
   `libro_coleccion`, `rol_permiso`, `sancion_permiso`,
   `regla_sancion_permiso`.
6. Sufijos de framework permitidos: `Controller`, `Request`, `Middleware`,
   `Factory`, `Seeder`, `Test`. El dominio va delante: `LibroController`,
   `GuardarLibroRequest`.
7. Subdirectorios de dominio en español (`Catalogo`, `Circulacion`,
   `Donaciones`, `Sanciones`, `Reportes`, `Lectores`, `InventarioFisico`);
   `Auth` se conserva por Breeze.

---

## 4. Política de migraciones

1. **Nunca** editar una migración ya aplicada. Toda evolución es un archivo
   nuevo con timestamp posterior.
2. Una migración = un cambio coherente. No mezclar dominios.
3. `down()` obligatorio y reversible. Si la operación destruye datos, archivar
   la tabla como `legacy_*` y documentarlo en el propio archivo.
4. Orden: `add` → `backfill` (en la misma migración o en un seeder/command) →
   `drop` en una migración posterior. Nunca `drop` antes de migrar.
5. PostgreSQL es el motor de desarrollo. SQLite solo para tests: **no** usar
   `DB::statement` con sintaxis exclusiva de Postgres sin guarda.
6. Índices parciales y vistas: crear con `DB::getDriverName() === 'pgsql'` y
   ofrecer un equivalente Eloquent para SQLite.
7. Nombres de FK explícitos: `->constrained('tabla', 'id')`.
8. `CHECK` de dominio con `DB::statement` (Postgres) o `->check()` si la versión
   de Laravel lo soporta; en SQLite se validan por Form Request + tests.

Plantilla:

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->renameColumn('nombre', 'primer_nombre');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->renameColumn('primer_nombre', 'nombre');
        });
    }
};
```

> `renameColumn` en PostgreSQL requiere `doctrine/dbal` o Laravel ≥ 10 con
> soporte nativo. Verificar antes de la primera tarea de rename (F1-T1).

---

## 5. Autorización

### 5.1 Modelo objetivo

- 19 permisos fijos, asignados **solo a roles**.
- `Usuario::tienePermiso(string $permiso): bool` y
  `Usuario::tieneRol(string|array $roles): bool` (con normalización).
- Middleware `verificar_permiso:<permiso>` de **un solo argumento**.
- `director` recibe los 19; `bibliotecario` los 11 operativos; `lector` los 5
  de consulta (ver [02 §4](02-brecha-clases-casos-de-uso-rbac.md#4-permisos-objetivo-19)).

### 5.2 Middleware de permisos

El middleware vigente es `VerificarPermiso` y recibe un solo código de permiso:

```php
// app/Http/Middleware/VerificarPermiso.php
public function handle(Request $request, Closure $next, string $permiso): Response
{
    $usuario = $request->user();

    if (! $usuario || ! $usuario->tienePermiso($permiso)) {
        // ...
    }

    return $next($request);
}
```

No debe quedar ninguna ruta con la forma antigua de dos argumentos.
Verificación: `grep -rn "verificar_permiso:.*," routes/` sin resultados.

### 5.3 Reglas

- La UI oculta acciones sin permiso, pero **el servidor siempre revalida**.
- Un Lector solo ve su propio perfil, lecturas y sanciones.
- Una sanción `VIGENTE` retira permisos de Lector en tiempo de autorización, no
  escribiendo columnas en `usuarios`.

---

## 6. UI y sistema visual (línea base institucional)

> ✅ **P0 integrada:** UI `faa05e2` mergeada en `develop` (`784c8d2`). Esta
> sección describe la **paleta oficial** y el sistema que el rewrite debe
> consumir. Detalle: [`08-linea-base-ui.md`](08-linea-base-ui.md).

### 6.1 Paleta obligatoria (oficial)

Los valores siguientes son la fuente de los tokens de `tailwind.config.js` en
la rama de UI:

| Uso | Hex |
|---|---|
| Fondo principal (`paper`) | `#f7f5f0` |
| Tarjetas / navbar (`parchment`) | `#faf7ef` |
| Superficies institucionales / invitado (`stone`, `guest-parchment`) | `#D9D0C6` |
| Tablas y fondos interactivos (`surface-muted`) | `#ede9dc` |
| Panel de cuenta aclarado (`stone-soft`) | `#faf7ef` |
| Sage (`sage`, `line-strong`) | `#d0cfca` |
| Acento teal (`institutional`, `coffee`, `primary`, `muted`) | `#295458` |
| Botón primario | `#295458` → hover `#0A0A0A` → active `#0A0A0A` |
| Texto primario / secundario | `#0A0A0A` / `#295458` |
| Bordes de tarjeta / inputs (`line` / `line-strong`) | `#D9D0C6` / `#d0cfca` |
| Superficie de input | `#ffffff` |
| Éxito | badge `#e7f0e3` / `#2d5227` / borde `#b8d8b0` |
| Advertencia | badge `#fef3c7` / `#78350f` / borde `#f59e0b` |
| Peligro | badge `#fde8e8` / `#7f1d1d` o botones rojos |
| Info | badge `#dbeafe` / `#1e40af` / borde `#93c5fd` |
| Badge SuperAdmin (→ Director) | `#fef3c7` / `#78350f` / borde `#f59e0b` ⭐ |

> ⚠️ **La paleta ya no es sepia.** `coffee`, `primary` y `muted` son el teal
> `#295458`; `ink` es carbón `#0A0A0A`; `line` es stone `#D9D0C6`;
> `guest-parchment` es stone. El sage vigente es `#d0cfca`. No reintroducir
> `#4a432e`, `#5c3e21`, `#373222`, `#f3edd9`, `#e2dcce`, `#A4AD8D` ni `#DDD5CD`.

Tipografías: **Figtree** (cuerpo) y **Playfair Display** (`font-serif`,
títulos), vía Bunny Fonts. Sin modo oscuro.

### 6.2 Estructura

- `layouts/app.blade.php` (autenticado), `layouts/guest.blade.php` (invitado).
- Sidebar fijo `w-64` con **4 acordeones** Alpine (`Circulación`,
  `Acervo y Catálogo`, `Infraestructura`, `Administración`). **Inicio** y
  **Perfil** son enlaces directos, no acordeones.
  - En F7-T1 desaparece **Infraestructura** (quedan 3).
  - En F3 aparece **Donaciones** dentro de Circulación o Acervo (decidir en
    F0-T2 y documentar).
  - En F5 aparece **Sanciones** con Incidencias y Reglas dentro de Circulación.
  - En F6 aparecen **Reportes** e **Historial** en Administración.
- Topbar `navigation.blade.php` con hamburguesa móvil, dropdown accesible y
  **breadcrumbs en escritorio** (`Inicio › Sección › Módulo`). En móvil no se
  muestra la miga.
- Breadcrumbs y títulos resueltos en `AppLayout` (`PAGE_TITLES`,
  `BREADCRUMB_MODULES`); las vistas no los duplican.
- Estados activos tipo píldora con `request()->routeIs()`.
- Iconografía: Heroicons inline 24×24 stroke.
- Mensajes con `<x-alerta>`; no crear banners ad hoc.
- Componentes: `x-alerta`, `x-text-input`, `x-input-label`, `x-input-error`,
  `x-primary-button`, `x-secondary-button`, `x-danger-button`, `x-modal`,
  `x-dropdown`, `x-marca-institucional`, `x-encabezado-pagina`, `x-panel`,
  `x-etiqueta-estado`, `x-estado-vacio`, `x-enlace-accion`.

### 6.3 Prohibiciones visuales

- No migrar a Tailwind v4, no tocar `@tailwindcss/vite`, no cambiar PostCSS.
- No introducir colores fuera de la paleta oficial.
- No reintroducir la paleta sepia anterior.
- No reemplazar Blade por Livewire/Inertia/React.
- No reescribir layouts completos para una tarea funcional.
- No usar `bg-[#...]`, `text-gray-*` ni componentes Breeze sin tokenizar en
  vistas nuevas.

### 6.4 Tokens y componentes institucionales (post P0)

Tokens oficiales: `institutional`, `sage`, `carbon`, `stone`, `surface-muted`,
`stone-soft`. Aliases estables: `paper`, `parchment` (`#faf7ef`),
`guest-parchment` (stone), `ink` (carbon), `muted` (teal), `coffee` (teal),
`primary` (teal), `line` (stone), `line-strong` (sage `#d0cfca`), `input`
(`#fff`), `placeholder` (teal). Las vistas nuevas **no** escriben hex: usan la
utilidad del token.

Componentes obligatorios para módulos nuevos:

| Componente | Uso |
|---|---|
| `<x-encabezado-pagina>` | Título, subtítulo, acciones y miga local opcional |
| `<x-panel>` | Tarjeta/superficie |
| `<x-etiqueta-estado>` | Estado (activo, vencido, sancionado, etc.) |
| `<x-estado-vacio>` | Tabla o lista vacía |
| `<x-enlace-accion>` | Acciones compactas de tabla |
| `<x-marca-institucional>` | Marca (solo layouts; `compact` en sidebar) |

Detalle y contrato por módulo:
[`08 §5`](08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).

### 6.5 Títulos y breadcrumbs

- `AppLayout::PAGE_TITLES` mapea `nombre.de.ruta` → título visible y alimenta el
  `<title>` del documento.
- `AppLayout::BREADCRUMB_MODULES` mapea `'prefijo.'` → sección, ruta índice y
  etiqueta; `breadcrumbs()` arma `Inicio › Sección › Módulo`.
- `navigation.blade.php` renderiza la miga en la topbar de escritorio.
- Toda ruta nueva de F3–F6 **debe** registrarse en ambos mapas; si no encaja en
  un prefijo (p. ej. `mi-estado`), se agrega un caso explícito en
  `breadcrumbs()`.
- El `h1` de `x-encabezado-pagina` debe coincidir con el título de `PAGE_TITLES`.
- `x-encabezado-pagina` acepta un slot `breadcrumb`, pero **no** se usa para duplicar
  la miga global.

Ejemplo y checklist completo:
[`08 §5.1`](08-linea-base-ui.md#51-títulos-y-breadcrumbs-obligatorio-para-rutas-nuevas).

---

## 7. Pruebas

1. Cada tarea entrega tests **nuevos o actualizados**; no se acepta deuda de
   tests.
2. `tests/Feature` para HTTP (rutas, permisos, validación, redirects).
3. `tests/Unit` para modelos, scopes, servicios y reglas de negocio puras.
4. Factories para todo modelo nuevo; states para dominios (`restringido`,
   `overdue` no existe, `lecturaActiva`, etc.).
5. Base SQLite `:memory:`; los tests que dependan de vistas/índices parciales
   llevan `@group pgsql` y se documentan como no ejecutables en CI local.
6. Nombres de test en español (ADR-0004), consistentes dentro del archivo.
7. Un test por regla de negocio:
   - RN-02: segundo `lecturas` activo del mismo lector → 422/409.
   - RN-04: finalizar sin inspección → imposible.
   - RN-06: bibliotecario sobre ejemplar restringido → 403.
   - RN-10: bibliotecario aplicando sanción → 403.
   - RN-11: incidencia sin sanción → estado `SIN_SANCION`.
8. Comando de verificación: `php artisan test --compact`.
9. La suite SQLite no ejecuta vistas, `CHECK` ni índices parciales de
   PostgreSQL: antes de cerrar una tarea o fase con BD, correr la suite contra
   la instancia del tailnet siguiendo
   [`09-postgres-de-verificacion.md`](09-postgres-de-verificacion.md).

---

## 8. Entrega, informes y commits

### 8.1 Rama

- Una rama por fase: `rewrite/f0-decisiones`, `rewrite/f1-rbac`, …
- Una tarea puede producir varios commits, pero **el último** cierra la tarea.
- Nunca `--amend` de un commit fallido, nunca `force-push`, nunca secretos.

### 8.2 Mensajes

```text
refactor(circulacion): registrar lectura en sala con validación RN-02
refactor(rbac): reemplazar catálogo de 53 permisos por los 19 del RF
chore(db): crear vistas derivadas de disponibilidad
docs(rewrite): cerrar F4-T1 y actualizar tablero
test(sanciones): cubrir snapshots y cierre manual
```

### 8.3 Informe técnico

Ruta versionada: `docs/rewrite/informes/<TASK-ID>-<slug>.md`.

> `AGENTS.md` pide `/home/angel-ocque/Downloads/`, que no existe en este host.
> Se versiona en el repo para que sobreviva a las sesiones; si el entorno tiene
> esa carpeta, se deja además una copia.

Contenido mínimo:

```markdown
# F4-T1 · Lecturas
- Fecha / agente / rama / commit
- Alcance ejecutado
- Decisiones tomadas (y por qué)
- Archivos creados / modificados / eliminados (rutas absolutas)
- Verificación: php -l, route:list, migrate, test (con conteos), Playwright
- Seeders afectados
- Deuda residual y siguiente tarea habilitada
```

### 8.4 Cierre de tarea

1. `git status` + `git diff` + `git log --oneline -5`.
2. Staging **solo** de lo intencional.
3. Commit convencional.
4. Actualizar tablero y registro en un commit `docs(rewrite): ...`.

---

## 9. Definición de hecho y entrega

Una tarea se considera terminada solo si:

- [ ] `php -l` pasa en todos los archivos PHP tocados.
- [ ] `php artisan route:list` no lanza excepciones.
- [ ] `php artisan migrate:fresh --seed` termina sin errores en PostgreSQL.
- [ ] `php artisan test` pasa completo (o el subconjunto indicado sin romper el
      resto).
- [ ] Todos los criterios de aceptación de la tarea están verdes.
- [ ] Si la tarea toca vistas, usa los tokens y componentes de
      [`08 §5`](08-linea-base-ui.md#5-contrato-de-ui-para-los-módulos-nuevos).
- [ ] No quedan referencias al modelo viejo **dentro del alcance de la tarea**.
- [ ] `01`/`02`/tablero/registro actualizados si la tarea cambió el estado.
- [ ] Informe escrito.
- [ ] Commit(s) atómicos.
- [ ] Respuesta al dueño con SHA y siguiente tarea.

---

## 10. Lista de “no hacer”

1. No implementar préstamos, reservas, vencimientos ni multas monetarias.
2. No agregar `due_date`, `return_date`, `stock`, `estado`, `cota`, `barcode`,
   `shelf_level`, `condition`, `disable`, `suspended_until`.
3. No crear permisos nuevos fuera de los 19 sin aprobación.
4. No usar `Gate`/Policies nuevas sin decisión (el proyecto usa middleware).
5. No cambiar el pipeline de assets ni la paleta.
6. No exponer API REST ni JSON para las vistas.
7. No tocar `.env` ni imprimir credenciales.
8. No “arreglar” archivos fuera del alcance de la tarea.
9. No dejar código comentado ni `TODO` sin registrar en el tablero.
10. No mergear a `develop`: eso lo hace el dueño tras revisar.
