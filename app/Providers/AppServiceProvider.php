<?php

namespace App\Providers;

use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\Verification;
use App\Services\CertificateNumberService;
use App\Services\FraudDetectionService;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\SystemSettings;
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
        // Stateless services shared for the whole request; dependencies are autowired
        $this->app->singleton(QrCodeService::class);
        $this->app->singleton(CertificateNumberService::class);
        $this->app->singleton(PdfService::class);
        $this->app->singleton(FraudDetectionService::class);
        $this->app->singleton(SystemSettings::class);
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
