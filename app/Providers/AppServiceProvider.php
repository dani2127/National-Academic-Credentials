<?php

namespace App\Providers;

use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\Verification;
use App\Services\CertificateNumberService;
use App\Services\FraudDetectionService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind Services as singletons
        $this->app->singleton(QrCodeService::class, fn () => new QrCodeService());

        $this->app->singleton(CertificateNumberService::class, fn () => new CertificateNumberService());

        $this->app->singleton(PdfService::class, fn ($app) => new PdfService(
            $app->make(QrCodeService::class)
        ));

        $this->app->singleton(FraudDetectionService::class, fn () => new FraudDetectionService());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS in production (Railway serves via HTTPS proxy)
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Super admin bypasses all Gates
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });
    }
}
