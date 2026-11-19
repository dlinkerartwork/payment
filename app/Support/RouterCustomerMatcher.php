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
}
