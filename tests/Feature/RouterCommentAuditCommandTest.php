<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class RouterCommentAuditCommandTest extends TestCase
{
    public function testSyntheticCommentsPassWithoutEchoingIdentifiers()
    {
        $fixture = base_path('tests/fixtures/router-comment-audit-synthetic.json');
        $this->assertSame(0, Artisan::call('router:audit-comments', ['file' => $fixture]));
        $output = Artisan::output();
        $this->assertStringContainsString('FTTH | target=1 | unik_cocok=1', $output);
        $this->assertStringContainsString('PPPOE | target=1 | unik_cocok=1', $output);
        $this->assertStringContainsString('BINDING | target=1 | unik_cocok=1', $output);
        $this->assertStringContainsString('LINTAS_LAYANAN | cust_id_berulang=0', $output);
        $this->assertStringNotContainsString('00499', $output);
        $this->assertStringNotContainsString('100499', $output);
        $this->assertStringNotContainsString('00600', $output);
    }

    public function testMissingFileReturnsFailureWithoutRouterCall()
    {
        $missing = base_path('tests/fixtures/missing-comment-audit.json');
        $this->assertSame(1, Artisan::call('router:audit-comments', ['file' => $missing]));
        $this->assertStringContainsString('tidak ditemukan', Artisan::output());
    }
    public function testCrossServiceCollisionIsReportedWithoutExposingCustomerId()
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'router-cross-' . uniqid('', true) . '.json';
        $document = [
            'ftth' => [['.id' => '*A', 'comment' => '00499 USER']],
            'pppoe' => [['.id' => '*B', 'comment' => '00499 USER']],
            'binding' => [['.id' => '*C', 'comment' => '00600 USER']],
            'targets' => [
                'ftth' => ['00499'], 'pppoe' => ['00499'], 'binding' => ['00600'],
            ],
        ];
        try {
            file_put_contents($file, json_encode($document));
            $this->assertSame(1, Artisan::call('router:audit-comments', ['file' => $file]));
            $out = Artisan::output();
            $this->assertStringContainsString('LINTAS_LAYANAN | cust_id_berulang=1', $out);
            $this->assertStringContainsString('target_terdampak=2', $out);
            $this->assertStringNotContainsString('00499', $out);
        } finally {
            if (file_exists($file)) {
                unlink($file);
            }
        }
    }

}
