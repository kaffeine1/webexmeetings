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
 * English language strings for mod_webexmeetings
 *
 * @package    mod_webexmeetings
 * @copyright  2026 Michele Dipace
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// General
$string['modulename'] = 'Webex Meeting';
$string['modulenameplural'] = 'Webex Meetings';
$string['pluginname'] = 'Webex Meetings';
$string['pluginadministration'] = 'Webex Meetings Administration';
$string['modulename_help'] = 'The Webex Meetings module allows you to create and manage Cisco Webex meetings directly from Moodle. Attendance is tracked automatically.';
$string['modulename_link'] = 'mod/webexmeetings/view';
$string['webexmeetings:addinstance'] = 'Add a new Webex Meeting';
$string['webexmeetings:view'] = 'View Webex Meeting';
$string['webexmeetings:viewattendance'] = 'View attendance report';
$string['webexmeetings:exportattendance'] = 'Export attendance data';
$string['webexmeetings:managemeeting'] = 'Manage meeting settings';
$string['webexmeetings:startmeeting'] = 'Start meetings as organiser';
$string['webexmeetings:startwebinar'] = 'Start webinars as organiser';
$string['webexmeetings:syncattendance'] = 'Sync attendance from Webex';
$string['webexmeetings:deleteattendance'] = 'Delete attendance records';

// Form
$string['meetingname'] = 'Meeting name';
$string['scheduling'] = 'Schedule';
$string['starttime'] = 'Start time';
$string['endtime'] = 'End time';
$string['meetingpassword'] = 'Meeting password';
$string['meetingpassword_help'] = 'Optional password for the Webex meeting. If left empty, Webex may generate one automatically.';
$string['recurringmeeting'] = 'Recurring meeting';
$string['hiderecurringmeeting'] = 'Hide the recurring meeting option';
$string['hiderecurringmeeting_desc'] = 'Hide the option and prevent new recurring meetings. Existing series are not changed.';
$string['recurringmeetingdisabled'] = 'Creating recurring meetings is disabled on this site.';
$string['attendancesection'] = 'Attendance tracking';
$string['trackattendance'] = 'Track attendance';
$string['trackattendance_help'] = 'If enabled, participant attendance will be automatically synced from Webex.';
$string['technicalhostuserid'] = 'Shared Webex host user ID';
$string['technicalhostuserid_desc'] = 'Use the Moodle ID of the dedicated shared Webex host account, not a named learner or course staff member. Its sessions appear as Webex User and are not exported to Sailfor. Set to 0 to leave this behaviour disabled.';
$string['technicalwebexrole'] = 'Technical access';
$string['technicalwebexname'] = 'Webex User';
$string['technicalhostpersonaljoin'] = 'This account is reserved for technical Webex access. Use your own account to participate.';
$string['minduration'] = 'Minimum duration for attendance';
$string['minduration_help'] = 'Minimum time a participant must be present to count as attended.';
$string['nominimum'] = 'No minimum';
$string['endtimebeforestart'] = 'End time must be after start time.';

// View
$string['meetingdetails'] = 'Meeting details';
$string['joinmeeting'] = 'Join Webex Meeting';
$string['nojoinurl'] = 'Join URL is not available. The meeting may not have been created correctly on Webex.';
$string['meetingnotstarted'] = 'Not started';
$string['openwebexhub'] = 'Open in Webex';
$string['hostbuttonroles'] = 'Roles for Webex buttons';
$string['hostbuttonroles_empty'] = 'With custom roles enabled, selecting no roles hides this button for everyone.';
$string['webinarhubroles'] = 'Roles for Open in Webex';
$string['webinarhubroles_custom'] = 'Choose roles for Open in Webex';
$string['webinarhubroles_desc'] = 'By default, only Technical Support assigned to the course sees this webinar button. Changing the list does not assign cohosts in Webex.';
$string['meetingstartroles'] = 'Roles for Start as organiser';
$string['meetingstartroles_custom'] = 'Choose roles for Start as organiser';
$string['meetingstartroles_desc'] = 'By default, existing meeting permissions apply. The list limits access to the button and does not grant the permission to start meetings.';
$string['meetinginprogress'] = 'In progress';
$string['meetingended'] = 'Ended';
$string['attendancesummary'] = 'Attendance summary';
$string['noattendancedata'] = 'No attendance data available. Data may not be available until approximately 24 hours after the meeting ends.';
$string['viewfullreport'] = 'View full report';
$string['syncnow'] = 'Sync now';
$string['unmatchedusers'] = 'Unmatched users ({$a})';

// Attendance
$string['attendancereport'] = 'Attendance report';
$string['jointime'] = 'Join time';
$string['leavetime'] = 'Leave time';
$string['duration'] = 'Duration';
$string['sessions'] = 'Sessions';
$string['viewsessions'] = 'View sessions';
$string['present'] = 'Present';
$string['absent'] = 'Absent';
$string['enrolled'] = 'Enrolled';
$string['attendancerate'] = 'Attendance rate';
$string['attendancerecords'] = 'Attendance records';
$string['exportcsv'] = 'Export CSV';

// Sync
$string['syncattendance'] = 'Sync attendance';
$string['syncattendancetask'] = 'Sync Webex attendance data';
$string['syncsuccess'] = 'Successfully synced attendance for {$a} participants.';
$string['syncerror'] = 'Error syncing attendance: {$a}';
$string['nomeetingid'] = 'This meeting does not have a Webex meeting ID. It may not have been created correctly.';
$string['lastsync'] = 'Last sync';

// Unmatched users
$string['unmatcheduserspage'] = 'Unmatched Webex users';
$string['unmatchedusersdesc'] = 'These Webex participants could not be automatically matched to Moodle users. You can manually map them below.';
$string['nounmatchedusers'] = 'No unmatched users found.';
$string['maptouser'] = 'Map to Moodle user';
$string['selectuser'] = 'Select a user...';
$string['map'] = 'Map';
$string['usermapped'] = 'User successfully mapped.';

// Settings
$string['apisettings'] = 'Webex API settings';
$string['apisettings_desc'] = 'Configure the credentials for connecting to the Cisco Webex API. Enter your Personal Access Token or alternatively, use OAuth2 credentials.';
$string['auth_method'] = 'Authentication method';
$string['auth_method_desc'] = 'Choose how to authenticate with the Webex API.';
$string['auth_bot'] = 'Personal / Bot Token';
$string['auth_oauth'] = 'OAuth 2.0';
$string['personaltoken'] = 'Personal Access Token / Integration Token';
$string['personaltoken_desc'] = 'Enter the Webex token to authorize meeting creation. You can generate this from the developer portal or from a Webex Integration.';
$string['clientid'] = 'Client ID';
$string['clientid_desc'] = 'OAuth2 Client ID from the Webex integration.';
$string['clientsecret'] = 'Client secret';
$string['clientsecret_desc'] = 'OAuth2 Client Secret from the Webex integration.';
$string['refreshtoken'] = 'Refresh token';
$string['refreshtoken_desc'] = 'OAuth2 Refresh token. This is used to automatically obtain new access tokens.';
$string['siteurl'] = 'Webex site URL';
$string['siteurl_desc'] = 'Your Webex site URL (e.g., sitename.webex.com). Leave empty to use the default.';
$string['apihostemail'] = 'Default Host Email API';
$string['apihostemail_desc'] = 'For an authorised Webex administrator scheduling on behalf of another host, enter that host\'s Webex email. With the host permission profile, leave this empty: meetings belong to the Webex account that authorised the connection.';
$string['testconnection'] = 'Test connection';
$string['connectionsuccessful'] = 'Webex identity and meeting read access verified. Meeting creation and attendance still require a live test.';
$string['connectionfailed'] = 'Connection to Webex API failed: {$a}';
$string['defaultsettings'] = 'Default meeting settings';
$string['defaultsettings_desc'] = 'Default values for new Webex meeting activities.';
$string['activityformsettings'] = 'Webex activity form';
$string['activityformsettings_desc'] = 'Field visibility and defaults for new activities on this site.';
$string['hidemeetingpassword'] = 'Hide the password field';
$string['hidemeetingpassword_desc'] = 'Leave password management to Webex for new rooms and preserve existing passwords.';
$string['hidetrackattendance'] = 'Hide the Track attendance option';
$string['hidetrackattendance_desc'] = 'New activities use the site default. Existing activities keep their setting.';
$string['hideminduration'] = 'Hide the minimum attendance duration';
$string['hideminduration_desc'] = 'New activities use the site default. Existing activities keep their saved duration.';
$string['defaulttrackattendance'] = 'Track attendance by default';
$string['defaulttrackattendance_desc'] = 'If enabled, attendance tracking will be enabled by default for new meetings.';
$string['defaultminduration'] = 'Default minimum duration';
$string['defaultminduration_desc'] = 'Default minimum duration for attendance.';
$string['syncsettings'] = 'Sync settings';
$string['syncsettings_desc'] = 'Settings for the automatic attendance sync task.';
$string['synclookbackdays'] = 'Sync lookback days';
$string['synclookbackdays_desc'] = 'How many days back to look for meetings to sync.';
$string['debugmode'] = 'Debug mode';
$string['debugmode_desc'] = 'Enable extra debug logging for Webex API calls.';

// Errors
$string['missingcredentials'] = 'Webex API credentials are not configured. Please check plugin settings.';
$string['failedtogetaccesstoken'] = 'Failed to obtain access token from Webex.';

// OAuth connection administration.
$string['oauthmanage'] = 'Webex connection';
$string['oauthredirecturi'] = 'Redirect URI';
$string['oauthscopes'] = 'Webex permissions';
$string['oauthscopeprofile'] = 'Webex permission profile';
$string['oauthscopehost'] = 'Meetings of the authorising account';
$string['oauthscopeorganization'] = 'Organisation meetings (Webex administrator)';
$string['oauthconnect'] = 'Connect Webex';
$string['webexnavigation'] = 'Webex';
$string['starttimetoosoon'] = 'Choose a start time at least one minute from now. Webex cannot create a meeting with a start time that has already passed.';
$string['oauthdelegateuser'] = 'User authorised to connect Webex';
$string['oauthdelegatewarning'] = 'This user can authorise or replace the Webex connection for the entire Moodle site. Clear the selection to remove this permission.';
$string['oauthdelegatesaved'] = 'The authorised Webex user has been updated.';
$string['oauthinvaliddelegate'] = 'Select an active, confirmed Moodle user.';
$string['oauthdisconnect'] = 'Remove local connection';
$string['oauthdisconnectconfirm'] = 'Remove the saved OAuth tokens from this Moodle site? Meeting management and attendance synchronisation will stop until Webex is connected again. The authorisation in Cisco is not revoked. Client ID and Client Secret will be retained.';
$string['oauthdisconnected'] = 'The local Webex connection has been removed.';
$string['oauthconnected'] = 'Webex authorisation saved successfully.';
$string['oauthconnectedat'] = 'Authorisation saved on';
$string['oauthconnectionstored'] = 'OAuth credentials are saved. Connection testing is available separately.';
$string['oauthconnectioninactive'] = 'OAuth credentials are saved, but a different authentication method is selected.';
$string['oauthnotconnected'] = 'There is no saved OAuth connection.';
$string['oauthmissingclient'] = 'Save the Webex Client ID and Client Secret in the plugin settings before connecting.';
$string['oauthinvalidprofile'] = 'The Webex permission profile is invalid.';
$string['oauthhttpsrequired'] = 'An HTTPS Moodle address is required for Webex authorisation.';
$string['oauthinvalidstate'] = 'This authorisation does not match the current Moodle session. Start a new connection from the Webex connection page.';
$string['oauthexpiredstate'] = 'The authorisation request has expired. Start a new connection.';
$string['oauthdenied'] = 'Webex authorisation was cancelled or denied. The previous connection has not been replaced.';
$string['oauthinvalidcode'] = 'Webex did not return a valid authorisation code. Start a new connection.';
$string['oauthconfigchanged'] = 'The Webex connection settings have changed. Save the settings and authorise Webex again.';
$string['oauthmissingscopes'] = 'Webex has not granted all the required permissions. Check the integration permissions and authorise again.';
$string['oauthbusy'] = 'Another request is updating the Webex connection. Try again shortly.';
$string['oauthforcedsettings'] = 'The connection is controlled by config.php settings and cannot be updated here.';
$string['oauthrequestfailed'] = 'The Webex token request failed. Check the credentials, permissions, network connection and registered Redirect URI. No provider response or token is displayed.';
$string['oauthinvalidresponse'] = 'Webex did not return a complete, valid token response. The saved connection has not been replaced.';
$string['oauthsavefailed'] = 'The Webex tokens could not be saved. Start a new authorisation.';
$string['oauthpostrequired'] = 'This action must be submitted using the button on the Webex connection page.';
$string['oauthtestfailed'] = 'Webex connection test failed. Check the saved credentials, permissions and network connection.';
$string['meetingcreationerror'] = 'Error creating Webex meeting: {$a}';
$string['invalidmeetingduration'] = 'The meeting must last between 10 minutes and 24 hours.';
$string['meetingupdateerror'] = 'Error updating Webex meeting: {$a}';
$string['meetingdeleteerror'] = 'Error deleting Webex meeting: {$a}';

// Events
$string['eventmeetingcreated'] = 'Webex meeting created';
$string['eventmeetingjoined'] = 'Webex meeting joined';
$string['eventattendanceviewed'] = 'Webex attendance viewed';
$string['eventattendancesynced'] = 'Webex attendance synced';

// Index
$string['nomeetings'] = 'There are no Webex meetings in this course.';

// Privacy
$string['privacy:metadata:webexmeetings_attendance'] = 'Attendance summary data for Webex meetings.';
$string['privacy:metadata:webexmeetings_attendance:userid'] = 'The ID of the user who attended.';
$string['privacy:metadata:webexmeetings_attendance:join_time'] = 'The time the user first joined.';
$string['privacy:metadata:webexmeetings_attendance:leave_time'] = 'The time the user last left.';
$string['privacy:metadata:webexmeetings_attendance:duration'] = 'Total duration of attendance.';
$string['privacy:metadata:webexmeetings_sessions'] = 'Individual session data for Webex meetings.';
$string['privacy:metadata:webexmeetings_sessions:userid'] = 'The ID of the user.';
$string['privacy:metadata:webexmeetings_sessions:join_time'] = 'The time the user joined.';
$string['privacy:metadata:webexmeetings_sessions:leave_time'] = 'The time the user left.';
$string['privacy:metadata:webexmeetings_sessions:duration'] = 'Duration of the session.';
$string['privacy:metadata:webexmeetings_sessions:ip_address'] = 'IP address of the user.';
$string['privacy:metadata:webex'] = 'Data shared with Cisco Webex for meeting management.';
$string['privacy:metadata:webex:email'] = 'User email address.';
$string['privacy:metadata:webex:fullname'] = 'User full name.';
$string['startmeetingashost'] = 'Start as organiser';
$string['personalizedjoin'] = 'Personal Webex entry';
$string['personalizedjoin_desc'] = 'Generate a five-minute browser entry link using the signed-in Faddy user\'s name and unique email, so attendance can be matched automatically. Requires Webex API access. No anonymous fallback is used if generation fails. Existing anonymous attendance is not reassigned. Disabled by default for controlled rollout.';
$string['participantidentityunavailable'] = 'A personal Webex link requires a valid email that identifies your account unambiguously for this course. Ask an administrator to check shared emails and active enrolments.';
$string['personaljoinunavailable'] = 'Unable to generate your personal Webex entry link. Check the Webex connection and access policies, then try again. No anonymous entry has been substituted.';
$string['disclaimer_participants'] = 'Show recording notice to participants';
$string['disclaimer_assignees'] = 'Show recording notice to assigned staff';
$string['disclaimer_participants_help'] = 'Ask students to confirm the recording notice before entering this activity. This activity setting overrides the default for new activities.';
$string['disclaimer_assignees_help'] = 'Ask teachers, tutors and other assigned staff to confirm the recording notice. A user in both groups sees one notice when either setting is enabled.';
$string['disclaimerdefaults_desc'] = 'Default for new activities only. Existing activity settings are not changed. This does not enable Webex recording.';
$string['recordingdisclaimertitle'] = 'Recording notice';
$string['recordingdisclaimertext'] = 'Recording notice text';
$string['recordingdisclaimertext_desc'] = 'Plain text, not HTML. Leave empty to use the standard notice. Confirmation does not start recording or transmit consent to Webex.';
$string['recordingdisclaimerdefault'] = 'This session may be recorded. By entering the virtual room you accept that the session may be recorded.';
$string['recordingdisclaimeraccept'] = 'OK, enter the room';
$string['meetingscheduleended'] = 'Scheduled meeting time ended';
$string['meetingaccessclosed'] = 'Meeting access closed';
$string['meetingaccessended'] = 'The scheduled end time of this activity has passed. Entry and organiser launch are no longer available from Faddy. Attendance reports remain available.';
$string['startmeetingnotallowed'] = 'Starting this activity as organiser requires permission to start meetings, or Webex delegation, and permission to view and manage the activity.';
$string['startwebinarnotallowed'] = 'Starting this webinar requires permission to start meetings and webinars and to view and manage the activity.';
$string['webinarstarttooearly'] = 'The webinar can be started from its scheduled start time.';
$string['startmeetingunavailable'] = 'Unable to obtain the organiser link. Check the Webex connection, meeting host and site access policies, then try again.';
$string['scheduledtype'] = 'Webex session type';
$string['defaultscheduledtype'] = 'Default Webex session type';
$string['scheduledtype_help'] = 'Webinar requires a Webex template ID or permission to use the Webex default. Until one is configured, Meeting is preselected.';
$string['scheduledtypemeeting'] = 'Meeting';
$string['scheduledtypewebinar'] = 'Webinar';
$string['invalidscheduledtype'] = 'Select a valid Webex session type.';
$string['scheduledtypeimmutable'] = 'The Webex session type cannot be changed after scheduling.';
$string['webinarrecurringunsupported'] = 'Webex webinars cannot be scheduled as recurring sessions.';
$string['webinartemplateid'] = 'Webex webinar template ID';
$string['webinartemplateid_desc'] = 'Use a webinar template approved for this Webex site and available to the scheduling account. A configured ID takes precedence over the Webex default. This does not affect meetings.';
$string['webinarusedefaulttemplate'] = 'Allow the Webex default webinar template';
$string['webinarusedefaulttemplate_desc'] = 'When no template ID is entered, allow Webex to use its default settings for new webinars. This does not affect meetings or existing webinars.';
$string['webinartemplaterequired'] = 'Ask an administrator to configure the Webex webinar template or allow the Webex default before scheduling a webinar.';
$string['webinartypenotconfirmed'] = 'Webex did not confirm that the session is a webinar. Check Webex before trying again.';
$string['eventwebinarrolesynced'] = 'Webex webinar role synchronised';
$string['privacy:metadata:webexmeetings_invitees'] = 'Webex webinar roles derived from course assignments.';
$string['privacy:metadata:webexmeetings_invitees:userid'] = 'The user holding the course assignment.';
$string['privacy:metadata:webexmeetings_invitees:email'] = 'The email address sent to Webex for the invitation.';
$string['privacy:metadata:webexmeetings_invitees:role'] = 'The Webex role: speaker or coordinator.';
$string['task_reconcilewebinarroles'] = 'Reconcile Webex webinar roles with course assignments';
$string['webinarrolecohost'] = 'Coordinator (cohost)';
$string['webinarroleduplicateemail'] = '{$a} Faddy accounts share this email address: Webex receives one invitation.';
$string['webinarrolemap'] = 'Webinar roles from course assignments';
$string['webinarrolemap_desc'] = 'One line per course role, as shortname=panelist or shortname=cohost. Panelists can speak and share; cohosts also run the webinar. Leave empty to stop managing webinar roles. Only active users with a valid email are invited, without Webex emails. Nothing changes after the webinar starts.';
$string['webinarrolepanelist'] = 'Speaker (panelist)';
$string['webinarroles'] = 'Webex speakers and coordinators';
$string['webinarrolesfrozen'] = 'The webinar has started: roles are no longer updated from Faddy.';
$string['webinarrolesnone'] = 'No course assignment gives a Webex role yet.';
$string['webinarrolestate'] = 'Status';
$string['webinarrolestatus_cohost_downgraded'] = 'Webex did not accept the coordinator role. Check that this account can host on the Webex site.';
$string['webinarrolestatus_error'] = 'Not updated, will retry';
$string['webinarrolestatus_synced'] = 'Up to date';
$string['webinarroleupdated'] = 'Last update';
