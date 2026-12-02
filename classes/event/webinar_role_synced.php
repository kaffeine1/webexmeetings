<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\event;

defined('MOODLE_INTERNAL') || die();

/** A webinar panelist or cohost was created, updated or removed in Webex, or the attempt failed. */
class webinar_role_synced extends \core\event\base {
    protected function init() {
        $this->data['objecttable'] = 'webexmeetings';
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    public static function get_name() {
        return get_string('eventwebinarrolesynced', 'mod_webexmeetings');
    }

    public function get_description() {
        $action = s($this->other['action'] ?? '');
        $role = s($this->other['role'] ?? '');
        return "Webex webinar role '$role' $action for the user with id '$this->relateduserid' " .
            "in the activity with course module id '$this->contextinstanceid'.";
    }

    public function get_url() {
        return new \moodle_url('/mod/webexmeetings/view.php', ['id' => $this->contextinstanceid]);
    }

    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \coding_exception('Context level must be CONTEXT_MODULE.');
        }
        if (!isset($this->relateduserid) || !isset($this->other['action'], $this->other['role'])) {
            throw new \coding_exception('The related user, action and role must be set.');
        }
    }

    public static function get_objectid_mapping() {
        return ['db' => 'webexmeetings', 'restore' => 'webexmeetings'];
    }

    public static function get_other_mapping() {
        return false;
    }
}
