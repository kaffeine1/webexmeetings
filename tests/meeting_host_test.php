<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\meeting_host;
use mod_webexmeetings\local\oauth;

defined('MOODLE_INTERNAL') || die();

/** Shared Webex host access is independent of permission to manage OAuth. */
final class meeting_host_test extends \advanced_testcase {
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
            $this->assertEquals(2026111700, $after->version);
            unset($after->version);
            $this->assertEquals($before, $after);
            $this->assertEquals($meeting, $DB->get_record('webexmeetings', ['id' => $id]));
        } finally {
            unset_config('upgraderunning');
        }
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
            $this->assertFalse(meeting_host::can_start($othercontext), $shortname);
            $this->assertFalse(oauth::can_connect(), $shortname);
            $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()), $shortname);
        }
    }
}
