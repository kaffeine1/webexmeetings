<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\task;

use mod_webexmeetings\external\webex_api;
use mod_webexmeetings\local\meeting_type;

defined('MOODLE_INTERNAL') || die();

/** Safety net: every 15 minutes, align all future webinars with the course assignments. */
class reconcile_webinar_roles extends \core\task\scheduled_task {
    public function get_name() {
        return get_string('task_reconcilewebinarroles', 'mod_webexmeetings');
    }

    public function execute() {
        global $DB;
        $meetings = $DB->get_records_select('webexmeetings', 'scheduled_type = :type AND start_time > :now',
            ['type' => meeting_type::WEBINAR, 'now' => time()], 'start_time');
        if ($meetings) {
            sync_webinar_roles::sync_all($this->api(), $meetings);
        }
    }

    /** Overridden in tests. */
    protected function api(): webex_api {
        return new webex_api();
    }
}
