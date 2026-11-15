<?php

namespace Tests\Unit;

use App\Http\Controllers\Payment\HistoryPaymentController;
use PHPUnit\Framework\TestCase;
use Illuminate\Support\Collection;
use ReflectionMethod;

class ReceiptGroupingTest extends TestCase
{
    private function line($id, $nomor, $customerId, $userId, $bayar)
    {
        return (object) [
            'id' => $id,
            'nomor' => $nomor,
            'customer_id' => $customerId,
            'user_id' => $userId,
            'bayar' => $bayar,
        ];
    }

    public function testOneReceiptGroupsMultipleServicesButNotDifferentCustomersOrCashiers()
    {
        $rows = new Collection([
            $this->line(1, 'INV-1', 5, 2, 50000),
            $this->line(2, 'INV-1', 5, 2, 20000),
            $this->line(3, 'INV-1', 6, 2, 30000),
            $this->line(4, 'INV-1', 5, 3, 40000),
        ]);
        $method = new ReflectionMethod(HistoryPaymentController::class, 'receiptGroups');
        $method->setAccessible(true);
        $groups = $method->invoke(new HistoryPaymentController(), $rows);

        $this->assertCount(3, $groups);
        $this->assertCount(2, $groups->get('receipt:5:2:INV-1'));
        $this->assertEquals(70000, $groups->get('receipt:5:2:INV-1')->sum('bayar'));
    }

    public function testMissingReceiptNumbersNeverMerge()
    {
        $rows = new Collection([
            $this->line(11, null, 5, 2, 10000),
            $this->line(12, '', 5, 2, 20000),
        ]);
        $method = new ReflectionMethod(HistoryPaymentController::class, 'receiptGroups');
        $method->setAccessible(true);
        $groups = $method->invoke(new HistoryPaymentController(), $rows);

        $this->assertCount(2, $groups);
        $this->assertCount(1, $groups->get('row:11'));
        $this->assertCount(1, $groups->get('row:12'));
    }
}
