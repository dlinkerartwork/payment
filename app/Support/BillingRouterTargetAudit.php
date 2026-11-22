<?php

namespace App\Support;

/**
 * Compares two LOCAL manifests without querying a database or router.
 * Values stay private; the returned report contains counts only.
 *
 * The manifests must be independently prepared and verified by an operator.
 * A match cannot prove which actual router entry will be modified.
 */
class BillingRouterTargetAudit
{
    private const SERVICES = ['ftth', 'pppoe', 'binding', 'userman'];

    public static function audit($document)
    {
        $result = [];
        $billing = is_array($document) && isset($document['billing_targets'])
            ? $document['billing_targets'] : null;
        $router = is_array($document) && isset($document['router_targets'])
            ? $document['router_targets'] : null;
        $totalBilling = 0;
        $allValid = true;

        foreach (self::SERVICES as $service) {
            $left = is_array($billing) && array_key_exists($service, $billing)
                ? $billing[$service] : null;
            $right = is_array($router) && array_key_exists($service, $router)
                ? $router[$service] : null;
            $counts = [
                'billing' => 0, 'router' => 0, 'missing' => 0,
                'extra' => 0, 'duplicate_billing' => 0,
                'duplicate_router' => 0, 'invalid' => 0,
            ];

            if (!self::isList($left) || !self::isList($right)) {
                $result[$service] = ['valid' => false, 'counts' => $counts,
                    'error' => 'DAFTAR_TIDAK_LENGKAP'];
                $allValid = false;
                continue;
            }

            $counts['billing'] = count($left);
            $counts['router'] = count($right);
            $totalBilling += count($left);
            $leftCount = [];
            $rightCount = [];

            foreach ([['values' => $left, 'counts' => &$leftCount],
                      ['values' => $right, 'counts' => &$rightCount]] as $group) {
                foreach ($group['values'] as $value) {
                    // Cust IDs are numeric strings with leading zeros;
                    // username values are exact, case-sensitive strings.
                    $valid = is_string($value)
                        && ($service === 'userman'
                            ? trim($value) !== '' && strlen($value) <= 128
                            : preg_match('/^[0-9]+$/D', $value) === 1);
                    if (!$valid) {
                        $counts['invalid']++;
                        continue;
                    }
                    $key = 'id:' . $value;
                    $group['counts'][$key] = ($group['counts'][$key] ?? 0) + 1;
                }
            }

            foreach ($leftCount as $key => $count) {
                if ($count > 1) {
                    $counts['duplicate_billing'] += $count;
                }
                if (!isset($rightCount[$key])) {
                    $counts['missing']++;
                }
            }
            foreach ($rightCount as $key => $count) {
                if ($count > 1) {
                    $counts['duplicate_router'] += $count;
                }
                if (!isset($leftCount[$key])) {
                    $counts['extra']++;
                }
            }
            $valid = $counts['invalid'] === 0
                && $counts['missing'] === 0 && $counts['extra'] === 0
                && $counts['duplicate_billing'] === 0
                && $counts['duplicate_router'] === 0
                && $counts['billing'] === $counts['router'];
            $allValid = $allValid && $valid;
            $result[$service] = ['valid' => $valid, 'counts' => $counts, 'error' => null];
        }

        $result['overall'] = [
            'valid' => $allValid && $totalBilling > 0,
            'billing_total' => $totalBilling,
            'error' => $totalBilling === 0 ? 'TIDAK_ADA_KANDIDAT' : null,
        ];
        return $result;
    }

    private static function isList($list)
    {
        return is_array($list)
            && (!$list || array_keys($list) === range(0, count($list) - 1));
    }
}
