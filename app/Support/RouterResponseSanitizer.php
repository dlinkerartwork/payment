<?php

namespace App\Support;

/**
 * Redacts RouterOS samples for safe structural sharing.
 *
 * Intentionally discards all non-allowlisted properties, including IP/MAC,
 * credentials and personal details. Synthetic comments do NOT preserve the
 * original comment syntax, so original identity matching must be validated
 * locally and separately.
 */
class RouterResponseSanitizer
{
    private const FIELDS = [
        'ftth' => ['.id', 'comment', 'disabled'],
        'pppoe' => ['.id', 'comment', 'profile'],
        'binding' => ['.id', 'comment', 'disabled'],
        'userman' => ['username', 'disabled'],
    ];

    public static function sanitize($document)
    {
        $result = [];
        foreach (self::FIELDS as $service => $fields) {
            $rows = is_array($document) && isset($document[$service])
                && is_array($document[$service]) ? $document[$service] : null;
            if ($rows === null) {
                // Missing categories remain missing so the audit can detect them.
                continue;
            }
            $result[$service] = [];
            $ids = [];
            $users = [];
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    $result[$service][] = null; // preserve invalid row shape
                    continue;
                }
                $clean = [];
                foreach ($fields as $field) {
                    if (!array_key_exists($field, $row)) {
                        continue;
                    }
                    $value = $row[$field];
                    if ($field === '.id' || $field === 'username') {
                        if (is_scalar($value) && trim((string) $value) !== '') {
                            $key = (string) $value;
                            $map = &$ids;
                            if ($field === 'username') {
                                $map = &$users;
                            }
                            if (!array_key_exists($key, $map)) {
                                $map[$key] = $field === '.id'
                                    ? '*S' . (count($map) + 1)
                                    : 'SAMPLE-USER-' . (count($map) + 1);
                            }
                            $clean[$field] = $map[$key];
                            unset($map);
                        } else {
                            $clean[$field] = null;
                        }
                    } elseif ($field === 'comment') {
                        $clean[$field] = is_string($value) && trim($value) !== ''
                            ? '00001 SYNTHETIC CUSTOMER' : '';
                    } elseif ($field === 'profile') {
                        $clean[$field] = is_string($value) && trim($value) !== ''
                            ? (strtolower(trim($value)) === 'isolir'
                                ? 'isolir' : 'SAMPLE_PROFILE')
                            : '';
                    } else {
                        // disabled must retain the same primitive representation
                        // because the audit verifies boolean and yes/no syntax.
                        $clean[$field] = in_array($value, [true, false, 'yes', 'no', 'true', 'false'], true)
                            ? $value : 'INVALID_DISABLED_VALUE';
                    }
                }
                $result[$service][] = $clean;
            }
        }
        return $result;
    }
}
