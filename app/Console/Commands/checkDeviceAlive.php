<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TenantService;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\Scopes\DeviceScope;
use Modules\Device\Http\Controllers\DeviceController;

class checkDeviceAlive extends Command
{
    //command to run : php artisan check:check-device-alive
    protected $signature = 'check:check-device-alive';
    protected $description = 'Command to check the alive status of a device';

    public function handle()
    {
        Log::info("Running check device alive command for all tenants...");

        $tenants = Tenant::all(); // Fetch all tenants

        foreach ($tenants as $tenant) {
            TenantService::switchToTenant($tenant); // Ensure you switch to each tenant correctly
            //Log::info("tenant: " . $tenant->name);

            try {
                $devices = Device::withoutGlobalScope(DeviceScope::class)->with('device_etat')
                    ->where('type', 'gateway')
                    ->where('support_alive', 1)
                    ->whereNotNull('token')
                    ->get();

                foreach ($devices as $device) {
                    //Log::info("device id : " . $device->id);
                    DeviceController::checkDeviceInLive($device->id);
                }
            } catch (\Exception $e) {
                Log::error("Error processing Tenant {$tenant->name}: " . $e->getMessage());
            }
        }
    }
}
