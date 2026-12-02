<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Form for creating/editing Webex meeting instances
 *
 * @package    mod_webexmeetings
 * @copyright  2026 Michele Dipace
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use mod_webexmeetings\local\activity_form_preferences;
use mod_webexmeetings\local\meeting_type;

require_once($CFG->dirroot.'/course/moodleform_mod.php');

/**
 * Module instance settings form
 */
class mod_webexmeetings_mod_form extends moodleform_mod {
    
    /**
     * Define the form
     */
    public function definition() {
        global $CFG;
        
        $mform = $this->_form;
        
        // General section
        $mform->addElement('header', 'general', get_string('general', 'form'));
        
        // Name
        $mform->addElement('text', 'name', get_string('meetingname', 'webexmeetings'), array('size' => '64'));
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        
        // Description
        $this->standard_intro_elements();
        
        // Meeting schedule section
        $mform->addElement('header', 'scheduling', get_string('scheduling', 'webexmeetings'));

        $types = [
            meeting_type::MEETING => get_string('scheduledtypemeeting', 'mod_webexmeetings'),
            meeting_type::WEBINAR => get_string('scheduledtypewebinar', 'mod_webexmeetings'),
        ];
        $currenttype = $this->current->scheduled_type ?? meeting_type::MEETING;
        if (empty($this->_instance)) {
            $mform->addElement('select', 'scheduled_type', get_string('scheduledtype', 'mod_webexmeetings'), $types);
            $mform->setType('scheduled_type', PARAM_ALPHA);
            $mform->setDefault('scheduled_type', meeting_type::default_for_creation());
            $mform->addHelpButton('scheduled_type', 'scheduledtype', 'mod_webexmeetings');
        } else {
            $mform->addElement('static', 'scheduled_type_display', get_string('scheduledtype', 'mod_webexmeetings'),
                $types[$currenttype]);
        }
        
        // Start time
        $mform->addElement('date_time_selector', 'start_time', get_string('starttime', 'webexmeetings'));
        $mform->setDefault('start_time', time() + 3600); // Default to 1 hour from now
        
        // End time
        $mform->addElement('date_time_selector', 'end_time', get_string('endtime', 'webexmeetings'));
        $mform->setDefault('end_time', time() + 7200); // Default to 2 hours from now
        
        // Meeting password (optional)
        if (!activity_form_preferences::hides('meeting_password')) {
            $mform->addElement('text', 'meeting_password', get_string('meetingpassword', 'webexmeetings'), ['size' => '20']);
            $mform->setType('meeting_password', PARAM_RAW);
            $mform->addHelpButton('meeting_password', 'meetingpassword', 'webexmeetings');
        }
        
        // Recurring meeting
        if (!activity_form_preferences::hides('recurring_meeting')
                && (empty($this->_instance) || $currenttype === meeting_type::MEETING)) {
            $mform->addElement('advcheckbox', 'recurring', get_string('recurringmeeting', 'webexmeetings'));
            $mform->setDefault('recurring', 0);
            if (empty($this->_instance)) {
                $mform->hideIf('recurring', 'scheduled_type', 'eq', meeting_type::WEBINAR);
                $mform->disabledIf('recurring', 'scheduled_type', 'eq', meeting_type::WEBINAR);
            }
        }
        
        // Attendance tracking section
        $mform->addElement('header', 'attendancesection', get_string('attendancesection', 'webexmeetings'));
        
        // Track attendance
        $showattendance = !activity_form_preferences::hides('track_attendance');
        if ($showattendance) {
            $mform->addElement('advcheckbox', 'track_attendance', get_string('trackattendance', 'webexmeetings'));
            $mform->setDefault('track_attendance', activity_form_preferences::default_track_attendance());
            $mform->addHelpButton('track_attendance', 'trackattendance', 'webexmeetings');
        }
        
        // Minimum duration for attendance
        if (!activity_form_preferences::hides('min_duration')) {
            $mform->addElement('select', 'min_duration', get_string('minduration', 'webexmeetings'),
                activity_form_preferences::min_duration_options());
            $mform->setDefault('min_duration', activity_form_preferences::default_min_duration());
            $mform->addHelpButton('min_duration', 'minduration', 'webexmeetings');
            if ($showattendance) {
                $mform->disabledIf('min_duration', 'track_attendance');
            }
        }
        
        foreach (['participants', 'assignees'] as $audience) {
            $field = 'disclaimer_' . $audience;
            $mform->addElement('selectyesno', $field, get_string($field, 'mod_webexmeetings'));
            $mform->setDefault($field, (int)(bool)get_config('mod_webexmeetings', 'default_' . $field));
            $mform->addHelpButton($field, $field, 'mod_webexmeetings');
        }

        // Standard course module elements
        $this->standard_coursemodule_elements();
        
        // Action buttons
        $this->add_action_buttons();
    }
    
    /**
     * Validation
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (empty($this->_instance)) {
            $type = $data['scheduled_type'] ?? meeting_type::MEETING;
            $error = meeting_type::creation_error($type, !empty($data['recurring']));
            if ($error !== null) {
                $errors['scheduled_type'] = get_string($error, 'mod_webexmeetings');
            }
        }

        // Leave time for submission/API processing; do not reject edits of existing meetings.
        if (empty($this->_instance) && (int)$data['start_time'] < time() + MINSECS) {
            $errors['start_time'] = get_string('starttimetoosoon', 'webexmeetings');
        }
        
        // Validate times
        if ($data['end_time'] <= $data['start_time']) {
            $errors['end_time'] = get_string('endtimebeforestart', 'webexmeetings');
        } else if ($data['end_time'] - $data['start_time'] < 600 ||
                $data['end_time'] - $data['start_time'] > DAYSECS) {
            $errors['end_time'] = get_string('invalidmeetingduration', 'webexmeetings');
        }
        
        return $errors;
    }
}
