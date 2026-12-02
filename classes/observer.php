<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\meeting_type;
use mod_webexmeetings\local\webinar_roles;
use mod_webexmeetings\local\webinar_roles_sync;

defined('MOODLE_INTERNAL') || die();

/** Course assignment changes that can affect Webex webinar roles. */
final class observer {
    /** role_assigned / role_unassigned: queue a refresh when a mapped course role changes. */
    public static function role_changed(\core\event\base $event): void {
        global $DB;
        if ((int)$event->contextlevel !== CONTEXT_COURSE || empty($event->courseid)) {
            return;
        }
        $shortname = $DB->get_field('role', 'shortname', ['id' => $event->objectid]);
        if ($shortname === false || !isset(webinar_roles::role_map()[$shortname])) {
            return;
        }
        $hasfuture = $DB->record_exists_select('webexmeetings',
            'course = :course AND scheduled_type = :type AND start_time > :now',
            ['course' => $event->courseid, 'type' => meeting_type::WEBINAR, 'now' => time()]);
        if ($hasfuture) {
            webinar_roles_sync::queue_for_course((int)$event->courseid);
        }
    }
}
