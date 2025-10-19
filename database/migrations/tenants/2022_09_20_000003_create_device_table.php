<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateDeviceTable extends Migration
{
    /**
     * Schema table name to migrate
     * @var string
     */
    public $tableName = 'device';

    /**
     * Run the migrations.
     * @table device
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('device_serial_id');
            $table->unsignedBigInteger('device_id')->nullable();
            $table->dateTime('mise_en_prod')->nullable();
            $table->string('add_mac', 45)->nullable();

            $table->index(["device_serial_id"], 'fk_device_device_serial1_idx');

            $table->index(["device_id"], 'fk_device_device1_idx');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();


            $table->foreign('device_serial_id', 'fk_device_device_serial1_idx')
                ->references('id')->on('device_serial')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('device_id', 'fk_device_device1_idx')  // to be removed
                ->references('id')->on('device')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('created_by', 'fk_device_users_created_idx')
                ->references('id')->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('updated_by', 'fk_device_users_updated_idx')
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
        Schema::dropIfExists($this->tableName);
    }
}
