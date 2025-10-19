<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up()
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->unsignedBigInteger('data_collection_id')->nullable()->after('device_id');
            $table->unsignedBigInteger('system_error_id')->nullable()->after('data_collection_id');

            $table->foreign('data_collection_id')
                ->references('id')->on('data_collection')
                ->onDelete('set null');

            $table->foreign('system_error_id')
                ->references('id')->on('system_errors')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['data_collection_id']);
            $table->dropForeign(['system_error_id']);
            $table->dropColumn(['data_collection_id', 'system_error_id']);
        });
    }
};
