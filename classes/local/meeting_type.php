<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

defined('MOODLE_INTERNAL') || die();

/** Scheduling rules shared by the activity form and the Webex client. */
final class meeting_type {
    public const MEETING = 'meeting';
    public const WEBINAR = 'webinar';

    /** Return the name of a validation error, or null when the request is valid. */
    public static function creation_error(string $type, bool $recurring): ?string {
        if ($type === self::MEETING) {
            return $recurring && activity_form_preferences::hides('recurring_meeting') ? 'recurringmeetingdisabled' : null;
        }
        if ($type !== self::WEBINAR) {
            return 'invalidscheduledtype';
        }
        if ($recurring) {
            return 'webinarrecurringunsupported';
        }
        if (!self::can_schedule_webinars()) {
            return 'webinartemplaterequired';
        }
        return null;
    }

    /** Do not preselect a webinar until its template path is configured. */
    public static function default_for_creation(): string {
        return get_config('mod_webexmeetings', 'default_scheduled_type') === self::WEBINAR && self::can_schedule_webinars()
            ? self::WEBINAR : self::MEETING;
    }

    private static function can_schedule_webinars(): bool {
        return self::webinar_template_id() !== ''
            || (string)get_config('mod_webexmeetings', 'webinar_use_default_template') === '1';
    }

    /** The site's approved Webex template, never chosen per activity. */
    public static function webinar_template_id(): string {
        return trim((string)get_config('mod_webexmeetings', 'webinar_template_id'));
    }
}
