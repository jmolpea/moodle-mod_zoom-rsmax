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
 * Corporate room reservations and Moodle host authorisation.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_zoom\local;

use context;
use context_course;
use context_module;
use moodle_exception;
use stdClass;

/**
 * Corporate rooms keep Zoom ownership separate from Moodle teaching permissions.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class corporate_pool {
    /** @var array Locks kept until shutdown, after Moodle's outer transaction commits. */
    private static $locks = [];

    /**
     * Read the explicit allowlist. Invalid or duplicate rows fail closed.
     * @return array Host ID => email and display name.
     */
    public static function rooms(): array {
        $rooms = [];
        foreach (preg_split('/\R/', trim((string) get_config('zoom', 'corporaterooms'))) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 3));
            if (
                count($parts) !== 3 || !preg_match('/^[a-zA-Z0-9_-]+$/', $parts[0]) ||
                    !validate_email($parts[1]) || $parts[2] === '' || isset($rooms[$parts[0]])
            ) {
                throw new moodle_exception('poolinvalidconfig', 'zoom');
            }
            foreach ($rooms as $room) {
                if (strtolower($room['email']) === strtolower($parts[1])) {
                    throw new moodle_exception('poolinvalidconfig', 'zoom');
                }
            }
            $rooms[$parts[0]] = ['email' => $parts[1], 'name' => $parts[2]];
        }
        return $rooms;
    }

    /**
     * Determine which creation/editing workflow applies, without trusting submitted flags.
     * @param stdClass $meeting Current record, or empty object for creation.
     * @return bool
     */
    public static function applies(stdClass $meeting): bool {
        return !empty($meeting->id) ? !empty($meeting->corporatepool) : (bool) get_config('zoom', 'corporateenabled');
    }

    /**
     * Resolve an enabled, explicitly allowed room.
     * @param string $hostid Zoom account user ID.
     * @return array
     */
    public static function room(string $hostid): array {
        $rooms = self::rooms();
        if (!get_config('zoom', 'corporateenabled') || !isset($rooms[$hostid])) {
            throw new moodle_exception('poolinvalidroom', 'zoom');
        }
        return $rooms[$hostid];
    }

    /**
     * Find a local reservation conflict, including ordinary mod_zoom and legacy meeting sessions.
     * Recurring legacy/ordinary meetings block the room conservatively.
     * @param string $hostid Zoom user ID.
     * @param int $start Unix timestamp.
     * @param int $duration Seconds.
     * @param int $exclude Meeting being edited.
     * @return bool
     */
    public static function busy(string $hostid, int $start, int $duration, int $exclude = 0): bool {
        global $DB;
        $room = self::room($hostid);
        $buffer = max(0, (int) get_config('zoom', 'corporatebuffer'), (int) get_config('zoom', 'firstabletojoin')) * 60;
        $params = ['hostid' => $hostid, 'exclude' => $exclude, 'finish' => $start + $duration + $buffer,
            'start' => $start - $buffer];
        $where = 'host_id = :hostid AND id <> :exclude AND meeting_id <> 0
                  AND (recurring = 1 OR (start_time < :finish AND start_time + duration > :start))';
        if ($DB->record_exists_select('zoom', $where, $params)) {
            return true;
        }
        if ($DB->get_manager()->table_exists('isyczoomav')) {
            $where = 'licencia = :email AND (recurring = 1 OR
                     (start_time < :finish AND start_time + duration > :start))';
            return $DB->record_exists_select('isyczoomav', $where, ['email' => $room['email'],
                'finish' => $params['finish'], 'start' => $params['start']]);
        }
        return false;
    }

    /**
     * Validate a scheduled reservation. This release deliberately excludes recurrence and webinars.
     * @param stdClass $meeting Form data.
     * @param int $exclude Current instance ID.
     */
    public static function validate(stdClass $meeting, int $exclude = 0): void {
        self::room((string) ($meeting->poolroom ?? $meeting->host_id ?? ''));
        if (!empty($meeting->recurring) || !empty($meeting->webinar)) {
            throw new moodle_exception('poolscheduledonly', 'zoom');
        }
        if (
            empty($meeting->start_time) || empty($meeting->duration) || $meeting->duration <= 0 ||
                $meeting->duration > 150 * 3600
        ) {
            throw new moodle_exception('poolinvalidtime', 'zoom');
        }
        if (
            self::busy(
                (string) ($meeting->poolroom ?? $meeting->host_id),
                (int) $meeting->start_time,
                (int) ceil($meeting->duration / 60) * 60,
                $exclude
            )
        ) {
            throw new moodle_exception('poolbusy', 'zoom');
        }
    }

    /**
     * Acquire a Moodle lock until request shutdown, including the outer module transaction.
     * @param string $hostid Room key.
     */
    public static function lock(string $hostid): void {
        if (isset(self::$locks[$hostid])) {
            return;
        }
        $factory = \core\lock\lock_config::get_lock_factory('mod_zoom_corporate');
        $lock = $factory->get_lock('room:' . $hostid, 10);
        if (!$lock) {
            throw new moodle_exception('poollocked', 'zoom');
        }
        self::$locks[$hostid] = $lock;
        \core_shutdown_manager::register_function(static function () use ($hostid): void {
            if (isset(self::$locks[$hostid])) {
                self::$locks[$hostid]->release();
                unset(self::$locks[$hostid]);
            }
        });
    }

    /**
     * List staff eligible for designation, using capabilities instead of role names.
     * @param context $context Activity or course context.
     * @return array Moodle user ID => name.
     */
    public static function candidates(context $context): array {
        global $USER;
        $users = get_users_by_capability($context, 'mod/zoom:starthost', 'u.*', 'u.lastname, u.firstname');
        if (!empty($USER->id) && has_capability('mod/zoom:starthost', $context)) {
            $users[$USER->id] = $USER;
        }
        $result = [];
        foreach ($users as $user) {
            if (
                !$user->deleted && !$user->suspended && !isguestuser($user) &&
                    has_capability('mod/zoom:view', $context, $user)
            ) {
                $result[$user->id] = fullname($user);
            }
        }
        return $result;
    }

    /**
     * Return saved designated staff.
     * @param int $zoomid Activity instance.
     * @return array Moodle user IDs.
     */
    public static function hosts(int $zoomid): array {
        global $DB;
        return array_values($DB->get_fieldset_select('zoom_pool_hosts', 'userid', 'zoomid = ?', [$zoomid]));
    }

    /**
     * Authorise at access time; a former teacher cannot keep host access through an old assignment.
     * @param stdClass $meeting Stored meeting.
     * @param context $context Real module context.
     * @param int $userid Moodle user ID.
     * @return bool
     */
    public static function can_start(stdClass $meeting, context $context, int $userid): bool {
        global $DB;
        if (empty($meeting->corporatepool) || !get_config('zoom', 'corporateenabled')) {
            return false;
        }
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0]);
        return $user && !isguestuser($user) && isset(self::rooms()[$meeting->host_id]) &&
            has_capability('mod/zoom:starthost', $context, $user) &&
            has_capability('mod/zoom:view', $context, $user) &&
            $DB->record_exists('zoom_pool_hosts', ['zoomid' => $meeting->id, 'userid' => $userid]);
    }

    /**
     * Apply corporate ownership, reserve, and delegate the standard meeting implementation.
     * @param stdClass $data Submitted meeting data.
     * @param mixed $mform Moodle activity form.
     * @param bool $update Whether updating an existing meeting.
     * @return mixed Standard callback result.
     */
    public static function save(stdClass $data, $mform, bool $update) {
        global $DB, $USER;
        $id = $update ? (int) ($data->instance ?? $data->id) : 0;
        $old = $id ? $DB->get_record('zoom', ['id' => $id], '*', MUST_EXIST) : null;
        $context = $id ? context_module::instance(get_coursemodule_from_instance('zoom', $id)->id) :
            context_course::instance($data->course);
        require_capability($update ? 'moodle/course:manageactivities' : 'mod/zoom:addinstance', $context);
        require_capability('mod/zoom:reservecorporate', $context);
        $data->poolroom = (string) ($data->poolroom ?? ($old->host_id ?? ''));
        if ($old && $old->host_id !== $data->poolroom) {
            throw new moodle_exception('poolroomimmutable', 'zoom');
        }
        $data->duration = (int) ceil(($data->duration ?? 0) / 60) * 60;
        self::room($data->poolroom);
        self::lock($data->poolroom);
        self::validate($data, $id);
        $hosts = isset($data->poolhosts) ? array_unique(array_map('intval', (array) $data->poolhosts)) :
            ($id ? self::hosts($id) : []);
        if (!$update) {
            $hosts[] = (int) $USER->id;
        }
        $hosts = array_unique($hosts);
        $candidates = self::candidates($context);
        foreach ($hosts as $userid) {
            if (!isset($candidates[$userid])) {
                throw new moodle_exception('poolinvalidhost', 'zoom');
            }
        }
        // Never trust the form's hidden Zoom host or alternative-host values.
        $data->corporatepool = 1;
        $data->host_id = $data->poolroom;
        $data->alternative_hosts = '';
        unset($data->schedule_for, $data->alternative_hosts_picker);
        $transaction = $DB->start_delegated_transaction();
        try {
            $result = $update ? zoom_update_instance_standard($data, $mform) : zoom_add_instance_standard($data, $mform);
            if ($result === false) {
                throw new moodle_exception('poolapifailed', 'zoom');
            }
            $zoomid = $id ?: (int) $result;
            $DB->delete_records('zoom_pool_hosts', ['zoomid' => $zoomid]);
            foreach ($hosts as $userid) {
                $DB->insert_record('zoom_pool_hosts', (object) ['zoomid' => $zoomid, 'userid' => $userid]);
            }
            $transaction->allow_commit();
            return $result;
        } catch (\Throwable $error) {
            $transaction->rollback($error);
        }
    }
}
