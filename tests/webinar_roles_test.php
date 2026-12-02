<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\webinar_roles;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once(__DIR__ . '/fixtures/invitee_api_stub.php');

/** Course assignments decide who becomes a Webex panelist or cohost. */
final class webinar_roles_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_role_map_parses_valid_lines_and_ignores_invalid(): void {
        $map = webinar_roles::role_map(" presenter = panelist \n# comment\nsailfortechsupport=cohost\r\n"
            . "badline\nstudent=organiser\n=cohost\nsailforregia=panelist");

        $this->assertSame([
            'presenter' => 'panelist',
            'sailfortechsupport' => 'cohost',
            'sailforregia' => 'panelist',
        ], $map);
    }

    public function test_role_map_uses_default_when_unset_and_nothing_when_empty(): void {
        unset_config('webinar_role_map', 'mod_webexmeetings');
        $this->assertSame([
            'presenter' => 'panelist',
            'sailforprojectlead' => 'panelist',
            'sailforregia' => 'panelist',
            'sailfortechsupport' => 'cohost',
        ], webinar_roles::role_map());

        set_config('webinar_role_map', '', 'mod_webexmeetings');
        $this->assertSame([], webinar_roles::role_map());
    }

    public function test_desired_includes_mapped_course_roles_of_active_users_only(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);
        $speaker = $generator->create_user(['email' => 'Speaker@Example.com', 'firstname' => 'Ada', 'lastname' => 'Rossi']);
        $support = $generator->create_user(['email' => 'support@example.com']);
        $suspended = $generator->create_user(['email' => 'suspended@example.com', 'suspended' => 1]);
        $noemail = $generator->create_user(['email' => '']);
        $student = $generator->create_user(['email' => 'student@example.com']);
        $elsewhere = $generator->create_user(['email' => 'elsewhere@example.com']);

        role_assign(course_role_fixture::id('presenter'), $speaker->id, $context);
        role_assign(course_role_fixture::id('sailfortechsupport'), $support->id, $context);
        role_assign(course_role_fixture::id('sailforregia'), $suspended->id, $context);
        role_assign(course_role_fixture::id('sailforprojectlead'), $noemail->id, $context);
        $generator->enrol_user($student->id, $course->id, 'student');
        role_assign(course_role_fixture::id('presenter'), $elsewhere->id, \context_course::instance($generator->create_course()->id));

        $desired = webinar_roles::desired_for_course($course->id);

        $this->assertSame(['speaker@example.com', 'support@example.com'], array_keys($desired));
        $this->assertSame('panelist', $desired['speaker@example.com']->role);
        $this->assertSame((int)$speaker->id, $desired['speaker@example.com']->userid);
        $this->assertSame('Ada Rossi', $desired['speaker@example.com']->name);
        $this->assertSame('cohost', $desired['support@example.com']->role);
    }

    public function test_highest_role_wins_and_shared_email_becomes_one_invitee(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \context_course::instance($course->id);
        $both = $generator->create_user(['email' => 'both@example.com']);
        $first = $generator->create_user(['email' => 'shared@example.com']);
        $second = $generator->create_user(['email' => 'SHARED@example.com']);

        role_assign(course_role_fixture::id('presenter'), $both->id, $context);
        role_assign(course_role_fixture::id('sailfortechsupport'), $both->id, $context);
        role_assign(course_role_fixture::id('presenter'), $first->id, $context);
        role_assign(course_role_fixture::id('sailfortechsupport'), $second->id, $context);

        $desired = webinar_roles::desired_for_course($course->id);

        $this->assertCount(2, $desired);
        $this->assertSame('cohost', $desired['both@example.com']->role);
        $this->assertSame([(int)$both->id], $desired['both@example.com']->userids);
        $this->assertSame('cohost', $desired['shared@example.com']->role);
        $this->assertEqualsCanonicalizing([(int)$first->id, (int)$second->id], $desired['shared@example.com']->userids);
    }

    public function test_empty_map_returns_no_invitees(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user(['email' => 'speaker@example.com']);
        role_assign(course_role_fixture::id('presenter'), $user->id, \context_course::instance($course->id));
        set_config('webinar_role_map', '', 'mod_webexmeetings');

        $this->assertSame([], webinar_roles::desired_for_course($course->id));
    }
}
