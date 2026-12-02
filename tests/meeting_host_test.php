<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\meeting_host;
use mod_webexmeetings\local\meeting_type;
use mod_webexmeetings\local\oauth;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/invitee_api_stub.php');

/** Shared Webex host access is independent of permission to manage OAuth. */
final class meeting_host_test extends \advanced_testcase {
    public function test_webinar_hub_link_is_for_current_course_cohost_only(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $coursecontext = \context_course::instance($course->id);
        $activity = $generator->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $url = 'https://example.webex.com/example/j.php?MTID=synthetic';
        $meeting = (object)['scheduled_type' => meeting_type::WEBINAR, 'meeting_id' => 'synthetic', 'join_url' => $url,
            'start_time' => 1000, 'end_time' => 2000];
        $supportrole = course_role_fixture::id('sailfortechsupport');
        $presenterrole = course_role_fixture::id('presenter');
        $user = $generator->create_user();
        $generator->enrol_user($user->id, $course->id, 'student');
        $this->setUser($user);
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        role_assign($presenterrole, $user->id, $coursecontext);
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        role_assign($supportrole, $user->id, $context);
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        role_assign($supportrole, $user->id, $coursecontext);
        $this->assertSame($url, meeting_host::webinar_hub_url($meeting, $context, 999)->out(false));
        foreach (['', 'http://example.webex.com/j', 'https://example.webex.com.invalid/j',
                'https://example.webex.com@invalid.test/j', 'https://user.webex.com/'] as $invalid) {
            $other = clone $meeting;
            $other->join_url = $invalid;
            $this->assertNull(meeting_host::webinar_hub_url($other, $context, 999));
        }
        $this->assertNotNull(meeting_host::webinar_hub_url($meeting, $context, 1500));
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 2000));
        $this->assertNull(meeting_host::webinar_hub_url((object)(['scheduled_type' => meeting_type::MEETING] +
            (array)$meeting), $context, 999));
        $this->assertNull(meeting_host::webinar_hub_url((object)(['meeting_id' => ''] + (array)$meeting), $context, 999));
        set_config('technical_host_userid', $user->id, 'mod_webexmeetings');
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        unset_config('technical_host_userid', 'mod_webexmeetings');
        assign_capability('mod/webexmeetings:view', CAP_PROHIBIT, $supportrole, $context->id);
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        unassign_capability('mod/webexmeetings:view', $supportrole, $context->id);
        set_config('webinar_role_map', "sailfortechsupport=panelist", 'mod_webexmeetings');
        $this->assertNotNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        set_config('use_custom_webinar_hub_roles', 1, 'mod_webexmeetings');
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        set_config('webinar_hub_roles', $presenterrole, 'mod_webexmeetings');
        role_unassign($supportrole, $user->id, $coursecontext->id);
        $this->assertNotNull(meeting_host::webinar_hub_url($meeting, $context, 999));
        set_config('use_custom_webinar_hub_roles', 0, 'mod_webexmeetings');
        $this->assertNull(meeting_host::webinar_hub_url($meeting, $context, 999));
    }

    public function test_meeting_role_selection_limits_start_without_granting_permissions(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $teacherrole = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        set_config('use_custom_webinar_hub_roles', 1, 'mod_webexmeetings');
        $this->setUser($teacher);
        $this->assertTrue(meeting_host::can_start($context));
        assign_capability('mod/webexmeetings:startwebinar', CAP_ALLOW, $teacherrole, $context->id);
        set_config('use_custom_meeting_start_roles', 1, 'mod_webexmeetings');
        $this->assertFalse(meeting_host::can_start($context));
        $this->assertTrue(meeting_host::can_start($context, meeting_type::WEBINAR));
        set_config('meeting_start_roles', $studentrole, 'mod_webexmeetings');
        $this->assertFalse(meeting_host::can_start($context));
        $this->setUser($student);
        $this->assertFalse(meeting_host::can_start($context));
        $this->setUser($teacher);
        set_config('meeting_start_roles', $studentrole . ',' . $teacherrole, 'mod_webexmeetings');
        $this->assertTrue(meeting_host::can_start($context));
        assign_capability('mod/webexmeetings:managemeeting', CAP_PROHIBIT, $teacherrole, $context->id);
        $this->assertFalse(meeting_host::can_start($context));
    }

    public function test_admin_can_save_independent_lists_of_installed_roles(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/adminlib.php');
        $this->setAdminUser();
        $ADMIN = (object)['fulltree' => true];
        $settings = new \admin_settingpage('modsettingwebexmeetings', 'Webex');
        require(__DIR__ . '/../settings.php');
        $supportrole = course_role_fixture::id('sailfortechsupport');
        $presenterrole = course_role_fixture::id('presenter');
        $webinars = $settings->settings->mod_webexmeetingswebinar_hub_roles;
        $meetings = $settings->settings->mod_webexmeetingsmeeting_start_roles;
        $this->assertTrue($settings->check_access());
        $this->assertSame('', $webinars->write_setting([$supportrole => 1, 'unknown' => 1]));
        $this->assertSame('', $meetings->write_setting([$presenterrole => 1]));
        $this->assertSame((string)$supportrole, get_config('mod_webexmeetings', 'webinar_hub_roles'));
        $this->assertSame((string)$presenterrole, get_config('mod_webexmeetings', 'meeting_start_roles'));
        $this->assertSame('', $webinars->write_setting(['xxxxx' => 1]));
        $this->assertSame('', get_config('mod_webexmeetings', 'webinar_hub_roles'));
        $this->assertSame((string)$presenterrole, get_config('mod_webexmeetings', 'meeting_start_roles'));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse($settings->check_access());
    }

    public function test_upgrade_preserves_oauth_settings_and_meeting_data(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->libdir . '/upgradelib.php');
        require_once(__DIR__ . '/../db/upgrade.php');
        set_config('version', 2026110501, 'mod_webexmeetings');
        foreach (['auth_method' => 'oauth', 'oauth_delegate_userid' => 123,
                'client_id' => 'synthetic-client', 'client_secret' => 'synthetic-secret',
                'refresh_token' => 'synthetic-refresh', 'access_token' => 'synthetic-access'] as $name => $value) {
            set_config($name, $value, 'mod_webexmeetings');
        }
        $before = get_config('mod_webexmeetings');
        unset($before->version);
        $course = $this->getDataGenerator()->create_course();
        $id = $DB->insert_record('webexmeetings', (object)['course' => $course->id,
            'name' => 'Existing meeting', 'meeting_id' => 'synthetic-existing',
            'disclaimer_participants' => 1, 'disclaimer_assignees' => 0]);
        $meeting = $DB->get_record('webexmeetings', ['id' => $id]);
        try {
            $this->assertTrue(xmldb_webexmeetings_upgrade(2026110501));
            $after = get_config('mod_webexmeetings');
            $this->assertEquals(2026112400, $after->version);
            unset($after->version);
            $this->assertEquals($before, $after);
            $this->assertEquals($meeting, $DB->get_record('webexmeetings', ['id' => $id]));
        } finally {
            unset_config('upgraderunning');
        }
    }

    public function test_webinar_start_requires_a_separate_grant_in_the_activity_context(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        set_config('oauth_delegate_userid', $user->id, 'mod_webexmeetings');

        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $second = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $othercontext = \context_module::instance($second->cmid);
        $managerrole = get_archetype_roles('manager');
        $managerrole = reset($managerrole);
        role_assign($managerrole->id, $user->id, \context_course::instance($course->id)->id);
        $this->setUser($user);

        $capability = 'mod/webexmeetings:startwebinar';
        $this->assertTrue(meeting_host::can_start($context));
        $this->assertFalse(meeting_host::can_start($context, meeting_type::WEBINAR));
        $this->assertFalse(has_capability($capability, $context));
        assign_capability($capability, CAP_ALLOW, $managerrole->id, $context->id);
        $this->assertTrue(meeting_host::can_start($context, meeting_type::WEBINAR));
        $this->assertFalse(meeting_host::can_start($othercontext, meeting_type::WEBINAR));
        $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()));
        foreach (['view', 'managemeeting', 'startmeeting'] as $permission) {
            assign_capability('mod/webexmeetings:' . $permission, CAP_PROHIBIT, $managerrole->id, $context->id);
            $this->assertFalse(meeting_host::can_start($context, meeting_type::WEBINAR), $permission);
            unassign_capability('mod/webexmeetings:' . $permission, $managerrole->id, $context->id);
        }
        assign_capability($capability, CAP_PROHIBIT, $managerrole->id, $context->id, true);
        $this->assertFalse(meeting_host::can_start($context, meeting_type::WEBINAR));
    }

    public function test_manager_can_start_without_oauth_access_or_configuration_changes(): void {
        $this->resetAfterTest();
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        $delegate = $this->getDataGenerator()->create_user();
        set_config('oauth_delegate_userid', $delegate->id, 'mod_webexmeetings');
        set_config('client_id', 'synthetic-client', 'mod_webexmeetings');
        set_config('client_secret', 'synthetic-secret', 'mod_webexmeetings');
        set_config('refresh_token', 'synthetic-refresh', 'mod_webexmeetings');
        $before = get_config('mod_webexmeetings');
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $manager = $this->getDataGenerator()->create_user();
        $managerrole = get_archetype_roles('manager');
        $managerrole = reset($managerrole);
        // The display name is not used to authorise the user.
        role_assign($managerrole->id, $manager->id, \context_system::instance()->id);
        $this->setUser($manager);
        $this->assertTrue(has_capability('mod/webexmeetings:startmeeting', $context));
        $this->assertTrue(meeting_host::can_start($context));
        $this->assertFalse(meeting_host::can_start($context, 'webinar'));
        $this->assertFalse(oauth::can_connect());
        $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()));
        $this->assertEquals($before, get_config('mod_webexmeetings'));
    }

    public function test_capability_upgrade_grants_existing_manager_and_assignment_roles_only(): void {
        global $DB;
        $this->resetAfterTest();
        $capability = 'mod/webexmeetings:startmeeting';
        $managerrole = create_role('Faddy Manager', 'faddymanagerqa', '', 'manager');
        $assignmentroles = [];
        foreach (['tutor', 'presenter', 'trainer', 'scientific', 'moderator', 'expert'] as $shortname) {
            $assignmentroles[] = create_role($shortname, $shortname, '', 'editingteacher');
        }
        $customrole = create_role('Custom staff', 'customstaffqa', '');
        $DB->delete_records('role_capabilities', ['capability' => $capability]);
        $DB->delete_records('capabilities', ['name' => $capability]);
        update_capabilities('mod_webexmeetings');
        $permissions = $DB->get_records_menu('role_capabilities',
            ['capability' => $capability], '', 'roleid, permission');
        $this->assertEquals(CAP_ALLOW, $permissions[$managerrole]);
        foreach (array_merge($assignmentroles, array_keys(get_archetype_roles('editingteacher'))) as $roleid) {
            $this->assertEquals(CAP_ALLOW, $permissions[$roleid]);
        }
        $this->assertArrayNotHasKey($customrole, $permissions);
        foreach (['student', 'teacher'] as $archetype) {
            foreach (get_archetype_roles($archetype) as $role) {
                $this->assertArrayNotHasKey($role->id, $permissions);
            }
        }
    }

    public function test_start_permission_does_not_replace_activity_permissions(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'editingteacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $this->setUser($user);
        $this->assertTrue(meeting_host::can_start($context));
        $this->assertFalse(oauth::can_connect());
        foreach (['mod/webexmeetings:view', 'mod/webexmeetings:managemeeting',
                'mod/webexmeetings:startmeeting'] as $capability) {
            assign_capability($capability, CAP_PROHIBIT, $roleid, $context->id, true);
            $this->assertFalse(meeting_host::can_start($context), $capability);
            unassign_capability($capability, $roleid, $context->id);
        }
    }

    public function test_students_nonediting_teachers_and_guests_cannot_start(): void {
        $this->resetAfterTest();
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        foreach (['student', 'teacher'] as $role) {
            $user = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $role);
            $this->setUser($user);
            $this->assertFalse(meeting_host::can_start($context), $role);
        }
        $this->setGuestUser();
        $this->assertFalse(meeting_host::can_start($context));
    }

    public function test_host_access_requires_delegation_and_activity_management(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $context = \context_module::instance($activity->cmid);
        $teacher = $this->getDataGenerator()->create_user();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'teacher');
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
        assign_capability('mod/webexmeetings:managemeeting', CAP_ALLOW, $roleid, $context->id);
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($teacher);
        $this->assertFalse(meeting_host::can_start($context));
        set_config('oauth_delegate_userid', $teacher->id, 'mod_webexmeetings');
        $this->assertTrue(meeting_host::can_start($context));
        $this->setUser($student);
        set_config('oauth_delegate_userid', $student->id, 'mod_webexmeetings');
        $this->assertFalse(meeting_host::can_start($context));
        $this->setAdminUser();
        $this->assertTrue(meeting_host::can_start($context));
        set_config('auth_method', 'bot', 'mod_webexmeetings');
        $this->assertFalse(meeting_host::can_start($context));
    }

    public function test_assignment_roles_can_start_only_in_their_course_without_oauth_access(): void {
        $this->resetAfterTest();
        set_config('auth_method', 'oauth', 'mod_webexmeetings');
        $course = $this->getDataGenerator()->create_course();
        $othercourse = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $otheractivity = $this->getDataGenerator()->create_module('page', ['course' => $othercourse->id]);
        $context = \context_module::instance($activity->cmid);
        $othercontext = \context_module::instance($otheractivity->cmid);
        foreach (['tutor', 'presenter', 'trainer', 'scientific', 'moderator', 'expert', 'staff'] as $shortname) {
            $roleid = create_role($shortname, $shortname, '', $shortname === 'staff' ? 'manager' : 'editingteacher');
            reset_role_capabilities($roleid);
            $user = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($user->id, $course->id, $roleid);
            $this->getDataGenerator()->enrol_user($user->id, $othercourse->id, 'student');
            $this->setUser($user);
            $this->assertTrue(meeting_host::can_start($context), $shortname);
            $this->assertFalse(meeting_host::can_start($context, meeting_type::WEBINAR), $shortname);
            $this->assertFalse(meeting_host::can_start($othercontext), $shortname);
            $this->assertFalse(oauth::can_connect(), $shortname);
            $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()), $shortname);
        }
    }
}
