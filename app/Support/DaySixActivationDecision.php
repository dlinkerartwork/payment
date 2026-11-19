<?php

namespace App\Support;

/**
 * Pure day-six decision. Does not read the database or contact a router.
 *
 * Current-month cash received on days 1-5 qualifies even if partial.
 * Earlier prepaid allocations qualify only when the current-month bill
 * was already fully covered before day 1.
 */
class DaySixActivationDecision
{
    public static function shouldActivate($status, $customerName, $charge, $receivedFirstFive, $prepaidBeforeMonth)
    {
        if ((int) $status === 1 || strtoupper(trim((string) $customerName)) === 'NON AKTIF') {
            return false;
        }
        if ((int) $charge <= 0) {
            return false;
        }
        return (int) $receivedFirstFive > 0 || (int) $prepaidBeforeMonth >= (int) $charge;
    }
}
