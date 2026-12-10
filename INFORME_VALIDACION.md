# Validación de la beta 2 — 30 de octubre de 2026

Componente mod_zoom. Versión 2026103000. Base comunitaria 5.5.1.
Entorno: Moodle 4.5.15+, PHP 8.3.6 y MariaDB 10.11.14, local aislado.

## Resultados

- Batería PHPUnit: 69 pruebas, 264 aserciones, OK. Incluye seis pruebas nuevas de asistencia: umbral exacto, reconexiones, solapamientos de dispositivos, identidad no verificada, límites reales y reimportación/corrección con actualización de finalización Moodle.
- Prueba adicional en Moodle real: formulario con casilla, campo de minutos y grupo de finalización presentes.
- Prueba adicional sin HTTP: la ausencia de scopes de informes produce error explícito, nunca un informe vacío válido.
- Sintaxis PHP: 73 archivos sin errores en la ejecución registrada.
- Moodle Code Checker: sin errores ni advertencias.
- Moodlecheck/PHPDoc: sin incidencias de línea registradas.
- Plugin CI validate y savepoints: correctos.
- Migración de esquema desde la beta anterior: completada correctamente.

Los registros finales se incluyen en validation/. La prueba completa PHPUnit precede a una ampliación de la aserción del formulario, cuya presencia se comprobó también con la prueba adicional en Moodle real.
No se ha repetido Behat para esta beta; la comprobación nueva del formulario utiliza renderizado real de Moodle. Las pruebas de los informes usan datos y servicios simulados. La importación y finalización con una sesión real en la cuenta Zoom del usuario requieren una prueba de integración en TEST, con los tres scopes de informes y el cron configurados.

## Comportamiento

La condición exige al menos X minutos, sin redondear hacia arriba. Se suman intervalos válidos y se elimina el doble conteo. La identidad debe verificarse con el correo original del informe. Las correcciones pueden devolver la actividad a incompleta; el núcleo conserva las anulaciones manuales. Las actividades existentes permanecen con la nueva condición desactivada hasta que se configure.

No hay referencias al proveedor anterior en los textos visibles ni en la guía. Se mantienen identificadores técnicos de tablas para compatibilidad de reservas, sin mostrarlos como marca.

## Distribución

Este es un fork beta personalizado. No se ha publicado ni obtenido aprobación de Moodle Marketplace. La matriz GitHub continúa preparada, pero no ejecutada remotamente. No se afirma compatibilidad validada con otras bases de datos o versiones de Moodle.
