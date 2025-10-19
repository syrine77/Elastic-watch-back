<?php

namespace App\Console\Commands\tenants;

use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class PassportSeeder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:seeder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tenants = Tenant::get();

        $tenants->each(function (Tenant $tenant) {
            TenantService::switchToTenant($tenant);

                // Get the table name and JSON file path
    
        $filePath1 = "storage/app/oauth.json";
        $filePath2 = "storage/app/access.json";

        if (!File::exists($filePath1) || !File::exists($filePath2)) {
            $this->error("One of those  files  does not exist.");
            return 1;
        }

        // Read and decode the JSON file
        $jsonContent = File::get($filePath1);
        $data1 = json_decode($jsonContent, true);

        $jsonContent = File::get($filePath2);
        $data2 = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON format in the file.');
            return 1;
        }

        // try {
        //     // Insert data into the specified table
        //     DB::table("oauth_clients")->insert($data1);
        //     DB::table("oauth_personal_access_clients")->insert($data2);

        //     $this->info("Data has been successfully imported into the  table.");
        // } catch (\Exception $e) {
        //     $this->error("Error: " . $e->getMessage());
        // }
        $uniqueKey = "id";

        try {
            $insertedCount = 0;
            $skippedCount = 0;

            foreach ($data1 as $record) {
                if (!isset($record[$uniqueKey])) {
                    $this->warn("Skipping record: missing unique key '{$uniqueKey}'.");
                    $skippedCount++;
                    continue;
                }

                // Check if the record already exists
                $exists = DB::table("oauth_clients")->where($uniqueKey, $record[$uniqueKey])->exists();

                if ($exists) {
                    $this->warn("Record with {$uniqueKey} = {$record[$uniqueKey]} already exists. Skipping.");
                    $skippedCount++;
                } else {
                    // Insert the record
                    DB::table("oauth_clients")->insert($record);
                    $insertedCount++;
                }
            }

            $this->info("Data import completed: {$insertedCount} records inserted, {$skippedCount} records skipped.");
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }

        
        try {
            $insertedCount = 0;
            $skippedCount = 0;

            foreach ($data2 as $record) {
                if (!isset($record[$uniqueKey])) {
                    $this->warn("Skipping record: missing unique key '{$uniqueKey}'.");
                    $skippedCount++;
                    continue;
                }

                // Check if the record already exists
                $exists = DB::table("oauth_personal_access_clients")->where($uniqueKey, $record[$uniqueKey])->exists();

                if ($exists) {
                    $this->warn("Record with {$uniqueKey} = {$record[$uniqueKey]} already exists. Skipping.");
                    $skippedCount++;
                } else {
                    // Insert the record
                    DB::table("oauth_personal_access_clients")->insert($record);
                    $insertedCount++;
                }
            }

            $this->info("Data import completed: {$insertedCount} records inserted, {$skippedCount} records skipped.");
        } catch (\Exception $e) {
            $this->error("Error: " . $e->getMessage());
        }

        return 0;
         
        });

    }
}
