# Showdown de la app

> **Toolkit de desarrollo, no parte de la aplicación.** Vive en `showdown/`,
> fuera de `app/`, `routes/`, `resources/` y `public/`; no se carga en runtime
> ni entra en el build de producción. Sirve para regenerar el video demo.

Video demostrativo sin narración, grabado con `page.screencast` de Playwright
sobre una base de datos **desechable**. Usa las credenciales que te proporcione
el usuario o la conexión que ya esté configurada; no asumas un motor, host ni
base concreta.

## Preparación

Apunta `DB_*` a una base desechable (o usa la que ya esté configurada) y
confirma el reset:

```bash
SHOWDOWN_CONFIRM=1 ./showdown/reset-demo-db.sh
```

El script ejecuta `migrate:fresh` sobre la conexión Laravel actual, siembra solo
RBAC y crea el Director bootstrap. **Borra todos los datos de esa base**: no lo
ejecutes contra staging o producción.

La base queda con 1 Director y 0 obras/ejemplares. El Lector de la demo se
**registra en vivo** durante el capítulo de acceso.

## Grabación

```bash
# Servidor apuntando a la base desechable (8002)
export DB_CONNECTION=... DB_HOST=... DB_PORT=... \
       DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
php artisan serve --host=127.0.0.1 --port=8002

node --import ~/.config/opencode/playwright/register.mjs showdown/record-showdown.mjs
```

Salida: `showdown/showdown-raw.webm`.

## Post-producción

```bash
ffmpeg -y -i showdown/showdown-raw.webm \
  -c:v libx264 -preset slow -crf 21 -pix_fmt yuv420p \
  -movflags +faststart ~/Downloads/casa-ramos-sucre-showdown.mp4
```

## Anexo de exportaciones

El video incluye un anexo con los archivos reales generados por CU-18/CU-19.

```bash
# 1. Generar los reportes desde la base del showdown
php showdown/make-exportables.php

# 2. Servir la galería y grabar el anexo
python3 -m http.server 8010 --directory showdown/exportados
node --import ~/.config/opencode/playwright/register.mjs showdown/record-exports.mjs

# 3. Convertir y concatenar con el video principal
ffmpeg -y -i showdown/exports-raw.webm -c:v libx264 -preset slow -crf 21 \
  -pix_fmt yuv420p -movflags +faststart showdown/exports.mp4
printf "file '%s'\nfile '%s'\n" "$HOME/Downloads/casa-ramos-sucre-showdown.mp4" \
  "$PWD/showdown/exports.mp4" > /tmp/showdown-list.txt
ffmpeg -y -f concat -safe 0 -i /tmp/showdown-list.txt -c copy \
  "$HOME/Downloads/casa-ramos-sucre-showdown-final.mp4"
```

## Verificación

```bash
ffprobe -v error \
  -show_entries stream=codec_type,codec_name,width,height,pix_fmt \
  -show_entries format=duration -of default=nw=1 \
  ~/Downloads/casa-ramos-sucre-showdown-final.mp4

ffmpeg -y -ss 2   -i ~/Downloads/casa-ramos-sucre-showdown-final.mp4 -frames:v 1 inicio.jpg
ffmpeg -y -ss 130 -i ~/Downloads/casa-ramos-sucre-showdown-final.mp4 -frames:v 1 medio.jpg
ffmpeg -y -ss 260 -i ~/Downloads/casa-ramos-sucre-showdown-final.mp4 -frames:v 1 fin.jpg
```

## Limpieza

```bash
# detener el serve de :8002 y el http.server de :8010
# eliminar la base desechable con la herramienta del proveedor que indique el usuario
rm -f showdown/showdown-raw.webm showdown/exports-raw.webm showdown/exports.mp4
```

## Credenciales demo

- Director bootstrap: `director.demo@example.com` / `Demo-Director-2026!`
- Lector: se crea en vivo con `lectora.demo@example.com`.

Son datos ficticios de demostración; no hay información personal real.
