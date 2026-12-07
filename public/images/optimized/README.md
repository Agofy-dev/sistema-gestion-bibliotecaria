# Variantes optimizadas de imágenes institucionales

Derivados WebP de los originales de `public/images/`. Los archivos originales
**no se modificaron ni se eliminan**: siguen siendo la fuente de verdad. Las
vistas institucionales principales ya consumen estos derivados; se conservan
los originales como respaldo y material de regeneración.

| Archivo | Dimensiones | Peso | Origen | Uso previsto |
|---|---|---|---|---|
| `logo-casa-ramos-sucre.webp` | 256×264 | 15 KB | `LOGO-CASA-RAMOS-SUCRE.png` (1008×1041) | Logotipo en barra de navegación / pie |
| `logo-casa-ramos-sucre-recortado-claro.webp` | 256×175 | 13 KB | `LOGO-CASA-RAMOS-SUCRE-BLANCO.jpeg` (1008×1041) | Lockup solo-texto de la portada, con fondo `#faf7ef` |
| `logo-casa-ramos-sucre-recortado-transparente.webp` | 256×175 | 23 KB | `LOGO-CASA-RAMOS-SUCRE.png` (1008×1041) | Wordmark transparente en Inicio y barra lateral |
| `escudo-udo.webp` | 128×128 | 6 KB | `Escudo-UDO.png` (1024×1024) | Emblema UDO en encabezados |
| `fachada-casa-ramos-sucre.webp` | 1392×752 | 61 KB | `layout-sin-marca-de-agua.png` (1392×752) | Fondo del layout de invitados / hero |
| `retrato-ramos-sucre.webp` | 400×504 | 11 KB | `Fotografia-Ramos-Sucre.jpg` (437×550) | Retrato en bloque biográfico |
| `biblioteca-ramos-sucre.jpg` | 640×800 | 119 KB | aportada directamente (sin original en el repositorio) | Fotografía de la sala en «La Casa y su acervo» |

## Regeneración

Requiere ImageMagick (`magick`) y `cwebp` (libwebp). Ejecutar desde `public/images/`.

```bash
# Logotipo (near-lossless: preserva los trazos finos de la script)
magick LOGO-CASA-RAMOS-SUCRE.png -filter Lanczos -resize 256x264! /tmp/logo-256.png
cwebp -metadata none -lossless -near_lossless 40 -m 6 /tmp/logo-256.png \
  -o optimized/logo-casa-ramos-sucre.webp

# Logotipo recortado para la portada (fondo pergamino del header)
magick LOGO-CASA-RAMOS-SUCRE-BLANCO.jpeg -crop 792x541+134+200 +repage \
  -filter Mitchell -resize 256x175! \
  -fuzz 12% -fill '#faf7ef' -opaque '#ffffff' /tmp/logotrim-256.png
magick /tmp/logotrim-256.png -strip -define webp:lossless=true \
  -define webp:method=6 \
  optimized/logo-casa-ramos-sucre-recortado-claro.webp

# Logotipo recortado transparente para Inicio y barra lateral
magick LOGO-CASA-RAMOS-SUCRE.png -crop 792x541+134+200 +repage \
  -fuzz 10% -transparent '#efe9d1' \
  -filter Mitchell -resize 256x175! /tmp/logotrim-transparente.png
magick /tmp/logotrim-transparente.png -strip -define webp:lossless=true \
  -define webp:method=6 \
  optimized/logo-casa-ramos-sucre-recortado-transparente.webp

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
  del logotipo y el blanco del escudo forman parte de la imagen. Los derivados
  del logotipo completo y del escudo no incluyen transparencia.
- `logo-casa-ramos-sucre-recortado-claro.webp` parte del JPEG con fondo blanco,
  recorta únicamente el wordmark (excluye el destello inferior derecho) y
  sustituye el blanco por `#faf7ef` para igualar el `bg-parchment` del header.
- `logo-casa-ramos-sucre-recortado-transparente.webp` parte del PNG lossless,
  conserva el canal alfa y se compone directamente sobre `paper` o `parchment`
  sin el disco crema del logotipo completo. También excluye el destello.
- Ambas variantes recortadas se generan con ImageMagick; no requieren `cwebp`.
- `biblioteca-ramos-sucre.jpg` se incorporó directamente como JPG 640×800; no
  pasó por el pipeline de `cwebp` y se conserva por no existir un original en
  `public/images/`. Conviene migrarla a WebP cuando aparezca la fuente.
- No se generó variante de `Fotografia-Casa-Ramos-Sucre-Sin-marca-de-agua.png`
  (fachada cuadrada de 1024×1024): falta decidir cuál de las dos fotografías de
  fachada es la canónica antes de optimizarla.
