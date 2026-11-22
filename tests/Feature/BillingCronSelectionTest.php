<?php

namespace Tests\Feature;

use App\Console\Commands\PaymentCheck;
use App\Console\Commands\SetClientStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Uses ONLY PHPUnit's SQLite :memory: DB. No migrations, real routers, or
 * actual payment_test data; exercises the real cron selection queries.
 */
class BillingCronSelectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Tes harus menggunakan SQLite :memory:, bukan database aplikasi.');
        }

        Schema::create('customer', function (Blueprint $table) {
            $table->increments('id');
            $table->string('cust_id')->nullable();
            $table->string('nama');
        });
        Schema::create('layanan', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nama');
        });
        Schema::create('langganan', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('customer_id');
            $table->integer('layanan_id');
            $table->integer('status');
            $table->integer('harga');
            $table->integer('harga_pajak')->default(0);
            $table->string('username')->nullable();
        });
        Schema::create('invoice', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('langganan_id');
            $table->integer('bayar');
            $table->date('billing_period')->nullable();
            $table->dateTime('payment_date')->nullable();
            $table->dateTime('received_at')->nullable();
        });

        DB::table('layanan')->insert(['id' => 1, 'nama' => 'FTTH']);
    }

    protected function tearDown(): void
    {
        foreach (['invoice', 'langganan', 'layanan', 'customer'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    private function subscription($id, $status = 0, $name = 'PELANGGAN')
    {
        DB::table('customer')->insert([
            'id' => $id, 'cust_id' => str_pad((string) $id, 5, '0', STR_PAD_LEFT),
            'nama' => $name,
        ]);
        DB::table('langganan')->insert([
            'id' => $id, 'customer_id' => $id, 'layanan_id' => 1,
            'status' => $status, 'harga' => 111000, 'harga_pajak' => 0,
        ]);
    }

    private function payment($subscriptionId, $amount, $received, $period = '2026-12-01')
    {
        DB::table('invoice')->insert([
            'langganan_id' => $subscriptionId,
            'bayar' => $amount,
            'billing_period' => $period,
            'payment_date' => $period,
            'received_at' => $received,
        ]);
    }

    private function callPrivate($instance, $methodName, $month)
    {
        $method = new ReflectionMethod($instance, $methodName);
        $method->setAccessible(true);
        return $method->invoke($instance, Carbon::parse($month . '-01'));
    }

    public function testDaySixSelectsPartialAndFullyPrepaidButNotUnknownHistoricalOrExempt()
    {
        $this->subscription(1);
        $this->payment(1, 4000, '2026-12-03 10:00:00');

        $this->subscription(2);
        $this->payment(2, 111000, '2026-11-16 10:00:00');

        $this->subscription(3);
        $this->payment(3, 111000, null); // Unknown historical receipt time

        $this->subscription(4, 0, 'NON AKTIF');
        $this->payment(4, 111000, '2026-12-03 10:00:00');

        $this->subscription(5, 1);
        $this->payment(5, 4000, '2026-12-03 10:00:00');

        $this->subscription(6);
        $this->payment(6, 111000, '2026-12-07 10:00:00');

        $this->subscription(7);
        $this->payment(7, 4000, '2026-11-16 10:00:00'); // Insufficient prepaid

        $selected = $this->callPrivate(
            new SetClientStatus(), 'daySixActivationCandidates', '2026-12'
        );

        $this->assertSame([1, 2], $selected->pluck('langganan_id')->map(function ($id) { return (int) $id; })->all());
        $this->assertSame(0, (int) DB::table('langganan')->where('id', 1)->value('status'));
        $this->assertSame(7, DB::table('invoice')->count());
    }

    public function testDaySixUsesActualReceiptDateNotBillingPaymentDate()
    {
        $this->subscription(1);
        $this->payment(1, 4000, '2026-12-03 12:00:00');
        $this->subscription(2);
        $this->payment(2, 4000, '2026-12-08 12:00:00');

        $selected = $this->callPrivate(
            new SetClientStatus(), 'daySixActivationCandidates', '2026-12'
        );

        $this->assertSame([1], $selected->pluck('langganan_id')->map(function ($id) { return (int) $id; })->all());
    }

    public function testDaySixteenSelectsPartialAndNoInvoiceWithoutTouchingPaidOrNonAktif()
    {
        $this->subscription(1, 1);
        $this->payment(1, 4000, '2026-12-03 10:00:00');

        $this->subscription(2, 1);
        // No invoice at all

        $this->subscription(3, 1);
        $this->payment(3, 50000, '2026-11-16 10:00:00');
        $this->payment(3, 61000, '2026-12-03 10:00:00');

        $this->subscription(4, 1, ' NON AKTIF ');
        $this->subscription(5, 0); // Already inactive: do not isolate

        list($counts, $outstanding, $targets) = $this->callPrivate(
            new PaymentCheck(), 'billingPlan', '2026-12'
        );

        $this->assertSame(1, $counts['paid']);
        $this->assertSame(1, $counts['partial']);
        $this->assertSame(1, $counts['unpaid']);
        $this->assertSame(1, $counts['excluded']);
        $this->assertSame(218000, $outstanding);
        $this->assertSame([1, 2], array_map(function ($item) {
            return (int) $item->id;
        }, $targets));
        $this->assertSame([1, 2], array_map(function ($item) {
            return (int) $item->langganan_id;
        }, $targets));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }
    public function testDaySixteenReceiptCutoffExcludesExactAndLaterPayments()
    {
        $this->subscription(1, 1);
        $this->payment(1, 111000, '2026-12-16 00:59:59');
        $this->subscription(2, 1);
        $this->payment(2, 111000, '2026-12-16 01:00:00');
        $this->subscription(3, 1);
        $this->payment(3, 111000, '2026-12-16 01:01:00');
        $this->subscription(4, 1);
        $this->payment(4, 111000, '2026-12-15 23:59:59');

        list($counts, $outstanding, $targets) = $this->callPrivate(
            new PaymentCheck(), 'billingPlan', '2026-12'
        );

        $this->assertSame(2, $counts['paid']);
        $this->assertSame(2, $counts['unpaid']);
        $this->assertSame(222000, $outstanding);
        $this->assertSame([2, 3], array_map(function ($item) {
            return (int) $item->id;
        }, $targets));
    }

    public function testDaySixteenQuarantinesUnknownHistoricalReceiptWithoutIsolation()
    {
        $this->subscription(1, 1);
        $this->payment(1, 50000, null);
        $this->subscription(2, 1);
        $this->payment(2, 111000, null);
        $this->subscription(3, 1);
        // No invoice: eligible for isolation.
        $this->subscription(4, 1);
        $this->payment(4, 111000, '2026-11-16 12:00:00');
        $this->payment(4, 4000, null);

        list($counts, $outstanding, $targets) = $this->callPrivate(
            new PaymentCheck(), 'billingPlan', '2026-12'
        );

        $this->assertSame(2, $counts['uncertain']);
        $this->assertSame(1, $counts['paid']);
        $this->assertSame(1, $counts['unpaid']);
        $this->assertSame(111000, $outstanding);
        $this->assertSame([3], array_map(function ($item) {
            return (int) $item->id;
        }, $targets));
    }

    public function testDaySixBoundaryUsesDaysOneThroughFiveOnly()
    {
        $this->subscription(1);
        $this->payment(1, 4000, '2026-12-05 23:59:59');
        $this->subscription(2);
        $this->payment(2, 4000, '2026-12-06 00:00:00');

        $selected = $this->callPrivate(
            new SetClientStatus(), 'daySixActivationCandidates', '2026-12'
        );

        $this->assertSame([1], $selected->pluck('langganan_id')
            ->map(function ($id) { return (int) $id; })->all());
    }

    public function testReadOnlyAuditShowsCandidateAmountsAndLateReceipts()
    {
        $this->subscription(1, 1);
        $this->payment(1, 4000, '2026-12-03 10:00:00');
        $this->payment(1, 100000, '2026-12-16 01:10:00');

        $this->subscription(2, 1); // No invoice, still eligible
        $this->subscription(3, 1);
        $this->payment(3, 111000, '2026-12-10 10:00:00');
        $this->subscription(4, 1, 'NON AKTIF');

        $beforeStatus = DB::table('langganan')->orderBy('id')->pluck('status')->all();
        $beforeCount = DB::table('invoice')->count();

        $exit = Artisan::call('payment:check', [
            '--preview' => true,
            '--month' => '2026-12',
            '--audit-details' => true,
        ]);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Kandidat isolir: 2', $output);
        $this->assertStringContainsString('Langganan #1 | layanan=FTTH', $output);
        $this->assertStringContainsString('kas_setelah_cutoff=Rp 100.000', $output);
        $this->assertStringContainsString('PEMBAYARAN_SETELAH_CUTOFF', $output);
        $this->assertStringContainsString('Langganan #2 | layanan=FTTH', $output);
        $this->assertStringContainsString('Total kandidat yang diaudit: 2', $output);
        $this->assertStringNotContainsString('Langganan #3 | layanan=FTTH', $output);
        $this->assertStringNotContainsString('Langganan #4 | layanan=FTTH', $output);
        $this->assertSame($beforeStatus, DB::table('langganan')->orderBy('id')->pluck('status')->all());
        $this->assertSame($beforeCount, DB::table('invoice')->count());
    }

    public function testDaySixteenSkipsSharedCustomerIdsButKeepsIndependentSubscription()
    {
        $this->subscription(1, 1);
        DB::table('langganan')->insert([
            'id' => 2, 'customer_id' => 1, 'layanan_id' => 1,
            'status' => 0, 'harga' => 111000, 'harga_pajak' => 0,
        ]);
        $this->subscription(3, 1);
        // One active unpaid subscription has another service under the
        // same cust_id; only independent #3 can be a router target.
        list($counts, $outstanding, $targets) = $this->callPrivate(
            new PaymentCheck(), 'billingPlan', '2026-12'
        );

        $this->assertSame(2, $counts['unpaid']);
        $this->assertSame(1, $counts['shared_cust_id']);
        $this->assertSame(222000, $outstanding);
        $this->assertSame([3], array_map(function ($item) {
            return (int) $item->id;
        }, $targets));
    }

    public function testDaySixActivationPlanSkipsSharedCustomerIds()
    {
        $this->subscription(1);
        $this->payment(1, 4000, '2026-12-03 10:00:00');
        DB::table('langganan')->insert([
            'id' => 2, 'customer_id' => 1, 'layanan_id' => 1,
            'status' => 1, 'harga' => 111000, 'harga_pajak' => 0,
        ]);
        $this->subscription(3);
        $this->payment(3, 4000, '2026-12-03 10:00:00');

        $command = new SetClientStatus();
        $candidates = $this->callPrivate($command, 'daySixActivationCandidates', '2026-12');
        $this->assertSame([1, 3], $candidates->pluck('langganan_id')
            ->map(function ($id) { return (int) $id; })->all());

        $method = new ReflectionMethod($command, 'daySixRouterTargetPlan');
        $method->setAccessible(true);
        list($groups, $skipped, $shared) = $method->invoke($command, $candidates);

        $ids = [];
        foreach ($groups as $rows) {
            foreach ($rows as $row) {
                $ids[] = (int) $row->langganan_id;
            }
        }
        $this->assertSame([3], $ids);
        $this->assertSame(0, $skipped);
        $this->assertSame(1, $shared);
    }

    public function testDaySixteenExcludesDuplicateHotspotUserManagerUsername()
    {
        DB::table('layanan')->insert(['id' => 2, 'nama' => 'HOTSPOT SHARE 2']);
        $this->subscription(1, 1);
        $this->subscription(2, 0);
        $this->subscription(3, 1);

        DB::table('langganan')->whereIn('id', [1, 2])->update([
            'layanan_id' => 2, 'username' => 'SAME-USER',
        ]);
        DB::table('langganan')->where('id', 3)->update([
            'layanan_id' => 2, 'username' => 'UNIQUE-USER',
        ]);

        list($counts, $outstanding, $targets) = $this->callPrivate(
            new PaymentCheck(), 'billingPlan', '2026-12'
        );

        $this->assertSame(2, $counts['unpaid']);
        $this->assertSame(1, $counts['missing_router_data']);
        $this->assertSame(0, $counts['shared_cust_id']);
        $this->assertSame(222000, $outstanding);
        $this->assertSame([3], array_map(function ($item) {
            return (int) $item->id;
        }, $targets));
    }

    public function testDaySixExcludesDuplicateHotspotUserManagerUsername()
    {
        DB::table('layanan')->insert(['id' => 2, 'nama' => 'HOTSPOT SHARE 2']);
        $this->subscription(1);
        $this->subscription(2);
        $this->subscription(3);
        foreach ([1, 3] as $id) {
            $this->payment($id, 4000, '2026-12-03 10:00:00');
        }
        DB::table('langganan')->whereIn('id', [1, 2])->update([
            'layanan_id' => 2, 'username' => 'SAME-USER',
        ]);
        DB::table('langganan')->where('id', 3)->update([
            'layanan_id' => 2, 'username' => 'UNIQUE-USER',
        ]);

        $command = new SetClientStatus();
        $candidates = $this->callPrivate(
            $command, 'daySixActivationCandidates', '2026-12'
        );
        $method = new ReflectionMethod($command, 'daySixRouterTargetPlan');
        $method->setAccessible(true);
        list($groups, $skipped, $shared) = $method->invoke($command, $candidates);

        $ids = [];
        foreach ($groups as $rows) {
            foreach ($rows as $row) {
                $ids[] = (int) $row->langganan_id;
            }
        }
        $this->assertSame([3], $ids);
        $this->assertSame(1, $skipped);
        $this->assertSame(0, $shared);
    }

    public function testRouterFailureDoesNotChangeSubscriptionStatus()
    {
        $this->subscription(1, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $routerWrite)
            {
                // All cron simulations must provide an independent router
                // read-back callback, even when the write itself fails.
                return $this->applyStatusAfterRouter($id, $status, $routerWrite, function () {
                    return true; // fake verified router state in SQLite-only tests
                });
            }
        };

        $this->assertFalse($stub->simulate(1, 0, function () {
            return false; // router refused the write
        }));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));

        $this->assertFalse($stub->simulate(1, 0, function () {
            return null; // missing router acknowledgment
        }));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }

    public function testRouterExceptionDoesNotChangeSubscriptionStatus()
    {
        $this->subscription(1, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $routerWrite)
            {
                // All cron simulations must provide an independent router
                // read-back callback, even when the write itself fails.
                return $this->applyStatusAfterRouter($id, $status, $routerWrite, function () {
                    return true; // fake verified router state in SQLite-only tests
                });
            }
        };

        try {
            $stub->simulate(1, 0, function () {
                throw new \RuntimeException('Simulasi koneksi RouterOS putus');
            });
            $this->fail('Exception router harus diteruskan.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulasi koneksi RouterOS putus', $e->getMessage());
        }

        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }

    public function testAcknowledgedAndReadBackVerifiedRouterWriteUpdatesOnlySelectedSubscription()
    {
        $this->subscription(1, 1);
        $this->subscription(2, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $routerWrite)
            {
                // All cron simulations must provide an independent router
                // read-back callback, even when the write itself fails.
                return $this->applyStatusAfterRouter($id, $status, $routerWrite, function () {
                    return true; // fake verified router state in SQLite-only tests
                });
            }
        };

        $calls = 0;
        $this->assertTrue($stub->simulate(1, 0, function () use (&$calls) {
            $calls++;
            return true;
        }));
        $this->assertSame(1, $calls);
        $this->assertSame(0, (int) DB::table('langganan')->where('id', 1)->value('status'));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 2)->value('status'));
    }

    public function testRouterReadBackMismatchLeavesDatabaseStatusUnchanged()
    {
        $this->subscription(1, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $write, callable $verify)
            {
                return $this->applyStatusAfterRouter($id, $status, $write, $verify);
            }
        };

        $this->assertFalse($stub->simulate(1, 0,
            function () { return true; },
            function () { return false; }
        ));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }

    public function testRouterReadBackSuccessUpdatesOnlyRequestedSubscription()
    {
        $this->subscription(1, 1);
        $this->subscription(2, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $write, callable $verify)
            {
                return $this->applyStatusAfterRouter($id, $status, $write, $verify);
            }
        };

        $this->assertTrue($stub->simulate(1, 0,
            function () { return true; },
            function () { return true; }
        ));
        $this->assertSame(0, (int) DB::table('langganan')->where('id', 1)->value('status'));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 2)->value('status'));
    }

    public function testBothCronApplyModesRemainLockedWithoutDatabaseChanges()
    {
        $this->subscription(1, 1);
        $this->subscription(2, 0);
        $before = DB::table('langganan')->orderBy('id')->pluck('status')->all();

        $this->assertSame(1, Artisan::call('payment:check', ['--apply' => true]));
        $this->assertStringContainsString('DIKUNCI', Artisan::output());
        $this->assertSame(1, Artisan::call('setstatus:cron', ['--apply' => true]));
        $this->assertStringContainsString('DIKUNCI', Artisan::output());

        $this->assertSame($before, DB::table('langganan')->orderBy('id')->pluck('status')->all());
        $this->assertSame(0, DB::table('invoice')->count());
    }

    public function testVerifiedRouterWriteCannotClaimSuccessForMissingSubscription()
    {
        $this->subscription(1, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $write, callable $verify)
            {
                return $this->applyStatusAfterRouter($id, $status, $write, $verify);
            }
        };
        $this->assertFalse($stub->simulate(999, 0,
            function () { return true; },
            function () { return true; }
        ));
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }

    public function testAlreadyCorrectPersistedStatusStillCountsAsVerified()
    {
        $this->subscription(1, 0);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $write, callable $verify)
            {
                return $this->applyStatusAfterRouter($id, $status, $write, $verify);
            }
        };
        $this->assertTrue($stub->simulate(1, 0,
            function () { return true; },
            function () { return true; }
        ));
        $this->assertSame(0, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }

    public function testMissingSubscriptionIsRejectedBeforeRouterWrite()
    {
        $this->subscription(1, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $write, callable $verify)
            {
                return $this->applyStatusAfterRouter($id, $status, $write, $verify);
            }
        };
        $writes = 0;
        $this->assertFalse($stub->simulate(999, 0,
            function () use (&$writes) { $writes++; return true; },
            function () { return true; }
        ));
        $this->assertSame(0, $writes);
    }

    public function testInvalidStatusRejectedBeforeRouterWrite()
    {
        $this->subscription(1, 1);
        $stub = new class extends \App\Mikromon {
            public function simulate($id, $status, callable $write, callable $verify)
            {
                return $this->applyStatusAfterRouter($id, $status, $write, $verify);
            }
        };
        $writes = 0;
        $this->assertFalse($stub->simulate(1, 2,
            function () use (&$writes) { $writes++; return true; },
            function () { return true; }
        ));
        $this->assertSame(0, $writes);
        $this->assertSame(1, (int) DB::table('langganan')->where('id', 1)->value('status'));
    }

}
