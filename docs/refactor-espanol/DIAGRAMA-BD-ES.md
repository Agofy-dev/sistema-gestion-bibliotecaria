# Diagrama de base de datos en español — Casa Ramos Sucre

> **Estado:** vigente desde F9 (2026-11-30).
> **Fuente:** migraciones españolas y `docs/rewrite/informes/schema-final.sql`.
> **Alcance:** 21 tablas de negocio + 3 vistas. Las 9 tablas de framework se
> omiten por ser contratos de Laravel (`sessions`, `cache`, `jobs`, etc.).
> **Histórico:** los PNG `ER_Modelo_Logico_v1_0_1`, `DIAGRAMA_BASE_DE_DATOS...`
> y `Diagrama_ER_Modelo_Conceptual_v1_2` conservan los nombres ingleses
> anteriores a ADR-0004. Este documento los sustituye para el esquema vigente.

---

## 1. Modelo entidad-relación

```mermaid
erDiagram
    ROLES ||--o{ USUARIOS : asigna
    ROLES ||--o{ ROL_PERMISO : agrupa
    PERMISOS ||--o{ ROL_PERMISO : concede

    AUTORES ||--o{ AUTOR_LIBRO : escribe
    LIBROS ||--o{ AUTOR_LIBRO : tiene
    CATEGORIAS_LIBRO ||--o{ LIBRO_CATEGORIA : clasifica
    LIBROS ||--o{ LIBRO_CATEGORIA : pertenece
    COLECCIONES_LIBRO ||--o{ LIBRO_COLECCION : agrupa
    LIBROS ||--o{ LIBRO_COLECCION : integra
    LIBROS ||--o{ EJEMPLARES : posee

    DONANTES ||--o{ DONACIONES : realiza
    DONACIONES ||--o{ EJEMPLARES : ingresa

    USUARIOS ||--o{ LECTURAS : lee
    EJEMPLARES ||--o{ LECTURAS : se_lee
    LECTURAS ||--o{ INSPECCIONES : inspecciona
    INSPECCIONES ||--o| INSPECCIONES : corrige

    USUARIOS ||--o{ INCIDENCIAS : protagoniza
    LECTURAS ||--o{ INCIDENCIAS : origina
    EJEMPLARES ||--o{ INCIDENCIAS : afecta
    INCIDENCIAS ||--o| SANCIONES : genera

    REGLAS_SANCION ||--o{ SANCIONES : fundamenta
    REGLAS_SANCION ||--o{ REGLA_SANCION_PERMISO : restringe
    PERMISOS ||--o{ REGLA_SANCION_PERMISO : afecta
    SANCIONES ||--o{ SANCION_PERMISO : retira
    PERMISOS ||--o{ SANCION_PERMISO : afecta

    USUARIOS {
        bigint id PK
        varchar primer_nombre
        varchar segundo_nombre
        varchar primer_apellido
        varchar segundo_apellido
        varchar cedula UK
        varchar telefono
        varchar email UK
        bigint rol_id FK
        varchar estado
        timestamp deleted_at
    }
    ROLES {
        bigint id PK
        varchar nombre UK
        varchar descripcion
        timestamp deleted_at
    }
    PERMISOS {
        bigint id PK
        varchar codigo UK
        varchar descripcion
    }
    ROL_PERMISO {
        bigint rol_id PK,FK
        bigint permiso_id PK,FK
    }
    AUTORES {
        bigint id PK
        varchar nombre
        timestamp deleted_at
    }
    AUTOR_LIBRO {
        bigint autor_id PK,FK
        bigint libro_id PK,FK
    }
    CATEGORIAS_LIBRO {
        bigint id PK
        varchar nombre UK
        varchar descripcion
        timestamp deleted_at
    }
    LIBRO_CATEGORIA {
        bigint libro_id PK,FK
        bigint categoria_libro_id PK,FK
    }
    COLECCIONES_LIBRO {
        bigint id PK
        varchar nombre UK
        varchar descripcion
        timestamp deleted_at
    }
    LIBRO_COLECCION {
        bigint libro_id PK,FK
        bigint coleccion_libro_id PK,FK
    }
    LIBROS {
        bigint id PK
        varchar titulo
        varchar isbn
        varchar editorial
        smallint anio_publicacion
        varchar imagen_portada
        timestamp deleted_at
    }
    EJEMPLARES {
        bigint id PK
        bigint libro_id FK
        varchar codigo_barras UK
        boolean es_restringido
        varchar estado_operativo
        bigint donacion_id FK
        timestamp deleted_at
    }
    DONANTES {
        bigint id PK
        varchar nombre
        varchar tipo_donante
        varchar telefono
        varchar correo
        timestamp deleted_at
    }
    DONACIONES {
        bigint id PK
        bigint donante_id FK
        bigint registrado_por_id FK
        varchar tipo_donacion
        timestamp recibida_en
        numeric monto
        varchar moneda
        varchar estado
        bigint decidido_por_id FK
        timestamp decidida_en
    }
    LECTURAS {
        bigint id PK
        bigint lector_id FK
        bigint ejemplar_id FK
        bigint registrado_por_id FK
        timestamp iniciada_en
        timestamp finalizada_en
    }
    INSPECCIONES {
        bigint id PK
        bigint lectura_id FK
        bigint inspeccionado_por_id FK
        timestamp inspeccionada_en
        varchar resultado
        bigint corrige_inspeccion_id FK
    }
    INCIDENCIAS {
        bigint id PK
        bigint lector_id FK
        bigint registrado_por_id FK
        timestamp ocurrida_en
        text descripcion
        bigint lectura_id FK
        bigint ejemplar_id FK
        varchar estado
    }
    REGLAS_SANCION {
        bigint id PK
        varchar conducta
        varchar gravedad
        varchar tipo_medida
        smallint dias_duracion
        boolean activa
    }
    REGLA_SANCION_PERMISO {
        bigint regla_sancion_id PK,FK
        bigint permiso_id PK,FK
    }
    SANCIONES {
        bigint id PK
        bigint incidencia_id FK
        bigint regla_sancion_id FK
        bigint decidido_por_id FK
        timestamp aplicada_en
        varchar estado
        timestamp vence_en
        timestamp cerrada_en
        bigint cerrado_por_id FK
        varchar conducta_instantanea
        varchar gravedad_instantanea
        varchar medida_instantanea
        smallint dias_duracion_instantanea
    }
    SANCION_PERMISO {
        bigint sancion_id PK,FK
        bigint permiso_id PK,FK
    }
```

## 2. Tablas

| Tabla | Propósito |
|---|---|
| `usuarios` | Identidad, cédula, teléfono de contacto, credenciales Auth, rol y estado |
| `roles` | Roles fijos `lector`, `bibliotecario`, `director` |
| `permisos` | 19 códigos de autorización |
| `rol_permiso` | Matriz rol → permiso |
| `autores` | Autores del catálogo |
| `autor_libro` | N:M autor ↔ libro |
| `categorias_libro` | Categorías bibliográficas |
| `libro_categoria` | N:M libro ↔ categoría |
| `colecciones_libro` | Colecciones bibliográficas |
| `libro_coleccion` | N:M libro ↔ colección |
| `libros` | Obras bibliográficas |
| `ejemplares` | Copias físicas, código de barras y estado operativo |
| `donantes` | Personas naturales o jurídicas |
| `donaciones` | Recepción y decisión de donaciones |
| `lecturas` | Lectura en sala (activa/finalizada) |
| `inspecciones` | Inspección física obligatoria y corrección única |
| `incidencias` | Hechos que pueden derivar en sanción |
| `reglas_sancion` | Conducta, gravedad, medida y duración |
| `regla_sancion_permiso` | Permisos que restringe cada regla |
| `sanciones` | Sanción aplicada con instantáneas de la regla |
| `sancion_permiso` | Permisos restringidos por la sanción |

## 3. Vistas

| Vista | Propósito |
|---|---|
| `v_estado_ejemplar` | Condición física, lectura activa y disponibilidad derivadas |
| `v_inspecciones_validas` | Inspecciones que ninguna otra corrige |
| `v_restricciones_activas` | Permisos retirados por sanciones `VIGENTE` |

## 4. Reglas de integridad destacadas

- Una sola lectura activa por lector y por ejemplar (índices únicos parciales).
- Una inspección solo puede corregirse una vez y dentro de la misma lectura.
- Una incidencia genera como máximo una sanción (`incidencia_id` único).
- `CHECK` de dominio para estados, tipos, gravedades, medidas, monedas y cierre.
- FKs con `ON DELETE`/`ON UPDATE` explícitos según el diccionario.

## 5. Cómo regenerar

```bash
php artisan migrate:fresh --seed
pg_dump --schema-only --no-owner --no-privileges ... > docs/rewrite/informes/schema-final.sql
```

En este Mac sin PostgreSQL, `schema-final.sql` es un snapshot SQLite con las 3
vistas PostgreSQL anexadas. El dump canónico de PostgreSQL queda pendiente.
