<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

defined('MOODLE_INTERNAL') || die();

/** Course role labels and the reserved shared Webex identity. */
final class attendance_roles {
    public static function technical_userid(): int {
        return max(0, (int)get_config('mod_webexmeetings', 'technical_host_userid'));
    }

    /** Role labels scoped to explicit assignments on this course. */
    public static function for_course(\context_course $context): array {
        global $DB;
        $names = role_get_names($context, ROLENAME_ALIAS, true);
        $assignments = $DB->get_records_sql(
            'SELECT a.id, a.userid, a.roleid, r.shortname
               FROM {role_assignments} a
               JOIN {role} r ON r.id = a.roleid
              WHERE a.contextid = :contextid
           ORDER BY r.sortorder, a.id',
            ['contextid' => $context->id]);
        $roles = [];
        foreach ($assignments as $a) {
            if (isset($names[$a->roleid])) {
                $roles[$a->userid][$a->shortname] = $names[$a->roleid];
            }
        }
        foreach ($roles as &$userroles) {
            if (isset($userroles['student'])) {
                $userroles = ['student' => $userroles['student']] + $userroles;
            }
            $userroles = implode(' / ', array_unique($userroles));
        }
        unset($userroles);
        $technical = self::technical_userid();
        if ($technical > 0) {
            $roles[$technical] = get_string('technicalwebexrole', 'mod_webexmeetings');
        }
        return $roles;
    }
}
