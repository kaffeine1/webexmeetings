<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings;

use mod_webexmeetings\local\webex_diagnostics;

/** Only the sanitised reason and correlation ID go to the server log. */
final class webex_diagnostics_test extends \basic_testcase {
    public function test_webex_error_keeps_the_reason_and_tracking_id(): void {
        $body = json_encode([
            'message' => 'The proposed cohost cannot host on this site.',
            'trackingId' => 'ROUTERGW_example-123',
            'joinLink' => 'https://example.webex.com/private',
        ]);
        $this->assertSame([
            'message' => 'The proposed cohost cannot host on this site.',
            'trackingId' => 'ROUTERGW_example-123',
        ], webex_diagnostics::forbidden_details($body, [], []));
    }

    public function test_uses_header_tracking_id_and_removes_sensitive_values(): void {
        $body = json_encode([
            'message' => "Denied for Person Name\nat person@example.test. "
                . 'Bearer sampletoken password="hidden value" https://example.webex.com/j?token=private',
            'trackingId' => 'sampletoken',
        ]);
        $this->assertSame([
            'message' => 'Denied for [redacted] at [redacted]. [redacted] [redacted] [redacted]',
            'trackingId' => 'header-trace',
        ], webex_diagnostics::forbidden_details(
            $body, ['TrackingID' => ['older-trace', 'header-trace']], ['Person Name', 'sampletoken']));
    }

    public function test_invalid_fields_and_non_json_bodies_are_not_logged(): void {
        $empty = ['message' => null, 'trackingId' => null];
        $this->assertSame($empty, webex_diagnostics::forbidden_details('<html>not an API response</html>', [], []));
        $this->assertSame($empty, webex_diagnostics::forbidden_details(
            '{"message":["unexpected"],"trackingId":"not a tracking id"}', [], []));
        $this->assertSame(['message' => str_repeat('x', 500), 'trackingId' => null],
            webex_diagnostics::forbidden_details(json_encode(['error_description' => str_repeat('x', 600)]), [], []));
    }
}
