<?php

namespace Tests\Unit;

use App\Support\RouterCommentIdentityAudit;
use PHPUnit\Framework\TestCase;

class RouterCommentIdentityAuditTest extends TestCase
{
    private function fixture()
    {
        return [
            'ftth' => [['.id' => '*A', 'comment' => '00499 SAMPLE']],
            'pppoe' => [['.id' => '*B', 'comment' => '00500 PPP']],
            'binding' => [['.id' => '*C', 'comment' => '00600 BIND']],
            'targets' => [
                'ftth' => ['00499'], 'pppoe' => ['00500'], 'binding' => ['00600'],
            ],
        ];
    }

    public function testExactUniqueTokensPass()
    {
        $report = RouterCommentIdentityAudit::audit($this->fixture());
        foreach (['ftth', 'pppoe', 'binding'] as $service) {
            $this->assertTrue($report[$service]['valid']);
            $this->assertSame(1, $report[$service]['counts']['ok']);
        }
        $this->assertTrue($report['cross_service']['valid']);
    }

    public function testSimilarNumericIdsAreNotConfused()
    {
        $data = $this->fixture();
        $data['ftth'][0]['comment'] = '100499 OTHER';
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertFalse($report['ftth']['valid']);
        $this->assertSame(1, $report['ftth']['counts']['missing']);
        $this->assertSame(0, $report['ftth']['counts']['ok']);
    }

    public function testDuplicateRouterCommentMatchesFail()
    {
        $data = $this->fixture();
        $data['ftth'][] = ['.id' => '*D', 'comment' => 'CUSTOMER:00499'];
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertSame(1, $report['ftth']['counts']['ambiguous']);
        $this->assertSame(0, $report['ftth']['counts']['ok']);
    }

    public function testMultipleTargetsCannotShareOneRouterEntry()
    {
        $data = $this->fixture();
        $data['ftth'][0]['comment'] = '00499 00500';
        $data['targets']['ftth'] = ['00499', '00500'];
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertFalse($report['ftth']['valid']);
        $this->assertSame(2, $report['ftth']['counts']['ambiguous']);
        $this->assertSame(0, $report['ftth']['counts']['ok']);
    }

    public function testDuplicateCustomerTargetsAndMissingRouterIdAreRejected()
    {
        $data = $this->fixture();
        $data['targets']['ftth'] = ['00499', '00499'];
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertSame(2, $report['ftth']['counts']['shared_target']);

        $data = $this->fixture();
        unset($data['ftth'][0]['.id']);
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertSame(1, $report['ftth']['counts']['invalid']);
    }

    public function testMissingCategoriesAndInvalidInputsFailClosed()
    {
        $data = $this->fixture();
        unset($data['pppoe']);
        $data['targets']['binding'] = ['UNSAFE-ID'];
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertFalse($report['pppoe']['valid']);
        $this->assertFalse($report['binding']['valid']);
        $this->assertSame(1, $report['binding']['counts']['invalid']);
    }

    public function testReportNeverIncludesCustomerIdsOrComments()
    {
        $data = $this->fixture();
        $data['ftth'][0]['comment'] = '00499 PRIVATE CUSTOMER DATA';
        $report = json_encode(RouterCommentIdentityAudit::audit($data));
        $this->assertStringNotContainsString('00499', $report);
        $this->assertStringNotContainsString('PRIVATE CUSTOMER DATA', $report);
        $this->assertStringNotContainsString('*A', $report);
    }
    public function testCustomerIdAppearingInTwoServicesIsFlaggedForManualReview()
    {
        $data = $this->fixture();
        $data['pppoe'][0]['comment'] = '00499 PPP';
        $data['targets']['pppoe'] = ['00499'];
        $report = RouterCommentIdentityAudit::audit($data);

        $this->assertTrue($report['ftth']['valid']);
        $this->assertTrue($report['pppoe']['valid']);
        $this->assertFalse($report['cross_service']['valid']);
        $this->assertSame(1, $report['cross_service']['counts']['id_lintas_layanan']);
        $this->assertSame(2, $report['cross_service']['counts']['target_terdampak']);
        $this->assertStringNotContainsString('00499', json_encode($report));
    }

    public function testSameRouterIdDuplicatedOnNonmatchingRowIsAmbiguous()
    {
        $data = $this->fixture();
        $data['ftth'][] = ['.id' => '*A', 'comment' => '99999 OTHER'];
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertFalse($report['ftth']['valid']);
        $this->assertSame(0, $report['ftth']['counts']['ok']);
        $this->assertSame(1, $report['ftth']['counts']['ambiguous']);
    }

    public function testCrossServiceCountsUniqueCustomerNotRepeatedRows()
    {
        $data = $this->fixture();
        $data['targets']['ftth'] = ['00499', '00499'];
        $data['pppoe'][0]['comment'] = '00499';
        $data['targets']['pppoe'] = ['00499'];
        $data['binding'][0]['comment'] = '00499';
        $data['targets']['binding'] = ['00499'];
        $report = RouterCommentIdentityAudit::audit($data);
        $this->assertSame(1, $report['cross_service']['counts']['id_lintas_layanan']);
        $this->assertSame(3, $report['cross_service']['counts']['target_terdampak']);
        $this->assertSame(2, $report['ftth']['counts']['shared_target']);
    }

}
