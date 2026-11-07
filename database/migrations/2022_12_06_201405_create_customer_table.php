<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomerTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customer', function (Blueprint $table) {
            $table->id();
            $table->string('cust_id')->nullable();
            $table->string('no_identitas')->nullable();
            $table->string('nama');
            $table->text('alamat')->nullable();
            $table->string('hp')->nullable();
            $table->unsignedBigInteger('layanan_id')->nullable();
            $table->string('nama_layanan')->nullable();
            $table->decimal('harga',10,2)->default(0);
            $table->boolean('pajak')->default(0);
            $table->decimal('harga_pajak',10,2)->default(0);
	    $table->boolean('status')->default(1);
            $table->timestamps();

            $table->foreign('layanan_id')->references('id')
                  ->on('layanan')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer');
    }
}
