<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // NF-05: relasi wajib di-eager-load. Di luar production, lazy loading melempar error.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}