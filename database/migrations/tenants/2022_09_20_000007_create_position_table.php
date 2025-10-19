<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePositionTable extends Migration
{
    /**
     * Schema table name to migrate
     * @var string
     */
    public $tableName = 'position';

    /**
     * Run the migrations.
     * @table position
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('espace_id');
            $table->string('pos_x', 200)->nullable();
            $table->string('pos_y', 200)->nullable();

            $table->index(["espace_id"], 'fk_position_espace1_idx');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();


            $table->foreign('espace_id', 'fk_position_espace1_idx')
                ->references('id')->on('espace')
                ->onDelete('no action')
                ->onUpdate('no action');

            
            $table->foreign('created_by', 'fk_position_users_created_idx')
                ->references('id')->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');
    
            $table->foreign('updated_by', 'fk_position_users_updated_idx')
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
