<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Device\Entities\Device;
use Modules\DeviceSerial\Entities\DeviceSerial;
use Modules\Espace\Entities\Espace;
use Modules\Indice\Entities\Indice;
use Modules\Position\Entities\Position;
use Modules\Site\Entities\Site;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
        Passport::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Relation::morphMap([
            'site' => Site::class,
            'space' => Espace::class,
            'position' => Position::class,
            'device' => Device::class,
            'deviceserial' => DeviceSerial::class,
            'indice' => Indice::class,
        ]);

        // Passport::loadKeysFrom(storage_path());

        DB::listen(function ($query) {
            Log::info(
                $query->sql,
                $query->bindings,
                $query->time
            );
        });
    }
}
