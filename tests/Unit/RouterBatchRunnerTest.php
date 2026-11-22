<?php

namespace Tests\Unit;

use App\Support\RouterBatchRunner;
use PHPUnit\Framework\TestCase;

class RouterBatchRunnerTest extends TestCase
{
    public function testFailureDoesNotPreventNextCustomerFromCompleting()
    {
        $targets = [
            (object) ['langganan_id' => 10],
            (object) ['langganan_id' => 20],
            (object) ['langganan_id' => 30],
        ];
        $visited = [];
        $report = RouterBatchRunner::run($targets, function ($row) use (&$visited) {
            $visited[] = $row->langganan_id;
            if ($row->langganan_id === 10) {
                throw new \RuntimeException('sensitive router credentials');
            }
            if ($row->langganan_id === 30) {
                return ''; // no matched/verified router entry
            }
            return true;
        });

        $this->assertSame([10, 20, 30], $visited);
        $this->assertSame([20], $report['success']);
        $this->assertSame([
            10 => 'ROUTER_EXCEPTION',
            30 => 'NO_CONFIRMED_CHANGE',
        ], $report['failed']);
        $this->assertStringNotContainsString('credentials', json_encode($report));
    }

    public function testInvalidResponsesFailClosed()
    {
        $targets = [(object) ['langganan_id' => 1], (object) ['langganan_id' => 2]];
        $report = RouterBatchRunner::run($targets, function ($target) {
            return $target->langganan_id === 1 ? false : null;
        });
        $this->assertSame([], $report['success']);
        $this->assertSame([
            1 => 'NO_CONFIRMED_CHANGE',
            2 => 'NO_CONFIRMED_CHANGE',
        ], $report['failed']);
    }

    public function testAnyNonBooleanRouterOutputIsNeverReportedAsVerified()
    {
        $outputs = ['success,Customer saved', 'error,Router rejected',
            'Verified', '1', 1, [], false, null];
        $targets = [];
        foreach (array_keys($outputs) as $index) {
            $targets[] = (object) ['langganan_id' => $index + 100];
        }
        $report = RouterBatchRunner::run($targets, function ($target) use ($outputs) {
            return $outputs[$target->langganan_id - 100];
        });
        $this->assertSame([], $report['success']);
        $this->assertCount(count($outputs), $report['failed']);
        foreach ($report['failed'] as $reason) {
            $this->assertSame('NO_CONFIRMED_CHANGE', $reason);
        }
    }

    public function testOnlyExplicitTrueIsAcceptedAsVerified()
    {
        $targets = [(object) ['langganan_id' => 1], (object) ['langganan_id' => 2]];
        $report = RouterBatchRunner::run($targets, function ($target) {
            return $target->langganan_id === 1 ? true : 'true';
        });
        $this->assertSame([1], $report['success']);
        $this->assertSame([2 => 'NO_CONFIRMED_CHANGE'], $report['failed']);
    }

    public function testEmptyBatchHasNoRouterActions()
    {
        $report = RouterBatchRunner::run([], function () {
            $this->fail('Unexpected router call');
        });
        $this->assertSame(['success' => [], 'failed' => []], $report);
    }
    public function testDuplicateSubscriptionIdNeverInvokesRouter()
    {
        $visited = [];
        $targets = [
            (object) ['langganan_id' => 10],
            (object) ['langganan_id' => 20],
            (object) ['langganan_id' => 10],
            (object) ['langganan_id' => 30],
        ];
        $report = RouterBatchRunner::run($targets, function ($target) use (&$visited) {
            $visited[] = $target->langganan_id;
            return true;
        });
        $this->assertSame([20, 30], $visited);
        $this->assertSame([20, 30], $report['success']);
        $this->assertSame([10 => 'DUPLICATE_SUBSCRIPTION_ID'], $report['failed']);
    }

    public function testMalformedOrZeroIdNeverInvokesRouter()
    {
        $visited = 0;
        $targets = [
            (object) ['langganan_id' => 0],
            (object) ['langganan_id' => 'abc'],
            (object) [],
            (object) ['langganan_id' => 7],
        ];
        $report = RouterBatchRunner::run($targets, function ($target) use (&$visited) {
            $visited++;
            return true;
        });
        $this->assertSame(1, $visited);
        $this->assertSame([7], $report['success']);
        $this->assertCount(3, $report['failed']);
        foreach ($report['failed'] as $reason) {
            $this->assertSame('INVALID_SUBSCRIPTION_ID', $reason);
        }
    }

    public function testStringAndIntegerRepresentationsOfSameIdAreDuplicates()
    {
        $called = false;
        $report = RouterBatchRunner::run([
            (object) ['langganan_id' => 11],
            (object) ['langganan_id' => '11'],
        ], function () use (&$called) {
            $called = true;
            return true;
        });
        $this->assertFalse($called);
        $this->assertSame([], $report['success']);
        $this->assertSame([11 => 'DUPLICATE_SUBSCRIPTION_ID'], $report['failed']);
    }

}
