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
    public function testSanitizeCommandCreatesSafeFileThenRefusesOverwrite()
    {
        $source = base_path('tests/fixtures/router-response-sanitized.json');
        $output = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'router-sample-' . uniqid('', true) . '.json';
        try {
            $this->assertSame(0, Artisan::call('router:sanitize-response', [
                'input' => $source, 'output' => $output,
            ]));
            $this->assertFileExists($output);
            $contents = file_get_contents($output);
            $this->assertStringContainsString('"username": "SAMPLE-USER-1"', $contents);
            $this->assertSame(0, Artisan::call('router:audit-response', ['file' => $output]));
            $this->assertSame(1, Artisan::call('router:sanitize-response', [
                'input' => $source, 'output' => $output,
            ]));
        } finally {
            if (file_exists($output)) {
                unlink($output);
            }
        }
    }

    public function testSanitizeCommandDoesNotOverwriteInput()
    {
        $source = base_path('tests/fixtures/router-response-sanitized.json');
        $before = file_get_contents($source);
        $this->assertSame(1, Artisan::call('router:sanitize-response', [
            'input' => $source, 'output' => $source,
        ]));
        $this->assertSame($before, file_get_contents($source));
    }

}
