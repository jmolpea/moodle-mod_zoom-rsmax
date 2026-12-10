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
 * Attendance-based custom completion.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_zoom\completion;

use core_completion\activity_custom_completion;
use mod_zoom\local\attendance;

/**
 * Require a configurable minimum number of actual attendance minutes.
 */
class custom_completion extends activity_custom_completion {
    /**
     * Evaluate the attendance requirement independently of grades and join-button clicks.
     * @param string $rule Custom rule name.
     * @return int Completion state.
     */
    public function get_state(string $rule): int {
        global $DB;
        $this->validate_rule($rule);
        $minutes = (int) $DB->get_field('zoom', 'completionattendance', ['id' => $this->cm->instance], MUST_EXIST);
        return attendance::seconds((int) $this->cm->instance, (int) $this->userid) >= $minutes * 60 ?
            COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Get custom rule names.
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return ['completionattendance'];
    }

    /**
     * Describe the configured threshold for students.
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        $minutes = $this->cm->customdata['customcompletionrules']['completionattendance'] ?? 0;
        return ['completionattendance' => get_string('completiondetail:attendance', 'zoom', $minutes)];
    }

    /**
     * Get the display order of completion rules.
     * @return array
     */
    public function get_sort_order(): array {
        return ['completionview', 'completionattendance', 'completionusegrade', 'completionpassgrade'];
    }
}
