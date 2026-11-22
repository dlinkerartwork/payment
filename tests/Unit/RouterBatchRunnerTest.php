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
            return 'Verified 20';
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

    public function testEmptyBatchHasNoRouterActions()
    {
        $report = RouterBatchRunner::run([], function () {
            $this->fail('Unexpected router call');
        });
        $this->assertSame(['success' => [], 'failed' => []], $report);
    }
}
