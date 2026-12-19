<?php

namespace App\Providers;

use App\Http\Middleware\checksuperadmin;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Livewire 2 only re-runs "persistent" middleware on component updates.
        Livewire::addPersistentMiddleware([checksuperadmin::class]);
    }
}
