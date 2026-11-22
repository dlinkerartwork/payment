<?php

namespace App\Support;

/**
 * A router write is never allowed to update local subscription status unless
 * the caller reports an acknowledged operation. No router/DB access here:
 * callbacks allow a safe isolated test with fake transports.
 *
 * Acknowledged != independently verified router state. Cron --apply remains
 * separately blocked until real router verification is complete.
 */
class RouterStatusCommitter
{
    public static function commit(callable $routerWrite, callable $saveStatus, callable $readBack = null)
    {
        // A network/RouterOS exception propagates without any DB write.
        if ($routerWrite() !== true) {
            return false;
        }

        if ($readBack !== null && $readBack() !== true) {
            return false;
        }

        // A persistence callback may explicitly reject the commit. Legacy
        // void callbacks are accepted for existing isolated callers.
        if ($saveStatus() === false) {
            return false;
        }
        return true;
    }

    /**
     * RouterOS Client::query(...)->read() may return [] for an acknowledged
     * set operation. Reject error/trap replies, false, and null; never treat
     * a missing response as proof of success.
     */
    public static function routerOsAcknowledged($reply)
    {
        if ($reply === false || $reply === null) {
            return false;
        }
        if (is_array($reply)) {
            if (array_key_exists('!trap', $reply) || array_key_exists('!fatal', $reply)
                || array_key_exists('trap', $reply) || array_key_exists('error', $reply)
                || array_key_exists('message', $reply)) {
                return false;
            }
            foreach ($reply as $item) {
                if (is_array($item) && (
                    isset($item['!trap']) || isset($item['!fatal'])
                    || isset($item['trap']) || isset($item['error'])
                    || isset($item['message'])
                )) {
                    return false;
                }
            }
            return true;
        }

        return $reply === true;
    }
    /**
     * Verify the current state of exactly one router entry by its RouterOS ID.
     * Fail closed on missing, duplicate, malformed or nonmatching state.
     */
    public static function entryHasValue($entries, $entryId, $field, $expected)
    {
        if (!is_array($entries) || trim((string) $entryId) === '') {
            return false;
        }
        $matched = 0;
        foreach ($entries as $entry) {
            if (!is_array($entry) || !isset($entry['.id'])
                || (string) $entry['.id'] !== (string) $entryId) {
                continue;
            }
            $matched++;
            if ($matched > 1 || !array_key_exists($field, $entry)) {
                return false;
            }
            $actual = strtolower(trim((string) $entry[$field]));
            $wanted = strtolower(trim((string) $expected));
            if ($actual !== $wanted) {
                // RouterOS boolean values can appear as true/false or yes/no.
                $enabled = ['true' => 'yes', 'false' => 'no'];
                if (($enabled[$actual] ?? $actual) !== ($enabled[$wanted] ?? $wanted)) {
                    return false;
                }
            }
        }
        return $matched === 1;
    }

    /**
     * User Manager writes use username rather than RouterOS .id. Accept only
     * one exact username and a matching disabled field on read-back.
     */
    public static function usernameHasDisabled($entries, $username, $expected)
    {
        if (!is_array($entries) || trim((string) $username) === '') {
            return false;
        }
        $matched = 0;
        foreach ($entries as $entry) {
            if (!is_array($entry) || !isset($entry['username'])
                || (string) $entry['username'] !== (string) $username) {
                continue;
            }
            $matched++;
            if ($matched > 1 || !array_key_exists('disabled', $entry)) {
                return false;
            }
            $actual = strtolower(trim((string) $entry['disabled']));
            $wanted = strtolower(trim((string) $expected));
            $normalized = ['true' => 'yes', 'false' => 'no'];
            if (($normalized[$actual] ?? $actual) !== ($normalized[$wanted] ?? $wanted)) {
                return false;
            }
        }
        return $matched === 1;
    }

}
