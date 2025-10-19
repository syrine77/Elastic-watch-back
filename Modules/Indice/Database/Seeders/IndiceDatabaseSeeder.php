<?php

namespace Modules\Indice\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class IndiceDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        // $this->call("OthersTableSeeder");

        DB::table('indice')->insert(
            [
                'id' => 1,
                'designation' => 'Temperature',
                'symbole' => '°',
                'valeur' => 1
            ],
        );
        
        DB::table('indice')->insert(
            [
                'id' => 2,
                'designation' => 'Oxygen',
                'symbole' => 'O2',
                'valeur' => 1
            ],
        );

        DB::table('indice')->insert(
            [
                'id' => 3,
                'designation' => 'BPM',
                'symbole' => '',
                'valeur' => 1
            ],
        );

        DB::table('indice')->insert(
            [
                'id' => 4,
                'designation' => 'Boolean',
                'symbole' => '',
                'valeur' => 1
            ],
        );

        DB::table('indice')->insert(
            [
                'id' => 5,
                'designation' => 'Humidity',
                'symbole' => '%',
                'valeur' => 1
            ],
        );

        DB::table('indice')->insert(
            [
                'id' => 6,
                'designation' => 'Streaming',
                'symbole' => '',
                'valeur' => 0
            ],
        );
    }
}
