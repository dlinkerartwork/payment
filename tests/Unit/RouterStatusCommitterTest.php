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
    public function testReadBackValueMustMatchExactlyOneRouterEntry()
    {
        $rows = [
            ['.id' => '*A', 'disabled' => 'true', 'profile' => 'isolir'],
            ['.id' => '*B', 'disabled' => 'false', 'profile' => 'normal'],
        ];
        $this->assertTrue(RouterStatusCommitter::entryHasValue($rows, '*A', 'disabled', 'yes'));
        $this->assertTrue(RouterStatusCommitter::entryHasValue($rows, '*A', 'profile', 'isolir'));
        $this->assertFalse(RouterStatusCommitter::entryHasValue($rows, '*A', 'disabled', 'no'));
        $this->assertFalse(RouterStatusCommitter::entryHasValue($rows, '*X', 'disabled', 'yes'));
        $this->assertFalse(RouterStatusCommitter::entryHasValue([], '*A', 'disabled', 'yes'));
        $this->assertFalse(RouterStatusCommitter::entryHasValue([
            ['.id' => '*A', 'disabled' => 'yes'],
            ['.id' => '*A', 'disabled' => 'yes'],
        ], '*A', 'disabled', 'yes'));
    }

    public function testUserManagerReadBackRejectsMissingOrDuplicateUsername()
    {
        $rows = [
            ['username' => 'user1', 'disabled' => 'false'],
            ['username' => 'user2', 'disabled' => 'true'],
        ];
        $this->assertTrue(RouterStatusCommitter::usernameHasDisabled($rows, 'user1', 'no'));
        $this->assertFalse(RouterStatusCommitter::usernameHasDisabled($rows, 'user1', 'yes'));
        $this->assertFalse(RouterStatusCommitter::usernameHasDisabled($rows, 'missing', 'no'));
        $this->assertFalse(RouterStatusCommitter::usernameHasDisabled([
            ['username' => 'user1', 'disabled' => 'false'],
            ['username' => 'user1', 'disabled' => 'false'],
        ], 'user1', 'no'));
    }

    public function testReadBackMismatchPreventsDatabaseCallback()
    {
        $saved = 0;
        $writes = 0;
        $this->assertFalse(RouterStatusCommitter::commit(
            function () use (&$writes) { $writes++; return true; },
            function () use (&$saved) { $saved++; },
            function () { return false; }
        ));
        $this->assertSame(1, $writes);
        $this->assertSame(0, $saved);
    }

    public function testReadBackExceptionPreventsDatabaseCallback()
    {
        $saved = false;
        try {
            RouterStatusCommitter::commit(
                function () { return true; },
                function () use (&$saved) { $saved = true; },
                function () { throw new \RuntimeException('read-back disconnected'); }
            );
            $this->fail('Expected a read-back exception');
        } catch (\RuntimeException $e) {
            $this->assertSame('read-back disconnected', $e->getMessage());
        }
        $this->assertFalse($saved);
    }

    public function testMatchingReadBackAllowsSingleStatusCallback()
    {
        $saved = 0;
        $this->assertTrue(RouterStatusCommitter::commit(
            function () { return true; },
            function () use (&$saved) { $saved++; },
            function () { return true; }
        ));
        $this->assertSame(1, $saved);
    }

    public function testFailedDatabasePersistenceRejectsOtherwiseVerifiedRouterOperation()
    {
        $writes = 0;
        $verifies = 0;
        $this->assertFalse(RouterStatusCommitter::commit(
            function () use (&$writes) { $writes++; return true; },
            function () { return false; },
            function () use (&$verifies) { $verifies++; return true; }
        ));
        $this->assertSame(1, $writes);
        $this->assertSame(1, $verifies);
    }

}
