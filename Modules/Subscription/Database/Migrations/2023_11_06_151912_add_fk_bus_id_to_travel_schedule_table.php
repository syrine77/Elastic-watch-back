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
        Schema::table('travel_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('bus_id')->nullable();
            $table->foreign('bus_id')
                    ->references('id')->on('bus')
                    ->onDelete('no action')
                    ->onUpdate('no action');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('travel_schedules', function (Blueprint $table) {
            $table->dropForeign('bus_id');

        });
    }
};
