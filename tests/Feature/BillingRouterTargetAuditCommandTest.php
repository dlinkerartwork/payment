<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BillingRouterTargetAuditCommandTest extends TestCase
{
    public function testSyntheticManifestMatchesWithoutLeakingIdentifiers()
    {
        $file = base_path('tests/fixtures/billing-router-targets-synthetic.json');
        $this->assertSame(0, Artisan::call('billing:audit-router-targets', ['file' => $file]));
        $output = Artisan::output();
        $this->assertStringContainsString('FTTH | kandidat=1 | target_router=1', $output);
        $this->assertStringContainsString('USERMAN | kandidat=1 | target_router=1', $output);
        $this->assertStringContainsString('KESELURUHAN=COCOK_FORMAT', $output);
        $this->assertStringNotContainsString('00499', $output);
        $this->assertStringNotContainsString('DEMO-USER', $output);
    }

    public function testMissingManifestIsRejectedWithoutRouterAccess()
    {
        $file = base_path('tests/fixtures/absent-billing-router-targets.json');
        $this->assertSame(1, Artisan::call('billing:audit-router-targets', ['file' => $file]));
        $this->assertStringContainsString('tidak ditemukan', Artisan::output());
    }
}
