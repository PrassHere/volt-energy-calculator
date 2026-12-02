<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())->response(function (Request $request, array $headers) {
                $detik = $headers['Retry-After'] ?? 60;
                $pesan = "Terlalu banyak percobaan pendaftaran. Silakan coba lagi dalam {$detik} detik.";

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'sukses'      => false,
                        'pesan'       => $pesan,
                        'retry_after' => (int) $detik,
                    ], 429, $headers);
                }

                return response()
                    ->view('auth.registrasi', ['throttleError' => $pesan], 429)
                    ->withHeaders($headers);
            });
        });
    }
}
