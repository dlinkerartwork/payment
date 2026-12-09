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
                'period' => '2026-12', 'candidates' => 4, 'uncertain' => 0,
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
            'target_reconciliation' => [
                'ftth' => ['valid' => true, 'counts' => ['billing' => 1, 'router' => 1,
                    'missing' => 0, 'extra' => 0, 'duplicate_billing' => 0,
                    'duplicate_router' => 0, 'invalid' => 0]],
                'pppoe' => ['valid' => true, 'counts' => ['billing' => 1, 'router' => 1,
                    'missing' => 0, 'extra' => 0, 'duplicate_billing' => 0,
                    'duplicate_router' => 0, 'invalid' => 0]],
                'binding' => ['valid' => true, 'counts' => ['billing' => 1, 'router' => 1,
                    'missing' => 0, 'extra' => 0, 'duplicate_billing' => 0,
                    'duplicate_router' => 0, 'invalid' => 0]],
                'userman' => ['valid' => true, 'counts' => ['billing' => 1, 'router' => 1,
                    'missing' => 0, 'extra' => 0, 'duplicate_billing' => 0,
                    'duplicate_router' => 0, 'invalid' => 0]],
                'overall' => ['valid' => true, 'billing_total' => 4],
            ],
        ];
    }

    private function withSnapshotMetadata(array $data)
    {
        $stamp = [
            'collection_id' => 'SYNTHETIC_202612_01',
            'period' => '2026-12',
            'captured_at' => '2026-12-16T01:10:00+07:00',
        ];
        foreach (['billing', 'router_structure', 'router_identity', 'target_reconciliation'] as $section) {
            $data[$section]['snapshot'] = $stamp;
        }
        return $data;
    }

    public function testConsistentSnapshotStillCannotAuthorizeApply()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $report = BillingReadinessReport::evaluate($data);
        $this->assertSame('BLOCKED', $report['status']);
        $this->assertFalse($report['apply_allowed']);
        $this->assertNotContains('SNAPSHOT_KOLEKSI_BERBEDA', $report['issues']);
        $this->assertNotContains('SNAPSHOT_WAKTU_LEBIH_DARI_5_MENIT', $report['issues']);
        $this->assertContains('BELUM_VERIFIKASI_ROUTER_NYATA', $report['issues']);
    }

    public function testSnapshotClockSkewOverFiveMinutesIsFlagged()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['router_identity']['snapshot']['captured_at'] = '2026-12-16T01:15:01+07:00';
        $report = BillingReadinessReport::evaluate($data);
        $this->assertContains('SNAPSHOT_WAKTU_LEBIH_DARI_5_MENIT', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
    }

    public function testSnapshotTimestampsNormalizeTimezoneOffsets()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['router_structure']['snapshot']['captured_at'] = '2026-12-15T18:10:00Z';
        $data['router_identity']['snapshot']['captured_at'] = '2026-12-15T18:10:01+00:00';
        $report = BillingReadinessReport::evaluate($data);
        $this->assertNotContains('SNAPSHOT_WAKTU_LEBIH_DARI_5_MENIT', $report['issues']);
        $this->assertNotContains('SNAPSHOT_ROUTER_STRUCTURE_WAKTU_INVALID', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
    }

    public function testDifferentCollectionAndMonthAreFlagged()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['router_identity']['snapshot']['collection_id'] = 'SYNTHETIC_202612_02';
        $data['router_structure']['snapshot']['period'] = '2026-11';
        $report = BillingReadinessReport::evaluate($data);
        $this->assertContains('SNAPSHOT_KOLEKSI_BERBEDA', $report['issues']);
        $this->assertContains('SNAPSHOT_ROUTER_STRUCTURE_PERIODE_BERBEDA', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
    }

    public function testMissingOrNaiveSnapshotTimestampFailsClosed()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        unset($data['billing']['snapshot']);
        $data['router_identity']['snapshot']['captured_at'] = '2026-12-16T01:10:00';
        $report = BillingReadinessReport::evaluate($data);
        $this->assertContains('SNAPSHOT_BILLING_TIDAK_LENGKAP', $report['issues']);
        $this->assertContains('SNAPSHOT_ROUTER_IDENTITY_WAKTU_INVALID', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
    }

    public function testInvalidCalendarDateAndCollectionLabelFailClosed()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['billing']['snapshot']['captured_at'] = '2026-02-30T01:00:00+07:00';
        $data['router_identity']['snapshot']['collection_id'] = 'bad collection/customer';
        $report = BillingReadinessReport::evaluate($data);
        $this->assertContains('SNAPSHOT_BILLING_WAKTU_INVALID', $report['issues']);
        $this->assertContains('SNAPSHOT_ROUTER_IDENTITY_KOLEKSI_INVALID', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
    }

    public function testForgedCleanFlagCannotHideNonzeroReconciliationErrors()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['target_reconciliation']['ftth']['valid'] = true;
        $data['target_reconciliation']['ftth']['counts']['missing'] = 2;
        $result = BillingReadinessReport::evaluate($data);
        $this->assertContains('REKONSILIASI_FTTH_PERLU_REVIEW', $result['issues']);
        $this->assertFalse($result['apply_allowed']);
    }

    public function testOmittedAndInvalidReconciliationNumbersFailClosed()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        unset($data['target_reconciliation']['pppoe']['counts']['duplicate_router']);
        $data['target_reconciliation']['binding']['counts']['invalid'] = '0';
        $result = BillingReadinessReport::evaluate($data);
        $this->assertContains('REKONSILIASI_PPPOE_PERLU_REVIEW', $result['issues']);
        $this->assertContains('REKONSILIASI_BINDING_PERLU_REVIEW', $result['issues']);
    }

    public function testMismatchedReconciliationTotalIsFlagged()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['target_reconciliation']['overall']['billing_total'] = 3;
        $report = BillingReadinessReport::evaluate($data);
        $this->assertContains('REKONSILIASI_TOTAL_KANDIDAT_TIDAK_COCOK', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
    }

    public function testMismatchedServiceAndFourthSnapshotAreFlagged()
    {
        $data = $this->withSnapshotMetadata($this->clean());
        $data['target_reconciliation']['userman']['counts']['router'] = 2;
        $data['target_reconciliation']['snapshot']['captured_at'] = '2026-12-16T01:20:00+07:00';
        $report = BillingReadinessReport::evaluate($data);
        $this->assertContains('REKONSILIASI_USERMAN_PERLU_REVIEW', $report['issues']);
        $this->assertContains('SNAPSHOT_WAKTU_LEBIH_DARI_5_MENIT', $report['issues']);
        $this->assertFalse($report['apply_allowed']);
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
