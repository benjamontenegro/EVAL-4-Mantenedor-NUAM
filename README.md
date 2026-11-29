# Mantenedor tributario NUAM

Prototipo funcional para consultar y mantener calificaciones tributarias por corredor, convertir montos a factores, cargar CSV con previsualización y conservar auditoría de los cambios. Se utiliza una sola base de datos relacional, MariaDB, de acuerdo con la selección solicitada y con el modelo estructurado del proyecto.

## Requisitos

- Windows 10/11 o Linux.
- PHP 8.2 o superior con `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`, `tokenizer` y `bcmath`.
- Composer 2.
- MariaDB 10.3 o superior (el prototipo se verificó con MariaDB 10.4.32).
- Navegador moderno.

No se usa un servicio NoSQL ni se requiere Node para compilar los recursos de interfaz: CSS y JavaScript se sirven directamente desde `public/`.

## Instalación local en XAMPP

1. Abre XAMPP e inicia MariaDB. Apache solo es necesario si usarás phpMyAdmin.
2. Crea la base `nuam_mantenedor` con juego de caracteres `utf8mb4` y colación `utf8mb4_unicode_ci`. Para un entorno compartido, crea un usuario de base de datos exclusivo y evita usar `root`.
3. Esta carpeta completa incluye `.env` y `vendor`. Revisa en `.env` el host, puerto, nombre de base, usuario y contraseña. Si trabajas desde el ZIP, copia `.env.example` como `.env` y ejecuta `composer install`.
4. Si `.env` no tiene `APP_KEY`, genera una con `php artisan key:generate`.
5. Ejecuta `php artisan migrate --seed`. Esto crea el esquema y los datos sintéticos de demostración.
6. Inicia el servidor con `php artisan serve --host=127.0.0.1 --port=8000` y abre `http://127.0.0.1:8000`.

En Windows, usa el PHP de XAMPP (normalmente `C:\\xampp\\php\\php.exe`) o agrega esa carpeta al `PATH`. Para preparar un despliegue Apache, configura `public/` como raíz del sitio; no expongas la raíz del proyecto.

## Cuentas de demostración

Las siguientes cuentas solo se crean en el entorno de demostración al ejecutar los seeders. La contraseña común es `NuamDemo-2026!`.

| Rol | Correo |
|---|---|
| Administrador | `admin@nuam.test` |
| Operador | `operador@nuam.test` |
| Consulta | `consulta@nuam.test` |

No reutilices estas cuentas ni contraseñas en un despliegue real. Desactiva o reemplaza los seeders de demostración antes de publicar la aplicación.

## Operación

- **Calificaciones:** consulta conjunta de la referencia de Bolsa y de los datos locales del corredor, con filtros por mercado, ejercicio y origen.
- **Nueva calificación:** captura montos o factores, valida metadatos y registra el cambio localmente.
- **Carga CSV:** previsualiza el archivo, identifica errores y confirma el lote completo solo si todas las filas son válidas. Límite actual: 1.000 filas y 10 MB por archivo.
- **Auditoría:** consulta de eventos con usuario, corredor, operación, origen y valores antes/después.
- **Usuarios:** administración dentro del corredor del usuario que inició sesión.

Una calificación local prevalece sobre la referencia de Bolsa para la misma clave. Bolsa es de solo lectura; al eliminar la calificación local vuelve a mostrarse la referencia correspondiente.

## Cálculo actual y decisiones pendientes

La versión `calc-1` calcula desde montos los factores 8–33, a precisión decimal de ocho posiciones y redondeo HALF_UP. Usa los códigos 8–19 como denominador, tal como aparece en la homologación. El HDU incluye captura directa de factores 8–37, pero su hoja de homologación no muestra fórmula desde monto para 34–37. La validación de suma queda provisional: dos historias dicen 8–16 y el flujo de proceso dice 8–19. Los montos negativos se rechazan como supuesto conservador. Resolver el alcance de las fórmulas y de la suma con negocio antes de operar datos reales.

El HDU también define `Tipo sociedad` A/C y número de dividendo por defecto 0. Se almacenan ambos. El tipo de sociedad es opcional hasta que se confirme si debe ser obligatorio.

El prototipo acepta una fila por calificación con separador coma o punto y coma y muestra sus cabeceras en la pantalla de carga. El HDU no define el separador, la codificación ni el esquema definitivo de errores; hay que confirmarlos antes de usar archivos operacionales. Un lote con cualquier error no se confirma parcialmente.

## Pruebas

Para ejecutar las pruebas, crea una base exclusiva `nuam_mantenedor_test` en MariaDB local y configura sus credenciales en el bloque `<php>` de `phpunit.xml`. El puerto predeterminado del archivo es `3306`, como XAMPP. El conjunto tiene **35 casos y 154 aserciones**: la corrida completa ejecutó 33 casos y dejó dos pruebas HTTP omitidas porque requieren un servidor; ambas se ejecutaron luego con el servidor activo y aprobaron. Las previsualizaciones locales de 100, 500 y 1.000 filas tardaron 0,092, 0,451 y 0,882 segundos. Cinco sesiones autenticadas completaron 15 búsquedas en tres rondas: promedio 1,63 s, máximo y p95 2,82 s, sin errores HTTP. Son mediciones del servidor local de desarrollo, no un SLA ni una proyección productiva. La prueba de cinco sesiones no equivale a escrituras simultáneas ni cargas CSV concurrentes. Los pasos y límites están en `docs/Protocolo_Pruebas.md`.

## Seguridad y despliegue

Consulta `docs/Seguridad.md`, `docs/Modelo_Datos.md`, `docs/Protocolo_Pruebas.md` y `docs/Despliegue_Nube.md`. `brick/math` está declarado como dependencia directa porque la aplicación usa `BigDecimal`. Para despliegue real configura `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, secretos fuera del repositorio, usuario SQL de privilegio mínimo, respaldos y monitoreo. La guía cloud y `.env.cloud.example` preparan la migración; esta entrega no incluye una instancia cloud ni una conexión cloud probada.
