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
            $table->unsignedBigInteger('position_id')->after('device_id')->nullable();
            $table->foreign('position_id')
                ->references('id')->on('position')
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
        Schema::table('sub_devices', function (Blueprint $table) {
            $table->dropForeign('position_id');
        });
    }
};
