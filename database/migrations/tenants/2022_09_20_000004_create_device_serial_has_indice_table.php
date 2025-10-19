<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateDeviceSerialHasIndiceTable extends Migration
{
    /**
     * Schema table name to migrate
     * @var string
     */
    public $tableName = 'device_serial_has_indice';

    /**
     * Run the migrations.
     * @table device_serial_has_indice
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('device_serial_id');
            $table->unsignedBigInteger('indice_id');
              $table->timestamps();
            $table->softDeletes();
            $table->index(["indice_id"], 'fk_device_serial_has_indice_indice1_idx');

            $table->index(["device_serial_id"], 'fk_device_serial_has_indice_device_serial1_idx');


            $table->foreign('device_serial_id', 'fk_device_serial_has_indice_device_serial1_idx')
                ->references('id')->on('device_serial')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('indice_id', 'fk_device_serial_has_indice_indice1_idx')
                ->references('id')->on('indice')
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
        Schema::dropIfExists($this->tableName);
    }
}
