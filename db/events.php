<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

defined('MOODLE_INTERNAL') || die();

// Course assignments drive Webex webinar panelists and cohosts (#46).
$observers = [
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\mod_webexmeetings\observer::role_changed',
    ],
    [
        'eventname' => '\core\event\role_unassigned',
        'callback' => '\mod_webexmeetings\observer::role_changed',
    ],
];
