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
        Schema::create('system_info', function (Blueprint $table) {
            $table->id();
            $table->string('message');
            $table->string('type');
            $table->integer('level');
            $table->dateTime('data_created_at');
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('position_id');
            $table->foreign('device_id', 'fk_device_id_idx')
                ->references('id')->on('device')
                ->onDelete('no action')
                ->onUpdate('no action');
            $table->foreign('position_id', 'fk_position_id_idx')
                ->references('id')->on('position')
                ->onDelete('no action')
                ->onUpdate('no action');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('system_info');
    }
};
