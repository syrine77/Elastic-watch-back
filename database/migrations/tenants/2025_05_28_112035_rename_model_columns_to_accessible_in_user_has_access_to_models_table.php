<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_has_access_to_models', function (Blueprint $table) {
            $table->renameColumn('model_id', 'accessible_id');
            $table->renameColumn('model_type', 'accessible_type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_has_access_to_models', function (Blueprint $table) {
            $table->renameColumn('accessible_id', 'model_id');
            $table->renameColumn('accessible_type', 'model_type');
        });
    }
};
