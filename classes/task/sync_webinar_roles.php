<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\task;

use mod_webexmeetings\external\webex_api;
use mod_webexmeetings\local\meeting_type;
use mod_webexmeetings\local\webinar_roles_sync;

defined('MOODLE_INTERNAL') || die();

/** Refresh the Webex roles of one course's future webinars after an assignment change. */
class sync_webinar_roles extends \core\task\adhoc_task {
    public function get_component() {
        return 'mod_webexmeetings';
    }

    public function execute() {
        global $DB;
        $courseid = (int)($this->get_custom_data()->courseid ?? 0);
        $meetings = $DB->get_records_select('webexmeetings',
            'course = :course AND scheduled_type = :type AND start_time > :now',
            ['course' => $courseid, 'type' => meeting_type::WEBINAR, 'now' => time()], 'start_time');
        self::sync_all($this->api(), $meetings);
    }

    /** Overridden in tests. */
    protected function api(): webex_api {
        return new webex_api();
    }

    /** Sync each webinar and print one line per activity for the task log. */
    public static function sync_all(webex_api $api, array $meetings): void {
        $sync = new webinar_roles_sync($api);
        foreach ($meetings as $meeting) {
            $result = $sync->sync($meeting);
            mtrace(sprintf('Webex webinar %d: created %d, updated %d, removed %d, errors %d%s', $meeting->id,
                $result['created'], $result['updated'], $result['removed'], $result['errors'],
                $result['skipped'] ? ', skipped ' . $result['skipped'] : ''));
        }
    }
}
