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
        Schema::create('data_collection', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('device_serial_number', 255)->nullable(); // to be deleted // added migration for fk device_id
            $table->string('ip', 255)->nullable();
            $table->date('date_event')->nullable();
            $table->string('indice_id', 255)->nullable(); // to be deleted
            $table->string('capteur_id', 255)->nullable(); // to be deleted
            $table->string('position_id', 255)->nullable(); // to be deleted
            $table->string('valeur', 255)->nullable();
            $table->binary('image')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by', 'fk_data_collection_users_created_idx')
                ->references('id')->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('updated_by', 'fk_data_collection_users_updated_idx')
                ->references('id')->on('users')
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
        Schema::dropIfExists('data_collection');
    }
};
