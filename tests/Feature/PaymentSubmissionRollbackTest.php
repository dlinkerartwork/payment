<?php

namespace Tests\Feature;

use App\Http\Controllers\Payment\InputPaymentController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * No production DB, router, payment records, or customer fixtures.
 * These paths fail before any external side effects.
 */
class PaymentSubmissionRollbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'sqlite'
            || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('Test requires isolated SQLite :memory: only.');
        }

        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('submission_key')->unique();
            $table->timestamps();
        });
        Schema::create('payment_effect_outbox', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('submission_key');
            $table->string('effect_type');
            $table->unsignedBigInteger('target_id');
            $table->string('status');
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('invoice', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamp('received_at')->nullable();
            $table->date('billing_period')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('invoice');
        Schema::dropIfExists('payment_effect_outbox');
        Schema::dropIfExists('payment_submissions');
        parent::tearDown();
    }

    public function testMissingCustomerDoesNotConsumeRegularPaymentToken()
    {
        $key = 'b0a833eb-49c5-4936-9f32-5966438858f0';
        $request = Request::create('/payment/input', 'POST', ['submission_key' => $key]);
        try {
            (new InputPaymentController())->payment($request);
            $this->fail('Expected customer validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('customer', $e->errors());
        }

        $this->assertSame(0, DB::table('payment_submissions')->count());
    }

    public function testMissingCustomerDoesNotConsumePrepaidPaymentToken()
    {
        $key = '7c5a6782-424a-453f-a3d4-fac6c8d726ce';
        $request = Request::create('/payment/prepaid', 'POST', ['submission_key' => $key]);
        try {
            (new InputPaymentController())->prepaid($request);
            $this->fail('Expected customer validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('customer', $e->errors());
        }

        $this->assertSame(0, DB::table('payment_submissions')->count());
    }
    public function testDeferredEffectRunsOnlyAfterCommittedSubmission()
    {
        $controller = new InputPaymentController();
        $method = new \ReflectionMethod(InputPaymentController::class, 'submitOnce');
        $method->setAccessible(true);
        $pending = new \ReflectionProperty(InputPaymentController::class, 'postCommitActions');
        $pending->setAccessible(true);
        $observations = [];
        $key = 'aa43e5fa-0a91-4cc4-a874-57467fae2b89';
        $request = Request::create('/payment/input', 'POST', ['submission_key' => $key]);

        $method->invoke($controller, $request, function () use ($controller, $pending, &$observations, $key) {
            $observations[] = 'inside_transaction';
            $this->assertGreaterThan(0, DB::transactionLevel());
            $pending->setValue($controller, [function () use (&$observations, $key) {
                $this->assertSame(0, DB::transactionLevel());
                $this->assertSame(1, DB::table('payment_submissions')
                    ->where('submission_key', $key)->count());
                $observations[] = 'after_commit';
            }]);
            return 'OK';
        });

        $this->assertSame(['inside_transaction', 'after_commit'], $observations);

        // A repeated POST with the same token must never queue or run effects.
        $method->invoke($controller, $request, function () use (&$observations) {
            $observations[] = 'duplicate_should_not_run';
            return 'INVALID';
        });
        $this->assertSame(['inside_transaction', 'after_commit'], $observations);
        $this->assertSame(1, DB::table('payment_submissions')->count());
    }

    public function testFailedTransactionNeverRunsDeferredRouterOrNotificationActions()
    {
        $controller = new InputPaymentController();
        $method = new \ReflectionMethod(InputPaymentController::class, 'submitOnce');
        $method->setAccessible(true);
        $pending = new \ReflectionProperty(InputPaymentController::class, 'postCommitActions');
        $pending->setAccessible(true);
        $effects = 0;
        $key = 'de318578-86ab-47c7-ae7f-9631526998b0';
        $request = Request::create('/payment/input', 'POST', ['submission_key' => $key]);

        try {
            $method->invoke($controller, $request, function () use ($controller, $pending, &$effects) {
                $pending->setValue($controller, [function () use (&$effects) {
                    $effects++;
                }]);
                throw new \RuntimeException('Simulated DB transaction failure');
            });
            $this->fail('Expected transaction exception');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated DB transaction failure', $e->getMessage());
        }

        $this->assertSame(0, $effects);
        $this->assertSame(0, DB::table('payment_submissions')->count());
    }

    public function testOneFailedEffectDoesNotPreventFollowingPostCommitEffect()
    {
        $controller = new InputPaymentController();
        $method = new \ReflectionMethod(InputPaymentController::class, 'submitOnce');
        $method->setAccessible(true);
        $pending = new \ReflectionProperty(InputPaymentController::class, 'postCommitActions');
        $pending->setAccessible(true);
        $calls = [];
        $request = Request::create('/payment/input', 'POST', [
            'submission_key' => '8d3abf86-5c7e-4394-aaf3-610ffdcf8539',
        ]);

        $method->invoke($controller, $request, function () use ($controller, $pending, &$calls) {
            $pending->setValue($controller, [
                function () use (&$calls) {
                    $calls[] = 'router';
                    throw new \RuntimeException('private network failure');
                },
                function () use (&$calls) {
                    $calls[] = 'notification';
                },
            ]);
            return 'OK';
        });

        $this->assertSame(['router', 'notification'], $calls);
        $this->assertSame(1, DB::table('payment_submissions')->count());
    }

    public function testNestedPaymentTransactionIsRejectedBeforeWritingToken()
    {
        $controller = new InputPaymentController();
        $method = new \ReflectionMethod(InputPaymentController::class, 'submitOnce');
        $method->setAccessible(true);
        $request = Request::create('/payment/input', 'POST', [
            'submission_key' => '5d84ccf7-d927-4cef-83ab-97ab8b322014',
        ]);

        DB::beginTransaction();
        try {
            $this->assertGreaterThan(0, DB::transactionLevel());
            try {
                $method->invoke($controller, $request, function () {
                    $this->fail('Nested payment must not be processed');
                });
                $this->fail('Expected nested transaction rejection');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('outermost transaction', $e->getMessage());
            }
            $this->assertSame(0, DB::table('payment_submissions')->count());
        } finally {
            DB::rollBack();
        }
    }

    public function testMissingOutboxSchemaBlocksBeforeTokenOrInvoiceWrites()
    {
        Schema::dropIfExists('payment_effect_outbox');
        $controller = new InputPaymentController();
        $method = new \ReflectionMethod(InputPaymentController::class, 'submitOnce');
        $method->setAccessible(true);
        $executed = false;
        $request = Request::create('/payment/input', 'POST', [
            'submission_key' => '52a7704b-f43d-4680-af93-d41bc957319b',
        ]);

        try {
            $method->invoke($controller, $request, function () use (&$executed) {
                $executed = true;
                return 'UNSAFE';
            });
            $this->fail('Missing outbox must block payment');
        } catch (\RuntimeException $e) {
            $this->assertSame('Payment schema is not ready. Contact an administrator.', $e->getMessage());
        }
        $this->assertFalse($executed);
        $this->assertSame(0, DB::table('payment_submissions')->count());
        $this->assertSame(0, DB::table('invoice')->count());
    }

    public function testMissingInvoiceTimingColumnsBlocksBeforePayment()
    {
        Schema::dropIfExists('invoice');
        Schema::create('invoice', function (Blueprint $table) {
            $table->increments('id');
            $table->date('billing_period')->nullable();
        });

        $controller = new InputPaymentController();
        $method = new \ReflectionMethod(InputPaymentController::class, 'submitOnce');
        $method->setAccessible(true);
        $executed = false;
        $request = Request::create('/payment/prepaid', 'POST', [
            'submission_key' => '15561f6a-76a9-49b2-aede-8e4a33e6d64b',
        ]);

        try {
            $method->invoke($controller, $request, function () use (&$executed) {
                $executed = true;
                return 'UNSAFE';
            });
            $this->fail('Missing payment timing column must block payment');
        } catch (\RuntimeException $e) {
            $this->assertSame('Payment schema is not ready. Contact an administrator.', $e->getMessage());
        }
        $this->assertFalse($executed);
        $this->assertSame(0, DB::table('payment_submissions')->count());
        $this->assertSame(0, DB::table('invoice')->count());
    }

}
