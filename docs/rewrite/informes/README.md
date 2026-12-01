# Informes de ejecución

> Un informe por tarea cerrada. Es la evidencia que permite a otra sesión
> reconstruir qué pasó sin leer todo el diff.

---

## Nombres

```text
docs/rewrite/informes/F0-T1-sellar-linea-base.md
docs/rewrite/informes/F1-T1-migracion-users.md
docs/rewrite/informes/F4-T4-reading-service.md
```

`<TASK-ID>-<slug-en-kebab-case>.md`. El slug es corto y descriptivo.

---

## Plantilla

```markdown
# F4-T4 · ReadingService

- **Fecha:** 2026-12-10
- **Agente:** agente-x
- **Rama:** rewrite/f4-lecturas
- **Commit(s):** a1b2c3d, e4f5g6h

## Alcance ejecutado

Qué se hizo, en 3–6 viñetas. Qué **no** se hizo y por qué.

## Decisiones tomadas

Solo las locales a la tarea. Las de alcance van al ADR.

## Archivos

- **Creados:**
  - `/ruta/absoluta/archivo.php`
- **Modificados:**
  - `/ruta/absoluta/archivo.php`
- **Eliminados:**
  - `/ruta/absoluta/archivo.php`

## Verificación

| Comando | Resultado |
|---|---|
| `php -l` (N archivos) | OK |
| `php artisan migrate:fresh --seed` | OK |
| `php artisan route:list` | OK |
| `php artisan test` | N tests, M assertions, 0 fallos |
| Playwright | flujo X OK |

## Seeders

Qué se sembró y si es idempotente.

## Deuda residual

- [ ] … (con tarea asociada)

## Siguiente tarea habilitada

`F4-T5` (depende de F4-T3 y F4-T4, ambas cerradas).
```

---

## Reglas

1. El informe se escribe **antes** del commit de cierre.
2. Las rutas de archivos son absolutas.
3. Los conteos de tests son números reales, no “todos verdes”.
4. Si una verificación falló y se corrigió, se documenta el fallo y la
   corrección.
5. No se incluyen secretos, tokens, contraseñas ni volcados de `.env`.

---

## Informes especiales

| Archivo | Cuándo |
|---|---|
| `schema-legacy.sql` | F0-T1 |
| `tests-legacy.txt` | F0-T1 |
| `schema-final.sql` | F7-T5 |
| `cobertura-rn.md` | F7-T4 |
| `auditoria-final.md` | F7-T6 |
