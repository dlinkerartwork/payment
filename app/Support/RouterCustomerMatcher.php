<?php

namespace App\Support;

/**
 * Prevents matching customer ID 00499 inside 100499, 004990, or A00499.
 * Only full numeric tokens in router comments are accepted.
 */
class RouterCustomerMatcher
{
    public static function matches($comment, $customerId)
    {
        $id = trim((string) $customerId);
        if ($id === '' || !preg_match('/^[0-9]+$/D', $id)) {
            return false;
        }

        return preg_match(
            '/(?<![A-Za-z0-9])' . preg_quote($id, '/') . '(?![A-Za-z0-9])/',
            (string) $comment
        ) === 1;
    }
    /**
     * A write target is valid only when exactly one router entry carries
     * this full customer ID and has a usable RouterOS .id.
     * Returns NULL on zero, duplicate, or malformed matches.
     */
    public static function uniqueEntryId($entries, $customerId)
    {
        $found = null;
        $count = 0;

        foreach ($entries as $entry) {
            if (!is_array($entry) || !array_key_exists('comment', $entry)
                || !self::matches($entry['comment'], $customerId)) {
                continue;
            }

            $count++;
            if ($count > 1 || !isset($entry['.id'])
                || trim((string) $entry['.id']) === '') {
                return null;
            }
            $found = (string) $entry['.id'];
        }

        return $count === 1 ? $found : null;
    }

}
