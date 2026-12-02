<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

defined('MOODLE_INTERNAL') || die();

/** Provide host actions for the shared and named Webex identities. */
final class meeting_host {
    /**
     * Link to the scheduled webinar for authorised course roles, without a shared host token.
     *
     * @param \stdClass $meeting The Webex activity.
     * @param \context_module $context The activity context.
     * @param int|null $now Current timestamp, overridable for tests.
     * @return \moodle_url|null Link when the action is available.
     */
    public static function webinar_hub_url(\stdClass $meeting, \context_module $context, ?int $now = null): ?\moodle_url {
        global $USER;

        if (($meeting->scheduled_type ?? meeting_type::MEETING) !== meeting_type::WEBINAR ||
                empty($meeting->meeting_id) || meeting_access::has_ended($meeting, $now) ||
                !has_capability('mod/webexmeetings:view', $context) ||
                (int)$USER->id === attendance_roles::technical_userid()) {
            return null;
        }
        $roles = get_user_roles($context->get_course_context(), $USER->id, false);
        $allowed = get_config('mod_webexmeetings', 'use_custom_webinar_hub_roles')
            ? self::matches_selected_roles($roles, 'webinar_hub_roles')
            : in_array('sailfortechsupport', array_column($roles, 'shortname'), true);
        $url = $meeting->join_url ?? '';
        // Use the provider's stored webLink, never a shared host startLink.
        if (!$allowed || !preg_match('~\Ahttps://(?:[a-z0-9-]+\.)+webex\.com/[^\x00-\x20\x7f\\\\]+\z~i', $url)) {
            return null;
        }
        return new \moodle_url($url);
    }

    /** @return bool Whether the current user may launch this activity as host. */
    public static function can_start(\context_module $context, string $type = meeting_type::MEETING): bool {
        $config = oauth::configuration();
        if (($config->auth_method ?? '') !== 'oauth' ||
                !has_capability('mod/webexmeetings:view', $context) ||
                !has_capability('mod/webexmeetings:managemeeting', $context)) {
            return false;
        }
        $canstartmeeting = has_capability('mod/webexmeetings:startmeeting', $context);
        return match ($type) {
            meeting_type::MEETING => ($canstartmeeting || oauth::can_connect()) && self::meeting_role_allowed($context),
            meeting_type::WEBINAR => $canstartmeeting && has_capability('mod/webexmeetings:startwebinar', $context),
            default => false,
        };
    }

    /** Check the optional meeting restriction without granting new start capabilities. */
    private static function meeting_role_allowed(\context_module $context): bool {
        if (!get_config('mod_webexmeetings', 'use_custom_meeting_start_roles')) {
            return true;
        }
        return self::matches_selected_roles(get_user_roles($context), 'meeting_start_roles');
    }

    /** An enabled role restriction with no selected roles allows nobody. */
    private static function matches_selected_roles(array $roles, string $setting): bool {
        $allowed = explode(',', (string)get_config('mod_webexmeetings', $setting));
        foreach ($roles as $role) {
            if (in_array((string)$role->roleid, $allowed, true)) {
                return true;
            }
        }
        return false;
    }
}
