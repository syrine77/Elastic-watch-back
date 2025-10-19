<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePositionHasIndiceTable extends Migration
{
    /**
     * Schema table name to migrate
     * @var string
     */
    public $tableName = 'position_has_indice';

    /**
     * Run the migrations.
     * @table position_has_indice
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('position_id');
            $table->unsignedBigInteger('indice_id');
            $table->string('min_val', 45)->nullable();
            $table->string('max_val', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(["indice_id"], 'fk_position_has_indice_indice1_idx');

            $table->index(["position_id"], 'fk_position_has_indice_position1_idx');


            $table->foreign('position_id', 'fk_position_has_indice_position1_idx')
                ->references('id')->on('position')
                ->onDelete('no action')
                ->onUpdate('no action');

            $table->foreign('indice_id', 'fk_position_has_indice_indice1_idx')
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
