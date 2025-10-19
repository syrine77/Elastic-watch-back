<?php

namespace Modules\Device\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DeviceEtatsTableSeeder extends Seeder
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

        DB::table('device_etats')->insert(
            [
                'designation' => 'Active' // Attached & sending data
            ],
        );

        DB::table('device_etats')->insert(
            [
                'designation' => 'Inactive' // Detached & not sending data // DEFAULT
            ]
        );
        DB::table('device_etats')->insert(
            [
                'designation' => 'Archived' // 
            ],
        );
        DB::table('device_etats')->insert(
            [
                'designation' => 'Pending' // State when device tries to authenticate
            ],
        );
        DB::table('device_etats')->insert(
            [
                'designation' => 'Unreachable' // Attached but no data being sent
            ],
        );
    }
}
