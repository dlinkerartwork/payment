<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentTimingToInvoiceTable extends Migration
{
    public function up()
    {
        Schema::table('invoice', function (Blueprint $table) {
            // Actual cash receipt timestamp (new transactions only).
            $table->timestamp('received_at')->nullable();
            // Billing month of the subscription allocation.
            $table->date('billing_period')->nullable();
        });
    }

    public function down()
    {
        Schema::table('invoice', function (Blueprint $table) {
            $table->dropColumn(['received_at', 'billing_period']);
        });
    }
}
