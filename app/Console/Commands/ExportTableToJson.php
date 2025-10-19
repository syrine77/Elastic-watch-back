<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ExportTableToJson extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'export:table';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export a specific table to a JSON file';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Get the table name and output path
      
        

        try {
            // Fetch data from the specified table
            $data1 = DB::table("oauth_clients")->get();
            $data2 = DB::table("oauth_personal_access_clients")->get();

            // Save the data to the JSON file
            File::put("storage/app/oauth.json", $data1->toJson(JSON_PRETTY_PRINT));
            File::put("storage/app/access.json", $data2->toJson(JSON_PRETTY_PRINT));

            $this->info("Data from the table table has been exported to ");
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }

        return 0;
    }
}
