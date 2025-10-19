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
        Schema::table('indice', function (Blueprint $table) {            // TODO change to boolean ( 0 / 1)
            $table->boolean('valeur')->after('designation')->default(1);

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('indice', function (Blueprint $table) {
            $table->dropColumn('valeur');   // added
        });
    }
};
