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
use App\Support\NavigationMenu;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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

        // The signed-in user's menu, built once per request
        $this->app->scoped(NavigationMenu::class, fn () => new NavigationMenu(auth()->user()));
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

        $this->configureRateLimits();

        // MAIL_MAILER=brevo sends through Brevo's HTTP API (config/mail.php → mailers.brevo)
        Mail::extend('brevo', fn (array $config) => (new BrevoTransportFactory)->create(
            new Dsn('brevo+api', 'default', $config['key'] ?? null)
        ));

        // One menu (config/navigation.php) for the sidebar and the phone bottom bar
        View::composer(['layouts.partials.sidebar-nav', 'layouts.partials.mobile-nav'], function ($view) {
            $view->with('nav', app(NavigationMenu::class));
        });
    }

    /**
     * Limits for public endpoints, per signed-in user or per visitor IP (real client IP:
     * proxies are trusted in bootstrap/app.php). Over the limit returns HTTP 429.
     */
    private function configureRateLimits(): void
    {
        $by = fn (Request $request) => $request->user()?->id ?: $request->ip();

        // Certificate lookups: generous for people, too slow for scraping
        RateLimiter::for('public-lookup', fn (Request $request) => Limit::perMinute(30)->by($by($request)));

        // Each chatbot message can cost a paid AI call
        RateLimiter::for('chatbot', fn (Request $request) => Limit::perMinute(20)->by($by($request)));

        // The chat widget checks for staff replies every 20 seconds while it is open
        RateLimiter::for('chatbot-history', fn (Request $request) => Limit::perMinute(60)->by($by($request)));

        // Each fraud report creates work for Ministry staff
        RateLimiter::for('fraud-report', fn (Request $request) => Limit::perMinute(5)->by($by($request)));

        // Each callback hit makes an outbound call to Chapa
        RateLimiter::for('gateway-callback', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
