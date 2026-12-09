<?php

namespace App\Providers;

use App\Contracts\CepProvider;
use App\Contracts\InvoiceProvider;
use App\Contracts\PaymentProvider;
use App\Contracts\ShippingProvider;
use App\Services\CepLookup;
use App\Services\Providers\BrasilApiCepProvider;
use App\Services\Providers\CorreiosShippingProvider;
use App\Services\Providers\MelhorEnvioShippingProvider;
use App\Services\Providers\MercadoPagoPaymentProvider;
use App\Services\Providers\NullInvoiceProvider;
use App\Services\Providers\ViaCepProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Only the 2FA actions are used; login stays with Breeze and the admin has its own 2FA screens.
        Fortify::ignoreRoutes();

        // ViaCEP first, BrasilAPI as fallback (docs/03 §3.8).
        $this->app->when(CepLookup::class)
            ->needs(CepProvider::class)
            ->give([ViaCepProvider::class, BrasilApiCepProvider::class]);

        $this->app->bind(PaymentProvider::class, MercadoPagoPaymentProvider::class);

        // Manual NF-e until the client confirms Bling or Tiny (docs/05 §5.6).
        $this->app->bind(InvoiceProvider::class, NullInvoiceProvider::class);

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
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
