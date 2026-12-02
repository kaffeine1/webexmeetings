<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\task\reconcile_webinar_roles;
use mod_webexmeetings\task\sync_webinar_roles;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/fixtures/invitee_api_stub.php');

/** Assignment changes reach future webinars through queued tasks. */
final class observer_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    private static function queued(): array {
        return array_values(\core\task\manager::get_adhoc_tasks(sync_webinar_roles::class));
    }

    public function test_mapped_assignment_in_course_with_future_webinar_queues_one_refresh(): void {
        $course = $this->getDataGenerator()->create_course();
        webinar_fixture::create($course->id, time() + DAYSECS);
        $user = $this->getDataGenerator()->create_user();
        $context = \context_course::instance($course->id);

        role_assign(course_role_fixture::id('presenter'), $user->id, $context);
        role_assign(course_role_fixture::id('sailfortechsupport'), $user->id, $context);
        role_unassign(course_role_fixture::id('presenter'), $user->id, $context->id);

        $tasks = self::queued();
        $this->assertCount(1, $tasks);
        $this->assertSame((int)$course->id, (int)$tasks[0]->get_custom_data()->courseid);
    }

    public function test_unmapped_role_or_no_future_webinar_queues_nothing(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        webinar_fixture::create($course->id, time() + DAYSECS);
        $past = $generator->create_course();
        webinar_fixture::create($past->id, time() - DAYSECS);
        $meetingonly = $generator->create_course();
        webinar_fixture::create($meetingonly->id, time() + DAYSECS, 'meeting');
        $user = $generator->create_user();

        $generator->enrol_user($user->id, $course->id, 'student');
        role_assign(course_role_fixture::id('presenter'), $user->id, \context_course::instance($past->id));
        role_assign(course_role_fixture::id('presenter'), $user->id, \context_course::instance($meetingonly->id));

        $this->assertSame([], self::queued());
    }

    public function test_adhoc_and_scheduled_tasks_sync_future_webinars_only(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $future = webinar_fixture::create($course->id, time() + DAYSECS);
        $started = webinar_fixture::create($course->id, time() - 60);
        $user = $generator->create_user(['email' => 'r@example.com']);
        role_assign(course_role_fixture::id('presenter'), $user->id, \context_course::instance($course->id));
        $api = new invitee_api_stub();

        $adhoc = new class extends sync_webinar_roles {
            public ?invitee_api_stub $stub = null;
            protected function api(): \mod_webexmeetings\external\webex_api {
                return $this->stub;
            }
        };
        $adhoc->stub = $api;
        $adhoc->set_custom_data(['courseid' => $course->id]);
        $this->expectOutputRegex('/created 1/');
        $adhoc->execute();

        $this->assertTrue($DB->record_exists('webexmeetings_invitees', ['meetingid' => $future->id]));
        $this->assertFalse($DB->record_exists('webexmeetings_invitees', ['meetingid' => $started->id]));

        $DB->delete_records('webexmeetings_invitees');
        $api->remote = [];
        $scheduled = new class extends reconcile_webinar_roles {
            public ?invitee_api_stub $stub = null;
            protected function api(): \mod_webexmeetings\external\webex_api {
                return $this->stub;
            }
        };
        $scheduled->stub = $api;
        $scheduled->execute();
        $this->assertSame(1, $DB->count_records('webexmeetings_invitees'));
    }
}
