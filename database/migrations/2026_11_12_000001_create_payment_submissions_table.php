<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentSubmissionsTable extends Migration
{
    public function up()
    {
        Schema::create('payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('submission_key')->unique();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_submissions');
    }
}
