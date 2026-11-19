<?php

namespace Tests\Unit;

use App\Support\DaySixActivationDecision;
use PHPUnit\Framework\TestCase;

class DaySixActivationDecisionTest extends TestCase
{
    public function testPartialCashPaidOnDaysOneThroughFiveQualifies()
    {
        $this->assertTrue(DaySixActivationDecision::shouldActivate(0, 'PELANGGAN', 111000, 4000, 0));
    }

    public function testFullyPrepaidPreviousMonthQualifies()
    {
        $this->assertTrue(DaySixActivationDecision::shouldActivate(0, 'PELANGGAN', 111000, 0, 111000));
    }

    public function testPartialPrepaymentWithoutNewCashDoesNotQualify()
    {
        $this->assertFalse(DaySixActivationDecision::shouldActivate(0, 'PELANGGAN', 111000, 0, 50000));
    }

    public function testNoCashDoesNotQualify()
    {
        $this->assertFalse(DaySixActivationDecision::shouldActivate(0, 'PELANGGAN', 111000, 0, 0));
    }

    public function testAlreadyActiveIsNotTouched()
    {
        $this->assertFalse(DaySixActivationDecision::shouldActivate(1, 'PELANGGAN', 111000, 4000, 0));
    }

    public function testNonAktifCustomerIsAlwaysExcluded()
    {
        $this->assertFalse(DaySixActivationDecision::shouldActivate(0, ' non aktif ', 111000, 111000, 0));
    }

    public function testInvalidTariffCannotQualify()
    {
        $this->assertFalse(DaySixActivationDecision::shouldActivate(0, 'PELANGGAN', 0, 4000, 0));
    }
}
