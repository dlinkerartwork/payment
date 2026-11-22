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
}
