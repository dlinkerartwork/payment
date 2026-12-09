<?php

namespace App\Support;

/**
 * Validates offline, sanitized RouterOS response samples. Does not contact
 * MikroTik, query the application database, or print customer identifiers.
 */
class RouterResponseAudit
{
    private const REQUIRED = [
        'ftth' => ['.id', 'comment', 'disabled'],
        'pppoe' => ['.id', 'comment', 'profile'],
        'binding' => ['.id', 'comment', 'disabled'],
        'userman' => ['username', 'disabled'],
    ];

    public static function audit($document)
    {
        $result = [];
        foreach (self::REQUIRED as $service => $fields) {
            $rows = is_array($document) && array_key_exists($service, $document)
                ? $document[$service] : null;
            $issues = [];
            $total = 0;
            if (!is_array($rows) || !self::isList($rows)) {
                $issues[] = 'FORMAT_LIST_TIDAK_VALID';
            } else {
                $total = count($rows);
                if ($total === 0) {
                    $issues[] = 'SAMPEL_KOSONG';
                }
                $seen = [];
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        $issues[] = 'BARIS_TIDAK_VALID';
                        continue;
                    }
                    foreach ($fields as $field) {
                        if (!array_key_exists($field, $row)
                            || !is_scalar($row[$field])
                            || ($row[$field] !== false && trim((string) $row[$field]) === '')
                            || ($row[$field] === false && $field !== 'disabled')) {
                            $issues[] = 'FIELD_' . self::fieldLabel($field) . '_TIDAK_VALID';
                        }
                    }
                    $keyField = $service === 'userman' ? 'username' : '.id';
                    if (isset($row[$keyField]) && is_scalar($row[$keyField])
                        && trim((string) $row[$keyField]) !== '') {
                        $key = (string) $row[$keyField];
                        if (isset($seen[$key])) {
                            $issues[] = 'IDENTITAS_ROUTER_GANDA';
                        }
                        $seen[$key] = true;
                    }
                    if (in_array('disabled', $fields, true)
                        && isset($row['disabled'])
                        && !in_array(is_bool($row['disabled'])
                            ? ($row['disabled'] ? 'true' : 'false')
                            : strtolower((string) $row['disabled']),
                            ['yes', 'no', 'true', 'false'], true)) {
                        $issues[] = 'DISABLED_TIDAK_DIKENAL';
                    }
                }
            }
            $issues = array_values(array_unique($issues));
            sort($issues);
            $result[$service] = [
                'count' => $total,
                'ok' => !$issues,
                'issues' => $issues,
            ];
        }
        return $result;
    }

    private static function fieldLabel($field)
    {
        return $field === '.id' ? 'ROUTER_ID' : strtoupper($field);
    }

    private static function isList(array $rows)
    {
        return array_keys($rows) === range(0, count($rows) - 1) || !$rows;
    }
}
