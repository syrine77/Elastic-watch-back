<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;

use App\Policies\EspacePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Laravel\Passport\Passport;
use Modules\Espace\Entities\Espace;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        'App\Models\Model' => 'App\Policies\ModelPolicy',

    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();
        //Passport::hashClientSecrets();

        if (! $this->app->routesAreCached()) {
            //Passport::routes();
            Passport::tokensExpireIn(now()->addDays(1));
        }

        //
    }
}
