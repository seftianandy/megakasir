<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ═══════════════════════════════════════════════════════
        // Cloudflare Tunnel mengirim request HTTP ke container,
        // tapi user mengakses via HTTPS.
        //
        // Deteksi dari:
        // 1. Header X-Forwarded-Proto (dari Cloudflare)
        // 2. APP_URL yang diset https://
        //
        // Ini memastikan Laravel generate URL yang benar:
        // - asset(), url(), route() → https://megamart.smkn3...
        // ═══════════════════════════════════════════════════════

        if (
            request()->header('X-Forwarded-Proto') === 'https' ||
            str_starts_with(config('app.url', ''), 'https')
        ) {
            URL::forceScheme('https');
        }
    }
}
