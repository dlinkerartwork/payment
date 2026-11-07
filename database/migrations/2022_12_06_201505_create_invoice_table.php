<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvoiceTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invoice', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('layanan_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nama_layanan')->nullable();
            $table->decimal('harga',10,2)->nullable();
            $table->decimal('bayar',10,2)->nullable();
            $table->timestamp('payment_date')->nullable();
            $table->timestamps();

            $table->foreign('customer_id')->references('id')
                  ->on('customer')->onDelete('set null');
            $table->foreign('layanan_id')->references('id')
                  ->on('layanan')->onDelete('set null');
            $table->foreign('user_id')->references('id')
                  ->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('invoice');
    }
}
