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
 * Attendance totals and completion refresh from imported Zoom reports.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_zoom\local;

/**
 * Calculate actual connected time without counting reconnections or devices twice.
 */
class attendance {
    /**
     * Get the union of verified attendance intervals, clipped to actual session bounds.
     *
     * @param int $zoomid Activity instance ID.
     * @param int $userid Moodle user ID.
     * @return int Whole seconds attended.
     */
    public static function seconds(int $zoomid, int $userid): int {
        global $DB;
        $sql = 'SELECT p.id, p.join_time, p.leave_time, p.duration, d.start_time, d.end_time
                  FROM {zoom_meeting_participants} p
                  JOIN {zoom_meeting_details} d ON d.id = p.detailsid
                 WHERE d.zoomid = :zoomid AND p.userid = :userid AND p.attendanceverified = 1
              ORDER BY p.join_time, p.leave_time';
        $records = $DB->get_recordset_sql($sql, ['zoomid' => $zoomid, 'userid' => $userid]);
        $intervals = [];
        foreach ($records as $record) {
            // Reported duration can be shorter than timestamps. Use the conservative bound.
            $start = max((int) $record->join_time, (int) $record->start_time);
            $end = min(
                (int) $record->leave_time,
                (int) $record->end_time,
                (int) $record->join_time + max(0, (int) $record->duration)
            );
            if ($end > $start) {
                $intervals[] = [$start, $end];
            }
        }
        $records->close();
        sort($intervals);
        $total = 0;
        $end = 0;
        foreach ($intervals as [$start, $finish]) {
            $total += max(0, $finish - max($start, $end));
            $end = max($end, $finish);
        }
        return $total;
    }

    /**
     * Refresh completion after each report import, even when no new rows were inserted.
     *
     * @param \stdClass $meeting Stored activity.
     * @param array $previoususers Users affected by report corrections.
     */
    public static function refresh(\stdClass $meeting, array $previoususers = []): void {
        global $DB;
        if (empty($meeting->completionattendance)) {
            return;
        }
        $cm = get_coursemodule_from_instance('zoom', $meeting->id, $meeting->course);
        if (!$cm) {
            return;
        }
        $completion = new \completion_info(get_course($meeting->course));
        if (!$completion->is_enabled($cm)) {
            return;
        }
        $sql = 'SELECT DISTINCT p.userid FROM {zoom_meeting_participants} p
                  JOIN {zoom_meeting_details} d ON d.id = p.detailsid
                 WHERE d.zoomid = :zoomid AND p.userid IS NOT NULL AND p.userid > 0';
        $users = array_unique(array_merge($previoususers, $DB->get_fieldset_sql($sql, ['zoomid' => $meeting->id])));
        foreach ($users as $userid) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, (int) $userid);
        }
    }
}
