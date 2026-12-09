<?php

namespace App\Support;

/**
 * Process verified subscriptions independently. Preflight all IDs before
 * invoking any router callback so duplicates cannot cause multiple writes.
 */
class RouterBatchRunner
{
    public static function run($targets, callable $attempt)
    {
        $report = ['success' => [], 'failed' => []];
        $rows = [];
        $counts = [];

        foreach ($targets as $position => $target) {
            $raw = is_object($target) && isset($target->langganan_id)
                ? $target->langganan_id : null;
            $valid = (is_int($raw) || is_string($raw))
                && preg_match('/^[1-9][0-9]*$/D', (string) $raw) === 1
                && (string) (int) $raw === (string) $raw;
            if (!$valid) {
                $report['failed']['invalid_' . count($rows)] = 'INVALID_SUBSCRIPTION_ID';
                $rows[] = ['id' => null, 'target' => $target];
                continue;
            }

            $id = (int) $raw;
            $counts[$id] = ($counts[$id] ?? 0) + 1;
            $rows[] = ['id' => $id, 'target' => $target];
        }

        foreach ($rows as $row) {
            $id = $row['id'];
            if ($id === null) {
                continue;
            }
            if ($counts[$id] > 1) {
                $report['failed'][$id] = 'DUPLICATE_SUBSCRIPTION_ID';
                continue;
            }
            try {
                if ($attempt($row['target']) === true) {
                    $report['success'][] = $id;
                } else {
                    $report['failed'][$id] = 'NO_CONFIRMED_CHANGE';
                }
            } catch (\Throwable $e) {
                // Never log raw exceptions with possible router credentials.
                $report['failed'][$id] = 'ROUTER_EXCEPTION';
            }
        }

        return $report;
    }
}
