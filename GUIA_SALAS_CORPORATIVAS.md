# Salas corporativas — RSMAX

Adaptación de mod_zoom 5.5.2 (2026110600). Componente: mod_zoom.
Versión de esta adaptación: v5.5.2-rsmax.1 (2026110601). Requiere Moodle 4.5 o posterior.
Validada localmente con Moodle 4.5.17, PHP 8.3 y MariaDB 10.11.
Incluye todas las correcciones de la v5.5.2 comunitaria. Mapa de la adaptación y mantenimiento: RSMAX_FORK.md.
Esta distribución es un fork personalizado, no una versión oficial ni una aprobación del Marketplace.

## Instalación de prueba

1. Haz copia de la base de datos y de mod/zoom. Instala primero en TEST.
2. Sustituye el código de mod/zoom por la carpeta zoom del ZIP. No desinstales la actividad existente.
3. Ejecuta la actualización desde Notificaciones o admin/cli/upgrade.php.
4. En Administración del sitio → Plugins → Módulos de actividad → Zoom, conserva la integración OAuth corporativa.
5. Configura las cuentas autorizadas y activa «Salas corporativas para reuniones nuevas».

El ZIP actualiza mod_zoom. No sustituye el módulo de reuniones anterior ni migra sus actividades.
Una actualización comunitaria posterior puede sobrescribir esta adaptación: antes de actualizar, sigue el procedimiento de RSMAX_FORK.md.
Para volver a la versión anterior tras migrar el esquema, restaura conjuntamente código y base de datos de la copia.

## Configuración

Cada línea de «Cuentas corporativas autorizadas» tiene este formato:

    ID_USUARIO_ZOOM|sala01@ejemplo.org|Sala 1

El primer valor es el ID del usuario de Zoom propietario, no el número de reunión.
Para obtener las filas de cuentas Licensed usando la integración actual, el administrador puede ejecutar:

    php mod/zoom/cli/list_corporate_rooms.php

Selecciona expresamente las cuentas que pueden utilizarse. No añadas todo el listado sin revisarlo.
Las cuentas seleccionadas deben conservar su licencia. El modo corporativo no recicla licencias.
La API conserva los requisitos OAuth del plugin comunitario para usuarios, ajustes y reuniones.
La comprobación de conexión utiliza una cuenta del catálogo cuando está activado el modo corporativo.

El margen entre reservas es configurable. También se respeta la ventana de entrada anticipada: se aplica el mayor de ambos valores.
Con ambos valores en cero se permiten sesiones consecutivas sin separación.

## Uso

El docente crea la actividad, elige fecha y duración y pulsa «Comprobar disponibilidad de salas».
El selector identifica salas disponibles y ocupadas. Se comprueba de nuevo al guardar bajo un bloqueo de Moodle.
El creador se designa automáticamente para iniciar; puede seleccionar otros docentes autorizados.
Se requieren permisos de reserva y de inicio según corresponda:

- mod/zoom:reservecorporate: profesores editores y managers por defecto.
- mod/zoom:starthost: profesores, profesores editores y managers por defecto.

Los roles personalizados deben recibir las capacidades correspondientes. Crear sigue requiriendo mod/zoom:addinstance.
Para iniciar, el usuario debe estar expresamente designado y conservar las capacidades de inicio y visualización.
La cuenta personal del docente no necesita incorporarse a Zoom corporativo.
El inicio obtiene una URL nueva de Zoom, comprueba su propietario y requiere sesskey. Los alumnos reciben la URL de participante.
Las designaciones se guardan por ID Moodle, nunca por coincidencia de correo con Zoom.

## Alcance de esta beta

- Reuniones con fecha y hora; sin recurrencias ni webinars en el modo corporativo. Crea una actividad por sesión.
- La sala de una actividad existente no cambia. Para cambiarla, crea otra actividad y elimina la reserva anterior cuando proceda.
- Disponibilidad local: incluye actividades mod_zoom y reservas otros módulos de reuniones de esta misma base de datos.
- No descubre reuniones creadas directamente en Zoom o en otras plataformas. Dedica estas cuentas al sistema de reservas.
- El bloqueo coordina las escrituras de este modo corporativo. El plugin otros módulos de reuniones no utiliza ese bloqueo: evita crear reservas simultáneamente desde ambos módulos para las mismas cuentas.
- Reuniones recurrentes existentes de otros modos bloquean conservadoramente la sala.
- Una sesión que se prolonga más allá del horario reservado puede interferir con la siguiente. El margen reduce este riesgo; no comprueba sesiones en directo.
- La agenda diaria respeta la zona horaria Moodle y oculta títulos y datos de otros cursos.
- Al desactivar el modo corporativo se impide también iniciar como anfitrión corporativo.
- Las copias restauradas conservan la marca corporativa, pero no crean reuniones ni restauran designaciones automáticamente. Sustitúyelas por actividades nuevas con reserva nueva.
- No hay transacción distribuida con Zoom. Ante un timeout o una respuesta ambigua de la API, revisa Zoom y Moodle antes de reintentar para evitar duplicados.

## Prueba pendiente con Zoom real

Con una cuenta de prueba del catálogo y un docente externo: crear una reunión, verificar el propietario en Zoom, iniciar desde Moodle y confirmar controles de anfitrión en el cliente Zoom. Después verificar entrada de alumno, grabación y una reserva solapada.
No se han usado credenciales reales ni iniciado reuniones reales durante el desarrollo. La validación local no acredita las condiciones contractuales ni las políticas de vuestro tenant Zoom.

## Desarrollo y distribución

Se conservan GPL v3 o posterior y las atribuciones del proyecto original. Las ampliaciones son de RSMAX Consulting, 2026.
La integración continua incluye lint PHP, Moodle Code Checker, PHPDoc/moodlecheck, validación, savepoints, PHPUnit, Behat y comprobaciones heredadas de plantillas/Grunt.
La matriz preparada es la del proyecto original (Moodle 4.5, 5.2, 5.3 y la rama de desarrollo). Esta matriz no se ha ejecutado en GitHub; la validación local es la descrita en INFORME_VALIDACION.md.
Para publicar un fork como ficha independiente se necesita un componente único y adaptar tablas, capacidades, rutas y migración. Este paquete conserva mod_zoom deliberadamente para actualizar la instalación existente.

## Finalización por asistencia

Activa el seguimiento de finalización en el sitio y en el curso si todavía no está habilitado. Tras actualizar, en la actividad abre «Finalización de actividad» y selecciona el seguimiento automático por condiciones. Activa «Requerir asistencia real de al menos (minutos)» e introduce el mínimo; por ejemplo 30. Con 29 minutos y 59 segundos no se completa; con 30 minutos sí.

Si solo quieres exigir asistencia, deja desmarcadas las condiciones adicionales de ver actividad y recibir calificación. Si marcas otras condiciones, Moodle exige también su cumplimiento. La regla no modifica la nota y funciona igualmente sin calificación.

El cálculo utiliza informes de sesiones finalizadas importados por la tarea `mod_zoom\task\get_meeting_reports`. La programación heredada por defecto es cada seis horas; puede ajustarse en Administración del sitio → Servidor → Tareas programadas. El cron del servidor debe funcionar. El estado se actualiza cuando Zoom dispone del informe y Moodle lo importa; no es una medición en directo.

Para importar mediante Reports API, añade estos tres scopes a la nueva aplicación OAuth, conserva los anteriores y guarda/reactiva:

    report:read:list_users:admin
    report:read:user:admin
    report:read:list_meeting_participants:admin

La disponibilidad de los informes y sus datos depende de la cuenta y las políticas de Zoom. No se necesitan webhooks para esta versión. Si se cambia un scope y Moodle conserva un token anterior, espera su renovación o purga específicamente la caché OAuth del módulo.

Se suman los intervalos de reconexión; los intervalos simultáneos de varios dispositivos se cuentan una sola vez. Solo cuenta tiempo dentro de los límites reales de la sesión y se respeta conservadoramente la duración declarada por el informe. Los intervalos válidos se acumulan para esta actividad, también si la reunión tiene varias sesiones reales.

Para atribuir asistencia automáticamente se exige que el correo original proporcionado por Zoom coincida, sin distinguir mayúsculas, con el del usuario Moodle asociado. Una coincidencia aproximada de nombre no concede finalización. Si Zoom no facilita el correo o no coincide, el participante permanece sin completar y hay que revisar su identidad/informe; cuando proceda, un docente puede usar la anulación manual de finalización de Moodle. Informa a los alumnos de que usen en Zoom el mismo correo que en Moodle.

La reimportación actualiza los datos de la sesión y sustituye los registros obsoletos: no duplica minutos. Las correcciones pueden volver a dejar incompleta la actividad si el mínimo deja de alcanzarse, respetando las anulaciones manuales del núcleo Moodle.

Las actividades existentes conservan esta regla desactivada (valor cero). Los informes históricos no se consideran verificados automáticamente: reimpórtalos si quieres utilizarlos con esta regla. Activar o cambiar una condición ya usada puede requerir desbloquear la finalización en Moodle; revisa el aviso que muestra el núcleo antes de hacerlo.

Los textos visibles de administración ya no mencionan el proveedor del módulo anterior. Se conservan únicamente identificadores técnicos de tablas para no romper la comprobación de reservas de instalaciones que lo mantienen.
