<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\external\webex_api;
use mod_webexmeetings\local\webinar_roles;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/lib.php');

/** In-memory Webex invitee list for PHPUnit; never contacts Webex. */
final class invitee_api_stub extends webex_api {
    /** @var array<string, \stdClass> Webex invitees by id. */
    public array $remote = [];
    /** @var array<int, array> Calls made by the code under test. */
    public array $calls = [];
    /** @var array<string, \Throwable> Failure to raise for an email on create/update. */
    public array $failures = [];
    /** @var string[] Emails whose cohost request Webex silently downgrades. */
    public array $cohostrejected = [];
    private int $next = 1;

    public function __construct() {
        // No access token: every API method used by the sync is overridden.
    }

    public function add_remote(string $id, string $email, bool $cohost = false): void {
        $this->remote[$id] = (object)['id' => $id, 'email' => $email, 'coHost' => $cohost, 'panelist' => true];
    }

    public function list_invitees(string $meetingid): array {
        $this->calls[] = ['list', $meetingid];
        return array_map(static fn($invitee) => clone $invitee, array_values($this->remote));
    }

    public function create_invitee(string $meetingid, string $email, string $displayname, string $role): \stdClass {
        $this->calls[] = ['create', $email, $role];
        $this->fail_if_requested($email);
        $id = 'inv-' . $this->next++;
        $this->remote[$id] = $this->invitee($id, $email, $role);
        return clone $this->remote[$id];
    }

    public function update_invitee(string $inviteeid, string $email, string $displayname, string $role): \stdClass {
        $this->calls[] = ['update', $inviteeid, $email, $role];
        $this->fail_if_requested($email);
        $this->remote[$inviteeid] = $this->invitee($inviteeid, $email, $role);
        return clone $this->remote[$inviteeid];
    }

    public function delete_invitee(string $inviteeid): void {
        $this->calls[] = ['delete', $inviteeid];
        unset($this->remote[$inviteeid]);
    }

    /** @return string[] Call names in order, for compact assertions. */
    public function call_names(): array {
        return array_column($this->calls, 0);
    }

    private function fail_if_requested(string $email): void {
        if (isset($this->failures[$email])) {
            throw $this->failures[$email];
        }
    }

    private function invitee(string $id, string $email, string $role): \stdClass {
        $cohost = $role === webinar_roles::COHOST && !in_array($email, $this->cohostrejected, true);
        return (object)['id' => $id, 'email' => $email, 'coHost' => $cohost, 'panelist' => true];
    }
}

/** Course roles as created by the #45 migration, created on demand in PHPUnit. */
final class course_role_fixture {
    public static function id(string $shortname): int {
        global $DB;
        $id = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        if ($id) {
            return (int)$id;
        }
        $id = create_role(ucfirst($shortname), $shortname, '');
        set_role_contextlevels($id, [CONTEXT_COURSE]);
        return (int)$id;
    }
}

/** Webinar activities stored directly in the database, without Webex. */
final class webinar_fixture {
    /** A webinar activity stored without calling Webex, with a real course module for events. */
    public static function create(int $courseid, int $starttime, string $type = 'webinar'): \stdClass {
        global $DB;
        $meeting = (object)[
            'course' => $courseid, 'name' => 'Webinar', 'intro' => '', 'introformat' => FORMAT_HTML,
            'meeting_id' => 'webex-' . random_string(8), 'join_url' => 'https://example.webex.com/j',
            'start_time' => $starttime, 'end_time' => $starttime + 3600, 'scheduled_type' => $type,
            'timecreated' => time(), 'timemodified' => time(),
        ];
        $meeting->id = $DB->insert_record('webexmeetings', $meeting);
        $cmid = add_course_module((object)[
            'course' => $courseid, 'module' => $DB->get_field('modules', 'id', ['name' => 'webexmeetings']),
            'instance' => $meeting->id, 'section' => 0, 'visible' => 1,
        ]);
        course_add_cm_to_section($courseid, $cmid, 0);
        return $meeting;
    }
}
