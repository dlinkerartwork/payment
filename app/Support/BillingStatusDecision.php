<?php

namespace App\Support;

/**
 * Pure billing decision logic. No database access or router side effects.
 */
class BillingStatusDecision
{
    public static function forDay16($charge, $received)
    {
        if ($charge <= 0) {
            return 'invalid';
        }
        if ($received >= $charge) {
            return 'paid';
        }
        return $received > 0 ? 'partial' : 'unpaid';
    }

    public static function shouldDisable($status, $customerName, $charge, $received, $serviceName = '', $isolir = null)
    {
        if (strtoupper(trim((string) $customerName)) === 'NON AKTIF') {
            return false;
        }

        $isFtth = stripos((string) $serviceName, 'FTTH') !== false;
        // FTTH status remains 0; isolir=0/null means active, isolir=1 isolated.
        $isActive = $isFtth ? (int) $isolir !== 1 : (int) $status === 1;
        if (!$isActive) {
            return false;
        }

        return in_array(self::forDay16($charge, $received), ['partial', 'unpaid'], true);
    }
}
