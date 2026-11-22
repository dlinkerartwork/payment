<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class RouterResponseAuditCommandTest extends TestCase
{
    public function testSyntheticFixturePassesReadOnlyAudit()
    {
        $fixture = base_path('tests/fixtures/router-response-sanitized.json');
        $this->assertSame(0, Artisan::call('router:audit-response', ['file' => $fixture]));
        $output = Artisan::output();

        $this->assertStringContainsString('FTTH: FORMAT_OK', $output);
        $this->assertStringContainsString('PPPOE: FORMAT_OK', $output);
        $this->assertStringContainsString('BINDING: FORMAT_OK', $output);
        $this->assertStringContainsString('USERMAN: FORMAT_OK', $output);
        $this->assertStringContainsString('Tidak ada koneksi MikroTik', $output);
        $this->assertStringNotContainsString('SAMPLE-USER', $output);
    }

    public function testMissingFixtureIsRejectedWithoutConnectingToRouter()
    {
        $missing = base_path('tests/fixtures/not-present-router.json');
        $this->assertSame(1, Artisan::call('router:audit-response', ['file' => $missing]));
        $this->assertStringContainsString('tidak ditemukan', Artisan::output());
    }
}
