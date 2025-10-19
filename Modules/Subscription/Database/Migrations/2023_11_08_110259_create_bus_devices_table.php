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
        Schema::create('bus_device', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('bus_id')->nullable();
            $table->foreign('bus_id')
                    ->references('id')->on('bus')
                    ->onDelete('no action')
                    ->onUpdate('no action');

            $table->unsignedBigInteger('device_id')->nullable();
            $table->foreign('device_id')
                            ->references('id')->on('device')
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
        Schema::dropIfExists('bus_device');
    }
};
