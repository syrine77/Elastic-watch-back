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
        Schema::table('data_collection', function (Blueprint $table) {
            $table->unsignedBigInteger('device_id')->after('id')->nullable();
            $table->foreign('device_id')
                ->references('id')->on('device')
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
        Schema::table('data_collection', function (Blueprint $table) {
            $table->dropConstrainedForeignId('device_id');
        });
    }
};
