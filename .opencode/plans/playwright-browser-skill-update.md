# Plan: Actualizar Skill playwright-browser (GENÉRICO)

## Objetivo
Reemplazar el skill `playwright-browser` existente con una versión mejorada y **GENÉRICA** que:
1. Funcione con **CUALQUIER URL** del proyecto (no hardcodea rutas)
2. Sea **adaptable** a cambios futuros (nuevas rutas, eliminación, modificaciones)
3. Use Playwright para verificaciones lógicas
4. Use VSCode Simple Browser para preview visual
5. Explique los pasos al humano para que los replique manualmente

## Cambios en keybindings.json

Agregar atajo personalizado para abrir Simple Browser:
```json
{
  "key": "ctrl+shift+b",
  "command": "simpleBrowser.show",
  "args": "http://127.0.0.1:8000"
}
```

## Contenido del Nuevo SKILL.md

### 1. Frontmatter
```yaml
---
name: playwright-browser
description: Playwright para verificaciones lógicas + VSCode Simple Browser para preview visual. Ejecuta tests automáticos y muestra los pasos para que el humano los refuerce visualmente.
---
```

### 2. Secciones Principales

#### Qué hace esta habilidad
- Playwright ejecuta tests lógicos (HTTP, errores JS, DOM, interacciones)
- VSCode Simple Browser muestra la vista visual
- El skill explica los pasos para que el humano los replique

#### Cuándo usarla
1. Verificar que una ruta carga correctamente
2. Probar interacciones de formularios
3. Detectar errores de JavaScript
4. Confirmar estilos Tailwind

#### Arquitectura
```
Playwright (verifica) → Simple Browser (muestra)
       ↓                      ↓
  Control automático    Manual (humano)
```

#### Flujo de Trabajo

**Fase 1: Pre-Flight**
```bash
curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8000
```

**Fase 2: Test con Playwright**
```bash
./scripts/verify-route.sh /login
```

**Fase 3: Instrucciones al Humano**
```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📋 PASOS PARA SIMPLE BROWSER:
1. Presiona Ctrl+Shift+B (abre Simple Browser)
2. URL: http://127.0.0.1:8000/login
3. Verifica: [descripción de lo que debe ver]
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
```

**Fase 4: Refuerzo Visual**
El humano replica lo que Playwright verificó en Simple Browser.

### 3. Scripts de Utilidad

#### verify-route.sh
```bash
./scripts/verify-route.sh /ruta
```

#### test-interaction.sh
```bash
./scripts/test-interaction.sh /ruta "selector" "acción" "valor"
```

#### verify-styles.sh
```bash
./scripts/verify-styles.sh /ruta
```

### 4. Atajos de Teclado

| Atajo | Acción |
|-------|--------|
| `Ctrl+Shift+B` | Abrir Simple Browser |
| `Ctrl+Shift+P` → `Simple Browser: Show` | Abrir con URL |
| `Ctrl+Alt+/` | Navegador integrado |

### 5. Formato de Mensaje al Humano

Después de cada test:
```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📋 PASOS PARA SIMPLE BROWSER:
1. Presiona Ctrl+Shift+B
2. Navega a: http://127.0.0.1:8000/[RUTA]
3. Verifica: [lo que Playwright comprobó]
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
```

### 6. Ejemplo de Flujo Completo

```
1. ./scripts/verify-route.sh /login
   ✅ Playwright: STATUS 200, sin errores JS
   
   📋 PASOS PARA SIMPLE BROWSER:
   1. Presiona Ctrl+Shift+B
   2. Navega a: http://127.0.0.1:8000/login
   3. Verifica: Página de login visible con formulario

2. ./scripts/test-interaction.sh /login "input[name='email']" "fill" "test@email.com"
   ✅ Playwright: Campo email llenado
   
   📋 PASOS PARA SIMPLE BROWSER:
   1. Presiona Ctrl+Shift+B
   2. Navega a: http://127.0.0.1:8000/login
   3. Verifica: Campo email muestra "test@email.com"

3. ./scripts/test-interaction.sh /login "button[type='submit']" "click"
   ✅ Playwright: Formulario enviado, redirect a /dashboard
   
   📋 PASOS PARA SIMPLE BROWSER:
   1. Presiona Ctrl+Shift+B
   2. Navega a: http://127.0.0.1:8000/dashboard
   3. Verifica: Dashboard visible con mensaje de bienvenida
```

## Enfoque Genérico (Adaptable a Cambios)

### Principios Diseño

1. **NO hardcodear rutas** - El skill funciona con cualquier URL
2. **Parámetros dinámicos** - El usuario proporciona la ruta a verificar
3. **Auto-descubrimiento** - Los scripts detectan la estructura de la página
4. **Adaptable** - Funciona sin importar si hay rutas nuevas o modificadas

### Cómo Funciona

```
Usuario: "Verifica /users/create"
    ↓
Playwright: Ejecuta test en /users/create
    ↓
Skill: Muestra instrucciones para Simple Browser
    ↓
Humano: Abre Simple Browser y verifica visualmente
```

## Implementación

### Paso 1: Crear keybindings.json personalizado
Ubicación: `~/.config/Code/User/keybindings.json`

Contenido a agregar:
```json
{
  "key": "ctrl+shift+b",
  "command": "simpleBrowser.show",
  "args": "http://127.0.0.1:8000"
}
```

### Paso 2: Actualizar SKILL.md
Ubicación: `~/.config/opencode/skills/playwright-browser/SKILL.md`

Reemplazar contenido con la nueva versión mejorada y genérica.

### Paso 3: Verificar scripts existentes
Los scripts en `scripts/` ya son genéricos:
- `verify-route.sh` - Acepta cualquier ruta como parámetro
- `test-interaction.sh` - Acepta ruta, selector, acción, valor
- `verify-styles.sh` - Acepta ruta opcional

### Paso 4: Probar flujo
1. Ejecutar test con cualquier ruta: `./scripts/verify-route.sh /authors/create`
2. Verificar que se muestran las instrucciones
3. Abrir Simple Browser con Ctrl+Shift+B
4. Confirmar que la página se muestra correctamente

## Notas Técnicas

1. **Playwright path**: `/home/angel-ocque/.npm-global/lib/node_modules/playwright`
2. **Simple Browser command**: `simpleBrowser.show`
3. **Atajo personalizado**: `Ctrl+Shift+B`
4. **Servidor Laravel**: `http://127.0.0.1:8000`

## Limitaciones

1. Simple Browser no se puede controlar programáticamente
2. El humano debe navegar manualmente
3. Las sesiones de auth no se comparten entre Playwright y Simple Browser
