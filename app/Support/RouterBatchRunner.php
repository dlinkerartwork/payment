<?php

namespace App\Support;

/**
 * Process subscriptions separately so one router failure does not silently
 * prevent unrelated customers from being checked. Does not access routers.
 */
class RouterBatchRunner
{
    public static function run($targets, callable $attempt)
    {
        $report = ['success' => [], 'failed' => []];

        foreach ($targets as $target) {
            $id = (int) $target->langganan_id;
            try {
                // Only an explicit verified boolean is confirmation.
                $result = $attempt($target);
                if ($result !== true) {
                    $report['failed'][$id] = 'NO_CONFIRMED_CHANGE';
                } else {
                    $report['success'][] = $id;
                }
            } catch (\Throwable $e) {
                // Do not leak credentials, hostnames or router details.
                $report['failed'][$id] = 'ROUTER_EXCEPTION';
            }
        }

        return $report;
    }
}
