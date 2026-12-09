# E2E de casos de uso

Suite Playwright que recorre los 21 CU + CU-A01 + CU-22…CU-24 desde la UI real,
con los tres roles y las reglas de negocio críticas.

## Requisitos

- App servida en `http://127.0.0.1:8000` (o `E2E_BASE_URL`).
- Playwright global (`pw`) o `@playwright/test` local.
- Base **desechable**: el `globalSetup` ejecuta
  `php artisan migrate:fresh --seed` y el `E2eSeeder`.

## Ejecución

```bash
# SQLite local (webServer se levanta solo si no está corriendo)
cd e2e
pw test casos-de-uso.spec.ts

# PostgreSQL del tailnet (servidor aparte en :8001)
E2E_BASE_URL=http://127.0.0.1:8001 \
DB_CONNECTION=pgsql DB_HOST=100.99.153.61 DB_PORT=55432 \
DB_DATABASE=ramo_sucre DB_USERNAME=ramo_sucre DB_PASSWORD=... \
pw test casos-de-uso.spec.ts
```

> Nunca apuntar `DB_DATABASE` a una base con datos reales: la suite la recrea.

## Credenciales bootstrap

`database/seeders/E2eSeeder.php` crea el Director:

- `e2e.director@example.com` / `E2e-Password-2026!`

El Bibliotecario se crea por la UI (CU-15) y el Lector por el registro público
(CU-01); no están en el seeder.

## Resultado esperado

- **30 tests**.
- SQLite: ~20 s.
- PostgreSQL 17.12: ~1,7 min.
- Evidencia en `docs/rewrite/informes/e2e-casos-de-uso.md`.
