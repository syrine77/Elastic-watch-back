<?php

namespace Modules\Region\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RegionDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        DB::table('region')->insert(
            [
                'designation' => 'Tunis',
                'country_id' => 1
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Ben Arous',
                'country_id' => 1
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Nabeul',
                'country_id' => 1
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Algers',
                'country_id' => 2
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Paris',
                'country_id' => 3
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Nice',
                'country_id' => 3
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Marseille',
                'country_id' => 3
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Munich',
                'country_id' => 4
            ],
        );

        DB::table('region')->insert(
            [
                'designation' => 'Hamburg',
                'country_id' => 4
            ],
        );

        // $this->call("OthersTableSeeder");
    }
}
