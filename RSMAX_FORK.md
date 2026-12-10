# Adaptación RSMAX de mod_zoom: mapa y mantenimiento

Este paquete es el plugin comunitario mod_zoom con una adaptación de RSMAX Consulting encima.
Este documento dice exactamente qué añade la adaptación, qué archivos del proyecto original toca
y cómo trasladarla a una versión comunitaria posterior sin perder funcionalidad.

- Proyecto original: https://github.com/ncstate-delta/moodle-mod_zoom
- Base actual: v5.5.2 (2026110600), sin modificar salvo lo indicado aquí.
- Esta versión: v5.5.2-rsmax.1 (2026110601).

## Regla de versiones

- `$plugin->version` = versión de la base comunitaria + 1 (base 2026110600, adaptación 2026110601).
  Así Moodle la reconoce como actualización de la versión comunitaria certificada.
  Si hay que publicar una corrección propia sobre la misma base, se sigue sumando: 2026110602, etc.
- `$plugin->release` = release comunitaria + `-rsmax.N` (v5.5.2-rsmax.1, v5.5.2-rsmax.2...).

## Qué añade la adaptación

1. **Salas corporativas.** Cuentas Zoom de la institución que se reservan desde Moodle; el personal
   designado en cada actividad inicia la reunión como anfitrión sin tener cuenta Zoom propia.
2. **Finalización por minutos de asistencia.** Regla de finalización de actividad basada en los
   informes de Zoom, con identidad verificada por correo.
3. **Reimportación fiel de informes.** Al reimportar un informe se actualizan duraciones y se borran
   los registros de participantes que Zoom ya no devuelve, para no duplicar minutos.
4. **Error explícito si faltan los scopes de informes**, en lugar de un informe vacío.
5. **Traducción al español** de los textos propios.

Uso y configuración: `GUIA_SALAS_CORPORATIVAS.md`. Pruebas ejecutadas: `INFORME_VALIDACION.md`.

## Archivos propios (no existen en el proyecto original)

Una actualización comunitaria nunca entra en conflicto con ellos.

| Archivo | Contenido |
| --- | --- |
| `classes/local/corporate_pool.php` | Salas corporativas: catálogo, reserva, bloqueo, designación y autorización de inicio |
| `classes/local/attendance.php` | Cálculo de minutos de asistencia y refresco de la finalización |
| `classes/completion/custom_completion.php` | Regla de finalización por asistencia |
| `rooms.php` | Agenda diaria de ocupación de salas |
| `cli/list_corporate_rooms.php` | Listado de cuentas con licencia para preparar el catálogo |
| `lang/es/zoom.php` | Textos propios en español |
| `tests/corporate_pool_test.php`, `tests/attendance_completion_test.php`, `tests/behat/corporate_rooms.feature` | Pruebas de la adaptación |
| `GUIA_SALAS_CORPORATIVAS.md`, `INFORME_VALIDACION.md`, `RSMAX_FORK.md`, `validation/` | Documentación y registros |

## Archivos del proyecto original modificados

Aquí es donde puede haber conflictos al actualizar. Cada cambio es pequeño y está acotado.

| Archivo | Cambio de RSMAX |
| --- | --- |
| `version.php` | Versión, release, Moodle 4.5 como mínimo, madurez beta |
| `.github/workflows/ci.yml` | La matriz del proyecto original sin Moodle 4.1, que la adaptación no admite |
| `db/install.xml` | Campos `zoom.corporatepool`, `zoom.completionattendance`, `zoom_meeting_participants.attendanceverified`; índice `hosttime`; tabla `zoom_pool_hosts` |
| `db/upgrade.php` | Un único bloque final, idempotente, que crea lo anterior |
| `db/access.php` | Permisos `mod/zoom:reservecorporate` y `mod/zoom:starthost` |
| `settings.php` | Tres ajustes de salas corporativas; la prueba de conexión usa una sala del catálogo si el modo está activo; dos líneas de comentario sobre la condición de la prueba de conexión para silenciar un aviso de estilo del código original (`$CFG->admin`) |
| `lang/en/zoom.php` | Textos nuevos (`pool*`, `attendance*`, `completionattendance*`, permisos y privacidad) |
| `lib.php` | `zoom_add_instance` y `zoom_update_instance` deciden el flujo y delegan en `zoom_*_instance_standard` (el código original, renombrado); en el alta, el anfitrión de una sala corporativa no se sustituye por el usuario actual; borrado de designaciones; regla de finalización en `zoom_supports` y `zoom_get_coursemodule_info` |
| `mod_form.php` | Selector de sala, personal designado, disponibilidad; se ocultan webinars, anfitriones alternativos y recurrencia en modo corporativo; regla de finalización por asistencia |
| `locallib.php` | `zoom_load_meeting`: el anfitrión corporativo se decide por designación y permiso, exige sesskey y pide a Zoom una URL de inicio nueva |
| `view.php`, `index.php` | Anfitrión corporativo por designación; sesskey en el botón de entrada |
| `loadmeeting.php` | Cabeceras para no cachear ni filtrar la URL de inicio |
| `recreate.php`, `backup/moodle2/*_stepslib.php` | Las reuniones corporativas no se recrean ni se restauran automáticamente; los dos campos nuevos van en la copia |
| `classes/webservice.php` | Alta en sala corporativa sin reciclar licencias; error si faltan scopes de informes; comprobación de licencia para registro sobre la sala |
| `classes/task/get_meeting_reports.php` | Identidad verificada, actualización y borrado de registros obsoletos al reimportar, refresco de la finalización |
| `classes/privacy/provider.php`, `tests/privacy/mod_zoom_provider_test.php` | Tabla `zoom_pool_hosts` en metadatos, exportación y borrado |
| `tests/behat/behat_mod_zoom.php` | Página y paso para la agenda de salas |

La lista exacta, línea a línea, la da siempre git: `git diff v5.5.2..rsmax`.

## Repositorio

La carpeta es un repositorio git con el historial completo del proyecto original:

- remoto `upstream`: el proyecto original (solo lectura);
- rama `rsmax`: la base comunitaria más los commits de RSMAX encima;
- rama `rsmax-5.5.1`: la adaptación tal como se entregó sobre la v5.5.1 (v5.5.1-rsmax.3-beta).

## Cómo pasar a una versión comunitaria nueva (por ejemplo v5.5.3)

1. Traer la versión nueva y guardar la rama actual:

       git fetch upstream --tags
       git branch rsmax-5.5.2 rsmax

2. Trasladar los commits de RSMAX a la base nueva:

       git rebase --onto v5.5.3 v5.5.2 rsmax

3. Resolver los conflictos conservando siempre los dos lados: la corrección comunitaria y el cambio
   de RSMAX de la tabla de arriba. Conflictos habituales: `version.php`, `lang/en/zoom.php` (orden
   alfabético), `classes/privacy/provider.php` y su prueba (el número de elementos de metadatos).
4. Revisar a mano los puntos donde el proyecto original puede cambiar algo sin que git avise:
   - `lib.php`, alta y edición: que el anfitrión de una sala corporativa (`corporatepool = 1`) siga
     siendo la sala reservada, y que el flujo normal siga usando el del proyecto original.
   - `mod_form.php`: que los campos que la adaptación usa del formulario sigan existiendo.
   - `locallib.php`, `zoom_load_meeting`: que el inicio corporativo siga exigiendo designación,
     permiso y sesskey.
   - `classes/task/get_meeting_reports.php`: que sigan el borrado de obsoletos y el refresco.
   - `settings.php`, aviso de estilo de `$CFG->admin`: la línea del proyecto original no está modificada,
     solo lleva encima un comentario `phpcs:ignore` para que la integración continua no falle. Si la
     versión nueva ya corrige esa línea, quedarse con la del proyecto original y borrar los dos
     comentarios de RSMAX. Si no la corrige y git marca conflicto, conservar la línea nueva del original
     y volver a poner los comentarios encima.
5. `version.php`: versión comunitaria nueva + 1 y release `vX.Y.Z-rsmax.1`.
6. `db/upgrade.php`: mantener el bloque de RSMAX al final y **cambiar su número** (en la condición y
   en el savepoint) a la versión nueva. Es idempotente; así se ejecuta tanto en sitios que vienen de
   la versión comunitaria como en sitios que ya tenían la adaptación. Si la adaptación añade esquema
   nuevo, se añade dentro de ese mismo bloque con sus comprobaciones de existencia.
7. Validar: PHPUnit completo, Behat `@mod_zoom`, estilo, PHPDoc, validate y savepoints, y las dos
   actualizaciones reales: desde la versión comunitaria nueva y desde la adaptación anterior, con
   `admin/cli/check_database_schema.php` limpio en ambas.
8. Actualizar `INFORME_VALIDACION.md`, la cabecera de `GUIA_SALAS_CORPORATIVAS.md` y este archivo.
9. Generar el zip desde el commit: `git archive --prefix=zoom/ -o mod_zoom_vX.Y.Z-rsmax.1.zip rsmax`.

## Historial de la adaptación

- **v5.5.2-rsmax.1 (2026110601).** Traslado sobre la v5.5.2. Incluye todas las correcciones de
  seguridad y privacidad de esa versión. Sin cambios funcionales en la adaptación. Ajustes de
  integración: el anfitrión de una sala corporativa se conserva frente a la nueva regla comunitaria
  que fija el anfitrión en el alta; el bloque de actualización de base de datos pasa a ser único e
  idempotente; la matriz de integración continua es la del proyecto original sin Moodle 4.1.
- **v5.5.1-rsmax.3-beta (2026110100).** Última entrega sobre la v5.5.1.
- **beta 2 (2026103000).** Finalización por minutos de asistencia.
- **beta 1 (2026102700).** Salas corporativas.
