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
    return true;
}
