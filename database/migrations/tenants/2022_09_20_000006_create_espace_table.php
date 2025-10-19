<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateEspaceTable extends Migration
{
    /**
     * Schema table name to migrate
     * @var string
     */
    public $tableName = 'espace';

    /**
     * Run the migrations.
     * @table espace
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('site_id');
            $table->string('designation', 200)->nullable();
            /*$table->integer('nature')->nullable();*/

            $table->index(["site_id"], 'fk_espace_site1_idx');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();


            $table->foreign('site_id', 'fk_espaces_site1_idx')
                ->references('id')->on('site')
                ->onDelete('no action')
                ->onUpdate('no action');

             $table->foreign('created_by', 'fk_espaces_users_created_idx')
                ->references('id')->on('users')
                ->onDelete('no action')
                ->onUpdate('no action');
    
            $table->foreign('updated_by', 'fk_espace_users_updated_idx')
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
