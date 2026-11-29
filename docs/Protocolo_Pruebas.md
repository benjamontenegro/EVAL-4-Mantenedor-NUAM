# Protocolo de pruebas

## Entorno y resultado global

**Fecha:** 28-11-2026. **Entorno:** Windows/XAMPP, PHP 8.2.12, Laravel 12.74.0, MariaDB 10.4.32, PHPUnit 11.5.58; base de datos aislada y datos sintéticos.

La suite completa contiene **35 casos y 154 aserciones**. En una corrida, 33 casos pasaron y los dos casos HTTP se omitieron porque dependen de un servidor activo; luego se ejecutaron aparte y ambos aprobaron. La suite tardó 6,235 s y la comprobación HTTP, incluida la espera de expiración, 1 min 7,197 s. Las previsualizaciones automatizadas demoraron **0,092 s para 100 filas, 0,451 s para 500 y 0,882 s para 1.000**. Son mediciones locales del servicio de aplicación y base de datos de prueba; no constituyen un SLA.

También se realizó una prueba HTTP con cinco cuentas y sesiones independientes. Se lanzaron cinco búsquedas simultáneas en cada una de tres rondas: **15/15 respuestas HTTP 200**, con el registro sintético esperado y sin fallos. Promedio **1.627,9 ms**; máximo y p95 **2.817,7 ms**. La latencia máxima quedó bajo el objetivo académico de 3 segundos en esta ejecución.

La prueba de cinco sesiones usó el servidor PHP de desarrollo, que en esta configuración encoló solicitudes. Por ello mide la espera percibida por cinco clientes simultáneos en ese servidor local; no predice el comportamiento de Apache productivo o nube. No se midieron CPU, RAM ni cargas CSV simultáneas.

Para repetir PHPUnit, configura una base exclusiva de pruebas con credenciales locales en `phpunit.xml` y ejecuta `php artisan test`. La suite puede borrar y recrear las tablas de esa base. No apuntarla a datos reales.

## Matriz P01–P20

| ID | Escenario | Resultado observado | Estado |
|---|---|---|---|
| P01 | Secuencia 9.999, 10.000, 10.001, máximo de 10 dígitos y 11 dígitos | Rechaza 9.999, 10.000 y 11 dígitos; acepta 10.001 y el límite de 10 dígitos | Aprobado |
| P02 | Fechas calendario en formato DD-MM-AAAA | Acepta 29-02-2024 y rechaza 31-02-2026 | Aprobado |
| P03 | Cálculo del ejemplo de homologación | 192.770.580 / 368.745.318 = 0,52277431 con ocho decimales | Aprobado |
| P04 | Límite de factor individual | Acepta valores dentro de 0–1 y rechaza negativos o mayores que 1 | Aprobado |
| P05 | Suma máxima del grupo definido | Rechaza suma sobre 1 para códigos 8–19 | Aprobado con regla provisional; falta confirmar el grupo |
| P06 | Filtros de mercado, origen y ejercicio; limpiar filtros | Prueba automatizada filtra mercado, origen y ejercicio, y verifica que el enlace de limpieza restaure el conjunto de filas | Aprobado |
| P07 | Alta manual, persistencia y auditoría | Alta local, detalle y evento de auditoría creados | Aprobado |
| P08 | CSV válido e inválido | Previsualización válida puede confirmarse; cualquier error bloquea el lote completo | Aprobado |
| P09 | CSV con clave de negocio existente | Actualiza el registro, conserva uno solo y registra evento de actualización | Aprobado |
| P10 | Eliminar una calificación local | Se elimina el dato local, se conserva auditoría y reaparece Bolsa si coincide la clave | Aprobado |
| P11 | Instrumento no inscrito | El campo admite instrumento de texto libre; se ejercitó al crear una calificación de prueba | Cubierto en flujo, sin caso aislado |
| P12 | Acceso cruzado entre corredores | El usuario no ve datos del otro corredor; ruta directa queda denegada | Aprobado para escenarios probados |
| P13 | Rol consulta intenta escribir y sesión expirada | Se deniega escritura al rol consulta; tras 65 s sin actividad, GET `/calificaciones` redirigió a `/ingresar` (HTTP 302) | Aprobado |
| P14 | Inyección SQL, XSS y CSRF | POST sin token CSRF devolvió HTTP 419; el middleware rechaza un token ausente y acepta el token de sesión; cadena SQL de prueba se guardó como texto literal y XSS se mostró escapado | Aprobado para los controles probados; no es un pentest externo |
| P15 | Modificación local frente a referencia Bolsa | La referencia queda intacta, el dato local prevalece y Bolsa reaparece tras la baja local | Aprobado |
| P16 | Fallo forzado al guardar detalle o auditoría | Se inyecta un fallo al insertar auditoría y se comprueba que calificación, detalle y auditoría revierten juntos | Aprobado |
| P17 | Dos personas editan la misma versión | Un segundo usuario guarda primero; el usuario que envía la versión antigua no sobrescribe el cambio. Dos transacciones simultáneas no se ejecutaron | Parcial |
| P18 | Rendimiento con cargas y cinco usuarios | Previsualización: 100 filas 0,092 s; 500 filas 0,451 s; 1.000 filas 0,882 s. Cinco sesiones: 15 búsquedas, promedio 1,63 s, máximo/p95 2,82 s, cero errores | Parcial; falta carga CSV simultánea y medición en infraestructura representativa |
| P19 | Búsqueda, ingreso, errores, carga y cancelación por teclado | Recorrido manual con Tab, Shift+Tab, Enter y flechas: ingreso, formulario, cálculo, guardado, selección, vista previa y confirmación de CSV; un archivo con tipo incorrecto mostró el error esperado y bloqueó la carga | Aprobado para el recorrido probado; lector de pantalla y aceptación formal pendientes |
| P20 | Administración de usuarios y control de privilegios | Pruebas cubren listado y creación de cuentas limitadas, desactivación dentro del corredor, rechazo de creación de otro administrador y redirección de visitantes sin sesión | Aprobado |

## Cobertura automatizada ejecutada

- Cálculo decimal del ejemplo, redondeo de ocho posiciones, separadores numéricos chilenos, denominador cero y montos negativos.
- Límites de factores y suma provisional; captura directa de factores 34–37 y rechazo de montos 34–37 sin fórmula en el HDU.
- CSRF: el middleware rechaza un POST sin token y permite uno con token de sesión; la prueba HTTP a `/ingresar` sin token devolvió 419.
- Seguridad de entrada/salida: una cadena con instrucciones SQL se conserva como texto literal y el contenido `<script>` se escapa al mostrarlo.
- Secuencia del evento, formato y existencia real de fecha calendario.
- Previsualización y confirmación de CSV; bloqueo del lote inválido; actualización por clave y auditoría.
- Aislamiento por corredor, rol de consulta, alta y auditoría, escape de texto y prioridad local sobre Bolsa.
- Rechazo de edición con versión antigua, rollback ante excepción durante auditoría y previsualizaciones de 100, 500 y 1.000 filas.
- Administración de usuarios: acceso autenticado, creación con rol limitado, desactivación de cuenta, bloqueo de escalamiento a administrador y protección de rutas para visitantes.
- Expiración de sesión: después de 65 segundos inactivo, el acceso protegido redirigió al inicio de sesión; P19 se comprobó manualmente con teclado hasta guardar y confirmar un CSV sintético.

## Diferencias entre diseño, requisitos y comportamiento

- El HDU confirma 30 códigos de factor, del 8 al 37, aunque dos historias dicen “29 campos”.
- La hoja de homologación muestra fórmula desde monto para 8–33; no contiene fórmula para 34–37.
- La suma de montos usa 8–19 en la hoja de homologación; el límite de suma aparece como 8–16 en historias y 8–19 en el flujo. La aplicación usa 8–19 provisionalmente.
- Tipo sociedad admite A/C y dividendo vacío se guarda como 0; no se especifica si Tipo sociedad es obligatorio.
- El archivo no define separador/codificación final, duplicados internos o política de errores parciales; el prototipo admite coma o punto y coma y bloquea el lote completo.
- Las pestañas indican DJ 1948 y DJ 1949 en distintos lugares.
- El encabezado “Pruebas de no impacto” no incluye escenarios.

## Pruebas y decisiones pendientes

1. Confirmar por escrito reglas tributarias, clave de negocio y formato CSV; convertir cada decisión en pruebas de regresión.
2. Ejecutar escrituras verdaderamente simultáneas; ya está aprobada la prueba serial de dos usuarios con versión antigua.
3. Medir cargas CSV simultáneas con cinco sesiones en infraestructura representativa; conservar entorno, tiempos, fallos, CPU y RAM.
4. Completar la revisión de seguridad para producción: TLS, límites de archivo, secretos, respaldos, restauración y una prueba externa autorizada. Los casos CSRF, SQL literal y XSS aquí descritos no constituyen un pentest.
5. Realizar prueba de aceptación con usuarios y una revisión con lector de pantalla; el recorrido básico de teclado ya se aprobó.
6. Revisar los permisos de la base de datos para proteger auditoría frente a cuentas de aplicación y administración; la tabla no es inmutable frente a un DBA.

## Colaboración y presentación

El equipo indicó esta distribución de responsabilidades para el proyecto: Pedro Espinoza, backend; Benjamín Montenegro, base de datos; Quimei Núñez, PHP y frontend. La pauta de exposición y las preguntas de preparación están en el informe integrado.
