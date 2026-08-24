# Contexto del Proyecto: Sistema de Gestión Bibliotecaria - Casa Ramos Sucre

## Visión General
Este proyecto es un **Sistema de Gestión Bibliotecaria, Control de Inventario y Préstamos** para la **Casa Ramos Sucre**, desarrollado sobre el marco de trabajo **Laravel**.

## Stack Tecnológico
- **Backend:** PHP 8.x, Laravel Framework.
- **Base de Datos:** PostgreSQL.
- **Frontend:** Blade Templates, Tailwind CSS, Vite.
- **Aseguramiento de Calidad:** Playwright para auditorías del DOM y pruebas e2e en navegador headless.
- **Entorno:** Linux Fedora Workstation / Servidor local (`http://127.0.0.1:8000`).

## Reglas de Desarrollo e Indicaciones para el Agente (OpenCode)

### 1. Convenciones de Código Backend (PHP / Laravel)
- **Tipado Estricto:** Utiliza retornos de tipo explícitos y argumentos tipados en métodos de Controladores, Modelos y Servicios.
- **Modelos y ORM:** Mantenga relaciones Eloquent claras y explícitas (`hasMany`, `belongsTo`, etc.).
- **Validación:** Priorice el uso de *Form Requests* personalizados (`php artisan make:request`) para validar entradas de usuario antes de procesarlas en controladores.

### 2. Convenciones de Frontend (Blade & Tailwind)
- Modifica vistas específicas dentro de `resources/views/` asegurando el respeto a los layouts existentes.
- Utiliza clases utilitarias de Tailwind CSS para mantener un diseño adaptativo, limpio y consistente.

### 3. Base de Datos y Migraciones
- Cada cambio en la estructura de base de datos debe ser reflejado en una migración declarativa (`database/migrations/`).
- Mantén nombres de tablas y columnas en español o inglés siguiendo estrictamente la convención pluralizada de Laravel.

### 4. Flujo de Trabajo y Pruebas
- Antes de confirmar cambios en vistas o controladores, puedes hacer uso de la habilidad `playwright-browser` para verificar el estado de las rutas localmente.
- Reporta cualquier fallo de servidor (HTTP 500), sintaxis PHP o de consola JavaScript inmediatamente.
