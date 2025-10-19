<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Country\Database\Seeders\CountryDatabaseSeeder;
use Modules\Device\Database\Seeders\DeviceEtatsTableSeeder;
use Modules\Espace\Database\Seeders\NatureTableSeeder;
use Modules\Indice\Database\Seeders\IndiceDatabaseSeeder;
use Modules\Region\Database\Seeders\RegionDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        /*
        $this->call([
            IndiceSeeder::class,
        ]);*/

        /**
         *      Call these seeders in this order after a fresh start
         */
        $this->call([
            //CountryDatabaseSeeder::class,
            //RegionDatabaseSeeder::class,
            //IndiceDatabaseSeeder::class,
            //DeviceEtatsTableSeeder::class,
            //NatureTableSeeder::class
        ]);


        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
    }
}
