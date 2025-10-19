<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IndiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('indice')->insert([
            'designation' => 'temperature',
        ]);
        DB::table('indice')->insert([
            'designation' => 'oxygen',
        ]);
        DB::table('indice')->insert([
            'designation' => 'BPM',
        ]);
    }
}
