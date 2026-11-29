# Preparación para un despliegue en nube

## Estado de esta entrega

El proyecto está implementado y comprobado en Windows con XAMPP y MariaDB local. No se desplegó en AWS, Azure ni otro proveedor y no se ha probado una conexión a una base administrada. El archivo `.env.cloud.example` muestra la configuración que debe adaptar el equipo cuando tenga un servicio y credenciales autorizados.

## Compatibilidad del modelo

La aplicación usa MariaDB con migraciones Laravel, claves foráneas, campos `DECIMAL`, índices y transacciones. El esquema puede migrarse a un servicio administrado compatible con MariaDB/MySQL sin cambiar el modelo relacional. Las rutas usan variables de entorno, por lo que host, puerto, base, usuario, contraseña y certificado TLS no quedan escritos en el código.

## Pasos de preparación

1. Crear una instancia administrada de MariaDB/MySQL en una red privada. No habilitar acceso público al puerto 3306.
2. Crear una base vacía y un usuario de aplicación con permisos solo sobre esa base. Guardar la contraseña en el gestor de secretos del proveedor.
3. Copiar `.env.cloud.example` a `.env` en el entorno de despliegue y completar el endpoint privado, nombre de base, usuario, URL HTTPS y ruta del certificado CA. No guardar secretos en Git ni en el ZIP.
4. Mantener `APP_ENV=production`, `APP_DEBUG=false`, HTTPS y cookies seguras. Configurar `SESSION_DRIVER=database` y ejecutar las migraciones que crean la tabla `sessions`.
5. Ejecutar `php artisan migrate --force` después de probar las migraciones en un ambiente de ensayo con una copia descartable de la base.
6. Confirmar conectividad TLS, lectura/escritura, claves foráneas, transacciones, almacenamiento privado de CSV, respaldos y restauración antes de cargar datos reales.

## Lista de verificación antes de operar

- Endpoint y certificado CA corresponden al proveedor y se validan desde el servidor de aplicación.
- La base no acepta conexiones desde redes públicas y el cortafuegos solo permite el servidor de aplicación.
- Los secretos se inyectan desde el gestor de secretos y se rotan de forma planificada.
- Se ejecutan pruebas de humo, concurrencia y restauración con datos sintéticos.
- Se configura almacenamiento privado persistente para CSV y se revisan permisos, retención y cifrado.
- Se habilitan logs sin datos sensibles, monitoreo, copias de respaldo y una guía de reversión.

La configuración es una guía de migración, no evidencia de un despliegue cloud ya realizado. Para afirmar que la nube fue probada se necesita un endpoint autorizado y resultados de conexión obtenidos en ese entorno.
