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
            $table->unsignedBigInteger('region_id')->after('designation');
            //$table->unsignedBigInteger('country_id')->after('region_id'); // creates Cycle in Site - Region - Country 

            $table->foreign('region_id', 'fk_site_region_id_idx')
                ->references('id')->on('region')
                ->onDelete('no action')
                ->onUpdate('no action');
            /*
                $table->foreign('country_id', 'fk_site_country_id_idx')  // todo this one should be deleted.. otherwise it's a cycle 
                ->references('id')->on('country')
                ->onDelete('no action')
                ->onUpdate('no action');
                */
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
            $table->dropForeign(['region_id']); // drops fk and column // may crash because we gave it an explicit name fk_site_region_id_idx
            
            // If ran into trouble with foreign key country_id, add this line : 
            //$table->dropForeign(['country_id']);
        });
    }
};
