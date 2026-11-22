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
    }

    protected function tearDown(): void
    {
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
}
