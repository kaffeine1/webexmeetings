<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\webinar_roles_sync;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/fixtures/invitee_api_stub.php');

/** Webinar invitees follow course assignments until the webinar starts. */
final class webinar_roles_sync_test extends \advanced_testcase {
    private \stdClass $course;
    private \context_course $coursecontext;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $this->coursecontext = \context_course::instance($this->course->id);
    }

    private function assign(string $shortname, string $email): \stdClass {
        $user = $this->getDataGenerator()->create_user(['email' => $email]);
        role_assign(course_role_fixture::id($shortname), $user->id, $this->coursecontext);
        return $user;
    }

    private static function rows(int $meetingid): array {
        global $DB;
        $rows = [];
        foreach ($DB->get_records('webexmeetings_invitees', ['meetingid' => $meetingid]) as $row) {
            $rows[$row->email] = $row;
        }
        ksort($rows);
        return $rows;
    }

    public function test_creates_speakers_and_coordinator(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $this->assign('presenter', 'r@example.com');
        $this->assign('sailfortechsupport', 'st@example.com');
        $api = new invitee_api_stub();

        $result = (new webinar_roles_sync($api))->sync($meeting);

        $this->assertSame(['created' => 2, 'updated' => 0, 'removed' => 0, 'errors' => 0, 'skipped' => null], $result);
        $this->assertEqualsCanonicalizing([
            ['create', 'r@example.com', 'panelist'],
            ['create', 'st@example.com', 'cohost'],
        ], array_values(array_filter($api->calls, static fn($call) => $call[0] === 'create')));
        $rows = self::rows($meeting->id);
        $this->assertSame('panelist', $rows['r@example.com']->role);
        $this->assertSame('cohost', $rows['st@example.com']->role);
        $this->assertSame('synced', $rows['st@example.com']->status);
        $this->assertNotEmpty($rows['st@example.com']->inviteeid);
    }

    public function test_unchanged_assignments_make_no_webex_calls(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $this->assign('presenter', 'r@example.com');
        $api = new invitee_api_stub();
        $sync = new webinar_roles_sync($api);
        $sync->sync($meeting);
        $api->calls = [];

        $result = $sync->sync($meeting);

        $this->assertSame([], $api->calls);
        $this->assertSame(0, $result['created'] + $result['updated'] + $result['removed']);
    }

    public function test_takes_over_existing_webex_invitee_with_same_email(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $this->assign('sailfortechsupport', 'st@example.com');
        $api = new invitee_api_stub();
        $api->add_remote('manual-1', 'ST@example.com');

        $result = (new webinar_roles_sync($api))->sync($meeting);

        $this->assertSame(1, $result['updated']);
        $this->assertSame(['list', 'update'], $api->call_names());
        $this->assertSame('manual-1', self::rows($meeting->id)['st@example.com']->inviteeid);
        $this->assertTrue($api->remote['manual-1']->coHost);
    }

    public function test_role_change_updates_and_revocation_removes_only_managed_invitees(): void {
        global $DB;
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $user = $this->assign('presenter', 'r@example.com');
        $api = new invitee_api_stub();
        $api->add_remote('manual-evento', 'evento@example.com', true);
        $sync = new webinar_roles_sync($api);
        $sync->sync($meeting);
        $inviteeid = self::rows($meeting->id)['r@example.com']->inviteeid;

        role_unassign(course_role_fixture::id('presenter'), $user->id, $this->coursecontext->id);
        role_assign(course_role_fixture::id('sailfortechsupport'), $user->id, $this->coursecontext);
        $api->calls = [];
        $this->assertSame(1, $sync->sync($meeting)['updated']);
        $this->assertSame([['update', $inviteeid, 'r@example.com', 'cohost']], $api->calls);

        role_unassign(course_role_fixture::id('sailfortechsupport'), $user->id, $this->coursecontext->id);
        $api->calls = [];
        $this->assertSame(1, $sync->sync($meeting)['removed']);
        $this->assertSame([['delete', $inviteeid]], $api->calls);
        $this->assertSame([], self::rows($meeting->id));
        $this->assertSame(['manual-evento'], array_keys($api->remote));
        $this->assertFalse($DB->record_exists('webexmeetings_invitees', ['meetingid' => $meeting->id]));
    }

    public function test_nothing_changes_once_the_webinar_has_started(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + HOURSECS);
        $this->assign('presenter', 'r@example.com');
        $api = new invitee_api_stub();

        $result = (new webinar_roles_sync($api))->sync($meeting, (int)$meeting->start_time);

        $this->assertSame('started', $result['skipped']);
        $this->assertSame([], $api->calls);
    }

    public function test_meetings_are_left_alone(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS, 'meeting');
        $this->assign('presenter', 'r@example.com');
        $api = new invitee_api_stub();

        $this->assertSame('notwebinar', (new webinar_roles_sync($api))->sync($meeting)['skipped']);
        $this->assertSame([], $api->calls);
    }

    public function test_downgraded_coordinator_and_shared_email_are_visible(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $this->assign('sailfortechsupport', 'st@example.com');
        $this->assign('presenter', 'shared@example.com');
        $this->assign('sailforregia', 'shared@example.com');
        $api = new invitee_api_stub();
        $api->cohostrejected = ['st@example.com'];
        $sync = new webinar_roles_sync($api);

        $sync->sync($meeting);

        $rows = self::rows($meeting->id);
        $this->assertSame('cohost_downgraded', $rows['st@example.com']->status);
        $this->assertSame('synced', $rows['shared@example.com']->status);
        $this->assertStringContainsString('2', (string)$rows['shared@example.com']->message);

        // Once the account can host on the Webex site, the next run recovers the coordinator by itself.
        $api->cohostrejected = [];
        $api->calls = [];
        $this->assertSame(1, $sync->sync($meeting)['updated']);
        $this->assertSame([['update', $rows['st@example.com']->inviteeid, 'st@example.com', 'cohost']], $api->calls);
        $this->assertSame('synced', self::rows($meeting->id)['st@example.com']->status);
    }

    public function test_error_on_one_person_does_not_stop_the_others_and_is_retried(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $this->assign('presenter', 'bad@example.com');
        $this->assign('sailforregia', 'good@example.com');
        $api = new invitee_api_stub();
        $api->failures['bad@example.com'] = new \Exception('Webex API request failed (HTTP 400)');
        $sync = new webinar_roles_sync($api);

        $first = $sync->sync($meeting);

        $this->assertSame(1, $first['errors']);
        $this->assertSame(1, $first['created']);
        $rows = self::rows($meeting->id);
        $this->assertSame('error', $rows['bad@example.com']->status);
        $this->assertStringContainsString('HTTP 400', $rows['bad@example.com']->message);
        $this->assertSame('synced', $rows['good@example.com']->status);

        unset($api->failures['bad@example.com']);
        $second = $sync->sync($meeting);
        $this->assertSame(1, $second['created']);
        $this->assertSame('synced', self::rows($meeting->id)['bad@example.com']->status);
    }

    public function test_each_change_is_logged(): void {
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $user = $this->assign('sailfortechsupport', 'st@example.com');
        $sink = $this->redirectEvents();

        (new webinar_roles_sync(new invitee_api_stub()))->sync($meeting);

        $events = array_values(array_filter($sink->get_events(),
            static fn($event) => $event instanceof event\webinar_role_synced));
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame((int)$user->id, (int)$events[0]->relateduserid);
        $this->assertSame('created', $events[0]->other['action']);
        $this->assertSame('cohost', $events[0]->other['role']);
        $this->assertSame((int)$meeting->id, (int)$events[0]->objectid);
    }

    public function test_privacy_finds_and_deletes_invitee_rows_for_a_user(): void {
        global $DB;
        $meeting = webinar_fixture::create($this->course->id, time() + DAYSECS);
        $speaker = $this->assign('presenter', 'r@example.com');
        $this->assign('sailfortechsupport', 'st@example.com');
        (new webinar_roles_sync(new invitee_api_stub()))->sync($meeting);
        $cm = get_coursemodule_from_instance('webexmeetings', $meeting->id);
        $context = \context_module::instance($cm->id);

        $contexts = privacy\provider::get_contexts_for_userid($speaker->id)->get_contextids();
        $this->assertContainsEquals($context->id, $contexts);

        privacy\provider::delete_data_for_user(
            new \core_privacy\local\request\approved_contextlist($speaker, 'mod_webexmeetings', [$context->id]));

        $this->assertFalse($DB->record_exists('webexmeetings_invitees', ['userid' => $speaker->id]));
        $this->assertSame(1, $DB->count_records('webexmeetings_invitees', ['meetingid' => $meeting->id]));
    }
}
