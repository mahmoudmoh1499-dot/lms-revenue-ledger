<?php

namespace App\Providers;

use App\Contracts\PaymentProviderInterface;
use App\Services\Payment\MockPaymentProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentProviderInterface::class, MockPaymentProvider::class);
        $this->app->singleton(MockPaymentProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
