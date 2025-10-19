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
        Schema::create('travel_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('source', 255);
            $table->string('destination', 255);
            $table->date('departure_date');
            $table->date('estimated_arrival_date');
            $table->date('actual_arrival_date')->nullable();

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
        Schema::dropIfExists('travel_schedules');
    }
};
