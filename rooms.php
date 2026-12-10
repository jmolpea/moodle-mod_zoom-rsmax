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
 * Permission-protected daily room agenda, using Moodle user timezones.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');

$courseid = required_param('courseid', PARAM_INT);
$date = optional_param('date', userdate(time(), '%Y-%m-%d'), PARAM_RAW_TRIMMED);
$filter = optional_param('room', '', PARAM_ALPHANUMEXT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('mod/zoom:reservecorporate', $context);
$rooms = \mod_zoom\local\corporate_pool::rooms();
$timezone = \core_date::get_user_timezone_object();
$day = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);
if (!$day || $day->format('Y-m-d') !== $date || ($filter !== '' && !isset($rooms[$filter]))) {
    throw new moodle_exception('invalidparameter');
}
$start = $day->getTimestamp();
$end = $day->modify('+1 day')->getTimestamp();
$PAGE->set_url('/mod/zoom/rooms.php', ['courseid' => $courseid, 'date' => $date, 'room' => $filter]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('poolcalendar', 'zoom'));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('poolcalendar', 'zoom'));
echo html_writer::tag('p', get_string('poolcalendarhelp', 'zoom'));
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url->out_omit_querystring()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $courseid]);
echo html_writer::tag('label', get_string('pooldate', 'zoom'), ['for' => 'pooldate']);
echo html_writer::empty_tag('input', ['type' => 'date', 'name' => 'date', 'id' => 'pooldate', 'value' => $date]);
$options = ['' => get_string('poolallrooms', 'zoom')];
foreach ($rooms as $id => $room) {
    $options[$id] = $room['name'];
}
echo html_writer::tag('label', get_string('poolroom', 'zoom'), ['for' => 'menuroom']);
echo html_writer::select($options, 'room', $filter, false);
echo html_writer::tag('button', get_string('show'), ['type' => 'submit', 'class' => 'btn btn-primary', 'id' => 'poolshow']);
echo html_writer::end_tag('form');
$table = new html_table();
$table->head = [get_string('poolroom', 'zoom'), get_string('start_time', 'zoom'), get_string('endtime', 'zoom')];
foreach ($rooms as $id => $room) {
    if ($filter !== '' && $filter !== $id) {
        continue;
    }
    $sql = 'SELECT id, start_time, duration, recurring FROM {zoom}
            WHERE host_id = :hostid AND meeting_id <> 0 AND
            (recurring = 1 OR (start_time < :finish AND start_time + duration > :start)) ORDER BY start_time';
    $records = $DB->get_records_sql($sql, ['hostid' => $id, 'finish' => $end, 'start' => $start]);
    if ($DB->get_manager()->table_exists('isyczoomav')) {
        $sql = 'SELECT id, start_time, duration, recurring FROM {isyczoomav}
                WHERE licencia = :email AND
                (recurring = 1 OR (start_time < :finish AND start_time + duration > :start)) ORDER BY start_time';
        $records = array_merge(array_values($records), array_values($DB->get_records_sql(
            $sql,
            ['email' => $room['email'], 'finish' => $end, 'start' => $start]
        )));
    }
    foreach ($records as $record) {
        $from = $record->recurring ? $start : $record->start_time;
        $to = $record->recurring ? $end : $record->start_time + $record->duration;
        $table->data[] = [s($room['name']), userdate($from), userdate($to)];
    }
}
echo html_writer::table($table);
echo $OUTPUT->footer();
