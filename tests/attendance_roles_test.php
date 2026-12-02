<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\attendance_roles;

final class attendance_roles_test extends \advanced_testcase {
    public function test_report_lists_both_roles_only_for_the_current_course(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $student = get_archetype_roles('student');
        $student = reset($student);
        $presenter = create_role('Relatore QA', 'presenterqa', '');
        $support = create_role('Supporto QA', 'supportqa', '');
        $context = \context_course::instance($course->id);
        role_assign($student->id, $user->id, $context->id);
        role_assign($presenter, $user->id, $context->id);
        role_assign($support, $user->id, \context_course::instance($other->id)->id);
        $labels = attendance_roles::for_course($context);
        $this->assertSame(role_get_name($student, $context) . ' / Relatore QA', $labels[$user->id]);
        $this->assertSame('Supporto QA', attendance_roles::for_course(\context_course::instance($other->id))[$user->id]);
        set_config('technical_host_userid', $user->id, 'mod_webexmeetings');
        $this->assertSame(get_string('technicalwebexrole', 'mod_webexmeetings'),
            attendance_roles::for_course($context)[$user->id]);
    }
}
