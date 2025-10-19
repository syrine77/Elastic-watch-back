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
        Schema::create('keep_in_live', function (Blueprint $table) {
            $table->id();
            $table->boolean('status')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->foreign('device_id', 'fk_device_id')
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
        Schema::dropIfExists('keep_in_live');
    }
};
