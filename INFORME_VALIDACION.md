# Validación de v5.5.2-rsmax.1 — 10 de diciembre de 2026

Componente mod_zoom. Versión 2026110601. Base comunitaria v5.5.2 (2026110600).
Entorno local aislado: Moodle 4.5.17 (Build: 20261207), PHP 8.3.33 y MariaDB 10.11.16.
Integración continua: GitHub Actions, https://github.com/jmolpea/moodle-mod_zoom-rsmax/actions

## Qué es esta versión

La adaptación de RSMAX trasladada (rebase) de la v5.5.1 a la v5.5.2 del proyecto original.
Contiene íntegras las correcciones de la v5.5.2 y la misma funcionalidad propia que la entrega anterior
(v5.5.1-rsmax.3-beta): salas corporativas, finalización por minutos de asistencia y reimportación fiel
de informes. El detalle de archivos está en RSMAX_FORK.md.

Ajustes necesarios para que ambas cosas convivan:

- La v5.5.2 fija como anfitrión, al crear una reunión, al usuario que la crea. En una sala corporativa el
  anfitrión es la cuenta reservada, decidida en el servidor a partir del catálogo autorizado, y se conserva.
  El flujo normal usa la regla de la v5.5.2 sin cambios.
- La v5.5.2 corrige los campos ocultos de salas para grupos pequeños del formulario. Esa corrección se
  aplica también en modo corporativo.
- La actualización de base de datos es un único bloque, numerado 2026110601, que comprueba la existencia
  de cada elemento antes de crearlo. Funciona igual viniendo de la v5.5.2 original que de una entrega
  anterior de esta adaptación.
- La matriz de integración continua es la del proyecto original sin Moodle 4.1, que la adaptación no admite.

## Resultados

En GitHub Actions (moodle-plugin-ci), todo correcto en las cuatro combinaciones: Moodle 4.5 con MariaDB y
PHP 8.1, Moodle 5.2 con MariaDB y PHP 8.3, Moodle 5.3 con PostgreSQL y PHP 8.3, y la rama de desarrollo con
PostgreSQL y PHP 8.4. Pasos: sintaxis PHP, Moodle Code Checker sin avisos, PHPDoc, validate, savepoints,
plantillas (mustache), Grunt, PHPUnit y Behat.

En local:

- Actualización real desde la v5.5.2 original (2026110600): correcta. Campos, índice, tabla y permisos de la
  adaptación creados. Comprobación de esquema de Moodle: «Database structure is ok».
- Actualización real desde v5.5.1-rsmax.3-beta (2026110100): correcta, sin duplicar nada. Esquema correcto.
- PHPUnit, batería completa del plugin: 69 pruebas, 265 aserciones, OK. Incluye las pruebas de la v5.5.2 y
  las de la adaptación (salas corporativas, asistencia, privacidad).
- Behat, etiqueta @mod_zoom, Chrome: 3 escenarios, 23 pasos, OK. Incluye la agenda de salas corporativas.
- Sintaxis PHP: 73 archivos sin errores.
- Moodle Code Checker: sin errores ni avisos. La v5.5.2 original da un aviso en settings.php (uso de
  `$CFG->admin`); la línea se conserva idéntica y el aviso se silencia con un comentario.
- PHPDoc (moodlecheck): sin incidencias.
- Plugin CI validate y savepoints: correctos.
- PHPMD: solo avisos informativos en un archivo de pruebas del proyecto original.

## No ejecutado

- Pruebas contra Zoom real. Las pruebas automáticas usan servicios simulados y no llegan a llamar a Zoom al
  crear reuniones. Sigue pendiente la prueba de integración en TEST descrita en GUIA_SALAS_CORPORATIVAS.md:
  crear una reunión en una sala corporativa, comprobar su propietario en Zoom, iniciarla desde Moodle como
  personal designado, y verificar la importación de informes y la finalización con los tres scopes.

## Comportamiento

Sin cambios respecto a la entrega anterior. La condición de finalización exige al menos X minutos, sin
redondear hacia arriba; se suman intervalos válidos sin doble conteo; la identidad se verifica con el correo
original del informe; las correcciones pueden devolver la actividad a incompleta y el núcleo conserva las
anulaciones manuales. Las actividades existentes permanecen con la condición desactivada hasta configurarla.

## Distribución

Fork personalizado en estado beta. No es una versión oficial ni tiene aprobación de Moodle Marketplace.
La carpeta validation/ conserva los registros de la beta 2 (30 de octubre de 2026, sobre la v5.5.1) como
histórico; no corresponden a esta versión.
