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
 * Database upgrade steps for mod_webexmeetings
 *
 * @package    mod_webexmeetings
 * @copyright  2026 Michele Dipace
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_webexmeetings_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026091400) {
        // Existing OAuth and personal credentials are retained; there are no schema changes.
        upgrade_mod_savepoint(true, 2026091400, 'webexmeetings');
    }

    if ($oldversion < 2026093000) {
        upgrade_mod_savepoint(true, 2026093000, 'webexmeetings');
    }

    if ($oldversion < 2026110400) {
        $table = new xmldb_table('webexmeetings');
        foreach (['disclaimer_participants', 'disclaimer_assignees'] as $name) {
            $field = new xmldb_field($name, XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_mod_savepoint(true, 2026110400, 'webexmeetings');
    }
    if ($oldversion < 2026110500) {
        // Access-window and password-display changes do not alter stored meeting data.
        upgrade_mod_savepoint(true, 2026110500, 'webexmeetings');
    }
    if ($oldversion < 2026110501) {
        // Personal entry is opt-in; existing credentials, meetings and attendance stay unchanged.
        upgrade_mod_savepoint(true, 2026110501, 'webexmeetings');
    }
    if ($oldversion < 2026111700) {
        // Core registers the dedicated host capability; OAuth configuration is unchanged.
        upgrade_mod_savepoint(true, 2026111700, 'webexmeetings');
    }
    if ($oldversion < 2026111900) {
        $table = new xmldb_table('webexmeetings');
        $field = new xmldb_field('scheduled_type', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'meeting', 'end_time');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_mod_savepoint(true, 2026111900, 'webexmeetings');
    }
    if ($oldversion < 2026112000) {
        // Webinar panelists and cohosts managed from course assignments (#46).
        $table = new xmldb_table('webexmeetings_invitees');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('meetingid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('email', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('role', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('inviteeid', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'synced');
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('meetingid', XMLDB_KEY_FOREIGN, ['meetingid'], 'webexmeetings', ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('meeting_email', XMLDB_INDEX_UNIQUE, ['meetingid', 'email']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_mod_savepoint(true, 2026112000, 'webexmeetings');
    }
    if ($oldversion < 2026112400) {
        // The core registers the webinar start capability without granting it to course roles.
        upgrade_mod_savepoint(true, 2026112400, 'webexmeetings');
    }
    return true;
}
