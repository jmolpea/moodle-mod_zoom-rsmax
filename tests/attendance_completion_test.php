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
 * Real attendance completion regression tests.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_zoom;

use advanced_testcase;
use mod_zoom\completion\custom_completion;
use mod_zoom\local\attendance;
use mod_zoom\task\get_meeting_reports;

/**
 * Verify interval unions, identity, report import and Moodle completion.
 * @covers \mod_zoom\local\attendance
 * @covers \mod_zoom\completion\custom_completion
 * @covers \mod_zoom\task\get_meeting_reports
 */
final class attendance_completion_test extends advanced_testcase {
    /** @var \stdClass Course fixture. */
    private $course;
    /** @var \stdClass Student fixture. */
    private $student;
    /** @var \stdClass Meeting fixture. */
    private $meeting;
    /** @var int Actual report session ID. */
    private $detailsid;

    /**
     * Create a course with automatic completion, without contacting Zoom.
     */
    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/mod/zoom/locallib.php');
        set_config('enablecompletion', 1);
        set_config('corporateenabled', 0, 'zoom');
        $this->course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($this->student->id, $this->course->id, 'student');
        $this->meeting = $this->getDataGenerator()->create_module('zoom', [
            'course' => $this->course->id, 'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionattendance' => 30, 'start_time' => 2000000000, 'duration' => 3600,
        ]);
        $this->detailsid = $DB->insert_record('zoom_meeting_details', (object) [
            'zoomid' => $this->meeting->id, 'uuid' => 'session-1', 'meeting_id' => $this->meeting->meeting_id,
            'start_time' => 2000000000, 'end_time' => 2000003600, 'duration' => 3600, 'topic' => 'Session',
        ]);
    }

    /**
     * Store an imported participant segment.
     * @param int $from Relative join time in seconds.
     * @param int $to Relative leave time in seconds.
     * @param int $verified Whether source email was verified.
     */
    private function segment(int $from, int $to, int $verified = 1): void {
        global $DB;
        $DB->insert_record('zoom_meeting_participants', (object) [
            'userid' => $this->student->id, 'zoomuserid' => 'attendee', 'detailsid' => $this->detailsid,
            'join_time' => 2000000000 + $from, 'leave_time' => 2000000000 + $to,
            'duration' => max(0, $to - $from), 'name' => 'Student', 'attendanceverified' => $verified,
        ]);
    }

    /**
     * Get the custom completion state from the cached course module.
     * @return int
     */
    private function state(): int {
        $cm = get_fast_modinfo($this->course->id)->get_cm($this->meeting->cmid);
        return (new custom_completion($cm, $this->student->id))->get_state('completionattendance');
    }

    /**
     * A join click or insufficient attendance must not satisfy the rule; the exact minimum does.
     */
    public function test_threshold_and_reconnection(): void {
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state());
        $this->segment(0, 900);
        $this->segment(1000, 1899);
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state());
        $this->segment(1899, 1900);
        $this->assertSame(1800, attendance::seconds($this->meeting->id, $this->student->id));
        $this->assertSame(COMPLETION_COMPLETE, $this->state());
    }

    /**
     * Reimported rows and simultaneous devices cannot manufacture additional time.
     */
    public function test_duplicate_devices_and_nested_intervals(): void {
        $this->segment(0, 1200);
        $this->segment(0, 1200);
        $this->segment(300, 600);
        $this->segment(900, 1500);
        $this->assertSame(1500, attendance::seconds($this->meeting->id, $this->student->id));
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state());
    }

    /**
     * Invalid intervals and unverified name-only matches cannot complete attendance.
     */
    public function test_unverified_identity_and_invalid_times(): void {
        $this->segment(0, 3600, 0);
        $this->segment(1000, 500);
        $this->assertSame(0, attendance::seconds($this->meeting->id, $this->student->id));
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state());
    }

    /**
     * Only time within the real session bounds counts.
     */
    public function test_clips_to_actual_session(): void {
        $this->segment(-600, 600);
        $this->segment(3000, 4200);
        $this->assertSame(1200, attendance::seconds($this->meeting->id, $this->student->id));
    }

    /**
     * Formatted reports distinguish source email from email inferred by legacy name matching.
     */
    public function test_source_email_verification(): void {
        $task = new get_meeting_reports();
        $raw = (object) ['id' => 'participant', 'user_id' => 'zoomuser',
            'name' => '(' . $this->student->id . ')' . fullname($this->student),
            'join_time' => '2033-05-18T03:33:20Z', 'leave_time' => '2033-05-18T04:03:20Z', 'duration' => 1800];
        $unverified = $task->format_participant(clone $raw, $this->detailsid, [], []);
        $this->assertEquals(0, $unverified['attendanceverified']);
        $raw->user_email = strtoupper($this->student->email);
        $verified = $task->format_participant($raw, $this->detailsid, [], []);
        $this->assertEquals(1, $verified['attendanceverified']);
    }

    /**
     * Importing reports updates Moodle completion and corrected reports revoke excess time.
     */
    public function test_report_import_and_correction_refresh_completion(): void {
        global $DB;
        $meeting = $DB->get_record('zoom_meeting_details', ['id' => $this->detailsid]);
        unset($meeting->id);
        $raw = (object) ['id' => 'participant', 'user_id' => 'zoomuser', 'name' => fullname($this->student),
            'user_email' => $this->student->email, 'join_time' => gmdate('c', 2000000000),
            'leave_time' => gmdate('c', 2000001800), 'duration' => 1800];
        $service = $this->getMockBuilder(webservice::class)->disableOriginalConstructor()
            ->onlyMethods(['get_meeting_participants'])->getMock();
        $service->method('get_meeting_participants')->willReturnCallback(static function () use ($raw) {
            return [clone $raw];
        });
        $task = new get_meeting_reports();
        $task->service = $service;
        $this->assertTrue($task->process_meeting_reports(clone $meeting));
        $this->assertSame(COMPLETION_COMPLETE, $this->state());
        $completion = new \completion_info($this->course);
        $cm = get_coursemodule_from_id('zoom', $this->meeting->cmid);
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cm, false, $this->student->id)->completionstate);
        $this->assertTrue($task->process_meeting_reports(clone $meeting));
        $this->assertSame(1800, attendance::seconds($this->meeting->id, $this->student->id));
        $raw->leave_time = gmdate('c', 2000000900);
        $raw->duration = 900;
        $this->assertTrue($task->process_meeting_reports(clone $meeting));
        $this->assertSame(900, attendance::seconds($this->meeting->id, $this->student->id));
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cm, false, $this->student->id)->completionstate);
    }
}
