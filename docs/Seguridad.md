# Seguridad y control de acceso

## Controles incluidos

- Inicio de sesión con hash de contraseña, limitación de intentos y regeneración de sesión; salida invalida la sesión.
- Autorización por permisos consultados en la base de datos. Cada consulta y escritura local se limita al corredor vinculado al usuario autenticado.
- Referencia de Bolsa sin rutas de escritura; la interfaz no puede cambiar sus filas.
- Validación de servidor para campos, fechas, importes, factores y CSV. Consultas mediante Eloquent/constructor de consultas parametrizadas.
- Vistas Blade escapan texto de salida. El test de detalle inserta una cadena de prueba con etiquetas script y comprueba que aparezca escapada.
- Middleware CSRF y protección de sesión del framework; límites actuales de CSV (10 MB y 1.000 filas), nombre de archivo controlado por el servidor y almacenamiento privado.
- SHA-256 del archivo y revalidación antes de confirmar. El lote se procesa de forma transaccional y se rechaza íntegro ante una fila inválida.
- Auditoría transaccional con usuario, corredor, fuente y snapshots de antes/después. Las claves foráneas compuestas ayudan a mantener la pertenencia usuario-corredor.
- Control de concurrencia optimista con número de versión, bloqueo de filas para reemplazo y reintentos transaccionales acotados.
- La gestión de usuarios limita las cuentas nuevas a los roles operador y consulta. Se rechaza también por solicitud directa la asignación del rol administrador; el alta y la desactivación quedan restringidas al corredor de la sesión.

## Antes de producción

1. Cambiar todas las cuentas de muestra, desactivar el seeder público y crear cuentas nominales por un procedimiento seguro.
2. Mantener `APP_DEBUG=false`, configurar HTTPS y cookies `Secure`, `HttpOnly` y `SameSite` según el proxy; rotar `APP_KEY` solo con planificación de sesiones/cifrados.
3. Usar secreto de BD administrado y usuario SQL limitado a la base; impedir conexiones públicas directas a MariaDB.
4. Configurar respaldos cifrados y probar restauración. Definir retención y acceso a snapshots de auditoría/importación.
5. Añadir monitoreo, logs centralizados sin datos sensibles, política de retención, escaneo de dependencias y evaluación externa de seguridad.
6. Definir el origen, actualización, autoridad y conciliación de la referencia de Bolsa.
7. Confirmar reglas de negocio pendientes del cálculo y CSV antes de aceptar datos reales.

## Alcance de la verificación

Se ejecutaron 25 pruebas automatizadas con 127 aserciones, incluyendo aislamiento por corredor, administración limitada de usuarios y rollback de cambios si falla la auditoría. La inspección manual confirmó que /usuarios responde después de limpiar las vistas compiladas. Una prueba HTTP local con cinco sesiones obtuvo 15 búsquedas exitosas, con máximo de 2,82 segundos. No se realizó pentest, análisis estático especializado, prueba de fuga entre corredores con fuzzing, revisión externa, configuración TLS ni despliegue en nube. No se probaron escrituras o cargas CSV concurrentes. Los controles anteriores reducen riesgos comunes, pero no equivalen a certificación de seguridad.
