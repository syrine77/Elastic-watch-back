<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePositionHasDeviceTable extends Migration
{
    /**
     * Schema table name to migrate
     * @var string
     */
    public $tableName = 'position_has_device';

    /**
     * Run the migrations.
     * @table position_has_device
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('position_id');
            $table->unsignedBigInteger('device_id');
            $table->timestamp('date_affectation')->nullable();

            $table->index(["device_id"], 'fk_position_has_device_device1_idx');

            $table->index(["position_id"], 'fk_position_has_device_position1_idx');


            $table->foreign('position_id', 'fk_position_has_device_position1_idx')
                ->references('id')->on('position')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('device_id', 'fk_position_has_device_device1_idx')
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
        Schema::dropIfExists($this->tableName);
    }
}
