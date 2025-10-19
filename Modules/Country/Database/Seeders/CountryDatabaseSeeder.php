<?php

namespace Modules\Country\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CountryDatabaseSeeder extends Seeder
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

        DB::table('country')->insert(
            [
                'designation' => 'Tunisia'
            ],
        );

        DB::table('country')->insert(
            [
                'designation' => 'Algeria'
            ],
        );
        DB::table('country')->insert(
            [
                'designation' => 'France'
            ],
        );
        DB::table('country')->insert(
            [
                'designation' => 'Germany'
            ],
        );

    }
}
