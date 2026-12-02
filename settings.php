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
 * Admin settings for mod_webexmeetings
 *
 * @package    mod_webexmeetings
 * @copyright  2026 Michele Dipace
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Heading: Webex API Settings
    $settings->add(new admin_setting_heading(
        'mod_webexmeetings/apiheading',
        get_string('apisettings', 'webexmeetings'),
        get_string('apisettings_desc', 'webexmeetings')
    ));
    
    // Authentication method
    $authoptions = array(
        'bot' => get_string('auth_bot', 'webexmeetings'),
        'oauth' => get_string('auth_oauth', 'webexmeetings'),
    );
    $settings->add(new admin_setting_configselect(
        'mod_webexmeetings/auth_method',
        get_string('auth_method', 'webexmeetings'),
        get_string('auth_method_desc', 'webexmeetings'),
        'bot',
        $authoptions
    ));
    
    // Personal / Bot Token
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_webexmeetings/personal_token',
        get_string('personaltoken', 'webexmeetings'),
        get_string('personaltoken_desc', 'webexmeetings'),
        ''
    ));
    
    // OAuth2 Client ID
    $settings->add(new admin_setting_configtext(
        'mod_webexmeetings/client_id',
        get_string('clientid', 'webexmeetings'),
        get_string('clientid_desc', 'webexmeetings'),
        ''
    ));
    
    // OAuth2 Client Secret
    $settings->add(new admin_setting_configpasswordunmask(
        'mod_webexmeetings/client_secret',
        get_string('clientsecret', 'webexmeetings'),
        get_string('clientsecret_desc', 'webexmeetings'),
        ''
    ));
    
    $settings->add(new admin_setting_configselect(
        'mod_webexmeetings/oauth_scope_profile',
        get_string('oauthscopeprofile', 'webexmeetings'),
        '',
        'host',
        [
            'host' => get_string('oauthscopehost', 'webexmeetings'),
            'organization' => get_string('oauthscopeorganization', 'webexmeetings'),
        ]
    ));

    // Never include the rotating refresh token in a settings form that may remain open in another tab.
    $settings->add(new admin_setting_heading(
        'mod_webexmeetings/oauthconnection',
        get_string('oauthmanage', 'webexmeetings'),
        html_writer::tag('div', html_writer::tag('strong', get_string('oauthredirecturi', 'webexmeetings')) . ': ' .
            html_writer::tag('code', s(\mod_webexmeetings\local\oauth::redirect_uri()->out(false)), ['class' => 'text-break'])) .
        html_writer::link(\mod_webexmeetings\local\oauth::management_url(), get_string('oauthmanage', 'webexmeetings'),
            ['class' => 'btn btn-secondary'])
    ));
    
    // Site URL
    $settings->add(new admin_setting_configtext(
        'mod_webexmeetings/site_url',
        get_string('siteurl', 'webexmeetings'),
        get_string('siteurl_desc', 'webexmeetings'),
        '',
        PARAM_TEXT
    ));
    
    $settings->add(new admin_setting_configtext(
        'mod_webexmeetings/webinar_template_id',
        get_string('webinartemplateid', 'mod_webexmeetings'),
        get_string('webinartemplateid_desc', 'mod_webexmeetings'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'mod_webexmeetings/webinar_use_default_template',
        get_string('webinarusedefaulttemplate', 'mod_webexmeetings'),
        get_string('webinarusedefaulttemplate_desc', 'mod_webexmeetings'),
        0
    ));

    $settings->add(new admin_setting_configtextarea(
        'mod_webexmeetings/webinar_role_map',
        get_string('webinarrolemap', 'mod_webexmeetings'),
        get_string('webinarrolemap_desc', 'mod_webexmeetings'),
        \mod_webexmeetings\local\webinar_roles::DEFAULT_MAP,
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_heading('mod_webexmeetings/hostbuttonroles',
        get_string('hostbuttonroles', 'mod_webexmeetings'), ''));
    $rolechoices = static fn(): array => during_initial_install() ? [] :
        role_fix_names(get_all_roles(), null, ROLENAME_ORIGINAL, true);
    foreach (['webinar_hub_roles' => 'webinarhubroles', 'meeting_start_roles' => 'meetingstartroles'] as $key => $label) {
        $custom = 'mod_webexmeetings/use_custom_' . $key;
        $settings->add(new admin_setting_configcheckbox($custom,
            get_string($label . '_custom', 'mod_webexmeetings'), get_string($label . '_desc', 'mod_webexmeetings'), 0));
        $settings->add(new admin_setting_configmulticheckbox('mod_webexmeetings/' . $key,
            get_string($label, 'mod_webexmeetings'), get_string('hostbuttonroles_empty', 'mod_webexmeetings'),
            [], $rolechoices));
        $settings->hide_if('mod_webexmeetings/' . $key, $custom);
    }

    // Default Host Email
    $settings->add(new admin_setting_configtext(
        'mod_webexmeetings/api_host_email',
        get_string('apihostemail', 'webexmeetings'),
        get_string('apihostemail_desc', 'webexmeetings'),
        '',
        PARAM_EMAIL
    ));
    
    // Test connection button
    $testconnectionurl = new moodle_url('/mod/webexmeetings/test_connection.php');
    $testconnectionbutton = '<a href="' . $testconnectionurl->out() . '" class="btn btn-secondary">' . 
        get_string('testconnection', 'webexmeetings') . '</a>';
    $settings->add(new admin_setting_heading(
        'mod_webexmeetings/testconnection',
        '',
        $testconnectionbutton
    ));
    
    $settings->add(new admin_setting_configcheckbox('mod_webexmeetings/personalized_join',
        get_string('personalizedjoin', 'mod_webexmeetings'),
        get_string('personalizedjoin_desc', 'mod_webexmeetings'), 0));

    $settings->add(new admin_setting_configtext('mod_webexmeetings/technical_host_userid',
        get_string('technicalhostuserid', 'mod_webexmeetings'),
        get_string('technicalhostuserid_desc', 'mod_webexmeetings'), 0, PARAM_INT));

    // Activity form settings.
    $settings->add(new admin_setting_heading(
        'mod_webexmeetings/defaultsheading',
        get_string('activityformsettings', 'mod_webexmeetings'),
        get_string('activityformsettings_desc', 'mod_webexmeetings')
    ));
    
    $settings->add(new admin_setting_configselect(
        'mod_webexmeetings/default_scheduled_type',
        get_string('defaultscheduledtype', 'mod_webexmeetings'),
        get_string('scheduledtype_help', 'mod_webexmeetings'),
        'meeting',
        [
            'meeting' => get_string('scheduledtypemeeting', 'mod_webexmeetings'),
            'webinar' => get_string('scheduledtypewebinar', 'mod_webexmeetings'),
        ]
    ));

    foreach ([
        'hide_recurring_meeting' => 'hiderecurringmeeting',
        'hide_meeting_password' => 'hidemeetingpassword',
        'hide_track_attendance' => 'hidetrackattendance',
        'hide_min_duration' => 'hideminduration',
    ] as $setting => $label) {
        $settings->add(new admin_setting_configcheckbox(
            'mod_webexmeetings/' . $setting,
            get_string($label, 'mod_webexmeetings'),
            get_string($label . '_desc', 'mod_webexmeetings'),
            0
        ));
    }

    // Default track attendance
    $settings->add(new admin_setting_configcheckbox(
        'mod_webexmeetings/default_track_attendance',
        get_string('defaulttrackattendance', 'webexmeetings'),
        get_string('defaulttrackattendance_desc', 'webexmeetings'),
        1
    ));
    
    // Default minimum duration
    $settings->add(new admin_setting_configselect(
        'mod_webexmeetings/default_min_duration',
        get_string('defaultminduration', 'webexmeetings'),
        get_string('defaultminduration_desc', 'webexmeetings'),
        10,
        \mod_webexmeetings\local\activity_form_preferences::min_duration_options()
    ));
    
    foreach (['participants', 'assignees'] as $audience) {
        $field = 'disclaimer_' . $audience;
        $settings->add(new admin_setting_configcheckbox('mod_webexmeetings/default_' . $field,
            get_string($field, 'mod_webexmeetings'), get_string('disclaimerdefaults_desc', 'mod_webexmeetings'), 0));
    }
    $settings->add(new admin_setting_configtextarea('mod_webexmeetings/recording_disclaimer_text',
        get_string('recordingdisclaimertext', 'mod_webexmeetings'),
        get_string('recordingdisclaimertext_desc', 'mod_webexmeetings'),
        get_string('recordingdisclaimerdefault', 'mod_webexmeetings'), PARAM_TEXT));

    // Heading: Sync settings
    $settings->add(new admin_setting_heading(
        'mod_webexmeetings/syncheading',
        get_string('syncsettings', 'webexmeetings'),
        get_string('syncsettings_desc', 'webexmeetings')
    ));
    
    // Sync lookback days
    $daysoptions = array();
    for ($i = 1; $i <= 30; $i++) {
        $daysoptions[$i] = $i . ' ' . get_string('days');
    }
    $settings->add(new admin_setting_configselect(
        'mod_webexmeetings/sync_lookback_days',
        get_string('synclookbackdays', 'webexmeetings'),
        get_string('synclookbackdays_desc', 'webexmeetings'),
        7,
        $daysoptions
    ));
    
    // Debug mode
    $settings->add(new admin_setting_configcheckbox(
        'mod_webexmeetings/debug_mode',
        get_string('debugmode', 'webexmeetings'),
        get_string('debugmode_desc', 'webexmeetings'),
        0
    ));
}
