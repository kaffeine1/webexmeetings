<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

defined('MOODLE_INTERNAL') || die();

/** Course assignments that become Webex webinar panelists or cohosts. */
final class webinar_roles {
    public const PANELIST = 'panelist';
    public const COHOST = 'cohost';

    /** Default mapping agreed for #46: R, RP and RG speak, ST runs the room. */
    public const DEFAULT_MAP = "presenter=panelist\nsailforprojectlead=panelist\n"
        . "sailforregia=panelist\nsailfortechsupport=cohost";

    /**
     * Parse the configured mapping.
     *
     * @param string|null $config Lines "shortname=panelist|cohost"; null reads the plugin setting.
     * @return array<string, string> Role shortname => Webex role. Unset setting = default, empty = none.
     */
    public static function role_map(?string $config = null): array {
        if ($config === null) {
            $setting = get_config('mod_webexmeetings', 'webinar_role_map');
            $config = $setting === false ? self::DEFAULT_MAP : (string)$setting;
        }
        $map = [];
        foreach (preg_split('/\R/', $config) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$shortname, $role] = array_map('trim', explode('=', $line, 2));
            if ($shortname !== '' && in_array($role, [self::PANELIST, self::COHOST], true)) {
                $map[$shortname] = $role;
            }
        }
        return $map;
    }

    /**
     * Who should be invited to the course's webinars, one entry per email address.
     *
     * Only active accounts with a valid email and a mapped role in the course context count.
     * The highest role wins; accounts sharing an email address share one Webex invitation.
     *
     * @param int $courseid Course id.
     * @return array<string, \stdClass> Lower-case email => userid, email, name, role, userids.
     */
    public static function desired_for_course(int $courseid): array {
        global $DB;
        $map = self::role_map();
        if (!$map) {
            return [];
        }
        [$rolesql, $params] = $DB->get_in_or_equal(array_keys($map), SQL_PARAMS_NAMED);
        $params['contextid'] = \context_course::instance($courseid)->id;
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $records = $DB->get_recordset_sql(
            "SELECT ra.id, u.id AS userid, u.email, r.shortname, $namefields
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
               JOIN {user} u ON u.id = ra.userid
              WHERE ra.contextid = :contextid AND r.shortname $rolesql
                AND u.deleted = 0 AND u.suspended = 0
           ORDER BY u.id, ra.id", $params);

        $desired = [];
        foreach ($records as $record) {
            $email = \core_text::strtolower(trim((string)$record->email));
            if ($email === '' || !validate_email($email)) {
                continue;
            }
            $role = $map[$record->shortname];
            $userid = (int)$record->userid;
            if (!isset($desired[$email])) {
                $desired[$email] = (object)[
                    'userid' => $userid,
                    'email' => $email,
                    'name' => fullname($record),
                    'role' => $role,
                    'userids' => [$userid],
                ];
                continue;
            }
            $entry = $desired[$email];
            if (!in_array($userid, $entry->userids, true)) {
                $entry->userids[] = $userid;
            }
            if ($role === self::COHOST && $entry->role !== self::COHOST) {
                $entry->role = self::COHOST;
                $entry->userid = $userid;
                $entry->name = fullname($record);
            }
        }
        $records->close();
        return $desired;
    }
}
