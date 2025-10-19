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
        Schema::table('site', function (Blueprint $table) {
            $table->dropForeign('fk_site_region_id_idx');
            $table->dropColumn('region_id');
            $table->string('region')->nullable()->after('designation');
        });
    }
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('site', function (Blueprint $table) {
            $table->unsignedBigInteger('region_id')->after('designation');
            $table->foreign('region_id', 'fk_site_region_id_idx')
                ->references('id')->on('region')
                ->onDelete('no action')
                ->onUpdate('no action');
            $table->dropColumn('region');
        });
    }
};
