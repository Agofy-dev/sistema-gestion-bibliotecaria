# ADR · Registro de decisiones de arquitectura

> Cada decisión que cambia el alcance, el esquema o una regla de negocio se
> escribe aquí **antes** de ejecutarla. Un ADR aprobado es la única forma de
> desviarse del diccionario o del RF.

---

## Índice

| ADR | Título | Estado | Fecha |
|---|---|---|---|
| [0001](0001-alcance-del-rewrite.md) | Alcance y decisiones del rewrite | Aprobado (D3 reemplazado por 0004) | 2026-11-29 |
| [0002](0002-paleta-institucional-oficial.md) | Paleta institucional oficial | Aprobado (neutrales ajustados por 0003) | 2026-11-29 |
| [0003](0003-neutrales-definitivos.md) | Neutrales definitivos de la paleta | Aprobado | 2026-11-29 |
| [0004](0004-idioma-espanol.md) | Idioma del código: español | Aprobado | 2026-11-30 |
| [0005](0005-telefono-usuarios.md) | Teléfono de contacto del usuario | Aprobado | 2026-12-01 |

---

## Cuándo crear un ADR

- Se conserva una columna/tabla que el modelo no tiene (extensión).
- Se elimina algo que el RF menciona pero el diagrama no.
- Se elige una librería con impacto en el despliegue.
- Se cambia el orden de una fase o se salta una dependencia.
- Una decisión institucional (catálogo de sanciones) queda pendiente.

## Formato

```markdown
# ADR-NNNN · Título

- **Estado:** propuesto | aprobado | rechazado | reemplazado por ADR-NNNN
- **Fecha:** AAAA-MM-DD
- **Decisores:** dueño del proyecto
- **Contexto:** qué problema obliga a decidir.
- **Opciones:** A / B / C con pros y contras.
- **Decisión:** la elegida.
- **Consecuencias:** qué cambia en código, datos, docs y tareas.
- **Trazabilidad:** RF/RN/tareas afectadas.
```

## Reglas

1. Un ADR no se edita para cambiar la decisión: se marca reemplazado y se crea
   otro.
2. Toda extensión al diccionario debe tener su ADR; si no, F7-T6 falla.
3. Los agentes **no** aprueban ADR; solo el dueño.
