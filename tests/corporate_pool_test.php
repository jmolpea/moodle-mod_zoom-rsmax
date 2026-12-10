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
 * Corporate reservation, authorisation and privacy regression tests.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_zoom;

use advanced_testcase;
use context_module;
use mod_zoom\local\corporate_pool;
use mod_zoom\privacy\provider;
use moodle_exception;

/**
 * Test corporate room invariants without contacting Zoom.
 *
 * @covers \mod_zoom\local\corporate_pool
 * @covers \mod_zoom\privacy\provider
 */
final class corporate_pool_test extends advanced_testcase {
    /**
     * Prepare an explicit room allowlist.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/zoom/locallib.php');
        require_once($CFG->dirroot . '/mod/zoom/lib.php');
        set_config('corporaterooms', "roomA|rooma@example.org|Room A\nroomB|roomb@example.org|Room B", 'zoom');
        set_config('corporatebuffer', 0, 'zoom');
        set_config('firstabletojoin', 0, 'zoom');
    }

    /**
     * Create a stored meeting fixture before enabling corporate creation.
     * @param array $extra Overrides.
     * @return \stdClass
     */
    private function meeting(array $extra = []): \stdClass {
        set_config('corporateenabled', 0, 'zoom');
        $this->assertFalse((bool) get_config('zoom', 'corporateenabled'));
        $course = $this->getDataGenerator()->create_course();
        $this->assertFalse((bool) get_config('zoom', 'corporateenabled'));
        $meeting = $this->getDataGenerator()->create_module('zoom', $extra + [
            'course' => $course->id, 'host_id' => 'roomA', 'start_time' => 2000000000,
            'duration' => 3600, 'meeting_id' => '12345', 'exists_on_zoom' => 1,
        ]);
        set_config('corporateenabled', 1, 'zoom');
        return $meeting;
    }

    /**
     * Room parser preserves stable identifiers.
     */
    public function test_room_allowlist(): void {
        set_config('corporateenabled', 1, 'zoom');
        $this->assertSame('Room A', corporate_pool::room('roomA')['name']);
        $this->expectException(moodle_exception::class);
        corporate_pool::room('unlisted');
    }

    /**
     * Duplicate email aliases must not create independent booking identities.
     */
    public function test_duplicate_account_is_rejected(): void {
        set_config('corporaterooms', "one|same@example.org|A\ntwo|SAME@example.org|B", 'zoom');
        $this->expectException(moodle_exception::class);
        corporate_pool::rooms();
    }

    /**
     * Overlap checks detect containment and allow adjacent sessions with zero buffer.
     */
    public function test_overlap_boundaries_and_exclusion(): void {
        $meeting = $this->meeting();
        $this->assertTrue(corporate_pool::busy('roomA', 2000000100, 60));
        $this->assertTrue(corporate_pool::busy('roomA', 1999999900, 4000));
        $this->assertFalse(corporate_pool::busy('roomA', 1999996400, 3600));
        $this->assertFalse(corporate_pool::busy('roomA', 2000003600, 3600));
        $this->assertFalse(corporate_pool::busy('roomB', 2000000100, 60));
        $this->assertFalse(corporate_pool::busy('roomA', 2000000100, 60, $meeting->id));
        set_config('corporatebuffer', 10, 'zoom');
        $this->assertTrue(corporate_pool::busy('roomA', 2000003600, 60));
        $this->assertFalse(corporate_pool::busy('roomA', 2000004200, 60));
    }

    /**
     * An existing recurring meeting conservatively blocks its institutional account.
     */
    public function test_existing_recurring_booking_blocks_room(): void {
        $this->meeting(['recurring' => 1]);
        $this->assertTrue(corporate_pool::busy('roomA', 2100000000, 3600));
    }

    /**
     * Restored placeholders must not reserve a room indefinitely.
     */
    public function test_restored_placeholder_does_not_block(): void {
        $this->meeting(['meeting_id' => 0]);
        $this->assertFalse(corporate_pool::busy('roomA', 2000000000, 3600));
    }

    /**
     * The supported schedule scope is enforced on the server.
     */
    public function test_recurrence_is_rejected(): void {
        set_config('corporateenabled', 1, 'zoom');
        $this->expectExceptionMessage(get_string('poolscheduledonly', 'zoom'));
        corporate_pool::validate((object) ['poolroom' => 'roomA', 'recurring' => 1,
            'start_time' => 2000000000, 'duration' => 3600]);
    }

    /**
     * Explicit designation and a live teaching capability are both necessary.
     */
    public function test_host_designation_and_permission_revocation(): void {
        global $DB;
        $meeting = $this->meeting();
        $DB->set_field('zoom', 'corporatepool', 1, ['id' => $meeting->id]);
        $meeting->corporatepool = 1;
        $teacher = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $meeting->course, 'editingteacher');
        $this->getDataGenerator()->enrol_user($student->id, $meeting->course, 'student');
        $context = context_module::instance($meeting->cmid);
        $this->assertFalse(corporate_pool::can_start($meeting, $context, $teacher->id));
        foreach ([$teacher->id, $student->id] as $id) {
            $DB->insert_record('zoom_pool_hosts', (object) ['zoomid' => $meeting->id, 'userid' => $id]);
        }
        $this->assertTrue(corporate_pool::can_start($meeting, $context, $teacher->id));
        $this->assertFalse(corporate_pool::can_start($meeting, $context, $student->id));
        $role = $DB->get_record('role', ['shortname' => 'editingteacher']);
        assign_capability('mod/zoom:starthost', CAP_PROHIBIT, $role->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(corporate_pool::can_start($meeting, $context, $teacher->id));
    }

    /**
     * Suspended users and a disabled feature cannot start corporate sessions.
     */
    public function test_suspension_and_disable_revoke_access(): void {
        global $DB;
        $meeting = $this->meeting();
        $meeting->corporatepool = 1;
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $meeting->course, 'teacher');
        $DB->insert_record('zoom_pool_hosts', (object) ['zoomid' => $meeting->id, 'userid' => $teacher->id]);
        $context = context_module::instance($meeting->cmid);
        $this->assertTrue(corporate_pool::can_start($meeting, $context, $teacher->id));
        set_config('corporateenabled', 0, 'zoom');
        $this->assertFalse(corporate_pool::can_start($meeting, $context, $teacher->id));
        set_config('corporateenabled', 1, 'zoom');
        $DB->set_field('user', 'suspended', 1, ['id' => $teacher->id]);
        $this->assertFalse(corporate_pool::can_start($meeting, $context, $teacher->id));
    }

    /**
     * Personal data discovery and erasure include host designations.
     */
    public function test_privacy_discovery_and_erasure(): void {
        global $DB;
        $meeting = $this->meeting();
        $user = $this->getDataGenerator()->create_user();
        $DB->insert_record('zoom_pool_hosts', (object) ['zoomid' => $meeting->id, 'userid' => $user->id]);
        $context = context_module::instance($meeting->cmid);
        $contexts = provider::get_contexts_for_userid($user->id)->get_contextids();
        $this->assertContains((int) $context->id, array_map('intval', $contexts));
        $list = new \core_privacy\local\request\userlist($context, 'mod_zoom');
        provider::get_users_in_context($list);
        $this->assertContains((int) $user->id, array_map('intval', $list->get_userids()));
        $approved = new \core_privacy\local\request\approved_contextlist($user, 'mod_zoom', [$context->id]);
        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('zoom_pool_hosts', ['userid' => $user->id]));
    }

    /**
     * A corporate form cannot change the Zoom owner of an existing meeting.
     */
    public function test_room_change_is_rejected(): void {
        global $DB;
        $meeting = $this->meeting();
        $DB->set_field('zoom', 'corporatepool', 1, ['id' => $meeting->id]);
        $this->setAdminUser();
        $this->expectExceptionMessage(get_string('poolroomimmutable', 'zoom'));
        corporate_pool::save((object) ['instance' => $meeting->id, 'poolroom' => 'roomB'], null, true);
    }

    /**
     * Students cannot bypass the form to reserve a corporate room.
     */
    public function test_student_cannot_reserve(): void {
        $meeting = $this->meeting();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $meeting->course, 'student');
        $this->setUser($user);
        $this->expectException(\required_capability_exception::class);
        corporate_pool::save((object) ['course' => $meeting->course, 'poolroom' => 'roomB'], null, false);
    }

    /**
     * Selection is kept separate from the hidden Zoom host submitted by the browser.
     */
    public function test_new_meeting_uses_room_and_designates_creator(): void {
        global $DB;
        $meeting = $this->meeting();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $meeting->course, 'editingteacher');
        $this->setUser($user);
        $created = $this->getDataGenerator()->create_module('zoom', [
            'course' => $meeting->course, 'poolroom' => 'roomB', 'host_id' => 'tampered',
            'start_time' => 2000000000, 'duration' => 3600,
        ]);
        $stored = $DB->get_record('zoom', ['id' => $created->id]);
        $this->assertSame('roomB', $stored->host_id);
        $this->assertEquals(1, $stored->corporatepool);
        $this->assertEquals([$user->id], corporate_pool::hosts($created->id));
    }

    /**
     * Corporate creation never invokes the upstream licence-recycling operation.
     */
    public function test_api_creation_never_recycles(): void {
        set_config('corporateenabled', 1, 'zoom');
        $service = $this->getMockBuilder(webservice::class)->disableOriginalConstructor()
            ->onlyMethods(['get_user', 'provide_license', 'get_access_token', 'get_curl_object', 'make_curl_call'])->getMock();
        $service->expects($this->once())->method('get_user')->with('roomA')->willReturn((object) ['type' => 2]);
        $service->expects($this->never())->method('provide_license');
        $service->method('get_access_token')->willReturn('test');
        $curl = $this->getMockBuilder(\curl::class)->disableOriginalConstructor()
            ->onlyMethods(['get_info', 'get_errno', 'setHeader'])->getMock();
        $curl->method('get_info')->willReturn(['http_code' => 200]);
        $curl->method('get_errno')->willReturn(0);
        $service->method('get_curl_object')->willReturn($curl);
        $service->expects($this->once())->method('make_curl_call')->willReturn('{"id":123}');
        $result = $service->create_meeting((object) [
            'corporatepool' => 1, 'host_id' => 'roomA', 'name' => 'Room test', 'recurring' => 0,
            'option_host_video' => 0, 'option_audio' => 'both', 'option_participants_video' => 0,
            'option_jbh' => 0, 'option_waiting_room' => 1, 'option_mute_upon_entry' => 1,
            'option_auto_recording' => 'none', 'start_time' => 2000000000, 'duration' => 3600,
        ], null);
        $this->assertEquals(123, $result->id);
    }
    /**
     * A teacher without a personal Zoom account can render the corporate form.
     */
    public function test_form_without_personal_zoom_account(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/moodleform_mod.php');
        require_once($CFG->dirroot . '/mod/zoom/mod_form.php');
        set_config('enablecompletion', 1);
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        set_config('corporateenabled', 1, 'zoom');
        set_config('allowrecordingchangeoption', 0, 'zoom');
        $PAGE->set_course($course);
        $PAGE->set_url('/course/modedit.php', ['add' => 'zoom', 'course' => $course->id]);
        $cache = \cache::make('mod_zoom', 'zoommeetingsecurity');
        $cache->set('roomA', (object) [
            'meeting_password_requirement' => (object) webservice::DEFAULT_MEETING_PASSWORD_REQUIREMENT,
            'end_to_end_encrypted_meetings' => false,
        ]);
        $current = (object) ['instance' => 0, 'course' => $course->id, 'modulename' => 'zoom',
            'section' => 0, 'coursemodule' => 0, 'add' => 'zoom'];
        $form = new \mod_zoom_mod_form($current, 0, null, $course);
        $html = $form->render();
        $this->assertStringContainsString('Corporate room', $html);
        $this->assertStringContainsString('completionattendance', $html);
        $this->assertStringContainsString('Staff authorised', $html);
        $this->assertStringNotContainsString('Unable to find your account', $html);
    }

    /**
     * Students receive only the attendee URL, even when their email appears in a forged alternative-host field.
     */
    public function test_student_launch_never_receives_host_url(): void {
        global $DB;
        $meeting = $this->meeting(['start_time' => time() - 60, 'join_url' => 'https://example.org/attendee']);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $meeting->course, 'student');
        $DB->update_record('zoom', (object) ['id' => $meeting->id, 'corporatepool' => 1,
            'alternative_hosts' => $student->email]);
        $this->setUser($student);
        $result = zoom_load_meeting($meeting->cmid, context_module::instance($meeting->cmid));
        $this->assertStringStartsWith('https://example.org/attendee?', $result['nexturl']->out(false));
    }

    /**
     * Corporate host links require a valid Moodle session key before any API call.
     */
    public function test_host_launch_requires_session_key(): void {
        global $DB;
        $meeting = $this->meeting(['start_time' => time() - 60]);
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $meeting->course, 'teacher');
        $DB->set_field('zoom', 'corporatepool', 1, ['id' => $meeting->id]);
        $DB->insert_record('zoom_pool_hosts', (object) ['zoomid' => $meeting->id, 'userid' => $teacher->id]);
        $this->setUser($teacher);
        $this->expectException(moodle_exception::class);
        $this->expectExceptionMessage(get_string('missingparam', 'error', 'sesskey'));
        zoom_load_meeting($meeting->cmid, context_module::instance($meeting->cmid));
    }
}
