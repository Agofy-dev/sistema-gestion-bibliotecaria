# Sistema de Gestión Bibliotecaria — Casa Ramos Sucre

Sistema de gestión para la **Biblioteca Literaria Casa Ramos Sucre** (Calle Sucre
Nº 29, Cumaná, Venezuela), institución vinculada a la Universidad de Oriente.

Monolito Laravel renderizado en servidor (Blade MVC), interfaz 100 % en español
y dominio de **lectura exclusivamente en sala**: catálogo, solicitudes, lecturas,
inspecciones, donaciones, incidencias, reglas de sanción, sanciones, reportes e
historial. No hay préstamo circulante.

## Módulos

- Autenticación Breeze, perfil, foto de usuario y estado del lector.
- Usuarios, roles fijos (`director`, `bibliotecario`, `lector`) y 19 permisos.
- Catálogo: autores, libros, categorías, colecciones y ejemplares.
- Solicitudes de lectura en sala (`EN_REVISION → APROBADA/RECHAZADA → ENTREGADA`).
- Lecturas en sala con límite de 3 activas, horario institucional, pausa/reserva,
  devolución pendiente e inspección física obligatoria al finalizar.
- Donantes y donaciones (`RECIBIDA → ACEPTADA/RECHAZADA`) con renglones
  (libros, artículos y dinero).
- Incidencias, reglas de sanción y sanciones con permisos efectivos restringidos.
- Reportes PDF/Excel, historial consultable y exportaciones.
- Panel de filtros compartido, tarjeta de cuenta con resumen de procesos y
  validaciones por campo.
- Auditoría con `spatie/laravel-activitylog`.

## Stack

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3+ / Laravel 13 |
| Vistas | Blade + Tailwind CSS v3 + Alpine.js 3 |
| Build | Vite 8 |
| Base de datos | PostgreSQL 17.12 (desarrollo) / SQLite `:memory:` (tests) |
| Autenticación | Laravel Breeze |
| Tests | PHPUnit 12 + Playwright (E2E) |

## Requisitos

- PHP 8.3+ con extensiones habituales de Laravel.
- Composer 2.
- Node 24+ / npm 11+.
- PostgreSQL 17.12 para desarrollo (SQLite es suficiente para tests).

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
npm install --ignore-scripts
npm run build
```

La data es descartable: **no hay migración de datos de producción**. El esquema
se recrea con `migrate:fresh --seed`.

## Desarrollo

```bash
composer dev   # artisan serve + queue + pail + vite
composer test  # guard de idioma + PHPUnit
composer idioma
npm run build
```

## Tests

```bash
php artisan test --compact          # 705 tests; 40 omitidos en SQLite (0 en PostgreSQL)
composer test                       # guard de idioma + suite
cd e2e && pw test casos-de-uso.spec.ts   # 30 pruebas: 21 CU + CU-A01 + CU-22…CU-24
```

Los tests que dependen de PostgreSQL están marcados `@group pgsql`; requieren
una instancia PostgreSQL 17.12 accesible.

## Idioma del código

Desde [ADR-0004](docs/rewrite/adr/0004-idioma-espanol.md):

- **Dominio en español:** tablas, columnas, modelos, clases, métodos, variables,
  rutas, vistas, permisos, seeders y tests.
- **Framework y librerías en inglés:** PHP, Laravel, Breeze, Composer, npm,
  Tailwind, `id`, `created_at`, `email`, `password`, `vendor/`, `config/`,
  `lang/en/` y tablas de infraestructura.
- Guard: `php scripts/verificar-idioma.php` (0 hallazgos).

## Documentación

- [Justificación del alcance](docs/plan-frentes/JUSTIFICACION-ALCANCE.md)
- [Cierre de los frentes 3–7](docs/plan-frentes/CIERRE-FRENTES-3-7.md)
- [Plan del refactor a español](docs/refactor-espanol/PLAN-REFACTOR-ESPANOL.md)
- [Glosario EN→ES](docs/refactor-espanol/GLOSARIO.md)
- [Diagrama de BD en español](docs/refactor-espanol/DIAGRAMA-BD-ES.md)
- [Archivo del rewrite F0–F7](docs/rewrite/README.md)
- [Contexto y convenciones](docs/rewrite/03-arquitectura-y-convenciones.md)
