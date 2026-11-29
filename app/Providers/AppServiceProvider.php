<?php

namespace App\Providers;

use App\Contracts\CepProvider;
use App\Contracts\ShippingProvider;
use App\Services\CepLookup;
use App\Services\Providers\BrasilApiCepProvider;
use App\Services\Providers\CorreiosShippingProvider;
use App\Services\Providers\MelhorEnvioShippingProvider;
use App\Services\Providers\ViaCepProvider;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ViaCEP first, BrasilAPI as fallback (docs/03 §3.8).
        $this->app->when(CepLookup::class)
            ->needs(CepProvider::class)
            ->give([ViaCepProvider::class, BrasilApiCepProvider::class]);

        // SHIPPING_PROVIDER=melhorenvio|correios (docs/05 §5.1).
        $this->app->bind(ShippingProvider::class, fn ($app) => match (config('services.shipping.provider')) {
            'correios' => $app->make(CorreiosShippingProvider::class),
            default => $app->make(MelhorEnvioShippingProvider::class),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
