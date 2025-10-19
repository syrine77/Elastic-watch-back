<?php

namespace Modules\Espace\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class NatureTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        DB::table('natures')->insert([
            'type' => 'outdoor'
        ]);

        DB::table('natures')->insert([
            'type' => 'indoor'
        ]);

        // $this->call("OthersTableSeeder");
    }
}
