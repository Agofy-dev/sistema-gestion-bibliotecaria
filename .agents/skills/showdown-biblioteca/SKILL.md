---
name: Showdown Biblioteca Casa Ramos Sucre
description: >
  Graba el video demostrativo del Sistema de Gestión Bibliotecaria Casa Ramos
  Sucre con Playwright: recorrido por los 21 CU, datos creados en vivo, base
  de datos desechable, capítulos en español, anexo de reportes exportados y
  MP4 H.264. Úsala para regenerar el showdown, grabar un walkthrough de la app
  o añadir la sección de exportaciones.
metadata:
  tags: [showdown, playwright, laravel, biblioteca, ffmpeg, demo]
---

# Showdown de la Biblioteca Casa Ramos Sucre

Este proyecto ya tiene un toolkit de grabación en `showdown/`. La app es
Laravel 13 + Blade; el video se graba en Chromium headless con
`page.screencast`, sin narración y sin capturar el escritorio.

> `showdown/` es **toolkit de desarrollo**. No está en `app/`, `routes/`,
> `resources/` ni `public/`, no se carga en runtime y no entra en el build de
> producción. La pantalla de “Exportaciones generadas” es un HTML estático de
> la galería, no una vista del sistema.

## Cuándo usarla

- “Regenera el video demo”, “showdown”, “walkthrough de la app”.
- “Añade la sección de exportaciones al video”.
- Necesitas una demo con datos desde cero para clientes, docs u onboarding.

## Requisitos

- Playwright 1.65+ (`pw` o `~/.config/opencode/playwright`).
- `ffmpeg` y `ffprobe`.
- Una **base de datos desechable** y las credenciales que proporcione el
  usuario, o la conexión que ya esté configurada en `.env`.
- App local servida en `127.0.0.1:8002` apuntando a esa base.

## 1. Base de datos desechable

No asumas un host, puerto, motor ni base concreta. Pregunta al usuario o infiere
la conexión configurada (`.env`, `config/database.php`, variables `DB_*`).

**Nunca** uses una base compartida, staging o producción. Antes de resetear,
confirma que el destino es desechable. Si no puedes determinarlo, **detente y
pregunta**.

```bash
# Opción A: usar la conexión ya configurada en .env (si es una base de demo)
SHOWDOWN_CONFIRM=1 ./showdown/reset-demo-db.sh
```

El script:

1. Exige `SHOWDOWN_CONFIRM=1` y rechaza `APP_ENV=production`.
2. Ejecuta `migrate:fresh` sobre la conexión configurada.
3. Siembra únicamente RBAC: roles, permisos y matriz.
4. Crea un Director bootstrap (`director.demo@example.com`).
5. Deja **0 obras, 0 ejemplares y 0 lecturas**.

No siembres el Lector ni datos de negocio: el Lector se registra **en vivo**
en el capítulo de acceso y el catálogo/donaciones/lecturas se crean en cámara.

## 2. Servir la app contra la base del showdown

Usa las credenciales que te dieron o las ya configuradas. No las imprimas ni
las commitees:

```bash
# Si el usuario te dio credenciales, expórtalas solo en esta sesión:
export DB_CONNECTION=pgsql   # o el motor que corresponda
export DB_HOST=...
export DB_PORT=...
export DB_DATABASE=...
export DB_USERNAME=...
export DB_PASSWORD=...

php artisan serve --host=127.0.0.1 --port=8002
```

Si la conexión ya está en `.env` y es desechable, basta con:

```bash
php artisan serve --host=127.0.0.1 --port=8002
```

Comprueba:

```bash
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8002/login
```

## 3. Grabar el recorrido principal

```bash
node --import ~/.config/opencode/playwright/register.mjs showdown/record-showdown.mjs
```

Salida: `showdown/showdown-raw.webm`.

El guion está basado en `e2e/casos-de-uso.spec.ts` y recorre:

1. **Portada** — Sistema de Gestión Bibliotecaria.
2. **Acceso y registro** — el Lector se registra en vivo, cierra sesión y el
   Director inicia sesión.
3. **Acervo y catálogo** — autor, categoría, obra, ejemplar y búsqueda.
4. **Donaciones** — donante, donación, decisión del Director y ejemplar
   vinculado.
5. **Lectura en sala** — registro, finalización con inspección y disponibilidad.
6. **Incidencias y sanciones** — regla, incidencia, sanción, restricción y
   levantamiento.
7. **Reportes e historial** — descargas PDF/Excel e historial.
8. **Cierre** — 21 CU y trazabilidad.

Reglas de calidad del guion:

- 1440×900, 60 fps, cursor pointer y resaltado.
- Un capítulo por módulo, título en español + una línea de descripción.
- Pausas de 600–900 ms por acción y 1,2–1,5 s tras guardar/navegar.
- `showActions` con `title: 'display: none'`: evita que aparezcan rótulos
  técnicos como `select option locator(...)`.
- No dejar texto a medio escribir: usar `fill()` y esperar el guardado.
- No mostrar banners de cookies, widgets de desarrollo ni secretos.
- La UI debe estar en español. “Snapshot” se traduce como **“Instantánea”**;
  los códigos de permiso visibles usan `Permission::label()`.

## 4. Post-producción del recorrido

```bash
ffmpeg -y -i showdown/showdown-raw.webm \
  -c:v libx264 -preset slow -crf 21 -pix_fmt yuv420p \
  -movflags +faststart "$HOME/Downloads/casa-ramos-sucre-showdown.mp4"
```

## 5. Anexo de exportaciones

El anexo muestra los archivos reales generados por CU-18/CU-19. Se graba aparte
y se concatena; no hace falta regrabar el recorrido.

```bash
# Genera PDF de lecturas, Excel de donaciones e historial en showdown/exportados
php showdown/make-exportables.php

# Sirve la galería estática
python3 -m http.server 8010 --bind 127.0.0.1 --directory showdown/exportados

# Graba el anexo (13 s aprox.)
node --import ~/.config/opencode/playwright/register.mjs showdown/record-exports.mjs
```

El `make-exportables.php` requiere la base del showdown con datos. Ejecútalo
**una vez después del reset**; si lo repites, revisa que no se dupliquen
lecturas de demostración.

Convertir y concatenar:

```bash
ffmpeg -y -i showdown/exports-raw.webm -c:v libx264 -preset slow -crf 21 \
  -pix_fmt yuv420p -movflags +faststart showdown/exports.mp4

printf "file '%s'\nfile '%s'\n" \
  "$HOME/Downloads/casa-ramos-sucre-showdown.mp4" "$PWD/showdown/exports.mp4" \
  > /tmp/showdown-list.txt

ffmpeg -y -f concat -safe 0 -i /tmp/showdown-list.txt -c copy \
  "$HOME/Downloads/casa-ramos-sucre-showdown-final.mp4"
```

La galería usa una imagen PNG de la primera página del PDF (`qlmanage`), porque
el visor PDF de Chromium headless no renderiza dentro de un iframe. Los Excel se
previsualizan como HTML generado con PhpSpreadsheet.

## 6. Verificación obligatoria

```bash
ffprobe -v error \
  -show_entries stream=codec_type,codec_name,width,height,pix_fmt,r_frame_rate \
  -show_entries format=duration,size -of default=nw=1 \
  "$HOME/Downloads/casa-ramos-sucre-showdown-final.mp4"

ffmpeg -y -ss 2   -i "$HOME/Downloads/casa-ramos-sucre-showdown-final.mp4" -frames:v 1 inicio.jpg
ffmpeg -y -ss 130 -i "$HOME/Downloads/casa-ramos-sucre-showdown-final.mp4" -frames:v 1 medio.jpg
ffmpeg -y -ss 260 -i "$HOME/Downloads/casa-ramos-sucre-showdown-final.mp4" -frames:v 1 fin.jpg
```

Debe dar H.264, `yuv420p`, 1440×900, 60 fps, sin audio y duración esperada
(recorrido ≈ 4:08 + anexo ≈ 13 s).

## 7. Limpieza

```bash
# Detener el serve de :8002 y el http.server de :8010
# Eliminar la base desechable con la herramienta del proveedor que indique el usuario.
rm -f showdown/showdown-raw.webm showdown/exports-raw.webm showdown/exports.mp4
```

No borres `showdown/exportados/` si quieres conservar la galería y los archivos
del anexo. No toques bases que no sean la copia desechable del showdown.

## Problemas conocidos

| Síntoma | Causa / solución |
|---|---|
| Rótulos técnicos en el video | `showActions` con título visible; usar `title: 'display: none'` |
| PDF en blanco en el anexo | Chromium headless no renderiza PDF en iframe; usar PNG de la primera página |
| Cabecera del Excel en blanco | Evitar `tr:nth-child(even) td` sobre la tabla del preview; el header es una fila más |
| Lecturas duplicadas en el PDF | `make-exportables.php` ejecutado dos veces; resetear la base y ejecutarlo una vez |
| El video sale lentísimo | `showActions.duration` alto; usar 750–900 ms |
| WebM truncado | Falta `await page.screencast.stop()` antes de cerrar el navegador |
| La app apunta a otra base | Revisa que el serve de :8002 use las `DB_*` de la base desechable y no la de desarrollo |
| Aparece “Snapshot” en la app | La UI debe decir “Instantánea”; el video viejo no se regraba por este cambio |

## Archivos de referencia

- `showdown/README.md` — comandos completos.
- `showdown/record-showdown.mjs` — recorrido principal.
- `showdown/record-exports.mjs` — anexo de exportaciones.
- `showdown/make-exportables.php` — PDF/XLSX reales + previews.
- `showdown/reset-demo-db.sh` — reset de la base desechable configurada.
- `e2e/casos-de-uso.spec.ts` — guion funcional de los 21 CU.
