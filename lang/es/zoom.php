<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Spanish strings for the corporate room extension.
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Corporate room extension.
$string['attendanceinvalid'] = 'Introduce un número entero de minutos entre 1 y 9000.';
$string['attendanceminutes'] = 'Asistencia mínima en minutos';
$string['attendancereportscopes'] = 'Añade estos permisos OAuth para importar la asistencia: report:read:list_users:admin, report:read:user:admin y report:read:list_meeting_participants:admin.';
$string['completionattendance'] = 'Requerir asistencia real de al menos (minutos)';
$string['completionattendance_help'] = 'La finalización utiliza los informes importados de Zoom, no el botón Unirse. Suma las reconexiones sin duplicar el tiempo de dispositivos simultáneos. Solo cuenta registros cuyo correo de origen coincide con el del usuario Moodle. Se actualiza cuando el cron importa los informes.';
$string['completiondetail:attendance'] = 'Asistir a la sesión de Zoom durante al menos {$a} minutos';
$string['poolallrooms'] = 'Todas las salas';
$string['poolapifailed'] = 'Zoom no ha podido confirmar la operación. Contacta con el administrador antes de reintentar.';
$string['poolbuffer'] = 'Margen entre reservas (minutos)';
$string['poolbuffer_desc'] = 'Separación mínima entre reservas consecutivas. También se respeta la ventana de entrada anticipada. Usa 0 en ambas opciones para permitir reuniones seguidas.';
$string['poolbusy'] = 'La sala ya está reservada en ese horario. Selecciona otra sala u otro horario.';
$string['poolcalendar'] = 'Calendario de ocupación de salas';
$string['poolcalendarhelp'] = 'Agenda diaria en tu zona horaria de Moodle. Solo se muestran los horarios ocupados. Los otros cursos permanecen anónimos.';
$string['pooldate'] = 'Fecha (AAAA-MM-DD)';
$string['poolenabled'] = 'Activar salas corporativas para reuniones nuevas';
$string['poolenabled_desc'] = 'Las reuniones normales existentes conservan su funcionamiento. Al desactivar, también se impide iniciar como anfitrión corporativo.';
$string['poolfree'] = 'Disponible';
$string['poolheading'] = 'Salas corporativas';
$string['poolhosts'] = 'Docentes autorizados para iniciar esta reunión';
$string['poolinvalidconfig'] = 'Configuración de salas incorrecta. Revisa ID, correo, nombre y filas duplicadas.';
$string['poolinvalidhost'] = 'Una persona designada ya no tiene los permisos docentes necesarios. Actualiza la selección.';
$string['poolinvalidroom'] = 'Las salas corporativas están desactivadas o esta sala no está autorizada.';
$string['poolinvalidtime'] = 'Indica una fecha válida y una duración positiva de hasta 150 horas.';
$string['poollocked'] = 'Se está guardando otra reserva. Inténtalo de nuevo.';
$string['poolnotice'] = 'Solo reuniones con fecha y hora, sin recurrencia ni seminarios web. La disponibilidad incluye este Moodle y las reservas de otros módulos de reuniones instalados, no las reuniones creadas fuera. Las cuentas deben dedicarse a este sistema de reservas. Una reunión existente mantiene su sala; para cambiarla, crea otra actividad.';
$string['poolnotlicensed'] = 'La cuenta Zoom seleccionada no tiene licencia de usuario. No se ha reasignado ninguna licencia.';
$string['pooloccupied'] = 'Ocupada';
$string['poolrecreate'] = 'Las reuniones corporativas restauradas o inexistentes deben sustituirse por una nueva actividad con una nueva reserva de sala.';
$string['poolreserved'] = 'Reservada';
$string['poolroom'] = 'Sala corporativa';
$string['poolroomimmutable'] = 'No se puede cambiar la sala de una reunión existente. Crea otra actividad.';
$string['poolrooms'] = 'Cuentas corporativas autorizadas';
$string['poolrooms_desc'] = 'Una fila por usuario Zoom con licencia: ZoomUserID|correo@ejemplo.org|Nombre de sala. Usa el ID del usuario Zoom, no el de una reunión. Solo se podrán reservar estas cuentas.';
$string['poolscheduledonly'] = 'Esta versión admite solo reuniones con fecha y hora, sin recurrencia ni seminarios web. Crea una actividad por sesión.';
$string['poolsearch'] = 'Comprobar disponibilidad de salas';
$string['privacy:metadata:zoom_pool_hosts'] = 'Docentes designados para iniciar reuniones corporativas.';
$string['privacy:metadata:zoom_pool_hosts:userid'] = 'Usuario Moodle autorizado para iniciar la reunión.';
$string['privacy:metadata:zoom_pool_hosts:zoomid'] = 'Reunión para la que se designó al usuario.';
$string['zoom:reservecorporate'] = 'Reservar salas corporativas de Zoom y designar docentes';
$string['zoom:starthost'] = 'Iniciar reuniones corporativas cuando se ha designado expresamente al usuario';
