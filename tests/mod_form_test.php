<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->dirroot . '/mod/webexmeetings/mod_form.php');

/** Creation-time validation using the actual Moodle activity form. */
#[CoversClass(\mod_webexmeetings_mod_form::class)]
final class mod_form_test extends \advanced_testcase {
    public static function start_provider(): array {
        return [
            'past minute' => [-60, false, true],
            'current time' => [0, false, true],
            'too close to submission' => [30, false, true],
            'safe future start' => [120, false, false],
            'default future start' => [3600, false, false],
            'existing started meeting' => [-3600, true, false],
            'existing future meeting' => [3600, true, false],
            'webinar needs a template' => [3600, false, false, 'webinar', false, false, 'webinartemplaterequired'],
            'valid webinar' => [3600, false, false, 'webinar', true],
            'valid webinar with Webex defaults' => [3600, false, false, 'webinar', false, false, null, true],
            'webinar cannot recur' => [3600, false, false, 'webinar', true, true, 'webinarrecurringunsupported'],
            'webinar cannot recur with Webex defaults' =>
                [3600, false, false, 'webinar', false, true, 'webinarrecurringunsupported', true],
            'unknown type' => [3600, false, false, 'other', false, false, 'invalidscheduledtype'],
            'classic meeting can recur' => [3600, false, false, 'meeting', false, true],
            'recurring choice hidden on creation' => [3600, false, false, 'meeting', false, false, null, false, true],
            'hidden recurrence rejected on creation' =>
                [3600, false, false, 'meeting', false, true, 'recurringmeetingdisabled', false, true],
            'recurring choice hidden on edit' => [3600, true, false, 'meeting', false, true, null, false, true],
            'existing webinar can be edited without creation template' => [3600, true, false, 'webinar'],
            'configured webinar preselected with provider default' =>
                [3600, false, false, 'meeting', false, false, null, true, false, ['default_scheduled_type' => 'webinar'], 'webinar'],
            'configured webinar preselected with explicit model' =>
                [3600, false, false, 'meeting', true, false, null, false, false, ['default_scheduled_type' => 'webinar'], 'webinar'],
            'webinar preference falls back without a template path' =>
                [3600, false, false, 'meeting', false, false, null, false, false, ['default_scheduled_type' => 'webinar']],
            'password and attendance fields hidden on creation' => [3600, false, false, 'meeting', false, false, null, false, false,
                ['hide_meeting_password' => 1, 'hide_track_attendance' => 1, 'hide_min_duration' => 1]],
            'password and attendance fields hidden on edit' => [3600, true, false, 'meeting', false, false, null, false, false,
                ['hide_meeting_password' => 1, 'hide_track_attendance' => 1, 'hide_min_duration' => 1]],
            'minimum duration remains visible without the attendance checkbox' =>
                [3600, false, false, 'meeting', false, false, null, false, false, ['hide_track_attendance' => 1]],
            'visible fields show the configured defaults' =>
                [3600, false, false, 'meeting', false, false, null, false, false,
                    ['default_track_attendance' => 1, 'default_min_duration' => 0]],
        ];
    }

    #[DataProvider('start_provider')]
    public function test_start_validation(
        int $offset,
        bool $existing,
        bool $invalid,
        string $type = 'meeting',
        bool $template = false,
        bool $recurring = false,
        ?string $typeerror = null,
        bool $allowdefault = false,
        bool $hiderecurrence = false,
        array $layout = [],
        string $selectedtype = 'meeting'
    ): void {
        global $CFG, $DB, $PAGE, $COURSE;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('webinar_template_id', $template ? 'template' : '', 'mod_webexmeetings');
        set_config('webinar_use_default_template', (int)$allowdefault, 'mod_webexmeetings');
        set_config('hide_recurring_meeting', (int)$hiderecurrence, 'mod_webexmeetings');
        foreach ($layout as $key => $value) {
            set_config($key, $value, 'mod_webexmeetings');
        }
        require_once($CFG->dirroot . '/course/lib.php');
        $course = $this->getDataGenerator()->create_course();
        $COURSE = $course;
        $PAGE = new \moodle_page();
        $PAGE->set_course($course);
        $start = time() + $offset;
        $instance = 0;
        $cm = null;
        if ($existing) {
            $instance = $DB->insert_record('webexmeetings', (object)['course' => $course->id,
                'name' => 'Synthetic meeting', 'start_time' => $start, 'end_time' => $start + 3600, 'scheduled_type' => $type]);
            $cmid = add_course_module((object)['course' => $course->id,
                'module' => $DB->get_field('modules', 'id', ['name' => 'webexmeetings']),
                'instance' => $instance, 'section' => 0]);
            course_add_cm_to_section($course->id, $cmid, 0);
            $cm = get_coursemodule_from_id('webexmeetings', $cmid);
        }
        $current = (object)['instance' => $instance, 'course' => $course->id,
            'coursemodule' => $cm->id ?? 0, 'modulename' => 'webexmeetings',
            'name' => 'Synthetic meeting', 'start_time' => $start, 'end_time' => $start + 3600, 'scheduled_type' => $type,
            'intro' => '', 'introformat' => FORMAT_HTML, 'grade' => 100,
            'visible' => 1, 'groupmode' => 0, 'groupingid' => 0, 'completion' => 0];
        $form = new \mod_webexmeetings_mod_form($current, 0, $cm, $course);
        $quickform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
        $this->assertSame(!$hiderecurrence && (!$existing || $type === 'meeting'), $quickform->elementExists('recurring'));
        foreach (['meeting_password', 'track_attendance', 'min_duration'] as $field) {
            $this->assertSame(empty($layout['hide_' . $field]), $quickform->elementExists($field), $field);
        }
        $this->assertSame(!$existing, $quickform->elementExists('scheduled_type'));
        if (!$existing) {
            $this->assertSame([$selectedtype], $quickform->getElement('scheduled_type')->getValue());
            if (isset($layout['default_track_attendance'], $layout['default_min_duration'])) {
                $this->assertSame(1, (int)$quickform->getElement('track_attendance')->getValue());
                $this->assertSame([0], array_map('intval', $quickform->getElement('min_duration')->getValue()));
            }
        }
        $data = (array)$current + ['cmidnumber' => '', 'section' => 0, 'availabilityconditionsjson' => '', 'recurring' => $recurring];
        $before = $DB->count_records('webexmeetings');
        $errors = $form->validation($data, []);
        $this->assertSame($invalid, isset($errors['start_time']));
        if ($invalid) {
            $this->assertSame(get_string('starttimetoosoon', 'webexmeetings'), $errors['start_time']);
        }
        $this->assertArrayNotHasKey('end_time', $errors);
        $this->assertSame($typeerror === null ? null : get_string($typeerror, 'mod_webexmeetings'),
            $errors['scheduled_type'] ?? null);
        $this->assertSame($before, $DB->count_records('webexmeetings'));
        $this->assertSame('Synthetic meeting', $data['name']);
    }

    public function test_instance_update_cannot_convert_a_webinar_to_a_meeting(): void {
        global $DB;
        require_once(__DIR__ . '/../lib.php');
        $this->resetAfterTest();
        $id = $DB->insert_record('webexmeetings', (object) ['name' => 'Synthetic webinar', 'scheduled_type' => 'webinar']);
        try {
            webexmeetings_update_instance((object) ['instance' => $id, 'scheduled_type' => 'meeting']);
            $this->fail('An existing webinar was converted to a meeting');
        } catch (\moodle_exception $e) {
            $this->assertSame('scheduledtypeimmutable', $e->errorcode);
        }
        $this->assertSame('webinar', $DB->get_field('webexmeetings', 'scheduled_type', ['id' => $id]));
    }
}
