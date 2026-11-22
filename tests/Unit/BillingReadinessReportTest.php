<?php

namespace Tests\Unit;

use App\Support\BillingReadinessReport;
use PHPUnit\Framework\TestCase;

class BillingReadinessReportTest extends TestCase
{
    private function clean()
    {
        return [
            'billing' => [
                'period' => '2026-12', 'candidates' => 3, 'uncertain' => 0,
                'invalid' => 0, 'missing_router_data' => 0, 'shared_cust_id' => 0,
            ],
            'router_structure' => [
                'ftth' => ['ok' => true, 'count' => 1],
                'pppoe' => ['ok' => true, 'count' => 1],
                'binding' => ['ok' => true, 'count' => 1],
                'userman' => ['ok' => true, 'count' => 1],
            ],
            'router_identity' => [
                'ftth' => ['valid' => true, 'targets' => 1, 'counts' => ['ok' => 1]],
                'pppoe' => ['valid' => true, 'targets' => 1, 'counts' => ['ok' => 1]],
                'binding' => ['valid' => true, 'targets' => 1, 'counts' => ['ok' => 1]],
                'cross_service' => [
                    'valid' => true, 'counts' => ['id_lintas_layanan' => 0],
                ],
            ],
        ];
    }

    public function testCleanSyntheticAuditStillCannotAuthorizeRouterWrites()
    {
        $result = BillingReadinessReport::evaluate($this->clean());
        $this->assertSame('BLOCKED', $result['status']);
        $this->assertFalse($result['apply_allowed']);
        $this->assertContains('BELUM_VERIFIKASI_ROUTER_NYATA', $result['issues']);
        $this->assertContains('APPLY_TETAP_DIKUNCI', $result['issues']);
    }

    public function testMissingEvidenceAndInvalidDatesProduceExplicitBlockers()
    {
        $result = BillingReadinessReport::evaluate(['billing' => ['period' => 'bad']]);
        $this->assertFalse($result['apply_allowed']);
        $this->assertContains('PERIODE_TIDAK_VALID', $result['issues']);
        $this->assertContains('STRUKTUR_FTTH_BELUM_VALID', $result['issues']);
        $this->assertContains('IDENTITAS_LINTAS_LAYANAN_PERLU_REVIEW', $result['issues']);
    }

    public function testUncertainReceiptsAndAmbiguousRouterTargetsStayBlocked()
    {
        $sample = $this->clean();
        $sample['billing']['uncertain'] = 3;
        $sample['billing']['shared_cust_id'] = 1;
        $sample['router_identity']['ftth']['valid'] = false;
        $sample['router_identity']['cross_service']['counts']['id_lintas_layanan'] = 1;
        $result = BillingReadinessReport::evaluate($sample);
        $this->assertContains('HISTORIS_KAS_BELUM_PASTI', $result['issues']);
        $this->assertContains('TARGET_BILLING_PERLU_REVIEW', $result['issues']);
        $this->assertContains('IDENTITAS_FTTH_BELUM_VALID', $result['issues']);
        $this->assertContains('IDENTITAS_LINTAS_LAYANAN_PERLU_REVIEW', $result['issues']);
        $this->assertFalse($result['apply_allowed']);
    }

    public function testInvalidInputsNeverPermitApply()
    {
        foreach ([null, false, [], 'ready', 0] as $value) {
            $result = BillingReadinessReport::evaluate($value);
            $this->assertSame('BLOCKED', $result['status']);
            $this->assertFalse($result['apply_allowed']);
        }
    }
}
