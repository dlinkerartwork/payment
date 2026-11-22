<?php

namespace App\Support;

/**
 * Offline-only router comment audit. All raw customer IDs/comments remain in
 * memory. No DB, network, mutations or customer-level console output.
 */
class RouterCommentIdentityAudit
{
    private const SERVICES = ['ftth', 'pppoe', 'binding'];

    public static function audit($document)
    {
        $result = [];
        foreach (self::SERVICES as $service) {
            $rows = isset($document[$service]) ? $document[$service] : null;
            $targets = isset($document['targets'][$service])
                ? $document['targets'][$service] : null;
            $counts = [
                'ok' => 0, 'missing' => 0, 'ambiguous' => 0,
                'invalid' => 0, 'shared_target' => 0,
            ];
            $validList = is_array($rows) && self::isList($rows)
                && is_array($targets) && self::isList($targets);
            if (!$validList || !$rows || !$targets) {
                $result[$service] = [
                    'valid' => false,
                    'targets' => is_array($targets) && self::isList($targets) ? count($targets) : 0,
                    'counts' => $counts,
                    'error' => 'INPUT_TIDAK_LENGKAP',
                ];
                continue;
            }

            $seenTargets = [];
            foreach ($targets as $target) {
                if (!is_string($target) || !preg_match('/^[0-9]+$/D', $target)) {
                    $counts['invalid']++;
                    continue;
                }
                if (isset($seenTargets[$target])) {
                    $seenTargets[$target]++;
                } else {
                    $seenTargets[$target] = 1;
                }
            }

            $entriesUsed = [];
            foreach ($targets as $target) {
                if (!is_string($target) || !preg_match('/^[0-9]+$/D', $target)) {
                    continue;
                }
                if ($seenTargets[$target] > 1) {
                    $counts['shared_target']++;
                    continue;
                }

                $matches = [];
                foreach ($rows as $row) {
                    if (!is_array($row) || !isset($row['comment'])
                        || !is_string($row['comment'])) {
                        continue;
                    }
                    if (RouterCustomerMatcher::matches($row['comment'], $target)) {
                        $matches[] = $row;
                    }
                }

                if (!$matches) {
                    $counts['missing']++;
                    continue;
                }
                if (count($matches) !== 1) {
                    $counts['ambiguous']++;
                    continue;
                }
                $row = $matches[0];
                if (!isset($row['.id']) || !is_string($row['.id'])
                    || trim($row['.id']) === '') {
                    $counts['invalid']++;
                    continue;
                }
                $key = $row['.id'];
                // Multiple target IDs resolving to one router row are unsafe.
                if (!isset($entriesUsed[$key])) {
                    $entriesUsed[$key] = [];
                }
                $entriesUsed[$key][] = $target;
                $counts['ok']++;
            }

            // A duplicate RouterOS .id in the same service list makes the
            // observed router snapshot untrustworthy, even if only one row
            // contains the target ID in its comment.
            $allRouterIds = [];
            foreach ($rows as $row) {
                if (is_array($row) && isset($row['.id']) && is_string($row['.id'])
                    && trim($row['.id']) !== '') {
                    $allRouterIds[$row['.id']] = ($allRouterIds[$row['.id']] ?? 0) + 1;
                }
            }
            foreach ($entriesUsed as $entryId => $targetIds) {
                if (($allRouterIds[$entryId] ?? 0) > 1) {
                    $counts['ok'] -= count($targetIds);
                    $counts['ambiguous'] += count($targetIds);
                    unset($entriesUsed[$entryId]);
                }
            }

            foreach ($entriesUsed as $targetIds) {
                if (count($targetIds) > 1) {
                    // Count all targets that were incorrectly treated as OK.
                    $counts['ok'] -= count($targetIds);
                    $counts['ambiguous'] += count($targetIds);
                }
            }

            $result[$service] = [
                'valid' => array_sum(array_values($counts)) === count($targets)
                    && $counts['ok'] === count($targets),
                'targets' => count($targets),
                'counts' => $counts,
                'error' => null,
            ];
        }
        $crossService = self::crossServiceSummary($document);
        $result['cross_service'] = $crossService;
        return $result;
    }

    /**
     * A customer ID in several service lists needs a human review, even if
     * each service has one unique RouterOS entry. This does NOT assume that
     * separate routers share an ID namespace. All raw IDs stay in memory.
     */
    private static function crossServiceSummary($document)
    {
        $owners = [];
        $counts = [
            'id_lintas_layanan' => 0,
            'target_terdampak' => 0,
        ];
        foreach (self::SERVICES as $service) {
            $targets = isset($document['targets'][$service])
                ? $document['targets'][$service] : null;
            if (!is_array($targets) || !self::isList($targets)) {
                continue;
            }
            foreach ($targets as $target) {
                if (!is_string($target) || !preg_match('/^[0-9]+$/D', $target)) {
                    continue;
                }
                if (!isset($owners[$target])) {
                    $owners[$target] = [];
                }
                $owners[$target][$service] = true;
            }
        }
        foreach ($owners as $services) {
            if (count($services) > 1) {
                $counts['id_lintas_layanan']++;
                $counts['target_terdampak'] += count($services);
            }
        }
        return [
            'valid' => $counts['id_lintas_layanan'] === 0,
            'counts' => $counts,
        ];
    }

    private static function isList(array $value)
    {
        return !$value || array_keys($value) === range(0, count($value) - 1);
    }
}
