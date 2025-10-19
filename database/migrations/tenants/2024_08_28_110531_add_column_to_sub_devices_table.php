<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sub_devices', function (Blueprint $table) {
            $table->string('designation')->nullable(true);
            $table->string('nature')->nullable(true);
            $table->string('source')->nullable(true);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sub_devices', function (Blueprint $table) {
            //
        });
    }
};

