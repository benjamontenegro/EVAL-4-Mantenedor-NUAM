# Modelo de datos

## Decisión tecnológica

La aplicación implementa una única base de datos relacional: MariaDB. Calificaciones, factores, permisos, lotes y auditoría son registros con estructura definida y relaciones consistentes; no se necesita persistencia NoSQL para el alcance actual. La pauta menciona bases relacional y no relacional, pero la selección de una sola base fue confirmada para este trabajo. MariaDB puede alojarse en una oferta administrada en la nube, aunque esta entrega solo se instaló y verificó localmente.

## Entidades y relaciones

| Tabla | Propósito y claves |
|---|---|
| `corridors` | Corredores; PK `id`. Agrupa usuarios y calificaciones locales. |
| `roles`, `permissions`, `permission_role` | Catálogo normalizado de roles y permisos. La tabla puente tiene PK compuesta y FKs. |
| `users` | Usuario, hash de contraseña, corredor, rol y estado. FKs a corredor/rol; clave compuesta `(id,corridor_id)` para validar pertenencia en auditoría y lotes. |
| `factor_catalogue` | Catálogo de códigos y versión de regla; PK `code`. |
| `calificaciones_locales` | Cabecera local y clave de negocio única `(corridor_id, exercise, market, instrument_key, event_sequence)`. Incluye `society_type` (A/C, opcional según HDU), dividendo con default 0, fuente, modo, versión del registro y `rule_version`. |
| `calificacion_detalles` | Una fila por factor y calificación. PK `(calificacion_id,factor_code)`; FKs con borrado en cascada de detalle y restricción para eliminar factores referenciados. |
| `calificaciones_bolsa` | Copia de referencia de solo lectura; clave única `(exercise,market,instrument_key,event_sequence)`. Conserva `society_type` cuando venga en la referencia y aplica dividendo por defecto 0. No se modifica desde la interfaz. |
| `import_batches` | Lote previsualizado/confirmado, SHA-256 del archivo, estado y resumen. FK compuesta obliga a que usuario y corredor coincidan. |
| `audit_events` | Eventos de alta, modificación, eliminación e importación con usuario, corredor, origen y snapshots JSON antes/después. FK compuesta usuario-corredor. |

Relaciones: un corredor tiene muchos usuarios y registros locales; un usuario tiene un rol; un rol tiene muchos permisos; una calificación tiene detalles de factores; un lote puede relacionarse con eventos de auditoría. Referencia Bolsa y datos locales se mantienen separados para conservar la fuente original.

## Integridad y rendimiento

- Única por clave de negocio local, aislada por corredor; única global para la clave de Bolsa.
- Índices para `(corridor_id, market, exercise)`, `(corridor_id, input_source, updated_at)`, lotes y auditoría por corredor/fecha y auditoría por entidad.
- FKs para impedir usuarios, roles, corredores, factores y detalles huérfanos.
- Tipos `DECIMAL` con escala explícita para importes/factores; cálculo en decimal exacto para evitar errores binarios de coma flotante.
- Cabecera/detalles separan los metadatos de las filas repetibles de factores. Catálogos separan permisos y códigos, evitando guardar reglas duplicadas por cada calificación.
- Las transacciones guardan cabecera, detalles y auditoría juntas; el control de versión evita sobrescritura silenciosa de ediciones concurrentes.

## Regla de cálculo versionada

`calc-1` calcula factores desde montos para códigos 8–33 usando la suma de montos 8–19 como denominador, ocho decimales y redondeo HALF_UP. Los factores 8–37 se pueden capturar directamente y cada valor se valida entre 0 y 1. La hoja 3.2 del HDU no trae fórmulas desde montos para códigos 34–37, aunque sí los incluye en la carga directa; la aplicación no infiere esas fórmulas. Rechaza denominador cero, factor individual mayor que 1 y montos negativos. La suma de factores manuales se valida provisionalmente para 8–19, pero el HDU contradice ese rango con criterios 8–16; debe confirmarse. La versión de regla se guarda en la calificación para reproducir su cálculo.

El archivo especifica que el número de dividendo tenga valor inicial 0 y que `Tipo sociedad` admita A o C. Aún no dice si el tipo de sociedad es obligatorio, por eso se conserva nullable y la interfaz permite dejarlo sin especificar.

El HDU aclara el conjunto de captura directa de factores 8–37 (30 valores, aunque las historias lo llaman “29 campos”), el denominador 8–19, precisión de ocho decimales, límite individual <=1, tipos de sociedad A/C, default de dividendo 0, largo y tipo de varios metadatos, y previsualización/actualización CSV por clave. Sigue abierto el rango de suma, fórmulas de montos para 34–37, obligatoriedad de tipo de sociedad, clave de negocio concreta, formato físico del CSV, política de errores parciales y signos de montos. La pestaña 4 anuncia pruebas de no impacto pero no documenta casos. El prototipo no presenta estos puntos como especificación aprobada.
