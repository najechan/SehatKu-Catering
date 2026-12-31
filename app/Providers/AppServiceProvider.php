<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

        // Cek pesanan: batasi tebakan 4 digit nomor HP.
        RateLimiter::for('cek-pesanan', function (Request $request) {
            $kode = $request->input('kode_pesanan');
            $kode = is_string($kode) ? mb_strtoupper(preg_replace('/\s+/', '', $kode) ?? '') : '';

            return [
                Limit::perMinute(10)->by((string) $request->ip()),
                Limit::perHour(30)->by($request->ip() . '|' . $kode),
            ];
        });
    }
}