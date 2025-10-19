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
        Schema::table('position', function (Blueprint $table) {
            $table->boolean('camera')->default(0);
            $table->string('icon')->default('LocationPin');
            $table->string('rotation')->default('0deg');
            $table->string('size')->default('22px');
            $table->string('color')->nullable()->default("#28B463");
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('position', function (Blueprint $table) {
            $table->dropColumn('camera');
            $table->dropColumn('icon');
            $table->dropColumn('rotation');
            $table->dropColumn('size');
            $table->dropColumn('color');
        });
    }
};
