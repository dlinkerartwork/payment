<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BillingReadinessCommandTest extends TestCase
{
    public function testAllGreenSyntheticSummaryStillReturnsBlockedExitCode()
    {
        $file = base_path('tests/fixtures/billing-readiness-synthetic.json');
        $this->assertSame(1, Artisan::call('billing:readiness', ['file' => $file]));
        $output = Artisan::output();
        $this->assertStringContainsString('KEPUTUSAN=BLOCKED', $output);
        $this->assertStringContainsString('apply_allowed=NO', $output);
        $this->assertStringContainsString('BELUM_VERIFIKASI_ROUTER_NYATA', $output);
        $this->assertStringNotContainsString('SNAPSHOT_KOLEKSI_BERBEDA', $output);
        $this->assertStringNotContainsString('SNAPSHOT_WAKTU_LEBIH_DARI_5_MENIT', $output);
        $this->assertStringNotContainsString('REKONSILIASI_TOTAL_KANDIDAT_TIDAK_COCOK', $output);
        $this->assertStringNotContainsString('SNAPSHOT_KOLEKSI_BERBEDA', $output);
        $this->assertStringNotContainsString('SAMPLE-USER', $output);
    }

    public function testMissingSummaryFailsWithoutRouterOrDatabaseAccess()
    {
        $path = base_path('tests/fixtures/missing-readiness.json');
        $this->assertSame(1, Artisan::call('billing:readiness', ['file' => $path]));
        $this->assertStringContainsString('tidak ditemukan', Artisan::output());
    }
}
