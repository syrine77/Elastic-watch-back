<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('system_errors', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('position_id');
            $table->unsignedBigInteger('zone_id')->nullable();

            $table->string('valeur', 255)->nullable();
            $table->string('type', 255)->nullable();
            $table->string('message', 255)->nullable();

            $table->timestamps();

            $table->foreign('device_id')
                ->references('id')->on('device')
                ->onDelete('no action')
                ->onUpdate('no action');
            $table->foreign('position_id')
                ->references('id')->on('position')
                ->onDelete('no action')
                ->onUpdate('no action');
            $table->foreign('zone_id')
                ->references('id')->on('zones')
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
        Schema::dropIfExists('system_errors');
    }
};
