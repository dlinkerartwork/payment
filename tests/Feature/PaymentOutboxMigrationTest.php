<?php

namespace Tests\Feature;

use App\Support\PaymentEffectOutbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tests the real migration class against SQLite :memory: only.
 * Never invokes artisan migrate on a customer or production database.
 */
class PaymentOutboxMigrationTest extends TestCase
{
    private function migration()
    {
        require_once base_path('database/migrations/2026_11_23_000001_create_payment_effect_outbox_table.php');
        return new \CreatePaymentEffectOutboxTable();
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Migration test requires isolated SQLite :memory:');
        }
        $this->assertFalse(Schema::hasTable('payment_effect_outbox'));
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('payment_effect_outbox');
        parent::tearDown();
    }

    public function testRealMigrationCreatesAuditColumnsAndSupportsOutboxLifecycle()
    {
        $migration = $this->migration();
        $migration->up();

        $this->assertTrue(Schema::hasTable('payment_effect_outbox'));
        foreach (['submission_key', 'effect_type', 'target_id', 'status',
                  'attempted_at', 'created_at', 'updated_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('payment_effect_outbox', $column));
        }

        $key = '5cc36098-d050-4ce4-b8d4-3e31d05fbbbd';
        DB::transaction(function () use ($key) {
            $this->assertTrue(PaymentEffectOutbox::record($key, PaymentEffectOutbox::ROUTER, 7));
            $this->assertFalse(PaymentEffectOutbox::record($key, PaymentEffectOutbox::ROUTER, 7));
        });
        $this->assertTrue(PaymentEffectOutbox::claim($key, PaymentEffectOutbox::ROUTER, 7));
        $this->assertTrue(PaymentEffectOutbox::mark($key, PaymentEffectOutbox::ROUTER, 7, 'needs_review'));
        $this->assertSame('needs_review', DB::table('payment_effect_outbox')->value('status'));
    }

    public function testRealMigrationCanBeRolledBackInMemory()
    {
        $migration = $this->migration();
        $migration->up();
        $this->assertTrue(Schema::hasTable('payment_effect_outbox'));

        $migration->down();
        $this->assertFalse(Schema::hasTable('payment_effect_outbox'));
    }
    public function testMissingTableAuditFailsClosedWithSafeMigrationGuidance()
    {
        $this->assertFalse(Schema::hasTable('payment_effect_outbox'));
        $this->assertSame(1, Artisan::call('payment:outbox-audit'));
        $output = Artisan::output();
        $this->assertStringContainsString('migrate:status', $output);
        $this->assertStringContainsString('Jangan jalankan migrasi pada production', $output);
        $this->assertFalse(Schema::hasTable('payment_effect_outbox'));
    }

}
