# Scripts de Utilidad

Scripts de Playwright para verificaciones automatizadas del proyecto.

## Requisitos

- Node.js instalado
- Playwright instalado globalmente: `npm install -g playwright`
- Servidor Laravel corriendo: `composer dev`

## Scripts Disponibles

### verify-route.sh

Verifica que una ruta cargue correctamente sin errores de JavaScript.

```bash
./scripts/verify-route.sh /users
./scripts/verify-route.sh /login
```

**Salida:** HTTP status, título de página, errores JS detectados.

### test-interaction.sh

Simula interacciones en una página (click, fill, type, select).

```bash
# Llenar un campo
./scripts/test-interaction.sh /login "input[name='email']" "fill" "test@email.com"

# Hacer click
./scripts/test-interaction.sh /login "button[type='submit']" "click"

# Seleccionar opción
./scripts/test-interaction.sh /users/create "select[name='role_id']" "select" "2"
```

**Acciones disponibles:** `click`, `fill`, `type`, `select`

### verify-styles.sh

Verifica que los estilos Tailwind se apliquen correctamente (paleta sepia, font-serif, etc.).

```bash
./scripts/verify-styles.sh
./scripts/verify-styles.sh /users
```

**Salida:** Verificación de clases CSS, colores sepia, enlaces CSS.

## Detección de Playwright

Los scripts detectan automáticamente la ubicación de Playwright:
1. Primero busca en `node_modules/playwright/` (instalación local)
2. Luego en la ruta global de npm (`npm root -g`)
3. Si no lo encuentra, muestra error y sugiere instalarlo

## Notas

- Todos los scripts asumen que el servidor corre en `http://127.0.0.1:8000`
- Los scripts usan Playwright en modo headless (navegador invisible)
- Para ver preview visual, usar el skill `playwright-browser` o `zenbu-workflow`
