<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('device', function (Blueprint $table) {
            $table->boolean('support_alive')->default(false)->after('frequence');
        });
    }

    public function down()
    {
        Schema::table('device', function (Blueprint $table) {
            $table->dropColumn('support_alive');
        });
    }
};
