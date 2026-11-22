<?php

namespace Tests\Unit;

use App\Support\BillingRouterTargetAudit;
use PHPUnit\Framework\TestCase;

class BillingRouterTargetAuditTest extends TestCase
{
    private function fixture()
    {
        return [
            'billing_targets' => [
                'ftth' => ['00499'], 'pppoe' => ['00500'],
                'binding' => ['00600'], 'userman' => ['DEMO-USER'],
            ],
            'router_targets' => [
                'ftth' => ['00499'], 'pppoe' => ['00500'],
                'binding' => ['00600'], 'userman' => ['DEMO-USER'],
            ],
        ];
    }

    public function testExactPerServiceMatchesPassAndDoNotExposeData()
    {
        $report = BillingRouterTargetAudit::audit($this->fixture());
        $this->assertTrue($report['overall']['valid']);
        $this->assertSame(4, $report['overall']['billing_total']);
        foreach (['ftth', 'pppoe', 'binding', 'userman'] as $service) {
            $this->assertTrue($report[$service]['valid']);
        }
        $this->assertStringNotContainsString('00499', json_encode($report));
        $this->assertStringNotContainsString('DEMO-USER', json_encode($report));
    }

    public function testDifferentLeadingZeroIdIsMissingAndExtra()
    {
        $data = $this->fixture();
        $data['router_targets']['ftth'] = ['499'];
        $report = BillingRouterTargetAudit::audit($data);
        $this->assertFalse($report['overall']['valid']);
        $this->assertSame(1, $report['ftth']['counts']['missing']);
        $this->assertSame(1, $report['ftth']['counts']['extra']);
    }

    public function testWrongServiceCategoryDoesNotCountAsMatch()
    {
        $data = $this->fixture();
        $data['router_targets']['ftth'] = [];
        $data['router_targets']['pppoe'][] = '00499';
        $report = BillingRouterTargetAudit::audit($data);
        $this->assertSame(1, $report['ftth']['counts']['missing']);
        $this->assertSame(1, $report['pppoe']['counts']['extra']);
        $this->assertFalse($report['overall']['valid']);
    }

    public function testDuplicateCandidatesAndRouterTargetsAreRejected()
    {
        $data = $this->fixture();
        $data['billing_targets']['ftth'][] = '00499';
        $data['router_targets']['pppoe'][] = '00500';
        $report = BillingRouterTargetAudit::audit($data);
        $this->assertSame(2, $report['ftth']['counts']['duplicate_billing']);
        $this->assertSame(2, $report['pppoe']['counts']['duplicate_router']);
        $this->assertFalse($report['overall']['valid']);
    }

    public function testUserManagerUsernameMustMatchExactly()
    {
        $data = $this->fixture();
        $data['router_targets']['userman'] = ['demo-user'];
        $report = BillingRouterTargetAudit::audit($data);
        $this->assertSame(1, $report['userman']['counts']['missing']);
        $this->assertSame(1, $report['userman']['counts']['extra']);
    }

    public function testNumericIdCannotBeCoercedFromJsonNumber()
    {
        $data = $this->fixture();
        $data['router_targets']['ftth'] = [499];
        $report = BillingRouterTargetAudit::audit($data);
        $this->assertFalse($report['ftth']['valid']);
        $this->assertSame(1, $report['ftth']['counts']['invalid']);
    }

    public function testMissingGroupsAndEmptyCandidateSetFailClosed()
    {
        $data = $this->fixture();
        unset($data['router_targets']['binding']);
        $report = BillingRouterTargetAudit::audit($data);
        $this->assertSame('DAFTAR_TIDAK_LENGKAP', $report['binding']['error']);
        $this->assertFalse($report['overall']['valid']);

        $empty = [];
        foreach (['ftth', 'pppoe', 'binding', 'userman'] as $service) {
            $empty['billing_targets'][$service] = [];
            $empty['router_targets'][$service] = [];
        }
        $report = BillingRouterTargetAudit::audit($empty);
        $this->assertSame('TIDAK_ADA_KANDIDAT', $report['overall']['error']);
    }
}
