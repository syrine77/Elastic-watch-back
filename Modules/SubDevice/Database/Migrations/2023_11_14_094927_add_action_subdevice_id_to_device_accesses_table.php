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
        Schema::table('device_accesses', function (Blueprint $table) {
            $table->string('action');
            $table->unsignedBigInteger('subdevice_id')->nullable();
            $table->foreign('subdevice_id')
                    ->references('id')->on('sub_devices')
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
        Schema::table('device_accesses', function (Blueprint $table) {
            $table->dropColumn('action');
            $table->dropForeign('subdevice_id');
        });
    }
};
