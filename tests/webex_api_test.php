<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\external\webex_api;

defined('MOODLE_INTERNAL') || die();

/** HTTP responses queued without contacting Webex. */
final class webex_api_stub extends webex_api {
    public array $responses = [];
    public array $requests = [];

    protected function request(string $method, string $url, ?array $data = null): array {
        $this->requests[] = compact('method', 'url', 'data');
        $response = array_shift($this->responses);
        if ($response instanceof \Throwable) {
            throw $response;
        }
        if (!is_array($response)) {
            throw new \coding_exception('Missing fake Webex response');
        }
        return $response;
    }
}

/**
 * Preflight checks for the meeting lifecycle and attendance API.
 *
 * @package mod_webexmeetings
 */
final class webex_api_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('auth_method', 'bot', 'mod_webexmeetings');
        set_config('personal_token', 'fake-token', 'mod_webexmeetings');
    }

    private static function response($body, array $headers = []): array {
        return ['body' => $body, 'headers' => $headers];
    }

    public function test_create_requires_id_and_join_link_and_uses_utc(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)[
            'id' => 'series-1', 'webLink' => 'https://example.webex.com/join/1',
        ]);
        $start = strtotime('2026-10-01T14:00:00Z');
        $data = (object)[
            'name' => 'Preflight', 'start_time' => $start, 'end_time' => $start + 3600,
            'meeting_password' => 'valid-password', 'recurring' => 0,
        ];
        $oldtimezone = date_default_timezone_get();
        try {
            date_default_timezone_set('Europe/Rome');
            $created = $api->create_meeting($data);
        } finally {
            date_default_timezone_set($oldtimezone);
        }
        $this->assertSame('series-1', $created->id);
        $this->assertSame('POST', $api->requests[0]['method']);
        $this->assertSame('2026-10-01T14:00:00Z', $api->requests[0]['data']['start']);
        $this->assertSame('2026-10-01T15:00:00Z', $api->requests[0]['data']['end']);
        $this->assertSame('valid-password', $api->requests[0]['data']['password']);
        $this->assertArrayNotHasKey('scheduledType', $api->requests[0]['data']);
        $this->assertArrayNotHasKey('templateId', $api->requests[0]['data']);

        $api->responses[] = self::response((object)['id' => 'series-2']);
        $this->expectException(\Exception::class);
        $api->create_meeting($data);
    }

    public function test_webinar_uses_the_approved_template_and_manual_recording(): void {
        $api = new webex_api_stub();
        set_config('webinar_template_id', ' webinar-template ', 'mod_webexmeetings');
        set_config('webinar_use_default_template', 1, 'mod_webexmeetings');
        $api->responses[] = self::response((object) [
            'id' => 'webinar-1', 'webLink' => 'https://example.webex.com/join/1', 'scheduledType' => 'webinar',
        ]);
        $start = strtotime('2026-11-25T14:00:00Z');
        $result = $api->create_meeting((object) [
            'name' => 'Webinar', 'start_time' => $start, 'end_time' => $start + 3600, 'scheduled_type' => 'webinar',
        ]);
        $this->assertSame('webinar-1', $result->id);
        $request = $api->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://webexapis.com/v1/meetings', $request['url']);
        $data = $request['data'];
        $this->assertSame('webinar', $data['scheduledType']);
        $this->assertSame('webinar-template', $data['templateId']);
        $this->assertFalse($data['enabledWebcastView']);
        $this->assertFalse($data['enabledJoinBeforeHost']);
        $this->assertFalse($data['enabledAutoRecordMeeting']);
        $this->assertFalse($data['allowAnyUserToBeCoHost']);
        foreach (['recurrence', 'allowFirstUserToBeCoHost', 'invitees'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }

    public function test_invalid_webinar_does_not_call_webex(): void {
        foreach ([
            ['webinar', false, ' ', 'webinartemplaterequired'],
            ['webinar', true, 'template', 'webinarrecurringunsupported'],
            ['unknown', false, 'template', 'invalidscheduledtype'],
        ] as [$type, $recurring, $template, $errorcode]) {
            set_config('webinar_template_id', $template, 'mod_webexmeetings');
            $api = new webex_api_stub();
            try {
                $api->create_meeting((object) ['scheduled_type' => $type, 'recurring' => $recurring]);
                $this->fail('Invalid Webex scheduling parameters were accepted');
            } catch (\moodle_exception $e) {
                $this->assertSame($errorcode, $e->errorcode);
                $this->assertSame([], $api->requests);
            }
        }
    }

    public function test_webinar_uses_webex_defaults_without_sending_a_template_id(): void {
        set_config('webinar_template_id', ' ', 'mod_webexmeetings');
        set_config('webinar_use_default_template', 1, 'mod_webexmeetings');
        $api = new webex_api_stub();
        $api->responses[] = self::response((object) [
            'id' => 'webinar-1', 'webLink' => 'https://example.webex.com/join/1', 'scheduledType' => 'webinar',
        ]);
        $start = strtotime('2026-11-25T14:00:00Z');
        $created = $api->create_meeting((object) [
            'name' => 'Webinar', 'start_time' => $start, 'end_time' => $start + 3600, 'scheduled_type' => 'webinar',
        ]);
        $this->assertSame('webinar-1', $created->id);
        $this->assertCount(1, $api->requests);
        $data = $api->requests[0]['data'];
        $this->assertSame('webinar', $data['scheduledType']);
        $this->assertArrayNotHasKey('templateId', $data);
        $this->assertFalse($data['enabledWebcastView']);
        $this->assertFalse($data['enabledJoinBeforeHost']);
        $this->assertFalse($data['enabledAutoRecordMeeting']);
        $this->assertFalse($data['allowAnyUserToBeCoHost']);
    }

    public function test_hidden_recurrence_rejects_creation_without_contacting_provider(): void {
        require_once(__DIR__ . '/../lib.php');
        set_config('hide_recurring_meeting', 1, 'mod_webexmeetings');
        $api = new webex_api_stub();
        foreach (['webexmeetings_add_instance', [$api, 'create_meeting']] as $create) {
            try {
                $create((object)['scheduled_type' => 'meeting', 'recurring' => 1]);
                $this->fail('Hidden recurrence accepted');
            } catch (\moodle_exception $e) {
                $this->assertSame('recurringmeetingdisabled', $e->errorcode);
            }
        }
        $this->assertSame([], $api->requests);
    }

    public function test_hidden_password_is_omitted_without_changing_lobby_payload(): void {
        $api = new webex_api_stub();
        $start = time() + HOURSECS;
        $meeting = (object) [
            'meeting_id' => 'synthetic', 'name' => 'Meeting',
            'start_time' => $start, 'end_time' => $start + HOURSECS,
            'meeting_password' => '',
        ];
        $created = self::response((object)['id' => 'synthetic', 'webLink' => 'https://example.webex.com/join/synthetic']);
        $updated = self::response(null);
        $api->responses = [$created, $updated, $created, $updated];
        $api->create_meeting($meeting);
        $api->update_meeting($meeting);
        set_config('hide_meeting_password', 1, 'mod_webexmeetings');
        $meeting->meeting_password = 'forged-password';
        $meeting->password = 'forged-stored-password';
        $meeting->unlockedMeetingJoinSecurity = 'allowJoin';
        $meeting->enableAutomaticLock = true;
        $api->create_meeting($meeting);
        $api->update_meeting($meeting);
        $this->assertArrayNotHasKey('password', $api->requests[0]['data']);
        $this->assertArrayNotHasKey('password', $api->requests[1]['data']);
        $this->assertSame($api->requests[0]['data'], $api->requests[2]['data']);
        $this->assertSame($api->requests[1]['data'], $api->requests[3]['data']);
    }

    public function test_create_refuses_an_unconfirmed_webinar(): void {
        set_config('webinar_template_id', 'template', 'mod_webexmeetings');
        $api = new webex_api_stub();
        $api->responses[] = self::response((object) [
            'id' => 'series-1', 'webLink' => 'https://example.webex.com/join/1', 'scheduledType' => 'meeting',
        ]);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('webinartypenotconfirmed', 'mod_webexmeetings'));
        $api->create_meeting((object) [
            'name' => 'Webinar', 'start_time' => time() + HOURSECS, 'scheduled_type' => 'webinar',
        ]);
    }

    public function test_updating_a_meeting_with_hidden_fields_preserves_its_settings_and_attendance(): void {
        global $DB;
        require_once(__DIR__ . '/../lib.php');
        foreach (['recurring_meeting', 'meeting_password', 'track_attendance', 'min_duration'] as $field) {
            set_config('hide_' . $field, 1, 'mod_webexmeetings');
        }
        set_config('default_track_attendance', 1, 'mod_webexmeetings');
        set_config('default_min_duration', 0, 'mod_webexmeetings');
        $start = time() + HOURSECS;
        $id = $DB->insert_record('webexmeetings', (object) [
            'name' => 'Series', 'scheduled_type' => 'meeting', 'recurring' => 1,
            'meeting_id' => 'synthetic-series', 'start_time' => $start, 'end_time' => $start + HOURSECS,
            'password' => 'provider-password', 'track_attendance' => 0, 'min_duration' => 30,
        ]);
        $presenceid = $DB->insert_record('webexmeetings_attendance', (object)[
            'meetingid' => $id, 'userid' => 2, 'join_time' => $start, 'duration' => 180,
        ]);
        $presence = $DB->get_record('webexmeetings_attendance', ['id' => $presenceid], '*', MUST_EXIST);
        \curl::mock_response('{}');
        $this->assertTrue(webexmeetings_update_instance((object) [
            'instance' => $id, 'name' => 'Renamed series', 'start_time' => $start, 'end_time' => $start + HOURSECS,
            'recurring' => 0, 'meeting_password' => 'forged-password', 'password' => 'forged-stored-password',
            'track_attendance' => 1, 'min_duration' => 0,
        ]));
        $meeting = $DB->get_record('webexmeetings', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('Renamed series', $meeting->name);
        $this->assertSame(1, (int)$meeting->recurring);
        $this->assertSame('provider-password', $meeting->password);
        $this->assertSame(0, (int)$meeting->track_attendance);
        $this->assertSame(30, (int)$meeting->min_duration);
        $this->assertEquals($presence, $DB->get_record('webexmeetings_attendance', ['id' => $presenceid], '*', MUST_EXIST));
    }

    public function test_webinar_schedule_update_does_not_replace_template_or_type(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response(null);
        $data = (object) [
            'meeting_id' => 'webinar-1', 'scheduled_type' => 'webinar', 'name' => 'Updated',
            'start_time' => strtotime('2026-11-25T14:00:00Z'), 'end_time' => strtotime('2026-11-25T15:00:00Z'),
        ];
        $this->assertTrue($api->update_meeting($data));
        $this->assertSame([
            'method' => 'PATCH',
            'url' => 'https://webexapis.com/v1/meetings/webinar-1',
            'data' => ['title' => 'Updated', 'start' => '2026-11-25T14:00:00Z', 'end' => '2026-11-25T15:00:00Z'],
        ], $api->requests[0]);
    }

    public function test_update_uses_submitted_password_and_propagates_failure(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response(null);
        $data = (object)[
            'meeting_id' => 'series-1', 'name' => 'Updated',
            'start_time' => strtotime('2026-10-01T14:00:00Z'),
            'end_time' => strtotime('2026-10-01T15:00:00Z'),
            'meeting_password' => 'new-password', 'password' => 'old-password',
        ];
        $this->assertTrue($api->update_meeting($data));
        $this->assertSame('new-password', $api->requests[0]['data']['password']);
        $api->responses[] = new \Exception('Webex API request failed (HTTP 403)');
        $this->expectException(\Exception::class);
        $api->update_meeting($data);
    }

    public function test_connection_checks_identity_and_meeting_read_access(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['id' => 'person-1']);
        $api->responses[] = self::response((object)['items' => []]);
        $this->assertTrue($api->test_connection());
        $this->assertCount(2, $api->requests);
        $this->assertStringContainsString('/people/me', $api->requests[0]['url']);
        $this->assertStringContainsString('/meetings?', $api->requests[1]['url']);
    }

    public function test_personal_join_uses_explicit_identity_and_never_returns_host_link(): void {
        $api = new webex_api_stub();
        $link = 'https://customer.webex.com/wbxmjs/join?integrationJoinToken=synthetic';
        $api->responses[] = self::response((object)['joinLink' => $link,
            'startLink' => 'https://customer.webex.com/host?integrationJoinToken=host-only']);
        $this->assertSame($link, $api->get_join_link('series-1', 'student@example.invalid', 'Synthetic Student'));
        $this->assertSame('POST', $api->requests[0]['method']);
        $this->assertSame('https://webexapis.com/v1/meetings/join', $api->requests[0]['url']);
        $this->assertSame(['meetingId' => 'series-1', 'joinDirectly' => false, 'expirationMinutes' => 5,
            'email' => 'student@example.invalid', 'displayName' => 'Synthetic Student'], $api->requests[0]['data']);
    }

    public function test_personal_join_rejects_missing_untrusted_or_host_only_links(): void {
        foreach ([null, '', 'http://customer.webex.com/join', 'https://webex.com.evil.test/join',
                'https://evil.invalid\\.webex.com/join',
                'https://user@customer.webex.com/join', 'https://customer.webex.com:444/join',
                "https://customer.webex.com/join\r\nInjected: yes", 'https://customer.webex.com/join#fragment',
                ['not-a-string'], 'https://customer.webex.com/host-only'] as $link) {
            $api = new webex_api_stub();
            $api->responses[] = self::response((object)['joinLink' => $link,
                'startLink' => 'https://customer.webex.com/host-only']);
            try {
                $api->get_join_link('series-1', 'student@example.invalid', 'Synthetic Student');
                $this->fail('Unsafe attendee destination accepted');
            } catch (\moodle_exception $e) {
                $this->assertSame('personaljoinunavailable', $e->errorcode);
            }
        }
    }

    public function test_personal_join_rejects_invalid_identity_before_any_api_request(): void {
        foreach ([['', 'Student'], ['guest@guest.webex.localhost', 'Student'],
                ['valid@example.invalid', ''], ['valid@example.invalid', str_repeat('X', 129)],
                ['valid@example.invalid', "Name\nInjected"]] as [$email, $name]) {
            $api = new webex_api_stub();
            try {
                $api->get_join_link('series-1', $email, $name);
                $this->fail('Invalid identity accepted');
            } catch (\moodle_exception $e) {
                $this->assertSame('participantidentityunavailable', $e->errorcode);
                $this->assertCount(0, $api->requests);
            }
        }
    }

    public function test_personal_join_uses_host_email_only_for_organization_profile(): void {
        set_config('api_host_email', 'host@example.invalid', 'mod_webexmeetings');
        set_config('oauth_scope_profile', 'organization', 'mod_webexmeetings');
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['joinLink' => 'https://customer.webex.com/join']);
        $api->get_join_link('series-1', 'student@example.invalid', 'Synthetic Student');
        $this->assertSame('host@example.invalid', $api->requests[0]['data']['hostEmail']);
    }

    public function test_personal_join_propagates_failure_instead_of_using_anonymous_entry(): void {
        $api = new webex_api_stub();
        $api->responses[] = new \Exception('Webex API request failed (HTTP 403)');
        $this->expectExceptionMessage('Webex API request failed (HTTP 403)');
        $api->get_join_link('series-1', 'student@example.invalid', 'Synthetic Student');
    }

    public function test_start_link_uses_local_id_and_never_returns_attendee_link(): void {
        $api = new webex_api_stub();
        $link = 'https://customer.webex.com/wbxmjs/start?integrationJoinToken=fake';
        $api->responses[] = self::response((object)['startLink' => $link, 'joinLink' => 'https://customer.webex.com/join']);
        $this->assertSame($link, $api->get_start_link('series-1'));
        $this->assertSame('POST', $api->requests[0]['method']);
        $this->assertSame('https://webexapis.com/v1/meetings/join', $api->requests[0]['url']);
        $this->assertSame(['meetingId' => 'series-1', 'joinDirectly' => false, 'expirationMinutes' => 5],
            $api->requests[0]['data']);
    }

    public function test_start_link_rejects_untrusted_or_missing_urls(): void {
        foreach ([null, '', 'http://customer.webex.com/start', 'https://webex.com.evil.test/start',
                'https://evil.invalid\\.webex.com/start',
                'https://evilwebex.com/start', 'https://user@customer.webex.com/start',
                'https://customer.webex.com:444/start', "https://customer.webex.com/start\r\nInjected: yes",
                'https://customer.webex.com/start#fragment', ['not-a-string']] as $link) {
            $api = new webex_api_stub();
            $api->responses[] = self::response((object)['startLink' => $link, 'joinLink' => 'https://customer.webex.com/join']);
            try {
                $api->get_start_link('series-1');
                $this->fail('Untrusted or missing host URL accepted');
            } catch (\moodle_exception $error) {
                $this->assertSame('startmeetingunavailable', $error->errorcode);
            }
        }
    }

    public function test_start_link_rejects_empty_id_before_calling_api(): void {
        $api = new webex_api_stub();
        try {
            $api->get_start_link(' ');
            $this->fail('Empty meeting ID accepted');
        } catch (\moodle_exception $error) {
            $this->assertSame('nomeetingid', $error->errorcode);
            $this->assertCount(0, $api->requests);
        }
    }

    public function test_start_link_uses_host_email_only_for_organization_profile(): void {
        set_config('api_host_email', 'host@example.test', 'mod_webexmeetings');
        set_config('oauth_scope_profile', 'organization', 'mod_webexmeetings');
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['startLink' => 'https://customer.webex.com/start']);
        $api->get_start_link('series-1');
        $this->assertSame('host@example.test', $api->requests[0]['data']['hostEmail']);
    }

    public function test_start_link_propagates_api_failure(): void {
        $api = new webex_api_stub();
        $api->responses[] = new \Exception('Webex API request failed (HTTP 403)');
        $this->expectExceptionMessage('Webex API request failed (HTTP 403)');
        $api->get_start_link('series-1');
    }

    public function test_webinar_start_uses_the_connected_identity_not_host_email_override(): void {
        set_config('api_host_email', 'host@example.test', 'mod_webexmeetings');
        set_config('oauth_scope_profile', 'organization', 'mod_webexmeetings');
        $api = new webex_api_stub();
        $link = 'https://customer.webex.com/start?integrationJoinToken=fake';
        $api->responses[] = self::response((object)['startLink' => $link]);
        $this->assertSame($link, $api->get_start_link('webinar-1', 'webinar'));
        $this->assertSame(['meetingId' => 'webinar-1', 'joinDirectly' => false, 'expirationMinutes' => 5],
            $api->requests[0]['data']);
        $api->responses[] = self::response((object)['joinLink' => 'https://customer.webex.com/join']);
        $this->expectExceptionMessage(get_string('startmeetingunavailable', 'mod_webexmeetings'));
        $api->get_start_link('webinar-1', 'webinar');
    }

    public function test_attendance_uses_actual_instances_and_all_pages(): void {
        global $DB;
        $user = $this->getDataGenerator()->create_user(['email' => 'attendee@example.test']);
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['id' => 'scheduled-1', 'meetingSeriesId' => 'series-1']);
        $next = 'https://webexapis.com/v1/meetings?cursor=second';
        $api->responses[] = self::response((object)['items' => []], ['Link' => '<' . $next . '>; rel="next"']);
        $api->responses[] = self::response((object)['items' => [
            (object)['id' => 'instance-1', 'meetingType' => 'meeting', 'meetingSeriesId' => 'series-1'],
        ]]);
        $api->responses[] = self::response((object)['items' => [
            (object)['email' => 'attendee@example.test', 'joinedTime' => '2026-10-01T14:00:00Z',
                'leftTime' => '2026-10-01T14:30:00Z'],
            (object)['email' => 'unmatched@example.test', 'id' => 'webex-person',
                'joinedTime' => '2026-10-01T14:05:00Z', 'leftTime' => '2026-10-01T14:10:00Z'],
        ]]);
        $start = strtotime('2026-10-01T14:00:00Z');
        $result = $api->get_attendance('scheduled-1', 42, $start, $start + 3600);
        $this->assertCount(1, $result);
        $this->assertSame($user->id, $result[0]->userid);
        $this->assertSame(1800, $result[0]->total_duration);
        $this->assertStringContainsString('meetingSeriesId=series-1', $api->requests[1]['url']);
        $this->assertSame($next, $api->requests[2]['url']);
        $this->assertStringContainsString('meetingId=instance-1', $api->requests[3]['url']);
        $unmatched = $DB->get_record('webexmeetings_unmatched', ['webex_email' => 'unmatched@example.test']);
        $this->assertSame(42, (int)$unmatched->meetingid);
    }

    public function test_pagination_refuses_to_send_token_to_another_host(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['id' => 'series-1']);
        $api->responses[] = self::response((object)['items' => []],
            ['Link' => '<https://untrusted.example/v1/meetings>; rel="next"']);
        $start = strtotime('2026-10-01T14:00:00Z');
        try {
            $api->get_attendance('series-1', 42, $start, $start + 3600);
            $this->fail('Untrusted pagination URL accepted');
        } catch (\Exception $e) {
            $this->assertSame('Invalid Webex pagination URL', $e->getMessage());
            $this->assertCount(2, $api->requests);
        }
    }

    public function test_failed_creation_does_not_store_an_orphan_activity(): void {
        global $DB;
        $this->setAdminUser();
        require_once(__DIR__ . '/../lib.php');
        \curl::mock_response('{"message":"rejected"}');
        $before = $DB->count_records('webexmeetings');
        $start = strtotime('2026-10-01T14:00:00Z');
        $data = (object)[
            'name' => 'Preflight', 'course' => 1, 'coursemodule' => 1,
            'start_time' => $start, 'end_time' => $start + 3600,
            'meeting_password' => '', 'recurring' => 0,
        ];
        try {
            webexmeetings_add_instance($data);
            $this->fail('Failed Webex call created an activity');
        } catch (\moodle_exception $e) {
            $this->assertSame($before, $DB->count_records('webexmeetings'));
        }
    }

    public function test_confirmed_webinar_is_persisted_as_webinar(): void {
        global $CFG, $DB;
        $this->setAdminUser();
        require_once($CFG->dirroot . '/course/lib.php');
        require_once(__DIR__ . '/../lib.php');
        set_config('webinar_use_default_template', 1, 'mod_webexmeetings');
        foreach (['meeting_password', 'track_attendance', 'min_duration'] as $field) {
            set_config('hide_' . $field, 1, 'mod_webexmeetings');
        }
        set_config('default_track_attendance', 1, 'mod_webexmeetings');
        set_config('default_min_duration', 0, 'mod_webexmeetings');
        $course = $this->getDataGenerator()->create_course();
        $cmid = add_course_module((object) [
            'course' => $course->id,
            'module' => $DB->get_field('modules', 'id', ['name' => 'webexmeetings'], MUST_EXIST),
            'instance' => 0,
            'section' => 0,
            'visible' => 1,
        ]);
        course_add_cm_to_section($course->id, $cmid, 0);
        $start = time() + HOURSECS;
        $formdata = (object) [
            'course' => $course->id, 'coursemodule' => $cmid,
            'name' => 'Synthetic webinar', 'start_time' => $start, 'end_time' => $start + HOURSECS,
            'scheduled_type' => 'webinar', 'track_attendance' => 0, 'min_duration' => 60,
            'meeting_password' => 'forged-password', 'password' => 'forged-stored-password',
        ];
        $response = [
            'id' => 'synthetic-webinar', 'webLink' => 'https://example.webex.com/join/synthetic',
            'hostEmail' => 'host@example.invalid',
            'password' => 'provider-password',
        ];
        $before = $DB->count_records('webexmeetings', ['course' => $course->id]);
        \curl::mock_response(json_encode($response + ['scheduledType' => 'meeting']));
        try {
            webexmeetings_add_instance(clone $formdata);
            $this->fail('Unconfirmed webinar was saved');
        } catch (\moodle_exception $e) {
            $this->assertSame('meetingcreationerror', $e->errorcode);
            $this->assertSame($before, $DB->count_records('webexmeetings', ['course' => $course->id]));
        }
        \curl::mock_response(json_encode($response + ['scheduledType' => 'webinar']));
        $meeting = $DB->get_record('webexmeetings', ['id' => webexmeetings_add_instance($formdata)], '*', MUST_EXIST);
        $this->assertSame('webinar', $meeting->scheduled_type);
        $this->assertSame('synthetic-webinar', $meeting->meeting_id);
        $this->assertSame('host@example.invalid', $meeting->host_email);
        $this->assertSame('provider-password', $meeting->password);
        $this->assertSame(1, (int)$meeting->track_attendance);
        $this->assertSame(0, (int)$meeting->min_duration);

        // Visible choices remain editable, even when they differ from the site defaults.
        set_config('hide_track_attendance', 0, 'mod_webexmeetings');
        set_config('hide_min_duration', 0, 'mod_webexmeetings');
        $visible = (object)[
            'instance' => $meeting->id, 'course' => $course->id,
            'name' => 'Synthetic webinar', 'start_time' => $start, 'end_time' => $start + HOURSECS,
            'track_attendance' => 0, 'min_duration' => 30,
        ];
        \curl::mock_response('{}');
        $this->assertTrue(webexmeetings_update_instance($visible));
        $saved = $DB->get_record('webexmeetings', ['id' => $meeting->id], '*', MUST_EXIST);
        $this->assertSame(0, (int)$saved->track_attendance);
        $this->assertSame(30, (int)$saved->min_duration);
    }

    public function test_create_invitee_sends_webinar_role_flags_without_webex_email(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['id' => 'inv-1', 'coHost' => true, 'panelist' => true]);
        $api->responses[] = self::response((object)['id' => 'inv-2', 'coHost' => false, 'panelist' => true]);

        $this->assertSame('inv-1', $api->create_invitee('meeting/1', 'st@example.com', 'Supporto', 'cohost')->id);
        $this->assertSame('inv-2', $api->create_invitee('meeting/1', 'r@example.com', 'Relatore', 'panelist')->id);

        $this->assertSame('POST', $api->requests[0]['method']);
        $this->assertSame('https://webexapis.com/v1/meetingInvitees', $api->requests[0]['url']);
        $this->assertSame([
            'meetingId' => 'meeting/1', 'email' => 'st@example.com', 'displayName' => 'Supporto',
            'coHost' => true, 'panelist' => true, 'sendEmail' => false,
        ], $api->requests[0]['data']);
        $this->assertFalse($api->requests[1]['data']['coHost']);
        $this->assertTrue($api->requests[1]['data']['panelist']);
        $this->assertFalse($api->requests[1]['data']['sendEmail']);
    }

    public function test_create_invitee_requires_an_invitee_id(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['email' => 'r@example.com']);
        $this->expectException(\Exception::class);
        $api->create_invitee('meeting-1', 'r@example.com', 'Relatore', 'panelist');
    }

    public function test_update_and_delete_invitee_never_email_and_tolerate_missing(): void {
        $api = new webex_api_stub();
        $api->responses[] = self::response((object)['id' => 'inv/1', 'coHost' => false, 'panelist' => true]);
        $api->responses[] = new \Exception('Webex API request failed (HTTP 404)');
        $api->responses[] = new \Exception('Webex API request failed (HTTP 500)');

        $api->update_invitee('inv/1', 'r@example.com', 'Relatore', 'panelist');
        $api->delete_invitee('inv/1');

        $this->assertSame('PUT', $api->requests[0]['method']);
        $this->assertSame('https://webexapis.com/v1/meetingInvitees/inv%2F1', $api->requests[0]['url']);
        $this->assertSame([
            'email' => 'r@example.com', 'displayName' => 'Relatore',
            'coHost' => false, 'panelist' => true, 'sendEmail' => false,
        ], $api->requests[0]['data']);
        $this->assertSame('DELETE', $api->requests[1]['method']);
        $this->assertSame('https://webexapis.com/v1/meetingInvitees/inv%2F1?sendEmail=false', $api->requests[1]['url']);

        $this->expectException(\Exception::class);
        $api->delete_invitee('inv/2');
    }

    public function test_list_invitees_follows_trusted_pages_for_one_meeting(): void {
        $api = new webex_api_stub();
        $next = 'https://webexapis.com/v1/meetingInvitees?meetingId=m%201&max=100&cursor=2';
        $api->responses[] = self::response((object)['items' => [(object)['id' => 'a', 'email' => 'a@example.com']]],
            ['Link' => '<' . $next . '>; rel="next"']);
        $api->responses[] = self::response((object)['items' => [(object)['id' => 'b', 'email' => 'b@example.com']]]);

        $items = $api->list_invitees('m 1');

        $this->assertSame(['a', 'b'], array_column($items, 'id'));
        $this->assertSame('https://webexapis.com/v1/meetingInvitees?meetingId=m%201&max=100', $api->requests[0]['url']);
        $this->assertSame($next, $api->requests[1]['url']);
    }
}
