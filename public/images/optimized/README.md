# Variantes optimizadas de imágenes institucionales

Derivados WebP de los originales de `public/images/`. Los archivos originales
**no se modificaron ni se eliminan**: siguen siendo la fuente de verdad. Las
vistas institucionales principales ya consumen estos derivados; se conservan
los originales como respaldo y material de regeneración.

| Archivo | Dimensiones | Peso | Origen | Uso previsto |
|---|---|---|---|---|
| `logo-casa-ramos-sucre.webp` | 256×264 | 15 KB | `LOGO-CASA-RAMOS-SUCRE.png` (1008×1041) | Logotipo en barra de navegación / pie |
| `logo-casa-ramos-sucre-recortado.webp` | 256×175 | 18 KB | igual, recortado a 792×541 | Lockup solo-texto, sin margen ni destello |
| `escudo-udo.webp` | 128×128 | 6 KB | `Escudo-UDO.png` (1024×1024) | Emblema UDO en encabezados |
| `fachada-casa-ramos-sucre.webp` | 1392×752 | 61 KB | `layout-sin-marca-de-agua.png` (1392×752) | Fondo del layout de invitados / hero |
| `retrato-ramos-sucre.webp` | 400×504 | 11 KB | `Fotografia-Ramos-Sucre.jpg` (437×550) | Retrato en bloque biográfico |

## Regeneración

Requiere ImageMagick (`magick`) y `cwebp` (libwebp). Ejecutar desde `public/images/`.

```bash
# Logotipo (near-lossless: preserva los trazos finos de la script)
magick LOGO-CASA-RAMOS-SUCRE.png -filter Lanczos -resize 256x264! /tmp/logo-256.png
cwebp -metadata none -lossless -near_lossless 40 -m 6 /tmp/logo-256.png \
  -o optimized/logo-casa-ramos-sucre.webp

# Logotipo recortado
magick LOGO-CASA-RAMOS-SUCRE.png -fuzz 4% -trim +repage \
  -filter Lanczos -resize 256x175! /tmp/logotrim-256.png
cwebp -metadata none -lossless -near_lossless 40 -m 6 /tmp/logotrim-256.png \
  -o optimized/logo-casa-ramos-sucre-recortado.webp

# Escudo UDO
cwebp -metadata none -resize 128 128 -q 92 -m 6 -sharp_yuv Escudo-UDO.png \
  -o optimized/escudo-udo.webp

# Fachada (sin reescalado: el original ya mide 1392 px de ancho)
cwebp -metadata none -q 80 -m 6 -sharp_yuv layout-sin-marca-de-agua.png \
  -o optimized/fachada-casa-ramos-sucre.webp

# Retrato
cwebp -metadata none -resize 400 0 -q 82 -m 6 -sharp_yuv Fotografia-Ramos-Sucre.jpg \
  -o optimized/retrato-ramos-sucre.webp
```

## Notas

- Los originales tienen canal alfa **opaco** (alpha medio = 1.0); el fondo crema
  del logotipo y el blanco del escudo forman parte de la imagen. Los derivados no
  incluyen transparencia y no se intentó recorte de fondo.
- `logo-casa-ramos-sucre-recortado.webp` recorta además el destello decorativo de
  la esquina inferior derecha; es un lockup estrictamente tipográfico.
- No se generó variante de `Fotografia-Casa-Ramos-Sucre-Sin-marca-de-agua.png`
  (fachada cuadrada de 1024×1024): falta decidir cuál de las dos fotografías de
  fachada es la canónica antes de optimizarla.
