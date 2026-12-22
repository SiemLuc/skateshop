<?php

namespace App\Providers;

use App\Payments\MollieGateway;
use App\Payments\PaymentGateway;
use Illuminate\Support\ServiceProvider;
use Mollie\Api\MollieApiClient;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Wherever a class asks for a PaymentGateway, Laravel's container hands it a MollieGateway.
        $this->app->bind(PaymentGateway::class, function () {
            $key = config('services.mollie.key') ?: throw new RuntimeException('Set MOLLIE_KEY in .env to pay online.');

            return new MollieGateway((new MollieApiClient)->setApiKey($key));
        });
    }

    public function boot(): void
    {
        //
    }
}
