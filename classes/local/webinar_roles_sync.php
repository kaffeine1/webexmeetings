<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

use mod_webexmeetings\external\webex_api;

defined('MOODLE_INTERNAL') || die();

/**
 * Keeps the Webex panelists and cohosts of one webinar in line with the course assignments.
 *
 * Only invitations recorded in webexmeetings_invitees are changed or removed; invitations added
 * in Webex by hand stay untouched unless their email belongs to a mapped assignment, in which
 * case they are taken over. Nothing is sent once the webinar has started.
 */
final class webinar_roles_sync {
    public const STATUS_SYNCED = 'synced';
    public const STATUS_COHOST_DOWNGRADED = 'cohost_downgraded';
    public const STATUS_ERROR = 'error';

    private ?\stdClass $cm = null;

    public function __construct(private webex_api $api) {
    }

    /** Queue one refresh of the course's future webinars, merging duplicates. */
    public static function queue_for_course(int $courseid): void {
        $task = new \mod_webexmeetings\task\sync_webinar_roles();
        $task->set_custom_data(['courseid' => $courseid]);
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Bring one activity in line with the course assignments.
     *
     * @param \stdClass $meeting webexmeetings record.
     * @param int|null $now Current time, for tests.
     * @return array{created:int,updated:int,removed:int,errors:int,skipped:?string}
     */
    public function sync(\stdClass $meeting, ?int $now = null): array {
        $result = ['created' => 0, 'updated' => 0, 'removed' => 0, 'errors' => 0, 'skipped' => null];
        if (($meeting->scheduled_type ?? '') !== meeting_type::WEBINAR) {
            $result['skipped'] = 'notwebinar';
            return $result;
        }
        if (empty($meeting->meeting_id)) {
            $result['skipped'] = 'nomeeting';
            return $result;
        }
        if (($now ?? time()) >= (int)$meeting->start_time) {
            // Spec GSE 5.2: once the session has started, roles do not change from Faddy.
            $result['skipped'] = 'started';
            return $result;
        }
        $lock = \core\lock\lock_config::get_lock_factory('mod_webexmeetings_invitees')
            ->get_lock('meeting' . $meeting->id, 10);
        if (!$lock) {
            $result['skipped'] = 'locked';
            return $result;
        }
        try {
            $this->cm = get_coursemodule_from_instance('webexmeetings', $meeting->id, $meeting->course, false, IGNORE_MISSING)
                ?: null;
            $this->apply($meeting, $result);
        } finally {
            $lock->release();
        }
        return $result;
    }

    private function apply(\stdClass $meeting, array &$result): void {
        global $DB;
        $desired = webinar_roles::desired_for_course((int)$meeting->course);
        $managed = [];
        foreach ($DB->get_records('webexmeetings_invitees', ['meetingid' => $meeting->id]) as $row) {
            $managed[$row->email] = $row;
        }
        $remote = null;

        foreach ($desired as $email => $want) {
            $row = $managed[$email] ?? null;
            $message = count($want->userids) > 1
                ? get_string('webinarroleduplicateemail', 'mod_webexmeetings', count($want->userids)) : null;
            // Errors and downgraded coordinators are retried on every run: the Webex account may have been fixed.
            if ($row && !empty($row->inviteeid) && $row->role === $want->role && $row->status === self::STATUS_SYNCED
                    && (int)$row->userid === $want->userid && $row->message === $message) {
                continue;
            }
            try {
                $inviteeid = $row->inviteeid ?? null;
                if (empty($inviteeid)) {
                    $remote = $remote ?? $this->remote_ids_by_email($meeting->meeting_id);
                    $inviteeid = $remote[$email] ?? null;
                }
                if ($inviteeid) {
                    $invitee = $this->api->update_invitee($inviteeid, $email, $want->name, $want->role);
                    $action = 'updated';
                } else {
                    $invitee = $this->api->create_invitee($meeting->meeting_id, $email, $want->name, $want->role);
                    $action = 'created';
                }
                $status = ($want->role === webinar_roles::COHOST && empty($invitee->coHost))
                    ? self::STATUS_COHOST_DOWNGRADED : self::STATUS_SYNCED;
                $this->save($meeting, $row, $want, $invitee->id, $status, $message);
                $result[$action]++;
                $this->log($meeting, $want->userid, $action, $want->role, $status);
            } catch (\Throwable $e) {
                $this->save($meeting, $row, $want, $row->inviteeid ?? null, self::STATUS_ERROR, self::error_text($e));
                $result['errors']++;
                $this->log($meeting, $want->userid, 'error', $want->role, self::STATUS_ERROR);
            }
        }

        foreach ($managed as $email => $row) {
            if (isset($desired[$email])) {
                continue;
            }
            try {
                if (!empty($row->inviteeid)) {
                    $this->api->delete_invitee($row->inviteeid);
                }
                $DB->delete_records('webexmeetings_invitees', ['id' => $row->id]);
                $result['removed']++;
                $this->log($meeting, (int)$row->userid, 'removed', $row->role, null);
            } catch (\Throwable $e) {
                $DB->update_record('webexmeetings_invitees', (object)[
                    'id' => $row->id, 'status' => self::STATUS_ERROR, 'message' => self::error_text($e),
                    'timemodified' => time(),
                ]);
                $result['errors']++;
                $this->log($meeting, (int)$row->userid, 'error', $row->role, self::STATUS_ERROR);
            }
        }
    }

    /** @return array<string, string> Lower-case email => Webex invitee id. */
    private function remote_ids_by_email(string $meetingid): array {
        $ids = [];
        foreach ($this->api->list_invitees($meetingid) as $invitee) {
            if (!empty($invitee->email) && !empty($invitee->id)) {
                $ids[\core_text::strtolower(trim($invitee->email))] = (string)$invitee->id;
            }
        }
        return $ids;
    }

    private function save(\stdClass $meeting, ?\stdClass $row, \stdClass $want, ?string $inviteeid, string $status,
            ?string $message): void {
        global $DB;
        $record = (object)[
            'meetingid' => $meeting->id,
            'userid' => $want->userid,
            'email' => $want->email,
            'role' => $want->role,
            'inviteeid' => $inviteeid,
            'status' => $status,
            'message' => $message,
            'timemodified' => time(),
        ];
        if ($row) {
            $record->id = $row->id;
            $DB->update_record('webexmeetings_invitees', $record);
        } else {
            $DB->insert_record('webexmeetings_invitees', $record);
        }
    }

    private function log(\stdClass $meeting, int $userid, string $action, string $role, ?string $status): void {
        if (!$this->cm) {
            return;
        }
        \mod_webexmeetings\event\webinar_role_synced::create([
            'objectid' => $meeting->id,
            'context' => \context_module::instance($this->cm->id),
            'relateduserid' => $userid,
            'other' => ['action' => $action, 'role' => $role, 'status' => $status],
        ])->trigger();
    }

    private static function error_text(\Throwable $e): string {
        return \core_text::substr(trim($e->getMessage()) ?: get_class($e), 0, 1000);
    }
}
