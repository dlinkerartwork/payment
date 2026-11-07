<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserThemeTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
     public function up()
     {
         Schema::create('user_theme', function (Blueprint $table) {
             $table->bigIncrements('id');
             $table->unsignedBigInteger('user_id');
             $table->string('mainLayoutType')->default('vertical-menu');
             $table->string('theme')->default('light');
             $table->boolean('isContentSidebar')->default(false);
             $table->boolean('pageHeader')->default(true);
             $table->text('bodyCustomClass')->nullable();
             $table->string('navbarBgColor')->default('bg-white');
             $table->string('navbarType')->default('fixed');
             $table->boolean('isMenuCollapsed')->default(false);
             $table->string('footerType')->default('static');
             $table->string('templateTitle')->nullable();
             $table->boolean('isCustomizer')->default(true);
             $table->boolean('isCardShadow')->default(true);
             $table->boolean('isScrollTop')->default(true);
             $table->string('defaultLanguage')->default('en');
             $table->string('direction')->default('ltr');

             $table->timestamps();

             $table->foreign('user_id')
                 ->references('id')
                 ->on('users')
                 ->onDelete('cascade');
         });
     }

     /**
      * Reverse the migrations.
      *
      * @return void
      */
     public function down()
     {
         Schema::dropIfExists('user_theme');
     }
}
