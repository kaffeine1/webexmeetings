<?php
// This file is part of Moodle - http://moodle.org/
// Moodle is free software under the GNU GPL v3 or later.

namespace mod_webexmeetings\local;

defined('MOODLE_INTERNAL') || die();

/** Server-only diagnostics for forbidden Webex API requests. */
final class webex_diagnostics {
    /** Log a small subset of the error response, never the response itself. */
    public static function log_forbidden(string $operation, #[\SensitiveParameter] mixed $body, array $headers,
            #[\SensitiveParameter] array $sensitive): void {
        $details = self::forbidden_details($body, $headers, $sensitive);
        error_log('[mod_webexmeetings] ' . json_encode(
            ['operation' => $operation, 'http' => 403] + $details, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** @return array{message: ?string, trackingId: ?string} Safe fields for the server log. */
    public static function forbidden_details(#[\SensitiveParameter] mixed $body, array $headers,
            #[\SensitiveParameter] array $sensitive): array {
        $response = is_string($body) ? json_decode($body) : null;
        $message = $response->message ?? $response->error_description ?? null;
        $trackingid = self::tracking_id($response->trackingId ?? null, $sensitive);
        if ($trackingid === null) {
            foreach ($headers as $name => $value) {
                if (strcasecmp((string)$name, 'trackingId') === 0) {
                    foreach (array_reverse((array)$value) as $candidate) {
                        $trackingid = self::tracking_id($candidate, $sensitive);
                        if ($trackingid !== null) {
                            break;
                        }
                    }
                    break;
                }
            }
        }

        if (is_string($message)) {
            foreach ($sensitive as $value) {
                if (is_string($value) && $value !== '') {
                    $message = str_replace($value, '[redacted]', $message);
                }
            }
            $message = preg_replace([
                '~https?://[^\s<>"\x27]+~i',
                '~[\w.+-]+@[\w.-]+\.[a-z]{2,}~i',
                '~\bbearer\s+[^\s<>"\x27,;]+~i',
                '~\b(?:access[_-]?token|refresh[_-]?token|client[_-]?secret|password|integrationJoinToken)'
                    . '\s*[:=]\s*(?:"[^"]*"|\x27[^\x27]*\x27|[^\s,;]+)~i',
            ], '[redacted]', $message);
            $message = substr(trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', $message)), 0, 500);
        }
        return ['message' => is_string($message) && $message !== '' ? $message : null, 'trackingId' => $trackingid];
    }

    /** Accept correlation IDs only, not arbitrary header content. */
    private static function tracking_id(mixed $value, #[\SensitiveParameter] array $sensitive): ?string {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        return preg_match('/\A[A-Za-z0-9_.:-]{1,160}\z/', $value) && !in_array($value, $sensitive, true) ? $value : null;
    }
}
