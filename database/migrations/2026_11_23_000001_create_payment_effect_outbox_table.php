<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentEffectOutboxTable extends Migration
{
    public function up()
    {
        Schema::create('payment_effect_outbox', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('submission_key');
            $table->string('effect_type', 32);
            $table->unsignedBigInteger('target_id');
            $table->string('status', 32)->default('pending');
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();
            $table->unique(['submission_key', 'effect_type', 'target_id'], 'payment_effect_unique');
            $table->index(['status', 'created_at'], 'payment_effect_status_created');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_effect_outbox');
    }
}
