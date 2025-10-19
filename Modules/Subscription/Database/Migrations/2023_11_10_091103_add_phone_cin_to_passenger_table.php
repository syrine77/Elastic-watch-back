<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('passenger', function (Blueprint $table) {
            $table->decimal('cin',10,0);
            $table->decimal('phone', 10, 0)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('passenger', function (Blueprint $table) {
            $table->drop('cin');
            $table->drop('phone');
        });
    }
};
