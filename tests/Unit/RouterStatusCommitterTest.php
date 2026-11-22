<?php

namespace Tests\Unit;

use App\Support\RouterStatusCommitter;
use PHPUnit\Framework\TestCase;

class RouterStatusCommitterTest extends TestCase
{
    public function testAcknowledgedRouterOsEmptyReplyMayRepresentAcceptedSet()
    {
        $this->assertTrue(RouterStatusCommitter::routerOsAcknowledged([]));
        $this->assertTrue(RouterStatusCommitter::routerOsAcknowledged(true));
        $this->assertTrue(RouterStatusCommitter::routerOsAcknowledged([['!done' => '']]));
    }

    public function testRouterErrorsAndAbsentReplyAreRejected()
    {
        $this->assertFalse(RouterStatusCommitter::routerOsAcknowledged(false));
        $this->assertFalse(RouterStatusCommitter::routerOsAcknowledged(null));
        $this->assertFalse(RouterStatusCommitter::routerOsAcknowledged([['!trap' => '']]));
        $this->assertFalse(RouterStatusCommitter::routerOsAcknowledged([['!fatal' => '']]));
        $this->assertFalse(RouterStatusCommitter::routerOsAcknowledged([['error' => 'failure']]));
        $this->assertFalse(RouterStatusCommitter::routerOsAcknowledged(['!trap' => 'failure']));
    }

    public function testStatusCallbackIsNeverInvokedOnRejectedRouterWrite()
    {
        $saved = false;
        $this->assertFalse(RouterStatusCommitter::commit(function () {
            return false;
        }, function () use (&$saved) {
            $saved = true;
        }));
        $this->assertFalse($saved);
    }

    public function testExceptionPreventsSavingStatus()
    {
        $saved = false;
        try {
            RouterStatusCommitter::commit(function () {
                throw new \RuntimeException('router disconnected');
            }, function () use (&$saved) {
                $saved = true;
            });
            $this->fail('Should throw');
        } catch (\RuntimeException $e) {
            $this->assertSame('router disconnected', $e->getMessage());
        }
        $this->assertFalse($saved);
    }
}
