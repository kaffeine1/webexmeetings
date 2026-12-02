<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

defined('MOODLE_INTERNAL') || die();

/** Site-specific preferences shared by the activity form and the save handlers. */
final class activity_form_preferences {
    private const DURATIONS = [0, 5, 10, 15, 30, 60];

    public static function hides(string $field): bool {
        return (string)get_config('mod_webexmeetings', 'hide_' . $field) === '1';
    }

    public static function default_track_attendance(): int {
        $value = get_config('mod_webexmeetings', 'default_track_attendance');
        return $value === false ? 1 : (int)(bool)$value;
    }

    public static function default_min_duration(): int {
        $value = get_config('mod_webexmeetings', 'default_min_duration');
        return $value !== false && in_array((int)$value, self::DURATIONS, true) ? (int)$value : 10;
    }

    public static function min_duration_options(): array {
        $options = [0 => get_string('nominimum', 'mod_webexmeetings')];
        foreach (array_slice(self::DURATIONS, 1) as $minutes) {
            $options[$minutes] = $minutes . ' ' . get_string('minutes');
        }
        return $options;
    }

    /** Do not trust submitted values for fields administrators have hidden. */
    public static function apply(\stdClass $data, bool $creating): void {
        if (self::hides('meeting_password')) {
            unset($data->meeting_password, $data->password);
        }
        if (!$creating && self::hides('recurring_meeting')) {
            unset($data->recurring);
        }
        foreach (['track_attendance', 'min_duration'] as $field) {
            if (self::hides($field)) {
                if ($creating) {
                    $data->{$field} = $field === 'track_attendance' ? self::default_track_attendance() : self::default_min_duration();
                } else {
                    unset($data->{$field});
                }
            }
        }
    }
}
