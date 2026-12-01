# Normativa congelada

> Copias de los documentos que gobiernan el rewrite. **No se editan a mano**
> para hacer pasar el código: si cambia la fuente, se reemplaza el archivo
> completo y se registra aquí.

---

## 1. Procedencia y versiones

| Archivo | Origen | Versión | Fecha | Estado |
|---|---|---|---|---|
| [`RF.md`](RF.md) | `~/jesusu/md/RF_Casi-Perfecto.md` | **1.5.4** | 2026-11-26 | En revisión; incorpora D1–D20 |
| [`RN.md`](RN.md) | `~/jesusu/md/RN.md` | **0.3** | — | Confirmada la mayoría; 6 puntos por precisar |
| [`RNF.md`](RNF.md) | `~/jesusu/md/RNF.md` | **0.6** | — | Alineada con RN v0.3 |
| [`diccionario-de-datos.md`](diccionario-de-datos.md) | `Diccionario_de_Datos_Casa_Ramos_Sucre_v1_1.docx` | **1.1** | — | Derivado del Diagrama de BD v1.2 |
| `fuente-diagramas/` | `~/jesusu/Diagramas-CU-Clases-ER-DB-drawio-xml/` | — | — | Fuentes editables |

Diagramas PNG versionados en
[`docs/diagramas-CU-Clases-ER-DB-png/`](../../diagramas-CU-Clases-ER-DB-png):

| Diagrama | Archivo | Versión |
|---|---|---|
| Casos de uso | `Diagrama De Casos De Usos.drawio.png` | 21 CU + CU-A01 |
| Clases | `diagrama de clases v4.7.drawio.png` | 4.7 |
| ER conceptual | `Diagrama_ER_Modelo_Conceptual_v1_2.drawio.png` | 1.2 |
| ER lógico | `ER_Modelo_Logico_v1_0_1.drawio.png` | 1.0.1 |
| Base de datos | `DIAGRAMA_BASE_DE_DATOS_CASA_RAMOS_SUCRE_v1_2.drawio.png` | 1.2 |

---

## 2. Precedencia

Ante conflicto:

1. **RF v1.5.4** (qué debe hacer el sistema).
2. **RN v0.3** (reglas de negocio).
3. **RNF v0.6** (calidad y restricciones técnicas).
4. **Diccionario v1.1 / Diagrama de BD v1.2** (estructura de datos).
5. Diagramas de clases y CU (vocabulario y actores).

Si el conflicto es entre RF y diagrama, gana el **RF**. Si es entre diccionario
y diagrama, gana el **diccionario** (es la lectura detallada del diagrama).

---

## 3. Qué está superado

Estos documentos **no** son normativos y no deben citarse como fuente:

- `docs/ANALISIS_TECNICO_LARAVEL_CASA_RAMOS_SUCRE.md`: auditoría del código
  legacy. Acepta `transactions` como lectura y describe un modelo que el RF
  v1.5.4 ya no contempla.
- `sistema-gestion-bibliotecaria.sql`: volcado obsoleto de 12 tablas.
- Los informes de `docs/rewrite/informes/`: evidencia de ejecución, no norma.

---

## 4. Cómo actualizar una copia

1. Confirmar con el dueño que hay una versión nueva.
2. Reemplazar el archivo completo (`RF.md`, `RN.md`, `RNF.md` o el diccionario).
3. Actualizar la tabla de §1 (versión y fecha).
4. Anotar el cambio en
   [`07-registro-de-progreso.md`](../07-registro-de-progreso.md) como decisión.
5. Revisar si alguna tarea del tablero queda obsoleta y marcarla `[!]`.
6. Commit `docs(rewrite): actualizar normativa a vX.Y`.

**Prohibido:** editar la normativa para que coincida con una implementación
existente. El código se adapta a la norma, no al revés.

---

## 5. El diccionario de datos

`diccionario-de-datos.md` es una **normalización** del `.docx` v1.1 y del
diagrama de BD v1.2:

- mismas tablas, columnas, tipos y restricciones;
- formato legible para agentes (bloques de columnas y reglas);
- incluye los dominios (`CHECK`) y las reglas condicionales.

Si el `.docx` y el diagrama difieren, se anota la diferencia en el propio
diccionario y se pregunta. No se elige en silencio.

---

## 6. Fuentes originales (solo lectura)

En esta máquina, las fuentes viven fuera del repo:

```text
/Users/alpha/jesusu/md/RF_Casi-Perfecto.md
/Users/alpha/jesusu/md/RN.md
/Users/alpha/jesusu/md/RNF.md
/Users/alpha/jesusu/docx-cap4/Diccionario_de_Datos_Casa_Ramos_Sucre_v1_1.docx
/Users/alpha/jesusu/Diagramas-CU-Clases-ER-DB-drawio-xml/
```

Las copias de esta carpeta son las que usa el equipo. Las originales solo se
consultan para verificar que la copia está al día.
