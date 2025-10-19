<?php

namespace App\Console\Commands\Tenants;

use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Nwidart\Modules\Facades\Module;


class MigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:migrate';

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
        $customMigrationPath = database_path('migrations/tenants');

        // Get all installed modules
        $modules = Module::all();

        if (!File::isDirectory($customMigrationPath)) {
            File::makeDirectory($customMigrationPath, 0755, true);
            $this->info("Directory created: {$customMigrationPath}");
        } else {
            $this->info("Directory already exists: {$customMigrationPath}");
        }

        foreach ($modules as $module) {
            $moduleName = $module->getName();

            // Get the path where the module migrations are stored
            $moduleMigrationPath = module_path($moduleName, 'Database/Migrations');

            // Check if the module migrations directory exists
            if (File::exists($moduleMigrationPath)) {
                $this->info("Publishing migrations for module: {$moduleName}");

                // Get all migration files from the module
                $migrations = File::allFiles($moduleMigrationPath);

                foreach ($migrations as $migration) {
                    $destination = $customMigrationPath . '/' . $migration->getFilename();

                    // Copy each migration to the custom path
                    File::copy($migration->getRealPath(), $destination);

                    $this->info('Published migration: ' . $migration->getFilename());
                }
            } else {
                $this->error("Module '{$moduleName}' migrations directory does not exist.");
            }
        }
        $tenants = Tenant::get();

        $tenants->each(function (Tenant $tenant) {
            TenantService::switchToTenant($tenant);
            $this->info("Migrating tenant: {$tenant->name}");
            $this->info("-------------------------------------");
            Artisan::call('migrate --path=database/migrations/tenants --database=tenant');

            $this->info(Artisan::output());
        });
    }
}
