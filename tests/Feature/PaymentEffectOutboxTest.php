<?php

namespace Tests\Feature;

use App\Support\PaymentEffectOutbox;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PaymentEffectOutboxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Outbox tests require isolated SQLite :memory:');
        }
        Schema::create('payment_effect_outbox', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('submission_key');
            $table->string('effect_type', 32);
            $table->unsignedBigInteger('target_id');
            $table->string('status', 32)->default('pending');
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();
            $table->unique(['submission_key', 'effect_type', 'target_id'], 'payment_effect_unique');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('payment_effect_outbox');
        parent::tearDown();
    }

    private function key()
    {
        return '4d89f9df-f7e6-4286-a5be-6ec77a0ad0d5';
    }

    public function testOutboxIntentOnlyPersistsAfterTransactionCommit()
    {
        $key = $this->key();
        DB::transaction(function () use ($key) {
            $this->assertTrue(PaymentEffectOutbox::record($key, PaymentEffectOutbox::ROUTER, 12));
            $this->assertFalse(PaymentEffectOutbox::record($key, PaymentEffectOutbox::ROUTER, 12));
            $this->assertSame(1, DB::table('payment_effect_outbox')->count());
        });
        $this->assertSame(1, DB::table('payment_effect_outbox')->count());
        $this->assertSame('pending', DB::table('payment_effect_outbox')->value('status'));
        $this->assertStringNotContainsString('username', json_encode(PaymentEffectOutbox::counts()));
    }

    public function testRollbackDiscardsIntents()
    {
        try {
            DB::transaction(function () {
                PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12);
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException $e) {
            $this->assertSame('rollback', $e->getMessage());
        }
        $this->assertSame(0, DB::table('payment_effect_outbox')->count());
    }

    public function testAlreadyAttemptedCannotBeMarkedAgain()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12);
        });
        $this->assertTrue(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12));
        $this->assertTrue(PaymentEffectOutbox::mark($this->key(), PaymentEffectOutbox::ROUTER, 12, 'attempted_unverified'));
        $this->assertFalse(PaymentEffectOutbox::mark($this->key(), PaymentEffectOutbox::ROUTER, 12, 'needs_review'));
        $this->assertSame('attempted_unverified', DB::table('payment_effect_outbox')->value('status'));
    }

    public function testInvalidIntentOrOutsideTransactionCannotBeRecorded()
    {
        foreach ([['bad', PaymentEffectOutbox::ROUTER, 1],
                  [$this->key(), 'unsafe_action', 1],
                  [$this->key(), PaymentEffectOutbox::ROUTER, 0]] as $values) {
            try {
                PaymentEffectOutbox::record($values[0], $values[1], $values[2]);
                $this->fail('Invalid intent must fail closed');
            } catch (\InvalidArgumentException $e) {
                $this->assertSame('Invalid transactional outbox entry', $e->getMessage());
            }
        }
        try {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 1);
            $this->fail('Out of transaction insert must fail closed');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame('Invalid transactional outbox entry', $e->getMessage());
        }
        $this->assertSame(0, DB::table('payment_effect_outbox')->count());
    }

    public function testReadOnlyAuditPrintsCountsNotSubscriptionIdentifiers()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12345);
        });
        $this->assertSame(0, Artisan::call('payment:outbox-audit'));
        $output = Artisan::output();
        $this->assertStringContainsString('AUDIT_OUTBOX=READ_ONLY', $output);
        $this->assertStringContainsString('ROUTER_ACTIVATE | PENDING=1', $output);
        $this->assertStringNotContainsString('12345', $output);
        $this->assertStringNotContainsString($this->key(), $output);
        $this->assertSame('pending', DB::table('payment_effect_outbox')->value('status'));
    }
    public function testClaimIsAtomicAndCannotRepeatSameEffect()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12);
        });
        $this->assertTrue(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12));
        $this->assertFalse(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12));
        $this->assertSame('in_progress_unverified', DB::table('payment_effect_outbox')->value('status'));
        $this->assertNotNull(DB::table('payment_effect_outbox')->value('attempted_at'));
    }

    public function testFinalizationRequiresPriorClaim()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12);
        });
        $this->assertFalse(PaymentEffectOutbox::mark($this->key(), PaymentEffectOutbox::ROUTER, 12, 'needs_review'));
        $this->assertSame('pending', DB::table('payment_effect_outbox')->value('status'));
        $this->assertTrue(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12));
        $this->assertTrue(PaymentEffectOutbox::mark($this->key(), PaymentEffectOutbox::ROUTER, 12, 'needs_review'));
        $this->assertFalse(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12));
        $this->assertSame('needs_review', DB::table('payment_effect_outbox')->value('status'));
    }

    public function testUncertainInterruptedAttemptAppearsInReadOnlyAudit()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12345);
        });
        $this->assertTrue(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12345));
        // Simulate a PHP crash before finalization. No router API call.
        $this->assertSame(0, Artisan::call('payment:outbox-audit'));
        $output = Artisan::output();
        $this->assertStringContainsString('ROUTER_ACTIVATE | IN_PROGRESS_UNVERIFIED=1', $output);
        $this->assertStringNotContainsString('12345', $output);
        $this->assertFalse(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12345));
    }

    public function testAgeAuditCountsOnlyOldEntriesWithoutIdentifiersOrWrites()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12345);
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::TELEGRAM, 67890);
        });
        DB::table('payment_effect_outbox')->where('target_id', 12345)
            ->update(['created_at' => now()->subMinutes(75)]);
        $this->assertTrue(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::ROUTER, 12345));

        $this->assertSame(0, Artisan::call('payment:outbox-audit', ['--older-than-minutes' => '30']));
        $output = Artisan::output();
        $this->assertStringContainsString('LEBIH_TUA | ROUTER_ACTIVATE | IN_PROGRESS_UNVERIFIED=1', $output);
        $this->assertStringContainsString('LEBIH_TUA | TELEGRAM_NOTICE | PENDING=0', $output);
        $this->assertStringContainsString('JUMLAH_REVIEW_MANUAL=1', $output);
        $this->assertStringNotContainsString('12345', $output);
        $this->assertStringNotContainsString('67890', $output);
        $this->assertStringNotContainsString($this->key(), $output);
        $this->assertSame('in_progress_unverified',
            DB::table('payment_effect_outbox')->where('target_id', 12345)->value('status'));
        $this->assertSame('pending',
            DB::table('payment_effect_outbox')->where('target_id', 67890)->value('status'));
    }

    public function testInvalidAuditAgeFailsWithoutChangingData()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12);
        });
        foreach (['0', '-1', 'abc', '525601', '1.5'] as $invalid) {
            $this->assertSame(1, Artisan::call('payment:outbox-audit',
                ['--older-than-minutes' => $invalid]));
            $this->assertStringContainsString('Audit dibatalkan', Artisan::output());
        }
        $this->assertSame('pending', DB::table('payment_effect_outbox')->value('status'));
    }

    public function testAgedCountSeparatesTypesAndUnverifiedStates()
    {
        DB::transaction(function () {
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::ROUTER, 12);
            PaymentEffectOutbox::record($this->key(), PaymentEffectOutbox::TELEGRAM, 13);
        });
        DB::table('payment_effect_outbox')->update(['created_at' => now()->subDays(2)]);
        $this->assertTrue(PaymentEffectOutbox::claim($this->key(), PaymentEffectOutbox::TELEGRAM, 13));
        $this->assertTrue(PaymentEffectOutbox::mark($this->key(), PaymentEffectOutbox::TELEGRAM, 13, 'dispatched_unverified'));
        $counts = PaymentEffectOutbox::olderThanMinutesCounts(30);
        $this->assertSame(1, $counts[PaymentEffectOutbox::ROUTER]['pending']);
        $this->assertSame(1, $counts[PaymentEffectOutbox::TELEGRAM]['dispatched_unverified']);
    }

}
