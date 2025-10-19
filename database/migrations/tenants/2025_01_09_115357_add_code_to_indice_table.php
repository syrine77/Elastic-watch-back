<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up()
    {
        Schema::table('indice', function (Blueprint $table) {
            $table->string('code')->unique()->after('designation')->nullable();
        });
    }

    public function down()
    {
        Schema::table('indice', function (Blueprint $table) {
            $table->dropColumn('code'); // Remove the 'code' column
        });
    }
};
