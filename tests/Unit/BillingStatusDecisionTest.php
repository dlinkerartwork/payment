<?php

namespace Tests\Unit;

use App\Support\BillingStatusDecision;
use PHPUnit\Framework\TestCase;

class BillingStatusDecisionTest extends TestCase
{
    public function testPaidSubscriptionRemainsOnline()
    {
        $this->assertSame('paid', BillingStatusDecision::forDay16(111000, 111000));
        $this->assertFalse(BillingStatusDecision::shouldDisable(1, 'PELANGGAN', 111000, 111000));
        $this->assertFalse(BillingStatusDecision::shouldDisable(1, 'PELANGGAN', 111000, 222000));
    }

    public function testPartialPaymentBecomesIsolationCandidate()
    {
        $this->assertSame('partial', BillingStatusDecision::forDay16(111000, 4000));
        $this->assertTrue(BillingStatusDecision::shouldDisable(1, 'PELANGGAN', 111000, 4000));
    }

    public function testZeroPaymentBecomesIsolationCandidate()
    {
        $this->assertSame('unpaid', BillingStatusDecision::forDay16(111000, 0));
        $this->assertTrue(BillingStatusDecision::shouldDisable(1, 'PELANGGAN', 111000, 0));
    }

    public function testSpecialNonAktifAndInactiveSubscriptionsAreProtected()
    {
        $this->assertFalse(BillingStatusDecision::shouldDisable(1, ' non aktif ', 111000, 0));
        $this->assertFalse(BillingStatusDecision::shouldDisable(0, 'PELANGGAN', 111000, 0));
    }

    public function testInvalidTariffIsNeverAnIsolationCandidate()
    {
        $this->assertSame('invalid', BillingStatusDecision::forDay16(0, 0));
        $this->assertFalse(BillingStatusDecision::shouldDisable(1, 'PELANGGAN', 0, 0));
    }

    public function testInstallmentsAreSummedByCallerBeforeDecision()
    {
        $this->assertSame('paid', BillingStatusDecision::forDay16(111000, 50000 + 61000));
    }
}
