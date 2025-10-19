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
        Schema::table('espace', function (Blueprint $table) {
            $table->unsignedBigInteger('nature_id')->after('designation');
            $table->foreign('nature_id', 'fk_espace_natures_idx')
                ->references('id')->on('natures')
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
        Schema::table('espace', function (Blueprint $table) {

        });
    }
};
