<?php

namespace App\Providers;

use App\Models\MediaFile;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Named limiters have independent cache keys. Reading the calendar or
        // status must never consume the quota for creating inventory holds.
        RateLimiter::for('daily-calendar', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('daily-status', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('daily-create', fn (Request $request) => Limit::perMinutes(10, 6)
            ->by($request->ip())
            ->response(function (Request $request, array $headers) {
                $message = 'Terlalu banyak percobaan reservasi. Silakan tunggu beberapa menit sebelum mencoba kembali.';
                if ($request->expectsJson()) return response()->json(['message' => $message], 429, $headers);

                return redirect()->route('daily-bookings.create', $request->route('category'), 303, $headers)
                    ->withInput($request->only(['guest_name', 'guest_phone', 'check_in', 'check_out']))
                    ->withErrors(['booking' => $message]);
            }));
        RateLimiter::for('daily-payment-inquiry', fn (Request $request) => Limit::perMinutes(10, 5)
            ->by($request->ip())
            ->response(function (Request $request, array $headers) {
                $message = 'Terlalu banyak permintaan pembayaran. Silakan tunggu beberapa menit atau hubungi admin.';
                if ($request->expectsJson()) return response()->json(['message' => $message], 429, $headers);

                return redirect()->route('daily-bookings.status', $request->route('token'), 303, $headers)
                    ->withErrors(['booking' => $message]);
            }));


        View::composer('*', function ($view) {
            static $branding;

            if ($branding === null) {
                $branding = MediaFile::metadata()
                    ->whereIn('kind', ['LOGO', 'FAVICON'])
                    ->get()
                    ->keyBy('kind');
            }

            $view->with('brandLogo', $branding->get('LOGO'));
            $view->with('brandFavicon', $branding->get('FAVICON'));
        });
    }
}

