<?php

namespace App\Console;

use App\Jobs\ChechDeviceJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Modules\Device\Entities\Device;
use Modules\Device\Entities\Scopes\DeviceScope;

class Kernel extends ConsoleKernel
{

    protected $commands = [
        Commands\checkDeviceAlive::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('check:check-device-alive')->everyMinute(); // Adjust the frequency as needed

    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
