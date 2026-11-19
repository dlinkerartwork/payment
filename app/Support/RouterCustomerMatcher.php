<?php

namespace App\Support;

/**
 * Prevents matching customer ID 00499 inside 100499 or 004990.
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
            '/(?<![0-9])' . preg_quote($id, '/') . '(?![0-9])/',
            (string) $comment
        ) === 1;
    }
}
