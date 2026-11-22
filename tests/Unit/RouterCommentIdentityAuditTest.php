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
        foreach ($report as $entry) {
            $this->assertTrue($entry['valid']);
            $this->assertSame(1, $entry['counts']['ok']);
        }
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
}
